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
        if (Schema::hasTable('product_stocks')) {
            Schema::table('product_stocks', function (Blueprint $table) {
                if (!Schema::hasColumn('product_stocks', 'inventory_location_id')) {
                    $table->foreignId('inventory_location_id')
                        ->nullable()
                        ->after('branch_id')
                        ->constrained('inventory_locations')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('product_stocks', 'reserved_quantity')) {
                    $table->decimal('reserved_quantity', 15, 4)->default(0)->after('quantity');
                }
                $table->index('inventory_location_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('product_stocks')) {
            Schema::table('product_stocks', function (Blueprint $table) {
                $table->dropForeign(['inventory_location_id']);
                $table->dropIndex(['inventory_location_id']);
                $table->dropColumn(['inventory_location_id', 'reserved_quantity']);
            });
        }
    }
};
