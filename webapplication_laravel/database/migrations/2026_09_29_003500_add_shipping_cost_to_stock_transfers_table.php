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
        if (Schema::hasTable('stock_transfers') && !Schema::hasColumn('stock_transfers', 'shipping_cost')) {
            Schema::table('stock_transfers', function (Blueprint $table) {
                $table->decimal('shipping_cost', 15, 2)->default(0)->after('total_cost');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('stock_transfers') && Schema::hasColumn('stock_transfers', 'shipping_cost')) {
            Schema::table('stock_transfers', function (Blueprint $table) {
                $table->dropColumn('shipping_cost');
            });
        }
    }
};
