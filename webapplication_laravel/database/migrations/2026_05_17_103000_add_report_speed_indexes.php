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
        Schema::table('sales', function (Blueprint $table) {
            $table->index(['business_id', 'sale_date'], 'sales_business_date_idx');
            $table->index(['branch_id', 'sale_date'], 'sales_branch_date_idx');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['business_id', 'expense_date'], 'expenses_business_date_idx');
            $table->index(['branch_id', 'expense_date'], 'expenses_branch_date_idx');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['business_id', 'created_at'], 'stock_movements_business_date_idx');
            $table->index(['branch_id', 'created_at'], 'stock_movements_branch_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('sales_business_date_idx');
            $table->dropIndex('sales_branch_date_idx');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('expenses_business_date_idx');
            $table->dropIndex('expenses_branch_date_idx');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_business_date_idx');
            $table->dropIndex('stock_movements_branch_date_idx');
        });
    }
};
