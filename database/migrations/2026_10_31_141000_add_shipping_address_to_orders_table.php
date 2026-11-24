<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_province', 100)->nullable()->after('alamat');
            $table->string('shipping_regency', 150)->nullable()->after('shipping_province');
            $table->string('shipping_district', 150)->nullable()->after('shipping_regency');
            $table->string('shipping_village', 150)->nullable()->after('shipping_district');
            $table->text('shipping_detail')->nullable()->after('shipping_village');
            // payment_method: 'manual' or 'midtrans' to differentiate submodules
            $table->string('payment_method', 20)->default('manual')->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'shipping_province',
                'shipping_regency',
                'shipping_district',
                'shipping_village',
                'shipping_detail',
                'payment_method',
            ]);
        });
    }
};

