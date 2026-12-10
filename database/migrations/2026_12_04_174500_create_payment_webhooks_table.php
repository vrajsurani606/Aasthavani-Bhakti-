<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 30)->default('razorpay');
            $table->string('merchant_order_id')->nullable()->index();
            $table->string('merchant_subscription_id')->nullable()->index();
            $table->string('event', 100)->nullable();
            $table->string('status', 60)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->longText('payload_json');
            $table->boolean('auth_ok')->default(false);
            $table->boolean('processed')->default(false);
            $table->string('process_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhooks');
    }
};
