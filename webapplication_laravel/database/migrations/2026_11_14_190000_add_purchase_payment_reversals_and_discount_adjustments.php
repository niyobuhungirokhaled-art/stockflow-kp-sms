<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('reversal_of_payment_id')->nullable()->unique()->constrained('payments')->restrictOnDelete();
        });
        Schema::create('purchase_discount_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->decimal('old_discount', 18, 2);
            $table->decimal('new_discount', 18, 2);
            $table->decimal('old_total', 18, 2);
            $table->decimal('new_total', 18, 2);
            $table->decimal('tax_rate', 18, 10);
            $table->date('entry_date');
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_discount_adjustments');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['reversal_of_payment_id']);
            $table->dropUnique(['reversal_of_payment_id']);
            $table->dropColumn('reversal_of_payment_id');
        });
    }
};
