<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('production');
        Schema::dropIfExists('stock_records');
    }

    public function down(): void
    {
        // Modul Produksi & Stok sudah dihapus permanen.
        // Struktur lama dapat dipulihkan dari backup database bila benar-benar diperlukan.
    }
};
