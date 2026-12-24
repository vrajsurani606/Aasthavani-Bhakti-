<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Allow null admin_id in audit logs (e.g. failed login on unknown account)
        Schema::table('admin_audit_logs', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->unsignedBigInteger('admin_id')->nullable()->change();
            $table->foreign('admin_id')->references('id')->on('users')->nullOnDelete();
        });

        // 2. Non-deletable trial eligibility ledger keyed by SHA-256 of normalized phone
        if (!Schema::hasTable('trial_claims')) {
            Schema::create('trial_claims', function (Blueprint $table) {
                $table->id();
                $table->string('phone_hash', 64)->unique();
                $table->unsignedBigInteger('first_user_id')->nullable();
                $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
                $table->timestamp('claimed_at');
                $table->timestamps();
            });
        }

        // 3. Support ticket reference tracking & resolution timestamp
        if (Schema::hasTable('support_requests') && !Schema::hasColumn('support_requests', 'ticket_reference')) {
            Schema::table('support_requests', function (Blueprint $table) {
                $table->string('ticket_reference', 32)->nullable()->unique()->after('id');
                if (!Schema::hasColumn('support_requests', 'resolved_at')) {
                    $table->timestamp('resolved_at')->nullable()->after('admin_notes');
                }
            });
        }

        // 4. Refund & dispute tracking columns on payment transactions
        if (Schema::hasTable('payment_transactions') && !Schema::hasColumn('payment_transactions', 'refunded_amount')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->decimal('refunded_amount', 10, 2)->default(0)->after('amount');
                $table->string('refund_reference', 120)->nullable()->after('gateway_signature');
                $table->text('refund_reason')->nullable()->after('refund_reference');
                $table->timestamp('refunded_at')->nullable()->after('paid_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_transactions') && Schema::hasColumn('payment_transactions', 'refunded_amount')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->dropColumn(['refunded_amount', 'refund_reference', 'refund_reason', 'refunded_at']);
            });
        }

        if (Schema::hasTable('support_requests') && Schema::hasColumn('support_requests', 'ticket_reference')) {
            Schema::table('support_requests', function (Blueprint $table) {
                $table->dropUnique(['ticket_reference']);
                $table->dropColumn(['ticket_reference', 'admin_notes', 'resolved_at']);
            });
        }

        Schema::dropIfExists('trial_claims');
    }
};
