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
                if (!Schema::hasColumn('settings', 'hotel_charge_to_room_enabled')) {
                    $table->boolean('hotel_charge_to_room_enabled')->default(true);
                }
                if (!Schema::hasColumn('settings', 'hotel_external_outlets_enabled')) {
                    $table->boolean('hotel_external_outlets_enabled')->default(true);
                }
                if (!Schema::hasColumn('settings', 'hotel_room_service_enabled')) {
                    $table->boolean('hotel_room_service_enabled')->default(true);
                }
                if (!Schema::hasColumn('settings', 'ctr_require_active_checkin')) {
                    $table->boolean('ctr_require_active_checkin')->default(true);
                }
                if (!Schema::hasColumn('settings', 'ctr_require_open_folio')) {
                    $table->boolean('ctr_require_open_folio')->default(true);
                }
                if (!Schema::hasColumn('settings', 'ctr_auto_post_folio')) {
                    $table->boolean('ctr_auto_post_folio')->default(true);
                }
                if (!Schema::hasColumn('settings', 'ctr_allow_direct_payment')) {
                    $table->boolean('ctr_allow_direct_payment')->default(true);
                }
                if (!Schema::hasColumn('settings', 'ctr_require_confirmation')) {
                    $table->boolean('ctr_require_confirmation')->default(true);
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
                    'hotel_charge_to_room_enabled',
                    'hotel_external_outlets_enabled',
                    'hotel_room_service_enabled',
                    'ctr_require_active_checkin',
                    'ctr_require_open_folio',
                    'ctr_auto_post_folio',
                    'ctr_allow_direct_payment',
                    'ctr_require_confirmation',
                ]);
            });
        }
    }
};
