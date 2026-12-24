<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('live_streams')) {
            Schema::table('live_streams', function (Blueprint $table) {
                $table->string('aarti_time', 255)->nullable()->change();
                $table->string('schedule_label', 255)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('live_streams')) {
            Schema::table('live_streams', function (Blueprint $table) {
                $table->string('aarti_time', 40)->nullable()->change();
                $table->string('schedule_label', 60)->nullable()->change();
            });
        }
    }
};
