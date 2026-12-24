<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audio_tracks') && !Schema::hasColumn('audio_tracks', 'is_trending')) {
            Schema::table('audio_tracks', function (Blueprint $table) {
                $table->boolean('is_trending')->default(false)->after('is_premium');
                $table->index('is_trending');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audio_tracks') && Schema::hasColumn('audio_tracks', 'is_trending')) {
            Schema::table('audio_tracks', function (Blueprint $table) {
                $table->dropIndex(['is_trending']);
                $table->dropColumn('is_trending');
            });
        }
    }
};
