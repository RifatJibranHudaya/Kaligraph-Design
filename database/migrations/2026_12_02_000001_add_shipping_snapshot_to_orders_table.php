<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'shipping_courier')) {
                $table->string('shipping_courier', 30)->nullable()->after('shipping_cost');
            }
            if (! Schema::hasColumn('orders', 'shipping_service')) {
                $table->string('shipping_service', 40)->nullable()->after('shipping_courier');
            }
            if (! Schema::hasColumn('orders', 'shipping_etd')) {
                $table->string('shipping_etd', 30)->nullable()->after('shipping_service');
            }
            if (! Schema::hasColumn('orders', 'shipping_weight_gram')) {
                $table->unsignedInteger('shipping_weight_gram')->nullable()->after('shipping_etd');
            }
            if (! Schema::hasColumn('orders', 'shipping_destination_id')) {
                $table->string('shipping_destination_id', 30)->nullable()->after('shipping_weight_gram');
            }
            if (! Schema::hasColumn('orders', 'shipping_postal_code')) {
                $table->string('shipping_postal_code', 10)->nullable()->after('shipping_destination_id');
            }
            if (! Schema::hasColumn('orders', 'shipping_rate_source')) {
                $table->string('shipping_rate_source', 20)->default('rajaongkir')->after('shipping_postal_code');
            }
            if (! Schema::hasColumn('orders', 'shipping_quote_ref')) {
                $table->string('shipping_quote_ref', 64)->nullable()->after('shipping_rate_source');
            }
            if (! Schema::hasColumn('orders', 'shipping_locked_at')) {
                $table->timestamp('shipping_locked_at')->nullable()->after('shipping_quote_ref');
            }
        });

        // Perketat default berat produk untuk e-commerce menjadi 1000g tanpa butuh doctrine/dbal
        if (DB::connection()->getDriverName() === 'mysql' && Schema::hasColumn('products', 'berat_gram')) {
            DB::statement('ALTER TABLE products MODIFY berat_gram INT UNSIGNED NOT NULL DEFAULT 1000');
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = [
                'shipping_courier',
                'shipping_service',
                'shipping_etd',
                'shipping_weight_gram',
                'shipping_destination_id',
                'shipping_postal_code',
                'shipping_rate_source',
                'shipping_quote_ref',
                'shipping_locked_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (DB::connection()->getDriverName() === 'mysql' && Schema::hasColumn('products', 'berat_gram')) {
            DB::statement('ALTER TABLE products MODIFY berat_gram INT UNSIGNED NOT NULL DEFAULT 0');
        }
    }
};

