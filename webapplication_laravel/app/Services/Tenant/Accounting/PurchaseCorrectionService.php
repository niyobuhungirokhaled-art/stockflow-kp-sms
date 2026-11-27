<?php

namespace App\Services\Tenant\Accounting;

use App\Models\{AccountingJournalEntry, Payment, Purchase, User};
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\ValidationException;

class PurchaseCorrectionService
{
    private function authorize(User $actor, Purchase $purchase, bool $finance): void
    {
        abort_unless((int) $actor->business_id === (int) $purchase->business_id, 404);
        abort_unless($finance ? app(AccountingAccess::class)->canManagePayables($actor)
            : ($actor->isBusinessOwner() || $actor->hasPermission('manage_purchases')), 403);
        abort_unless($actor->isBusinessOwner() || in_array((int) $purchase->branch_id, $actor->assignedBranchIds(), true), 403);
    }

    public function reversePayment(User $actor, Purchase $purchase, Payment $payment, array $input): Payment
    {
        $this->authorize($actor, $purchase, true);
        $data = Validator::make($input, [
            'reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
            'reversal_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$payment->paid_at->toDateString(), 'before_or_equal:'.now()->toDateString()],
        ])->validate();

        return DB::transaction(function () use ($actor, $purchase, $payment, $data) {
            $posting = app(PurchaseJournalService::class);
            $posting->lockBusiness($actor);
            $purchase = Purchase::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($purchase->id);
            $payment = $purchase->payments()->where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($payment->id);
            if ($purchase->hasSoldItems()) {
                throw ValidationException::withMessages(['payment' => __('accounting.purchase_reverse_sold_stock_blocked')]);
            }
            if ((float) $payment->amount <= 0 || $payment->reversal_of_payment_id !== null || $payment->reversal()->exists()) {
                throw ValidationException::withMessages(['payment' => __('accounting.purchase_payment_already_reversed')]);
            }
            $main = AccountingJournalEntry::where('business_id', $actor->business_id)
                ->where('sync_key', 'payables:payment:'.$payment->id)->first();
            if (! $main && ! $posting->payment($actor, $purchase, $payment)) {
                throw ValidationException::withMessages(['payment' => __('accounting.purchase_payment_post_first')]);
            }
            $paid = round((float) $purchase->paid_amount - (float) $payment->amount, 2);
            if ($paid < 0) {
                throw ValidationException::withMessages(['payment' => __('accounting.purchase_payment_balance_mismatch')]);
            }
            $reversal = $purchase->payments()->create([
                'business_id' => $purchase->business_id, 'branch_id' => $purchase->branch_id,
                'method' => $payment->method, 'amount' => -(float) $payment->amount,
                'paid_at' => \Carbon\CarbonImmutable::parse($data['reversal_date'])->setTimeFromTimeString(now()->format('H:i:s')), 'reference' => $payment->reference,
                'note' => __('accounting.purchase_payment_reversal_note', ['id' => $payment->id]).' — '.trim($data['reason']),
                'received_by' => $actor->id, 'reversal_of_payment_id' => $payment->id,
                'funding_scope' => $payment->funding_scope, 'funding_account_id' => $payment->funding_account_id,
                'funding_branch_id' => $payment->funding_branch_id,
            ]);
            $journals = app(AccountingJournalService::class);
            foreach (['payment', 'allocation', 'funding'] as $kind) {
                $entry = AccountingJournalEntry::where('business_id', $actor->business_id)
                    ->where('sync_key', 'payables:'.$kind.':'.$payment->id)->first();
                if ($entry) {
                    $undo = $journals->reversePurchasePayment($actor, $entry->id, $data, $payment);
                    $undo->forceFill(['sync_key' => 'payables:'.$kind.':'.$reversal->id])->save();
                }
            }
            $purchase->update(['paid_amount' => $paid, 'due_amount' => max(0, round((float) $purchase->total - $paid, 2)),
                'status' => $paid <= 0 ? 'unpaid' : ($paid >= (float) $purchase->total ? 'paid' : 'partial')]);

            return $reversal;
        });
    }

