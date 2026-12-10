<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20)->index(); // whatsapp | sms
            $table->string('provider', 40)->nullable();
            $table->string('recipient', 40)->index();
            $table->string('template_name', 128)->nullable();
            $table->string('status', 30)->index(); // sent | logged | failed | skipped
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('transaction_id')->nullable()->index();
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
