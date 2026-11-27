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
        if (Schema::hasTable('businesses') && !Schema::hasColumn('businesses', 'enable_laundry')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->boolean('enable_laundry')->default(true);
            });
        }

        if (Schema::hasTable('settings') && !Schema::hasColumn('settings', 'hotel_laundry_enabled')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->boolean('hotel_laundry_enabled')->default(true);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('businesses') && Schema::hasColumn('businesses', 'enable_laundry')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->dropColumn('enable_laundry');
            });
        }

        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'hotel_laundry_enabled')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('hotel_laundry_enabled');
            });
        }
    }
};
