<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\OrderNotifier;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatusOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'branch', 'items.product', 'payments'])->latest('id');

        // Filter by payment method submodule (manual / midtrans)
        $submodule = $request->get('submodule', 'semua');
        if ($submodule === 'manual') {
            $query->where(function ($q) {
                $q->where('payment_method', 'manual')
                  ->orWhereNull('payment_method');
            });
        } elseif ($submodule === 'midtrans') {
            $query->where('payment_method', 'midtrans');
        }

        // Filter by status tab
        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status', $request->status);
        }

        // Search by customer name or order id
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(15);

        // Counts per status for tab badges (respect submodule filter)
        $countBase = Order::query();
        if ($submodule === 'manual') {
            $countBase->where(function ($q) {
                $q->where('payment_method', 'manual')
                  ->orWhereNull('payment_method');
            });
        } elseif ($submodule === 'midtrans') {
            $countBase->where('payment_method', 'midtrans');
        }

        $statusCounts = [
            'semua'       => (clone $countBase)->count(),
            'order'       => (clone $countBase)->where('status', 'order')->count(),
            'on_progress' => (clone $countBase)->where('status', 'on_progress')->count(),
            'dikemas'     => (clone $countBase)->where('status', 'dikemas')->count(),
            'dikirim'     => (clone $countBase)->where('status', 'dikirim')->count(),
            'selesai'     => (clone $countBase)->where('status', 'selesai')->count(),
            'cancelled'   => (clone $countBase)->where('status', 'cancelled')->count(),
        ];

        // Submodule counts (all statuses)
        $submoduleCounts = [
            'semua'    => Order::count(),
            'manual'   => Order::where(function ($q) {
                $q->where('payment_method', 'manual')->orWhereNull('payment_method');
            })->count(),
            'midtrans' => Order::where('payment_method', 'midtrans')->count(),
        ];

        // Fetch categories for option values in new order modal
        $categories = Category::active()->ordered()->get();

        return view('status-order.index', compact('orders', 'statusCounts', 'categories', 'submoduleCounts'));
    }

    /**
     * Update order status. Uses OrderService for stock handling on cancel/un-cancel.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:order,on_progress,dikemas,dikirim,selesai,cancelled',
        ]);

        $oldStatus = $order->status_label;
        $oldRawStatus = $order->status;

        try {
            $order = OrderService::updateStatus($order, $validated['status']);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        $newStatus = $order->status_label;

        ActivityLogService::log(
            'update_order_status',
            'status_order',
            "Status Order #{$order->id} diubah dari '{$oldStatus}' menjadi '{$newStatus}'",
            $order->id
        );

        if ($oldRawStatus !== $order->status) {
            OrderNotifier::statusUpdated($order, $oldStatus, $newStatus);
        }

        return back()->with('success', "Status Order #{$order->id} berhasil diubah menjadi '{$newStatus}'.");
    }

    /**
     * Create new order from admin panel.
     * Uses FormRequest for validation. Total sanitized server-side.
     */
    public function store(StoreOrderRequest $request)
    {
        $validated = $request->validated();

        $validated['status'] = 'order';
        
        // Match customer user_id by phone number or name
        $userId = null;
        if (!empty($validated['no_hp'])) {
            $customer = User::where(function ($query) {
                    $query->where('user_type', 'customer')
                          ->orWhere('level', 'customer');
                })
                ->where('phone', $validated['no_hp'])
                ->first();
            
            if ($customer) {
                $userId = $customer->id;
            }
        }
        
        // Fallback: search by name
        if (!$userId && !empty($validated['nama_pelanggan'])) {
            $customer = User::where(function ($query) {
                    $query->where('user_type', 'customer')
                          ->orWhere('level', 'customer');
                })
                ->where('username', $validated['nama_pelanggan'])
                ->first();
            
            if ($customer) {
                $userId = $customer->id;
            }
        }
        
        $validated['user_id'] = $userId ?? auth()->id();

        try {
            $order = OrderService::createFromAdmin($validated, $validated['user_id']);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLogService::log(
            'create_order',
            'status_order',
            "Order #{$order->id} dibuat untuk '{$order->nama_pelanggan}' (Total: Rp " . number_format($order->total, 0, ',', '.') . ")",
            $order->id
        );

        OrderNotifier::orderCreated($order, 'Input Admin');

        return back()->with('success', "Order #{$order->id} berhasil dibuat.");
    }

    /**
     * Simpan nomor resi dan kurir pengiriman oleh admin.
     */
    public function saveResi(Request $request, Order $order)
    {
        $validated = $request->validate([
            'kurir'       => 'required|string|max:50',
            'nomor_resi'  => 'required|string|max:100',
        ], [
            'kurir.required'      => 'Nama kurir wajib diisi.',
            'nomor_resi.required' => 'Nomor resi wajib diisi.',
        ]);

        $order->update($validated);

        ActivityLogService::log(
            'update_resi',
            'status_order',
            "Resi Order #{$order->id} diperbarui: [{$validated['kurir']}] {$validated['nomor_resi']}",
            $order->id
        );

        OrderNotifier::shippingUpdated($order->fresh());

        return back()->with('success', "Nomor resi berhasil disimpan: {$validated['kurir']} - {$validated['nomor_resi']}");
    }

    /**
     * AJAX: Cek status pembayaran Midtrans langsung ke API Midtrans (untuk admin).
     */
    public function checkMidtransStatus(Order $order)
    {
        if ($order->payment_method !== 'midtrans' && !$order->snap_token) {
            return response()->json(['status' => 'error', 'message' => 'Bukan order Midtrans.'], 400);
        }

        // Coba sinkronkan status secara real-time dari Midtrans API jika ada identifier
        $syncMsg = null;
        if (!empty($order->midtrans_order_id) && \App\Services\MidtransService::isConfigured()) {
            try {
                $service = new \App\Services\MidtransService();
                $res = $service->syncStatusFromMidtrans($order);
                $syncMsg = $res['message'] ?? null;
                $order->refresh();
            } catch (\Throwable $e) {
                $syncMsg = 'Sinkronisasi gagal: ' . $e->getMessage();
            }
        }

        return response()->json([
            'order_id'       => $order->id,
            'payment_status' => $order->payment_status ?? 'unknown',
            'payment_method' => $order->payment_method,
            'total'          => $order->total,
            'total_dibayar'  => $order->total_dibayar,
            'sisa_tagihan'   => $order->sisa_tagihan,
            'snap_token'     => $order->snap_token ? '✓ Token tersedia' : '✗ Belum ada token',
            'is_lunas'       => $order->sisa_tagihan <= 0,
            'sync_message'   => $syncMsg,
        ]);
    }

    /**
     * AJAX Autocomplete search for customers from registered customer users & past orders.
     */
    public function searchPelanggan(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (empty($q)) {
            return response()->json([]);
        }

        // Search in registered customers
        $customers = User::where(function ($query) {
                $query->where('user_type', 'customer')
                      ->orWhere('level', 'customer');
            })
            ->where(function ($query) use ($q) {
                $query->where('username', 'LIKE', "%{$q}%")
                      ->orWhere('email', 'LIKE', "%{$q}%")
                      ->orWhere('phone', 'LIKE', "%{$q}%");
            })
            ->limit(10)
            ->get(['id', 'username', 'email', 'phone']);

        $customerNames = $customers->pluck('username')->toArray();

        // Search distinct from past orders if space allows
        $pastOrders = collect();
        if ($customers->count() < 10) {
            $pastOrders = Order::whereNotNull('nama_pelanggan')
                ->where('nama_pelanggan', '!=', '')
                ->where('nama_pelanggan', 'LIKE', "%{$q}%")
                ->whereNotIn('nama_pelanggan', $customerNames)
                ->select('nama_pelanggan', 'no_hp', 'alamat')
                ->distinct()
                ->limit(10 - $customers->count())
                ->get();
        }

        $results = [];

        foreach ($customers as $c) {
            $results[] = [
                'type'   => 'Pelanggan Terdaftar',
                'nama'   => $c->username,
                'no_hp'  => $c->phone ?: '',
                'email'  => $c->email ?: '',
                'alamat' => '',
            ];
        }

        foreach ($pastOrders as $po) {
            $results[] = [
                'type'   => 'Riwayat Pesanan',
                'nama'   => $po->nama_pelanggan,
                'no_hp'  => $po->no_hp ?: '',
                'email'  => '',
                'alamat' => $po->alamat ?: '',
            ];
        }

        return response()->json($results);
    }
}
