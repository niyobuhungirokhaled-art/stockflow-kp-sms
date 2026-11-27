<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\{AccountingAccount, AccountingJournalEntry, Business, User};
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\ValidationException;

class InitialCashBalanceService
{
    public const OFFSET_CODE = '3190';
    private const OFFSET_DESCRIPTION = 'Initial cash balance differences; opening equity pending historical source reconciliation.';

    private function offsetAccount(int $businessId): AccountingAccount
    {
        $account = AccountingAccount::where('business_id', $businessId)->where('code', self::OFFSET_CODE)->first();
        if (! $account) {
            $account = new AccountingAccount;
            $account->forceFill([
                'business_id' => $businessId, 'code' => self::OFFSET_CODE,
                'name' => 'Initial Balance Adjustments', 'description' => self::OFFSET_DESCRIPTION,
                'parent_id' => AccountingAccount::where('business_id', $businessId)->where('code', '3000')->value('id'),
                'type' => AccountType::Equity, 'normal_balance' => 'credit', 'is_active' => true, 'is_group' => false, 'is_system' => false,
            ])->save();
        }
        if ($account->type !== AccountType::Equity || ! $account->is_active || $account->is_group
            || $account->normal_balance !== 'credit' || $account->description !== self::OFFSET_DESCRIPTION) {
            throw ValidationException::withMessages(['account' => 'Account 3190 must be the opening equity account for initial balance adjustments.']);
        }
        return $account;
    }

    public function correctLegacyOffset(User $actor, int $initializationId): ?int
    {
        $this->authorize($actor);
        return DB::transaction(function () use ($actor, $initializationId) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $saved = DB::table('accounting_cash_initializations')->where('business_id', $actor->business_id)->where('id', $initializationId)->lockForUpdate()->first();
            abort_unless($saved, 404);
            $offset = $this->offsetAccount($actor->business_id);
            if ((int) $saved->offset_account_id === (int) $offset->id) return null;
            $source = AccountingJournalEntry::where('business_id', $actor->business_id)->whereKey($saved->journal_entry_id)->with('lines')->firstOrFail();
            abort_unless($source->status === 'posted' && (int) $source->branch_id === (int) $saved->branch_id, 422);
            $key = 'cash:initial:'.$saved->id;
            abort_unless($source->sync_key === null || $source->sync_key === $key, 422);
            $source->update(['sync_key' => $key]);
            $journals = app(AccountingJournalService::class);
            $net = $journals->effectiveSourceLines($source);
            $delta = (int) round(((float) $saved->actual_balance - (float) $saved->ledger_balance) * 100);
            abort_unless(count(array_filter($net)) === 2 && ($net[$saved->account_id] ?? 0) === $delta
                && ($net[$saved->offset_account_id] ?? 0) === -$delta, 422);
            $target = [
                ['account_id' => $saved->account_id, 'debit' => max(0, $delta) / 100, 'credit' => max(0, -$delta) / 100],
                ['account_id' => $offset->id, 'debit' => max(0, -$delta) / 100, 'credit' => max(0, $delta) / 100],
            ];
            $entry = $journals->syncSummary($actor->business_id, $saved->branch_id, $source->period,
                $source->entry_date->toDateString(), $key, $source->reference,
                'Reclassify initial cash setup to opening equity; remove its effect on current income and expenses', $actor->id, $target);
            DB::table('accounting_cash_initializations')->where('id', $saved->id)->update(['offset_account_id' => $offset->id, 'updated_at' => now()]);
            return $entry?->id;
        });
    }

    public function authorize(User $actor): void
    {
        abort_unless($actor->isBusinessOwner() && app(AccountingAccess::class)->canReconcileCashBank($actor), 403);
    }

    public function preview(User $actor, int $branchId): array
    {
        $this->authorize($actor);
        abort_unless(DB::table('branches')->where('business_id', $actor->business_id)->where('id', $branchId)->where('status', 'active')->exists(), 404);
        $account = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $branchId)['payment_cash'] ?? null;
        if (! $account || $account->type !== AccountType::Asset || ! $account->is_active || $account->is_group || $account->normal_balance !== 'debit') {
            throw ValidationException::withMessages(['account' => __('accounting.posting_account_required')]);
        }
        $date = now()->toDateString();
        $sums = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($j) => $j->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $actor->business_id)->where('l.account_id', $account->id)
            ->where('e.branch_id', $branchId)->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal')
            ->whereDate('e.entry_date', '<=', $date)
            ->selectRaw('COALESCE(SUM(l.debit-l.credit),0) balance, COALESCE(MAX(l.id),0) latest_line, COUNT(*) line_count')->first();
        $initialized = DB::table('accounting_cash_initializations')->where('business_id', $actor->business_id)
            ->where('branch_id', $branchId)->where('account_id', $account->id)->first();

        return ['account' => $account, 'date' => $date, 'balance' => round((float) $sums->balance, 2), 'initialized' => $initialized,
            'hash' => hash('sha256', json_encode([$actor->business_id, $branchId, $account->id, $date, $sums]))];
    }

    public function initialize(User $actor, array $input): ?int
    {
        $this->authorize($actor);
        $data = Validator::make($input, [
            'branch_id' => ['required', 'integer'],
            'actual_balance' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'expected_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'reason' => ['required', 'string', 'max:500', 'regex:/\S/u'],
        ])->validate();

        return DB::transaction(function () use ($actor, $data) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $plan = $this->preview($actor, (int) $data['branch_id']);
            if ($plan['initialized']) {
                $saved = $plan['initialized'];
                if ((int) round((float) $saved->actual_balance * 100) !== (int) round((float) $data['actual_balance'] * 100)
                    || $saved->reason !== trim($data['reason'])) {
                    throw ValidationException::withMessages(['actual_balance' => __('initial_cash.completed')]);
                }
                return $saved->journal_entry_id;
            }
            if (! hash_equals($plan['hash'], $data['expected_hash'])) {
                throw ValidationException::withMessages(['expected_hash' => __('initial_cash.stale')]);
            }
            $offset = $this->offsetAccount($actor->business_id);
            $entry = app(CashBankService::class)->reconcile($actor, [
                'account_id' => $plan['account']->id, 'branch_id' => $data['branch_id'],
                'actual_balance' => $data['actual_balance'], 'offset_account_id' => $offset->id,
                'reconcile_date' => $plan['date'], 'reference' => 'INITIAL-CASH-'.$data['branch_id'].'-'.$plan['account']->id,
                'description' => __('initial_cash.journal').' — '.trim($data['reason']),
            ]);
            DB::table('accounting_cash_initializations')->insert([
                'business_id' => $actor->business_id, 'branch_id' => $data['branch_id'], 'account_id' => $plan['account']->id,
                'offset_account_id' => $offset->id, 'created_by' => $actor->id, 'journal_entry_id' => $entry?->id,
                'entry_date' => $plan['date'], 'ledger_balance' => $plan['balance'], 'actual_balance' => $data['actual_balance'],
                'reason' => trim($data['reason']), 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $entry?->id;
        });
    }
}
