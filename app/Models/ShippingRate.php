<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = [
        'area_name',
        'regency_keyword',
        'biaya_kirim',
        'is_active',
    ];

    protected $casts = [
        'biaya_kirim' => 'integer',
        'is_active'   => 'boolean',
    ];

    /**
     * Scope hanya tarif aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Cari tarif berdasarkan nama regency/kota (case-insensitive, partial match).
     */
    public static function findByRegencyName(string $regencyName): ?self
    {
        $upper = strtoupper(trim($regencyName));
        return self::active()
            ->get()
            ->first(fn($rate) => str_contains($upper, strtoupper($rate->regency_keyword))
                              || str_contains(strtoupper($rate->regency_keyword), $upper));
    }

    /**
     * Ambil semua area aktif untuk ditampilkan di form.
     */
    public static function getAllActive(): \Illuminate\Database\Eloquent\Collection
    {
        return self::active()->orderBy('area_name')->get();
    }

    /**
     * Tarif default nasional (dapat diubah admin melalui Pengaturan Ongkir).
     */
    public static function defaultCost(): int
    {
        $value = Setting::get('default_shipping_cost', config('shop.default_shipping_cost', 35000));

        return max(1, (int) preg_replace('/[^0-9]/', '', (string) $value));
    }

    public static function defaultArea(): string
    {
        $value = trim((string) Setting::get('default_shipping_area', config('shop.default_shipping_area', 'Pengiriman Nasional')));

        return $value !== '' ? $value : 'Pengiriman Nasional';
    }

    /**
     * Selesaikan tarif pengiriman untuk kabupaten/kota manapun di Indonesia.
     * Menggunakan tarif lokal di database jika cocok, atau fallback ke tarif nasional default.
     *
     * @return array{area_name: string, biaya_kirim: int, is_local: bool}
     */
    public static function resolveForRegency(string $regencyName): array
    {
        $rate = self::findByRegencyName($regencyName);

        if ($rate && (int) $rate->biaya_kirim > 0) {
            return [
                'area_name'   => $rate->area_name,
                'biaya_kirim' => (int) $rate->biaya_kirim,
                'is_local'    => true,
            ];
        }

        $defaultCost = self::defaultCost();
        $defaultArea = self::defaultArea();

        return [
            'area_name'   => $defaultArea . ' — ' . trim($regencyName),
            'biaya_kirim' => $defaultCost,
            'is_local'    => false,
        ];
    }
}