    public function discount(User $actor, Purchase $purchase, array $input): Purchase
    {
        abort_unless($actor->isBusinessOwner() || $actor->hasPermission('manage_purchases'), 403);
        $posting = app(PurchaseJournalService::class);
        $finance = $posting->enabled($actor);
        $this->authorize($actor, $purchase, $finance);
        $data = Validator::make($input, [
            'discount' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'expected_discount' => ['required', 'numeric'], 'expected_total' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
            'entry_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$purchase->purchase_date->toDateString(), 'before_or_equal:'.now()->toDateString()],
        ])->validate();

        return DB::transaction(function () use ($actor, $purchase, $posting, $finance, $data) {
            $posting->lockBusiness($actor);
            $purchase = Purchase::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($purchase->id);
            abort_unless($purchase->store_status === 'active', 422);
            if (abs((float) $purchase->discount - (float) $data['expected_discount']) > 0.005
                || abs((float) $purchase->total - (float) $data['expected_total']) > 0.005) {
                throw ValidationException::withMessages(['discount' => __('accounting.purchase_discount_stale')]);
            }
            $discount = round((float) $data['discount'], 2);
            if ($discount > (float) $purchase->subtotal) {
                throw ValidationException::withMessages(['discount' => __('accounting.purchase_discount_exceeds_subtotal')]);
            }
            if ($discount === round((float) $purchase->discount, 2)) {
                return $purchase;
            }
            $base = (float) $purchase->subtotal - (float) $purchase->discount;
            $savedRate = DB::table('purchase_discount_adjustments')->where('business_id', $actor->business_id)
                ->where('purchase_id', $purchase->id)->orderByDesc('id')->value('tax_rate');
            $rate = $savedRate !== null ? (float) $savedRate : ($base > 0 ? (float) $purchase->tax / $base : 0);
            $tax = round(((float) $purchase->subtotal - $discount) * $rate, 2);
            $total = round((float) $purchase->subtotal - $discount + $tax, 2);
            if ($total < round((float) $purchase->paid_amount, 2)) {
                throw ValidationException::withMessages(['discount' => __('accounting.purchase_discount_reverse_first')]);
            }
            $receipt = $finance ? $posting->receipt($actor, $purchase) : null;
            $change = round($total - (float) $purchase->total, 2);
            $id = DB::table('purchase_discount_adjustments')->insertGetId([
                'business_id' => $actor->business_id, 'purchase_id' => $purchase->id, 'created_by' => $actor->id,
                'old_discount' => $purchase->discount, 'new_discount' => $discount,
                'old_total' => $purchase->total, 'new_total' => $total, 'tax_rate' => $rate,
                'reason' => trim($data['reason']), 'entry_date' => $data['entry_date'], 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($finance && $change != 0) {
                $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($actor->business_id, $purchase->branch_id);
                $inventory = $receipt?->sync_key === 'payables:purchase:'.$purchase->id
                    ? $receipt->lines()->where('debit', '>', 0)->value('account_id') : ($mapped['inventory_asset']?->id ?? null);
                $payable = $receipt?->sync_key === 'payables:purchase:'.$purchase->id
                    ? $receipt->lines()->where('credit', '>', 0)->value('account_id') : ($mapped['accounts_payable']?->id ?? null);
                if (! $inventory || ! $payable) {
                    throw ValidationException::withMessages(['discount' => __('accounting.posting_account_required')]);
                }
                app(AccountingJournalService::class)->postAutomaticSource($actor, [
                    'sync_key' => 'payables:discount:'.$id, 'branch_id' => $purchase->branch_id,
                    'entry_date' => $data['entry_date'], 'reference' => $purchase->purchase_no,
                    'description' => __('accounting.purchase_discount_journal', ['no' => $purchase->purchase_no]).' — '.trim($data['reason']),
                    'lines' => [
                        ['account_id' => $inventory, 'debit' => max(0, $change), 'credit' => max(0, -$change)],
                        ['account_id' => $payable, 'debit' => max(0, -$change), 'credit' => max(0, $change)],
                    ],
                ]);
            }
            $paid = (float) $purchase->paid_amount;
            $purchase->update(['discount' => $discount, 'tax' => $tax, 'total' => $total,
                'due_amount' => round($total - $paid, 2),
                'status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')]);

            return $purchase;
        });
    }
}
