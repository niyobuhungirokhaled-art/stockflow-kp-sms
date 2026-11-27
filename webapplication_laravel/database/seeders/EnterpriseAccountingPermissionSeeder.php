<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Plan;
use App\Models\RoleDefaultPermission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EnterpriseAccountingPermissionSeeder extends Seeder
{
    public const EXPLICIT_ASSIGNMENT = [
        'manage_receivables',
        'manage_chart_of_accounts', 'manage_financial_periods', 'close_financial_periods',
        'reopen_financial_periods', 'reverse_journal_entries', 'manage_cash_bank',
        'transfer_cash_bank', 'reconcile_cash_bank', 'manage_account_mappings', 'manage_opening_balances',
        'view_employee_salaries', 'manage_employee_salaries', 'view_salary_history',
        'view_payroll', 'create_payroll', 'calculate_payroll', 'approve_payroll',
        'manage_payroll_payments', 'view_payslips',
        'view_employee_loans', 'manage_employee_loans', 'disburse_employee_loans', 'record_employee_loan_repayments',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $permissions = [
                'view_chart_of_accounts' => 'View Chart of Accounts',
                'manage_chart_of_accounts' => 'Manage Chart of Accounts',
                'view_financial_periods' => 'View Financial Years & Periods',
                'manage_financial_periods' => 'Create Financial Years & Periods',
                'close_financial_periods' => 'Close Financial Years & Periods',
                'reopen_financial_periods' => 'Reopen Financial Years & Periods',
                'view_journal_entries' => 'View Journal Entries',
                'manage_journal_entries' => 'Create Journal Entries',
                'sync_accounting_operations' => 'Sync Sales, Purchases & Expenses to Ledger',
                'reverse_journal_entries' => 'Reverse Journal Entries',
                'view_general_ledger' => 'View General Ledger',
                'view_financial_statements' => 'View Enterprise Financial Statements (Trial Balance & Balance Sheet)',
                'view_cash_bank' => 'View Cash & Bank Position',
                'manage_cash_bank' => 'Manage Cash & Bank Accounts',
                'transfer_cash_bank' => 'Transfer Funds between Cash & Bank Accounts',
                'reconcile_cash_bank' => 'Reconcile Cash & Bank Balances',
                'view_account_mappings' => 'View Accounting Account Mappings',
                'manage_account_mappings' => 'Manage Accounting Account Mappings',
                'view_opening_balances' => 'View Opening Balances',
                'manage_opening_balances' => 'Manage Opening Balances',
                'view_supplier_payments' => 'View Supplier Bills & Payments',
                'manage_supplier_payments' => 'Post Supplier Payments & Payment Vouchers',
                'view_receivables' => 'View Debtors & Receivables',
                'manage_receivables' => 'Record Manual Customer Debts & Payments',
                'view_liabilities' => 'View Loans & Liabilities',
                'manage_liabilities' => 'Record Loans & Liability Payments',
            ];

            $ids = [];
            foreach ($permissions as $name => $label) {
                $ids[] = Permission::updateOrCreate(
                    ['name' => $name],
                    ['label' => $label, 'module' => 'Finance', 'is_active' => true]
                )->id;
            }

            $purchaseDecisionIds = Permission::whereIn('name', ['submit_purchase_drafts', 'receive_purchase_stock'])->pluck('id');
            Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
                ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($purchaseDecisionIds));

            // Keep existing plan permissions and staff assignments intact.
            Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
                ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($ids));

            // Sensitive finance and salary powers require explicit assignment by the owner.
            // Existing user assignments remain intact; only automatic role defaults change.
            $sensitiveIds = Permission::whereIn('name', self::EXPLICIT_ASSIGNMENT)->pluck('id');
            RoleDefaultPermission::whereIn('role', ['accountant', 'manager'])
                ->whereIn('permission_id', $sensitiveIds)->delete();
            $defaultIds = array_values(array_diff($ids, $sensitiveIds->all()));
            foreach (['accountant', 'manager'] as $role) {
                foreach ($defaultIds as $permId) {
                    RoleDefaultPermission::firstOrCreate([
                        'role' => $role,
                        'permission_id' => $permId,
                    ]);
                }
            }
        });
    }
}
