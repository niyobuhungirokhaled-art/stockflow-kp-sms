<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\Business;
use App\Models\CashBankAccount;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CashBankService
{
    public const TYPES = ['cash', 'bank', 'mobile'];

    public function saveSimpleMapping(User $actor, array $input): CashBankAccount
    {
        abort_unless($actor->isBusinessOwner() && app(AccountingAccess::class)->canManageCashBank($actor), 403);

        return DB::transaction(function () use ($actor, $input) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $data = Validator::make($input, [
                'account_id' => ['required', 'integer'],
                'owner_branch_id' => ['nullable', 'integer'],
                'allowed_branch_ids' => ['required', 'array', 'min:1'],
                'allowed_branch_ids.*' => ['integer'],
            ])->validate();
            $account = app(BranchFundingService::class)->paymentAccounts((int) $actor->business_id)
                ->whereIn('payment_channel', ['bank', 'mobile'])->firstWhere('id', (int) $data['account_id']);
            if (! $account) {
                throw ValidationException::withMessages(['account_id' => __('accounting.sharing_account_unavailable')]);
            }
            $record = CashBankAccount::where('business_id', $actor->business_id)->where('account_id', $account->id)->first();

            return $this->save($actor, [
                'name' => $record?->name ?? $account->name, 'account_id' => $account->id,
                'type' => $account->payment_channel, 'branch_id' => $record?->branch_id,
                'institution' => $record?->institution, 'account_number' => $record?->account_number,
                'is_active' => true, 'sharing_configured' => 1,
                'owner_branch_id' => $data['owner_branch_id'] ?? null,
                'allowed_branch_ids' => $data['allowed_branch_ids'],
            ], $record);
        });
    }

    public function branches(User $actor): Collection
    {
        return Branch::where('business_id', $actor->business_id)
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('id', $actor->assignedBranchIds()))
            ->orderBy('name')->get();
    }

    public function eligibleAccounts(int $businessId): Collection
    {
        $excluded = ['1140', '1145', '1150', '1160', '1170', '1210', '1220'];
        $mapped = DB::table('accounting_account_mappings')->where('business_id', $businessId)
            ->whereIn('mapping_key', ['inventory_asset', 'accounts_receivable'])->pluck('account_id');

        return AccountingAccount::where('business_id', $businessId)->where('type', AccountType::Asset->value)
            ->where('is_group', false)->where('is_active', true)->where('normal_balance', 'debit')
            ->whereNotIn('code', $excluded)->whereNotIn('id', $mapped)->orderBy('code')->get();
    }

    public function offsetAccounts(int $businessId): Collection
    {
        return AccountingAccount::where('business_id', $businessId)
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN code IN ('5280', '3100', '4110') THEN 0 ELSE 1 END")
            ->orderBy('code')
            ->get();
    }

    private function resolveAccountTypes(int $businessId, Collection $accounts, Collection $registered): array
    {
        $channels = DB::table('accounting_account_mappings')->where('business_id', $businessId)
            ->whereIn('mapping_key', ['payment_cash', 'payment_bank', 'payment_mobile'])->pluck('account_id', 'mapping_key');
        $types = [];
        foreach ($accounts as $account) {
            if ($account->type !== AccountType::Asset || $account->is_group) {
                continue;
            }
            $type = $registered->get($account->id)?->type;
            foreach (self::TYPES as $candidate) {
                if ((int) ($channels['payment_'.$candidate] ?? 0) === (int) $account->id) {
                    $type ??= $candidate;
                }
            }
            $cursor = $account;
            $seen = [];
            while (! $type && $cursor && ! isset($seen[$cursor->id])) {
                $seen[$cursor->id] = true;
                $type = match ($cursor->code) {
                    '1110' => 'cash', '1120' => 'bank', '1130' => 'mobile', default => null
                };
                $cursor = $accounts->get($cursor->parent_id);
            }
            if ($type) {
                $types[$account->id] = $type;
            }
        }

        return $types;
    }

    public function transfer(User $actor, array $input): AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canTransferCashBank($actor), 403);
        $businessId = (int) $actor->business_id;
        $data = Validator::make($input, [
            'from_account_id' => ['required', 'integer'],
            'to_account_id' => ['required', 'integer', 'different:from_account_id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'transfer_date' => ['required', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'to_account_id.different' => __('accounting.cash_bank_transfer_same_account'),
        ])->validate();

        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        if (! $actor->isBusinessOwner()) {
            abort_unless($branchId && in_array($branchId, $actor->assignedBranchIds(), true), 403);
        }

        $accounts = AccountingAccount::where('business_id', $businessId)->orderBy('code')->get()->keyBy('id');
        $registered = CashBankAccount::where('business_id', $businessId)->get()->keyBy('account_id');
        $types = $this->resolveAccountTypes($businessId, $accounts, $registered);

        foreach (['from_account_id', 'to_account_id'] as $field) {
            $accId = (int) $data[$field];
            $account = $accounts->get($accId);
            $meta = $registered->get($accId);
            if (! $account || ! isset($types[$accId]) || ! $account->is_active || ($meta && ! $meta->is_active)) {
                throw ValidationException::withMessages([$field => __('accounting.cash_bank_transfer_invalid_account')]);
            }
            if (! $actor->isBusinessOwner() && $meta?->branch_id && ! in_array((int) $meta->branch_id, $actor->assignedBranchIds(), true)) {
                abort(403);
            }
        }

        $fromId = (int) $data['from_account_id'];
        $toId = (int) $data['to_account_id'];
        $fromLabel = $registered->get($fromId)?->name ?? ($accounts[$fromId]->code.' '.$accounts[$fromId]->name);
        $toLabel = $registered->get($toId)?->name ?? ($accounts[$toId]->code.' '.$accounts[$toId]->name);
        $amount = round((float) $data['amount'], 2);
        $description = ! empty(trim((string) ($data['description'] ?? '')))
            ? trim((string) $data['description'])
            : __('accounting.cash_bank_transfer_default_desc', ['from' => $fromLabel, 'to' => $toLabel]);

        return app(AccountingJournalService::class)->postCashBankEntry($actor, [
            'entry_date' => $data['transfer_date'],
            'entry_type' => 'cash_transfer',
            'branch_id' => $branchId,
            'reference' => $data['reference'] ?? null,
            'description' => $description,
            'lines' => [
                [
                    'account_id' => $toId,
                    'description' => __('accounting.cash_bank_transfer_in_from', ['account' => $fromLabel]),
                    'debit' => $amount,
                    'credit' => 0,
                ],
                [
                    'account_id' => $fromId,
                    'description' => __('accounting.cash_bank_transfer_out_to', ['account' => $toLabel]),
                    'debit' => 0,
                    'credit' => $amount,
                ],
            ],
        ]);
    }

    public function reconcile(User $actor, array $input): ?AccountingJournalEntry
    {
        abort_unless(app(AccountingAccess::class)->canReconcileCashBank($actor), 403);
        $businessId = (int) $actor->business_id;
        $data = Validator::make($input, [
            'account_id' => ['required', 'integer'],
            'actual_balance' => ['required', 'numeric', 'min:-999999999999.99', 'max:999999999999.99'],
            'reconcile_date' => ['required', 'date_format:Y-m-d'],
            'offset_account_id' => ['required', 'integer', 'different:account_id'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'offset_account_id.different' => __('accounting.payables_same_debit_credit_error'),
        ])->validate();

        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        if (! $actor->isBusinessOwner()) {
            abort_unless($branchId && in_array($branchId, $actor->assignedBranchIds(), true), 403);
        }

        $accounts = AccountingAccount::where('business_id', $businessId)->orderBy('code')->get()->keyBy('id');
        $registered = CashBankAccount::where('business_id', $businessId)->get()->keyBy('account_id');
        $types = $this->resolveAccountTypes($businessId, $accounts, $registered);

        $accountId = (int) $data['account_id'];
        $account = $accounts->get($accountId);
        $meta = $registered->get($accountId);
        if (! $account || ! isset($types[$accountId]) || ! $account->is_active || ($meta && ! $meta->is_active)) {
            throw ValidationException::withMessages(['account_id' => __('accounting.cash_bank_transfer_invalid_account')]);
        }
        if (! $actor->isBusinessOwner() && $meta?->branch_id && ! in_array((int) $meta->branch_id, $actor->assignedBranchIds(), true)) {
            abort(403);
        }

        $offsetId = (int) $data['offset_account_id'];
        $offsetAccount = $accounts->get($offsetId);
        if (! $offsetAccount || $offsetAccount->is_group || ! $offsetAccount->is_active) {
            throw ValidationException::withMessages(['offset_account_id' => __('accounting.payables_invalid_selected_account')]);
        }

        $bookSums = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $businessId)
            ->where('e.status', 'posted')
            ->where('e.entry_type', '!=', 'reversal')
            ->where('l.account_id', $accountId)
            ->whereDate('e.entry_date', '<=', $data['reconcile_date'])
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId))
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('e.branch_id', $actor->assignedBranchIds()))
            ->selectRaw('COALESCE(SUM(l.debit), 0) AS debit, COALESCE(SUM(l.credit), 0) AS credit')
            ->first();

        $bookBalance = round((float) ($bookSums->debit ?? 0) - (float) ($bookSums->credit ?? 0), 2);
        $actualBalance = round((float) $data['actual_balance'], 2);
        $variance = round($actualBalance - $bookBalance, 2);

        if (abs($variance) < 0.005) {
            return null;
        }

        $accountLabel = $meta?->name ?? ($account->code.' '.$account->name);
        $description = ! empty(trim((string) ($data['description'] ?? '')))
            ? trim((string) $data['description'])
            : __('accounting.cash_bank_reconcile_default_desc', [
                'account' => $accountLabel,
                'book' => number_format($bookBalance, 2),
                'actual' => number_format($actualBalance, 2),
            ]);

        $absAmount = abs($variance);
        $lines = $variance > 0
            ? [
                ['account_id' => $accountId, 'description' => $description, 'debit' => $absAmount, 'credit' => 0],
                ['account_id' => $offsetId, 'description' => $description, 'debit' => 0, 'credit' => $absAmount],
            ]
            : [
                ['account_id' => $offsetId, 'description' => $description, 'debit' => $absAmount, 'credit' => 0],
                ['account_id' => $accountId, 'description' => $description, 'debit' => 0, 'credit' => $absAmount],
            ];

        return app(AccountingJournalService::class)->postCashBankEntry($actor, [
            'entry_date' => $data['reconcile_date'],
            'entry_type' => 'adjusting',
            'branch_id' => $branchId,
            'reference' => $data['reference'] ?? 'RECON-'.now()->format('Ymd'),
            'description' => $description,
            'lines' => $lines,
        ]);
    }

    public function save(User $actor, array $input, ?CashBankAccount $record = null): CashBankAccount
    {
        abort_unless(app(AccountingAccess::class)->canManageCashBank($actor), 403);
        if ($record) {
            abort_unless((int) $record->business_id === (int) $actor->business_id, 404);
        }

        return DB::transaction(function () use ($actor, $input, $record) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $record = $record ? CashBankAccount::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($record->id) : new CashBankAccount;
            $data = Validator::make($input, [
                'name' => ['required', 'string', 'max:150'],
                'type' => ['required', Rule::in(self::TYPES)],
                'account_id' => ['required', 'integer', Rule::unique('cash_bank_accounts')->where('business_id', $actor->business_id)->ignore($record->id)],
                'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
                'institution' => ['nullable', 'string', 'max:150'],
                'account_number' => ['nullable', 'string', 'max:100'],
                'is_active' => ['required', 'boolean'],
                'sharing_configured' => ['sometimes', 'accepted'],
                'owner_branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
                'allowed_branch_ids' => ['required_with:sharing_configured', 'array', 'min:1'],
                'allowed_branch_ids.*' => ['integer', 'distinct', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)->where('status', 'active')],
            ])->validate();
            if ($record->exists && $data['type'] !== $record->type) {
                throw ValidationException::withMessages(['type' => __('accounting.sharing_type_immutable')]);
            }
            $configureSharing = isset($data['sharing_configured']);
            abort_if(! $actor->isBusinessOwner() && ($configureSharing || array_key_exists('owner_branch_id', $input)
                || array_key_exists('allowed_branch_ids', $input)), 403);
            $ownerBranchId = ! empty($data['owner_branch_id']) ? (int) $data['owner_branch_id'] : null;
            $allowedBranches = array_map('intval', $data['allowed_branch_ids'] ?? []);
            if ($configureSharing && $data['type'] === 'cash' && ! $ownerBranchId) {
                throw ValidationException::withMessages(['owner_branch_id' => __('accounting.sharing_cash_select_owner')]);
            }
            if ($configureSharing && $data['type'] === 'cash' && $allowedBranches !== [$ownerBranchId]) {
                throw ValidationException::withMessages(['allowed_branch_ids' => __('accounting.sharing_cash_only_owner')]);
            }
            if ($configureSharing && $ownerBranchId && ! in_array($ownerBranchId, $allowedBranches, true)) {
                throw ValidationException::withMessages(['allowed_branch_ids' => __('accounting.sharing_include_owner')]);
            }
            if ($record->exists && (int) $data['account_id'] !== (int) $record->account_id) {
                throw ValidationException::withMessages(['account_id' => __('accounting.cash_bank_gl_immutable')]);
            }
            if (! $this->eligibleAccounts($actor->business_id)->contains('id', (int) $data['account_id'])) {
                // Existing registrations may retain an inactive GL account so they can be archived.
                if (! $record->exists || (int) $record->account_id !== (int) $data['account_id'] || $data['is_active']) {
                    throw ValidationException::withMessages(['account_id' => __('accounting.cash_bank_gl_required')]);
                }
            }
            $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            if (! $actor->isBusinessOwner()) {
                abort_unless($branchId && in_array($branchId, $actor->assignedBranchIds(), true), 403);
                if ($record->exists) {
                    abort_unless($record->branch_id && in_array((int) $record->branch_id, $actor->assignedBranchIds(), true), 403);
                }
                $outsideScope = DB::table('accounting_journal_lines as l')
                    ->join('accounting_journal_entries as e', fn ($join) => $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
                    ->where('l.business_id', $actor->business_id)->where('l.account_id', $data['account_id'])
                    ->where(fn ($q) => $q->whereNull('e.branch_id')->orWhereNotIn('e.branch_id', $actor->assignedBranchIds()))->exists();
                abort_if($outsideScope, 403);
            }
            $record->forceFill([
                'business_id' => $actor->business_id, 'account_id' => $data['account_id'], 'branch_id' => $branchId,
                'name' => trim($data['name']), 'type' => $data['type'], 'institution' => $data['institution'] ?? null,
                'account_number' => $data['account_number'] ?? null, 'is_active' => $data['is_active'],
                'created_by' => $record->exists ? $record->created_by : $actor->id, 'updated_by' => $actor->id,
            ])->save();

            if ($configureSharing) {
                $record->forceFill(['owner_branch_id' => $ownerBranchId, 'sharing_configured' => true])->save();
                $record->allowedBranches()->sync(collect($allowedBranches)
                    ->mapWithKeys(fn ($id) => [$id => ['business_id' => $actor->business_id]])->all());
            }

            return $record;
        });
    }

    /** Create a separate empty cash ledger; registration never creates an opening balance. */
    public function createBranchCash(User $actor, int $branchId): CashBankAccount
    {
        abort_unless($actor->isBusinessOwner() && app(AccountingAccess::class)->canManageCashBank($actor), 403);

        return DB::transaction(function () use ($actor, $branchId) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $branch = Branch::where('business_id', $actor->business_id)->where('status', 'active')->findOrFail($branchId);
            $existing = CashBankAccount::where('business_id', $actor->business_id)->where('type', 'cash')
                ->where('owner_branch_id', $branch->id)->where('sharing_configured', true)->where('is_active', true)
                ->whereHas('account', fn ($q) => $q->where('is_active', true)->where('is_group', false))
                ->whereHas('allowedBranches', fn ($q) => $q->where('branches.id', $branch->id))->first();
            if ($existing) {
                return $existing;
            }
            $code = '1110-B'.$branch->id;
            $parent = AccountingAccount::where('business_id', $actor->business_id)->where('code', '1100')
                ->where('type', AccountType::Asset->value)->where('is_group', true)->where('is_active', true)->first();
            if (! $parent || AccountingAccount::where('business_id', $actor->business_id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['branch_id' => __('accounting.sharing_cash_setup_conflict')]);
            }
            $account = new AccountingAccount;
            $account->forceFill([
                'business_id' => $actor->business_id, 'parent_id' => $parent->id, 'code' => $code,
                'name' => 'Cash — '.$branch->name, 'type' => AccountType::Asset, 'normal_balance' => 'debit',
                'is_group' => false, 'is_active' => true, 'is_system' => false,
            ])->save();

            return $this->save($actor, [
                'name' => $account->name, 'type' => 'cash', 'account_id' => $account->id, 'is_active' => true,
                'branch_id' => $branch->id, 'sharing_configured' => 1, 'owner_branch_id' => $branch->id,
                'allowed_branch_ids' => [$branch->id],
            ]);
        });
    }

    /** Read-only book balances. Metadata registration never posts or copies journal movements. */
    public function position(User $actor, array $filters = []): array
    {
        abort_unless(app(AccountingAccess::class)->canViewCashBank($actor), 403);
        $businessId = (int) $actor->business_id;
        $data = Validator::make($filters, [
            'as_of_date' => ['nullable', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'type' => ['nullable', Rule::in(self::TYPES)],
            'scope' => ['nullable', Rule::in(['all', 'company'])],
        ])->validate();
        $asOfDate = $data['as_of_date'] ?? now()->toDateString();
        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        $companyOnly = ($data['scope'] ?? 'all') === 'company';
        if (! $actor->isBusinessOwner()) {
            $ids = $actor->assignedBranchIds();
            abort_unless($ids && ! $companyOnly && (! $branchId || in_array($branchId, $ids, true)), 403);
        }
        if ($branchId && $companyOnly) {
            throw ValidationException::withMessages(['scope' => __('accounting.cash_bank_scope_conflict')]);
        }
        app(AccountingReportService::class)->reconcilePayrollJournals($businessId);
        $accounts = AccountingAccount::where('business_id', $businessId)->orderBy('code')->get()->keyBy('id');
        $registered = CashBankAccount::where('business_id', $businessId)->with(['branch', 'ownerBranch', 'allowedBranches'])->get()->keyBy('account_id');
        $types = $this->resolveAccountTypes($businessId, $accounts, $registered);
        $movements = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $businessId)->where('e.status', 'posted')->where('e.entry_type', '!=', 'reversal')->whereDate('e.entry_date', '<=', $asOfDate)
            ->whereIn('l.account_id', array_keys($types))
            ->when($branchId, fn ($q) => $q->where('e.branch_id', $branchId))
            ->when($companyOnly, fn ($q) => $q->whereNull('e.branch_id'))
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('e.branch_id', $actor->assignedBranchIds()))
            ->groupBy('l.account_id', 'e.branch_id')
            ->selectRaw('l.account_id, e.branch_id, SUM(l.debit) AS debit, SUM(l.credit) AS credit')->get();
        $totals = array_fill_keys(self::TYPES, 0.0);
        $rows = collect();
        $transferAccounts = collect();
        foreach ($types as $accountId => $type) {
            $metadata = $registered->get($accountId);
            $ownedByOtherBranch = ! $actor->isBusinessOwner() && $metadata?->branch_id && ! in_array((int) $metadata->branch_id, $actor->assignedBranchIds(), true);
            // Staff may see shared accounts used by their branch, but not another branch's registrations.
            if ($ownedByOtherBranch) {
                $metadata = null; // Retain this branch's ledger movement without exposing another branch's bank details.
            }
            $items = $movements->where('account_id', $accountId);
            $debit = round((float) $items->sum('debit'), 2);
            $credit = round((float) $items->sum('credit'), 2);
            $balance = round($debit - $credit, 2);
            $rowObj = (object) ['account' => $accounts[$accountId], 'metadata' => $metadata, 'type' => $type,
                'name' => $metadata?->name ?? $accounts[$accountId]->name, 'debit' => $debit, 'credit' => $credit, 'balance' => $balance];
            if (! $ownedByOtherBranch && $accounts[$accountId]->is_active && (! $metadata || $metadata->is_active)) {
                $transferAccounts->push($rowObj);
            }
            if (! empty($data['type']) && $data['type'] !== $type) {
                continue;
            }
            $totals[$type] = round($totals[$type] + $balance, 2);
            $rows->push($rowObj);
        }
        $included = $rows->pluck('account.id')->all();
        $branches = $this->branches($actor)->keyBy('id');
        $branchRows = collect();
        foreach ($movements->whereIn('account_id', $included)->groupBy(fn ($m) => $m->branch_id ?? 'company') as $id => $items) {
            $values = array_fill_keys(self::TYPES, 0.0);
            foreach ($items as $item) {
                $type = $types[$item->account_id];
                $values[$type] = round($values[$type] + (float) $item->debit - (float) $item->credit, 2);
            }
            $branchRows->push((object) ['branch_id' => $id === 'company' ? null : (int) $id,
                'name' => $id === 'company' ? __('accounting.cash_bank_company_unallocated') : ($branches->get($id)?->name ?? __('accounting.branch').' #'.$id),
                'values' => $values, 'total' => round(array_sum($values), 2)]);
        }

        $movementQuery = AccountingJournalEntry::where('business_id', $businessId)
                ->where('status', 'posted')
                ->whereIn('entry_type', ['cash_transfer', 'adjusting'])
                ->whereDate('entry_date', '<=', $asOfDate)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->when($companyOnly, fn ($q) => $q->whereNull('branch_id'))
                ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $actor->assignedBranchIds()))
                ->whereHas('lines', fn ($q) => $q->whereIn('account_id', array_keys($types)))
                ->with(['lines.account', 'branch', 'creator'])
                ->orderByDesc('entry_date')
                ->orderByDesc('id');

        $recentMovements = (clone $movementQuery)->limit(10)->get();
        $transfers = (clone $movementQuery)->where('entry_type', 'cash_transfer')
            ->paginate(15, ['*'], 'transfers_page')->withQueryString();

        return ['rows' => $rows, 'totals' => $totals, 'totalPosition' => round(array_sum($totals), 2),
            'branchRows' => $branchRows, 'branches' => $branches->values(), 'asOfDate' => $asOfDate,
            'branchId' => $branchId, 'selectedType' => $data['type'] ?? '', 'companyOnly' => $companyOnly,
            'transferAccounts' => $transferAccounts, 'offsetAccounts' => $this->offsetAccounts($businessId),
            'recentMovements' => $recentMovements, 'transfers' => $transfers];
    }
}
