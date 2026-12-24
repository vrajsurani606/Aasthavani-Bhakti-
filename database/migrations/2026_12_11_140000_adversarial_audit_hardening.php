<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('payment_transactions', 'invoice_number')) {
                    $table->string('invoice_number', 48)->nullable()->unique()->after('transaction_reference');
                }
                if (! Schema::hasColumn('payment_transactions', 'sac_code')) {
                    $table->string('sac_code', 16)->default('998439')->after('currency');
                }
                if (! Schema::hasColumn('payment_transactions', 'taxable_amount')) {
                    $table->decimal('taxable_amount', 10, 2)->nullable()->after('amount');
                }
                if (! Schema::hasColumn('payment_transactions', 'gst_rate')) {
                    $table->decimal('gst_rate', 5, 2)->default(18.00)->after('taxable_amount');
                }
                if (! Schema::hasColumn('payment_transactions', 'gst_amount')) {
                    $table->decimal('gst_amount', 10, 2)->nullable()->after('gst_rate');
                }
                if (! Schema::hasColumn('payment_transactions', 'cgst_amount')) {
                    $table->decimal('cgst_amount', 10, 2)->nullable()->after('gst_amount');
                }
                if (! Schema::hasColumn('payment_transactions', 'sgst_amount')) {
                    $table->decimal('sgst_amount', 10, 2)->nullable()->after('cgst_amount');
                }
                if (! Schema::hasColumn('payment_transactions', 'terms_accepted_at')) {
                    $table->timestamp('terms_accepted_at')->nullable()->after('paid_at');
                }
                if (! Schema::hasColumn('payment_transactions', 'terms_accepted_ip')) {
                    $table->string('terms_accepted_ip', 45)->nullable()->after('terms_accepted_at');
                }
            });
        }

        if (Schema::hasTable('payment_webhooks') && ! Schema::hasColumn('payment_webhooks', 'event_id')) {
            Schema::table('payment_webhooks', function (Blueprint $table) {
                $table->string('event_id', 120)->nullable()->unique()->after('gateway');
            });
        }

        if (! Schema::hasTable('live_reminders')) {
            Schema::create('live_reminders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('live_stream_id')->constrained('live_streams')->cascadeOnDelete();
                $table->timestamp('reminded_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'live_stream_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('live_reminders');

        if (Schema::hasTable('payment_webhooks') && Schema::hasColumn('payment_webhooks', 'event_id')) {
            Schema::table('payment_webhooks', function (Blueprint $table) {
                $table->dropUnique(['event_id']);
                $table->dropColumn('event_id');
            });
        }

        if (Schema::hasTable('payment_transactions') && Schema::hasColumn('payment_transactions', 'invoice_number')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->dropUnique(['invoice_number']);
                $table->dropColumn([
                    'invoice_number', 'sac_code', 'taxable_amount', 'gst_rate',
                    'gst_amount', 'cgst_amount', 'sgst_amount', 'terms_accepted_at', 'terms_accepted_ip',
                ]);
            });
        }
    }
};
