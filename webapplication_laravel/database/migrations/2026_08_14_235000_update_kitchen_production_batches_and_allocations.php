<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('kitchen_production_batches')) {
            Schema::table('kitchen_production_batches', function (Blueprint $table) {
                if (!Schema::hasColumn('kitchen_production_batches', 'remaining_yield_qty')) {
                    $table->decimal('remaining_yield_qty', 15, 4)->nullable()->after('actual_yield_qty');
                }
            });

            // Reconcile completed batches with null remaining_yield_qty
            DB::statement("UPDATE kitchen_production_batches SET remaining_yield_qty = actual_yield_qty WHERE status = 'completed' AND remaining_yield_qty IS NULL AND actual_yield_qty IS NOT NULL");
        }

        if (!Schema::hasTable('food_order_item_cost_allocations')) {
            Schema::create('food_order_item_cost_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('food_order_item_id')->constrained('food_order_items')->onDelete('cascade');
                $table->foreignId('production_batch_id')->constrained('kitchen_production_batches')->onDelete('restrict');
                $table->decimal('quantity', 15, 4);
                $table->decimal('unit_cost', 15, 2);
                $table->decimal('total_cost', 15, 2);
                $table->timestamps();

                $table->index(['food_order_item_id', 'production_batch_id'], 'foi_alloc_item_batch_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_order_item_cost_allocations');
    }
};
