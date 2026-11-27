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
        Schema::table('qr_codes', function (Blueprint $table) {
            // Allow existing LinkScope columns to be nullable for standalone QR codes
            $table->unsignedBigInteger('link_id')->nullable()->change();
            $table->string('file_path', 255)->nullable()->change();

            // Identifiers
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->string('public_id', 16)->nullable()->unique()->after('uuid');

            // Metadata & Type
            $table->string('name')->default('Untitled QR')->after('public_id');
            $table->string('type', 50)->default('url')->after('name');
            $table->string('mode', 20)->default('static')->after('type'); // static, dynamic

            // Payloads
            $table->text('destination_url')->nullable()->after('mode');
            $table->longText('content_payload')->nullable()->after('destination_url');

            // Operational Status & Lifecycle
            $table->string('status', 20)->default('active')->after('content_payload'); // active, paused, expired, archived
            $table->unsignedBigInteger('scan_count')->default(0)->after('status');
            $table->unsignedInteger('scan_limit')->nullable()->after('scan_count');
            $table->timestamp('expires_at')->nullable()->after('scan_limit');
            $table->string('password_hash')->nullable()->after('expires_at');

            // Organization & Styling Foreign Keys
            $table->foreignId('category_id')->nullable()->constrained('qr_categories')->nullOnDelete()->after('password_hash');
            $table->foreignId('folder_id')->nullable()->constrained('qr_folders')->nullOnDelete()->after('category_id');
            $table->foreignId('design_id')->nullable()->constrained('qr_designs')->nullOnDelete()->after('folder_id');

            // Favorites & Trash
            $table->boolean('is_favorite')->default(false)->after('design_id');
            $table->softDeletes()->after('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('qr_codes', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'uuid',
                'public_id',
                'name',
                'type',
                'mode',
                'destination_url',
                'content_payload',
                'status',
                'scan_count',
                'scan_limit',
                'expires_at',
                'password_hash',
                'category_id',
                'folder_id',
                'design_id',
                'is_favorite',
            ]);
        });
    }
};
