<?php

namespace App\Services\StockFlowKP;

use App\Models\Sale;
use App\Models\User;
use App\Services\Tenant\Accounting\SaleJournalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleEditingService
{
    public function authorize(User $actor, Sale $sale): void
    {
        abort_unless($actor->isBusinessOwner() || $actor->hasPermission('edit_sales') || $actor->hasPermission('manage_sales'), 403);
        abort_unless((int) $sale->business_id === (int) $actor->business_id, 404);
        abort_unless($actor->isBusinessOwner() || in_array((int) $sale->branch_id, $actor->assignedBranchIds(), true), 404);
        abort_if($actor->isSeller() && (int) $sale->created_by !== (int) $actor->id, 404);
    }

    public function version(Sale $sale): string
    {
        return hash('sha256', json_encode($sale->only(['updated_at', 'sale_date', 'customer_id', 'subtotal', 'discount',
            'tax', 'additional_charges', 'round_off', 'total', 'paid_amount', 'due_amount', 'note', 'payment_status', 'sale_status'])));
    }

    public function update(User $actor, Sale $sale, array $input): Sale
    {
        $this->authorize($actor, $sale);

        return DB::transaction(function () use ($actor, $sale, $input) {
            $journals = app(SaleJournalService::class);
            $journals->lockBusiness($actor);
            $sale = Sale::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($sale->id);
            $this->authorize($actor, $sale);
            $data = Validator::make($input, [
                'version' => ['required', 'string', 'size:64'],
                'sale_date' => ['required', 'date_format:Y-m-d'],
                'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('business_id', $actor->business_id)],
                'discount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
                'tax' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
                'additional_charges' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
                'round_off' => ['required', 'numeric', 'decimal:0,2', 'between:-999999999999.99,999999999999.99'],
                'note' => ['nullable', 'string', 'max:5000'],
                'record_refund' => ['nullable', 'boolean'],
                'refund_method' => ['nullable', Rule::in(['cash', 'bank_transfer', 'mobile_money'])],
            ])->validate();
            if (! hash_equals($this->version($sale), $data['version'])) {
                throw ValidationException::withMessages(['version' => __('messages.sale_edit_stale')]);
            }
            if ($sale->returns()->exists() || $sale->payment_status === 'returned'
                || ! in_array($sale->sale_status, [null, 'completed', 'proforma'], true)) {
                throw ValidationException::withMessages(['sale' => __('messages.sale_edit_returns_blocked')]);
            }
            $subtotal = (int) round((float) $sale->subtotal * 100);
            $discount = (int) round((float) $data['discount'] * 100);
            $total = $subtotal - $discount + (int) round((float) $data['tax'] * 100)
                + (int) round((float) $data['additional_charges'] * 100) + (int) round((float) $data['round_off'] * 100);
            if ($discount > $subtotal || $total < 0) {
                throw ValidationException::withMessages(['discount' => __('messages.sale_edit_invalid_total')]);
            }
            $paid = (int) round((float) $sale->paid_amount * 100);
            $refund = max(0, $paid - $total);
            if ($total < $paid) {
                if (empty($data['record_refund']) || empty($data['refund_method'])) {
                    throw ValidationException::withMessages(['record_refund' => __('messages.sale_edit_refund_required')]);
                }
                $paid -= $refund;
            }
            $oldTotal = (float) $sale->total;
            $refundMethod = $data['refund_method'] ?? null;
            unset($data['version'], $data['record_refund'], $data['refund_method']);
            $proforma = $sale->sale_status === 'proforma' || $sale->payment_status === 'proforma';
            $sale->fill($data + [
                'total' => number_format($total / 100, 2, '.', ''),
                'paid_amount' => number_format($paid / 100, 2, '.', ''),
                'due_amount' => number_format(($total - $paid) / 100, 2, '.', ''),
                'payment_status' => $proforma ? 'proforma' : ($total === $paid ? 'paid' : ($paid > 0 ? 'partial' : 'due')),
            ])->save();
            $payment = null;
            if ($refund > 0) {
                $payment = $sale->payments()->create([
                    'business_id' => $sale->business_id, 'branch_id' => $sale->branch_id,
                    'method' => $refundMethod, 'amount' => number_format(-$refund / 100, 2, '.', ''),
                    'paid_at' => now(), 'reference' => 'EDIT-REFUND-'.$sale->sale_no,
                    'note' => __('messages.sale_edit_refund_note', ['no' => $sale->sale_no]), 'received_by' => $actor->id,
                ]);
            }
            if (! $proforma && (int) round($oldTotal * 100) !== $total) {
                $journals->edited($actor, $sale, $oldTotal);
                if ($payment) {
                    $journals->refund($actor, $sale, $payment);
                }
            }

            return $sale->fresh();
        });
    }
}
