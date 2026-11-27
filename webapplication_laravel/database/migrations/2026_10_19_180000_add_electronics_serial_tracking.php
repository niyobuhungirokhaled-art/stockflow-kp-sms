<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->boolean('track_serials')->default(false));
        Schema::table('purchase_items', fn (Blueprint $table) => $table->json('serial_entries')->nullable());
        Schema::table('sale_items', fn (Blueprint $table) => $table->json('serial_numbers')->nullable());
        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('purchase_item_id');
            $table->unsignedBigInteger('sale_item_id')->nullable();
            $table->string('status', 20)->default('in_stock');
            $table->timestamps();
            $table->index(['business_id', 'branch_id', 'product_id', 'status'], 'product_serial_stock');
            $table->index('purchase_item_id');
            $table->index('sale_item_id');
        });
        Schema::create('product_serial_identifiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->foreignId('product_serial_id')->constrained('product_serials')->cascadeOnDelete();
            $table->string('identifier', 100);
            $table->unique(['business_id', 'identifier'], 'serial_identifier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_serial_identifiers');
        Schema::dropIfExists('product_serials');
        Schema::table('sale_items', fn (Blueprint $table) => $table->dropColumn('serial_numbers'));
        Schema::table('purchase_items', fn (Blueprint $table) => $table->dropColumn('serial_entries'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('track_serials'));
    }
};
