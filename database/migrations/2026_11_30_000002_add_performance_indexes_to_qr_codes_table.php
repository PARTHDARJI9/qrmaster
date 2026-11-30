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
            $table->index(['status', 'mode'], 'qr_codes_status_mode_index');
            $table->index('is_favorite', 'qr_codes_is_favorite_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('qr_codes', function (Blueprint $table) {
            $table->dropIndex('qr_codes_status_mode_index');
            $table->dropIndex('qr_codes_is_favorite_index');
        });
    }
};
