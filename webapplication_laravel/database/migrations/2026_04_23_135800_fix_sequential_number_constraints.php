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
        // 1. Sales Table
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['sale_no']);
            $table->unique(['business_id', 'sale_no']);
        });

        // 2. Purchases Table
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['purchase_no']);
            $table->unique(['business_id', 'purchase_no']);
        });

        // 3. Service Records Table
        Schema::table('service_records', function (Blueprint $table) {
            $table->dropUnique(['record_no']);
            $table->unique(['business_id', 'record_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['business_id', 'sale_no']);
            $table->unique(['sale_no']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['business_id', 'purchase_no']);
            $table->unique(['purchase_no']);
        });

        Schema::table('service_records', function (Blueprint $table) {
            $table->dropUnique(['business_id', 'record_no']);
            $table->unique(['record_no']);
        });
    }
};
