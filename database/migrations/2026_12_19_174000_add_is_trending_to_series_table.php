<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('series') && !Schema::hasColumn('series', 'is_trending')) {
            Schema::table('series', function (Blueprint $table) {
                $table->boolean('is_trending')->default(false)->after('is_featured');
                $table->index('is_trending');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('series') && Schema::hasColumn('series', 'is_trending')) {
            Schema::table('series', function (Blueprint $table) {
                $table->dropIndex(['is_trending']);
                $table->dropColumn('is_trending');
            });
        }
    }
};
