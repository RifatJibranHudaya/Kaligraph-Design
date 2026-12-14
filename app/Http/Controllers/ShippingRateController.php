<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\ShippingRate;
use App\Models\ShippingRestriction;
use App\Services\ActivityLogService;
use App\Services\WilayahService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShippingRateController extends Controller
{
    public function __construct(private WilayahService $wilayah)
    {
    }

    /**
     * Halaman pengaturan ongkos kirim (tarif area + tarif nasional default + batasan wilayah).
     */
    public function index()
    {
        $rates = ShippingRate::orderBy('area_name')->get();

        $defaultCost = ShippingRate::defaultCost();
        $defaultArea = ShippingRate::defaultArea();

        $provinces = $this->wilayah->provinces();
        $blockedShipping = ShippingRestriction::blockedSummary();

        return view('settings.shipping', compact('rates', 'defaultCost', 'defaultArea', 'provinces', 'blockedShipping'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $rate = ShippingRate::create($validated);

        ActivityLogService::log(
            'create_shipping_rate',
            'settings',
            "Tarif ongkir '{$rate->area_name}' ({$rate->regency_keyword}) ditambahkan: Rp " . number_format($rate->biaya_kirim, 0, ',', '.')
        );

        return back()->with('success', "Tarif ongkir untuk '{$rate->area_name}' berhasil ditambahkan.");
    }

    public function update(Request $request, ShippingRate $shippingRate)
    {
        $validated = $this->validated($request, $shippingRate->id);

        $shippingRate->update($validated);

        ActivityLogService::log(
            'update_shipping_rate',
            'settings',
            "Tarif ongkir '{$shippingRate->area_name}' diperbarui menjadi Rp " . number_format($shippingRate->biaya_kirim, 0, ',', '.')
        );

        return back()->with('success', "Tarif ongkir '{$shippingRate->area_name}' berhasil diperbarui.");
    }

    public function destroy(ShippingRate $shippingRate)
    {
        $area = $shippingRate->area_name;
        $shippingRate->delete();

        ActivityLogService::log('delete_shipping_rate', 'settings', "Tarif ongkir '{$area}' dihapus");

        return back()->with('success', "Tarif ongkir '{$area}' berhasil dihapus.");
    }

    public function toggle(ShippingRate $shippingRate)
    {
        $shippingRate->is_active = ! $shippingRate->is_active;
        $shippingRate->save();

        $state = $shippingRate->is_active ? 'diaktifkan' : 'dinonaktifkan';

        ActivityLogService::log('toggle_shipping_rate', 'settings', "Tarif ongkir '{$shippingRate->area_name}' {$state}");

        return back()->with('success', "Tarif ongkir '{$shippingRate->area_name}' berhasil {$state}.");
    }

    /**
     * Simpan tarif default nasional yang dipakai untuk wilayah di luar daftar area.
     */
    public function updateDefaults(Request $request)
    {
        $validated = $request->validate([
            'default_shipping_cost' => 'required',
            'default_shipping_area' => 'required|string|max:100',
        ], [
            'default_shipping_cost.required' => 'Tarif ongkir nasional wajib diisi.',
            'default_shipping_area.required' => 'Nama area nasional wajib diisi.',
        ]);

        $cost = $this->sanitizeMoney($validated['default_shipping_cost']);

        if ($cost < 1) {
            return back()->withErrors(['default_shipping_cost' => 'Tarif ongkir nasional minimal Rp 1.'])->withInput();
        }

        Setting::set('default_shipping_cost', $cost, 'shipping', 'Tarif ongkir nasional default (wilayah di luar area khusus)');
        Setting::set('default_shipping_area', trim($validated['default_shipping_area']), 'shipping', 'Nama area untuk tarif ongkir nasional default');

        ActivityLogService::log(
            'update_shipping_default',
            'settings',
            "Tarif ongkir nasional default diperbarui menjadi Rp " . number_format($cost, 0, ',', '.')
        );

        return back()->with('success', 'Pengaturan tarif ongkir nasional berhasil diperbarui.');
    }

    /**
     * Daftar kabupaten/kota suatu provinsi beserta status aktifnya (khusus admin).
     */
    public function regencies(string $provinceId): JsonResponse
    {
        $province = $this->wilayah->findProvince($provinceId);
        $provinceName = $province['name'] ?? '';
        $blocked = ShippingRestriction::blockedSummary();

        $provinceBlocked = ShippingRestriction::provinceBlockedIn($blocked, $provinceId, $provinceName);

        $regencies = collect($this->wilayah->regencies($provinceId))->map(function ($regency) use ($blocked, $provinceBlocked) {
            $id = (string) ($regency['id'] ?? '');
            $name = (string) ($regency['name'] ?? '');

            return [
                'id'      => $id,
                'name'    => $name,
                'blocked' => $provinceBlocked || ShippingRestriction::regencyBlockedIn($blocked, $id, $name),
            ];
        })->values();

        return response()->json([
            'province_id'      => $provinceId,
            'province_name'    => $provinceName,
            'province_blocked' => $provinceBlocked,
            'regencies'        => $regencies,
        ]);
    }

    /**
     * Aktifkan/nonaktifkan pengiriman untuk satu provinsi atau kabupaten/kota.
     */
    public function toggleWilayah(Request $request)
    {
        $validated = $request->validate([
            'scope'         => ['required', Rule::in([ShippingRestriction::SCOPE_PROVINCE, ShippingRestriction::SCOPE_REGENCY])],
            'province_id'   => 'required|string|max:20',
            'province_name' => 'required|string|max:150',
            'regency_id'    => 'required_if:scope,regency|nullable|string|max:20',
            'regency_name'  => 'required_if:scope,regency|nullable|string|max:150',
        ], [
            'scope.required'       => 'Jenis wilayah wajib dipilih.',
            'province_id.required' => 'Provinsi wajib dipilih.',
            'regency_id.required_if' => 'Kabupaten/kota wajib dipilih.',
        ]);

        if ($validated['scope'] === ShippingRestriction::SCOPE_REGENCY) {
            $blocked = ShippingRestriction::toggleRegency(
                $validated['regency_id'],
                $validated['regency_name'],
                $validated['province_id'],
                $validated['province_name']
            );
            $label = $validated['regency_name'];
        } else {
            $blocked = ShippingRestriction::toggleProvince($validated['province_id'], $validated['province_name']);
            $label = $validated['province_name'];
        }

        $message = "Wilayah '{$label}' " . ($blocked ? 'dinonaktifkan' : 'diaktifkan') . ' untuk pengiriman.';

        ActivityLogService::log('toggle_shipping_restriction', 'settings', $message);

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'blocked' => $blocked,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Aktifkan kembali seluruh wilayah pengiriman.
     */
    public function resetWilayah(Request $request)
    {
        $deleted = ShippingRestriction::resetAll();

        ActivityLogService::log(
            'reset_shipping_restrictions',
            'settings',
            "Seluruh batasan wilayah pengiriman diaktifkan kembali ({$deleted} restriksi dihapus)."
        );

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Seluruh wilayah kembali aktif.']);
        }

        return back()->with('success', 'Seluruh wilayah pengiriman kembali aktif.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'biaya_kirim' => $this->sanitizeMoney($request->input('biaya_kirim')),
        ]);

        $validated = $request->validate([
            'area_name'       => 'required|string|max:100',
            'regency_keyword' => [
                'required',
                'string',
                'max:100',
                Rule::unique('shipping_rates', 'regency_keyword')->ignore($ignoreId),
            ],
            'biaya_kirim'     => 'required|integer|min:1|max:100000000',
            'is_active'       => 'nullable|boolean',
        ], [
            'area_name.required'       => 'Nama area wajib diisi.',
            'regency_keyword.required' => 'Kata kunci kabupaten/kota wajib diisi.',
            'regency_keyword.unique'   => 'Kata kunci kabupaten/kota sudah digunakan.',
            'biaya_kirim.min'          => 'Tarif ongkir minimal Rp 1.',
        ]);

        $validated['regency_keyword'] = strtoupper(trim($validated['regency_keyword']));
        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }

    /**
     * Sanitasi input rupiah: "15.000" / "Rp 15.000" -> 15000.
     */
    private function sanitizeMoney(mixed $value): int
    {
        return (int) preg_replace('/[^0-9]/', '', (string) $value);
    }
}
