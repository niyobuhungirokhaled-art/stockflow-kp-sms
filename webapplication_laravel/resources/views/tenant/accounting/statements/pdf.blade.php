<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('accounting.financial_statements') }} - {{ $toDate }}</title>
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
            max-width: 960px;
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
            max-width: 960px;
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
            letter-spacing: 0.5px;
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
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 6px;
            padding: 6px 10px;
        }
        .kpi-label {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 2px;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid-col {
            width: 49%;
            vertical-align: top;
        }
        .grid-spacer {
            width: 2%;
        }
        .panel {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
        }
        .panel-head {
            background: #0f172a;
            color: #ffffff;
            padding: 6px 9px;
        }
        .panel-head h3 {
            margin: 0;
            font-size: 11px;
            font-weight: 700;
        }
        .panel-head p {
            margin: 1px 0 0;
            font-size: 8.5px;
            color: #cbd5e1;
        }
        .stmt-table {
            width: 100%;
            border-collapse: collapse;
        }
        .stmt-table th,
        .stmt-table td {
            padding: 4px 8px;
            font-size: 9.8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .stmt-section td {
            background: #eff6ff;
            color: #1e3a8a;
            font-weight: 700;
            font-size: 9.2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 4px 8px;
        }
        .stmt-subtotal td {
            background: #f8fafc;
            font-weight: 700;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .stmt-total th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 800;
            font-size: 10px;
            padding: 5.5px 8px;
        }
        .text-end {
            text-align: right;
        }
        .muted {
            color: #64748b;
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
            font-size: 9px;
            font-weight: 700;
            color: #334155;
        }
        .sig-sub {
            font-size: 8.5px;
            color: #64748b;
            font-weight: 400;
        }
        .footer-note {
            margin-top: 8px;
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
            <strong>{{ __('accounting.financial_statements') }}</strong>
            <span style="opacity: 0.75; margin-left: 6px;">{{ $fromDate }} — {{ $toDate }} · {{ $branchName }}</span>
        </div>
        <div class="pdf-toolbar-actions">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="btn-toolbar" href="{{ route('tenant.accounting.statements.index', $queryWithoutFlags) }}">
                ← {{ __('accounting.financial_statements') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="btn-toolbar btn-toolbar-success" href="{{ route('tenant.accounting.statements.pdf', $queryWithoutFlags + ['download' => 1]) }}">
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
            <td style="width: 54%;">
                <h1 class="company-name">{{ $businessName }}</h1>
                <div class="company-meta">
                    <strong>{{ __('accounting.branch') }}:</strong> {{ $branchName }}
                    @if(!empty($business?->phone)) · <strong>Tel:</strong> {{ $business->phone }} @endif
                    @if(!empty($business?->email)) · {{ $business->email }} @endif
                </div>
                <div class="company-meta">
                    {{ __('accounting.module') }} · Enterprise Audited Ledger Report
                </div>
            </td>
            <td style="width: 46%; text-align: right;">
                <span class="doc-badge">Enterprise Finance</span>
                <span class="status-badge {{ $isBalanceSheetBalanced ? 'status-ok' : 'status-err' }}">
                    {{ $isBalanceSheetBalanced ? __('accounting.in_balance') : __('accounting.out_of_balance') }}
                </span>
                <div class="doc-title">{{ __('accounting.financial_statements') }}</div>
                <div class="company-meta">
                    <strong>{{ __('accounting.period') }}:</strong> {{ $fromDate }} — {{ $toDate }}
                    · <strong>{{ __('accounting.as_of_date') }}:</strong> {{ $toDate }}
                </div>
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td style="width: 32.5%; padding-right: 6px;">
                <div class="kpi-box">
                    <div class="kpi-label">{{ __('accounting.gross_profit') }}</div>
                    <div class="kpi-value">{{ number_format((float) $grossProfit, 2) }} {{ $currency }}</div>
                </div>
            </td>
            <td style="width: 32.5%; padding: 0 3px;">
                <div class="kpi-box">
                    <div class="kpi-label">{{ __('accounting.net_profit_loss') }}</div>
                    <div class="kpi-value">{{ number_format((float) $netProfit, 2) }} {{ $currency }}</div>
                </div>
            </td>
            <td style="width: 35%; padding-left: 6px;">
                <div class="kpi-box">
                    <div class="kpi-label">{{ __('accounting.total_assets') }} = {{ __('accounting.total_liabilities_and_equity') }}</div>
                    <div class="kpi-value">{{ number_format((float) $totalAssets, 2) }} {{ $currency }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="grid-table">
        <tr>
            <!-- Left Column: Audited Income Statement (Profit & Loss) -->
            <td class="grid-col">
                <div class="panel">
                    <div class="panel-head">
                        <h3>1. {{ __('accounting.income_statement') }}</h3>
                        <p>{{ $fromDate }} — {{ $toDate }} ({{ $currency }})</p>
                    </div>
                    <table class="stmt-table">
                        <tbody>
                            <tr class="stmt-section">
                                <td colspan="2">{{ __('accounting.operating_revenue') }}</td>
                            </tr>
                            @forelse($incomeRows as $row)
                                <tr>
                                    <td>{{ $row->account->code }} — {{ $row->account->name }}</td>
                                    <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="muted">—</td></tr>
                            @endforelse
                            <tr class="stmt-subtotal">
                                <td>{{ __('messages.total') }} {{ __('accounting.operating_revenue') }}</td>
                                <td class="text-end">{{ number_format((float) $totalIncome, 2) }}</td>
                            </tr>

                            <tr class="stmt-section">
                                <td colspan="2">{{ __('accounting.cost_of_sales') }}</td>
                            </tr>
                            @forelse($cogsRows as $row)
                                <tr>
                                    <td>{{ $row->account->code }} — {{ $row->account->name }}</td>
                                    <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="muted">—</td></tr>
                            @endforelse
                            <tr class="stmt-subtotal">
                                <td>{{ __('accounting.gross_profit') }}</td>
                                <td class="text-end">{{ number_format((float) $grossProfit, 2) }}</td>
                            </tr>

                            <tr class="stmt-section">
                                <td colspan="2">{{ __('accounting.operating_expenses') }}</td>
                            </tr>
                            @forelse($operatingExpenseRows as $row)
                                <tr>
                                    <td>{{ $row->account->code }} — {{ $row->account->name }}</td>
                                    <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="muted">—</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="stmt-total">
                                <th>{{ __('accounting.net_profit_loss') }} ({{ $currency }})</th>
                                <th class="text-end">{{ number_format((float) $netProfit, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </td>

            <td class="grid-spacer"></td>

            <!-- Right Column: Balance Sheet (Statement of Financial Position) -->
            <td class="grid-col">
                <div class="panel">
                    <div class="panel-head">
                        <h3>2. {{ __('accounting.balance_sheet') }}</h3>
                        <p>{{ __('accounting.as_of_date') }}: {{ $toDate }} ({{ $currency }})</p>
                    </div>
                    <table class="stmt-table">
                        <tbody>
                            <tr class="stmt-section">
                                <td colspan="2">{{ __('accounting.asset') }}</td>
                            </tr>
                            @forelse($assetRows->reject(fn ($row) => $row->account->code === '1190') as $row)
                                <tr>
                                    <td>{{ $row->account->code }} — {{ $row->account->name }}</td>
                                    <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="muted">—</td></tr>
                            @endforelse
                            <tr class="stmt-subtotal">
                                <td>{{ __('accounting.total_assets') }}</td>
                                <td class="text-end">{{ number_format((float) $totalAssets, 2) }}</td>
                            </tr>

                            <tr class="stmt-section">
                                <td colspan="2">{{ __('accounting.liability') }}</td>
                            </tr>
                            @forelse($liabilityRows as $row)
                                <tr>
                                    <td>{{ $row->account->code }} — {{ $row->account->name }}</td>
                                    <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="muted">—</td></tr>
                            @endforelse
                            <tr class="stmt-subtotal">
                                <td>{{ __('accounting.total_liabilities') }}</td>
                                <td class="text-end">{{ number_format((float) $totalLiabilities, 2) }}</td>
                            </tr>

                            <tr class="stmt-section">
                                <td colspan="2">{{ __('accounting.equity') }}</td>
                            </tr>
                            @foreach($equityRows as $row)
                                <tr>
                                    <td>{{ $row->account->code }} — {{ $row->account->name }}</td>
                                    <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td>{{ __('accounting.current_earnings') }}</td>
                                <td class="text-end">{{ number_format((float) $cumulativeNetIncome, 2) }}</td>
                            </tr>
                            <tr class="stmt-subtotal">
                                <td>{{ __('accounting.total_equity') }}</td>
                                <td class="text-end">{{ number_format((float) $totalEquity, 2) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="stmt-total">
                                <th>{{ __('accounting.total_liabilities_and_equity') }} ({{ $currency }})</th>
                                <th class="text-end">{{ number_format((float) $totalLiabilitiesAndEquity, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    @include('tenant.accounting.statements.inventory_adjustment_note')

    <table class="signatures-table">
        <tr>
            <td>
                <div class="sig-line">
                    {{ __('accounting.prepared_by') }}
                    <div class="sig-sub">{{ auth()->user()?->name ?? 'Finance Officer' }}</div>
                </div>
            </td>
            <td>
                <div class="sig-line">
                    Reviewed / Audited By
                    <div class="sig-sub">Internal / External Auditor</div>
                </div>
            </td>
            <td>
                <div class="sig-line">
                    {{ __('accounting.approved_by_finance') }}
                    <div class="sig-sub">Director / Management</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Generated from {{ $businessName }} Enterprise General Ledger on {{ now()->format('Y-m-d H:i') }} · {{ __('accounting.in_balance') }}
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

