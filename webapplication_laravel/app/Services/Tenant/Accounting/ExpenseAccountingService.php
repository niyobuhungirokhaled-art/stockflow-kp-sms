<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use App\Models\Expense;
use App\Models\User;
use App\Services\StockFlowKP\StockExpenseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema, Validator};
use Illuminate\Validation\{Rule, ValidationException};

class ExpenseAccountingService
{
    public function formData(User $actor): array
    {
        $expenseAccounting = app(AccountingAccess::class)->availableTo($actor);
        if (! $expenseAccounting) {
            return compact('expenseAccounting');
        }
        app(ChartOfAccountsService::class)->initialize($actor->business_id);
        $accounts = AccountingAccount::where('business_id', $actor->business_id)
            ->where('is_active', true)->where('is_group', false)->orderBy('code')->get();
        $expenseAccounts = $accounts->where('type', AccountType::Expense);
        $paymentAccounts = app(BranchFundingService::class)->availablePurchaseAccounts($actor);
        $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $actor->branch_id);

        return compact('expenseAccounting', 'expenseAccounts', 'paymentAccounts', 'mapped');
    }

    public function rules(User $actor, ?int $branchId = null, bool $fromStock = false, bool $payLater = false): array
    {
        if (! app(AccountingAccess::class)->availableTo($actor)) {
            return ['accounting_account_id' => ['prohibited'], 'payment_account_id' => ['prohibited']];
        }

        $rules = collect(['accounting_account_id' => 'expense', 'payment_account_id' => 'asset'])
            ->map(fn ($type) => ['required', 'integer', Rule::exists('accounting_accounts', 'id')
                ->where('business_id', $actor->business_id)->where('type', $type)
                ->where('is_active', 1)->where('is_group', 0)])->all();
        if ($fromStock || $payLater) {
            $rules['payment_account_id'] = ['prohibited'];
            return $rules;
        }
        $rules['payment_account_id'][] = function ($attribute, $value, $fail) use ($actor, $branchId) {
            try {
                app(BranchFundingService::class)->sourceForBranch($actor, $branchId ?? (int) $actor->branch_id, (int) $value);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $fail(__('accounting.sharing_account_unavailable'));
            }
        };
        return $rules;
    }

    /** Reuse the existing expense summary key, so operations sync cannot duplicate these expenses. */
    public function refresh(User $actor, Expense $expense): void
    {
        if (! app(AccountingAccess::class)->availableTo($actor)) {
            return;
        }
        $businessId = (int) $actor->business_id;
        abort_unless((int) $expense->business_id === $businessId, 403);
        app(AccountingBranchScope::class)->authorize($actor, $expense->branch_id ? (int) $expense->branch_id : null);
        $current = $expense->exists ? Expense::where('business_id', $businessId)->find($expense->id) : null;
        if ($current && (int) $current->branch_id === (int) $expense->branch_id && $current->payment_account_id) {
            app(BranchFundingService::class)->sourceForBranch($actor, (int) $current->branch_id, (int) $current->payment_account_id);
        }
        DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
        app(ChartOfAccountsService::class)->initialize($businessId);
        $journals = app(AccountingJournalService::class);
        $date = $expense->expense_date->toDateString();
        $period = $journals->resolveOrCreateOpenPeriodForDate($businessId, $date, $actor->id);
        $rows = Expense::where('business_id', $businessId)->where('branch_id', $expense->branch_id)
            ->when(Schema::hasColumn('expenses', 'reversed_at'), fn ($q) => $q->whereNull('reversed_at'))
            ->whereDate('expense_date', '>=', $period->starts_on)->whereDate('expense_date', '<=', $period->ends_on)->get();
        $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($businessId, $expense->branch_id);
        $scope = $expense->branch_id ?? 'unassigned';
        $journals->syncSummary($businessId, $expense->branch_id, $period, $date,
            "sync:expenses:period:{$period->id}:branch:{$scope}", 'SYNC-EXPENSES-P'.$period->period_number,
            'Business expenses by account', $actor->id, $this->lines($rows, $mapped));
    }

    public function lines(Collection $rows, array $mapped): array
    {
        if ($rows->contains(fn ($row) => ($row->expense_type ?? 'payment') === 'stock')) {
            $inventory = $mapped['inventory_asset'] ?? null;
            $paymentIds = collect(['payment_cash', 'payment_bank', 'payment_mobile'])
                ->map(fn ($key) => ($mapped[$key] ?? null)?->id)->filter();
            if (! $inventory || $paymentIds->contains($inventory->id)
                || app(BranchFundingService::class)->paymentAccounts($inventory->business_id)->contains('id', $inventory->id)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'accounting_account_id' => __('accounting.stock_receipt_inventory_required'),
                ]);
            }
        }
        $net = [];
        foreach ($rows as $row) {
            $debitId = ($row->is_prepaid ?? false) ? $row->prepaid_account_id
                : ($row->accounting_account_id ?? $mapped['operating_expenses']->id);
            $creditId = ($row->expense_type ?? 'payment') === 'stock'
                ? $mapped['inventory_asset']->id
                : (($row->pay_later ?? false) ? $row->payable_account_id : ($row->payment_account_id ?? $mapped['payment_cash']->id));
            $cents = (int) round((float) $row->amount * 100);
            $net[$debitId] = ($net[$debitId] ?? 0) + $cents;
            $net[$creditId] = ($net[$creditId] ?? 0) - $cents;
        }
        $lines = [];
        foreach ($net as $id => $cents) {
            if ($cents !== 0) {
                $lines[] = ['account_id' => $id, 'debit' => max(0, $cents) / 100, 'credit' => max(0, -$cents) / 100];
            }
        }

        return $lines;
    }

    public function reverse(User $actor, Expense $expense, array $input): Expense
    {
        abort_unless(app(AccountingAccess::class)->availableTo($actor), 403);
        abort_unless(app(AccountingAccess::class)->canReverseJournals($actor), 403);

        $data = Validator::make($input, [
            'reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
            'reversal_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$expense->expense_date->toDateString()],
        ])->validate();

        return DB::transaction(function () use ($actor, $expense, $data) {
            $businessId = (int) $actor->business_id;
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $expense = Expense::where('business_id', $businessId)->lockForUpdate()->findOrFail($expense->id);
            app(AccountingBranchScope::class)->authorize($actor, $expense->branch_id ? (int) $expense->branch_id : null);

            if ($expense->reversed_at !== null) {
                throw ValidationException::withMessages(['expense' => 'This expense journal has already been reversed.']);
            }

            app(DeferredExpenseService::class)->guardPaid($expense);

            if ($expense->is_prepaid) {
                app(PrepaidExpenseService::class)->reverseRecognitions($actor, $expense, $data['reversal_date'] ?? now()->toDateString());
            }

            if ($expense->expense_type === 'stock') {
                app(StockExpenseService::class)->restore($expense);
            }

            $reason = trim($data['reason']);
            $expense->forceFill([
                'reversed_at' => now(),
                'reversed_by' => $actor->id,
                'reversal_reason' => $reason,
            ])->save();

            app(ChartOfAccountsService::class)->initialize($businessId);
            $journals = app(AccountingJournalService::class);
            $expenseDate = $expense->expense_date->toDateString();
            $scope = $expense->branch_id ?? 'unassigned';

            $origPeriod = AccountingPeriod::where('business_id', $businessId)
                ->whereDate('starts_on', '<=', $expenseDate)
                ->whereDate('ends_on', '>=', $expenseDate)
                ->with('fiscalYear')
                ->first();

            $source = $origPeriod
                ? AccountingJournalEntry::where('business_id', $businessId)
                    ->where('sync_key', "sync:expenses:period:{$origPeriod->id}:branch:{$scope}")
                    ->where('status', 'posted')
                    ->first()
                : null;

            $origPeriodOpen = $origPeriod && $origPeriod->status === 'open' && $origPeriod->fiscalYear && $origPeriod->fiscalYear->status === 'open';
            $reversalDate = $data['reversal_date'] ?? now()->toDateString();

            if ($source && $origPeriodOpen) {
                $this->refresh($actor, $expense);
                $reversalEntryId = AccountingJournalEntry::where('business_id', $businessId)
                    ->where('sync_key', 'like', "sync-adjust:{$source->id}:%")
                    ->latest('id')
                    ->value('id');
            } else {
                $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($businessId, $expense->branch_id);
                $debitAccountId = ($expense->expense_type ?? 'payment') === 'stock'
                    ? $mapped['inventory_asset']->id
                    : ($expense->pay_later ? $expense->payable_account_id : ($expense->payment_account_id ?? $mapped['payment_cash']->id));
                $creditAccountId = $expense->is_prepaid ? $expense->prepaid_account_id
                    : ($expense->accounting_account_id ?? $mapped['operating_expenses']->id);
                $amount = round((float) $expense->amount, 2);

                $entry = $journals->postAutomaticSource($actor, [
                    'entry_date' => $reversalDate,
                    'branch_id' => $expense->branch_id,
                    'reference' => 'REV-EXP-'.$expense->id,
                    'sync_key' => 'expenses:reversal:'.$expense->id,
                    'description' => 'Expense reversal: '.$expense->title.' — '.$reason,
                    'lines' => [
                        ['account_id' => $debitAccountId, 'description' => $expense->title, 'debit' => $amount, 'credit' => 0],
                        ['account_id' => $creditAccountId, 'description' => $expense->title, 'debit' => 0, 'credit' => $amount],
                    ],
                ]);
                $reversalEntryId = $entry->id;
            }

            if ($reversalEntryId) {
                $expense->forceFill(['reversal_entry_id' => $reversalEntryId])->save();
            }

            return $expense->fresh();
        });
    }
}
