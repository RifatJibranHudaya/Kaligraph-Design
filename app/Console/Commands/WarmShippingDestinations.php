<?php

namespace App\Console\Commands;

use App\Services\RajaOngkirService;
use Illuminate\Console\Command;

class WarmShippingDestinations extends Command
{
    protected $signature = 'shipping:warm-destinations {keywords?* : Daftar kata kunci kota/kecamatan populer}';

    protected $description = 'Pra-cache destinasi RajaOngkir populer ke tabel shipping_destinations agar hemat kuota Starter.';

    public function handle(RajaOngkirService $rajaOngkir): int
    {
        if (! RajaOngkirService::hasApiKey()) {
            $this->error('RAJAONGKIR_API_KEY belum dikonfigurasi.');

            return self::FAILURE;
        }

        $keywords = $this->argument('keywords');
        if (empty($keywords)) {
            $keywords = [
                'demak',
                'semarang',
                'kudus',
                'jepara',
                'purwodadi',
                'jakarta selatan',
                'bandung',
                'surabaya',
                'yogyakarta',
                'solo',
            ];
        }

        $totalStored = 0;
        foreach ($keywords as $keyword) {
            if ($rajaOngkir->isQuotaGuarded()) {
                $this->warn('Quota guard tercapai, menghentikan pemanasan cache.');
                break;
            }

            try {
                $results = $rajaOngkir->searchDestination((string) $keyword, 10);
                $count = count($results);
                $totalStored += $count;
                $this->info("✓ '{$keyword}' -> {$count} destinasi disimpan.");
            } catch (\Throwable $e) {
                $this->warn("✗ '{$keyword}' gagal: " . $e->getMessage());
            }
        }

        $this->info("Selesai. Total destinasi diproses: {$totalStored}. Hit hari ini: " . $rajaOngkir->getDailyHitCount());

        return self::SUCCESS;
    }
}

