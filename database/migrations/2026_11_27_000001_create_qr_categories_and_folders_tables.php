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
        // QR Categories (Marketing, Personal, Business, Social, Events, etc.)
        Schema::create('qr_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('icon', 50)->nullable();
            $table->string('color', 20)->default('#2563eb');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Hierarchical Folders for Organization
        Schema::create('qr_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('qr_folders')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->string('icon', 50)->nullable();
            $table->string('color', 20)->default('#4f46e5');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Flexible Colored Tags
        Schema::create('qr_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('slug', 50)->unique();
            $table->string('color', 20)->default('#64748b');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_tags');
        Schema::dropIfExists('qr_folders');
        Schema::dropIfExists('qr_categories');
    }
};
