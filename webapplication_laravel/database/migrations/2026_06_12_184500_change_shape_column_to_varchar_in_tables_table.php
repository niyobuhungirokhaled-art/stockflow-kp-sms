<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Change enum to string/varchar to support more custom shape types (pillar, dj_booth, pool_table, etc.)
        DB::statement("ALTER TABLE tables MODIFY shape VARCHAR(255) NOT NULL DEFAULT 'round'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to the original enum values
        // Note: Any custom shapes will need to be mapped/fallback to 'round' if rolled back
        DB::statement("ALTER TABLE tables MODIFY shape ENUM('round', 'square', 'rectangle') NOT NULL DEFAULT 'round'");
    }
};
