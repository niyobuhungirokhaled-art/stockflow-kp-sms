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
        Schema::create('room_minibar_stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained()->onDelete('restrict');
            $table->foreignId('branch_id')->constrained()->onDelete('restrict');
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->foreignId('minibar_product_id')->constrained('minibar_products')->onDelete('cascade');

            $table->integer('current_stock')->default(0);
            $table->integer('par_level')->default(0);
            $table->dateTime('last_checked_at')->nullable();
            $table->dateTime('last_restocked_at')->nullable();

            $table->timestamps();

            $table->index('business_id');
            $table->index('branch_id');
            $table->index('room_id');
            $table->index('minibar_product_id');

            $table->unique(['room_id', 'minibar_product_id'], 'uniq_room_minibar_product_stock');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_minibar_stocks');
    }
};
