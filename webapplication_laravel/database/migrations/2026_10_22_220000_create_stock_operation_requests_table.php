<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_operation_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('request_id', 100);
            $table->string('payload_hash', 64);
            // Retain the receipt after sale deletion so a late retry cannot recreate it.
            $table->unsignedBigInteger('sale_id');
            $table->timestamps();
            $table->unique(['business_id', 'request_id'], 'stock_operation_request_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_operation_requests');
    }
};
