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
        if (!Schema::hasTable('sale_item_allocations')) {
            Schema::create('sale_item_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_item_id')->constrained()->onDelete('cascade');
                $table->foreignId('purchase_item_id')->constrained()->onDelete('cascade');
                $table->decimal('quantity', 15, 2);
                $table->decimal('unit_cost', 15, 2);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_item_allocations');
    }
};
