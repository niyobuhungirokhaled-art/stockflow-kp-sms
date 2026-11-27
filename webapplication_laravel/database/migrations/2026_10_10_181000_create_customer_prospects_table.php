<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_prospects', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('shop_name');
            $table->string('owner_name')->nullable();
            $table->string('owner_phone')->nullable();
            $table->string('owner_email')->nullable();
            $table->string('owner_role', 30)->default('owner');
            $table->text('area_address')->nullable();
            $table->string('business_type')->nullable();
            $table->text('products_services')->nullable();
            $table->string('status', 30)->default('new');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('business_type');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_prospects');
    }
};
