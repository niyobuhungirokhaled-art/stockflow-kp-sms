<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\Business;
use App\Models\CashBankAccount;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChartOfAccountsService
{
    public function accounts(int $businessId): Collection
    {
        return AccountingAccount::where('business_id', $businessId)->orderBy('code')->get();
    }

    public function initialize(int $businessId): void
    {
        DB::transaction(function () use ($businessId) {
            $this->lockBusiness($businessId);
            // Initialization is explicit, repeatable, and never overwrites a customized chart.
            if (AccountingAccount::where('business_id', $businessId)->exists()) {
                return;
            }
            $defaultAccounts = config('accounting.default_accounts');
            if (empty($defaultAccounts) || ! is_array($defaultAccounts)) {
                $configFile = config_path('accounting.php');
                if (file_exists($configFile)) {
                    $config = require $configFile;
                    $defaultAccounts = $config['default_accounts'] ?? [];
                }
            }
            if (empty($defaultAccounts) || ! is_array($defaultAccounts)) {
                $defaultAccounts = self::defaultAccounts();
            }
            $parents = [];
            foreach ($defaultAccounts as $row) {
                [$code, $name, $type, $parentCode, $group, $balance] = $row;
                $account = new AccountingAccount;
                $account->forceFill([
                    'business_id' => $businessId, 'parent_id' => $parentCode ? ($parents[$parentCode] ?? null) : null,
                    'code' => $code, 'name' => $name, 'type' => $type,
                    'normal_balance' => $balance ?? AccountType::from($type)->normalBalance(),
                    'is_group' => $group, 'is_active' => true, 'is_system' => $parentCode === null,
                ])->save();
                $parents[$code] = $account->id;
            }
        });
    }

    public function ensurePayrollAccounts(int $businessId): void
    {
        if (Schema::hasTable('payroll_runs') && ! Schema::hasColumn('payroll_runs', 'expense_account_id')) {
            Schema::table('payroll_runs', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (! Schema::hasColumn('payroll_runs', 'expense_account_id')) {
                    $table->unsignedBigInteger('expense_account_id')->nullable()->after('branch_id');
                }
                if (! Schema::hasColumn('payroll_runs', 'payroll_payable_account_id')) {
                    $table->unsignedBigInteger('payroll_payable_account_id')->nullable()->after('expense_account_id');
                }
                if (! Schema::hasColumn('payroll_runs', 'deductions_payable_account_id')) {
                    $table->unsignedBigInteger('deductions_payable_account_id')->nullable()->after('payroll_payable_account_id');
                }
            });
        }

        if (Schema::hasTable('payroll_payments') && ! Schema::hasColumn('payroll_payments', 'payment_account_id')) {
            Schema::table('payroll_payments', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->unsignedBigInteger('payment_account_id')->nullable()->after('payroll_item_id');
            });
        }

        if (! Schema::hasTable('accounting_accounts')) {
            return;
        }

        $this->initialize($businessId);

        DB::transaction(function () use ($businessId) {
            $existing = AccountingAccount::where('business_id', $businessId)->get()->keyBy('code');
            $requiredRows = [
                ['2000', 'Liabilities', 'liability', null, true, null],
                ['2100', 'Current Liabilities', 'liability', '2000', true, null],
                ['2150', 'Net Salaries Payable', 'liability', '2100', false, null],
                ['2160', 'Employee Deductions Payable', 'liability', '2100', false, null],
                ['5000', 'Expenses', 'expense', null, true, null],
                ['5200', 'Operating Expenses', 'expense', '5000', true, null],
                ['5220', 'Salaries and Wages', 'expense', '5200', false, null],
            ];

            foreach ($requiredRows as [$code, $name, $type, $parentCode, $group, $balance]) {
                if ($existing->has($code)) {
                    continue;
                }
                $parentId = $parentCode ? ($existing->get($parentCode)?->id) : null;
                $account = new AccountingAccount;
                $account->forceFill([
                    'business_id' => $businessId,
                    'parent_id' => $parentId,
                    'code' => $code,
                    'name' => $name,
                    'type' => $type,
                    'normal_balance' => $balance ?? AccountType::from($type)->normalBalance(),
                    'is_group' => $group,
                    'is_active' => true,
                    'is_system' => $parentCode === null,
                ])->save();
                $existing->put($code, $account);
            }
        });
    }

    public static function defaultAccounts(): array
    {
        return [
            ['1000', 'Assets', 'asset', null, true, null],
            ['1100', 'Current Assets', 'asset', '1000', true, null],
            ['1110', 'Cash on Hand', 'asset', '1100', false, null],
            ['1120', 'Bank Accounts', 'asset', '1100', true, null],
            ['1121', 'Main Bank Account', 'asset', '1120', false, null],
            ['1130', 'Mobile Money', 'asset', '1100', true, null],
            ['1131', 'Mobile Money Wallet', 'asset', '1130', false, null],
            ['1140', 'Accounts Receivable', 'asset', '1100', false, null],
            ['1150', 'Inventory', 'asset', '1100', false, null],
            ['1160', 'Prepaid Expenses', 'asset', '1100', false, null],
            ['1200', 'Non-current Assets', 'asset', '1000', true, null],
            ['1210', 'Property and Equipment', 'asset', '1200', false, null],
            ['1220', 'Accumulated Depreciation', 'asset', '1200', false, 'credit'],
            ['2000', 'Liabilities', 'liability', null, true, null],
            ['2100', 'Current Liabilities', 'liability', '2000', true, null],
            ['2110', 'Accounts Payable', 'liability', '2100', false, null],
            ['2120', 'Taxes Payable', 'liability', '2100', false, null],
            ['2130', 'Accrued Expenses', 'liability', '2100', false, null],
            ['2150', 'Net Salaries Payable', 'liability', '2100', false, null],
            ['2160', 'Employee Deductions Payable', 'liability', '2100', false, null],
            ['2140', 'Customer Deposits', 'liability', '2100', false, null],
            ['2200', 'Non-current Liabilities', 'liability', '2000', true, null],
            ['2210', 'Long-term Loans', 'liability', '2200', false, null],
            ['3000', 'Equity', 'equity', null, true, null],
            ['3100', 'Owner Capital', 'equity', '3000', false, null],
            ['3200', 'Retained Earnings', 'equity', '3000', false, null],
            ['3300', 'Owner Drawings', 'equity', '3000', false, 'debit'],
            ['4000', 'Income', 'income', null, true, null],
            ['4100', 'Operating Income', 'income', '4000', true, null],
            ['4110', 'Product Sales', 'income', '4100', false, null],
            ['4120', 'Service Revenue', 'income', '4100', false, null],
            ['4130', 'Room Revenue', 'income', '4100', false, null],
            ['4200', 'Other Income', 'income', '4000', false, null],
            ['5000', 'Expenses', 'expense', null, true, null],
            ['5100', 'Cost of Sales', 'expense', '5000', true, null],
            ['5110', 'Cost of Goods Sold', 'expense', '5100', false, null],
            ['5115', 'Product Purchases', 'expense', '5100', false, null],
            ['5120', 'Direct Service Costs', 'expense', '5100', false, null],
            ['5200', 'Operating Expenses', 'expense', '5000', true, null],
            ['5210', 'Rent Expense', 'expense', '5200', false, null],
            ['5220', 'Salaries and Wages', 'expense', '5200', false, null],
            ['5230', 'Utilities', 'expense', '5200', false, null],
            ['5240', 'Transport Expense', 'expense', '5200', false, null],
            ['5250', 'Repairs and Maintenance', 'expense', '5200', false, null],
            ['5260', 'Bank and Mobile Money Charges', 'expense', '5200', false, null],
            ['5270', 'Depreciation Expense', 'expense', '5200', false, null],
            ['5280', 'Other Operating Expenses', 'expense', '5200', false, null],
            ['5290', 'Selling and Distribution Expenses', 'expense', '5200', true, null],
            ['5291', 'Marketing and Advertising Expenses', 'expense', '5290', false, null],
            ['5300', 'Software Operations and Subscriptions', 'expense', '5200', false, null],
        ];
    }

    public function save(int $businessId, array $input, ?int $accountId = null): AccountingAccount
    {
        return DB::transaction(function () use ($businessId, $input, $accountId) {
            // Serialize chart changes for this business so concurrent reparenting cannot create cycles.
            $this->lockBusiness($businessId);
            $accounts = $this->accounts($businessId)->keyBy('id');
            $account = $accountId ? $accounts->get($accountId) : new AccountingAccount;
            abort_unless($account, 404);

            $data = Validator::make($input, [
                'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', Rule::unique('accounting_accounts')->where('business_id', $businessId)->ignore($accountId)],
                'name' => ['required', 'string', 'max:150'],
                'parent_id' => [$account->is_system ? 'nullable' : 'required', 'integer'],
                'normal_balance' => ['nullable', Rule::in(['debit', 'credit'])],
                'is_group' => ['required', 'boolean'],
                'is_active' => ['required', 'boolean'],
                'description' => ['nullable', 'string', 'max:2000'],
            ])->validate();

            $parent = isset($data['parent_id']) ? $accounts->get($data['parent_id']) : null;
            $isGroup = (bool) $data['is_group'];
            $isActive = (bool) $data['is_active'];
            if ($account->exists && BranchFundingService::isClearingAccount($account)
                && ($data['code'] !== $account->code || $isGroup || ! $isActive
                    || ($data['normal_balance'] ?? $account->normal_balance) !== 'debit'
                    || ($data['description'] ?? null) !== BranchFundingService::CLEARING_DESCRIPTION
                    || ! $parent || $parent->type !== AccountType::Asset)) {
                $this->invalid('account', 'funding_clearing_invalid');
            }
            if ($account->exists && Schema::hasTable('cash_bank_accounts')
                && CashBankAccount::where('business_id', $businessId)->where('account_id', $account->id)->exists()
                && ($isGroup || ($data['normal_balance'] ?? $account->normal_balance) !== 'debit')) {
                $this->invalid('account', 'account_in_use');
            }

            if ($account->is_system) {
                if ($parent || ! empty($data['parent_id']) || ! $isGroup || ! $isActive
                    || ($data['normal_balance'] ?? $account->normal_balance) !== $account->normal_balance) {
                    $this->invalid('parent_id', 'root_protected');
                }
                $type = $account->type;
            } else {
                if (! $parent) {
                    $this->invalid('parent_id', 'parent_group_required');
                }
                $type = $parent->type;
                if ($account->exists && $account->type !== $type) {
                    $this->invalid('parent_id', 'type_change');
                }
                $cursor = $parent;
                $visited = [];
                while ($cursor) {
                    if ($cursor->id === $account->id || isset($visited[$cursor->id])) {
                        $this->invalid('parent_id', 'cycle');
                    }
                    if ($isActive && ! $cursor->is_active) {
                        $this->invalid('parent_id', 'inactive_parent');
                    }
                    $visited[$cursor->id] = true;
                    $cursor = $cursor->parent_id ? $accounts->get($cursor->parent_id) : null;
                }
            }

            $children = $account->exists ? $accounts->where('parent_id', $account->id) : collect();
            if (! $isGroup && $account->is_group && $children->isNotEmpty()) {
                $this->invalid('is_group', 'group_has_children');
            }
            // A posting parent retains its own historical activity. Turning it into a
            // summary-only group would remove those lines from posting-account reports.
            if ($isGroup && $account->exists && ! $account->is_group
                && Schema::hasTable('accounting_journal_lines')
                && DB::table('accounting_journal_lines')->where('business_id', $businessId)->where('account_id', $account->id)->exists()) {
                $this->invalid('is_group', 'posting_history_group_conversion');
            }
            // Enforcing this on every edit ensures there cannot be an active deeper descendant either.
            if (! $isActive && $children->contains(fn ($child) => $child->is_active)) {
                $this->invalid('is_active', 'active_children');
            }

            $account->fill($data);
            $account->forceFill([
                'business_id' => $businessId, 'type' => $type,
                'normal_balance' => array_key_exists('normal_balance', $data)
                    ? ($data['normal_balance'] ?? $type->normalBalance())
                    : ($account->normal_balance ?? $type->normalBalance()),
                'is_system' => $account->exists && $account->is_system,
            ])->save();

            return $account;
        });
    }

    private function lockBusiness(int $businessId): void
    {
        Business::whereKey($businessId)->lockForUpdate()->firstOrFail();
    }

    public function delete(int $businessId, int $accountId): void
    {
        try {
            DB::transaction(function () use ($businessId, $accountId) {
                $this->lockBusiness($businessId);
                $account = AccountingAccount::where('business_id', $businessId)->findOrFail($accountId);
                if ($account->is_system) {
                    $this->invalid('account', 'cannot_delete_root');
                }
                if ($account->children()->exists()) {
                    $this->invalid('account', 'cannot_delete_parent');
                }
                if (Schema::hasTable('cash_bank_accounts')
                    && CashBankAccount::where('business_id', $businessId)->where('account_id', $accountId)->exists()) {
                    $this->invalid('account', 'account_in_use');
                }
                $account->delete();
            });
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                $this->invalid('account', 'account_in_use');
            }
            throw $exception;
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('accounting.'.$message)]);
    }
}
