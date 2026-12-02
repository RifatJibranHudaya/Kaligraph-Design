<?php

namespace App\Http\Controllers;

use App\Exceptions\ShippingRateUnavailableException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingDestination;
use App\Services\CartService;
use App\Services\RajaOngkirService;
use App\Services\ShippingQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShippingController extends Controller
{
    public function __construct(
        protected RajaOngkirService $rajaOngkir,
        protected ShippingQuoteService $quoteService
    ) {
    }

    /**
     * Cari destinasi domestik (Direct Search) dengan cache DB lokal + guard kuota.
     */
    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q'     => 'required|string|min:3|max:100',
            'limit' => 'nullable|integer|min:1|max:25',
        ], [
            'q.required' => 'Masukkan minimal 3 karakter nama kota/kecamatan.',
            'q.min'      => 'Masukkan minimal 3 karakter nama kota/kecamatan.',
        ]);

        $keyword = trim($validated['q']);
        $limit = (int) ($validated['limit'] ?? 10);

        if (config('shop.shipping.provider', 'rajaongkir') === 'flat') {
            $local = ShippingDestination::searchCached($keyword, $limit)->map(fn (ShippingDestination $d) => [
                'id'               => $d->rajaongkir_id,
                'rajaongkir_id'    => $d->rajaongkir_id,
                'type'             => $d->type,
                'province_name'    => $d->province_name,
                'city_name'        => $d->city_name,
                'district_name'    => $d->district_name,
                'subdistrict_name' => $d->subdistrict_name,
                'postal_code'      => $d->postal_code,
                'label'            => $d->display_label,
            ])->values()->all();

            return response()->json([
                'status' => 'success',
                'data'   => $local,
            ]);
        }

        try {
            $results = $this->rajaOngkir->searchDestination($keyword, $limit);

            return response()->json([
                'status' => 'success',
                'data'   => $results,
            ]);
        } catch (ShippingRateUnavailableException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    /**
     * Hitung ongkos kirim untuk keranjang customer (pra-order / checkout preview).
     */
    public function cartQuote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => 'required|string|exists:shipping_destinations,rajaongkir_id',
        ], [
            'destination_id.required' => 'Tujuan pengiriman wajib dipilih.',
            'destination_id.exists'   => 'Tujuan pengiriman tidak valid. Silakan pilih ulang dari hasil pencarian.',
        ]);

        $user = Auth::guard('customer')->user();
        $cart = CartService::getOrCreateCart($user);
        $cart->load('items.product');

        if ($cart->items->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Keranjang belanja Anda kosong.',
            ], 422);
        }

        $destination = ShippingDestination::where('rajaongkir_id', $validated['destination_id'])->firstOrFail();
        $weightGram = $this->quoteService->calculateWeightGram($cart->items);

        return $this->buildQuoteResponse($destination, $weightGram, $user->id);
    }

    /**
     * Hitung ongkos kirim server-side untuk Order, Keranjang, atau Produk Beli Langsung.
     */
    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => 'required|string|exists:shipping_destinations,rajaongkir_id',
            'order_id'       => 'nullable|integer|exists:orders,id',
            'product_id'     => 'nullable|integer|exists:products,id',
            'quantity'       => 'nullable|integer|min:1|max:999',
        ], [
            'destination_id.required' => 'Tujuan pengiriman wajib dipilih.',
            'destination_id.exists'   => 'Tujuan pengiriman tidak valid. Silakan pilih ulang dari hasil pencarian.',
        ]);

        $user = Auth::guard('customer')->user() ?: Auth::guard('web')->user();
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $destination = ShippingDestination::where('rajaongkir_id', $validated['destination_id'])->firstOrFail();

        if (! empty($validated['order_id'])) {
            $order = Order::with('items.product')->findOrFail($validated['order_id']);
            if ($user->isCustomer() && (int) $order->user_id !== (int) $user->id) {
                return response()->json(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
            }
            if ($order->isShippingLocked()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Alamat tidak dapat diubah karena transaksi pembayaran sudah dibuat. Batalkan pesanan lalu buat ulang.',
                ], 409);
            }

            $weightGram = $this->quoteService->calculateWeightGram($order->items);
        } elseif (! empty($validated['product_id'])) {
            $product = Product::findOrFail($validated['product_id']);
            $qty = max(1, (int) ($validated['quantity'] ?? 1));
            $weightGram = $this->quoteService->calculateWeightGram([
                ['product' => $product, 'quantity' => $qty],
            ]);
        } else {
            $cart = CartService::getOrCreateCart($user);
            $cart->load('items.product');
            if ($cart->items->isEmpty()) {
                return response()->json(['status' => 'error', 'message' => 'Keranjang belanja kosong.'], 422);
            }
            $weightGram = $this->quoteService->calculateWeightGram($cart->items);
        }

        return $this->buildQuoteResponse($destination, $weightGram, $user->id);
    }

    private function buildQuoteResponse(ShippingDestination $destination, int $weightGram, ?int $userId): JsonResponse
    {
        try {
            $quote = $this->quoteService->quote($destination, $weightGram, $userId);

            return response()->json([
                'status'      => 'success',
                'quote_id'    => $quote['quote_id'],
                'weight_gram' => $quote['weight_gram'],
                'destination' => $quote['destination'],
                'rate_source' => $quote['rate_source'],
                'options'     => $quote['options'],
            ]);
        } catch (ShippingRateUnavailableException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 503);
        }
    }
}

