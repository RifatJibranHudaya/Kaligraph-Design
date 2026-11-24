<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    const TIPE_CUSTOM_WA = 'custom_wa';
    const TIPE_ECOMMERCE = 'ecommerce';

    const PRICE_MODE_RANGE_ONLY = 'range_only';
    const PRICE_MODE_CALCULATOR_ONLY = 'calculator_only';
    const PRICE_MODE_BOTH = 'both';

    protected $fillable = [
        'category_id',
        'nama',
        'sku',
        'tipe_produk',
        'price_mode',
        'foto',
        'emoji',
        'harga_min',
        'harga_max',
        'harga_default',
        'price_per_m2',
        'min_area_m2',
        'berat_gram',
        'panjang_cm',
        'lebar_cm',
        'tinggi_cm',
        'deskripsi',
        'is_active',
        'stock',
        'urutan',
    ];

    protected $appends = ['foto_url', 'tipe_label', 'harga_display'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    protected $casts = [
        'harga_min'     => 'integer',
        'harga_max'     => 'integer',
        'harga_default' => 'integer',
        'price_per_m2'  => 'integer',
        'min_area_m2'   => 'float',
        'berat_gram'    => 'integer',
        'panjang_cm'    => 'integer',
        'lebar_cm'      => 'integer',
        'tinggi_cm'     => 'integer',
        'is_active'     => 'boolean',
        'stock'         => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('urutan');
    }

    public function scopeCustomWa($query)
    {
        return $query->where('tipe_produk', self::TIPE_CUSTOM_WA);
    }

    public function scopeEcommerce($query)
    {
        return $query->where('tipe_produk', self::TIPE_ECOMMERCE);
    }

    public function isEcommerce(): bool
    {
        return $this->tipe_produk === self::TIPE_ECOMMERCE;
    }

    public function isCustomWa(): bool
    {
        return $this->tipe_produk !== self::TIPE_ECOMMERCE;
    }

    public function getTipeLabelAttribute(): string
    {
        return $this->isEcommerce() ? 'E-Commerce (Ready Stock)' : 'Pesanan Kustom (WA)';
    }

    /**
     * Check if product is in stock.
     */
    public function scopeInStock($query)
    {
        return $query->where('stock', '>', 0);
    }

    /**
     * Check if product is available for purchase (active + in stock).
     */
    public function getIsAvailableAttribute(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    public function hasCalculator(): bool
    {
        return in_array($this->price_mode, [self::PRICE_MODE_CALCULATOR_ONLY, self::PRICE_MODE_BOTH]);
    }

    public function hasPriceRange(): bool
    {
        return in_array($this->price_mode, [self::PRICE_MODE_RANGE_ONLY, self::PRICE_MODE_BOTH, null, '']);
    }

    /**
     * Parse and sanitize decimal input string/float (supports both 0,5 and 0.5).
     */
    public static function parseDecimal($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_string($value)) {
            $normalized = trim(str_replace(',', '.', $value));
            $normalized = preg_replace('/[^\d.]/', '', $normalized);
            return (float) $normalized;
        }

        return 0.0;
    }

    /**
     * Hitung harga pesanan berdasarkan dimensi P x L dalam meter.
     * Mengakomodasi aturan luas minimum (min_area_m2).
     */
    public function calculatePriceByDimensions($panjangMeter, $lebarMeter): array
    {
        $p = max(0, self::parseDecimal($panjangMeter));
        $l = max(0, self::parseDecimal($lebarMeter));
        $actualArea = round($p * $l, 4);

        $minArea = (float) ($this->min_area_m2 ?: 1.0);
        $billableArea = max($actualArea, $minArea);

        $ratePerM2 = (int) ($this->price_per_m2 ?: ($this->harga_default ?: $this->harga_min));
        $subtotal = (int) round($billableArea * $ratePerM2);

        return [
            'panjang_m'       => $p,
            'lebar_m'         => $l,
            'actual_area_m2'  => $actualArea,
            'min_area_m2'     => $minArea,
            'billable_area_m2'=> $billableArea,
            'rate_per_m2'     => $ratePerM2,
            'subtotal'        => $subtotal,
            'subtotal_formatted' => 'Rp ' . number_format($subtotal, 0, ',', '.'),
        ];
    }

    /**
     * Formatted price range / calculator string.
     * Example: "Rp 350.000 - Rp 500.000" or "Rp 350.000 / m² (Kalkulator)"
     */
    public function getHargaDisplayAttribute(): string
    {
        if ($this->price_mode === self::PRICE_MODE_CALCULATOR_ONLY && $this->price_per_m2 > 0) {
            return 'Rp ' . number_format($this->price_per_m2, 0, ',', '.') . ' / m²';
        }

        $min = $this->harga_min ?: $this->harga_default;
        $max = $this->harga_max;

        if ($max && $max > $min) {
            $range = 'Rp ' . number_format($min, 0, ',', '.') . ' - Rp ' . number_format($max, 0, ',', '.');
            if ($this->price_mode === self::PRICE_MODE_BOTH && $this->price_per_m2 > 0) {
                return $range . ' (Tersedia Kalkulator P×L)';
            }
            return $range;
        }

        if ($min > 0) {
            $single = 'Rp ' . number_format($min, 0, ',', '.');
            if ($this->price_mode === self::PRICE_MODE_BOTH && $this->price_per_m2 > 0) {
                return $single . ' (Tersedia Kalkulator P×L)';
            }
            return $single;
        }

        if ($this->price_per_m2 > 0) {
            return 'Rp ' . number_format($this->price_per_m2, 0, ',', '.') . ' / m²';
        }

        return 'Hubungi Kami';
    }

    /**
     * Get product photo URL — supports both Storage (new) and legacy public paths.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (!$this->foto) {
            return null;
        }

        // Check new Storage path first
        if (Storage::disk('public')->exists('products/' . $this->foto)) {
            return asset('storage/products/' . $this->foto);
        }

        // Fallback to legacy public path
        if (file_exists(public_path('uploads/products/' . $this->foto))) {
            return asset('uploads/products/' . $this->foto);
        }

        return null;
    }

    /**
     * Formatted stock display.
     */
    public function getStockDisplayAttribute(): string
    {
        if ($this->stock <= 0) {
            return 'Habis';
        }
        return (string) $this->stock;
    }
}
