<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingDestination;
use App\Services\ActivityLogService;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\OrderNotifier;
use App\Services\ShippingQuoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    /**
     * Display the customer's cart.
     */
    public function index(ShippingQuoteService $quoteService)
    {
        $user = Auth::guard('customer')->user();
        $cart = CartService::getOrCreateCart($user);
        $cart->load('items.product.category');
        $cartWeightGram = $quoteService->calculateWeightGram($cart->items);

        return view('customer.cart', compact('cart', 'cartWeightGram'));
    }

    /**
     * Add a product to cart.
     * Price is always fetched from the server (never trusted from frontend).
     */
    public function addItem(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity'   => 'nullable|integer|min:1|max:999',
        ]);

        $user = Auth::guard('customer')->user();
        $quantity = $validated['quantity'] ?? 1;

        // Verify product is active and ecommerce before adding
        $product = Product::active()->find($validated['product_id']);
        if (!$product || !$product->isEcommerce()) {
            return back()->with('error', 'Produk ini hanya dapat dipesan melalui konsultasi WhatsApp.');
        }

        try {
            CartService::addItem($user, $validated['product_id'], $quantity);
            return back()->with('success', "'{$product->nama}' berhasil ditambahkan ke keranjang.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update item quantity in cart.
     */
    public function updateItem(Request $request, CartItem $cartItem)
    {
        $user = Auth::guard('customer')->user();
        $cart = CartService::getOrCreateCart($user);

        // Ensure cart item belongs to this user's cart
        if ($cartItem->cart_id !== $cart->id) {
            return back()->with('error', 'Item tidak ditemukan dalam keranjang Anda.');
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:0|max:999',
        ]);

        try {
            CartService::updateItem($cartItem, $validated['quantity']);
            
            if ($validated['quantity'] <= 0) {
                return back()->with('success', 'Item berhasil dihapus dari keranjang.');
            }

            return back()->with('success', 'Jumlah item berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Remove item from cart.
     */
    public function removeItem(CartItem $cartItem)
    {
        $user = Auth::guard('customer')->user();
        $cart = CartService::getOrCreateCart($user);

        // Ensure cart item belongs to this user's cart
        if ($cartItem->cart_id !== $cart->id) {
            return back()->with('error', 'Item tidak ditemukan dalam keranjang Anda.');
        }

        $productName = $cartItem->product->nama ?? 'Item';
        CartService::removeItem($cartItem);

        return back()->with('success', "'{$productName}' berhasil dihapus dari keranjang.");
    }

    /**
     * Checkout: Convert cart to order.
     * All calculations happen server-side. Stock is deducted atomically.
     */
    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'alamat'          => 'nullable|string|max:500',
            'keterangan'      => 'nullable|string|max:1000',
            'destination_id'  => 'nullable|string|exists:shipping_destinations,rajaongkir_id',
            'quote_id'        => 'required_with:destination_id|nullable|string|max:64',
            'courier'         => 'required_with:destination_id|nullable|string|max:30',
            'service'         => 'required_with:destination_id|nullable|string|max:40',
            'shipping_detail' => 'required_with:destination_id|nullable|string|min:5|max:500',
        ], [
            'destination_id.exists'        => 'Tujuan pengiriman tidak valid.',
            'quote_id.required_with'       => 'Silakan hitung dan pilih layanan ongkos kirim terlebih dahulu.',
            'courier.required_with'        => 'Silakan pilih kurir pengiriman terlebih dahulu.',
            'service.required_with'        => 'Silakan pilih layanan kurir terlebih dahulu.',
            'shipping_detail.required_with'=> 'Alamat detail wajib diisi jika memilih pengiriman.',
        ]);

        $user = Auth::guard('customer')->user();

        try {
            $order = CartService::checkout($user, [
                'alamat'          => $validated['alamat'] ?? '',
                'keterangan'      => $validated['keterangan'] ?? null,
                'destination_id'  => $validated['destination_id'] ?? null,
                'quote_id'        => $validated['quote_id'] ?? null,
                'courier'         => $validated['courier'] ?? null,
                'service'         => $validated['service'] ?? null,
                'shipping_detail' => $validated['shipping_detail'] ?? null,
            ]);

            ActivityLogService::log(
                'checkout',
                'order',
                "Customer checkout: Order #{$order->id} (Total: Rp " . number_format($order->total, 0, ',', '.') . ", Ongkir: Rp " . number_format($order->shipping_cost ?? 0, 0, ',', '.') . ")",
                $order->id
            );

            OrderNotifier::orderCreated($order, 'Checkout Online');

            if ($order->isEcommerce()) {
                return redirect()->route('customer.order.midtrans', $order->id)
                    ->with('success', "Pesanan #{$order->id} berhasil dibuat! Silakan selesaikan pembayaran online via Midtrans.");
            }

            return redirect()->route('customer.order.detail', $order->id)
                ->with('success', "Pesanan #{$order->id} berhasil dibuat! Total: Rp " . number_format($order->total, 0, ',', '.'));

        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Instant Buy / Direct Checkout with Midtrans for an E-Commerce Product.
     * Snap token hanya dibuat jika ongkir sudah dikunci (mencegah bug K1 token tanpa ongkir).
     */
    public function instantBuy(Request $request, Product $product, ShippingQuoteService $quoteService)
    {
        $validated = $request->validate([
            'quantity'        => 'nullable|integer|min:1|max:999',
            'destination_id'  => 'nullable|string|exists:shipping_destinations,rajaongkir_id',
            'quote_id'        => 'required_with:destination_id|nullable|string|max:64',
            'courier'         => 'required_with:destination_id|nullable|string|max:30',
            'service'         => 'required_with:destination_id|nullable|string|max:40',
            'shipping_detail' => 'required_with:destination_id|nullable|string|min:5|max:500',
        ]);
        $quantity = $validated['quantity'] ?? 1;

        $user = Auth::guard('customer')->user();
        if (! $user) {
            return response()->json([
                'status'    => 'unauthenticated',
                'login_url' => route('login.customer', ['redirect' => url()->previous()]),
                'message'   => 'Silakan login akun pelanggan terlebih dahulu untuk melanjutkan pembayaran.',
            ], 401);
        }

        if (! $product->is_active || ! $product->isEcommerce()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Produk ini tidak tersedia untuk pembelian langsung.',
            ], 400);
        }

        if ($product->stock < $quantity) {
            return response()->json([
                'status'  => 'error',
                'message' => "Stok produk tidak mencukupi (tersedia: {$product->stock}).",
            ], 400);
        }

        try {
            $unitPrice = (int) $product->harga_default;
            $serverTotal = $unitPrice * $quantity;
            $weightGram = $quoteService->calculateWeightGram([
                ['product' => $product, 'quantity' => $quantity],
            ]);

            $shippingFields = [
                'shipping_weight_gram' => $weightGram,
                'shipping_cost'        => 0,
                'alamat'               => '',
            ];
            $hasFrozenShipping = false;

            if (! empty($validated['destination_id'])) {
                $option = $quoteService->resolveOption(
                    (string) $validated['quote_id'],
                    (string) $validated['destination_id'],
                    (string) $validated['courier'],
                    (string) $validated['service'],
                    $user->id
                );
                $dest = ShippingDestination::where('rajaongkir_id', (string) $validated['destination_id'])->firstOrFail();
                $detail = trim((string) $validated['shipping_detail']);
                $fullAddress = implode(', ', array_filter([
                    $detail,
                    $dest->subdistrict_name,
                    $dest->district_name,
                    $dest->city_name,
                    $dest->province_name,
                    $dest->postal_code,
                ]));

                $shippingFields = [
                    'shipping_province'       => $dest->province_name,
                    'shipping_regency'        => $dest->city_name,
                    'shipping_district'       => $dest->district_name ?: '-',
                    'shipping_village'        => $dest->subdistrict_name ?: '-',
                    'shipping_detail'         => $detail,
                    'shipping_postal_code'    => $dest->postal_code,
                    'shipping_destination_id' => $dest->rajaongkir_id,
                    'shipping_courier'        => $option['courier'],
                    'shipping_service'        => $option['service'],
                    'shipping_etd'            => $option['etd'],
                    'shipping_weight_gram'    => $option['weight_gram'],
                    'shipping_rate_source'    => $option['rate_source'],
                    'shipping_quote_ref'      => $option['quote_ref'],
                    'shipping_cost'           => (int) $option['cost'],
                    'shipping_locked_at'      => now(),
                    'alamat'                  => $fullAddress,
                ];
                $hasFrozenShipping = true;
            }

            $order = DB::transaction(function () use ($user, $product, $quantity, $unitPrice, $serverTotal, $shippingFields) {
                $p = Product::lockForUpdate()->findOrFail($product->id);
                if ($p->stock < $quantity) {
                    throw new \Exception("Stok tidak mencukupi (tersedia: {$p->stock}).");
                }
                // Atomically decrement stock when order is placed.
                // If customer cancels order, stock is automatically returned via StockService::returnStock.
                $p->decrement('stock', $quantity);

                $newOrder = Order::create(array_merge([
                    'user_id'         => $user->id,
                    'branch_id'       => null,
                    'kategori'        => $product->category->nama ?? null,
                    'total'           => $serverTotal,
                    'status'          => Order::STATUS_ORDER,
                    'payment_status'  => 'pending',
                    'payment_method'  => 'midtrans',
                    'stock_deducted'  => true,
                    'nama_pelanggan'  => $user->username,
                    'no_hp'           => $user->phone ?? '',
                    'keterangan'      => 'Beli Langsung: ' . $product->nama . ' (x' . $quantity . ')',
                ], $shippingFields));

                OrderItem::create([
                    'order_id'   => $newOrder->id,
                    'product_id' => $product->id,
                    'produk'     => $product->nama,
                    'harga'      => $serverTotal,
                    'quantity'   => $quantity,
                    'unit_price' => $unitPrice,
                ]);

                return $newOrder;
            });

            ActivityLogService::log(
                'instant_buy',
                'order',
                "Instant Buy Order #{$order->id} for {$product->nama} (x{$quantity}) - Rp " . number_format($serverTotal, 0, ',', '.'),
                $order->id
            );

            OrderNotifier::orderCreated($order, 'Beli Langsung');

            // K1 Fix: Snap token hanya dibuat jika ongkir sudah dikunci (> 0 & shipping_locked_at)
            $snapToken = null;
            if ($hasFrozenShipping && $order->hasFrozenShipping() && MidtransService::isConfigured()) {
                $midtransService = new MidtransService();
                $snapToken = $midtransService->createSnapToken($order, (int) $order->sisa_tagihan);
            }

            return response()->json([
                'status'       => 'success',
                'order_id'     => $order->id,
                'snap_token'   => $snapToken,
                'redirect_url' => route('customer.order.midtrans', $order->id),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memproses pesanan: ' . $e->getMessage(),
            ], 500);
        }
    }
}
