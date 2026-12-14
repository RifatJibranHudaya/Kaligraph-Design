<?php

namespace App\Helpers;

/**
 * Sanitasi URL embed peta untuk mencegah stored XSS.
 *
 * Admin dapat menempelkan URL polos atau tag <iframe>. Helper hanya
 * mengambil atribut src, memvalidasi host, lalu selalu membangun ulang
 * <iframe> di server.
 */
class MapEmbedHelper
{
    /**
     * Domain yang diizinkan sebagai sumber peta.
     */
    private const ALLOWED_MAP_HOSTS = [
        'google.com',
        'google.co.id',
        'goo.gl',
        'googleusercontent.com',
        'openstreetmap.org',
        'bing.com',
        'maps.app.goo.gl',
    ];

    /**
     * Ambil URL embed yang aman dari input admin (URL polos atau tag <iframe>).
     */
    public static function extractSafeMapEmbedUrl(?string $input): ?string
    {
        if (empty($input)) {
            return null;
        }

        $input = trim($input);

        // Jika admin menempel tag <iframe>, ambil atribut src saja.
        if (str_contains($input, '<iframe')) {
            if (! preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $input, $matches)) {
                return null;
            }
            $input = html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (! filter_var($input, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($input);

        if ($parts === false || empty($parts['host'])) {
            return null;
        }

        if (strtolower($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        $host = strtolower($parts['host']);
        $allowed = false;

        foreach (self::ALLOWED_MAP_HOSTS as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.' . $allowedHost)) {
                $allowed = true;
                break;
            }
        }

        if (! $allowed) {
            return null;
        }

        return $input;
    }

    /**
     * Bangun HTML <iframe> yang aman, atau null bila URL tidak valid.
     */
    public static function iframe(?string $input, int $height = 240): ?string
    {
        $embedUrl = self::extractSafeMapEmbedUrl($input);

        if (! $embedUrl) {
            return null;
        }

        return '<iframe src="' . e($embedUrl) . '" width="100%" height="' . (int) $height . '" '
            . 'style="border:0; border-radius:12px; width:100%; height:' . (int) $height . 'px;" '
            . 'allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }
}
