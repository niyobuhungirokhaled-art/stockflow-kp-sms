<?php

namespace App\Services\Tenant\Accounting;

use App\Models\{AccountingJournalEntry, AccountingPeriod, Business, Payment, Sale, User};
use App\Services\StockFlowKP\SaleService;
use App\Services\Tenant\Sales\CustomerDueInvoice;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\{Rule, ValidationException};

class SalesReceivablePaymentService
{
    public function authorize(User $actor, Sale $sale): void
    {
        abort_unless(app(AccountingAccess::class)->canManageReceivables($actor), 403);
        abort_unless((int) $sale->business_id === (int) $actor->business_id, 404);
        app(AccountingBranchScope::class)->authorize($actor, (int) $sale->branch_id);
        abort_if($actor->isSeller() && (int) $sale->created_by !== (int) $actor->id, 403);
    }

    public function receive(User $actor, Sale $sale, array $input): Payment
    {
        $this->authorize($actor, $sale);
        $data = Validator::make($input, [
            'token' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'method' => ['required', Rule::in(['cash', 'bank', 'mobile_money', 'cheque'])],
            'paid_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$sale->sale_date->toDateString(), 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();
        return DB::transaction(function () use ($actor, $sale, $data) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $sale = Sale::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($sale->id);
            $reference = 'AR-SALE-'.$data['token'];
            $existing = $sale->payments()->where('business_id', $actor->business_id)->where('reference', $reference)->first();
            if ($existing) {
                if ((int) round((float) $existing->amount * 100) !== (int) round((float) $data['amount'] * 100)
                    || $existing->method !== $data['method'] || $existing->paid_at->toDateString() !== $data['paid_at']) {
                    throw ValidationException::withMessages(['token' => __('accounting.debtor_retry_changed')]);
                }
                return $existing;
            }
            abort_unless(app(CustomerDueInvoice::class)->scope(Sale::query(), $actor)->whereKey($sale->id)->exists(), 422);
            $individual = AccountingJournalEntry::where('business_id', $actor->business_id)->where('sync_key', 'sales:sale:'.$sale->id)->first();
            if ($individual && $individual->status !== 'posted') {
                throw ValidationException::withMessages(['amount' => __('receivables.missing_ledger')]);
            }
            $journals = app(AccountingJournalService::class);
            $period = $journals->resolveOrCreateOpenPeriodForDate($actor->business_id, $data['paid_at'], $actor->id);
            $summary = null;
            if (! $individual) {
                $salePeriod = AccountingPeriod::where('business_id', $actor->business_id)->whereDate('starts_on', '<=', $sale->sale_date)
                    ->whereDate('ends_on', '>=', $sale->sale_date)->first();
                $summary = AccountingJournalEntry::where('business_id', $actor->business_id)
                    ->where('sync_key', 'sync:sales:period:'.$salePeriod?->id.':branch:'.$sale->branch_id)->where('status', 'posted')->first();
                if (! $summary) {
                    throw ValidationException::withMessages(['amount' => __('receivables.missing_ledger')]);
                }
            }
            $payment = app(SaleService::class)->recordPayment($sale, $data + ['reference' => $reference]);
            if ($summary) {
                // Adjust the existing sales summary on the receipt date. Later syncs see the same
                // effective paid/due amounts, so they cannot post this receipt a second time.
                $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $sale->branch_id);
                $ar = $mapped['accounts_receivable'] ?? null;
                $channel = app(AccountingMappingService::class)->classifyPaymentMethod($data['method']);
                $cash = $mapped['payment_'.$channel] ?? null;
                $net = $journals->effectiveSourceLines($summary);
                $amount = (int) round((float) $payment->amount * 100);
                if (! $ar || ! $cash || $ar->id === $cash->id || ($net[$ar->id] ?? 0) < $amount) {
                    throw ValidationException::withMessages(['amount' => __('receivables.missing_ledger')]);
                }
                $net[$ar->id] -= $amount;
                $net[$cash->id] = ($net[$cash->id] ?? 0) + $amount;
                $target = [];
                foreach ($net as $id => $value) if ($value !== 0) {
                    $target[] = ['account_id' => $id, 'debit' => max(0, $value) / 100, 'credit' => max(0, -$value) / 100];
                }
                $journals->syncSummary($actor->business_id, $sale->branch_id, $period, $data['paid_at'], $summary->sync_key,
                    $sale->sale_no, 'Customer receipt for '.$sale->sale_no.' · '.$reference, $actor->id, $target);
            }
            return $payment;
        });
    }
}
