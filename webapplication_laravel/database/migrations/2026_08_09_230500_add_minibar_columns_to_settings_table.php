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
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (!Schema::hasColumn('settings', 'hotel_minibar_enabled')) {
                    $table->boolean('hotel_minibar_enabled')->default(false);
                    $table->boolean('minibar_auto_charge_consumption')->default(true);
                    $table->boolean('minibar_allow_food')->default(true);
                    $table->boolean('minibar_allow_beverage')->default(true);
                    $table->boolean('minibar_allow_other')->default(false);
                    $table->boolean('minibar_use_pos_price')->default(false);
                    $table->boolean('minibar_allow_price_override')->default(true);
                    $table->boolean('minibar_require_staff_confirmation')->default(true);
                    $table->string('minibar_default_restock_method', 30)->default('par_level');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn([
                    'hotel_minibar_enabled',
                    'minibar_auto_charge_consumption',
                    'minibar_allow_food',
                    'minibar_allow_beverage',
                    'minibar_allow_other',
                    'minibar_use_pos_price',
                    'minibar_allow_price_override',
                    'minibar_require_staff_confirmation',
                    'minibar_default_restock_method',
                ]);
            });
        }
    }
};
