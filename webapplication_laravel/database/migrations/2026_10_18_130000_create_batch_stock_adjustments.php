<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('batch_stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('business_id')->index();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('stock_movement_id');
            $table->decimal('old_quantity', 20, 3);
            $table->decimal('new_quantity', 20, 3);
            $table->decimal('unit_cost', 20, 6);
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_stock_adjustments');
    }
};
