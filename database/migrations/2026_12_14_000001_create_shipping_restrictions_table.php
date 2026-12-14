<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wilayah pengiriman yang dinonaktifkan admin (provinsi atau kabupaten/kota).
 * Tabel kosong berarti seluruh wilayah Indonesia dilayani.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_restrictions', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 40)->unique(); // province:32 | regency:3273
            $table->string('scope', 20);               // province | regency
            $table->string('province_id', 20)->nullable();
            $table->string('province_name', 150)->nullable();
            $table->string('regency_id', 20)->nullable();
            $table->string('regency_name', 150)->nullable();
            $table->timestamps();

            $table->index('scope');
            $table->index('province_id');
            $table->index('regency_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_restrictions');
    }
};
