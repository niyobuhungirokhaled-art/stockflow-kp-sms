<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_loans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->restrictOnDelete();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->foreignId('funding_entry_id')->constrained('accounting_journal_entries')->restrictOnDelete();
            $t->foreignId('liability_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $t->foreignId('receiving_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $t->foreignId('interest_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $t->foreignId('penalty_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $t->string('lender', 150);
            $t->decimal('principal', 18, 2);
            $t->date('starts_on');
            $t->date('matures_on');
            $t->date('first_due_on');
            $t->decimal('interest_rate', 9, 4)->default(0);
            $t->string('rate_period', 10)->default('year');
            $t->string('interest_method', 15)->default('flat');
            $t->unsignedInteger('term_months');
            $t->string('frequency', 10)->default('monthly');
            $t->string('penalty_type', 10)->default('none');
            $t->decimal('penalty_value', 18, 4)->default(0);
            $t->unsignedInteger('grace_days')->default(0);
            $t->string('reference', 120)->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['business_id', 'branch_id', 'starts_on']);
            $t->unique('funding_entry_id');
        });
        Schema::create('accounting_loan_installments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->constrained('accounting_loans')->restrictOnDelete();
            $t->unsignedInteger('sequence');
            $t->date('due_on');
            $t->decimal('principal', 18, 2);
            $t->decimal('interest', 18, 2);
            $t->timestamps();
            $t->unique(['loan_id', 'sequence']);
        });
        Schema::create('accounting_loan_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->constrained('accounting_loans')->restrictOnDelete();
            $t->foreignId('journal_entry_id')->constrained('accounting_journal_entries')->restrictOnDelete();
            $t->foreignId('payment_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $t->date('paid_on');
            $t->decimal('amount', 18, 2);
            $t->decimal('principal', 18, 2);
            $t->decimal('interest', 18, 2);
            $t->decimal('penalty', 18, 2);
            $t->string('reference', 120)->nullable();
            $t->uuid('request_token')->unique();
            $t->timestamps();
        });
        Schema::create('accounting_loan_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained('accounting_loan_payments')->restrictOnDelete();
            $t->foreignId('installment_id')->constrained('accounting_loan_installments')->restrictOnDelete();
            $t->decimal('principal', 18, 2);
            $t->decimal('interest', 18, 2);
            $t->decimal('penalty', 18, 2);
            $t->unique(['payment_id', 'installment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_loan_allocations');
        Schema::dropIfExists('accounting_loan_payments');
        Schema::dropIfExists('accounting_loan_installments');
        Schema::dropIfExists('accounting_loans');
    }
};
