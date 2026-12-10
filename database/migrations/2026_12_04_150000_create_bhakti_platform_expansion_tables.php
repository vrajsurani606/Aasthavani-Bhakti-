<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('title')->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('primary_deity', 60)->nullable();
            $table->string('language', 10)->default('hi');
            $table->unsignedBigInteger('followers_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index('is_featured');
            $table->index('is_active');
            $table->index('display_order');
        });

        Schema::create('artist_follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained('artists')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'artist_id']);
        });

        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('deity_slug', 60)->nullable();
            $table->string('mood_tag', 60)->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_editorial')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'is_public']);
            $table->index('is_editorial');
            $table->index('is_featured');
        });

        Schema::create('playlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained('playlists')->cascadeOnDelete();
            $table->foreignId('audio_track_id')->constrained('audio_tracks')->cascadeOnDelete();
            $table->integer('position')->default(0);
            $table->timestamps();

            $table->unique(['playlist_id', 'audio_track_id']);
            $table->index(['playlist_id', 'position']);
        });

        Schema::create('live_streams', function (Blueprint $table) {
            $table->id();
            $table->string('temple_name');
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('location')->nullable();
            $table->string('deity_slug', 60)->nullable();
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('stream_url')->nullable();
            $table->string('stream_type', 20)->default('scheduled'); // hls, mp4, scheduled
            $table->string('aarti_time', 40)->nullable();
            $table->string('schedule_label')->nullable();
            $table->timestamp('next_aarti_at')->nullable();
            $table->boolean('is_live')->default(false);
            $table->unsignedBigInteger('viewers_count')->default(0);
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_live', 'is_active']);
            $table->index('display_order');
        });

        Schema::create('search_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('query', 150);
            $table->json('filters')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::table('audio_albums', function (Blueprint $table) {
            $table->foreignId('artist_id')->nullable()->after('artist_narrator')->constrained('artists')->nullOnDelete();
            $table->string('deity_slug', 60)->nullable()->after('category_id');
            $table->unsignedSmallInteger('release_year')->nullable()->after('language');
            $table->index('deity_slug');
        });

        Schema::table('audio_tracks', function (Blueprint $table) {
            $table->foreignId('artist_id')->nullable()->after('artist_narrator')->constrained('artists')->nullOnDelete();
            $table->string('deity_slug', 60)->nullable()->after('category_id');
            $table->string('sub_type', 40)->default('bhajan')->after('deity_slug'); // bhajan, aarti, mantra, stotra, chalisa, morning, evening, kirtan, meditation
            $table->index('deity_slug');
            $table->index('sub_type');
        });

        Schema::table('series', function (Blueprint $table) {
            $table->foreignId('artist_id')->nullable()->after('artist_narrator')->constrained('artists')->nullOnDelete();
            $table->string('deity_slug', 60)->nullable()->after('category_id');
            $table->string('sub_type', 40)->default('katha')->after('content_type'); // katha, music_video, live_recording, darshan, kirtan, discourse, mantra_video, festival
            $table->index('deity_slug');
            $table->index('sub_type');
        });

        Schema::table('episodes', function (Blueprint $table) {
            $table->string('deity_slug', 60)->nullable()->after('language');
            $table->string('sub_type', 40)->default('katha')->after('deity_slug');
            $table->index('deity_slug');
            $table->index('sub_type');
        });
    }

    public function down(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropIndex(['deity_slug']);
            $table->dropIndex(['sub_type']);
            $table->dropColumn(['deity_slug', 'sub_type']);
        });

        Schema::table('series', function (Blueprint $table) {
            $table->dropForeign(['artist_id']);
            $table->dropIndex(['deity_slug']);
            $table->dropIndex(['sub_type']);
            $table->dropColumn(['artist_id', 'deity_slug', 'sub_type']);
        });

        Schema::table('audio_tracks', function (Blueprint $table) {
            $table->dropForeign(['artist_id']);
            $table->dropIndex(['deity_slug']);
            $table->dropIndex(['sub_type']);
            $table->dropColumn(['artist_id', 'deity_slug', 'sub_type']);
        });

        Schema::table('audio_albums', function (Blueprint $table) {
            $table->dropForeign(['artist_id']);
            $table->dropIndex(['deity_slug']);
            $table->dropColumn(['artist_id', 'deity_slug', 'release_year']);
        });

        Schema::dropIfExists('search_histories');
        Schema::dropIfExists('live_streams');
        Schema::dropIfExists('playlist_items');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('artist_follows');
        Schema::dropIfExists('artists');
    }
};
