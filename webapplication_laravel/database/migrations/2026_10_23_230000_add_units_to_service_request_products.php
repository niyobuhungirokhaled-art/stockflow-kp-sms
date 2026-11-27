<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_request_products', function (Blueprint $table) {
            $table->unsignedBigInteger('input_unit_id')->nullable();
            $table->string('input_unit_name')->nullable();
            $table->decimal('input_quantity', 15, 3)->nullable();
            $table->decimal('input_price', 18, 6)->nullable();
            $table->decimal('conversion_factor', 18, 6)->nullable();
            $table->decimal('quantity', 15, 3)->change();
            $table->decimal('unit_cost', 18, 6)->default(0)->change();
            $table->decimal('unit_price', 18, 6)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_request_products', function (Blueprint $table) {
            $table->dropColumn(['input_unit_id', 'input_unit_name', 'input_quantity', 'input_price', 'conversion_factor']);
        });
    }
};
