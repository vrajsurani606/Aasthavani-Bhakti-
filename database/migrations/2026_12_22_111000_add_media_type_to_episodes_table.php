<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('episodes') && !Schema::hasColumn('episodes', 'media_type')) {
            Schema::table('episodes', function (Blueprint $table) {
                $table->string('media_type', 16)->default('video')->after('series_id');
                $table->index('media_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('episodes') && Schema::hasColumn('episodes', 'media_type')) {
            Schema::table('episodes', function (Blueprint $table) {
                $table->dropIndex(['media_type']);
                $table->dropColumn('media_type');
            });
        }
    }
};
