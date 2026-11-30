<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE qr_codes MODIFY file_path VARCHAR(255) NULL DEFAULT NULL');
            DB::statement('ALTER TABLE qr_codes MODIFY link_id BIGINT UNSIGNED NULL DEFAULT NULL');
        } else {
            Schema::table('qr_codes', function (Blueprint $table) {
                $table->string('file_path', 255)->nullable()->change();
                $table->unsignedBigInteger('link_id')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE qr_codes MODIFY file_path VARCHAR(255) NOT NULL');
        } else {
            Schema::table('qr_codes', function (Blueprint $table) {
                $table->string('file_path', 255)->nullable(false)->change();
            });
        }
    }
};
