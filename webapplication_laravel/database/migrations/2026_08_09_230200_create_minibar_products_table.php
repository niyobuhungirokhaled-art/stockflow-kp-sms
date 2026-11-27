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
        Schema::create('minibar_products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained()->onDelete('restrict');
            $table->foreignId('branch_id')->constrained()->onDelete('restrict');
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict');

            $table->string('item_type', 20)->default('beverage'); // food, beverage, other
            $table->decimal('price_override', 15, 2)->nullable();
            $table->integer('par_level_default')->default(0);
            $table->integer('reorder_level')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('business_id');
            $table->index('branch_id');
            $table->index('product_id');
            $table->index('item_type');
            $table->index('is_active');

            $table->unique(['business_id', 'branch_id', 'product_id'], 'uniq_business_branch_product_minibar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('minibar_products');
    }
};
