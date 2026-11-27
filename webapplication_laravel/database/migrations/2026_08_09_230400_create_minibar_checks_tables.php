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
        Schema::create('minibar_checks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained()->onDelete('restrict');
            $table->foreignId('branch_id')->constrained()->onDelete('restrict');
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->foreignId('check_in_id')->nullable()->constrained('check_ins')->onDelete('set null');
            $table->foreignId('guest_folio_id')->nullable()->constrained('guest_folios')->onDelete('set null');
            $table->foreignId('checked_by')->nullable()->constrained('users')->onDelete('set null');

            $table->string('check_type', 30)->default('daily_check'); // daily_check, checkout_check, restock_check
            $table->string('status', 20)->default('pending'); // pending, confirmed, charged, cancelled
            $table->decimal('total_consumption_amount', 15, 2)->default(0.00);
            $table->dateTime('checked_at');
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('business_id');
            $table->index('branch_id');
            $table->index('room_id');
            $table->index('check_in_id');
            $table->index('status');
            $table->index('checked_at');
        });

        Schema::create('minibar_check_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('minibar_check_id')->constrained('minibar_checks')->onDelete('cascade');
            $table->foreignId('minibar_product_id')->constrained('minibar_products')->onDelete('restrict');

            $table->integer('initial_stock')->default(0);
            $table->integer('consumed_qty')->default(0);
            $table->integer('restocked_qty')->default(0);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('minibar_check_id');
            $table->index('minibar_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('minibar_check_items');
        Schema::dropIfExists('minibar_checks');
    }
};
