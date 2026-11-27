<?php

namespace App\Services\Tenant\Accounting;

use App\Models\AccountingReceivable;
use App\Models\AccountingReceivableHistoricalPayment;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class HistoricalReceivablePaymentService
{
    public function record(User $actor, AccountingReceivable $receivable, array $input): AccountingReceivableHistoricalPayment
    {
        abort_unless(app(AccountingAccess::class)->canManageReceivables($actor), 403);
        app(ManualReceivableService::class)->authorize($actor, $receivable);
        $data = Validator::make(['historical' => $input], [
            'historical.token' => ['required', 'uuid'],
            'historical.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'historical.paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today',
                'before_or_equal:'.$receivable->entry_date->toDateString()],
            'historical.reference' => ['nullable', 'string', 'max:120'],
            'historical.received_by' => ['nullable', 'string', 'max:150'],
            'historical.payment_method' => ['nullable', 'string', 'max:120'],
            'historical.note' => ['nullable', 'string', 'max:600'],
        ])->validate()['historical'];

        // These are supporting records for the opening balance, never ledger transactions.
        return DB::transaction(function () use ($actor, $receivable, $data) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $debt = AccountingReceivable::where('business_id', $actor->business_id)->whereKey($receivable->id)->lockForUpdate()->firstOrFail();
            if ($debt->payments()->where('token', $data['token'])->exists()) {
                throw ValidationException::withMessages(['historical.token' => __('receivables.payment_mode_retry_changed')]);
            }
            $existing = $debt->historicalPayments()->where('token', $data['token'])->first();
            if ($existing) {
                foreach (['amount', 'paid_on', 'reference', 'received_by', 'payment_method', 'note'] as $field) {
                    $saved = $field === 'paid_on' ? $existing->paid_on->toDateString() : $existing->{$field};
                    $submitted = $data[$field] ?? null;
                    $same = $field === 'amount'
                        ? (int) round((float) $saved * 100) === (int) round((float) $submitted * 100)
                        : (string) $saved === (string) $submitted;
                    if (! $same) {
                        throw ValidationException::withMessages(['historical.token' => __('accounting.debtor_retry_changed')]);
                    }
                }

                return $existing;
            }
            $limit = $debt->historical_paid_amount !== null ? (int) round((float) $debt->historical_paid_amount * 100)
                : ($debt->original_amount !== null ? (int) round((float) $debt->original_amount * 100) - (int) round((float) $debt->amount * 100) : null);
            $itemized = (int) round((float) $debt->historicalPayments()->sum('amount') * 100);
            if ($limit !== null && $itemized + (int) round((float) $data['amount'] * 100) > $limit) {
                throw ValidationException::withMessages(['historical.amount' => __('receivables.history_payment_exceeds_total')]);
            }

            return $debt->historicalPayments()->create($data + ['created_by' => $actor->id]);
        });
    }
}
