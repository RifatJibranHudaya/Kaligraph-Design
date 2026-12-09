<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Create an order from admin panel (with manual items/total).
     * Wraps in DB::transaction, calculates server-side total if items are provided.
     */
    public static function createFromAdmin(array $validated, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($validated, $userId) {
            $validated['status'] = Order::STATUS_ORDER;
            $validated['user_id'] = $userId ?? auth()->id();

            $itemsData = $validated['items'] ?? null;
            unset($validated['items']);

            $order = Order::create($validated);

            if (!empty($itemsData) && is_array($itemsData)) {
                $totalCalculated = 0;
                foreach ($itemsData as $item) {
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = (int) ($item['unit_price'] ?? $item['harga'] ?? 0);
                    $lineTotal = (int) ($item['harga'] ?? ($unitPrice * $qty));
                    $totalCalculated += $lineTotal;

                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $item['product_id'] ?? null,
                        'produk'     => $item['produk'] ?? $item['nama'] ?? 'Item Pekerjaan',
                        'ukuran'     => $item['ukuran'] ?? null,
                        'quantity'   => $qty,
                        'unit_price' => $unitPrice,
                        'harga'      => $lineTotal,
                    ]);
                }

                if ($totalCalculated > 0 && empty($order->total)) {
                    $order->update(['total' => $totalCalculated]);
                }
            } else {
                // Pastikan setiap order manual memiliki rincian item terstruktur (anti phantom order)
                $jobTitle = !empty($validated['kategori']) ? $validated['kategori'] : 'Pekerjaan Kustom Advertising';
                $ukuran = !empty($validated['keterangan']) ? mb_substr($validated['keterangan'], 0, 100) : null;
                $orderTotal = (int) $order->total;

                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => null,
                    'produk'     => $jobTitle,
                    'ukuran'     => $ukuran,
                    'quantity'   => 1,
                    'unit_price' => $orderTotal,
                    'harga'      => $orderTotal,
                ]);
            }

            return $order;
        });
    }

    /**
     * Update order status with stock handling.
     * If cancelling an order, return stock to products.
     */
    public static function updateStatus(Order $order, string $newStatus): Order
    {
        return DB::transaction(function () use ($order, $newStatus) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $oldStatus = $order->status;

            // If changing TO cancelled, return stock hanya jika stok memang
            // pernah dipotong untuk order ini (mencegah inflasi stok).
            if ($newStatus === Order::STATUS_CANCELLED && $oldStatus !== Order::STATUS_CANCELLED) {
                if ($order->stock_deducted) {
                    StockService::returnStock($order);
                    $order->stock_deducted = false;
                }
            }

            // If changing FROM cancelled to active status, re-deduct stock if needed
            if ($oldStatus === Order::STATUS_CANCELLED && $newStatus !== Order::STATUS_CANCELLED) {
                if (!$order->stock_deducted) {
                    $items = $order->items->map(function ($item) {
                        return [
                            'product_id' => $item->product_id,
                            'quantity'   => $item->quantity,
                        ];
                    })->filter(fn($item) => $item['product_id'] !== null)->toArray();

                    if (!empty($items)) {
                        StockService::deductStock($items);
                        $order->stock_deducted = true;
                    }
                }
            }

            $order->status = $newStatus;
            $order->save();

            return $order;
        });
    }
}
