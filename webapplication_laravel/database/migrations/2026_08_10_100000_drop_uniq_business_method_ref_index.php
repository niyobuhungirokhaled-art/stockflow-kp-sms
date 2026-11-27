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
        Schema::table('guest_folio_payment_allocations', function (Blueprint $table) {
            $table->dropUnique('uniq_business_method_ref');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_folio_payment_allocations', function (Blueprint $table) {
            $table->unique(['business_id', 'payment_method', 'reference_number'], 'uniq_business_method_ref');
        });
    }
};
