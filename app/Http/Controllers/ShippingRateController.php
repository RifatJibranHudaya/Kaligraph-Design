<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\ShippingRate;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShippingRateController extends Controller
{
    /**
     * Halaman pengaturan ongkos kirim (tarif area + tarif nasional default).
     */
    public function index()
    {
        $rates = ShippingRate::orderBy('area_name')->get();

        $defaultCost = ShippingRate::defaultCost();
        $defaultArea = ShippingRate::defaultArea();

        return view('settings.shipping', compact('rates', 'defaultCost', 'defaultArea'));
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
