<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            if (!Schema::hasColumn('branches', 'min_order_amount')) {
                $table->decimal('min_order_amount', 12, 2)->default(0)->after('closing_time');
            }
            if (!Schema::hasColumn('branches', 'offers_nationwide_shipping')) {
                $table->boolean('offers_nationwide_shipping')->default(false)->after('min_order_amount');
            }
            if (!Schema::hasColumn('branches', 'shipping_regions')) {
                $table->json('shipping_regions')->nullable()->after('offers_nationwide_shipping');
            }
            if (!Schema::hasColumn('branches', 'shipping_fee_estimate')) {
                $table->decimal('shipping_fee_estimate', 12, 2)->nullable()->after('shipping_regions');
            }
            if (!Schema::hasColumn('branches', 'shipping_carrier_notes')) {
                $table->string('shipping_carrier_notes')->nullable()->after('shipping_fee_estimate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $columnsToDrop = array_filter([
                'offers_nationwide_shipping',
                'shipping_regions',
                'shipping_fee_estimate',
                'shipping_carrier_notes',
            ], function($col) {
                return Schema::hasColumn('branches', $col);
            });

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
