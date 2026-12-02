<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UploadReceiptRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\OrderNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['order', 'user'])->latest('id');

        // Filter by order_id if provided
        if ($request->filled('order_id')) {
            $query->where('order_id', $request->order_id);
        }

        // Filter by metode
        if ($request->filled('metode')) {
            $query->where('metode', $request->metode);
        }

        $payments = $query->paginate(20);
        $orders = Order::latest('id')->get(['id', 'nama_pelanggan', 'total']);

        return view('pembayaran.index', compact('payments', 'orders'));
    }

    public function store(StorePaymentRequest $request)
    {
        $validated = $request->validated();

        $result = DB::transaction(function () use ($validated, $request) {
            $order = Order::lockForUpdate()->findOrFail($validated['order_id']);
            $sisaTagihan = $order->sisa_tagihan;

            if ($validated['jumlah'] > $sisaTagihan) {
                return ['error' => 'Jumlah pembayaran (Rp ' . number_format($validated['jumlah'], 0, ',', '.') . ') tidak boleh melebihi sisa tagihan (Maks: Rp ' . number_format($sisaTagihan, 0, ',', '.') . ').'];
            }

            $validated['user_id'] = Auth::id();

            // Secure upload: UUID filename + Storage facade
            if ($request->hasFile('bukti')) {
                $file = $request->file('bukti');
                $filename = 'pay_' . Str::uuid() . '.jpg';
                $this->compressAndStore($file->getRealPath(), 'receipts/' . $filename);
                $validated['bukti'] = $filename;
            }

            $payment = Payment::create($validated);

            ActivityLogService::log(
                'create_payment',
                'pembayaran',
                "Pembayaran Rp " . number_format($validated['jumlah'], 0, ',', '.') . " untuk Order #{$order->id} ({$order->nama_pelanggan})",
                $payment->id
            );

            return ['payment' => $payment, 'order' => $order];
        });

        if (isset($result['error'])) {
            return back()->withInput()->withErrors(['jumlah' => $result['error']]);
        }

        OrderNotifier::paymentReceived($result['order']->fresh(), $result['payment']);

        // Redirect ke detail order jika request berasal dari halaman detail
        if ($request->filled('redirect_to_detail')) {
            return redirect()->route('pembayaran.detail.order', $validated['order_id'])
                ->with('success', 'Pembayaran berhasil dicatat.');
        }

        return back()->with('success', "Pembayaran berhasil dicatat.");
    }

    public function destroy(Payment $payment)
    {
        $orderId = $payment->order_id;
        $jumlah = $payment->jumlah;

        // Delete payment proof from storage
        if ($payment->bukti) {
            Storage::disk('public')->delete('receipts/' . $payment->bukti);
            // Legacy path cleanup
            if (file_exists(public_path('uploads/payments/' . $payment->bukti))) {
                @unlink(public_path('uploads/payments/' . $payment->bukti));
            }
        }

        $payment->delete();

        ActivityLogService::log(
            'delete_payment',
            'pembayaran',
            "Pembayaran Rp " . number_format($jumlah, 0, ',', '.') . " untuk Order #{$orderId} dihapus",
            $orderId
        );

        return back()->with('success', "Data pembayaran berhasil dihapus.");
    }

    /**
     * Display printable payment receipt / invoice nota.
     */
    public function nota(Payment $payment)
    {
        $payment->load(['order.branch', 'order.user', 'order.payments', 'user']);
        $order = $payment->order;

        $allPayments = $order ? $order->payments()->orderBy('id')->get() : collect([$payment]);
        $totalPaid = $order ? $order->total_dibayar : $payment->jumlah;
        $orderTotal = $order ? (int) $order->grand_total : (int) $payment->jumlah;
        $sisaTagihan = max(0, $orderTotal - $totalPaid);
        $isLunas = $sisaTagihan <= 0;

        return view('pembayaran.nota', compact(
            'payment',
            'order',
            'allPayments',
            'totalPaid',
            'orderTotal',
            'sisaTagihan',
            'isLunas'
        ));
    }

    /**
     * Display detail pembayaran untuk sebuah order dengan form pembayaran dan tombol kirim WA.
     * Uses policy-based authorization instead of inline checks.
     */
    public function detailOrder(Order $order)
    {
        $order->load(['branch', 'user', 'items.product', 'payments.user']);
        
        // Policy-based authorization
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        
        if (!$authUser) {
            return redirect()->route('login.customer')->with('error', 'Silakan login terlebih dahulu.');
        }
        
        // Check authorization via policy
        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return redirect()->route('customer.dashboard')->with('error', 'Anda tidak memiliki akses ke order ini.');
        }

        // Pesanan Midtrans (e-commerce) khusus pelanggan harus diarahkan ke halaman Midtrans, bukan bayar manual
        if ($authUser->isCustomer() && $order->isMidtrans()) {
            return redirect()->route('customer.order.midtrans', $order->id);
        }
        
        $allPayments = $order->payments()->orderBy('id')->get();
        $totalPaid = $order->total_dibayar;
        $orderTotal = (int) $order->total;
        $sisaTagihan = max(0, $orderTotal - $totalPaid);
        $isLunas = $sisaTagihan <= 0;

        // Tentukan view berdasarkan tipe user
        $view = $authUser->isCustomer() ? 'customer.detail-order' : 'pembayaran.detail-order';

        return view($view, compact(
            'order',
            'allPayments',
            'totalPaid',
            'orderTotal',
            'sisaTagihan',
            'isLunas'
        ));
    }

    /**
     * Kirim nota dan progress order ke WhatsApp pelanggan.
     */
    public function sendWhatsapp(Order $order, Request $request)
    {
        // Authorization check
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        
        if (!$authUser) {
            return redirect()->route('login.customer')->with('error', 'Silakan login terlebih dahulu.');
        }
        
        // Policy check: customer can only send WA for own orders
        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return redirect()->route('customer.dashboard')->with('error', 'Anda tidak memiliki akses ke order ini.');
        }

        $validated = $request->validate([
            'nomor_wa' => 'required|string|max:20',
            'pesan_tambahan' => 'nullable|string|max:500',
        ]);

        // Hitung total pembayaran dan sisa tagihan
        $totalPaid = $order->total_dibayar;
        $orderTotal = (int) $order->total;
        $sisaTagihan = max(0, $orderTotal - $totalPaid);
        $isLunas = $sisaTagihan <= 0;

        // Ambil semua pembayaran untuk order ini
        $payments = $order->payments()->orderBy('id')->get();

        // Format pesan nota
        $notaText = "*NOTA PEMBAYARAN ORDER #{$order->id}*\n\n";
        $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
        $notaText .= "📋 *Detail Order*\n";
        $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
        $notaText .= "Nama Pelanggan: {$order->nama_pelanggan}\n";
        $noHpVal = $order->no_hp ?: '-';
        $kategoriVal = $order->kategori ?: '-';
        $alamatVal = $order->alamat ?: '-';
        $notaText .= "No. HP: {$noHpVal}\n";
        $notaText .= "Kategori: {$kategoriVal}\n";
        $notaText .= "Alamat: {$alamatVal}\n\n";
        
        $notaText .= "💰 *Rincian Pembayaran*\n";
        $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
        $notaText .= "Total Tagihan: Rp " . number_format($orderTotal, 0, ',', '.') . "\n";
        $notaText .= "Total Dibayar: Rp " . number_format($totalPaid, 0, ',', '.') . "\n";
        $notaText .= "Sisa Tagihan: Rp " . number_format($sisaTagihan, 0, ',', '.') . "\n";
        $notaText .= "Status: *" . ($isLunas ? 'LUNAS ✅' : 'BELUM LUNAS ⏳') . "*\n\n";

        if ($payments->count() > 0) {
            $notaText .= "📝 *Riwayat Pembayaran*\n";
            $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
            foreach ($payments as $pay) {
                $tanggal = $pay->tanggal_bayar ? $pay->tanggal_bayar->format('d/m/Y') : '-';
                $notaText .= "• {$tanggal} - Rp " . number_format($pay->jumlah, 0, ',', '.');
                $notaText .= " ({$pay->metode})\n";
            }
            $notaText .= "\n";
        }

        $notaText .= "🔧 *Status Pengerjaan*\n";
        $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
        $statusLabels = [
            'order' => 'Order Baru',
            'on_progress' => 'Sedang Dikerjakan',
            'selesai' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $statusLabel = isset($statusLabels[$order->status]) ? $statusLabels[$order->status] : $order->status;
        $notaText .= "Status: *{$statusLabel}*\n";
        $keteranganVal = $order->keterangan ?: '-';
        $notaText .= "Keterangan: {$keteranganVal}\n\n";

        // Tambahkan pesan tambahan jika ada
        if (!empty($validated['pesan_tambahan'])) {
            $notaText .= "📩 *Pesan Tambahan*\n";
            $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
            $notaText .= $validated['pesan_tambahan'] . "\n\n";
        }

        $notaText .= "━━━━━━━━━━━━━━━━━━━━\n";
        $notaText .= "Terima kasih atas kepercayaan Anda!\n";
        $notaText .= "Kafa Advertising - Professional Signage & Neon Box";

        // Format nomor WA
        $nomorWa = \App\Helpers\FormatHelper::cleanWhatsappNumber($validated['nomor_wa']);

        // Buat URL WhatsApp dengan pesan yang sudah diformat
        $waUrl = 'https://wa.me/' . $nomorWa . '?text=' . urlencode($notaText);

        ActivityLogService::log(
            'send_whatsapp_nota',
            'pembayaran',
            "Kirim nota Order #{$order->id} ke WA {$validated['nomor_wa']}",
            $order->id
        );

        // Redirect ke halaman detail dengan pesan sukses dan URL WA
        $redirectRoute = $authUser->isCustomer() ? 'customer.order.detail' : 'pembayaran.detail.order';
        
        return redirect()->route($redirectRoute, $order->id)
            ->with('success', 'Nota berhasil disiapkan!')
            ->with('wa_url', $waUrl)
            ->with('nomor_wa', $validated['nomor_wa']);
    }

    /**
     * Admin: Verify uploaded receipt and optionally adjust order total.
     * Wrapped in DB::transaction for data consistency.
     */
    public function verifyReceipt(Request $request, Order $order)
    {
        // Ensure admin/staff user
        $authUser = Auth::guard('web')->user();
        if (!$authUser) {
            return redirect()->route('login.admin')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Validate inputs
        $validated = $request->validate([
            'new_total' => 'nullable|numeric|min:0|max:999999999999',
        ]);

        $order = DB::transaction(function () use ($validated, $order, $authUser) {
            // Re-fetch with lock to prevent race conditions
            $order = Order::lockForUpdate()->findOrFail($order->id);

            // Update order total if provided
            if (isset($validated['new_total'])) {
                $order->total = $validated['new_total'];
            }

            // Deduct stock if not yet deducted
            if (!$order->stock_deducted) {
                $order->loadMissing('items.product');
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $p = \App\Models\Product::lockForUpdate()->find($item->product_id);
                        if ($p) {
                            $p->decrement('stock', min($p->stock, $item->quantity));
                        }
                    }
                }
                $order->stock_deducted = true;
            }

            // Mark receipt as verified only if total tagihan is fully paid
            $isFullyPaid = ($order->grand_total - $order->total_dibayar) <= 0;
            $order->payment_status = $isFullyPaid ? 'verified' : 'pending';
            $order->payment_verified_by = $authUser->id;
            $order->payment_verified_at = $isFullyPaid ? now() : $order->payment_verified_at;
            $order->save();

            ActivityLogService::log(
                'verify_receipt',
                'pembayaran',
                "Verifikasi bukti pembayaran untuk Order #{$order->id}" . ($isFullyPaid ? ' (Lunas)' : ' (Sisa tagihan masih ada)'),
                $order->id
            );

            return $order;
        });

        OrderNotifier::receiptVerified($order->fresh());

        $message = ($order->grand_total - $order->total_dibayar) <= 0
            ? 'Bukti pembayaran berhasil diverifikasi (Lunas).'
            : 'Bukti diperiksa, namun sisa tagihan masih Rp ' . number_format($order->sisa_tagihan, 0, ',', '.') . '. Catat pembayaran untuk menandai Lunas.';

        return redirect()->route('pembayaran.detail.order', $order->id)
            ->with('success', $message);
    }

    public function rejectReceipt(Request $request, Order $order)
    {
        $authUser = Auth::guard('web')->user();
        if (!$authUser) {
            return redirect()->route('login.admin')->with('error', 'Silakan login terlebih dahulu.');
        }

        return DB::transaction(function () use ($order, $authUser) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            $order->payment_status = 'rejected';
            $order->payment_verified_by = $authUser->id;
            $order->payment_verified_at = now();
            $order->save();

            ActivityLogService::log(
                'reject_receipt',
                'pembayaran',
                "Tolak bukti pembayaran untuk Order #{$order->id}",
                $order->id
            );

            return redirect()->route('pembayaran.detail.order', $order->id)
                ->with('success', 'Bukti pembayaran berhasil ditolak.');
        });
    }

    public function customerUploadReceipt(UploadReceiptRequest $request, Order $order)
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (!$authUser) {
            return redirect()->route('login.customer')->with('error', 'Silakan login terlebih dahulu.');
        }
        // Ensure the customer can only access their own order
        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return redirect()->route('customer.dashboard')->with('error', 'Anda tidak memiliki akses ke order ini.');
        }

        $order = DB::transaction(function () use ($request, $order, $authUser) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($request->hasFile('bukti')) {
                // Delete old receipt if exists
                if ($order->receipt_path) {
                    Storage::disk('public')->delete('receipts/' . $order->receipt_path);
                }

                $file = $request->file('bukti');
                $filename = 'receipt_' . Str::uuid() . '.jpg';
                $this->compressAndStore($file->getRealPath(), 'receipts/' . $filename);

                $order->receipt_path = $filename;
                $order->payment_status = 'pending';
                $order->save();

                ActivityLogService::log(
                    'upload_receipt',
                    'pembayaran',
                    "Upload bukti pembayaran untuk Order #{$order->id}",
                    $order->id
                );
            }

            return $order;
        });

        if ($request->hasFile('bukti')) {
            OrderNotifier::receiptUploaded($order->fresh());
        }

        return redirect()->route($authUser->isCustomer() ? 'customer.order.detail' : 'pembayaran.detail.order', $order->id)
            ->with('success', 'Bukti pembayaran berhasil diunggah, menunggu verifikasi.');
    }

    /**
     * Compress image and store via Storage facade.
     * Output always in JPEG format for maximum compression, file size ≤ target KB.
     */
    private function compressAndStore(string $sourcePath, string $storagePath, int $maxKB = 1024): void
    {
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) {
            Storage::disk('public')->put($storagePath, file_get_contents($sourcePath));
            return;
        }

        $mime = $imageInfo['mime'];

        $img = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png'               => @imagecreatefrompng($sourcePath),
            'image/webp'              => @imagecreatefromwebp($sourcePath),
            default                   => false,
        };

        if (!$img) {
            Storage::disk('public')->put($storagePath, file_get_contents($sourcePath));
            return;
        }

        // Convert with white background for transparency
        $width  = imagesx($img);
        $height = imagesy($img);
        $canvas = imagecreatetruecolor($width, $height);
        $white  = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $img, 0, 0, 0, 0, $width, $height);
        imagedestroy($img);

        // Find best quality that fits under maxKB
        $maxBytes = $maxKB * 1024;
        $quality  = 85;

        do {
            ob_start();
            imagejpeg($canvas, null, $quality);
            $output = ob_get_clean();
            $quality -= 5;
        } while (strlen($output) > $maxBytes && $quality >= 20);

        imagedestroy($canvas);

        Storage::disk('public')->put($storagePath, $output);
    }
}