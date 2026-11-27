<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_receivable_historical_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receivable_id')->constrained('accounting_receivables')->restrictOnDelete();
            $table->uuid('token');
            $table->decimal('amount', 18, 2);
            $table->date('paid_on');
            $table->string('reference', 120)->nullable();
            $table->string('received_by', 150)->nullable();
            $table->string('payment_method', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['receivable_id', 'token'], 'receivable_history_token_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_receivable_historical_payments');
    }
};
