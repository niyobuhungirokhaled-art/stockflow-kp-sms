<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('stock_buy_price', 20, 6)->nullable();
        });
        Schema::create('batch_price_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('business_id')->index();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->decimal('old_price', 20, 6);
            $table->decimal('new_price', 20, 6);
            $table->decimal('remaining_qty', 20, 3);
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_price_adjustments');
        Schema::table('purchase_items', fn (Blueprint $table) => $table->dropColumn('stock_buy_price'));
    }
};
