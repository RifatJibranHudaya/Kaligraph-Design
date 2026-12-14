<?php

namespace App\Console\Commands;

use App\Services\DeletionLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneDeletionLogs extends Command
{
    protected $signature = 'deletion-logs:prune {--days=7 : Umur maksimum file log dalam hari}';

    protected $description = 'Hapus file log penghapusan yang lebih tua dari batas hari dan belum dibackup';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days)->getTimestamp();

        $disk = Storage::disk('local');
        $files = $disk->files(DeletionLogService::DIRECTORY);

        $deleted = 0;

        foreach ($files as $file) {
            if ($disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
                $deleted++;
            }
        }

        $this->info("{$deleted} file log penghapusan dihapus (lebih tua dari {$days} hari).");

        return self::SUCCESS;
    }
}
