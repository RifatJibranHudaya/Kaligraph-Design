<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Wilayah yang dinonaktifkan untuk pengiriman.
 *
 * Blokir provinsi otomatis memblokir seluruh kabupaten/kotanya. Pencocokan
 * memakai ID wilayah sebagai kunci utama, dengan fallback nama (tanpa
 * membedakan huruf besar/kecil) untuk data lama yang hanya menyimpan nama.
 */
class ShippingRestriction extends Model
{
    public const SCOPE_PROVINCE = 'province';
    public const SCOPE_REGENCY  = 'regency';

    protected $fillable = [
        'scope_key',
        'scope',
        'province_id',
        'province_name',
        'regency_id',
        'regency_name',
    ];

    public static function provinceKey(?string $provinceId, ?string $provinceName = null): ?string
    {
        if ($provinceId) {
            return self::SCOPE_PROVINCE . ':' . $provinceId;
        }

        $name = self::normalizeName($provinceName);

        return $name !== '' ? self::SCOPE_PROVINCE . ':name:' . $name : null;
    }

    public static function regencyKey(?string $regencyId, ?string $regencyName = null): ?string
    {
        if ($regencyId) {
            return self::SCOPE_REGENCY . ':' . $regencyId;
        }

        $name = self::normalizeName($regencyName);

        return $name !== '' ? self::SCOPE_REGENCY . ':name:' . $name : null;
    }

    public static function isProvinceBlocked(?string $provinceId, ?string $provinceName = null): bool
    {
        return self::query()
            ->where('scope', self::SCOPE_PROVINCE)
            ->where(fn ($q) => self::matchWilayah($q, 'province_id', 'province_name', $provinceId, $provinceName))
            ->exists();
    }

    public static function isRegencyBlocked(?string $regencyId, ?string $regencyName = null): bool
    {
        return self::query()
            ->where('scope', self::SCOPE_REGENCY)
            ->where(fn ($q) => self::matchWilayah($q, 'regency_id', 'regency_name', $regencyId, $regencyName))
            ->exists();
    }

    /**
     * Apakah tujuan pengiriman diblokir (provinsi atau kabupaten/kota).
     */
    public static function isBlocked(
        ?string $provinceId = null,
        ?string $provinceName = null,
        ?string $regencyId = null,
        ?string $regencyName = null
    ): bool {
        return self::isProvinceBlocked($provinceId, $provinceName)
            || self::isRegencyBlocked($regencyId, $regencyName);
    }

    /**
     * Toggle blokir provinsi. Mengembalikan true bila sekarang diblokir.
     */
    public static function toggleProvince(string $provinceId, string $provinceName): bool
    {
        $key = self::provinceKey($provinceId, $provinceName);

        return self::toggleByKey($key, [
            'scope'         => self::SCOPE_PROVINCE,
            'province_id'   => $provinceId,
            'province_name' => $provinceName,
            'regency_id'    => null,
            'regency_name'  => null,
        ]);
    }

    /**
     * Toggle blokir kabupaten/kota. Mengembalikan true bila sekarang diblokir.
     */
    public static function toggleRegency(
        string $regencyId,
        string $regencyName,
        string $provinceId,
        string $provinceName
    ): bool {
        $key = self::regencyKey($regencyId, $regencyName);

        return self::toggleByKey($key, [
            'scope'         => self::SCOPE_REGENCY,
            'province_id'   => $provinceId,
            'province_name' => $provinceName,
            'regency_id'    => $regencyId,
            'regency_name'  => $regencyName,
        ]);
    }

    public static function resetAll(): int
    {
        return self::query()->delete();
    }

    /**
     * Ringkasan restriksi untuk dikirim ke view/JS pelanggan.
     */
    public static function blockedSummary(): array
    {
        $provinces = self::blockedProvinces();
        $regencies = self::blockedRegencies();

        return [
            'province_ids'   => $provinces['ids'],
            'province_names' => $provinces['names'],
            'regency_ids'    => $regencies['ids'],
            'regency_names'  => $regencies['names'],
        ];
    }

    /**
     * Cek provinsi terhadap ringkasan blockedSummary() (tanpa query ulang).
     */
    public static function provinceBlockedIn(array $blocked, ?string $provinceId, ?string $provinceName = null): bool
    {
        $id = (string) ($provinceId ?? '');
        $name = self::normalizeName($provinceName);

        return ($id !== '' && in_array($id, $blocked['province_ids'] ?? [], true))
            || ($name !== '' && in_array($name, $blocked['province_names'] ?? [], true));
    }

    /**
     * Cek kabupaten/kota terhadap ringkasan blockedSummary() (tanpa query ulang).
     */
    public static function regencyBlockedIn(array $blocked, ?string $regencyId, ?string $regencyName = null): bool
    {
        $id = (string) ($regencyId ?? '');
        $name = self::normalizeName($regencyName);

        return ($id !== '' && in_array($id, $blocked['regency_ids'] ?? [], true))
            || ($name !== '' && in_array($name, $blocked['regency_names'] ?? [], true));
    }

    /**
     * Daftar provinsi yang diblokir (untuk filter dropdown pelanggan).
     *
     * @return array{ids: array<int, string>, names: array<int, string>}
     */
    public static function blockedProvinces(): array
    {
        $rows = self::where('scope', self::SCOPE_PROVINCE)->get(['province_id', 'province_name']);

        return [
            'ids'   => $rows->pluck('province_id')->filter()->map(fn ($v) => (string) $v)->values()->all(),
            'names' => $rows->pluck('province_name')->filter()->map(fn ($v) => self::normalizeName($v))->values()->all(),
        ];
    }

    /**
     * Daftar kabupaten/kota yang diblokir (untuk filter dropdown pelanggan).
     *
     * @return array{ids: array<int, string>, names: array<int, string>}
     */
    public static function blockedRegencies(): array
    {
        $rows = self::where('scope', self::SCOPE_REGENCY)->get(['regency_id', 'regency_name']);

        return [
            'ids'   => $rows->pluck('regency_id')->filter()->map(fn ($v) => (string) $v)->values()->all(),
            'names' => $rows->pluck('regency_name')->filter()->map(fn ($v) => self::normalizeName($v))->values()->all(),
        ];
    }

    private static function toggleByKey(string $key, array $attributes): bool
    {
        $existing = self::where('scope_key', $key)->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        self::create(array_merge($attributes, ['scope_key' => $key]));

        return true;
    }

    private static function matchWilayah($query, string $idColumn, string $nameColumn, ?string $id, ?string $name)
    {
        $hasCondition = false;

        if ($id !== null && $id !== '') {
            $query->where($idColumn, $id);
            $hasCondition = true;
        }

        $normalized = self::normalizeName($name);
        if ($normalized !== '') {
            $hasCondition
                ? $query->orWhereRaw("UPPER({$nameColumn}) = ?", [$normalized])
                : $query->whereRaw("UPPER({$nameColumn}) = ?", [$normalized]);
            $hasCondition = true;
        }

        if (! $hasCondition) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function normalizeName(?string $name): string
    {
        return mb_strtoupper(trim((string) $name));
    }
}
