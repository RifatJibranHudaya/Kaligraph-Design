<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('price_mode', 30)->default('range_only')->after('tipe_produk')->comment('range_only, calculator_only, both');
            $table->unsignedBigInteger('price_per_m2')->nullable()->after('harga_max')->comment('Tarif per m2 untuk kalkulator P x L');
            $table->decimal('min_area_m2', 8, 2)->default(1.00)->after('price_per_m2')->comment('Luas minimum hitungan dalam m2');
            $table->unsignedInteger('berat_gram')->default(0)->after('min_area_m2');
            $table->unsignedSmallInteger('panjang_cm')->nullable()->after('berat_gram');
            $table->unsignedSmallInteger('lebar_cm')->nullable()->after('panjang_cm');
            $table->unsignedSmallInteger('tinggi_cm')->nullable()->after('lebar_cm');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('ukuran', 100)->nullable()->after('produk')->comment('Dimensi atau spesifikasi ukuran');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'price_mode',
                'price_per_m2',
                'min_area_m2',
                'berat_gram',
                'panjang_cm',
                'lebar_cm',
                'tinggi_cm',
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('ukuran');
        });
    }
};

