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
        // Default settings for minibar in business_settings / settings table or json settings
        // If business_settings table exists, insert default key-values
        if (Schema::hasTable('business_settings')) {
            $defaultSettings = [
                ['key' => 'hotel_minibar_enabled', 'value' => '0'],
                ['key' => 'minibar_auto_charge_consumption', 'value' => '1'],
                ['key' => 'minibar_allow_food', 'value' => '1'],
                ['key' => 'minibar_allow_beverage', 'value' => '1'],
                ['key' => 'minibar_allow_other', 'value' => '0'],
                ['key' => 'minibar_use_pos_price', 'value' => '0'],
                ['key' => 'minibar_allow_price_override', 'value' => '1'],
                ['key' => 'minibar_require_staff_confirmation', 'value' => '1'],
                ['key' => 'minibar_default_restock_method', 'value' => 'par_level'],
            ];

            foreach ($defaultSettings as $setting) {
                DB::table('business_settings')->updateOrInsert(
                    ['key' => $setting['key']],
                    ['value' => $setting['value'], 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('business_settings')) {
            DB::table('business_settings')->whereIn('key', [
                'hotel_minibar_enabled',
                'minibar_auto_charge_consumption',
                'minibar_allow_food',
                'minibar_allow_beverage',
                'minibar_allow_other',
                'minibar_use_pos_price',
                'minibar_allow_price_override',
                'minibar_require_staff_confirmation',
                'minibar_default_restock_method',
            ])->delete();
        }
    }
};
