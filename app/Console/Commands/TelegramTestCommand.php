<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;

class TelegramTestCommand extends Command
{
    protected $signature = 'telegram:test {--chat= : Override TELEGRAM_CHAT_ID untuk sekali kirim}';

    protected $description = 'Kirim pesan uji ke bot Telegram untuk memverifikasi token dan chat ID';

    public function handle(TelegramService $telegram): int
    {
        if ($this->option('chat')) {
            config(['services.telegram.chat_id' => $this->option('chat')]);
        }

        if (! $telegram->isConfigured()) {
            $this->error('TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID belum diisi di .env');

            return self::FAILURE;
        }

        if ($telegram->sendTest()) {
            $this->info('✅ Pesan uji berhasil dikirim. Cek chat Telegram Anda.');

            return self::SUCCESS;
        }

        $this->error('❌ Gagal mengirim pesan. Periksa bot token, chat ID, dan koneksi internet.');
        $this->line('Pastikan bot sudah di-/start dan bot menjadi anggota grup (jika memakai grup).');

        return self::FAILURE;
    }
}
