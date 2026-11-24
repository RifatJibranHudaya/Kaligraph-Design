<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->string('area_name', 100)->comment('Nama tampilan area, mis: Kota Semarang');
            $table->string('regency_keyword', 100)->comment('Kata kunci pencocokan nama kabupaten/kota dari Emsifa');
            $table->unsignedInteger('biaya_kirim')->default(0)->comment('Ongkos kirim flat (Rp)');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed data ongkir flat 5 area Jawa Tengah
        DB::table('shipping_rates')->insert([
            ['area_name' => 'Kota Semarang',       'regency_keyword' => 'KOTA SEMARANG',       'biaya_kirim' => 15000,  'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['area_name' => 'Kabupaten Semarang',   'regency_keyword' => 'KABUPATEN SEMARANG',   'biaya_kirim' => 20000,  'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['area_name' => 'Kabupaten Demak',      'regency_keyword' => 'KABUPATEN DEMAK',      'biaya_kirim' => 18000,  'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['area_name' => 'Kabupaten Kudus',      'regency_keyword' => 'KABUPATEN KUDUS',      'biaya_kirim' => 22000,  'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['area_name' => 'Kabupaten Jepara',     'regency_keyword' => 'KABUPATEN JEPARA',     'biaya_kirim' => 25000,  'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['area_name' => 'Kabupaten Grobogan',   'regency_keyword' => 'KABUPATEN GROBOGAN',   'biaya_kirim' => 25000,  'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};

