<?php

namespace App\Services;

use App\Exceptions\ShippingRateUnavailableException;
use App\Models\ShippingDestination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RajaOngkirService
{
    public static function hasApiKey(): bool
    {
        return ! empty(config('services.rajaongkir.key'));
    }

    public static function isConfigured(): bool
    {
        return ! empty(config('services.rajaongkir.key'))
            && ! empty(config('services.rajaongkir.origin_id'));
    }

    public function getDailyHitCount(): int
    {
        return (int) Cache::get($this->quotaCacheKey(), 0);
    }

    public function isQuotaGuarded(): bool
    {
        $guard = (int) config('services.rajaongkir.quota_guard', 90);

        return $this->getDailyHitCount() >= $guard;
    }

    /**
     * Cari destinasi domestik (Direct Search) + simpan permanen ke shipping_destinations.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchDestination(string $keyword, int $limit = 10): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $keyword) ?? '');
        $limit = max(1, min(50, $limit));

        if (mb_strlen($normalized) < 3) {
            return [];
        }

        $queryCacheKey = 'ro:dest:' . sha1(mb_strtolower($normalized)) . ':' . $limit;
        $cachedIds = Cache::get($queryCacheKey);

        if (is_array($cachedIds) && ! empty($cachedIds)) {
            $rows = ShippingDestination::whereIn('rajaongkir_id', $cachedIds)->get()
                ->sortBy(fn (ShippingDestination $d) => array_search($d->rajaongkir_id, $cachedIds, true))
                ->values();

            if ($rows->isNotEmpty()) {
                return $rows->map(fn (ShippingDestination $d) => $this->formatDestination($d))->all();
            }
        }

        if (! self::hasApiKey()) {
            $localFallback = ShippingDestination::searchCached($normalized, $limit);
            if ($localFallback->isNotEmpty()) {
                return $localFallback->map(fn (ShippingDestination $d) => $this->formatDestination($d))->all();
            }

            throw new ShippingRateUnavailableException('Layanan pencarian wilayah RajaOngkir belum dikonfigurasi.');
        }

        if ($this->isQuotaGuarded()) {
            $localFallback = ShippingDestination::searchCached($normalized, $limit);
            if ($localFallback->isNotEmpty()) {
                return $localFallback->map(fn (ShippingDestination $d) => $this->formatDestination($d))->all();
            }

            throw new ShippingRateUnavailableException(
                'Kuota pencarian alamat harian telah mencapai batas aman. Silakan coba beberapa saat lagi atau hubungi admin.'
            );
        }

        $baseUrl = rtrim((string) config('services.rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1'), '/');
        $apiKey = (string) config('services.rajaongkir.key');
        $timeout = max(3, (int) config('services.rajaongkir.timeout', 10));

        try {
            $this->recordHit('destination', $normalized);

            $response = Http::withHeaders(['key' => $apiKey])
                ->acceptJson()
                ->timeout($timeout)
                ->retry(2, 300, null, false)
                ->get("{$baseUrl}/destination/domestic-destination", [
                    'search' => $normalized,
                    'limit'  => $limit,
                    'offset' => 0,
                ]);
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir destination request exception: ' . $e->getMessage(), [
                'keyword' => $normalized,
            ]);

            $localFallback = ShippingDestination::searchCached($normalized, $limit);
            if ($localFallback->isNotEmpty()) {
                return $localFallback->map(fn (ShippingDestination $d) => $this->formatDestination($d))->all();
            }

            throw new ShippingRateUnavailableException('Gagal menghubungi layanan wilayah RajaOngkir.', 503, $e);
        }

        if (! $response->successful()) {
            Log::warning('RajaOngkir destination API failed', [
                'status'  => $response->status(),
                'body'    => mb_substr($response->body(), 0, 400),
                'keyword' => $normalized,
            ]);

            $localFallback = ShippingDestination::searchCached($normalized, $limit);
            if ($localFallback->isNotEmpty()) {
                return $localFallback->map(fn (ShippingDestination $d) => $this->formatDestination($d))->all();
            }

            throw new ShippingRateUnavailableException('Layanan pencarian wilayah sedang gangguan.');
        }

        $items = $response->json('data');
        if (! is_array($items)) {
            return [];
        }

        $storedIds = [];
        $formatted = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = (string) ($item['id'] ?? $item['subdistrict_id'] ?? $item['rajaongkir_id'] ?? '');
            if ($id === '') {
                continue;
            }

            $province = trim((string) ($item['province_name'] ?? $item['province'] ?? ''));
            $city = trim((string) ($item['city_name'] ?? $item['city'] ?? ''));
            $district = trim((string) ($item['district_name'] ?? $item['district'] ?? ''));
            $subdistrict = trim((string) ($item['subdistrict_name'] ?? $item['subdistrict'] ?? ''));
            $postal = trim((string) ($item['zip_code'] ?? $item['postal_code'] ?? ''));
            $rawName = trim((string) ($item['label'] ?? $item['raw_name'] ?? ''));

            if ($rawName === '') {
                $rawName = implode(', ', array_filter([$subdistrict, $district, $city, $province, $postal]));
            }

            $dest = ShippingDestination::updateOrCreate(
                ['rajaongkir_id' => $id],
                [
                    'type'             => $item['type'] ?? ($subdistrict !== '' ? 'subdistrict' : 'district'),
                    'province_name'    => $province ?: '-',
                    'city_name'        => $city ?: '-',
                    'district_name'    => $district ?: null,
                    'subdistrict_name' => $subdistrict ?: null,
                    'postal_code'      => $postal ?: null,
                    'raw_name'         => mb_substr($rawName, 0, 255),
                ]
            );

            $storedIds[] = $dest->rajaongkir_id;
            $formatted[] = $this->formatDestination($dest);
        }

        if (! empty($storedIds)) {
            Cache::put($queryCacheKey, $storedIds, now()->addDays(7));
        }

        return $formatted;
    }

    /**
     * Hitung ongkos kirim domestik RajaOngkir untuk satu atau beberapa kurir dalam 1 hit.
     *
     * @param string            $destinationId district/subdistrict ID RajaOngkir
     * @param int               $weightGram
     * @param array<int,string> $couriers
     * @return array<int, array{code:string,name:string,service:string,description:string,cost:int,etd:string}>
     */
    public function cost(string $destinationId, int $weightGram, array $couriers = []): array
    {
        if (! self::isConfigured()) {
            throw new ShippingRateUnavailableException('Layanan ongkos kirim RajaOngkir belum dikonfigurasi.');
        }

        $originId = (string) config('services.rajaongkir.origin_id');
        $courierList = ! empty($couriers)
            ? $couriers
            : (array) config('services.rajaongkir.couriers', ['jne', 'sicepat', 'jnt', 'anteraja', 'pos']);

        $courierList = array_values(array_unique(array_filter(array_map(
            fn ($c) => strtolower(trim((string) $c)),
            $courierList
        ))));

        if (empty($courierList)) {
            $courierList = ['jne', 'sicepat', 'jnt', 'anteraja', 'pos'];
        }

        sort($courierList);
        $weight = max(1, $weightGram);
        $weightBucket = (int) (ceil($weight / 250) * 250);
        $courierParam = implode(':', $courierList);

        $cacheKey = sprintf('ro:cost:%s:%s:%d:%s', $originId, $destinationId, $weightBucket, implode('-', $courierList));
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        if ($this->isQuotaGuarded()) {
            throw new ShippingRateUnavailableException(
                'Sedang memuat tarif pengiriman (batas kuota harian tercapai). Silakan coba beberapa saat lagi atau hubungi admin.'
            );
        }

        $baseUrl = rtrim((string) config('services.rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1'), '/');
        $apiKey = (string) config('services.rajaongkir.key');
        $timeout = max(3, (int) config('services.rajaongkir.timeout', 10));

        try {
            $this->recordHit('cost', $destinationId);

            $response = Http::withHeaders(['key' => $apiKey])
                ->acceptJson()
                ->asForm()
                ->timeout($timeout)
                ->retry(2, 300, null, false)
                ->post("{$baseUrl}/calculate/domestic-cost", [
                    'origin'      => $originId,
                    'destination' => $destinationId,
                    'weight'      => $weight,
                    'courier'     => $courierParam,
                    'price'       => 'lowest',
                ]);
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir cost request exception: ' . $e->getMessage(), [
                'destination_id' => $destinationId,
                'weight'         => $weight,
            ]);

            throw new ShippingRateUnavailableException('Gagal menghubungi layanan ongkir RajaOngkir.', 503, $e);
        }

        if (! $response->successful()) {
            Log::warning('RajaOngkir cost API failed', [
                'status'         => $response->status(),
                'body'           => mb_substr($response->body(), 0, 400),
                'destination_id' => $destinationId,
                'weight'         => $weight,
            ]);

            throw new ShippingRateUnavailableException('Tarif pengiriman sementara tidak dapat diambil dari kurir.');
        }

        $rawData = $response->json('data');
        if (! is_array($rawData) || empty($rawData)) {
            Log::warning('RajaOngkir cost API returned empty data', [
                'destination_id' => $destinationId,
                'weight'         => $weight,
            ]);

            throw new ShippingRateUnavailableException('Layanan kurir untuk tujuan ini sedang tidak tersedia.');
        }

        $options = [];
        foreach ($rawData as $row) {
            if (! is_array($row)) {
                continue;
            }

            $cost = (int) ($row['cost'] ?? 0);
            // K2: Tarif <= 0 dari API dianggap tidak sah (tidak ada free shipping)
            if ($cost <= 0) {
                continue;
            }

            $code = strtolower(trim((string) ($row['code'] ?? '')));
            $service = trim((string) ($row['service'] ?? ''));

            if ($code === '' || $service === '') {
                continue;
            }

            $options[] = [
                'code'           => $code,
                'name'           => trim((string) ($row['name'] ?? strtoupper($code))),
                'service'        => $service,
                'description'    => trim((string) ($row['description'] ?? $service)),
                'cost'           => $cost,
                'cost_formatted' => 'Rp ' . number_format($cost, 0, ',', '.'),
                'etd'            => $this->normalizeEtd((string) ($row['etd'] ?? '')),
            ];
        }

        if (empty($options)) {
            Log::warning('RajaOngkir cost API returned only zero or invalid rates', [
                'destination_id' => $destinationId,
                'weight'         => $weight,
            ]);

            throw new ShippingRateUnavailableException('Tarif pengiriman tidak valid (Rp 0) dari kurir. Silakan coba lagi atau hubungi admin.');
        }

        usort($options, fn (array $a, array $b) => $a['cost'] <=> $b['cost']);

        $ttl = max(60, (int) config('services.rajaongkir.cache_ttl', 21600));
        Cache::put($cacheKey, $options, $ttl);

        return $options;
    }

    private function formatDestination(ShippingDestination $dest): array
    {
        return [
            'id'               => $dest->rajaongkir_id,
            'rajaongkir_id'    => $dest->rajaongkir_id,
            'type'             => $dest->type,
            'province_name'    => $dest->province_name,
            'city_name'        => $dest->city_name,
            'district_name'    => $dest->district_name,
            'subdistrict_name' => $dest->subdistrict_name,
            'postal_code'      => $dest->postal_code,
            'label'            => $dest->display_label,
        ];
    }

    private function normalizeEtd(string $etd): string
    {
        $clean = trim($etd);
        if ($clean === '') {
            return '-';
        }

        $clean = preg_replace('/\s*days?\b/i', ' hari', $clean) ?? $clean;

        if (! str_contains(strtolower($clean), 'hari') && preg_match('/\d/', $clean)) {
            $clean .= ' hari';
        }

        return mb_substr($clean, 0, 30);
    }

    private function quotaCacheKey(): string
    {
        return 'ro:hits:' . now()->format('Y-m-d');
    }

    private function recordHit(string $type, string $context): void
    {
        $key = $this->quotaCacheKey();
        $ttl = now()->endOfDay()->addHours(2);

        if (! Cache::has($key)) {
            Cache::put($key, 0, $ttl);
        }

        $hits = (int) Cache::increment($key);
        $dailyQuota = max(1, (int) config('services.rajaongkir.daily_quota', 100));

        Log::info('RajaOngkir API hit', [
            'type'        => $type,
            'context'     => mb_substr($context, 0, 80),
            'daily_hits'  => $hits,
            'daily_quota' => $dailyQuota,
        ]);

        // Alert Telegram sekali per hari bila mencapai >= 80% kuota
        $alertThreshold = (int) ceil($dailyQuota * 0.8);
        $alertFlagKey = 'ro:alerted:' . now()->format('Y-m-d');

        if ($hits >= $alertThreshold && ! Cache::has($alertFlagKey)) {
            Cache::put($alertFlagKey, true, $ttl);
            try {
                $telegram = app(TelegramService::class);
                if ($telegram->isConfigured()) {
                    $telegram->send(
                        "⚠️ <b>Peringatan Kuota RajaOngkir</b>\n\n"
                        . "Pemakaian hari ini: <b>{$hits} / {$dailyQuota}</b> hit (" . round(($hits / $dailyQuota) * 100) . "%).\n"
                        . "Sistem akan masuk mode <i>cache-only</i> pada guard " . config('services.rajaongkir.quota_guard', 90) . ' hit.'
                    );
                }
            } catch (\Throwable $e) {
                Log::debug('Failed sending RajaOngkir quota alert: ' . $e->getMessage());
            }
        }
    }
}

