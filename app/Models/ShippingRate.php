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
}

