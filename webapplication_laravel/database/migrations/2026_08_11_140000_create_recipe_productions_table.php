<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_productions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
            $table->foreignId('inventory_location_id')->constrained('inventory_locations')->onDelete('cascade');
            $table->foreignId('product_recipe_id')->constrained('product_recipes')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('set null');
            $table->string('production_no', 50)->index();
            $table->decimal('quantity_produced', 12, 4);
            $table->decimal('total_raw_material_cost', 15, 2)->default(0);
            $table->decimal('cost_per_unit', 15, 2)->default(0);
            $table->boolean('added_to_finished_stock')->default(false);
            $table->string('status', 30)->default('completed');
            $table->foreignId('produced_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'branch_id', 'inventory_location_id'], 'rec_prod_loc_lookup');
        });

        Schema::create('recipe_production_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_production_id')->constrained('recipe_productions')->onDelete('cascade');
            $table->foreignId('ingredient_product_id')->constrained('products')->onDelete('cascade');
            $table->decimal('quantity_consumed', 12, 4);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->json('batch_consumption_details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_production_items');
        Schema::dropIfExists('recipe_productions');
    }
};
