<?php

namespace Tests\Unit;

use App\Exceptions\ShippingRateUnavailableException;
use App\Models\ShippingDestination;
use App\Services\RajaOngkirService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RajaOngkirServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.rajaongkir.key'         => 'unit-test-key',
            'services.rajaongkir.base_url'    => 'https://rajaongkir.komerce.id/api/v1',
            'services.rajaongkir.origin_id'   => '31555',
            'services.rajaongkir.couriers'    => ['jne', 'sicepat'],
            'services.rajaongkir.daily_quota' => 100,
            'services.rajaongkir.quota_guard' => 90,
        ]);
    }

    public function test_search_destination_caches_results_in_db_and_reduces_api_hits(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [[
                    'id'               => 68423,
                    'label'            => 'SENAYAN, KEBAYORAN BARU, JAKARTA SELATAN, DKI JAKARTA, 12190',
                    'province_name'    => 'DKI JAKARTA',
                    'city_name'        => 'JAKARTA SELATAN',
                    'district_name'    => 'KEBAYORAN BARU',
                    'subdistrict_name' => 'SENAYAN',
                    'zip_code'         => '12190',
                ]],
            ], 200),
        ]);

        $service = app(RajaOngkirService::class);

        $first = $service->searchDestination('kebayoran baru', 10);
        $second = $service->searchDestination('kebayoran baru', 10);

        $this->assertCount(1, $first);
        $this->assertEquals('68423', $first[0]['rajaongkir_id']);
        $this->assertEquals($first, $second);
        $this->assertSame(1, $service->getDailyHitCount());
        $this->assertDatabaseHas('shipping_destinations', [
            'rajaongkir_id' => '68423',
            'postal_code'   => '12190',
        ]);
    }

    public function test_cost_caches_by_250g_bucket_and_filters_zero_cost(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'FREE_ERR', 'cost' => 0, 'etd' => '1'],
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'cost' => 18000, 'etd' => '2-3 day'],
                    ['code' => 'sicepat', 'name' => 'SiCepat', 'service' => 'SIUNT', 'cost' => 16500, 'etd' => '2-3 day'],
                ],
            ], 200),
        ]);

        $service = app(RajaOngkirService::class);

        // 800g & 900g sama-sama masuk bucket 1000g -> hanya 1 HTTP hit
        $first = $service->cost('68423', 800);
        $second = $service->cost('68423', 900);

        $this->assertCount(2, $first);
        $this->assertSame(16500, $first[0]['cost']); // sorted lowest first, cost=0 difilter
        $this->assertSame($first, $second);
        $this->assertSame(1, $service->getDailyHitCount());
    }

    public function test_cost_throws_unavailable_when_only_zero_cost_returned(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'cost' => 0, 'etd' => '2-3'],
                ],
            ], 200),
        ]);

        $this->expectException(ShippingRateUnavailableException::class);

        app(RajaOngkirService::class)->cost('68423', 1000);
    }

    public function test_quota_guard_blocks_uncached_cost_but_allows_cached(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'cost' => 19000, 'etd' => '2-3'],
                ],
            ], 200),
        ]);

        $service = app(RajaOngkirService::class);
        $cachedResult = $service->cost('68423', 1000);
        $this->assertNotEmpty($cachedResult);

        // Set quota melewati guard (90)
        Cache::put('ro:hits:' . now()->format('Y-m-d'), 90, now()->addHours(2));

        // Cache hit tetap berhasil meski kuota penuh
        $fromCache = $service->cost('68423', 1000);
        $this->assertSame(19000, $fromCache[0]['cost']);

        // Destinasi baru (cache miss) ditolak
        $this->expectException(ShippingRateUnavailableException::class);
        $service->cost('99999', 1000);
    }
}

