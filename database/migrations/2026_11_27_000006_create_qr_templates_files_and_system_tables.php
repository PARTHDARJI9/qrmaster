<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Reusable Design Templates
        Schema::create('qr_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->json('design_config');
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
        });

        // Uploaded Media Files for File-based QR Codes
        Schema::create('uploaded_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_code_id')->nullable()->index();
            $table->string('original_name', 255);
            $table->string('storage_path', 500);
            $table->string('disk', 50)->default('public');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size_bytes');
            $table->char('sha256_hash', 64)->index();
            $table->unsignedBigInteger('download_count')->default(0);
            $table->timestamps();
        });

        // System Activity Logs for Owner Actions
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('action', 100);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // Backup Records Registry
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename', 255);
            $table->string('disk', 50)->default('local');
            $table->unsignedBigInteger('size_bytes');
            $table->string('type', 30)->default('full'); // database, files, full
            $table->string('status', 30)->default('completed');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backups');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('uploaded_files');
        Schema::dropIfExists('qr_templates');
    }
};
