<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ActivityLogService;
use App\Services\MidtransService;
use App\Services\OrderNotifier;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid
                            {--minutes= : Batas waktu pembayaran dalam menit (default dari config)}
                            {--dry-run : Tampilkan order yang akan dibatalkan tanpa mengubah data}';

    protected $description = 'Batalkan order Midtrans yang belum dibayar, kembalikan stok, dan kedaluwarsakan transaksi';

    public function handle(): int
    {
        $minutes = (int) ($this->option('minutes') ?: config('shop.payment_ttl_minutes', 120));
        $cutoff = now()->subMinutes($minutes);
        $dryRun = (bool) $this->option('dry-run');

        $query = Order::query()
            ->where('payment_method', 'midtrans')
            ->where('status', Order::STATUS_ORDER)
            ->where(function ($q) {
                $q->whereNull('payment_status')
                    ->orWhere('payment_status', 'pending');
            })
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id');

        $expired = 0;

        $query->chunkById(50, function ($orders) use ($cutoff, $dryRun, $minutes, &$expired) {
            foreach ($orders as $order) {
                if ($dryRun) {
                    $this->line("DRY-RUN: Order #{$order->id} ({$order->nama_pelanggan}) — ".$order->created_at);
                    $expired++;

                    continue;
                }

                $changed = DB::transaction(function () use ($order, $cutoff) {
                    /** @var Order $locked */
                    $locked = Order::lockForUpdate()->find($order->id);

                    if (! $locked
                        || $locked->payment_method !== 'midtrans'
                        || $locked->status !== Order::STATUS_ORDER
                        || ! in_array($locked->payment_status, [null, 'pending'], true)
                        || $locked->created_at->gt($cutoff)
                        || $locked->total_dibayar > 0) {
                        return false;
                    }

                    if ($locked->stock_deducted) {
                        StockService::returnStock($locked);
                        $locked->stock_deducted = false;
                    }

                    $locked->status = Order::STATUS_CANCELLED;
                    $locked->payment_status = 'expired';
                    $locked->save();

                    return true;
                });

                if (! $changed) {
                    continue;
                }

                // Kedaluwarsakan transaksi di Midtrans (best-effort, setelah commit).
                $this->expireMidtransTransaction($order->fresh());

                ActivityLogService::log(
                    'expire_unpaid_order',
                    'status_order',
                    "Order #{$order->id} dibatalkan otomatis karena tidak dibayar dalam {$minutes} menit.",
                    $order->id
                );

                OrderNotifier::orderExpired($order->fresh());
                $expired++;
            }
        });

        $this->info("Selesai. {$expired} order ".($dryRun ? 'akan dibatalkan.' : 'dibatalkan.'));

        return self::SUCCESS;
    }

    private function expireMidtransTransaction(?Order $order): void
    {
        if (! $order || ! MidtransService::isConfigured() || empty($order->midtrans_order_id)) {
            return;
        }

        try {
            (new MidtransService)->expireTransaction($order);
        } catch (\Throwable $e) {
            $this->warn("Gagal expire transaksi Midtrans order #{$order->id}: {$e->getMessage()}");
        }
    }
}
