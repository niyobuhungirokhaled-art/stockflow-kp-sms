<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('accounting.receipt_voucher_title') }} - {{ $entry->entry_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16px 22px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #0f172a;
            line-height: 1.32;
            margin: 0;
            padding: {{ !empty($isPdf) ? '0' : '14px 12px 24px' }};
            background: {{ !empty($isPdf) ? '#ffffff' : '#f1f5f9' }};
        }
        .receipt-toolbar {
            max-width: 720px;
            margin: 0 auto 10px;
            background: #0f172a;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .receipt-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-toolbar {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }
        .btn-toolbar-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .btn-toolbar-success {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
        }
        .receipt-sheet {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 16px 20px;
            page-break-inside: avoid;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #0f172a;
            margin-bottom: 10px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 8px;
        }
        .company-name {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            letter-spacing: -0.2px;
        }
        .company-meta {
            font-size: 10px;
            color: #475569;
            margin-top: 2px;
        }
        .voucher-badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-radius: 4px;
            background: #dbeafe;
            color: #1d4ed8;
        }
        .voucher-title {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            margin: 2px 0 0;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }
        .voucher-number {
            font-size: 10.5px;
            font-weight: 700;
            color: #2563eb;
        }
        .summary-strip {
            width: 100%;
            border-collapse: collapse;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 10px;
        }
        .summary-strip td {
            padding: 7px 10px;
            border-right: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .summary-strip td:last-child {
            border-right: none;
        }
        .strip-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            display: block;
            margin-bottom: 2px;
        }
        .strip-val {
            font-size: 11.5px;
            font-weight: 700;
            color: #0f172a;
        }
        .strip-val-lg {
            font-size: 13px;
            font-weight: 800;
            color: #059669;
        }
        .desc-bar {
            padding: 6px 10px;
            background: #f8fafc;
            border-left: 3px solid #2563eb;
            font-size: 10.5px;
            color: #1e293b;
            margin-bottom: 10px;
        }
        .section-heading {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
            margin: 8px 0 4px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .data-table th {
            background: #0f172a;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 5px 8px;
            text-align: left;
        }
        .data-table td {
            padding: 4.5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10.5px;
            vertical-align: middle;
        }
        .data-table tfoot th {
            background: #f8fafc;
            color: #0f172a;
            font-size: 11px;
            padding: 5.5px 8px;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
        }
        .text-end {
            text-align: right !important;
        }
        .text-center {
            text-align: center !important;
        }
        .code-pill {
            font-family: monospace;
            font-weight: 700;
            font-size: 10.5px;
            color: #1d4ed8;
        }
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        .signatures-table td {
            width: 33.33%;
            padding: 0 8px;
            vertical-align: bottom;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            padding-top: 3px;
            margin-top: 18px;
            font-size: 9.5px;
            font-weight: 700;
            color: #334155;
        }
        .sig-sub {
            font-size: 9px;
            color: #64748b;
            font-weight: 400;
        }
        .footer-note {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .receipt-toolbar {
                display: none !important;
            }
            .receipt-sheet {
                max-width: 100%;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
@php
    $currency = function_exists('business_setting') ? business_setting('currency', 'TZS') : 'TZS';
    $businessName = $business?->company_name ?? $business?->name ?? (function_exists('business_setting') ? business_setting('business_name', config('app.name', 'StockFlowKP')) : 'StockFlowKP');
    $branchName = $entry->branch?->name ?? $sourcePurchase?->branch?->name ?? __('accounting.all_branches');
    $isSupplierPayment = $entry->entry_type === 'supplier_payment' || $sourcePayment !== null;
    $isPaymentVoucher = $isSupplierPayment || str_starts_with((string) $entry->reference, 'PV-');
    $isPurchaseReceipt = $entry->entry_type === 'purchase_receipt';
    $isCashTransfer = $entry->entry_type === 'cash_transfer';
    $voucherHeading = $isSupplierPayment
        ? __('accounting.supplier_payment_receipt_title')
        : ($isPaymentVoucher
            ? __('accounting.payment_voucher_title')
            : ($isPurchaseReceipt
                ? __('accounting.purchase_receipt_voucher_title')
                : ($isCashTransfer ? __('accounting.cash_transfer_voucher_title') : __('accounting.receipt_voucher_title'))));
@endphp

@if(empty($isPdf))
    <div class="receipt-toolbar">
        <div>
            <strong>{{ $voucherHeading }}</strong> · <span style="opacity: 0.85;">{{ $entry->entry_number }}</span>
        </div>
        <div class="receipt-toolbar-actions">
            <button type="button" class="btn-toolbar btn-toolbar-primary" onclick="window.print()">
                {{ __('accounting.print_receipt') }}
            </button>
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => $entry->id, 'download' => 1]) }}" class="btn-toolbar btn-toolbar-success">
                {{ __('accounting.download_receipt_pdf') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a href="{{ route('tenant.accounting.journals.show', $entry) }}" class="btn-toolbar">
                {{ __('accounting.back_to_journal') }}
            </a>@endif
        </div>
    </div>
@endif

<div class="receipt-sheet">
    <!-- Compact Header -->
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <div class="company-name">{{ $businessName }}</div>
                <div class="company-meta">
                    {{ $branchName }}
                    @if($business?->phone) · Tel: {{ $business->phone }} @endif
                    @if($business?->email) · {{ $business->email }} @endif
                </div>
            </td>
            <td style="width: 45%; text-align: right;">
                <span class="voucher-badge">{{ strtoupper(__('accounting.type_'.$entry->entry_type)) }} · {{ strtoupper(__('accounting.'.$entry->status)) }}</span>
                <div class="voucher-title">{{ $voucherHeading }}</div>
                <div class="voucher-number">
                    {{ $entry->entry_number }}
                    @if($entry->reference) · Ref: {{ $entry->reference }} @endif
                </div>
            </td>
        </tr>
    </table>

    <!-- Smart Single-Row Summary Strip -->
    <table class="summary-strip">
        <tr>
            <td style="width: 18%;">
                <span class="strip-label">{{ __('accounting.entry_date') }}</span>
                <span class="strip-val">{{ $entry->entry_date->format('d M Y') }}</span>
                <div style="font-size: 9px; color: #64748b;">{{ $entry->period?->fiscalYear?->name ?? '' }} P{{ $entry->period?->period_number ?? '-' }}</div>
            </td>
            @if($sourcePurchase)
                <td style="width: 26%;">
                    <span class="strip-label">{{ __('accounting.payables_col_supplier') }}</span>
                    <span class="strip-val">{{ $sourcePurchase->supplier?->name ?? 'General Supplier' }}</span>
                    <div style="font-size: 9px; color: #64748b;">
                        {{ $sourcePurchase->purchase_no }}
                        @if($sourcePurchase->supplier?->phone) · {{ $sourcePurchase->supplier->phone }} @endif
                    </div>
                </td>
                <td style="width: 18%;">
                    <span class="strip-label">{{ __('accounting.payables_col_total') }}</span>
                    <span class="strip-val">{{ number_format((float) $sourcePurchase->total, 2) }} {{ $currency }}</span>
                    <div style="font-size: 9px; color: {{ (float) $sourcePurchase->due_amount > 0 ? '#dc2626' : '#059669' }};">
                        Due: {{ number_format((float) $sourcePurchase->due_amount, 2) }}
                    </div>
                </td>
            @else
                <td style="width: 44%;">
                    <span class="strip-label">{{ __('accounting.posted_by') }}</span>
                    <span class="strip-val">{{ $entry->creator?->name ?? 'Finance' }}</span>
                </td>
            @endif
            <td style="width: 18%;">
                <span class="strip-label">{{ $sourcePayment ? __('accounting.payables_field_method') : __('accounting.posted_by') }}</span>
                <span class="strip-val">
                    {{ $sourcePayment ? strtoupper(str_replace('_', ' ', (string) $sourcePayment->method)) : ($entry->creator?->name ?? 'Finance') }}
                </span>
                @if($sourcePayment)
                    <div style="font-size: 9px; color: #64748b;">By: {{ $sourcePayment->receiver?->name ?? $entry->creator?->name ?? 'Finance' }}</div>
                @endif
            </td>
            <td style="width: 20%; text-align: right;">
                <span class="strip-label">{{ $isSupplierPayment ? __('accounting.amount_paid_receipt') : __('messages.total') }}</span>
                <span class="strip-val-lg">{{ number_format((float) ($sourcePayment?->amount ?? $entry->total_debit), 2) }} {{ $currency }}</span>
            </td>
        </tr>
    </table>

    <!-- Compact Description Line -->
    <div class="desc-bar">
        <strong>{{ __('accounting.description') }}:</strong> {{ $entry->description }}
        @if($sourcePayment?->reference) · <strong>Ref:</strong> {{ $sourcePayment->reference }} @endif
        @if($sourcePayment?->note) · <strong>Note:</strong> {{ $sourcePayment->note }} @endif
    </div>

    <!-- Compact Purchase Items (if linked to a purchase) -->
    @if($sourcePurchase && $sourcePurchase->items->isNotEmpty())
        <div class="section-heading">{{ __('accounting.payables_col_items') }} ({{ $sourcePurchase->purchase_no }})</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6%;">#</th>
                    <th style="width: 50%;">Product</th>
                    <th class="text-center" style="width: 14%;">Qty</th>
                    <th class="text-end" style="width: 15%;">Unit Cost</th>
                    <th class="text-end" style="width: 15%;">Subtotal ({{ $currency }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sourcePurchase->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $item->product?->name ?? 'Item' }}</strong></td>
                        <td class="text-center">{{ format_quantity($item->quantity) }}</td>
                        <td class="text-end">{{ number_format((float) $item->buy_price, 2) }}</td>
                        <td class="text-end"><strong>{{ number_format((float) $item->subtotal, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Compact Double-Entry Table -->
    <div class="section-heading">{{ __('accounting.ledger_posting_breakdown') }}</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 12%;">{{ __('accounting.code') }}</th>
                <th style="width: 30%;">{{ __('accounting.name') }}</th>
                <th style="width: 30%;">{{ __('accounting.line_description') }}</th>
                <th class="text-end" style="width: 14%;">{{ __('accounting.debit') }}</th>
                <th class="text-end" style="width: 14%;">{{ __('accounting.credit') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($entry->lines as $line)
                <tr>
                    <td><span class="code-pill">{{ $line->account?->code }}</span></td>
                    <td><strong>{{ $line->account?->name }}</strong></td>
                    <td>{{ $line->description ?: $entry->description }}</td>
                    <td class="text-end">{{ (float) $line->debit > 0 ? number_format((float) $line->debit, 2) : '—' }}</td>
                    <td class="text-end">{{ (float) $line->credit > 0 ? number_format((float) $line->credit, 2) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">{{ __('messages.total') }} ({{ $currency }})</th>
                <th class="text-end">{{ number_format((float) $entry->total_debit, 2) }}</th>
                <th class="text-end">{{ number_format((float) $entry->total_credit, 2) }}</th>
            </tr>
        </tfoot>
    </table>

    <!-- Compact Signatures -->
    <table class="signatures-table">
        <tr>
            <td>
                <div class="sig-line">
                    {{ __('accounting.prepared_by') }}
                    <div class="sig-sub">{{ $entry->creator?->name ?? 'Finance' }}</div>
                </div>
            </td>
            <td>
                <div class="sig-line">
                    {{ __('accounting.approved_by_finance') }}
                    <div class="sig-sub">Sign & Stamp</div>
                </div>
            </td>
            <td>
                <div class="sig-line">
                    {{ __('accounting.received_by_payee') }}
                    <div class="sig-sub">{{ $sourcePurchase?->supplier?->name ?? 'Sign & Date' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ $businessName }} ({{ $branchName }}) · {{ $entry->entry_number }} · Printed {{ now()->format('d M Y H:i') }}
    </div>
</div>

@if(!empty($autoPrint))
<script>
    window.addEventListener('load', function () {
        setTimeout(function () {
            window.print();
        }, 200);
    });
</script>
@endif
</body>
</html>
