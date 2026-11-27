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
        if (!Schema::hasTable('production_batch_wastes')) {
            Schema::create('production_batch_wastes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
                $table->foreignId('kitchen_production_batch_id')->constrained('kitchen_production_batches')->restrictOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();

                $table->decimal('quantity', 15, 4);
                $table->decimal('unit_cost', 15, 2);
                $table->decimal('total_cost', 15, 2);

                $table->string('reason', 50)->default('spoilage');
                $table->text('notes')->nullable();

                $table->foreignId('stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('recorded_at');

                $table->timestamps();

                $table->index(['business_id', 'branch_id', 'recorded_at'], 'pbw_biz_branch_rec_idx');
                $table->index(['kitchen_production_batch_id', 'recorded_at'], 'pbw_batch_rec_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_batch_wastes');
    }
};
