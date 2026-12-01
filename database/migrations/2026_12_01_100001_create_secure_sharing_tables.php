<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for the Secure Personal Document Sharing & Rotating QR Module.
     */
    public function up(): void
    {
        Schema::create('secure_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('public_uuid')->unique();
            $table->string('title', 255);
            $table->string('original_filename', 255);
            $table->uuid('storage_identifier')->unique();
            $table->string('storage_disk', 30)->default('local');
            $table->string('storage_path', 500);
            $table->string('mime_type', 120);
            $table->string('extension', 20);
            $table->unsignedBigInteger('file_size_bytes');
            $table->char('sha256_checksum', 64)->index();
            $table->string('source_type', 20)->default('upload'); // upload, url
            $table->char('source_url_hash', 64)->nullable();
            $table->string('status', 30)->default('active')->index(); // active, paused, revoked, expired
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('secure_sharing_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('secure_document_id')->constrained('secure_documents')->cascadeOnDelete();
            $table->uuid('session_uuid')->unique();
            $table->string('status', 30)->default('active')->index(); // active, paused, revoked, expired
            $table->unsignedInteger('token_lifetime_seconds')->default(300);
            $table->unsignedInteger('max_scans')->nullable(); // null = unlimited during validity
            $table->unsignedInteger('scans_used')->default(0);
            $table->string('access_mode', 30)->default('view_only'); // view_only, allow_download
            $table->string('password_hash', 255)->nullable();
            $table->unsignedInteger('viewer_session_lifetime_seconds')->default(300);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamp('last_rotated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('secure_qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sharing_session_id')->constrained('secure_sharing_sessions')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('token_identifier', 16)->index();
            $table->unsignedInteger('scans_count')->default(0);
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('secure_viewer_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('viewer_uuid')->unique();
            $table->foreignId('secure_document_id')->constrained('secure_documents')->cascadeOnDelete();
            $table->foreignId('sharing_session_id')->constrained('secure_sharing_sessions')->cascadeOnDelete();
            $table->foreignId('qr_token_id')->nullable()->constrained('secure_qr_tokens')->nullOnDelete();
            $table->char('session_token_hash', 64)->unique();
            $table->char('visitor_ip_hash', 64);
            $table->boolean('password_verified')->default(false);
            $table->timestamp('authorized_at')->useCurrent();
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('secure_document_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('secure_document_id')->nullable()->constrained('secure_documents')->cascadeOnDelete();
            $table->foreignId('sharing_session_id')->nullable()->constrained('secure_sharing_sessions')->nullOnDelete();
            $table->foreignId('qr_token_id')->nullable()->constrained('secure_qr_tokens')->nullOnDelete();
            $table->string('token_identifier', 20)->nullable()->index();
            $table->timestamp('accessed_at')->useCurrent()->index();
            $table->char('ip_hash', 64);
            $table->string('country_code', 10)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('device_category', 30)->nullable();
            $table->string('os', 60)->nullable();
            $table->string('browser', 60)->nullable();
            $table->string('access_result', 40)->index();
            $table->string('details', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('secure_document_accesses');
        Schema::dropIfExists('secure_viewer_sessions');
        Schema::dropIfExists('secure_qr_tokens');
        Schema::dropIfExists('secure_sharing_sessions');
        Schema::dropIfExists('secure_documents');
    }
};
