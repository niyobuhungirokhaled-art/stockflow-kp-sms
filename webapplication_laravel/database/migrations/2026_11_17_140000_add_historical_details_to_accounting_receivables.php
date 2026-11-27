<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_receivables', function (Blueprint $table) {
            $table->string('historical_invoice_number', 120)->nullable();
            $table->date('contract_date')->nullable();
            $table->decimal('original_amount', 18, 2)->nullable();
            $table->decimal('historical_paid_amount', 18, 2)->nullable();
            $table->string('debt_description', 600)->nullable();
            $table->decimal('installment_amount', 18, 2)->nullable();
            $table->string('payment_frequency', 120)->nullable();
            $table->text('payment_terms')->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->json('attachments')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_receivables', function (Blueprint $table) {
            $table->dropColumn(['historical_invoice_number', 'contract_date', 'original_amount',
                'historical_paid_amount', 'debt_description', 'installment_amount', 'payment_frequency',
                'payment_terms', 'contact_name', 'contact_phone', 'attachments']);
        });
    }
};
