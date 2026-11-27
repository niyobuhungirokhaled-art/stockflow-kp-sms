<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->boolean('pay_later')->default(false);
            $table->date('due_date')->nullable();
            $table->string('payee')->nullable();
            $table->unsignedBigInteger('payable_account_id')->nullable();
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->index(['business_id', 'pay_later', 'due_date']);
        });
        Schema::create('expense_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained('expenses')->restrictOnDelete();
            $table->unsignedBigInteger('business_id');
            $table->decimal('amount', 18, 2);
            $table->date('payment_date');
            $table->unsignedBigInteger('payment_account_id');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('recorded_by');
            $table->uuid('payment_token')->unique();
            $table->string('reference')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_payments');
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'pay_later', 'due_date']);
            $table->dropColumn(['pay_later', 'due_date', 'payee', 'payable_account_id', 'paid_amount']);
        });
    }
};
