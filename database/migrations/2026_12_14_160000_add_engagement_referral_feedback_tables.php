<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'favorite_deity')) {
                $table->string('favorite_deity', 255)->nullable()->after('language_preference');
            }
            if (! Schema::hasColumn('users', 'referral_code')) {
                $table->string('referral_code', 12)->nullable()->unique()->after('favorite_deity');
            }
            if (! Schema::hasColumn('users', 'referred_by_user_id')) {
                $table->unsignedBigInteger('referred_by_user_id')->nullable()->index()->after('referral_code');
            }
        });

        if (! Schema::hasTable('referrals')) {
            Schema::create('referrals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('referrer_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('referred_user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('code_used', 12);
                $table->unsignedInteger('bonus_days')->default(7);
                $table->string('status', 30)->default('completed');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('app_feedbacks')) {
            Schema::create('app_feedbacks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->string('category', 60)->nullable();
                $table->text('message')->nullable();
                $table->string('app_version', 30)->nullable();
                $table->string('platform', 30)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_feedbacks');
        Schema::dropIfExists('referrals');

        Schema::table('users', function (Blueprint $table) {
            foreach (['referred_by_user_id', 'referral_code', 'favorite_deity'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
