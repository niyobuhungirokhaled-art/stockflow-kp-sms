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
        if (! Schema::hasTable('product_stocks')) {
            return;
        }

        Schema::table('product_stocks', function (Blueprint $table) {
            if (! Schema::hasColumn('product_stocks', 'is_stock_correct')) {
                $table->boolean('is_stock_correct')->default(false)->after('average_cost');
            }

            if (! Schema::hasColumn('product_stocks', 'stock_checked_at')) {
                $table->timestamp('stock_checked_at')->nullable()->after('is_stock_correct');
            }

            if (! Schema::hasColumn('product_stocks', 'stock_checked_by')) {
                $table->foreignId('stock_checked_by')
                    ->nullable()
                    ->after('stock_checked_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('product_stocks')) {
            return;
        }

        Schema::table('product_stocks', function (Blueprint $table) {
            if (Schema::hasColumn('product_stocks', 'stock_checked_by')) {
                $table->dropForeign(['stock_checked_by']);
            }

            $columns = array_filter([
                Schema::hasColumn('product_stocks', 'stock_checked_by') ? 'stock_checked_by' : null,
                Schema::hasColumn('product_stocks', 'stock_checked_at') ? 'stock_checked_at' : null,
                Schema::hasColumn('product_stocks', 'is_stock_correct') ? 'is_stock_correct' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
