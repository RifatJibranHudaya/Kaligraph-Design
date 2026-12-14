<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Mencatat data yang dihapus ke file JSON Lines (satu objek JSON per baris).
 *
 * Ini bukan soft delete: data tidak dapat dipulihkan lewat aplikasi. Log
 * disimpan untuk audit/forensik, dapat dibackup, dan dipruning otomatis
 * setelah 7 hari bila belum dibackup.
 */
class DeletionLogService
{
    public const DIRECTORY = 'deletion-logs';
    public const BACKUP_DIRECTORY = 'deletion-logs-backup';

    /** Atribut sensitif yang tidak boleh ditulis ke log. */
    protected const EXCLUDED_ATTRIBUTES = [
        'password',
        'remember_token',
    ];

    /**
     * Catat satu kejadian penghapusan.
     */
    public static function record(string $modelClass, array $attributes, $modelId = null): void
    {
        try {
            $actor = auth()->user();

            $entry = [
                'timestamp'      => now()->toIso8601String(),
                'actor_id'       => $actor?->getKey(),
                'actor_username' => $actor?->username,
                'ip'             => request()->ip(),
                'model'          => $modelClass,
                'model_id'       => $modelId,
                'attributes'     => self::sanitize($attributes),
            ];

            $path = self::DIRECTORY . '/' . now()->format('Y-m-d') . '.jsonl';

            Storage::disk('local')->append(
                $path,
                json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
        } catch (\Throwable $e) {
            // Logging tidak boleh menggagalkan proses hapus.
            Log::warning('Gagal menulis deletion log: ' . $e->getMessage());
        }
    }

    /**
     * Buang atribut sensitif dari data yang akan dicatat.
     */
    public static function sanitize(array $attributes): array
    {
        foreach (self::EXCLUDED_ATTRIBUTES as $key) {
            unset($attributes[$key]);
        }

        return $attributes;
    }
}
