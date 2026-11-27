<?php

use App\Models\LaundryOrderItem;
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
        Schema::create('laundry_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('laundry_order_id')
                ->constrained('laundry_orders')
                ->cascadeOnDelete();

            $table->foreignId('laundry_service_id')
                ->nullable()
                ->constrained('laundry_services')
                ->nullOnDelete();

            $table->string('item_name');
            $table->string('service_name')->nullable();
            $table->string('service_type')->nullable();

            $table->unsignedInteger('quantity')->default(1);

            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);

            $table->string('condition_before')->nullable();
            $table->string('color')->nullable();
            $table->string('brand')->nullable();

            $table->text('stain_notes')->nullable();
            $table->text('damage_notes')->nullable();
            $table->text('special_instructions')->nullable();

            $table->string('status')->default(LaundryOrderItem::STATUS_PENDING);
            $table->dateTime('completed_at')->nullable();

            $table->timestamps();

            $table->index(['laundry_order_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laundry_order_items');
    }
};
