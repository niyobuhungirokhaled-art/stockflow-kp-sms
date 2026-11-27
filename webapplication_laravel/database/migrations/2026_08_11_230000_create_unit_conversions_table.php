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
        if (!Schema::hasTable('unit_conversions')) {
            Schema::create('unit_conversions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->nullable()->constrained('businesses')->onDelete('cascade');
                $table->foreignId('product_id')->nullable()->constrained('products')->onDelete('cascade');
                
                $table->foreignId('from_unit_id')->constrained('units')->onDelete('restrict');
                $table->foreignId('to_unit_id')->constrained('units')->onDelete('restrict');
                
                // Example: 1 KG (from_unit) = 1000 Grams (to_unit) => conversion_factor = 1000.00000000
                $table->decimal('conversion_factor', 20, 8);
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();

                $table->index(['product_id', 'business_id', 'from_unit_id', 'to_unit_id'], 'unit_conv_lookup_idx');
                $table->index(['business_id', 'is_active'], 'unit_conv_bus_active_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unit_conversions');
    }
};
