<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_requests') && ! Schema::hasColumn('support_requests', 'resolved_at')) {
            Schema::table('support_requests', function (Blueprint $table) {
                $table->timestamp('resolved_at')->nullable()->after('admin_notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('support_requests') && Schema::hasColumn('support_requests', 'resolved_at')) {
            Schema::table('support_requests', function (Blueprint $table) {
                $table->dropColumn('resolved_at');
            });
        }
    }
};
