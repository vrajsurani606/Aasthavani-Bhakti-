<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('otp_verifications')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE otp_verifications MODIFY expires_at DATETIME NOT NULL');
        } else {
            Schema::table('otp_verifications', function (Blueprint $table) {
                $table->dateTime('expires_at')->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('otp_verifications')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE otp_verifications MODIFY expires_at TIMESTAMP NULL DEFAULT NULL');
        }
    }
};
