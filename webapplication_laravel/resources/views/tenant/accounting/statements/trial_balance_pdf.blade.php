<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('accounting.trial_balance') }} - {{ $asOfDate }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14px 18px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #0f172a;
            line-height: 1.3;
            margin: 0;
            padding: {{ !empty($isPdf) ? '0' : '14px 12px 24px' }};
            background: {{ !empty($isPdf) ? '#ffffff' : '#f1f5f9' }};
        }
        .pdf-toolbar {
            max-width: 820px;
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
        .pdf-toolbar-actions {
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
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 14px 18px;
            page-break-inside: avoid;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 10px;
        }
        .header-table td {
            vertical-align: top;
            padding-bottom: 8px;
        }
        .company-name {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }
        .company-meta {
            font-size: 9.5px;
            color: #475569;
            margin-top: 2px;
        }
        .doc-badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 4px;
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #93c5fd;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 4px;
            margin-left: 4px;
        }
        .status-ok {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .status-err {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .doc-title {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            margin: 4px 0 1px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .data-table thead th {
            background: #0f172a;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 5px 8px;
            text-align: left;
        }
        .data-table tbody td {
            padding: 4.5px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }
        .data-table tfoot th {
            background: #f8fafc;
            color: #0f172a;
            font-size: 10.5px;
            font-weight: 800;
            padding: 6px 8px;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
        }
        .text-end {
            text-align: right !important;
        }
        .code-pill {
            font-family: monospace;
            font-weight: 700;
            color: #1d4ed8;
        }
        .footer-note {
            margin-top: 12px;
            padding-top: 5px;
            border-top: 1px dashed #cbd5e1;
            font-size: 8.5px;
            color: #64748b;
            text-align: center;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .pdf-toolbar {
                display: none !important;
            }
            .sheet {
                max-width: 100%;
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
@php
    $currency = function_exists('business_setting') ? business_setting('currency', 'TZS') : 'TZS';
    $businessName = $business?->company_name ?? $business?->name ?? (function_exists('business_setting') ? business_setting('business_name', config('app.name', 'StockFlowKP')) : 'StockFlowKP');
    $queryWithoutFlags = collect(request()->query())->except(['download', 'print'])->all();
@endphp

@if(empty($isPdf))
    <div class="pdf-toolbar">
        <div>
            <strong>{{ __('accounting.trial_balance') }}</strong>
            <span style="opacity: 0.75; margin-left: 6px;">{{ __('accounting.as_of_date') }}: {{ $asOfDate }} · {{ $branchName }}</span>
        </div>
        <div class="pdf-toolbar-actions">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="btn-toolbar" href="{{ route('tenant.accounting.statements.trial-balance', $queryWithoutFlags) }}">
                ← {{ __('accounting.trial_balance') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="btn-toolbar btn-toolbar-success" href="{{ route('tenant.accounting.statements.trial-balance.pdf', $queryWithoutFlags + ['download' => 1]) }}">
                {{ __('accounting.download_receipt_pdf') }}
            </a>@endif
            <button type="button" class="btn-toolbar btn-toolbar-primary" onclick="window.print()">
                {{ __('accounting.print_statement') }}
            </button>
        </div>
    </div>
@endif

<div class="sheet">
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                <h1 class="company-name">{{ $businessName }}</h1>
                <div class="company-meta">
                    <strong>{{ __('accounting.branch') }}:</strong> {{ $branchName }}
                    @if(!empty($business?->phone)) · <strong>Tel:</strong> {{ $business->phone }} @endif
                </div>
                <div class="company-meta">{{ __('accounting.module') }} · Enterprise Trial Balance</div>
            </td>
            <td style="width: 45%; text-align: right;">
                <span class="doc-badge">Enterprise Finance</span>
                <span class="status-badge {{ $isBalanced ? 'status-ok' : 'status-err' }}">
                    {{ $isBalanced ? __('accounting.in_balance') : __('accounting.out_of_balance') }}
                </span>
                <div class="doc-title">{{ __('accounting.trial_balance') }}</div>
                <div class="company-meta"><strong>{{ __('accounting.as_of_date') }}:</strong> {{ $asOfDate }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>{{ __('accounting.code') }}</th>
                <th>{{ __('accounting.account') }}</th>
                <th>{{ __('accounting.account_type') }}</th>
                <th class="text-end">{{ __('accounting.debit') }} ({{ $currency }})</th>
                <th class="text-end">{{ __('accounting.credit') }} ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><span class="code-pill">{{ $row->account->code }}</span></td>
                    <td><strong>{{ $row->account->name }}</strong></td>
                    <td>{{ __('accounting.'.$row->account->type->value) }}</td>
                    <td class="text-end">{{ $row->debit > 0 ? number_format((float) $row->debit, 2) : '—' }}</td>
                    <td class="text-end">{{ $row->credit > 0 ? number_format((float) $row->credit, 2) : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 14px;">{{ __('accounting.no_ledger_movements') }}</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">{{ __('messages.total') }} ({{ $currency }})</th>
                <th class="text-end">{{ number_format((float) $totalDebit, 2) }}</th>
                <th class="text-end">{{ number_format((float) $totalCredit, 2) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="footer-note">
        Generated from {{ $businessName }} Enterprise General Ledger on {{ now()->format('Y-m-d H:i') }}
    </div>
</div>

@if(!empty($autoPrint))
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
@endif
</body>
</html>

