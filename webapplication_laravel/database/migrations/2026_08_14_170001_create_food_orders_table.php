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
        Schema::create('food_orders', function (Blueprint $table) {
            $table->id();

            // Tenant context
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();

            // Service / Stay linkages
            $table->foreignId('room_service_request_id')->nullable()->constrained('service_requests')->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained('reservationshotel')->nullOnDelete();
            $table->foreignId('checkin_id')->nullable()->constrained('check_ins')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('guests')->nullOnDelete();

            // Identifiers & Status
            $table->string('order_no');
            $table->string('order_type')->default('room_service'); // room_service, restaurant, takeaway
            $table->string('status')->default('pending'); // pending, accepted, preparing, ready, delivering, delivered, cancelled

            // Financial Snapshot
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('tax_amount', 15, 2)->default(0.00);
            $table->decimal('service_charge', 15, 2)->default(0.00);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);

            // Room Posting Flag
            $table->boolean('charged_to_room')->default(false);
            $table->timestamp('folio_posted_at')->nullable();

            // Notes
            $table->text('guest_notes')->nullable();
            $table->text('kitchen_notes')->nullable();
            $table->text('cancel_reason')->nullable();

            // User Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();

            // Operational Timestamps
            $table->timestamp('ordered_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('delivering_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            // Tenant unique order_no
            $table->unique(['business_id', 'order_no']);

            // Query Performance Indexes
            $table->index(['business_id', 'branch_id', 'status']);
            $table->index(['room_id', 'status']);
            $table->index(['guest_id', 'status']);
            $table->index(['order_type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_orders');
    }
};
