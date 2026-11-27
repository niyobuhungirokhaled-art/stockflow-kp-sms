<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingReceivable;
use App\Models\AccountingReceivablePayment;
use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManualReceivableService
{
    public function branches(User $actor)
    {
        return Branch::withoutGlobalScope('manager_branches')->where('business_id', $actor->business_id)
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('id', $actor->assignedBranchIds()))
            ->orderBy('name')->get();
    }

    public function authorize(User $actor, AccountingReceivable $receivable): void
    {
        abort_unless(app(AccountingAccess::class)->canViewReceivables($actor), 403);
        abort_unless((int) $receivable->business_id === (int) $actor->business_id, 404);
        app(AccountingBranchScope::class)->authorize($actor, (int) $receivable->branch_id);
    }

    public function receivingAccounts(User $actor, int $branchId)
    {
        return app(BranchFundingService::class)->availablePurchaseAccounts($actor)
            ->filter(fn ($account) => in_array($branchId, $account->allowed_branch_ids, true)
                && (! $account->sharing_configured || $account->funding_owner_branch_id === null
                    || (int) $account->funding_owner_branch_id === $branchId))->values();
    }

    public function record(User $actor, array $input): AccountingReceivable
    {
        abort_unless(app(AccountingAccess::class)->canManageReceivables($actor), 403);
        // Accept grouped amounts from the form, including when JavaScript is unavailable.
        $normalize = static function ($value) {
            return is_string($value) && preg_match('/^\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?$/D', $value)
                ? str_replace(',', '', $value) : $value;
        };
        foreach (['amount', 'original_amount', 'historical_paid_amount', 'installment_amount'] as $field) {
            if (array_key_exists($field, $input)) $input[$field] = $normalize($input[$field]);
        }
        if (isset($input['payment_schedule']) && is_array($input['payment_schedule'])) {
            foreach ($input['payment_schedule'] as &$stage) {
                if (is_array($stage) && array_key_exists('amount', $stage)) $stage['amount'] = $normalize($stage['amount']);
            }
            unset($stage);
        }
        $data = Validator::make($input, [
            'token' => ['required', 'uuid'],
            'debtor_name' => ['required', 'string', 'max:150'],
            'affects_accounting' => ['sometimes', 'required', 'boolean'],
            'phone' => ['nullable', 'string', 'max:40'],
            'contract_number' => ['nullable', 'string', 'max:120'],
            'debtor_address' => ['nullable', 'string', 'max:255'],
            'historical_invoice_number' => ['nullable', 'string', 'max:120'],
            'contract_date' => ['nullable', 'date_format:Y-m-d', Rule::when(empty($input['payment_schedule']), 'before_or_equal:entry_date')],
            'payment_schedule' => ['nullable', 'array', 'max:60'],
            'payment_schedule.*' => ['required', 'array:label,amount,due_date'],
            'payment_schedule.*.label' => ['nullable', 'string', 'max:120'],
            'payment_schedule.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'payment_schedule.*.due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:entry_date'],
            'original_amount' => ['nullable', 'numeric', 'gte:amount', 'max:9999999999.99', 'decimal:0,2'],
            'historical_paid_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'debt_description' => ['nullable', 'string', 'max:600'],
            'installment_amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'payment_frequency' => ['nullable', 'string', 'max:120'],
            'payment_terms' => ['nullable', 'string', 'max:2000'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $actor->business_id)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'entry_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:entry_date'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:600'],
        ])->validate();
        $data['affects_accounting'] = (bool) ($data['affects_accounting'] ?? true);
        app(AccountingBranchScope::class)->authorize($actor, (int) $data['branch_id']);
        $data['debtor_name'] = trim($data['debtor_name']);
        if ($data['debtor_name'] === '') {
            throw ValidationException::withMessages(['debtor_name' => __('validation.required', ['attribute' => __('accounting.debtor_name')])]);
        }

        if (isset($data['original_amount'], $data['historical_paid_amount'])
            && (int) round((float) $data['original_amount'] * 100) - (int) round((float) $data['historical_paid_amount'] * 100)
                !== (int) round((float) $data['amount'] * 100)) {
            throw ValidationException::withMessages(['historical_paid_amount' => __('receivables.history_mismatch')]);
        }
        $schedule = [];
        $previousDate = null;
        foreach ($data['payment_schedule'] ?? [] as $index => $stage) {
            if (($previousDate && $stage['due_date'] < $previousDate)
                || (! empty($data['contract_date']) && $stage['due_date'] < $data['contract_date'])) {
                throw ValidationException::withMessages(['payment_schedule.'.$index.'.due_date' => __('receivables.schedule_date_order')]);
            }
            $schedule[] = ['label' => trim($stage['label'] ?? '') ?: null,
                'amount' => number_format((float) $stage['amount'], 2, '.', ''), 'due_date' => $stage['due_date']];
            $previousDate = $stage['due_date'];
        }
        if ($schedule && array_sum(array_map(fn ($stage) => (int) round((float) $stage['amount'] * 100), $schedule)) !== (int) round((float) $data['amount'] * 100)) {
            throw ValidationException::withMessages(['payment_schedule' => __('receivables.schedule_total_mismatch')]);
        }
        $data['payment_schedule'] = $schedule ?: null;
        $uploads = $data['attachments'] ?? [];
        unset($data['attachments']);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $data, $uploads, &$storedPaths) {
                Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
                $existing = AccountingReceivable::where('business_id', $actor->business_id)->where('token', $data['token'])->first();
                if ($existing) {
                    $this->sameRequest($existing, $data);
                    $submittedFiles = array_map(fn ($file) => [
                        'name' => $file->getClientOriginalName(), 'sha256' => hash_file('sha256', $file->getRealPath()),
                    ], $uploads);
                    $savedFiles = array_map(fn ($file) => ['name' => $file['original_name'] ?? $file['name'], 'sha256' => $file['sha256']], $existing->attachments ?? []);
                    if ($submittedFiles !== $savedFiles) {
                        throw ValidationException::withMessages(['token' => __('accounting.debtor_retry_changed')]);
                    }

                    return $existing;
                }
                $receivable = null;
                $entry = null;
                if ($data['affects_accounting']) {
                    app(ChartOfAccountsService::class)->initialize((int) $actor->business_id);
                    $receivable = app(AccountingMappingService::class)->resolveMappedAccounts((int) $actor->business_id)['accounts_receivable'] ?? null;
                    $capital = AccountingAccount::where('business_id', $actor->business_id)->where('code', '3100')->first();
                    if (! $receivable || $receivable->type !== AccountType::Asset || $receivable->normal_balance !== 'debit'
                        || ! $receivable->is_active || $receivable->is_group || ! $capital || $capital->type !== AccountType::Equity
                        || $capital->normal_balance !== 'credit' || ! $capital->is_active || $capital->is_group) {
                        throw ValidationException::withMessages(['amount' => __('accounting.debtor_accounts_invalid')]);
                    }
                    $journals = app(AccountingJournalService::class);
                    $journals->resolveOrCreateOpenPeriodForDate((int) $actor->business_id, $data['entry_date'], $actor->id);
                    // Historical debt increases receivables and opening equity, without creating a sale or revenue.
                    $entry = $journals->createReceivableEntry($actor, [
                        'entry_date' => $data['entry_date'], 'entry_type' => 'manual', 'branch_id' => $data['branch_id'],
                        'reference' => $data['reference'] ?? null,
                        'description' => __('accounting.debtor_opening_journal', ['name' => $data['debtor_name']]),
                        'lines' => [
                            ['account_id' => $receivable->id, 'debit' => $data['amount'], 'credit' => 0],
                            ['account_id' => $capital->id, 'debit' => 0, 'credit' => $data['amount']],
                        ],
                    ]);
                    $entry->forceFill(['sync_key' => 'manual-receivables:debt:'.$data['token']])->save();

                }

                $attachments = [];
                foreach ($uploads as $file) {
                    $document = app(ReceivableDocumentStorage::class)->store($file, (int) $actor->business_id);
                    $storedPaths[] = $document['path'];
                    $attachments[] = $document;
                }
                return AccountingReceivable::create($data + [
                    'attachments' => $attachments ?: null,
                    'business_id' => $actor->business_id, 'created_by' => $actor->id,
                    'receivable_account_id' => $receivable?->id, 'journal_entry_id' => $entry?->id,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPaths);
            throw $e;
        }
    }

    public function receive(User $actor, AccountingReceivable $receivable, array $input): AccountingReceivablePayment
    {
        abort_unless(app(AccountingAccess::class)->canManageReceivables($actor), 403);
        $this->authorize($actor, $receivable);
        if (! $receivable->journal_entry_id || ! $receivable->receivable_account_id) {
            throw ValidationException::withMessages(['affects_accounting' => __('receivables.unposted_debt_payment')]);
        }
        $data = Validator::make($input, [
            'token' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$receivable->entry_date->toDateString(), 'before_or_equal:today'],
            'receiving_account_id' => ['required', 'integer'],
            'reference' => ['nullable', 'string', 'max:120'],
        ])->validate();

        return DB::transaction(function () use ($actor, $receivable, $data) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $debt = AccountingReceivable::where('business_id', $actor->business_id)->whereKey($receivable->id)->lockForUpdate()->firstOrFail();
            $existing = AccountingReceivablePayment::where('token', $data['token'])->first();
            if ($existing) {
                if ((int) $existing->receivable_id !== (int) $debt->id) {
                    throw ValidationException::withMessages(['token' => __('accounting.debtor_retry_changed')]);
                }
                $this->sameRequest($existing, $data);

                return $existing;
            }
            if ((int) round((float) $data['amount'] * 100) > (int) round((float) $debt->outstanding * 100)) {
                throw ValidationException::withMessages(['amount' => __('accounting.debtor_overpayment')]);
            }
            $account = $this->receivingAccounts($actor, (int) $debt->branch_id)->firstWhere('id', (int) $data['receiving_account_id']);
            if (! $account || (int) $account->id === (int) $debt->receivable_account_id) {
                throw ValidationException::withMessages(['receiving_account_id' => __('accounting.receivable_account_unavailable')]);
            }
            $journals = app(AccountingJournalService::class);
            $journals->resolveOrCreateOpenPeriodForDate((int) $actor->business_id, $data['paid_on'], $actor->id);
            $entry = $journals->createReceivableEntry($actor, [
                'entry_date' => $data['paid_on'], 'entry_type' => 'manual', 'branch_id' => $debt->branch_id,
                'reference' => $data['reference'] ?? null,
                'description' => __('accounting.debtor_receipt_journal', ['name' => $debt->debtor_name, 'id' => $debt->id]),
                'lines' => [
                    ['account_id' => $account->id, 'debit' => $data['amount'], 'credit' => 0],
                    ['account_id' => $debt->receivable_account_id, 'debit' => 0, 'credit' => $data['amount']],
                ],
            ]);
            $entry->forceFill(['sync_key' => 'manual-receivables:payment:'.$data['token']])->save();

            return AccountingReceivablePayment::create($data + [
                'receivable_id' => $debt->id, 'journal_entry_id' => $entry->id, 'created_by' => $actor->id,
            ]);
        });
    }

    private function sameRequest($record, array $data): void
    {
        foreach ($data as $field => $value) {
            $saved = $record->getRawOriginal($field);
            if (in_array($field, ['entry_date', 'due_date', 'paid_on', 'contract_date'], true) && $record->{$field}) {
                $saved = $record->{$field}->toDateString();
            }
            if ($field === 'payment_schedule') {
                if ($record->payment_schedule !== $value) {
                    throw ValidationException::withMessages(['token' => __('accounting.debtor_retry_changed')]);
                }
                continue;
            }
            $matches = in_array($field, ['amount', 'original_amount', 'historical_paid_amount', 'installment_amount'], true) && $saved !== null && $value !== null
                ? (int) round((float) $saved * 100) === (int) round((float) $value * 100)
                : (string) $saved === (string) $value;
            if ($field === 'affects_accounting') {
                $matches = (bool) $saved === (bool) $value;
            }
            if (! $matches) {
                throw ValidationException::withMessages(['token' => __('accounting.debtor_retry_changed')]);
            }
        }
    }
}
