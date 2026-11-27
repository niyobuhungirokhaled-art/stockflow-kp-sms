<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReceivablePaymentService
{
    public function receivableAccounts(int $businessId): Collection
    {
        $mappedId = Schema::hasTable('accounting_account_mappings')
            ? DB::table('accounting_account_mappings')->where('business_id', $businessId)
                ->where('mapping_key', 'accounts_receivable')->value('account_id') : null;

        return AccountingAccount::where('business_id', $businessId)
            ->where('type', AccountType::Asset->value)->where('normal_balance', 'debit')
            ->where('is_active', true)->where('is_group', false)
            ->where(fn ($query) => $query->where('code', '1140')->orWhere('id', $mappedId))
            ->get();
    }

    public function details(User $actor, array $input): array
    {
        abort_unless(app(AccountingAccess::class)->canManageJournals($actor), 403);
        $data = Validator::make($input, [
            'receivable_account_id' => ['required', 'integer'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
            'entry_date' => ['required', 'date_format:Y-m-d'],
        ])->validate();
        $branchId = (int) $data['branch_id'];
        abort_unless($actor->isBusinessOwner() || in_array($branchId, $actor->assignedBranchIds(), true), 403);
        $receivable = $this->receivableAccounts((int) $actor->business_id)->firstWhere('id', (int) $data['receivable_account_id']);
        if (! $receivable) {
            throw ValidationException::withMessages(['receivable_account_id' => __('accounting.receivable_invalid')]);
        }

        $query = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $actor->business_id)->where('l.account_id', $receivable->id)
            ->where('e.status', 'posted')->where('e.branch_id', $branchId);
        $ledgerBalance = (float) (clone $query)->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS balance')->value('balance');
        $datedLedgerBalance = (float) (clone $query)->whereDate('e.entry_date', '<=', $data['entry_date'])
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS balance')->value('balance');
        // Invoice collections belong to Sales. This helper settles opening receivables only.
        $openingQuery = (clone $query)->where(fn ($scope) => $scope->where('e.entry_type', 'opening_balance')
            ->orWhere('e.sync_key', 'like', 'receivables:receipt:%'));
        $openingBalance = (float) (clone $openingQuery)->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS balance')->value('balance');
        $datedOpeningBalance = (float) $openingQuery->whereDate('e.entry_date', '<=', $data['entry_date'])
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS balance')->value('balance');
        // Later-dated receipts also reduce the collectible balance to prevent duplicate collection.
        $outstanding = round(max(0, min($datedOpeningBalance, $openingBalance, $datedLedgerBalance, $ledgerBalance)), 2);
        $accounts = app(BranchFundingService::class)->availableAccounts($actor)
            ->filter(fn ($account) => (int) $account->id !== (int) $receivable->id
                && in_array($branchId, $account->allowed_branch_ids, true))
            ->map(fn ($account) => ['id' => $account->id,
                'name' => $account->code.' — '.$account->funding_display_name,
                'channel' => $account->payment_channel])->values();

        return ['receivable_account_id' => $receivable->id, 'branch_id' => $branchId,
            'outstanding' => $outstanding, 'receiving_accounts' => $accounts];
    }

    public function receive(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canManageJournals($actor), 403);
        $data = Validator::make($input, [
            'receivable_account_id' => ['required', 'integer'],
            'receiving_account_id' => ['required', 'integer'],
            'receipt_amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'receipt_token' => ['required', 'uuid'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
        ])->validate();
        abort_unless($actor->isBusinessOwner() || in_array((int) $data['branch_id'], $actor->assignedBranchIds(), true), 403);

        return DB::transaction(function () use ($actor, $data) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $key = 'receivables:receipt:'.$data['receipt_token'];
            $amount = round((float) $data['receipt_amount'], 2);
            $existing = AccountingJournalEntry::where('business_id', $actor->business_id)->where('sync_key', $key)->first();
            if ($existing) {
                $matches = (int) $existing->branch_id === (int) $data['branch_id']
                    && $existing->entry_date->toDateString() === $data['entry_date']
                    && $existing->lines()->where('account_id', $data['receiving_account_id'])->where('debit', $amount)->exists()
                    && $existing->lines()->where('account_id', $data['receivable_account_id'])->where('credit', $amount)->exists();
                if (! $matches) {
                    throw ValidationException::withMessages(['receipt_token' => __('accounting.receivable_retry_changed')]);
                }

                return $existing;
            }
            $details = $this->details($actor, $data);
            if ($amount > $details['outstanding']) {
                throw ValidationException::withMessages(['receipt_amount' => __('accounting.receivable_overpayment')]);
            }
            if (! $details['receiving_accounts']->contains('id', (int) $data['receiving_account_id'])) {
                throw ValidationException::withMessages(['receiving_account_id' => __('accounting.receivable_account_unavailable')]);
            }
            // Derive both sides server-side; submitted manual lines cannot alter this receipt.
            $entry = app(AccountingJournalService::class)->create($actor, [
                'entry_date' => $data['entry_date'], 'entry_type' => 'manual', 'branch_id' => $data['branch_id'],
                'reference' => $data['reference'] ?? null, 'description' => $data['description'],
                'lines' => [
                    ['account_id' => $data['receiving_account_id'], 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $data['receivable_account_id'], 'debit' => 0, 'credit' => $amount],
                ],
            ]);
            $entry->update(['sync_key' => $key]);

            return $entry;
        });
    }
}
