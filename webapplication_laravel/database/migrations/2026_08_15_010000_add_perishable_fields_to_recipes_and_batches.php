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
        if (Schema::hasTable('product_recipes')) {
            Schema::table('product_recipes', function (Blueprint $table) {
                if (!Schema::hasColumn('product_recipes', 'is_perishable')) {
                    $table->boolean('is_perishable')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('product_recipes', 'shelf_life_hours')) {
                    $table->unsignedInteger('shelf_life_hours')->nullable()->after('is_perishable');
                }
            });
        }

        if (Schema::hasTable('kitchen_production_batches')) {
            Schema::table('kitchen_production_batches', function (Blueprint $table) {
                if (!Schema::hasColumn('kitchen_production_batches', 'is_perishable')) {
                    $table->boolean('is_perishable')->default(false)->after('remaining_yield_qty');
                }
                if (!Schema::hasColumn('kitchen_production_batches', 'shelf_life_hours')) {
                    $table->unsignedInteger('shelf_life_hours')->nullable()->after('is_perishable');
                }
                if (!Schema::hasColumn('kitchen_production_batches', 'expires_at')) {
                    $table->dateTime('expires_at')->nullable()->index()->after('shelf_life_hours');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('kitchen_production_batches')) {
            Schema::table('kitchen_production_batches', function (Blueprint $table) {
                if (Schema::hasColumn('kitchen_production_batches', 'expires_at')) {
                    $table->dropColumn('expires_at');
                }
                if (Schema::hasColumn('kitchen_production_batches', 'shelf_life_hours')) {
                    $table->dropColumn('shelf_life_hours');
                }
                if (Schema::hasColumn('kitchen_production_batches', 'is_perishable')) {
                    $table->dropColumn('is_perishable');
                }
            });
        }

        if (Schema::hasTable('product_recipes')) {
            Schema::table('product_recipes', function (Blueprint $table) {
                if (Schema::hasColumn('product_recipes', 'shelf_life_hours')) {
                    $table->dropColumn('shelf_life_hours');
                }
                if (Schema::hasColumn('product_recipes', 'is_perishable')) {
                    $table->dropColumn('is_perishable');
                }
            });
        }
    }
};
