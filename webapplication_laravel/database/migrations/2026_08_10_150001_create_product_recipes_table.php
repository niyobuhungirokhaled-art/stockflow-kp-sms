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
        if (!Schema::hasTable('product_recipes')) {
            Schema::create('product_recipes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->string('code', 100);
                $table->string('name', 255);
                $table->text('description')->nullable();
                $table->decimal('yield_quantity', 15, 4)->default(1.0000);
                $table->foreignId('yield_unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->decimal('portion_quantity', 15, 4)->default(1.0000);
                $table->unsignedInteger('version')->default(1);
                $table->decimal('current_cost', 15, 2)->default(0.00);
                $table->decimal('cost_per_portion', 15, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['business_id', 'code']);
                $table->index(['business_id', 'branch_id', 'is_active']);
                $table->index(['business_id', 'product_id']);
                $table->index(['product_id', 'is_active']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_recipes');
    }
};
