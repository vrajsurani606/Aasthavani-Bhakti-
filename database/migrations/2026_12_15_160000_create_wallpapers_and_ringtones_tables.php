<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wallpaper_categories')) {
            Schema::create('wallpaper_categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80)->unique();
                $table->string('name_en', 120);
                $table->string('name_hi', 120)->nullable();
                $table->string('name_gu', 120)->nullable();
                $table->string('icon_url', 500)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('wallpapers')) {
            Schema::create('wallpapers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('wallpaper_categories')->cascadeOnDelete();
                $table->string('title_en', 180);
                $table->string('title_hi', 180)->nullable();
                $table->string('title_gu', 180)->nullable();
                $table->enum('media_type', ['image', 'video'])->default('image');
                $table->string('thumbnail_url', 500);
                $table->string('full_image_url', 500)->nullable();
                $table->string('video_url', 500)->nullable();
                $table->unsignedInteger('duration_seconds')->nullable();
                $table->boolean('is_todays_special')->default(false);
                $table->boolean('is_premium')->default(false);
                $table->unsignedInteger('downloads_count')->default(0);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['category_id', 'media_type', 'is_active']);
            });
        }

        if (! Schema::hasTable('ringtone_categories')) {
            Schema::create('ringtone_categories', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80)->unique();
                $table->string('name_en', 120);
                $table->string('name_hi', 120)->nullable();
                $table->string('name_gu', 120)->nullable();
                $table->string('thumbnail_url', 500)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ringtones')) {
            Schema::create('ringtones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('ringtone_categories')->cascadeOnDelete();
                $table->enum('tone_type', ['ringtone', 'message_tone'])->default('ringtone');
                $table->string('title_en', 180);
                $table->string('title_hi', 180)->nullable();
                $table->string('title_gu', 180)->nullable();
                $table->string('thumbnail_url', 500)->nullable();
                $table->string('audio_url', 500);
                $table->unsignedInteger('duration_seconds')->default(15);
                $table->boolean('is_popular')->default(false);
                $table->boolean('is_premium')->default(false);
                $table->unsignedInteger('plays_count')->default(0);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['category_id', 'tone_type', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ringtones');
        Schema::dropIfExists('ringtone_categories');
        Schema::dropIfExists('wallpapers');
        Schema::dropIfExists('wallpaper_categories');
    }
};
