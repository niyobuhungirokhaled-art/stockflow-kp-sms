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
        Schema::table('branch_tools', function (Blueprint $table) {
            $table->decimal('stock_quantity', 10, 2)->default(0.00)->change();
        });

        Schema::table('service_request_tools', function (Blueprint $table) {
            $table->decimal('quantity_used', 10, 2)->default(1.00)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branch_tools', function (Blueprint $table) {
            $table->integer('stock_quantity')->default(0)->change();
        });

        Schema::table('service_request_tools', function (Blueprint $table) {
            $table->integer('quantity_used')->default(1)->change();
        });
    }
};
