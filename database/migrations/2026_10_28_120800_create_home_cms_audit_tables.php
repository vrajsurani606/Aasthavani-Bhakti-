<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_key', 50)->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('section_type', 50); // banner_carousel, continue_watching, continue_listening, trending_videos, popular_bhajans, category_grid, custom
            $table->integer('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('query_config')->nullable();
            $table->timestamps();

            $table->index('display_order');
            $table->index('is_active');
        });

        Schema::create('home_section_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('home_section_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 50); // series, episode, audio_track, banner
            $table->unsignedBigInteger('item_id');
            $table->string('custom_title')->nullable();
            $table->string('custom_image')->nullable();
            $table->string('custom_link')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['home_section_id', 'display_order']);
        });

        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title');
            $table->longText('content');
            $table->json('seo_meta')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
            $table->string('group', 50)->default('general');
            $table->timestamps();

            $table->index('group');
        });

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'created_at']);
        });

        Schema::create('support_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('status', 30)->default('open'); // open, in_progress, resolved, closed
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('push_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('image_url')->nullable();
            $table->string('target_type', 30)->default('all'); // all, subscribers, non_subscribers, individual
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('payload')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->integer('recipients_count')->default(0);
            $table->string('status', 30)->default('sent'); // pending, sent, failed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_notifications');
        Schema::dropIfExists('support_requests');
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('cms_pages');
        Schema::dropIfExists('home_section_items');
        Schema::dropIfExists('home_sections');
    }
};
