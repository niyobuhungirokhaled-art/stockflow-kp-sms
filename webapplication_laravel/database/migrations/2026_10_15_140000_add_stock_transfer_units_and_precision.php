<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->string('input_unit_name')->nullable();
            $table->decimal('input_quantity', 18, 3)->nullable();
            $table->decimal('conversion_factor', 18, 6)->default(1);
        });
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        foreach ([
            'stock_transfers' => ['total_sent_quantity', 'total_received_quantity'],
            'stock_transfer_items' => ['quantity_sent', 'quantity_received'],
            'stock_transfer_receipts' => ['total_received_quantity'],
            'stock_transfer_receipt_items' => ['quantity_received'],
        ] as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $definition = $table->decimal($column, 18, 3);
                    if ($column === 'quantity_received' && $table->getTable() === 'stock_transfer_items') {
                        $definition->nullable();
                    } else {
                        $definition->default(0);
                    }
                    $definition->change();
                }
            });
        }
        foreach (['stock_transfer_items', 'stock_transfer_receipt_items'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->decimal('unit_cost', 18, 6)->default(0)->change());
        }
    }

    public function down(): void
    {
        Schema::table('stock_transfer_items', fn (Blueprint $table) => $table->dropColumn(['input_unit_name', 'input_quantity', 'conversion_factor']));
        // Preserve precision on rollback to avoid truncating recorded transfers.
    }
};
