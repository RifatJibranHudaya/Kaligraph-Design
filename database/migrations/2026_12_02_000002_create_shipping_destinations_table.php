<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('rajaongkir_id', 30)->unique();
            $table->string('type', 30)->nullable();
            $table->string('province_name', 120);
            $table->string('city_name', 150);
            $table->string('district_name', 150)->nullable();
            $table->string('subdistrict_name', 150)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('raw_name', 255);
            $table->timestamps();

            $table->index(['city_name', 'district_name']);
            $table->index('raw_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_destinations');
    }
};

