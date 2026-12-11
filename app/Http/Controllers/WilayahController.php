<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WilayahController extends Controller
{
    private const BASE_URL = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    /**
     * Get list of provinces.
     */
    public function getProvinces(): JsonResponse
    {
        $provinces = Cache::remember('wilayah_provinces', 86400, function () {
            try {
                $response = Http::timeout(8)
                    ->get(self::BASE_URL . '/provinces.json');

                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to fetch provinces from Emsifa API: ' . $e->getMessage());
            }

            // Fallback static list of 34 provinces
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
        });

        return response()->json($provinces);
    }

    /**
     * Get list of regencies by province ID.
     */
    public function getRegencies(string $provinceId): JsonResponse
    {
        $cacheKey = "wilayah_regencies_{$provinceId}";
        $regencies = Cache::get($cacheKey);

        if (!is_array($regencies) || empty($regencies)) {
            try {
                $response = Http::timeout(8)
                    ->get(self::BASE_URL . "/regencies/{$provinceId}.json");

                if ($response->successful() && is_array($response->json()) && !empty($response->json())) {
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

        return response()->json($regencies);
    }

    /**
     * Static fallback regencies when Emsifa API cannot be reached.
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

    /**
     * Get list of districts by regency ID.
     */
    public function getDistricts(string $regencyId): JsonResponse
    {
        $districts = Cache::remember("wilayah_districts_{$regencyId}", 86400, function () use ($regencyId) {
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

        return response()->json($districts);
    }

    /**
     * Get list of villages by district ID.
     */
    public function getVillages(string $districtId): JsonResponse
    {
        $villages = Cache::remember("wilayah_villages_{$districtId}", 86400, function () use ($districtId) {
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

        return response()->json($villages);
    }

    /**
     * Cek ongkos kirim berdasarkan nama kabupaten/kota (seluruh Indonesia).
     * Area lokal Jawa Tengah memakai tarif flat khusus; area lain memakai tarif nasional default.
     */
    public function getShippingRate(\Illuminate\Http\Request $request): JsonResponse
    {
        $regencyName = trim($request->get('regency', ''));

        if (empty($regencyName)) {
            return response()->json(['available' => false, 'message' => 'Nama kabupaten/kota diperlukan.'], 400);
        }

        // Daftar ongkir flat lokal (fallback jika tabel belum ada)
        $flatRates = [
            'KOTA SEMARANG'       => ['area_name' => 'Kota Semarang',     'biaya_kirim' => 15000],
            'KABUPATEN SEMARANG'  => ['area_name' => 'Kabupaten Semarang','biaya_kirim' => 20000],
            'KABUPATEN DEMAK'     => ['area_name' => 'Kabupaten Demak',   'biaya_kirim' => 18000],
            'KABUPATEN KUDUS'     => ['area_name' => 'Kabupaten Kudus',   'biaya_kirim' => 22000],
            'KABUPATEN JEPARA'    => ['area_name' => 'Kabupaten Jepara',  'biaya_kirim' => 25000],
            'KABUPATEN GROBOGAN'  => ['area_name' => 'Kabupaten Grobogan (Purwodadi)', 'biaya_kirim' => 25000],
        ];

        // Prioritaskan master tarif di database (dapat diubah admin).
        if (\Illuminate\Support\Facades\Schema::hasTable('shipping_rates')) {
            try {
                $resolved = \App\Models\ShippingRate::resolveForRegency($regencyName);

                return response()->json([
                    'available'       => true,
                    'is_local'        => $resolved['is_local'],
                    'area_name'       => $resolved['area_name'],
                    'biaya_kirim'     => $resolved['biaya_kirim'],
                    'biaya_formatted' => 'Rp ' . number_format($resolved['biaya_kirim'], 0, ',', '.'),
                ]);
            } catch (\Throwable $e) {
                Log::warning('ShippingRate DB lookup failed: ' . $e->getMessage());
            }
        }

        // Fallback jika tabel belum tersedia: cek flatRates lokal lalu tarif nasional default.
        $upper = strtoupper($regencyName);
        foreach ($flatRates as $keyword => $rate) {
            if (str_contains($upper, $keyword) || str_contains($keyword, $upper)) {
                return response()->json([
                    'available'       => true,
                    'is_local'        => true,
                    'area_name'       => $rate['area_name'],
                    'biaya_kirim'     => $rate['biaya_kirim'],
                    'biaya_formatted' => 'Rp ' . number_format($rate['biaya_kirim'], 0, ',', '.'),
                ]);
            }
        }

        $defaultCost = \App\Models\ShippingRate::defaultCost();
        $defaultArea = \App\Models\ShippingRate::defaultArea();

        return response()->json([
            'available'       => true,
            'is_local'        => false,
            'area_name'       => $defaultArea . ' — ' . $regencyName,
            'biaya_kirim'     => $defaultCost,
            'biaya_formatted' => 'Rp ' . number_format($defaultCost, 0, ',', '.'),
        ]);
    }
}

