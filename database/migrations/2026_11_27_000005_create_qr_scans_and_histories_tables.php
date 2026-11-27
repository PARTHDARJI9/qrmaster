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
        // Privacy-Preserving Scan Event Logs for Dynamic QR Codes
        Schema::create('qr_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qr_code_id')->constrained('qr_codes')->cascadeOnDelete();
            $table->timestamp('scanned_at')->index();
            $table->char('visitor_hash', 64)->index();
            $table->char('ip_hash', 64)->nullable();
            $table->string('device_category', 30)->nullable(); // desktop, mobile, tablet, bot
            $table->string('device_family', 50)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('os', 50)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('referrer_domain', 255)->nullable();
            $table->boolean('is_unique')->default(false);
            $table->timestamps();
        });

        // Audit Trail of Destination URL Changes
        Schema::create('qr_redirect_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qr_code_id')->constrained('qr_codes')->cascadeOnDelete();
            $table->text('previous_destination')->nullable();
            $table->text('new_destination');
            $table->timestamp('changed_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_redirect_histories');
        Schema::dropIfExists('qr_scans');
    }
};
