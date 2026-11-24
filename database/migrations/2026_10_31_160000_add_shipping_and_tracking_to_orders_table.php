<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Tambahkan kolom kurir, nomor resi, dan ongkos kirim
            if (!Schema::hasColumn('orders', 'kurir')) {
                $table->string('kurir', 50)->nullable()->after('shipping_detail')
                      ->comment('Nama kurir / jasa pengiriman (Gosend, JNE, dll)');
            }
            if (!Schema::hasColumn('orders', 'nomor_resi')) {
                $table->string('nomor_resi', 100)->nullable()->after('kurir')
                      ->comment('Nomor resi pengiriman dari kurir');
            }
            if (!Schema::hasColumn('orders', 'shipping_cost')) {
                $table->unsignedInteger('shipping_cost')->default(0)->after('nomor_resi')
                      ->comment('Ongkos kirim flat per area (Rp)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumnIfExists('shipping_cost');
            $table->dropColumnIfExists('nomor_resi');
            $table->dropColumnIfExists('kurir');
        });
    }
};

