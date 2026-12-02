<?php

namespace App\Http\Controllers;

use App\Exceptions\ShippingRateUnavailableException;
use App\Models\Order;
use App\Models\ShippingDestination;
use App\Models\ShippingRate;
use App\Services\ActivityLogService;
use App\Services\MidtransService;
use App\Services\ShippingQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    /**
     * Display the dedicated Midtrans online payment page for an e-commerce order.
     */
    public function showPaymentPage(Order $order, ShippingQuoteService $quoteService)
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (! $authUser) {
            return redirect()->route('login.customer')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Customer can only access their own order
        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return redirect()->route('customer.dashboard')->with('error', 'Anda tidak memiliki akses ke pesanan ini.');
        }

        // Restrict Midtrans only to e-commerce products
        if (! $order->isEcommerce()) {
            return redirect()->route('customer.order.detail', $order->id)
                ->with('error', 'Pembayaran via Midtrans hanya tersedia untuk produk e-commerce.');
        }

        $order->load(['items.product.category', 'payments.user', 'branch']);

        $sisaTagihan = max(0, (int) $order->sisa_tagihan);
        $totalPaid = (int) $order->total_dibayar;
        $orderTotal = (int) $order->grand_total;
        $isLunas = $sisaTagihan <= 0;

        // Auto-sync status from Midtrans API if order has a pending Midtrans transaction
        if (! $isLunas && ! empty($order->midtrans_order_id) && MidtransService::isConfigured()) {
            try {
                $midtransService = new MidtransService();
                $syncResult = $midtransService->syncStatusFromMidtrans($order);
                if (! empty($syncResult['is_paid'])) {
                    $order->refresh();
                    $sisaTagihan = max(0, (int) $order->sisa_tagihan);
                    $totalPaid = (int) $order->total_dibayar;
                    $orderTotal = (int) $order->grand_total;
                    $isLunas = $sisaTagihan <= 0;
                }
            } catch (\Throwable $e) {
                Log::debug("Auto-sync status failed for order #{$order->id}: " . $e->getMessage());
            }
        }

        $hasShippingAddress = ! empty($order->shipping_province)
            && ! empty($order->shipping_detail)
            && $order->hasFrozenShipping();

        $isShippingLocked = $order->isShippingLocked();
        $orderWeightGram = (int) ($order->shipping_weight_gram ?: $quoteService->calculateWeightGram($order->items));

        // Ensure snap token is created if configured, order is active & unpaid, and shipping is frozen
        $snapToken = $order->snap_token;
        if ($hasShippingAddress
            && ! $isLunas
            && $order->status !== Order::STATUS_CANCELLED
            && empty($snapToken)
            && MidtransService::isConfigured()) {
            try {
                $midtransService = new MidtransService();
                $snapToken = $midtransService->createSnapToken($order, $sisaTagihan);
            } catch (\Throwable $e) {
                Log::warning("Could not auto-generate Snap token for Order #{$order->id}: " . $e->getMessage());
            }
        } elseif (! $hasShippingAddress) {
            $snapToken = null;
        }

        return view('customer.midtrans-payment', compact(
            'order',
            'orderTotal',
            'totalPaid',
            'sisaTagihan',
            'isLunas',
            'snapToken',
            'hasShippingAddress',
            'isShippingLocked',
            'orderWeightGram'
        ));
    }

    /**
     * Client-side Snap payment success confirmation endpoint.
     *
     * Payload dari browser TIDAK dipercaya. Endpoint ini hanya memicu
     * verifikasi ulang ke API Midtrans; pencatatan pembayaran dilakukan
     * oleh webhook / syncStatusFromMidtrans.
     */
    public function paymentSuccessCallback(Request $request, Order $order): JsonResponse
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (! $authUser) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        if (! MidtransService::isConfigured()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Midtrans belum dikonfigurasi.',
            ], 503);
        }

        $result = (new MidtransService())->syncStatusFromMidtrans($order);
        $order->refresh();

        $isPaid = (int) $order->sisa_tagihan <= 0;

        return response()->json([
            'status'       => $isPaid ? 'success' : ($result['status'] ?? 'pending'),
            'is_lunas'     => $isPaid,
            'is_paid'      => $isPaid,
            'message'      => $result['message'] ?? 'Status pembayaran diperbarui.',
            'order_status' => $order->status,
            'sisa_tagihan' => (int) $order->sisa_tagihan,
        ], $isPaid ? 200 : 202);
    }

    /**
     * Endpoint for customer/admin to trigger active status sync with Midtrans API.
     */
    public function syncCustomerPaymentStatus(Order $order): JsonResponse
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (! $authUser) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $midtransService = new MidtransService();
        $result = $midtransService->syncStatusFromMidtrans($order);

        $order->refresh();

        return response()->json([
            'status'             => $result['status'],
            'is_lunas'           => $order->sisa_tagihan <= 0,
            'total_dibayar'      => $order->total_dibayar,
            'sisa_tagihan'       => $order->sisa_tagihan,
            'payment_status'     => $order->payment_status,
            'order_status'       => $order->status,
            'order_status_label' => $order->status_label,
            'message'            => $result['message'],
        ]);
    }

    /**
     * Get or generate a Midtrans Snap Token for customer payment.
     */
    public function getSnapToken(Order $order): JsonResponse
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (! $authUser) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        // Customer can only access their own order, admin/staff can access any order
        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses ke pesanan ini.',
            ], 403);
        }

        // Restrict Midtrans only to e-commerce products
        if (! $order->isEcommerce() || ! $order->isMidtrans()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pembayaran via Midtrans hanya tersedia untuk produk e-commerce.',
            ], 403);
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pesanan ini telah dibatalkan.',
            ], 409);
        }

        // Check if shipping address is filled and shipping cost is frozen (> 0 & locked)
        if (empty($order->shipping_province) || empty($order->shipping_detail) || empty($order->shipping_regency)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Alamat pengiriman wajib diisi terlebih dahulu sebelum melakukan pembayaran Midtrans.',
            ], 422);
        }

        if (! $order->hasFrozenShipping()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Ongkos kirim belum dihitung dan dikunci. Silakan pilih tujuan serta layanan kurir terlebih dahulu.',
            ], 422);
        }

        if (! MidtransService::isConfigured()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Payment Gateway Midtrans belum dikonfigurasi oleh pengelola.',
            ], 503);
        }

        $sisaTagihan = max(0, (int) $order->sisa_tagihan);
        if ($sisaTagihan <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pesanan ini sudah lunas.',
            ], 400);
        }

        try {
            $midtransService = new MidtransService();
            $snapToken = $midtransService->createSnapToken($order, $sisaTagihan);

            return response()->json([
                'status'     => 'success',
                'snap_token' => $snapToken,
                'snap_url'   => MidtransService::getSnapUrl(),
                'client_key' => config('services.midtrans.client_key'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error fetching Snap Token: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal membuat tagihan pembayaran Midtrans: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save shipping address + lock shipping quote before Midtrans payment.
     */
    public function saveShippingAddress(Request $request, Order $order, ShippingQuoteService $quoteService): JsonResponse
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (! $authUser) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        // Appendix D: hanya untuk order e-commerce Midtrans
        if (! $order->isMidtrans() || ! $order->isEcommerce()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pengaturan ongkos kirim otomatis hanya berlaku untuk pesanan online Midtrans.',
            ], 422);
        }

        $provider = (string) config('shop.shipping.provider', 'rajaongkir');
        $hasQuotePayload = $request->filled('destination_id') && $request->filled('quote_id');

        if ($provider === 'rajaongkir' || $hasQuotePayload) {
            $validated = $request->validate([
                'destination_id'  => 'required|string|exists:shipping_destinations,rajaongkir_id',
                'quote_id'        => 'required|string|max:64',
                'courier'         => 'required|string|max:30',
                'service'         => 'required|string|max:40',
                'shipping_detail' => 'required|string|min:5|max:500',
            ], [
                'destination_id.required' => 'Tujuan pengiriman wajib dipilih.',
                'destination_id.exists'   => 'Tujuan pengiriman tidak ditemukan. Silakan pilih ulang.',
                'quote_id.required'       => 'Silakan pilih layanan kurir terlebih dahulu.',
                'shipping_detail.required'=> 'Alamat detail wajib diisi.',
                'shipping_detail.min'     => 'Alamat detail minimal 5 karakter.',
            ]);
        } else {
            // Mode `flat` khusus test legacy tanpa payload RajaOngkir
            $validated = $request->validate([
                'shipping_province' => 'required|string|max:100',
                'shipping_regency'  => 'required|string|max:150',
                'shipping_district' => 'required|string|max:150',
                'shipping_village'  => 'required|string|max:150',
                'shipping_detail'   => 'required|string|max:500',
            ]);
        }

        try {
            $result = DB::transaction(function () use ($order, $validated, $authUser, $quoteService, $provider, $hasQuotePayload) {
                /** @var Order $lockedOrder */
                $lockedOrder = Order::with('items.product')->lockForUpdate()->findOrFail($order->id);

                if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                    return [
                        'error'  => true,
                        'status' => 409,
                        'message'=> 'Pesanan ini telah dibatalkan dan tidak dapat diubah.',
                    ];
                }

                // Keputusan #2: Kunci alamat setelah ongkir dibekukan atau Snap Token terbit
                if ($lockedOrder->isShippingLocked()) {
                    return [
                        'error'  => true,
                        'status' => 409,
                        'message'=> 'Alamat tidak dapat diubah karena transaksi pembayaran sudah dibuat. Batalkan pesanan lalu buat ulang.',
                    ];
                }

                if ($provider === 'rajaongkir' || $hasQuotePayload) {
                    $option = $quoteService->resolveOption(
                        $validated['quote_id'],
                        $validated['destination_id'],
                        $validated['courier'],
                        $validated['service'],
                        $authUser->isCustomer() ? $authUser->id : null
                    );

                    $dest = ShippingDestination::where('rajaongkir_id', $validated['destination_id'])->firstOrFail();

                    $province = $dest->province_name;
                    $regency = $dest->city_name;
                    $district = $dest->district_name ?: '-';
                    $village = $dest->subdistrict_name ?: '-';
                    $postalCode = $dest->postal_code;
                    $shippingCost = (int) $option['cost'];
                    $shippingAreaName = trim(implode(', ', array_filter([$district !== '-' ? $district : null, $regency])));

                    $fullAddress = implode(', ', array_filter([
                        trim($validated['shipping_detail']),
                        $village !== '-' ? $village : null,
                        $district !== '-' ? $district : null,
                        $regency,
                        $province,
                        $postalCode,
                    ]));

                    $lockedOrder->update([
                        'shipping_province'       => $province,
                        'shipping_regency'        => $regency,
                        'shipping_district'       => $district,
                        'shipping_village'        => $village,
                        'shipping_detail'         => trim($validated['shipping_detail']),
                        'shipping_postal_code'    => $postalCode,
                        'shipping_destination_id' => $dest->rajaongkir_id,
                        'shipping_courier'        => $option['courier'],
                        'shipping_service'        => $option['service'],
                        'shipping_etd'            => $option['etd'],
                        'shipping_weight_gram'    => $option['weight_gram'],
                        'shipping_rate_source'    => $option['rate_source'],
                        'shipping_quote_ref'      => $option['quote_ref'],
                        'shipping_cost'           => $shippingCost,
                        'shipping_locked_at'      => now(),
                        'alamat'                  => $fullAddress,
                        'snap_token'              => null,
                    ]);
                } else {
                    // Mode `flat` (keputusan #1: seluruh Indonesia terlayani, tanpa 422 luar Jawa Tengah)
                    $rate = ShippingRate::findByRegencyName($validated['shipping_regency']);
                    $shippingCost = ($rate && (int) $rate->biaya_kirim > 0) ? (int) $rate->biaya_kirim : 20000;
                    $shippingAreaName = $rate ? $rate->area_name : $validated['shipping_regency'];
                    $weightGram = $quoteService->calculateWeightGram($lockedOrder->items);

                    $fullAddress = implode(', ', array_filter([
                        $validated['shipping_detail'],
                        $validated['shipping_village'],
                        $validated['shipping_district'],
                        $validated['shipping_regency'],
                        $validated['shipping_province'],
                    ]));

                    $lockedOrder->update(array_merge($validated, [
                        'shipping_cost'        => $shippingCost,
                        'shipping_weight_gram' => $weightGram,
                        'shipping_rate_source' => 'flat',
                        'shipping_locked_at'   => now(),
                        'alamat'               => $fullAddress,
                        'snap_token'           => null,
                    ]));
                }

                return [
                    'error'              => false,
                    'order'              => $lockedOrder->fresh(),
                    'full_address'       => $fullAddress,
                    'shipping_cost'      => $shippingCost,
                    'shipping_area_name' => $shippingAreaName,
                ];
            });
        } catch (ShippingRateUnavailableException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 503);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        if (! empty($result['error'])) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['message'],
            ], $result['status']);
        }

        /** @var Order $savedOrder */
        $savedOrder = $result['order'];
        $shippingCost = (int) $result['shipping_cost'];
        $fullAddress = $result['full_address'];

        // Generate fresh Snap token ONCE after shipping is frozen
        $snapToken = null;
        $sisaTagihan = max(0, (int) $savedOrder->sisa_tagihan);
        if ($sisaTagihan > 0 && MidtransService::isConfigured()) {
            try {
                $midtransService = new MidtransService();
                $snapToken = $midtransService->createSnapToken($savedOrder, $sisaTagihan);
            } catch (\Throwable $e) {
                Log::warning("Could not auto-generate Snap token for Order #{$savedOrder->id} after address update: " . $e->getMessage());
            }
        }

        return response()->json([
            'status'                  => 'success',
            'message'                 => 'Alamat dan layanan pengiriman berhasil dikunci! Tombol pembayaran Midtrans kini telah aktif.',
            'alamat'                  => $fullAddress,
            'snap_token'              => $snapToken,
            'shipping_cost'           => $shippingCost,
            'shipping_area'           => $result['shipping_area_name'],
            'shipping_courier'        => $savedOrder->shipping_courier,
            'shipping_service'        => $savedOrder->shipping_service,
            'shipping_etd'            => $savedOrder->shipping_etd,
            'shipping_weight_gram'    => $savedOrder->shipping_weight_gram,
            'shipping_locked_at'      => optional($savedOrder->shipping_locked_at)->toIso8601String(),
            'shipping_cost_formatted' => 'Rp ' . number_format($shippingCost, 0, ',', '.'),
            'grand_total'             => $savedOrder->grand_total,
            'area_covered'            => $shippingCost > 0,
        ]);
    }

    /**
     * Admin action: Buka kunci alamat & ongkir jika belum ada pembayaran (§3.8).
     */
    public function unlockShipping(Order $order)
    {
        $authUser = Auth::guard('web')->user();
        if (! $authUser) {
            return redirect()->route('login.admin')->with('error', 'Silakan login terlebih dahulu.');
        }

        $outcome = DB::transaction(function () use ($order) {
            /** @var Order $locked */
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if ($locked->total_dibayar > 0 || $locked->payment_status === 'verified') {
                return ['ok' => false, 'message' => 'Pesanan sudah memiliki pembayaran dan tidak boleh dibuka kuncinya.'];
            }

            if ($locked->status === Order::STATUS_CANCELLED) {
                return ['ok' => false, 'message' => 'Pesanan sudah dibatalkan.'];
            }

            if (! empty($locked->midtrans_order_id) && MidtransService::isConfigured()) {
                (new MidtransService())->expireTransaction($locked);
            }

            $locked->update([
                'midtrans_order_id'  => null,
                'snap_token'         => null,
                'shipping_locked_at' => null,
                'shipping_quote_ref' => null,
            ]);

            ActivityLogService::log(
                'unlock_shipping',
                'pembayaran',
                "Admin membuka kunci alamat & ongkir Order #{$locked->id} untuk hitung ulang",
                $locked->id
            );

            return ['ok' => true, 'message' => 'Kunci alamat & ongkir berhasil dibuka. Transaksi Midtrans lama (jika ada) telah dinonaktifkan.'];
        });

        return back()->with($outcome['ok'] ? 'success' : 'error', $outcome['message']);
    }

    /**
     * Webhook notification endpoint called by Midtrans.
     */
    public function webhook(Request $request): JsonResponse
    {
        if ($request->isMethod('get')) {
            return response()->json([
                'status'     => 'ok',
                'message'    => 'Midtrans Webhook endpoint is active and ready to receive POST notifications.',
                'configured' => MidtransService::isConfigured(),
            ], 200);
        }

        $payload = $request->all();
        Log::info('Midtrans Webhook Received', $payload);

        // Handle Midtrans portal test ping / handshake
        if (
            (isset($payload['status_code']) && $payload['status_code'] == '200' && ! isset($payload['signature_key'])) ||
            (isset($payload['order_id']) && (str_starts_with($payload['order_id'], 'payment_notif_test') || str_contains($payload['order_id'], 'test_')))
        ) {
            return response()->json(['status' => 'ok', 'message' => 'Midtrans ping/test acknowledged'], 200);
        }

        try {
            $midtransService = new MidtransService();
            $result = $midtransService->handleNotification($payload);

            return response()->json($result, $result['status'] === 'error' ? 400 : 200);
        } catch (\Throwable $e) {
            Log::error('Midtrans Webhook Exception: ' . $e->getMessage(), $payload);

            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
