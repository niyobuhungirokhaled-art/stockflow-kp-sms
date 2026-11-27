<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('expense_type')->default('payment');
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3)->nullable();
            $table->decimal('unit_cost', 18, 6)->nullable();
            $table->foreignId('stock_movement_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_movement_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['expense_type', 'quantity', 'unit_cost']);
        });
    }
};
