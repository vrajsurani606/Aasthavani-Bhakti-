<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->string('storage_disk', 50)->default('local');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('resolution', 20)->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('access_type', 30)->default('signed_url'); // public, signed_url, hls
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('access_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
