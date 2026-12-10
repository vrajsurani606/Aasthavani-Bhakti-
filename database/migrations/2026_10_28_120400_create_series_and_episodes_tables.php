<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('banner')->nullable();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->json('available_languages')->nullable();
            $table->string('artist_narrator')->nullable();
            $table->integer('total_episodes')->default(0);
            $table->string('content_type', 20)->default('video'); // video, audio
            $table->boolean('is_premium')->default(false);
            $table->string('status', 20)->default('published'); // published, draft, scheduled
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('category_id');
            $table->index('is_premium');
            $table->index('status');
            $table->index('is_featured');
        });

        Schema::create('series_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['series_id', 'language_code']);
        });

        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->integer('season_number')->default(1);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->constrained('series')->cascadeOnDelete();
            $table->foreignId('season_id')->nullable()->constrained('seasons')->nullOnDelete();
            $table->integer('episode_number')->default(1);
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('video_url')->nullable();
            $table->string('video_source_type', 30)->default('local'); // local, hls, s3, external
            $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('language', 10)->default('hi');
            $table->json('subtitle_tracks')->nullable();
            $table->boolean('is_premium')->default(false);
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status', 20)->default('published'); // published, draft
            $table->integer('display_order')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            $table->index(['series_id', 'episode_number']);
            $table->index('is_premium');
            $table->index('status');
            $table->index('display_order');
        });

        Schema::create('episode_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('episode_id')->constrained('episodes')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['episode_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episode_translations');
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('seasons');
        Schema::dropIfExists('series_translations');
        Schema::dropIfExists('series');
    }
};
