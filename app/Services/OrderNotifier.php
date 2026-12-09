<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pusat notifikasi order.
 *
 * Sesuai kebijakan saat ini:
 * - Email HANYA dipakai untuk kode OTP reset password (lihat OtpMail).
 * - Notifikasi order (order baru, pembayaran Midtrans, perubahan status,
 *   pembatalan/kedaluwarsa) dikirim ke Channel/Bot Telegram admin.
 *
 * Semua kegagalan notifikasi di-swallow agar tidak menggagalkan transaksi.
 */
class OrderNotifier
{
    public static function orderCreated(Order $order, string $source = 'Website'): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyOrderCreated($order, $source), 'order_created', $order);
    }

    public static function statusUpdated(Order $order, string $oldStatus, string $newStatus): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyStatusChanged($order, $oldStatus, $newStatus), 'status_updated', $order);
    }

    public static function paymentReceived(Order $order, Payment $payment): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyPaymentReceived($order, $payment), 'payment_received', $order);
    }

    public static function receiptUploaded(Order $order): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyReceiptUploaded($order), 'receipt_uploaded', $order);
    }

    public static function shippingUpdated(Order $order): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyShippingUpdated($order), 'shipping_updated', $order);
    }

    public static function receiptVerified(Order $order): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyReceiptVerified($order), 'receipt_verified', $order);
    }

    public static function orderExpired(Order $order): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyOrderExpired($order), 'order_expired', $order);
    }

    private static function telegram(callable $callback, string $event, Order $order): void
    {
        try {
            $service = app(TelegramService::class);

            if ($service->isConfigured()) {
                $callback($service);
            }
        } catch (Throwable $e) {
            Log::warning("Telegram notifier failed [{$event}] for order #{$order->id}: ".$e->getMessage());
        }
    }
}
