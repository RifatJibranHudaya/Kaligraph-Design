<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('home_content', function (Blueprint $table) {
            if (!Schema::hasColumn('home_content', 'category_label')) {
                $table->string('category_label', 100)->nullable()->after('section');
            }
            if (!Schema::hasColumn('home_content', 'slug')) {
                $table->string('slug', 255)->nullable()->after('title');
                $table->index('slug');
            }
            if (!Schema::hasColumn('home_content', 'image')) {
                $table->string('image', 255)->nullable()->after('content');
            }
            if (!Schema::hasColumn('home_content', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('is_active');
            }
            $table->string('icon', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('home_content', function (Blueprint $table) {
            if (Schema::hasColumn('home_content', 'published_at')) {
                $table->dropColumn('published_at');
            }
            if (Schema::hasColumn('home_content', 'image')) {
                $table->dropColumn('image');
            }
            if (Schema::hasColumn('home_content', 'slug')) {
                $table->dropIndex(['slug']);
                $table->dropColumn('slug');
            }
            if (Schema::hasColumn('home_content', 'category_label')) {
                $table->dropColumn('category_label');
            }
        });
    }
};
