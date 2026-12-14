<?php

namespace App\Http\Controllers;

use App\Models\ShippingRate;
use App\Models\ShippingRestriction;
use App\Services\WilayahService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class WilayahController extends Controller
{
    public function __construct(private WilayahService $wilayah)
    {
    }

    /**
     * Get list of provinces (provinsi yang dinonaktifkan tidak dikembalikan).
     */
    public function getProvinces(): JsonResponse
    {
        $blocked = ShippingRestriction::blockedSummary();

        $provinces = array_values(array_filter($this->wilayah->provinces(), function ($province) use ($blocked) {
            return ! ShippingRestriction::provinceBlockedIn(
                $blocked,
                isset($province['id']) ? (string) $province['id'] : null,
                $province['name'] ?? null
            );
        }));

        return response()->json($provinces);
    }

    /**
     * Get list of regencies by province ID (kosong bila provinsi dinonaktifkan).
     */
    public function getRegencies(string $provinceId): JsonResponse
    {
        $province = $this->wilayah->findProvince($provinceId);
        $provinceName = $province['name'] ?? null;

        $blocked = ShippingRestriction::blockedSummary();

        if (ShippingRestriction::provinceBlockedIn($blocked, $provinceId, $provinceName)) {
            return response()->json([]);
        }

        $regencies = array_values(array_filter($this->wilayah->regencies($provinceId), function ($regency) use ($blocked) {
            return ! ShippingRestriction::regencyBlockedIn(
                $blocked,
                isset($regency['id']) ? (string) $regency['id'] : null,
                $regency['name'] ?? null
            );
        }));

        return response()->json($regencies);
    }

    /**
     * Get list of districts by regency ID.
     */
    public function getDistricts(string $regencyId): JsonResponse
    {
        return response()->json($this->wilayah->districts($regencyId));
    }

    /**
     * Get list of villages by district ID.
     */
    public function getVillages(string $districtId): JsonResponse
    {
        return response()->json($this->wilayah->villages($districtId));
    }

    /**
     * Cek ongkos kirim berdasarkan nama kabupaten/kota (seluruh Indonesia).
     * Area lokal Jawa Tengah memakai tarif flat khusus; area lain memakai tarif nasional default.
     * Wilayah yang dinonaktifkan admin ditolak sebelum tarif dihitung.
     */
    public function getShippingRate(Request $request): JsonResponse
    {
        $regencyName  = trim((string) $request->get('regency', ''));
        $regencyId    = trim((string) $request->get('regency_id', ''));
        $provinceName = trim((string) $request->get('province', ''));
        $provinceId   = trim((string) $request->get('province_id', ''));

        if ($provinceName === '' && $provinceId !== '') {
            $provinceName = (string) ($this->wilayah->findProvince($provinceId)['name'] ?? '');
        }

        if (ShippingRestriction::isBlocked(
            $provinceId !== '' ? $provinceId : null,
            $provinceName !== '' ? $provinceName : null,
            $regencyId !== '' ? $regencyId : null,
            $regencyName !== '' ? $regencyName : null
        )) {
            return response()->json([
                'available' => false,
                'blocked'   => true,
                'message'   => 'Wilayah tujuan belum terjangkau layanan pengiriman kami.',
            ], 422);
        }

        if ($regencyName === '') {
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
        if (Schema::hasTable('shipping_rates')) {
            try {
                $resolved = ShippingRate::resolveForRegency($regencyName);

                return response()->json([
                    'available'       => true,
                    'is_local'        => $resolved['is_local'],
                    'area_name'       => $resolved['area_name'],
                    'biaya_kirim'     => $resolved['biaya_kirim'],
                    'biaya_formatted' => 'Rp ' . number_format($resolved['biaya_kirim'], 0, ',', '.'),
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('ShippingRate DB lookup failed: ' . $e->getMessage());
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

        $defaultCost = ShippingRate::defaultCost();
        $defaultArea = ShippingRate::defaultArea();

        return response()->json([
            'available'       => true,
            'is_local'        => false,
            'area_name'       => $defaultArea . ' — ' . $regencyName,
            'biaya_kirim'     => $defaultCost,
            'biaya_formatted' => 'Rp ' . number_format($defaultCost, 0, ',', '.'),
        ]);
    }
}
