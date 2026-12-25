<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table) {
            if (! Schema::hasColumn('cms_pages', 'seo_title')) {
                $table->string('seo_title', 180)->nullable()->after('content');
            }
            if (! Schema::hasColumn('cms_pages', 'seo_description')) {
                $table->string('seo_description', 400)->nullable()->after('seo_title');
            }
            if (! Schema::hasColumn('cms_pages', 'effective_at')) {
                $table->date('effective_at')->nullable()->after('is_published');
            }
            if (! Schema::hasColumn('cms_pages', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('effective_at');
            }
            if (! Schema::hasColumn('cms_pages', 'is_system_page')) {
                $table->boolean('is_system_page')->default(true)->after('published_at');
            }
            if (! Schema::hasColumn('cms_pages', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('is_system_page')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('cms_pages', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('updated_by');
            }
        });

        Schema::create('grievances', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('complainant_name', 120);
            $table->string('complainant_email', 150)->nullable();
            $table->string('complainant_phone', 25)->nullable();
            $table->string('preferred_contact', 20)->default('email');
            $table->string('category', 50);
            $table->string('subject', 200);
            $table->text('description');
            $table->string('transaction_reference', 120)->nullable();
            $table->date('transaction_date')->nullable();
            $table->decimal('transaction_amount', 10, 2)->nullable();
            $table->string('related_url', 500)->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->boolean('consent_accepted')->default(true);
            $table->string('status', 40)->default('submitted');
            $table->string('assigned_officer_name', 120)->default('Parthkumar Joshi');
            $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ethics_classification', 40)->nullable();
            $table->text('resolution_summary')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('disposed_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->timestamp('review_requested_at')->nullable();
            $table->string('review_officer_name', 120)->nullable();
            $table->text('review_decision')->nullable();
            $table->timestamp('review_completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('category');
            $table->index('created_at');
            $table->index('disposed_at');
            $table->index('ethics_classification');
            $table->index('transaction_reference');
        });

        Schema::create('grievance_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grievance_id')->constrained('grievances')->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 20)->default('system'); // user, admin, system
            $table->string('action_type', 40);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->text('message')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamps();

            $table->index(['grievance_id', 'created_at']);
            $table->index('is_internal');
        });

        Schema::create('compliance_orders', function (Blueprint $table) {
            $table->id();
            $table->string('issuing_authority', 180);
            $table->string('reference_number', 120);
            $table->date('received_date');
            $table->string('subject', 240);
            $table->text('summary')->nullable();
            $table->date('compliance_due_date')->nullable();
            $table->string('status', 30)->default('pending'); // pending, in_progress, complied, not_applicable
            $table->date('complied_date')->nullable();
            $table->text('evidence_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('received_date');
            $table->index('complied_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_orders');
        Schema::dropIfExists('grievance_histories');
        Schema::dropIfExists('grievances');

        Schema::table('cms_pages', function (Blueprint $table) {
            $columns = ['seo_title', 'seo_description', 'effective_at', 'published_at', 'is_system_page', 'updated_by', 'archived_at'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('cms_pages', $col)) {
                    if ($col === 'updated_by') {
                        $table->dropConstrainedForeignId('updated_by');
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
