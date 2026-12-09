<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = ['nama_cabang', 'alamat', 'map_url', 'map_iframe'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Domain yang diizinkan sebagai sumber peta (mencegah stored XSS via iframe).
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
     * Semua atribut/event handler JS dibuang; iframe selalu dibangun ulang.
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

        if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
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
     * Get clean renderable iframe HTML or generate iframe from URL.
     */
    public function getCleanIframeAttribute(): ?string
    {
        $embedUrl = self::extractSafeMapEmbedUrl($this->map_iframe);

        if (! $embedUrl && ! empty($this->map_url) && str_contains($this->map_url, 'google.com/maps')) {
            $embedUrl = self::extractSafeMapEmbedUrl($this->map_url);

            if ($embedUrl && ! str_contains($embedUrl, 'output=embed')) {
                $embedUrl .= (str_contains($embedUrl, '?') ? '&' : '?') . 'output=embed';
            }
        }

        if (! $embedUrl) {
            return null;
        }

        return '<iframe src="' . e($embedUrl) . '" width="100%" height="240" '
            . 'style="border:0; border-radius:12px; width:100%; height:240px;" '
            . 'allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }
}
