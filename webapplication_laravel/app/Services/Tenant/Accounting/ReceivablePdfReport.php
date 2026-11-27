<?php

namespace App\Services\Tenant\Accounting;

use App\Models\AccountingReceivable;
use App\Models\Sale;

class ReceivablePdfReport
{
    public function manual(AccountingReceivable $debt): array
    {
        $debt->load('branch', 'creator', 'payments.receivingAccount', 'payments.creator', 'historicalPayments.creator');
        $details = [
            'accounting.debtor_phone' => $debt->phone,
            'accounting.branch' => $debt->branch?->name,
            'accounting.entry_date' => $debt->entry_date->toDateString(),
            'accounting.debtor_due' => $debt->due_date?->toDateString(),
            'receivables.registered_by' => $debt->creator?->name,
            'receivables.affects_accounting' => __($debt->affects_accounting ? 'receivables.create_accounting_yes' : 'receivables.create_accounting_no'),
            'receivables.contract_number' => $debt->contract_number,
            'receivables.contract_date' => $debt->contract_date?->toDateString(),
            'receivables.debtor_address' => $debt->debtor_address,
            'accounting.reference' => $debt->reference,
            'receivables.historical_invoice_number' => $debt->historical_invoice_number,
            'receivables.debt_description' => $debt->debt_description,
            'receivables.original_amount' => $debt->original_amount,
            'receivables.historical_paid_amount' => $debt->historical_paid_amount,
            'receivables.installment_amount' => $debt->installment_amount,
            'receivables.payment_frequency' => $debt->payment_frequency,
            'receivables.payment_terms' => $debt->payment_terms,
            'receivables.contact_name' => $debt->contact_name,
            'receivables.contact_phone' => $debt->contact_phone,
            'accounting.debtor_note' => $debt->note,
        ];

        return [
            'amountLabel' => 'receivables.opening_balance', 'reference' => 'REC-'.$debt->id, 'customerName' => $debt->debtor_name,
            'details' => collect($details)->filter(fn ($value) => filled($value))->all(),
            'totals' => ['debtor_amount' => $debt->amount, 'debtor_paid' => $debt->payments->sum('amount'), 'debtor_outstanding' => $debt->outstanding],
            'payments' => $debt->payments->map(fn ($p) => [
                'date' => $p->paid_on->toDateString(), 'account' => $p->receivingAccount?->name,
                'reference' => $p->reference, 'creator' => $p->creator?->name,
                'recorded' => $p->created_at?->format('Y-m-d H:i'), 'amount' => $p->amount,
            ])->all(),
            'historicalPayments' => $debt->historicalPayments,
            'schedule' => $debt->installment_progress,
            'attachments' => array_column($debt->attachments ?? [], 'name'),
        ];
    }

    public function sale(Sale $sale): array
    {
        $sale->load('customer', 'branch', 'creator', 'payments.receiver');

        return [
            'amountLabel' => 'accounting.debtor_amount', 'reference' => $sale->sale_no, 'customerName' => $sale->customer?->name ?? __('receivables.unnamed'),
            'details' => collect([
                'accounting.debtor_phone' => $sale->customer?->phone,
                'accounting.branch' => $sale->branch?->name,
                'accounting.entry_date' => $sale->sale_date->toDateString(),
                'receivables.registered_by' => $sale->creator?->name,
            ])->filter(fn ($value) => filled($value))->all(),
            'totals' => ['debtor_amount' => $sale->total, 'debtor_paid' => $sale->paid_amount, 'debtor_outstanding' => $sale->due_amount],
            'payments' => $sale->payments->sortBy('paid_at')->map(fn ($p) => [
                'date' => $p->paid_at?->format('Y-m-d'), 'account' => $p->method,
                'reference' => $p->reference, 'creator' => $p->receiver?->name,
                'recorded' => $p->created_at?->format('Y-m-d H:i'), 'amount' => $p->amount,
            ])->all(),
            'historicalPayments' => collect(), 'schedule' => [], 'attachments' => [],
        ];
    }
}
