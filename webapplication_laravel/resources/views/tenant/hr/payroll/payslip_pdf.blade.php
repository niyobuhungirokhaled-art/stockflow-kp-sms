<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('hr.payroll_payslip') }} - {{ $item->employee->name }} ({{ $item->run->run_number }})</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18px 22px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #0f172a;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            width: 100%;
            background: #ffffff;
        }
        .sheet {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 18px 20px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: top;
            padding-bottom: 10px;
        }
        .company-name {
            font-size: 17px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 3px 0;
        }
        .doc-badge {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 2px 8px;
            border-radius: 4px;
            margin-bottom: 4px;
        }
        .doc-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }
        .muted {
            color: #64748b;
            font-size: 10px;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .info-grid td {
            width: 25%;
            padding: 9px 12px;
            vertical-align: top;
            border-right: 1px solid #e2e8f0;
        }
        .info-grid td:last-child {
            border-right: none;
        }
        .info-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .info-value {
            font-size: 11.5px;
            font-weight: 700;
            color: #0f172a;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }
        .kpi-box {
            width: 25%;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 9px 11px;
            vertical-align: top;
        }
        .kpi-box-highlight {
            background: #f0fdf4;
            border-color: #86efac;
        }
        .kpi-title {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 3px;
        }
        .kpi-amount {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .kpi-amount-net {
            font-size: 14px;
            font-weight: 700;
            color: #15803d;
        }
        .section-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #334155;
            margin: 12px 0 6px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .data-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        .data-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            font-size: 10.5px;
        }
        .data-table tfoot th,
        .data-table tfoot td {
            background: #f8fafc;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
        }
        .net-row th,
        .net-row td {
            background: #f0fdf4 !important;
            color: #14532d !important;
            font-size: 12px !important;
            border-top: 2px solid #86efac !important;
            border-bottom: 2px solid #86efac !important;
        }
        .text-end {
            text-align: right !important;
        }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            border: 1px solid #cbd5e1;
        }
        .summary-box td {
            padding: 7px 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
        }
        .signatures td {
            width: 50%;
            padding-top: 24px;
            vertical-align: bottom;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            width: 85%;
            padding-top: 4px;
            font-size: 9.5px;
            color: #475569;
        }
    </style>
</head>
<body>
    @php
        $paid = \App\Support\PayrollMoney::sum($item->payments->pluck('amount')->all());
        $outstanding = \App\Support\PayrollMoney::subtract($item->net_salary, $paid);
        $currency = business_setting('currency', 'TZS');
    @endphp
    <div class="sheet">
        <table class="header-table">
            <tr>
                <td style="width: 60%;">
                    <div class="doc-badge">{{ __('hr.module') }}</div>
                    <div class="company-name">{{ $business?->name ?? config('app.name') }}</div>
                    <div class="muted">
                        {{ __('messages.branch') }}: {{ $item->branch?->name ?? __('hr.no_branch') }}
                        @if($business?->phone) · {{ $business->phone }} @endif
                        @if($business?->email) · {{ $business->email }} @endif
                    </div>
                </td>
                <td class="text-end" style="width: 40%;">
                    <div class="doc-title">{{ __('hr.payroll_payslip') }}</div>
                    <div style="font-weight: 700; margin-top: 2px;">{{ $item->run->run_number }}</div>
                    <div class="muted">
                        {{ __('hr.payroll_period_dates') }}:
                        {{ $item->run->period->start_date->format('Y-m-d') }} – {{ $item->run->period->end_date->format('Y-m-d') }}
                    </div>
                </td>
            </tr>
        </table>

        <table class="info-grid">
            <tr>
                <td>
                    <div class="info-label">{{ __('hr.payroll_employee') }}</div>
                    <div class="info-value">{{ $item->employee->name }}</div>
                    @if($item->employee->email)
                        <div class="muted">{{ $item->employee->email }}</div>
                    @endif
                </td>
                <td>
                    <div class="info-label">{{ __('hr.payroll_job_title') }}</div>
                    <div class="info-value">{{ $item->employee->job_title ?? $item->employee->display_role }}</div>
                </td>
                <td>
                    <div class="info-label">{{ __('messages.branch') }}</div>
                    <div class="info-value">{{ $item->branch?->name ?? __('hr.no_branch') }}</div>
                </td>
                <td>
                    <div class="info-label">{{ __('hr.payroll_status') }}</div>
                    <div class="info-value">{{ __('hr.payroll_status_'.$item->status) }}</div>
                </td>
            </tr>
        </table>

        <table class="kpi-table">
            <tr>
                <td class="kpi-box">
                    <div class="kpi-title">{{ __('hr.payroll_basic_salary') }}</div>
                    <div class="kpi-amount">{{ $currency }} {{ \App\Support\PayrollMoney::format($item->basic_salary) }}</div>
                </td>
                <td class="kpi-box">
                    <div class="kpi-title">{{ __('hr.payroll_gross') }}</div>
                    <div class="kpi-amount">{{ $currency }} {{ \App\Support\PayrollMoney::format($item->gross_salary) }}</div>
                </td>
                <td class="kpi-box">
                    <div class="kpi-title">{{ __('hr.payroll_deductions') }}</div>
                    <div class="kpi-amount">−{{ $currency }} {{ \App\Support\PayrollMoney::format($item->total_deductions) }}</div>
                </td>
                <td class="kpi-box kpi-box-highlight">
                    <div class="kpi-title">{{ __('hr.payroll_net') }}</div>
                    <div class="kpi-amount-net">{{ $currency }} {{ \App\Support\PayrollMoney::format($item->net_salary) }}</div>
                </td>
            </tr>
        </table>

        <div class="section-heading">{{ __('hr.payroll_components') }}</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 55%;">{{ __('hr.payroll_components') }}</th>
                    <th style="width: 25%;">{{ __('hr.payroll_component_type') }}</th>
                    <th class="text-end" style="width: 20%;">{{ __('hr.payroll_total') }} ({{ $currency }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($item->components as $component)
                    <tr>
                        <td>{{ $component->name }}</td>
                        <td>{{ __('hr.payroll_component_'.$component->type) }}</td>
                        <td class="text-end">
                            {{ $component->type === 'employee_deduction' ? '−' : '' }}{{ \App\Support\PayrollMoney::format($component->amount) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">{{ __('hr.payroll_basic_salary') }}</th>
                    <th class="text-end">{{ \App\Support\PayrollMoney::format($item->basic_salary) }}</th>
                </tr>
                <tr>
                    <th colspan="2">{{ __('hr.payroll_allowances') }}</th>
                    <th class="text-end">{{ \App\Support\PayrollMoney::format($item->total_allowances) }}</th>
                </tr>
                <tr>
                    <th colspan="2">{{ __('hr.payroll_gross') }}</th>
                    <th class="text-end">{{ \App\Support\PayrollMoney::format($item->gross_salary) }}</th>
                </tr>
                <tr>
                    <th colspan="2">{{ __('hr.payroll_deductions') }}</th>
                    <th class="text-end">−{{ \App\Support\PayrollMoney::format($item->total_deductions) }}</th>
                </tr>
                <tr class="net-row">
                    <th colspan="2">{{ __('hr.payroll_net') }} ({{ $currency }})</th>
                    <th class="text-end">{{ \App\Support\PayrollMoney::format($item->net_salary) }}</th>
                </tr>
                <tr>
                    <th colspan="2">{{ __('hr.payroll_employer_contributions') }}</th>
                    <th class="text-end">{{ \App\Support\PayrollMoney::format($item->employer_contributions) }}</th>
                </tr>
            </tfoot>
        </table>

        <div class="section-heading">{{ __('hr.payroll_payment_summary') }}</div>
        <table class="summary-box">
            <tr>
                <td>{{ __('hr.payroll_paid_amount') }}</td>
                <td class="text-end" style="font-weight: 700;">{{ $currency }} {{ \App\Support\PayrollMoney::format($paid) }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('hr.payroll_outstanding') }}</td>
                <td class="text-end" style="font-weight: 700;">{{ $currency }} {{ \App\Support\PayrollMoney::format($outstanding) }}</td>
            </tr>
        </table>

        <table class="signatures">
            <tr>
                <td>
                    <div class="sig-line">Authorized Signature / Stamp</div>
                </td>
                <td>
                    <div class="sig-line" style="margin-left: auto;">Employee Signature &amp; Date</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
