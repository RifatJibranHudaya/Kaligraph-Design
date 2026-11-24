<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi order ke bot Telegram.
 *
 * Cukup isi TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID di .env, lalu jalankan
 * `php artisan telegram:test` untuk memastikan koneksi berhasil.
 */
class TelegramService
{
    public function isConfigured(): bool
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id') ?: config('services.telegram.channel_id');

        return ! empty($token) && ! empty($chatId);
    }

    /**
     * Kirim pesan HTML ke chat/channel Telegram tujuan.
     */
    public function send(string $text): bool
    {
        if (! $this->isConfigured()) {
            Log::debug('Telegram notification skipped: TELEGRAM_BOT_TOKEN / TELEGRAM_CHANNEL_ID belum diisi.');

            return false;
        }

        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id') ?: config('services.telegram.channel_id');
        $text = mb_substr($text, 0, 3800);

        try {
            $response = Http::timeout((int) config('services.telegram.timeout', 5))
                ->asForm()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && ($response->json('ok') === true)) {
                return true;
            }

            Log::warning('Telegram notification failed', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram notification exception: '.$e->getMessage());
        }

        return false;
    }

    public function notifyOrderCreated(Order $order, string $source = 'Website'): bool
    {
        $jalur = ($order->isEcommerce() || $order->isMidtrans()) ? 'ONLINE (E-Commerce)' : 'MANUAL (Pekerjaan Kustom)';

        return $this->send($this->header('🛒 ORDER BARU', $order)
            .'<b>Jalur Order:</b> '.$this->e($jalur)."\n"
            .'<b>Sumber:</b> '.$this->e($source)."\n"
            .$this->orderSummary($order)
            .$this->itemsBlock($order));
    }

    public function notifyStatusChanged(Order $order, string $oldStatus, string $newStatus): bool
    {
        $courier = '';
        if ($order->kurir || $order->nomor_resi) {
            $courier = '<b>Pengiriman:</b> '.$this->e(trim(($order->kurir ?: '-').' / '.($order->nomor_resi ?: '-')))."\n";
        }

        return $this->send($this->header('🔄 UPDATE STATUS', $order)
            .'<b>Status:</b> '.$this->e($oldStatus).' → <b>'.$this->e($newStatus)."</b>\n"
            .$courier
            .$this->orderSummary($order));
    }

    public function notifyPaymentReceived(Order $order, Payment $payment): bool
    {
        return $this->send($this->header('💰 PEMBAYARAN MASUK', $order)
            .'<b>Jumlah:</b> '.$this->rupiah((int) $payment->jumlah)."\n"
            .'<b>Metode:</b> '.$this->e($payment->metode)."\n"
            .'<b>Total Dibayar:</b> '.$this->rupiah($order->total_dibayar)."\n"
            .'<b>Sisa Tagihan:</b> '.$this->rupiah($order->sisa_tagihan)."\n"
            .$this->orderSummary($order, false));
    }

    public function notifyReceiptUploaded(Order $order): bool
    {
        return $this->send($this->header('📎 BUKTI BAYAR DIUNGGAH', $order)
            .'<b>Sisa Tagihan:</b> '.$this->rupiah($order->sisa_tagihan)."\n"
            ."<b>Status:</b> Menunggu verifikasi admin\n"
            .$this->orderSummary($order, false));
    }

    public function notifyShippingUpdated(Order $order): bool
    {
        return $this->send($this->header('🚚 RESI PENGIRIMAN', $order)
            .'<b>Kurir:</b> '.$this->e($order->kurir ?: '-')."\n"
            .'<b>No. Resi:</b> '.$this->e($order->nomor_resi ?: '-')."\n"
            .$this->orderSummary($order));
    }

    public function notifyOrderExpired(Order $order): bool
    {
        return $this->send($this->header('⏰ ORDER KEDALUWARSA', $order)
            ."<b>Alasan:</b> Tidak dibayar dalam batas waktu\n"
            ."<b>Stok:</b> Dikembalikan otomatis\n"
            .$this->orderSummary($order, false));
    }

    public function notifyReceiptVerified(Order $order): bool
    {
        return $this->send($this->header('✅ PEMBAYARAN DIVERIFIKASI', $order)
            .'<b>Total Dibayar:</b> '.$this->rupiah($order->total_dibayar)."\n"
            .'<b>Sisa Tagihan:</b> '.$this->rupiah($order->sisa_tagihan)."\n"
            .$this->orderSummary($order, false));
    }

    public function sendTest(): bool
    {
        return $this->send(
            "🤖 <b>Bot Telegram Kaligraph aktif!</b>\n\n"
            ."Notifikasi order, perubahan status, dan pembayaran akan dikirim ke chat ini.\n"
            .'🕒 '.now()->format('d M Y H:i')
        );
    }

    private function header(string $title, Order $order): string
    {
        return "{$title} <b>#{$order->id}</b>\n"
            ."━━━━━━━━━━━━━━━━━━\n";
    }

    private function orderSummary(Order $order, bool $withStatus = true): string
    {
        $lines = [];

        $lines[] = '<b>Pelanggan:</b> '.$this->e($order->nama_pelanggan ?: 'Tanpa nama');
        if ($order->no_hp) {
            $lines[] = '<b>No. HP:</b> '.$this->e($order->no_hp);
        }

        $lines[] = '<b>Total:</b> '.$this->rupiah($order->grand_total)
            .($order->shipping_cost > 0
                ? ' (produk '.$this->rupiah((int) $order->total).' + ongkir '.$this->rupiah((int) $order->shipping_cost).')'
                : '');

        if ($order->payment_method) {
            $method = $order->isMidtrans() ? 'Midtrans (online)' : ucfirst($order->payment_method);
            $lines[] = '<b>Pembayaran:</b> '.$this->e($method);
        }

        if ($withStatus) {
            $lines[] = '<b>Status:</b> '.$this->e($order->status_label);
            $lines[] = '<b>Bayar:</b> '.$this->e($order->payment_status_label);
        }

        if ($order->alamat) {
            $lines[] = '<b>Alamat:</b> '.$this->e(mb_substr($order->alamat, 0, 180));
        }

        $adminUrl = url('/pembayaran/order/'.$order->id.'/detail');
        $lines[] = '🔗 <a href="'.$adminUrl.'">Buka Detail Order di Admin</a>';

        $lines[] = '🕒 '.now()->format('d M Y H:i');

        return implode("\n", $lines)."\n";
    }

    private function itemsBlock(Order $order): string
    {
        $order->loadMissing('items');

        if ($order->items->isEmpty()) {
            return '';
        }

        $lines = ["\n<b>Item:</b>"];

        foreach ($order->items as $item) {
            $qty = max(1, (int) $item->quantity);
            $line = (int) ($item->harga ?: ((int) $item->unit_price * $qty));
            $spec = !empty($item->ukuran) ? ' ('.$this->e($item->ukuran).')' : '';

            $lines[] = '• '.$this->e(mb_substr($item->produk ?: 'Produk', 0, 45)).$spec
                ." ×{$qty} — ".$this->rupiah($line);
        }

        return implode("\n", $lines)."\n";
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
