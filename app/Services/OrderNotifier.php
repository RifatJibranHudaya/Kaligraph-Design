<?php

namespace App\Services;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pusat notifikasi order (email pelanggan + bot Telegram admin).
 * Semua kegagalan notifikasi di-swallow agar tidak menggagalkan transaksi.
 */
class OrderNotifier
{
    public static function orderCreated(Order $order, string $source = 'Website'): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyOrderCreated($order, $source), 'order_created', $order);
        self::email($order, fn () => new OrderConfirmationMail($order), 'order_confirmation');
    }

    public static function statusUpdated(Order $order, string $oldStatus, string $newStatus): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyStatusChanged($order, $oldStatus, $newStatus), 'status_updated', $order);
        self::email($order, fn () => new OrderStatusUpdatedMail($order, $oldStatus, $newStatus), 'order_status_updated');
    }

    public static function paymentReceived(Order $order, Payment $payment): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyPaymentReceived($order, $payment), 'payment_received', $order);
        self::email($order, fn () => new PaymentReceivedMail($order, $payment), 'payment_received');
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

    private static function email(Order $order, callable $mailable, string $event): void
    {
        if (! config('shop.notifications.email', true)) {
            return;
        }

        $user = $order->user;

        if (!$user || (!$user->isCustomer() && $user->level !== 'customer')) {
            return;
        }

        $email = $user->email;

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($email)->send($mailable());
        } catch (Throwable $e) {
            Log::warning("Email notifier failed [{$event}] for order #{$order->id}: ".$e->getMessage());
        }
    }
}
