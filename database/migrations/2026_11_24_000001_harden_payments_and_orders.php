<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perluas nilai payment_status agar status gagal/kedaluwarsa bisa disimpan.
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement(
                "ALTER TABLE orders MODIFY payment_status ENUM('pending','verified','rejected','expired','failed') NOT NULL DEFAULT 'pending'"
            );
        }

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'midtrans_transaction_id')) {
                $table->string('midtrans_transaction_id', 100)
                    ->nullable()
                    ->unique()
                    ->after('metode')
                    ->comment('ID transaksi Midtrans untuk idempotensi webhook');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'midtrans_attempt')) {
                $table->unsignedSmallInteger('midtrans_attempt')
                    ->default(0)
                    ->after('midtrans_order_id')
                    ->comment('Jumlah percobaan pembuatan transaksi Snap');
            }

            // Mempercepat query order Midtrans yang belum dibayar (auto-expire).
            $table->index(['payment_method', 'status', 'created_at'], 'orders_unpaid_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_unpaid_lookup_index');

            if (Schema::hasColumn('orders', 'midtrans_attempt')) {
                $table->dropColumn('midtrans_attempt');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['midtrans_transaction_id']);
            $table->dropColumn('midtrans_transaction_id');
        });

        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql') {
            \Illuminate\Support\Facades\DB::statement(
                "ALTER TABLE orders MODIFY payment_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending'"
            );
        }
    }
};
