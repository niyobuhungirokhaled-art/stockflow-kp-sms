<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingLoan;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LiabilityService
{
    public function formData(User $actor): array
    {
        abort_unless(app(AccountingAccess::class)->canManageLiabilities($actor), 403);
        app(ChartOfAccountsService::class)->initialize($actor->business_id);
        $accounts = AccountingAccount::where('business_id', $actor->business_id)
            ->where('is_group', false)->where('is_active', true)->orderBy('code')->get();

        return [
            'branches' => $this->branches($actor),
            'liabilityAccounts' => $accounts->where('type', AccountType::Liability),
            'receivingAccounts' => $accounts->where('type', AccountType::Asset)->where('normal_balance', 'debit'),
            'expenseAccounts' => $accounts->where('type', AccountType::Expense),
        ];
    }

    public function position(User $actor, array $input): array
    {
        abort_unless(app(AccountingAccess::class)->canViewLiabilities($actor), 403);
        $data = Validator::make($input, [
            'as_of_date' => ['nullable', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
        ])->validate();
        $asOfDate = $data['as_of_date'] ?? now()->toDateString();
        $branches = $this->branches($actor);
        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        if (! $actor->isBusinessOwner() && $branchId) {
            abort_unless($branches->contains('id', $branchId), 403);
        }
        app(ChartOfAccountsService::class)->initialize($actor->business_id);
        app(AccountingReportService::class)->reconcilePayrollJournals((int) $actor->business_id);
        $accounts = AccountingAccount::where('business_id', $actor->business_id)->where('is_group', false)->orderBy('code')->get();
        $liabilityAccounts = $accounts->where('type', AccountType::Liability);
        $expenseAccounts = $accounts->where('type', AccountType::Expense)->where('is_active', true);
        $receivingAccounts = $accounts->where('type', AccountType::Asset)->where('is_active', true)->where('normal_balance', 'debit');
        $totals = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', function ($join) {
                $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id');
            })
            ->where('l.business_id', $actor->business_id)->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal')
            ->whereIn('l.account_id', $liabilityAccounts->pluck('id'))
            ->whereDate('e.entry_date', '<=', $asOfDate)
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId))
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('e.branch_id', $branches->pluck('id')))
            ->groupBy('l.account_id')->selectRaw('l.account_id, SUM(l.credit - l.debit) as balance')->pluck('balance', 'account_id');
        $balances = $liabilityAccounts->map(fn ($account) => (object) [
            'account' => $account, 'balance' => round((float) ($totals[$account->id] ?? 0), 2),
        ])->filter(fn ($row) => $row->balance != 0)->values();
        $entries = AccountingJournalEntry::where('business_id', $actor->business_id)
            ->where('status', 'posted')
            ->where('entry_type', '!=', 'reversal')
            ->whereHas('lines.account', fn ($q) => $q->where('type', AccountType::Liability->value))
            ->whereDate('entry_date', '<=', $asOfDate)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $branches->pluck('id')))
            ->with(['branch', 'lines.account'])->orderByDesc('entry_date')->orderByDesc('id')->paginate(15)->withQueryString();

        $loans = AccountingLoan::where('business_id', $actor->business_id)->whereDate('starts_on', '<=', $asOfDate)
            ->whereHas('fundingEntry', fn ($query) => $query->where('status', 'posted'))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $branches->pluck('id')))
            ->with('installments.allocations.payment', 'payments.journalEntry')->latest('id')->paginate(10, ['*'], 'loans_page')->withQueryString();
        $loanSummaries = $loans->getCollection()->mapWithKeys(fn ($loan) => [$loan->id => app(LoanService::class)->statement($loan, $asOfDate)]);

        return compact('asOfDate', 'branchId', 'branches', 'liabilityAccounts', 'receivingAccounts', 'balances', 'entries', 'loans', 'loanSummaries', 'expenseAccounts');
    }

    public function record(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageLiabilities($actor), 403);
        $data = Validator::make($input, [
            'lender' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
            'liability_account_id' => ['required', 'integer', Rule::exists('accounting_accounts', 'id')
                ->where('business_id', $actor->business_id)->where('type', 'liability')->where('is_active', true)->where('is_group', false)],
            'receiving_account_id' => ['required', 'integer', Rule::exists('accounting_accounts', 'id')
                ->where('business_id', $actor->business_id)->where('type', 'asset')->where('normal_balance', 'debit')->where('is_active', true)->where('is_group', false)],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:600'],
        ])->validate();
        if (! $actor->isBusinessOwner()) {
            abort_unless($this->branches($actor)->contains('id', (int) $data['branch_id']), 403);
        }

        return DB::transaction(function () use ($actor, $data, $input) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $journals = app(AccountingJournalService::class);
            $journals->resolveOrCreateOpenPeriodForDate($actor->business_id, $data['entry_date'], $actor->id);
            $amount = round((float) $data['amount'], 2);

            $entry = $journals->createLiabilityEntry($actor, [
                'branch_id' => $data['branch_id'], 'entry_date' => $data['entry_date'], 'entry_type' => 'manual',
                'reference' => $data['reference'] ?? null,
                'description' => __('accounting.loan_from', ['lender' => trim($data['lender'])])
                    .(! empty($data['note']) ? ' · '.$data['note'] : ''),
                'lines' => [
                    ['account_id' => $data['receiving_account_id'], 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $data['liability_account_id'], 'debit' => 0, 'credit' => $amount],
                ],
            ]);
            app(LoanService::class)->attach($actor, $data, $input, $entry);

            return $entry;
        });
    }

    private function branches(User $actor)
    {
        return Branch::where('business_id', $actor->business_id)
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('id', $actor->assignedBranchIds()))
            ->orderBy('name')->get();
    }
}
