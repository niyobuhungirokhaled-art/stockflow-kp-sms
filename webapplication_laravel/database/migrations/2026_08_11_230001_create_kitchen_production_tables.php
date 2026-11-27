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
        // 1. KITCHEN PRODUCTION BATCHES TABLE
        if (!Schema::hasTable('kitchen_production_batches')) {
            Schema::create('kitchen_production_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
                $table->foreignId('inventory_location_id')->constrained('inventory_locations')->onDelete('restrict');
                
                $table->foreignId('product_recipe_id')->constrained('product_recipes')->onDelete('restrict');
                $table->foreignId('product_id')->constrained('products')->onDelete('restrict');
                
                $table->string('batch_no', 50)->index();
                $table->enum('status', ['draft', 'planned', 'in_progress', 'completed', 'cancelled'])->default('draft');
                
                // Target & Actual Yields
                $table->decimal('target_yield_qty', 15, 4);
                $table->foreignId('target_yield_unit_id')->constrained('units')->onDelete('restrict');
                
                $table->decimal('actual_yield_qty', 15, 4)->nullable();
                $table->foreignId('actual_yield_unit_id')->nullable()->constrained('units')->onDelete('restrict');
                
                $table->decimal('yield_variance_qty', 15, 4)->default(0.0000);
                $table->decimal('yield_variance_percent', 8, 4)->default(0.0000);
                $table->decimal('scaling_factor', 15, 6)->default(1.000000);
                
                // Cost Breakdown
                $table->decimal('material_cost', 15, 2)->default(0.00);
                $table->decimal('labor_cost', 15, 2)->default(0.00);
                $table->decimal('overhead_cost', 15, 2)->default(0.00);
                $table->decimal('total_actual_cost', 15, 2)->default(0.00);
                $table->decimal('cost_per_unit', 15, 2)->default(0.00);
                
                // Audit & Movement Link
                $table->boolean('added_to_finished_stock')->default(false);
                $table->foreignId('finished_stock_movement_id')->nullable()->constrained('stock_movements')->onDelete('set null');
                
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->foreignId('completed_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamp('planned_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'batch_no'], 'unique_kpb_batch_no');
                $table->index(['business_id', 'branch_id', 'status'], 'kpb_status_lookup_idx');
            });
        }

        // 2. PRODUCTION INGREDIENT REQUIREMENTS TABLE
        if (!Schema::hasTable('production_ingredient_requirements')) {
            Schema::create('production_ingredient_requirements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kitchen_production_batch_id');
                $table->foreign('kitchen_production_batch_id', 'fk_pir_batch_id')
                    ->references('id')->on('kitchen_production_batches')->onDelete('cascade');
                
                $table->foreignId('ingredient_product_id');
                $table->foreign('ingredient_product_id', 'fk_pir_ing_prod_id')
                    ->references('id')->on('products')->onDelete('restrict');
                
                // Master Recipe Audit Snapshot
                $table->decimal('recipe_source_qty', 15, 4)->default(0.0000);
                $table->foreignId('recipe_source_unit_id')->nullable();
                $table->foreign('recipe_source_unit_id', 'fk_pir_src_unit_id')
                    ->references('id')->on('units')->onDelete('set null');

                $table->decimal('scaling_factor', 15, 6)->default(1.000000);
                
                // Expected Requirements (Net Usable & Gross Requirements)
                $table->decimal('expected_qty', 15, 4);
                $table->foreignId('unit_id');
                $table->foreign('unit_id', 'fk_pir_unit_id')
                    ->references('id')->on('units')->onDelete('restrict');

                $table->string('consumption_type', 50)->default('standard');
                $table->decimal('waste_percent', 8, 4)->default(0.0000);
                
                $table->decimal('estimated_unit_cost', 15, 2)->default(0.00);
                $table->decimal('estimated_total_cost', 15, 2)->default(0.00);
                
                $table->integer('sort_order')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['kitchen_production_batch_id', 'ingredient_product_id'], 'pir_batch_prod_idx');
            });
        }

        // 3. PRODUCTION ACTUAL USAGES TABLE
        if (!Schema::hasTable('production_actual_usages')) {
            Schema::create('production_actual_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kitchen_production_batch_id');
                $table->foreign('kitchen_production_batch_id', 'fk_pau_batch_id')
                    ->references('id')->on('kitchen_production_batches')->onDelete('cascade');

                $table->foreignId('production_ingredient_requirement_id')->nullable();
                $table->foreign('production_ingredient_requirement_id', 'fk_pau_req_id')
                    ->references('id')->on('production_ingredient_requirements')->onDelete('cascade');

                $table->foreignId('ingredient_product_id');
                $table->foreign('ingredient_product_id', 'fk_pau_ing_prod_id')
                    ->references('id')->on('products')->onDelete('restrict');
                
                $table->decimal('actual_qty', 15, 4);
                $table->foreignId('unit_id');
                $table->foreign('unit_id', 'fk_pau_unit_id')
                    ->references('id')->on('units')->onDelete('restrict');
                
                // Reusable Process Tracking (e.g. Fryer Oil)
                $table->decimal('opening_qty', 15, 4)->nullable();
                $table->decimal('issued_qty', 15, 4)->nullable();
                $table->decimal('topup_qty', 15, 4)->nullable();
                $table->decimal('closing_qty', 15, 4)->nullable();
                $table->decimal('actual_consumed_qty', 15, 4)->nullable();
                
                $table->decimal('variance_qty', 15, 4)->default(0.0000);
                $table->decimal('unit_cost', 15, 2)->default(0.00);
                $table->decimal('total_cost', 15, 2)->default(0.00);
                
                $table->foreignId('withdrawn_by')->nullable();
                $table->foreign('withdrawn_by', 'fk_pau_user_id')
                    ->references('id')->on('users')->onDelete('set null');

                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['kitchen_production_batch_id', 'production_ingredient_requirement_id'], 'pau_batch_req_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_actual_usages');
        Schema::dropIfExists('production_ingredient_requirements');
        Schema::dropIfExists('kitchen_production_batches');
    }
};
