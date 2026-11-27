<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->uuid('token');
            $table->string('debtor_name', 150);
            $table->string('phone', 40)->nullable();
            $table->decimal('amount', 18, 2);
            $table->date('entry_date');
            $table->date('due_date')->nullable();
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('receivable_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->constrained('accounting_journal_entries')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'token']);
            $table->index(['business_id', 'branch_id', 'entry_date']);
        });
        Schema::create('accounting_receivable_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receivable_id')->constrained('accounting_receivables')->restrictOnDelete();
            $table->uuid('token')->unique();
            $table->decimal('amount', 18, 2);
            $table->date('paid_on');
            $table->foreignId('receiving_account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->constrained('accounting_journal_entries')->restrictOnDelete();
            $table->string('reference', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_receivable_payments');
        Schema::dropIfExists('accounting_receivables');
    }
};
