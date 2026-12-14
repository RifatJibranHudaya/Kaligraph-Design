<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sumber data wilayah Indonesia (API Emsifa via proxy lokal + cache + fallback).
 *
 * Dipakai bersama oleh API publik (dengan filter restriksi pengiriman) dan
 * pengaturan ongkir admin (tanpa filter).
 */
class WilayahService
{
    public const BASE_URL = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function provinces(): array
    {
        return Cache::remember('wilayah_provinces', 86400, function () {
            try {
                $response = Http::timeout(8)->get(self::BASE_URL . '/provinces.json');

                if ($response->successful() && is_array($response->json())) {
                    return $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to fetch provinces from Emsifa API: ' . $e->getMessage());
            }

            return $this->fallbackProvinces();
        });
    }

    public function findProvince(?string $provinceId): ?array
    {
        if ($provinceId === null || $provinceId === '') {
            return null;
        }

        foreach ($this->provinces() as $province) {
            if ((string) ($province['id'] ?? '') === (string) $provinceId) {
                return $province;
            }
        }

        return null;
    }

    /**
     * @return array<int, array{id: string, name: string, province_id?: string}>
     */
    public function regencies(string $provinceId): array
    {
        $cacheKey = "wilayah_regencies_{$provinceId}";
        $regencies = Cache::get($cacheKey);

        if (! is_array($regencies) || empty($regencies)) {
            try {
                $response = Http::timeout(8)
                    ->get(self::BASE_URL . "/regencies/{$provinceId}.json");

                if ($response->successful() && is_array($response->json()) && ! empty($response->json())) {
                    $regencies = $response->json();
                    Cache::put($cacheKey, $regencies, 86400);
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to fetch regencies for province {$provinceId}: " . $e->getMessage());
            }
        }

        if (empty($regencies)) {
            $regencies = $this->fallbackRegencies($provinceId);
        }

        return $regencies;
    }

    public function districts(string $regencyId): array
    {
        return Cache::remember("wilayah_districts_{$regencyId}", 86400, function () use ($regencyId) {
            try {
                $response = Http::timeout(8)
                    ->get(self::BASE_URL . "/districts/{$regencyId}.json");

                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to fetch districts for regency {$regencyId}: " . $e->getMessage());
            }

            return [];
        });
    }

    public function villages(string $districtId): array
    {
        return Cache::remember("wilayah_villages_{$districtId}", 86400, function () use ($districtId) {
            try {
                $response = Http::timeout(8)
                    ->get(self::BASE_URL . "/villages/{$districtId}.json");

                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to fetch villages for district {$districtId}: " . $e->getMessage());
            }

            return [];
        });
    }

    /**
     * Daftar provinsi statis bila API tidak dapat dihubungi.
     */
    public function fallbackProvinces(): array
    {
        return [
            ["id" => "11", "name" => "ACEH"],
            ["id" => "12", "name" => "SUMATERA UTARA"],
            ["id" => "13", "name" => "SUMATERA BARAT"],
            ["id" => "14", "name" => "RIAU"],
            ["id" => "15", "name" => "JAMBI"],
            ["id" => "16", "name" => "SUMATERA SELATAN"],
            ["id" => "17", "name" => "BENGKULU"],
            ["id" => "18", "name" => "LAMPUNG"],
            ["id" => "19", "name" => "KEPULAUAN BANGKA BELITUNG"],
            ["id" => "21", "name" => "KEPULAUAN RIAU"],
            ["id" => "31", "name" => "DKI JAKARTA"],
            ["id" => "32", "name" => "JAWA BARAT"],
            ["id" => "33", "name" => "JAWA TENGAH"],
            ["id" => "34", "name" => "DI YOGYAKARTA"],
            ["id" => "35", "name" => "JAWA TIMUR"],
            ["id" => "36", "name" => "BANTEN"],
            ["id" => "51", "name" => "BALI"],
            ["id" => "52", "name" => "NUSA TENGGARA BARAT"],
            ["id" => "53", "name" => "NUSA TENGGARA TIMUR"],
            ["id" => "61", "name" => "KALIMANTAN BARAT"],
            ["id" => "62", "name" => "KALIMANTAN TENGAH"],
            ["id" => "63", "name" => "KALIMANTAN SELATAN"],
            ["id" => "64", "name" => "KALIMANTAN TIMUR"],
            ["id" => "65", "name" => "KALIMANTAN UTARA"],
            ["id" => "71", "name" => "SULAWESI UTARA"],
            ["id" => "72", "name" => "SULAWESI TENGAH"],
            ["id" => "73", "name" => "SULAWESI SELATAN"],
            ["id" => "74", "name" => "SULAWESI TENGGARA"],
            ["id" => "75", "name" => "GORONTALO"],
            ["id" => "76", "name" => "SULAWESI BARAT"],
            ["id" => "81", "name" => "MALUKU"],
            ["id" => "82", "name" => "MALUKU UTARA"],
            ["id" => "91", "name" => "PAPUA BARAT"],
            ["id" => "94", "name" => "PAPUA"],
        ];
    }

    /**
     * Kabupaten/kota statis bila API tidak dapat dihubungi.
     */
    private function fallbackRegencies(string $provinceId): array
    {
        $map = [
            '31' => [
                ['id' => '3171', 'province_id' => '31', 'name' => 'KOTA JAKARTA SELATAN'],
                ['id' => '3172', 'province_id' => '31', 'name' => 'KOTA JAKARTA TIMUR'],
                ['id' => '3173', 'province_id' => '31', 'name' => 'KOTA JAKARTA PUSAT'],
                ['id' => '3174', 'province_id' => '31', 'name' => 'KOTA JAKARTA BARAT'],
                ['id' => '3175', 'province_id' => '31', 'name' => 'KOTA JAKARTA UTARA'],
            ],
            '32' => [
                ['id' => '3201', 'province_id' => '32', 'name' => 'KABUPATEN BOGOR'],
                ['id' => '3204', 'province_id' => '32', 'name' => 'KABUPATEN BANDUNG'],
                ['id' => '3215', 'province_id' => '32', 'name' => 'KABUPATEN KARAWANG'],
                ['id' => '3216', 'province_id' => '32', 'name' => 'KABUPATEN BEKASI'],
                ['id' => '3271', 'province_id' => '32', 'name' => 'KOTA BOGOR'],
                ['id' => '3273', 'province_id' => '32', 'name' => 'KOTA BANDUNG'],
                ['id' => '3275', 'province_id' => '32', 'name' => 'KOTA BEKASI'],
                ['id' => '3276', 'province_id' => '32', 'name' => 'KOTA DEPOK'],
            ],
            '33' => [
                ['id' => '3321', 'province_id' => '33', 'name' => 'KABUPATEN DEMAK'],
                ['id' => '3322', 'province_id' => '33', 'name' => 'KABUPATEN SEMARANG'],
                ['id' => '3371', 'province_id' => '33', 'name' => 'KOTA MAGELANG'],
                ['id' => '3372', 'province_id' => '33', 'name' => 'KOTA SURAKARTA'],
                ['id' => '3374', 'province_id' => '33', 'name' => 'KOTA SEMARANG'],
            ],
            '34' => [
                ['id' => '3404', 'province_id' => '34', 'name' => 'KABUPATEN SLEMAN'],
                ['id' => '3471', 'province_id' => '34', 'name' => 'KOTA YOGYAKARTA'],
            ],
            '35' => [
                ['id' => '3515', 'province_id' => '35', 'name' => 'KABUPATEN SIDOARJO'],
                ['id' => '3573', 'province_id' => '35', 'name' => 'KOTA MALANG'],
                ['id' => '3578', 'province_id' => '35', 'name' => 'KOTA SURABAYA'],
            ],
            '36' => [
                ['id' => '3603', 'province_id' => '36', 'name' => 'KABUPATEN TANGERANG'],
                ['id' => '3671', 'province_id' => '36', 'name' => 'KOTA TANGERANG'],
                ['id' => '3674', 'province_id' => '36', 'name' => 'KOTA TANGERANG SELATAN'],
            ],
        ];

        return $map[$provinceId] ?? [];
    }
}
