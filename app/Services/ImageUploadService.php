<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ImageUploadService
{
    /**
     * Read an uploaded file or path safely (handling Windows PHP realpath() quirks),
     * compress it with GD within maxKB, and store it on the public disk.
     *
     * @throws ValidationException
     */
    public static function compressAndStore(UploadedFile|string $source, string $storagePath, int $maxKB = 1024): void
    {
        $rawBytes = self::readBytes($source);

        if ($rawBytes === false || $rawBytes === '') {
            throw ValidationException::withMessages([
                'foto' => 'File gagal dibaca dari direktori sementara server. Silakan pilih ulang file dan coba lagi.',
            ]);
        }

        $img = @imagecreatefromstring($rawBytes);
        if (!$img) {
            Storage::disk('public')->put($storagePath, $rawBytes);
            return;
        }

        $width = imagesx($img);
        $height = imagesy($img);
        $canvas = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $img, 0, 0, 0, 0, $width, $height);
        imagedestroy($img);

        $maxBytes = $maxKB * 1024;
        $quality = 85;

        do {
            ob_start();
            if (function_exists('imagewebp') && str_ends_with($storagePath, '.webp')) {
                imagewebp($canvas, null, $quality);
            } else {
                imagejpeg($canvas, null, $quality);
            }
            $output = ob_get_clean();
            $quality -= 5;
        } while (strlen($output) > $maxBytes && $quality >= 20);

        imagedestroy($canvas);

        Storage::disk('public')->put($storagePath, $output);
    }

    /**
     * Resolve raw file contents from an UploadedFile or filesystem path without crashing on empty realpath().
     */
    private static function readBytes(UploadedFile|string $source): string|false
    {
        if ($source instanceof UploadedFile) {
            $candidates = array_filter([
                $source->getRealPath() ?: null,
                $source->getPathname() ?: null,
            ]);

            foreach ($candidates as $path) {
                if (is_file($path)) {
                    $bytes = @file_get_contents($path);
                    if ($bytes !== false && $bytes !== '') {
                        return $bytes;
                    }
                }
            }

            if ($source->isValid()) {
                try {
                    return $source->get();
                } catch (\Throwable) {
                    return false;
                }
            }

            return false;
        }

        $trimmed = trim($source);
        if ($trimmed === '' || !is_file($trimmed)) {
            return false;
        }

        return @file_get_contents($trimmed);
    }
}
