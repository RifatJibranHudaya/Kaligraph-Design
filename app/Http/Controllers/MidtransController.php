<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ShippingRestriction;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    /**
     * Display the dedicated Midtrans online payment page for an e-commerce order.
     */
    public function showPaymentPage(Order $order)
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (!$authUser) {
            return redirect()->route('login.customer')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Customer can only access their own order
        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return redirect()->route('customer.dashboard')->with('error', 'Anda tidak memiliki akses ke pesanan ini.');
        }

        // Restrict Midtrans only to e-commerce products
        if (!$order->isEcommerce()) {
            return redirect()->route('customer.order.detail', $order->id)
                ->with('error', 'Pembayaran via Midtrans hanya tersedia untuk produk e-commerce.');
        }

        $order->load(['items.product.category', 'payments.user']);

        $sisaTagihan = max(0, (int) $order->sisa_tagihan);
        $totalPaid = (int) $order->total_dibayar;
        $orderTotal = (int) $order->grand_total;
        $isLunas = $sisaTagihan <= 0;

        // Auto-sync status from Midtrans API if order has a pending Midtrans transaction
        if (!$isLunas && !empty($order->midtrans_order_id) && MidtransService::isConfigured()) {
            try {
                $midtransService = new MidtransService();
                $syncResult = $midtransService->syncStatusFromMidtrans($order);
                if (!empty($syncResult['is_paid'])) {
                    $order->refresh();
                    $sisaTagihan = max(0, (int) $order->sisa_tagihan);
                    $totalPaid = (int) $order->total_dibayar;
                    $isLunas = $sisaTagihan <= 0;
                }
            } catch (\Throwable $e) {
                Log::debug("Auto-sync status failed for order #{$order->id}: " . $e->getMessage());
            }
        }

        $hasShippingAddress = !empty($order->shipping_province) && !empty($order->shipping_detail) && (int) $order->shipping_cost > 0;

        // Ensure snap token is created if configured, order is not yet paid, and address is filled
        $snapToken = $order->snap_token;
        if ($hasShippingAddress && !$isLunas && empty($snapToken) && MidtransService::isConfigured()) {
            try {
                $midtransService = new MidtransService();
                $snapToken = $midtransService->createSnapToken($order, $sisaTagihan);
            } catch (\Throwable $e) {
                Log::warning("Could not auto-generate Snap token for Order #{$order->id}: " . $e->getMessage());
            }
        } elseif (!$hasShippingAddress) {
            $snapToken = null;
        }

        return view('customer.midtrans-payment', compact(
            'order',
            'orderTotal',
            'totalPaid',
            'sisaTagihan',
            'isLunas',
            'snapToken',
            'hasShippingAddress'
        ))->with('blockedShipping', ShippingRestriction::blockedSummary());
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
        if (!$authUser) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        if (!MidtransService::isConfigured()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Midtrans belum dikonfigurasi.',
            ], 503);
        }

        $result = (new MidtransService())->syncStatusFromMidtrans($order);
        $order->refresh();

        $isPaid = (int) $order->sisa_tagihan <= 0;

        return response()->json([
            'status'        => $isPaid ? 'success' : ($result['status'] ?? 'pending'),
            'is_lunas'      => $isPaid,
            'is_paid'       => $isPaid,
            'message'       => $result['message'] ?? 'Status pembayaran diperbarui.',
            'order_status'  => $order->status,
            'sisa_tagihan'  => (int) $order->sisa_tagihan,
        ], $isPaid ? 200 : 202);
    }

    /**
     * Endpoint for customer/admin to trigger active status sync with Midtrans API.
     */
    public function syncCustomerPaymentStatus(Order $order): JsonResponse
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (!$authUser) {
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
        if (!$authUser) {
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
        if (!$order->isEcommerce()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pembayaran via Midtrans hanya tersedia untuk produk e-commerce.',
            ], 403);
        }

        // Check if shipping address is filled and covered before allowing payment
        if (empty($order->shipping_province) || empty($order->shipping_detail) || empty($order->shipping_regency)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Alamat pengiriman wajib diisi terlebih dahulu sebelum melakukan pembayaran Midtrans.',
            ], 422);
        }

        if (ShippingRestriction::isBlocked(null, $order->shipping_province, null, $order->shipping_regency)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Wilayah pengiriman pesanan ini belum terjangkau layanan pengiriman kami.',
            ], 422);
        }

        if ((int) $order->shipping_cost <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Wilayah pengiriman belum tercover oleh layanan kami atau ongkir belum valid.',
            ], 422);
        }

        if (!MidtransService::isConfigured()) {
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
     * Save shipping address for an order before Midtrans payment.
     */
    public function saveShippingAddress(Request $request, Order $order): JsonResponse
    {
        $authUser = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (!$authUser) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        if ($authUser->isCustomer() && $order->user_id !== $authUser->id) {
            return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'shipping_province'    => 'required|string|max:100',
            'shipping_regency'     => 'required|string|max:150',
            'shipping_district'    => 'required|string|max:150',
            'shipping_village'     => 'required|string|max:150',
            'shipping_detail'      => 'required|string|max:500',
            'shipping_province_id' => 'nullable|string|max:20',
            'shipping_regency_id'  => 'nullable|string|max:20',
        ]);

        // ID wilayah hanya untuk validasi restriksi, bukan kolom order.
        $provinceId = (string) $request->input('shipping_province_id', '');
        $regencyId  = (string) $request->input('shipping_regency_id', '');

        if (ShippingRestriction::isBlocked(
            $provinceId !== '' ? $provinceId : null,
            $validated['shipping_province'],
            $regencyId !== '' ? $regencyId : null,
            $validated['shipping_regency']
        )) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Wilayah tujuan belum terjangkau layanan pengiriman kami. Silakan pilih alamat lain.',
            ], 422);
        }

        unset($validated['shipping_province_id'], $validated['shipping_regency_id']);

        // Cari ongkir dari master tarif lokal, atau gunakan tarif pengiriman nasional default (seluruh Indonesia).
        $resolved = \App\Models\ShippingRate::resolveForRegency($validated['shipping_regency']);

        $shippingCost     = (int) $resolved['biaya_kirim'];
        $shippingAreaName = $resolved['area_name'];

        $order->update(array_merge($validated, [
            'shipping_cost' => $shippingCost,
        ]));

        // Build full alamat string from all fields
        $fullAddress = implode(', ', array_filter([
            $validated['shipping_detail'],
            $validated['shipping_village'],
            $validated['shipping_district'],
            $validated['shipping_regency'],
            $validated['shipping_province'],
        ]));
        $order->update(['alamat' => $fullAddress]);

        // Reset snap token so newly generated token will include customer and address details
        $order->snap_token = null;
        $order->save();

        // Generate fresh Snap token if Midtrans is configured and order is unpaid
        $snapToken = null;
        $sisaTagihan = max(0, (int) $order->sisa_tagihan);
        if ($sisaTagihan > 0 && MidtransService::isConfigured()) {
            try {
                $midtransService = new MidtransService();
                $snapToken = $midtransService->createSnapToken($order, $sisaTagihan);
            } catch (\Throwable $e) {
                Log::warning("Could not auto-generate Snap token for Order #{$order->id} after address update: " . $e->getMessage());
            }
        }

        return response()->json([
            'status'        => 'success',
            'message'       => 'Alamat pengiriman berhasil disimpan! Tombol pembayaran Midtrans kini telah aktif.',
            'alamat'        => $fullAddress,
            'snap_token'    => $snapToken,
            'shipping_cost' => $shippingCost,
            'shipping_area' => $shippingAreaName,
            'shipping_cost_formatted' => $shippingCost > 0 ? 'Rp ' . number_format($shippingCost, 0, ',', '.') : null,
            'area_covered'  => $shippingCost > 0,
        ]);
    }

    /**
     * Webhook notification endpoint called by Midtrans.
     */
    public function webhook(Request $request): JsonResponse
    {
        if ($request->isMethod('get')) {
            return response()->json([
                'status'  => 'ok',
                'message' => 'Midtrans Webhook endpoint is active and ready to receive POST notifications.',
                'configured' => MidtransService::isConfigured(),
            ], 200);
        }

        $payload = $request->all();
        Log::info('Midtrans Webhook Received', $payload);

        // Handle Midtrans portal test ping / handshake
        if (
            (isset($payload['status_code']) && $payload['status_code'] == '200' && !isset($payload['signature_key'])) ||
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
