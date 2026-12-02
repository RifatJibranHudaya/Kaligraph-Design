<?php

namespace App\Services;

use App\Exceptions\ShippingRateUnavailableException;
use App\Models\ShippingDestination;
use App\Models\ShippingRate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ShippingQuoteService
{
    public function __construct(
        protected RajaOngkirService $rajaOngkir
    ) {
    }

    /**
     * Hitung berat total order dalam gram dari koleksi item (CartItem / OrderItem / array).
     * Memperhitungkan berat volumetrik P x L x T / 6000 jika dimensi produk terisi.
     */
    public function calculateWeightGram(iterable $items): int
    {
        $defaultWeight = max(1, (int) config('shop.shipping.default_weight', 1000));
        $totalWeight = 0;

        foreach ($items as $item) {
            $qty = max(1, (int) (is_array($item) ? ($item['quantity'] ?? 1) : ($item->quantity ?? 1)));
            $product = is_array($item) ? ($item['product'] ?? null) : ($item->product ?? null);

            $actualUnit = ($product && (int) $product->berat_gram > 0)
                ? (int) $product->berat_gram
                : $defaultWeight;

            $volumetricUnit = 0;
            if ($product
                && (int) $product->panjang_cm > 0
                && (int) $product->lebar_cm > 0
                && (int) $product->tinggi_cm > 0) {
                $volumetricUnit = (int) ceil((($product->panjang_cm * $product->lebar_cm * $product->tinggi_cm) / 6000) * 1000);
            }

            $unitWeight = max($actualUnit, $volumetricUnit);
            $totalWeight += ($unitWeight * $qty);
        }

        return $totalWeight > 0 ? $totalWeight : $defaultWeight;
    }

    /**
     * Buat quote ongkos kirim server-side dan simpan ke cache dengan quote_id unik.
     *
     * @return array<string, mixed>
     */
    public function quote(
        ShippingDestination $destination,
        int $weightGram,
        ?int $userId = null,
        ?array $couriers = null
    ): array {
        $weight = max(1, $weightGram);
        $provider = (string) config('shop.shipping.provider', 'rajaongkir');

        if ($provider === 'flat') {
            $options = $this->flatOptions($destination);
            $rateSource = 'flat';
        } else {
            $options = $this->rajaOngkir->cost($destination->rajaongkir_id, $weight, $couriers ?? []);
            $rateSource = 'rajaongkir';
        }

        if (empty($options)) {
            throw new ShippingRateUnavailableException('Tidak ada layanan pengiriman yang tersedia untuk tujuan ini.');
        }

        $quoteId = (string) Str::uuid();
        $payload = [
            'quote_id'       => $quoteId,
            'user_id'        => $userId,
            'destination_id' => $destination->rajaongkir_id,
            'destination'    => [
                'rajaongkir_id'    => $destination->rajaongkir_id,
                'province_name'    => $destination->province_name,
                'city_name'        => $destination->city_name,
                'district_name'    => $destination->district_name,
                'subdistrict_name' => $destination->subdistrict_name,
                'postal_code'      => $destination->postal_code,
                'raw_name'         => $destination->display_label,
            ],
            'weight_gram'    => $weight,
            'rate_source'    => $rateSource,
            'options'        => $options,
            'created_at'     => now()->toIso8601String(),
        ];

        Cache::put($this->quoteCacheKey($quoteId), $payload, now()->addMinutes(60));

        return $payload;
    }

    /**
     * Validasi & ambil opsi ongkir resmi dari server berdasarkan quote_id.
     * Mencegah manipulasi ongkir dari sisi client.
     *
     * @return array<string, mixed>
     */
    public function resolveOption(
        string $quoteId,
        string $destinationId,
        string $courierCode,
        string $serviceCode,
        ?int $userId = null
    ): array {
        $payload = Cache::get($this->quoteCacheKey($quoteId));

        if (! is_array($payload) || empty($payload['options'])) {
            throw new \InvalidArgumentException('Quote ongkos kirim telah kedaluwarsa. Silakan hitung ulang ongkir.');
        }

        if (($payload['destination_id'] ?? '') !== $destinationId) {
            throw new \InvalidArgumentException('Tujuan pengiriman tidak cocok dengan quote ongkos kirim.');
        }

        if ($payload['user_id'] !== null && $userId !== null && (int) $payload['user_id'] !== (int) $userId) {
            throw new \InvalidArgumentException('Quote ongkos kirim tidak valid untuk akun Anda.');
        }

        $targetCourier = strtolower(trim($courierCode));
        $targetService = strtoupper(trim($serviceCode));

        foreach ($payload['options'] as $opt) {
            $optCourier = strtolower(trim((string) ($opt['code'] ?? '')));
            $optService = strtoupper(trim((string) ($opt['service'] ?? '')));

            if ($optCourier === $targetCourier && $optService === $targetService) {
                $cost = (int) ($opt['cost'] ?? 0);
                if ($cost <= 0) {
                    throw new ShippingRateUnavailableException('Tarif ongkos kirim tidak valid (Rp 0).');
                }

                return [
                    'quote_ref'       => $quoteId,
                    'destination_id'  => $destinationId,
                    'destination'     => $payload['destination'],
                    'weight_gram'     => (int) $payload['weight_gram'],
                    'rate_source'     => (string) ($payload['rate_source'] ?? 'rajaongkir'),
                    'courier'         => $optCourier,
                    'courier_name'    => (string) ($opt['name'] ?? strtoupper($optCourier)),
                    'service'         => (string) $opt['service'],
                    'etd'             => (string) ($opt['etd'] ?? '-'),
                    'cost'            => $cost,
                ];
            }
        }

        throw new \InvalidArgumentException('Layanan kurir yang dipilih tidak ditemukan pada quote ongkos kirim.');
    }

    private function quoteCacheKey(string $quoteId): string
    {
        return 'shipping_quote:' . $quoteId;
    }

    /**
     * Fallback mode `flat` khusus test baseline.
     *
     * @return array<int, array<string, mixed>>
     */
    private function flatOptions(ShippingDestination $destination): array
    {
        $rate = ShippingRate::findByRegencyName($destination->city_name ?: $destination->raw_name);
        $cost = $rate && (int) $rate->biaya_kirim > 0 ? (int) $rate->biaya_kirim : 20000;

        return [[
            'code'           => 'jne',
            'name'           => 'JNE (Flat Test)',
            'service'        => 'REG',
            'description'    => 'Layanan Reguler',
            'cost'           => $cost,
            'cost_formatted' => 'Rp ' . number_format($cost, 0, ',', '.'),
            'etd'            => '1-3 hari',
        ]];
    }
}

