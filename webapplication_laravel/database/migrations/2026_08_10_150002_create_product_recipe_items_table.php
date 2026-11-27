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
        if (!Schema::hasTable('product_recipe_items')) {
            Schema::create('product_recipe_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_recipe_id')->constrained('product_recipes')->onDelete('cascade');
                $table->foreignId('ingredient_product_id')->constrained('products')->onDelete('cascade');
                $table->decimal('quantity', 15, 4)->default(0.0000);
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('tracking_type', 50)->default('exact');
                $table->decimal('waste_percentage', 8, 2)->default(0.00);
                $table->decimal('yield_percentage', 8, 2)->default(100.00);
                $table->decimal('unit_cost_snapshot', 15, 2)->default(0.00);
                $table->decimal('estimated_cost', 15, 2)->default(0.00);
                $table->unsignedInteger('sort_order')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index('product_recipe_id');
                $table->index('ingredient_product_id');
                $table->index(['product_recipe_id', 'sort_order']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_recipe_items');
    }
};
