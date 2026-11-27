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
        // QR Visual Design Specifications (Colors, Shapes, Eyes, Logos, Frames)
        Schema::create('qr_designs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('qr_code_id')->nullable()->index();
            $table->string('foreground_color', 20)->default('#1e293b');
            $table->string('background_color', 20)->default('#ffffff');
            $table->boolean('transparent_bg')->default(false);
            $table->string('gradient_type', 20)->nullable(); // none, linear, radial
            $table->string('gradient_start', 20)->nullable();
            $table->string('gradient_end', 20)->nullable();
            $table->string('module_shape', 30)->default('square'); // square, rounded, dots, diamond
            $table->string('eye_shape', 30)->default('square'); // square, rounded, circle
            $table->string('eye_color', 20)->nullable();
            $table->string('logo_path', 500)->nullable();
            $table->unsignedTinyInteger('logo_size_percent')->default(20);
            $table->string('frame_type', 50)->default('none'); // none, scan_me, card, banner
            $table->string('frame_text', 100)->nullable();
            $table->string('frame_color', 20)->nullable();
            $table->string('frame_bg_color', 20)->nullable();
            $table->string('frame_font', 50)->nullable();
            $table->char('error_correction', 1)->default('M'); // L, M, Q, H
            $table->unsignedTinyInteger('margin')->default(2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_designs');
    }
};
