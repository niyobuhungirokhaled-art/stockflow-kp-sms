<?php

use App\Models\LaundryOrder;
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
        Schema::create('laundry_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();

            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->nullOnDelete();

            $table->string('order_number');

            $table->foreignId('guest_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();

            $table->foreignId('room_id')
                ->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            $table->foreignId('check_in_id')
                ->nullable()
                ->constrained('check_ins')
                ->nullOnDelete();

            $table->foreignId('guest_folio_id')
                ->nullable()
                ->constrained('guest_folios')
                ->nullOnDelete();

            $table->string('source')->default(LaundryOrder::SOURCE_RECEPTION);
            $table->string('priority')->default(LaundryOrder::PRIORITY_NORMAL);
            $table->string('status')->default(LaundryOrder::STATUS_PENDING);

            $table->dateTime('order_date');
            $table->dateTime('received_at')->nullable();
            $table->dateTime('processing_started_at')->nullable();
            $table->dateTime('expected_ready_at')->nullable();
            $table->dateTime('ready_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('express_charge', 15, 2)->default(0);
            $table->decimal('additional_charge', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);

            $table->string('billing_method')->default(LaundryOrder::BILLING_FOLIO);

            $table->boolean('posted_to_folio')->default(false);
            $table->dateTime('posted_to_folio_at')->nullable();

            $table->foreignId('guest_folio_item_id')
                ->nullable()
                ->constrained('guest_folio_items')
                ->nullOnDelete();

            $table->text('guest_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('special_instructions')->nullable();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('ready_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('delivered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancel_reason')->nullable();

            $table->timestamps();

            $table->unique(['business_id', 'order_number']);

            $table->index(['business_id', 'branch_id', 'status']);
            $table->index(['business_id', 'guest_folio_id']);
            $table->index(['business_id', 'room_id']);
            $table->index(['business_id', 'order_date']);
            $table->index(['business_id', 'expected_ready_at']);
            $table->index(['business_id', 'posted_to_folio']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laundry_orders');
    }
};
