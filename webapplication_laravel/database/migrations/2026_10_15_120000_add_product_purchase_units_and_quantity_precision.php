<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const QUANTITIES = [
        'products' => ['stock_alert_level'],
        'product_stocks' => ['quantity'],
        'purchase_items' => ['quantity', 'remaining_qty'],
        'sale_items' => ['quantity'],
        'sale_item_allocations' => ['quantity'],
        'stock_movements' => ['quantity', 'before_quantity', 'after_quantity'],
        'stock_movement_allocations' => ['quantity'],
        'sale_return_items' => ['quantity'],
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('purchase_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('purchase_unit_factor', 18, 6)->default(1);
            // Existing products already accept decimal quantities in the API.
            $table->boolean('allows_decimal')->default(true);
        });
        Schema::table('purchase_items', function (Blueprint $table) {
            // Keep the entered purchase values even if the product ratio changes later.
            $table->foreignId('input_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('input_quantity', 18, 3)->nullable();
            $table->decimal('input_buy_price', 18, 6)->nullable();
            $table->decimal('conversion_factor', 18, 6)->default(1);
        });
        // SQLite has no fixed decimal scale and cannot alter column precision.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        foreach (self::QUANTITIES as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($name, $columns) {
                foreach ($columns as $column) {
                    $definition = $table->decimal($column, 18, 3);
                    if ($column === 'remaining_qty') {
                        $definition->nullable();
                    } elseif ($name === 'product_stocks' || $name === 'products') {
                        $definition->default(0);
                    }
                    $definition->change();
                }
            });
        }
        // Per-base-unit costs can be fractions of the price paid for a roll/pack.
        foreach (['purchase_items' => 'buy_price', 'product_stocks' => 'average_cost',
            'sale_items' => 'cost_price', 'sale_item_allocations' => 'unit_cost',
            'stock_movements' => 'unit_cost', 'stock_movement_allocations' => 'unit_cost', 'sale_return_items' => 'unit_cost'] as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->decimal($column, 18, 6)->default(0)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('input_unit_id');
            $table->dropColumn(['input_quantity', 'input_buy_price', 'conversion_factor']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_unit_id');
            $table->dropColumn(['purchase_unit_factor', 'allows_decimal']);
        });
        // Preserve widened decimals on rollback to avoid truncating recorded stock.
    }
};
