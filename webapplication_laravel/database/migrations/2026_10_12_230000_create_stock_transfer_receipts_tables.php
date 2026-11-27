<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_transfer_receipts')) {
            Schema::create('stock_transfer_receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
                $table->string('receipt_number')->index();
                $table->decimal('total_received_quantity', 15, 2)->default(0);
                $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamp('received_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['stock_transfer_id', 'received_at']);
            });
        }

        if (!Schema::hasTable('stock_transfer_receipt_items')) {
            Schema::create('stock_transfer_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_transfer_receipt_id')->constrained('stock_transfer_receipts')->onDelete('cascade');
                $table->foreignId('stock_transfer_item_id')->constrained('stock_transfer_items')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->decimal('quantity_received', 15, 2)->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_receipt_items');
        Schema::dropIfExists('stock_transfer_receipts');
    }
};
