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
        if (!Schema::hasTable('stock_transfers')) {
            Schema::create('stock_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->onDelete('cascade');
                $table->string('transfer_number')->index();
                $table->foreignId('from_branch_id')->constrained('branches')->onDelete('cascade');
                $table->foreignId('to_branch_id')->constrained('branches')->onDelete('cascade');
                $table->enum('status', ['pending', 'in_transit', 'completed', 'cancelled', 'rejected'])->default('pending');
                $table->integer('total_items')->default(0);
                $table->decimal('total_sent_quantity', 15, 2)->default(0);
                $table->decimal('total_received_quantity', 15, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->text('rejection_reason')->nullable();
                
                // Audit Trail: Sender & Receiver
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade'); // SENDER
                $table->timestamp('dispatched_at')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null'); // RECEIVER
                $table->timestamp('received_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamp('cancelled_at')->nullable();
                
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('stock_transfer_items')) {
            Schema::create('stock_transfer_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->decimal('quantity_sent', 15, 2)->default(0);
                $table->decimal('quantity_received', 15, 2)->nullable();
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('total_cost', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
    }
};
