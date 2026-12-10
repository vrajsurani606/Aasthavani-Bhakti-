<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'trial_price')) {
                $table->decimal('trial_price', 10, 2)->default(5.00)->after('price');
            }
            if (!Schema::hasColumn('plans', 'razorpay_plan_id')) {
                $table->string('razorpay_plan_id', 100)->nullable()->after('slug');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (Schema::hasColumn('plans', 'razorpay_plan_id')) {
                $table->dropColumn('razorpay_plan_id');
            }
            if (Schema::hasColumn('plans', 'trial_price')) {
                $table->dropColumn('trial_price');
            }
        });
    }
};
