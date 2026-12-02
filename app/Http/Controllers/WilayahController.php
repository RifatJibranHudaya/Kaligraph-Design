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
                $response = Http::withoutVerifying()
                    ->timeout(8)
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
        $regencies = Cache::remember("wilayah_regencies_{$provinceId}", 86400, function () use ($provinceId) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(8)
                    ->get(self::BASE_URL . "/regencies/{$provinceId}.json");

                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to fetch regencies for province {$provinceId}: " . $e->getMessage());
            }

            return [];
        });

        return response()->json($regencies);
    }

    /**
     * Get list of districts by regency ID.
     */
    public function getDistricts(string $regencyId): JsonResponse
    {
        $districts = Cache::remember("wilayah_districts_{$regencyId}", 86400, function () use ($regencyId) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(8)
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
                $response = Http::withoutVerifying()
                    ->timeout(8)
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
}

