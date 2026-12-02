<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    /**
     * Initialize Midtrans configuration from services config.
     */
    public static function initConfig(): void
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);
    }

    /**
     * Check if Midtrans credentials are configured.
     */
    public static function isConfigured(): bool
    {
        $serverKey = config('services.midtrans.server_key');

        return ! empty($serverKey);
    }

    /**
     * Get the Snap JS library URL based on environment.
     */
    public static function getSnapUrl(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Generate (or reuse) a Snap token for an order.
     *
     * Amount selalu dihitung dari grand total (produk + ongkir) dikurangi
     * pembayaran yang sudah tercatat. Frontend tidak pernah menentukan nominal.
     */
    public function createSnapToken(Order $order, ?int $grossAmount = null): string
    {
        self::initConfig();

        $order = $order->fresh() ?? $order;
        $amount = $grossAmount ?? (int) $order->sisa_tagihan;

        if ($amount <= 0) {
            throw new \Exception('Sisa tagihan pesanan ini sudah Rp 0 (Lunas).');
        }

        // Token lama masih sah untuk tagihan yang sama -> pakai ulang.
        if (! empty($order->snap_token) && ! empty($order->midtrans_order_id) && $amount === (int) $order->sisa_tagihan) {
            return $order->snap_token;
        }

        // Saat membuat transaksi baru, kedaluwarsakan transaksi lama agar tidak
        // ada dua tagihan aktif untuk order yang sama.
        if (! empty($order->midtrans_order_id)) {
            $this->expireTransaction($order);
        }

        $attempt = ((int) $order->midtrans_attempt) + 1;
        $orderIdentifier = 'ORDER-'.$order->id.($attempt > 1 ? '-R'.$attempt : '');

        $customer = $order->user;
        $customerName = $customer ? ($customer->name ?? $customer->username ?? 'Pelanggan') : ($order->nama_pelanggan ?? 'Pelanggan');
        $customerEmail = $customer && $customer->email ? $customer->email : 'customer@kaligraphdesign.com';
        $customerPhone = $customer && ! empty($customer->phone) ? $customer->phone : ($order->no_hp ?? '08123456789');

        $customerDetails = [
            'first_name' => $customerName,
            'email' => $customerEmail,
            'phone' => $customerPhone,
        ];

        if ($order->alamat) {
            $customerDetails['shipping_address'] = [
                'first_name' => $customerName,
                'phone' => $customerPhone,
                'address' => $order->alamat,
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderIdentifier,
                'gross_amount' => $amount,
            ],
            'customer_details' => $customerDetails,
            'item_details' => $this->buildItemDetails($order, $amount),
            'expiry' => [
                'unit' => 'minutes',
                'duration' => max(15, (int) config('shop.payment_ttl_minutes', 120)),
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
            $order->update([
                'snap_token' => $snapToken,
                'midtrans_order_id' => $orderIdentifier,
                'midtrans_attempt' => $attempt,
            ]);

            return $snapToken;
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap Token Exception: '.$e->getMessage(), [
                'order_id' => $order->id,
                'params' => $params,
            ]);
            throw $e;
        }
    }

    /**
     * Susun item_details yang jumlahnya HARUS sama dengan gross_amount.
     * Jika ada pembayaran sebagian / penyesuaian, fallback ke satu baris tagihan.
     */
    private function buildItemDetails(Order $order, int $amount): array
    {
        $order->loadMissing('items');

        $items = [];
        $sum = 0;

        foreach ($order->items as $item) {
            $quantity = max(1, (int) $item->quantity);
            $price = (int) ($item->unit_price ?: round(((int) $item->harga) / $quantity));

            if ($price <= 0) {
                continue;
            }

            $items[] = [
                'id' => (string) ($item->product_id ?: $item->id),
                'price' => $price,
                'quantity' => $quantity,
                'name' => Str::limit($item->produk ?: 'Produk', 45),
            ];
            $sum += $price * $quantity;
        }

        if ((int) $order->shipping_cost > 0) {
            $shippingLabel = 'Ongkos Kirim';
            if (! empty($order->shipping_courier)) {
                $shippingLabel = Str::limit(
                    trim('Ongkir ' . strtoupper($order->shipping_courier) . ' ' . ($order->shipping_service ?? '')),
                    45
                );
            }

            $items[] = [
                'id' => 'SHIPPING',
                'price' => (int) $order->shipping_cost,
                'quantity' => 1,
                'name' => $shippingLabel,
            ];
            $sum += (int) $order->shipping_cost;
        }

        // Midtrans menolak item_details yang totalnya tidak sama dengan gross_amount.
        if (empty($items) || $sum !== $amount) {
            return [[
                'id' => 'ORDER-'.$order->id,
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Tagihan Pesanan #'.$order->id,
            ]];
        }

        return $items;
    }

    /**
     * Verify SHA512 signature from Midtrans webhook.
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = config('services.midtrans.server_key');
        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Handle incoming Midtrans Webhook Notification.
     */
    public function handleNotification(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;
        $paymentType = $payload['payment_type'] ?? 'midtrans';
        $transactionId = $payload['transaction_id'] ?? $orderId;

        if (! $orderId || ! $statusCode || ! $grossAmount || ! $signatureKey) {
            return [
                'status' => 'error',
                'message' => 'Missing required notification payload fields.',
            ];
        }

        if (! $this->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Midtrans Webhook: Invalid signature', $payload);

            return [
                'status' => 'error',
                'message' => 'Invalid signature key.',
            ];
        }

        // Handle Midtrans portal test ping / simulator test notification
        if (str_starts_with($orderId, 'payment_notif_test') || str_contains($orderId, 'test_') || str_starts_with($orderId, 'test-')) {
            Log::info('Midtrans Webhook: Test notification acknowledged successfully for '.$orderId);

            return [
                'status' => 'success',
                'message' => 'Midtrans test notification acknowledged.',
            ];
        }

        $order = $this->findOrderFromMidtransId($orderId);

        if (! $order) {
            Log::warning('Midtrans Webhook: Could not determine local order ID from '.$orderId, $payload);

            return [
                'status' => 'ignored',
                'message' => 'Order not found for Midtrans order_id '.$orderId,
            ];
        }

        $isSuccess = ($transactionStatus === 'settlement')
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        if ($isSuccess) {
            $result = $this->markPaid(
                $order,
                (string) $transactionId,
                (int) round((float) $grossAmount),
                (string) $paymentType,
                'Pembayaran otomatis via Midtrans ('.$transactionId.')'
            );

            if ($result['recorded'] && $result['payment']) {
                OrderNotifier::paymentReceived($result['order'], $result['payment']);
            }

            Log::info("Midtrans Webhook: Payment processed for Order #{$order->id}", [
                'recorded' => $result['recorded'],
                'amount' => $grossAmount,
            ]);

            return [
                'status' => 'success',
                'message' => 'Payment recorded successfully.',
            ];
        }

        if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            $changed = $this->markFailed($order, $transactionStatus);

            if ($changed) {
                OrderNotifier::statusUpdated($order->fresh(), 'Menunggu Pembayaran', 'Dibatalkan');
            }

            return [
                'status' => 'success',
                'message' => 'Order ditandai '.$transactionStatus.'.',
            ];
        }

        if ($transactionStatus === 'pending') {
            if ($order->payment_status !== 'verified') {
                $order->forceFill(['payment_status' => 'pending'])->save();
            }

            return [
                'status' => 'ignored',
                'message' => 'Transaction is pending.',
            ];
        }

        return [
            'status' => 'ignored',
            'message' => 'Transaction status '.$transactionStatus.' received without settlement.',
        ];
    }

    /**
     * Query Midtrans API directly to check if an order has been paid.
     * This eliminates dependency on webhook delivery or client browser issues.
     */
    public function syncStatusFromMidtrans(Order $order): array
    {
        self::initConfig();

        $midtransOrderId = $order->midtrans_order_id;
        if (empty($midtransOrderId)) {
            return [
                'status' => 'error',
                'message' => 'Order ini belum memiliki transaksi Midtrans yang tercatat.',
            ];
        }

        try {
            $response = Transaction::status($midtransOrderId);
            $tx = is_object($response) ? (array) $response : $response;

            $transactionStatus = $tx['transaction_status'] ?? null;
            $fraudStatus = $tx['fraud_status'] ?? null;
            $grossAmount = (int) round((float) ($tx['gross_amount'] ?? $order->sisa_tagihan));
            $paymentType = $tx['payment_type'] ?? 'midtrans';
            $transactionId = (string) ($tx['transaction_id'] ?? $midtransOrderId);

            $isSuccess = ($transactionStatus === 'settlement')
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($isSuccess) {
                $result = $this->markPaid(
                    $order,
                    $transactionId,
                    $grossAmount,
                    (string) $paymentType,
                    'Pembayaran otomatis via Midtrans ('.$transactionId.')'
                );

                if ($result['recorded'] && $result['payment']) {
                    OrderNotifier::paymentReceived($result['order'], $result['payment']);
                }

                return [
                    'status' => 'success',
                    'is_paid' => true,
                    'transaction_status' => $transactionStatus,
                    'message' => 'Pembayaran terkonfirmasi lunas ('.$transactionStatus.').',
                ];
            }

            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                $changed = $this->markFailed($order, $transactionStatus);

                if ($changed) {
                    OrderNotifier::statusUpdated($order->fresh(), 'Menunggu Pembayaran', 'Dibatalkan');
                }

                return [
                    'status' => 'cancelled',
                    'is_paid' => false,
                    'transaction_status' => $transactionStatus,
                    'message' => 'Transaksi '.$transactionStatus.'; order dibatalkan dan stok dikembalikan.',
                ];
            }

            if ($transactionStatus === 'pending' && $order->payment_status !== 'verified') {
                $order->forceFill(['payment_status' => 'pending'])->save();
            }

            return [
                'status' => 'pending',
                'is_paid' => false,
                'transaction_status' => $transactionStatus,
                'message' => 'Status transaksi saat ini: '.($transactionStatus ?: 'belum ada pembayaran').'.',
            ];
        } catch (\Throwable $e) {
            Log::warning("Midtrans Status Query for Order #{$order->id} ({$midtransOrderId}) failed: ".$e->getMessage());

            return [
                'status' => 'error',
                'message' => 'Gagal memeriksa status dari Midtrans: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Catat pembayaran sukses secara idempoten.
     *
     * @return array{recorded: bool, payment: ?Payment, order: Order}
     */
    private function markPaid(Order $order, string $transactionId, int $paidAmount, string $paymentType, string $note): array
    {
        $recorded = false;
        $payment = null;
        $lockedOrder = null;
        $amountAnomaly = null;

        DB::transaction(function () use ($order, $transactionId, $paidAmount, $paymentType, $note, &$recorded, &$payment, &$lockedOrder, &$amountAnomaly) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            $expectedRemaining = max(0, $lockedOrder->grand_total - $lockedOrder->total_dibayar);

            if ($transactionId !== '') {
                $payment = Payment::where('midtrans_transaction_id', $transactionId)->first();
            }

            if (! $payment && $paidAmount > 0) {
                $payment = Payment::create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $lockedOrder->user_id,
                    'jumlah' => $paidAmount,
                    'metode' => substr('midtrans_'.$paymentType, 0, 30),
                    'midtrans_transaction_id' => $transactionId ?: null,
                    'bukti' => null,
                    'keterangan' => $note,
                    'tanggal_bayar' => now(),
                ]);
                $recorded = true;
            }

            // Stok biasanya sudah dipotong saat order dibuat. Ini fallback untuk
            // order manual yang dibayar via Midtrans atau data lama.
            if (! $lockedOrder->stock_deducted) {
                $lockedOrder->loadMissing('items.product');
                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id) {
                        $product = Product::lockForUpdate()->find($item->product_id);
                        if ($product) {
                            $product->decrement('stock', min($product->stock, $item->quantity));
                        }
                    }
                }
                $lockedOrder->stock_deducted = true;
            }

            $totalDibayar = $lockedOrder->total_dibayar;
            $grandTotal = $lockedOrder->grand_total;
            $isFullyPaid = ($grandTotal - $totalDibayar) <= 0;

            if ($recorded && $paidAmount > 0 && $paidAmount < $expectedRemaining) {
                $amountAnomaly = 'underpaid';
            } elseif ($recorded && $totalDibayar > $grandTotal) {
                $amountAnomaly = 'overpaid';
            }

            $lockedOrder->payment_status = $isFullyPaid ? 'verified' : 'pending';
            $lockedOrder->payment_verified_at = $isFullyPaid ? now() : null;

            if ($isFullyPaid && $lockedOrder->status === Order::STATUS_ORDER) {
                $lockedOrder->status = Order::STATUS_DIKEMAS;
            }

            $lockedOrder->save();
        });

        if ($amountAnomaly === 'underpaid') {
            Log::warning("Midtrans underpayment detected for Order #{$order->id}", [
                'paid_amount' => $paidAmount,
                'grand_total' => $lockedOrder->grand_total,
                'sisa'        => $lockedOrder->sisa_tagihan,
            ]);
            $this->notifyAmountAnomaly($lockedOrder, $paidAmount, 'KURANG BAYAR');
        } elseif ($amountAnomaly === 'overpaid') {
            Log::warning("Midtrans overpayment detected for Order #{$order->id}", [
                'paid_amount'   => $paidAmount,
                'total_dibayar' => $lockedOrder->total_dibayar,
                'grand_total'   => $lockedOrder->grand_total,
            ]);
            $this->notifyAmountAnomaly($lockedOrder, $paidAmount, 'KELEBIHAN BAYAR (Perlu Cek Refund)');
        }

        return [
            'recorded' => $recorded,
            'payment' => $payment,
            'order' => $lockedOrder ?? $order->fresh(),
        ];
    }

    private function notifyAmountAnomaly(Order $order, int $paidAmount, string $label): void
    {
        try {
            $telegram = app(TelegramService::class);
            if ($telegram->isConfigured()) {
                $telegram->send(
                    "⚠️ <b>{$label} — Order #{$order->id}</b>\n\n"
                    . '<b>Nominal Masuk:</b> Rp ' . number_format($paidAmount, 0, ',', '.') . "\n"
                    . '<b>Grand Total:</b> Rp ' . number_format($order->grand_total, 0, ',', '.') . "\n"
                    . '<b>Total Dibayar:</b> Rp ' . number_format($order->total_dibayar, 0, ',', '.') . "\n"
                    . '<b>Sisa Tagihan:</b> Rp ' . number_format($order->sisa_tagihan, 0, ',', '.')
                );
            }
        } catch (\Throwable $e) {
            Log::debug('Failed sending anomaly telegram alert: ' . $e->getMessage());
        }
    }

    /**
     * Tandai order gagal/kedaluwarsa, kembalikan stok, dan batalkan.
     */
    private function markFailed(Order $order, string $reason): bool
    {
        return DB::transaction(function () use ($order, $reason) {
            /** @var Order $locked */
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if ($locked->payment_status === 'verified') {
                return false;
            }

            // Jangan batalkan order yang sudah dikirim/selesai.
            if (! in_array($locked->status, [Order::STATUS_ORDER, Order::STATUS_DIKEMAS], true)) {
                return false;
            }

            if ($locked->stock_deducted) {
                StockService::returnStock($locked);
                $locked->stock_deducted = false;
            }

            $locked->status = Order::STATUS_CANCELLED;
            $locked->payment_status = in_array($reason, ['expire'], true) ? 'expired' : 'failed';
            $locked->save();

            return true;
        });
    }

    /**
     * Kedaluwarsakan transaksi aktif di Midtrans (best-effort).
     */
    public function expireTransaction(Order $order): bool
    {
        if (empty($order->midtrans_order_id) || ! self::isConfigured()) {
            return false;
        }

        self::initConfig();

        try {
            Transaction::expire($order->midtrans_order_id);

            return true;
        } catch (\Throwable $e) {
            // Transaksi mungkin sudah lunas/expire; bukan error fatal.
            Log::info("Midtrans expire for Order #{$order->id} ({$order->midtrans_order_id}) skipped: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Cari order lokal dari order_id Midtrans: ORDER-12, ORDER-12-R2, ORD-12.
     */
    private function findOrderFromMidtransId(string $midtransOrderId): ?Order
    {
        if (! preg_match('/^(?:ORDER|ORD)-(\d+)/i', $midtransOrderId, $matches)) {
            return null;
        }

        return Order::find((int) $matches[1]);
    }
}
