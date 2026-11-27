<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payroll_runs', 'expense_account_id')) {
            Schema::table('payroll_runs', function (Blueprint $table) {
                $table->unsignedBigInteger('expense_account_id')->nullable()->after('branch_id');
                $table->unsignedBigInteger('payroll_payable_account_id')->nullable()->after('expense_account_id');
                $table->unsignedBigInteger('deductions_payable_account_id')->nullable()->after('payroll_payable_account_id');

                $table->foreign(['expense_account_id', 'business_id'], 'payroll_run_expense_account_business_fk')
                    ->references(['id', 'business_id'])->on('accounting_accounts')->restrictOnDelete();
                $table->foreign(['payroll_payable_account_id', 'business_id'], 'payroll_run_payable_account_business_fk')
                    ->references(['id', 'business_id'])->on('accounting_accounts')->restrictOnDelete();
                $table->foreign(['deductions_payable_account_id', 'business_id'], 'payroll_run_deductions_account_business_fk')
                    ->references(['id', 'business_id'])->on('accounting_accounts')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropForeign('payroll_run_deductions_account_business_fk');
            $table->dropForeign('payroll_run_payable_account_business_fk');
            $table->dropForeign('payroll_run_expense_account_business_fk');
            $table->dropColumn([
                'deductions_payable_account_id',
                'payroll_payable_account_id',
                'expense_account_id',
            ]);
        });
    }
};
