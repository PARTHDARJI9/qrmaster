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
        // Structured Payloads for complex QR types (vCard, Wi-Fi, UPI, Multi-social, etc.)
        Schema::create('qr_code_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qr_code_id')->constrained('qr_codes')->cascadeOnDelete()->unique();
            $table->string('type', 50);
            $table->json('fields');
            $table->longText('normalized_payload');
            $table->timestamps();
        });

        // Pivot table for QR Codes and Tags
        Schema::create('qr_code_tag', function (Blueprint $table) {
            $table->foreignId('qr_code_id')->constrained('qr_codes')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('qr_tags')->cascadeOnDelete();
            $table->primary(['qr_code_id', 'tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_code_tag');
        Schema::dropIfExists('qr_code_contents');
    }
};
