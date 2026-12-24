<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('live_aarti_schedules')) {
            Schema::create('live_aarti_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('live_stream_id')->constrained('live_streams')->cascadeOnDelete();
                $table->string('title', 150);
                $table->string('stream_url', 500)->nullable();
                $table->string('thumbnail', 500)->nullable();
                $table->string('schedule_mode', 20)->default('daily'); // daily | one_time
                $table->date('scheduled_date')->nullable();
                $table->string('start_time', 10); // HH:MM or HH:MM:SS (24h IST)
                $table->string('end_time', 10);   // HH:MM or HH:MM:SS (24h IST)
                $table->boolean('is_live_override')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('live_aarti_schedules');
    }
};
