<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audio_albums', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('banner')->nullable();
            $table->string('artist_narrator')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('language', 10)->default('hi');
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('published');
            $table->timestamps();

            $table->index('is_premium');
            $table->index('is_featured');
            $table->index('language');
        });

        Schema::create('audio_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->nullable()->constrained('audio_albums')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('audio_url')->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->string('thumbnail')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('artist_narrator')->nullable();
            $table->longText('lyrics')->nullable();
            $table->string('language', 10)->default('hi');
            $table->boolean('is_premium')->default(false);
            $table->integer('display_order')->default(0);
            $table->unsignedBigInteger('plays_count')->default(0);
            $table->string('status', 20)->default('published');
            $table->timestamps();

            $table->index('album_id');
            $table->index('category_id');
            $table->index('is_premium');
            $table->index('language');
            $table->index('plays_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_tracks');
        Schema::dropIfExists('audio_albums');
    }
};
