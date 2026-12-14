<?php

namespace App\Services;

use App\Mail\MidtransPaymentMail;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pusat notifikasi order.
 *
 * Kebijakan email aplikasi HANYA untuk 3 jenis:
 * 1. OTP reset password (OtpMail) — ForgotPasswordController.
 * 2. Verifikasi email (bawaan Laravel) — saat registrasi & ganti email.
 * 3. Bukti bayar Midtrans (MidtransPaymentMail) — pembayaran Midtrans baru.
 *
 * Notifikasi order lain (order baru, pembayaran manual, perubahan status,
 * pembatalan/kedaluwarsa) dikirim ke Channel/Bot Telegram admin.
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

    /**
     * Pembayaran Midtrans baru: Telegram + email bukti bayar ke pelanggan.
     *
     * Hanya dipanggil ketika transaksi benar-benar baru dicatat
     * ($result['recorded'] === true) agar webhook berulang tidak mengirim email ganda.
     */
    public static function midtransPaymentReceived(Order $order, Payment $payment): void
    {
        self::telegram(fn (TelegramService $t) => $t->notifyPaymentReceived($order, $payment), 'payment_received', $order);

        $email = $order->user?->email;

        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send(new MidtransPaymentMail($order->fresh(), $payment));
        } catch (Throwable $e) {
            Log::warning("Midtrans payment email failed for order #{$order->id}: ".$e->getMessage());
        }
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
