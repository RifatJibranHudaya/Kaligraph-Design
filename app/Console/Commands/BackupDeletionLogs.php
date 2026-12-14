<?php

namespace App\Console\Commands;

use App\Services\DeletionLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupDeletionLogs extends Command
{
    protected $signature = 'deletion-logs:backup';

    protected $description = 'Pindahkan log penghapusan JSON ke folder backup agar tidak ikut dipruning';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $files = $disk->files(DeletionLogService::DIRECTORY);

        if (empty($files)) {
            $this->info('Tidak ada file log penghapusan untuk dibackup.');

            return self::SUCCESS;
        }

        $count = 0;

        foreach ($files as $file) {
            $target = DeletionLogService::BACKUP_DIRECTORY . '/' . basename($file);

            // Gabungkan bila backup untuk tanggal yang sama sudah ada.
            if ($disk->exists($target)) {
                $existing = $disk->get($target);
                $incoming = $disk->get($file);
                $disk->put($target, rtrim($existing, "\r\n") . PHP_EOL . $incoming);
            } else {
                $disk->put($target, $disk->get($file));
            }

            $disk->delete($file);
            $count++;
        }

        $this->info("{$count} file log penghapusan dibackup ke " . DeletionLogService::BACKUP_DIRECTORY . '.');

        return self::SUCCESS;
    }
}
