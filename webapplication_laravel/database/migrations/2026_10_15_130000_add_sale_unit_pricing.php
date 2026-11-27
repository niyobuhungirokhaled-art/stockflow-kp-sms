<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('purchase_unit_sell_price', 18, 2)->nullable();
        });
        Schema::table('sale_items', function (Blueprint $table) {
            // Snapshot the entered unit so later product changes do not alter receipts.
            $table->string('input_unit_name')->nullable();
            $table->decimal('input_quantity', 18, 3)->nullable();
            $table->decimal('input_price', 18, 2)->nullable();
            $table->decimal('conversion_factor', 18, 6)->default(1);
        });
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->decimal('price', 18, 6)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['input_unit_name', 'input_quantity', 'input_price', 'conversion_factor']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('purchase_unit_sell_price');
        });
    }
};
