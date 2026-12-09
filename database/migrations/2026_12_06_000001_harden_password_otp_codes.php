<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('password_otp_codes')) {
            return;
        }

        // OTP kini disimpan sebagai hash (bcrypt), bukan plaintext.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE password_otp_codes MODIFY otp_code VARCHAR(255) NOT NULL');
        }

        if (! Schema::hasColumn('password_otp_codes', 'attempts')) {
            Schema::table('password_otp_codes', function (Blueprint $table) {
                $table->unsignedTinyInteger('attempts')->default(0)->after('is_used');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('password_otp_codes')) {
            return;
        }

        if (Schema::hasColumn('password_otp_codes', 'attempts')) {
            Schema::table('password_otp_codes', function (Blueprint $table) {
                $table->dropColumn('attempts');
            });
        }
    }
};
