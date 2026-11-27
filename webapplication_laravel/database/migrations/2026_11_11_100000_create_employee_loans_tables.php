<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('kind', 20)->default('loan');
            $table->decimal('principal_amount', 18, 2);
            $table->decimal('monthly_installment', 18, 2);
            $table->decimal('remaining_balance', 18, 2)->default(0);
            $table->date('start_date');
            $table->text('reason');
            $table->string('status', 30)->default('pending_approval');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->date('disbursed_at')->nullable();
            $table->foreignId('payment_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('receivable_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $table->string('reference', 120)->nullable();
            $table->text('decision_comments')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'user_id', 'status']);
            $table->unique(['id', 'business_id'], 'employee_loan_id_business_unique');
            foreach (['user_id', 'created_by', 'approved_by'] as $column) {
                $table->foreign([$column, 'business_id'], 'employee_loan_'.$column.'_business_fk')
                    ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            }
            $table->foreign(['branch_id', 'business_id'], 'employee_loan_branch_business_fk')
                ->references(['id', 'business_id'])->on('branches')->restrictOnDelete();
            foreach (['payment_account_id', 'receivable_account_id'] as $column) {
                $table->foreign([$column, 'business_id'], 'employee_loan_'.$column.'_business_fk')
                    ->references(['id', 'business_id'])->on('accounting_accounts')->restrictOnDelete();
            }
        });
        Schema::create('employee_loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_loan_id')->constrained()->restrictOnDelete();
            $table->foreignId('payroll_run_id')->constrained()->restrictOnDelete();
            $table->foreignId('payroll_item_id')->constrained()->restrictOnDelete();
            $table->date('recovery_month');
            $table->date('active_recovery_month')->nullable();
            $table->unique(['employee_loan_id', 'active_recovery_month'], 'employee_loan_month_unique');
            $table->decimal('amount', 18, 2);
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->unique(['employee_loan_id', 'payroll_run_id'], 'employee_loan_run_unique');
            foreach (['employee_loan_id' => 'employee_loans', 'payroll_run_id' => 'payroll_runs', 'payroll_item_id' => 'payroll_items'] as $column => $target) {
                $table->foreign([$column, 'business_id'], 'loan_repayment_'.$column.'_business_fk')
                    ->references(['id', 'business_id'])->on($target)->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_loan_repayments');
        Schema::dropIfExists('employee_loans');
    }
};
