<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Batalkan order Midtrans yang tidak dibayar & kembalikan stok.
        $schedule->command('orders:expire-unpaid')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // Hapus log penghapusan data yang lebih tua dari 7 hari (yang belum dibackup).
        $schedule->command('deletion-logs:prune --days=7')
            ->daily()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
