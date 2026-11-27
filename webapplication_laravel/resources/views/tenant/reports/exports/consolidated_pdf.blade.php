<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Consolidated Multi-Branch Report - {{ $business->name }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1e293b;
            line-height: 1.4;
            font-size: 10px;
            margin: 0;
            padding: 0;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #1264f4;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .business-name {
            font-size: 18px;
            font-weight: bold;
            color: #1264f4;
            margin-bottom: 2px;
        }

        .report-title {
            font-size: 13px;
            font-weight: bold;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .metadata {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
        }

        .summary-cards {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin-bottom: 16px;
        }

        .summary-card {
            padding: 8px 10px;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background-color: #f8fafc;
        }

        .summary-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .summary-value {
            font-size: 12px;
            font-weight: bold;
        }

        .text-success { color: #16a34a; }
        .text-danger { color: #dc2626; }
        .text-primary { color: #2563eb; }

        table.comparison-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table.comparison-table th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: bold;
            text-align: left;
            padding: 6px 8px;
            border-bottom: 2px solid #cbd5e1;
            font-size: 9px;
            text-transform: uppercase;
        }

        table.comparison-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9px;
        }

        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }

        .badge {
            padding: 2px 5px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
            display: inline-block;
        }

        .badge-main { background-color: #dbeafe; color: #1e40af; }
        .badge-success { background-color: #dcfce7; color: #15803d; }
        .badge-warning { background-color: #fef3c7; color: #b45309; }
        .badge-danger { background-color: #fee2e2; color: #dc2626; }

        .footer {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="business-name">{{ $business->name }}</div>
        <div class="report-title">Consolidated Multi-Branch Performance Report</div>
        <div class="metadata">
            Period: <strong>{{ $startDate->format('Y-m-d') }}</strong> to <strong>{{ $endDate->format('Y-m-d') }}</strong> | 
            Active Branches: <strong>{{ count($branchMetrics) }}</strong> | 
            Generated: {{ date('Y-m-d H:i') }}
        </div>
    </div>

    <table class="summary-cards">
        <tr>
            <td class="summary-card" style="width: {{ $grandSummary['profit_share_enabled'] ? '20%' : '25%' }};">
                <div class="summary-label">Total Business Revenue</div>
                <div class="summary-value text-primary">{{ number_format($grandSummary['total_sales'], 2) }}</div>
            </td>
            <td class="summary-card" style="width: {{ $grandSummary['profit_share_enabled'] ? '20%' : '25%' }};">
                <div class="summary-label">Total Net Profit</div>
                <div class="summary-value text-success">{{ number_format($grandSummary['net_profit'], 2) }}</div>
            </td>
            @if($grandSummary['profit_share_enabled'])
            <td class="summary-card" style="width: 20%; background-color: #f3e8ff; border-color: #c084fc;">
                <div class="summary-label" style="color: #7e22ce;">Profit Share ({{ number_format($grandSummary['profit_share_percentage'], 1) }}%)</div>
                <div class="summary-value" style="color: #6b21a8;">{{ number_format($grandSummary['profit_share_amount'], 2) }}</div>
            </td>
            @endif
            <td class="summary-card" style="width: {{ $grandSummary['profit_share_enabled'] ? '20%' : '25%' }};">
                <div class="summary-label">OPEX &amp; Stock Losses</div>
                <div class="summary-value text-danger">{{ number_format($grandSummary['expenses'], 2) }}</div>
                <div style="font-size: 7.5px; color: #64748b; margin-top: 2px;">OPEX: {{ number_format($grandSummary['operating_expenses'] ?? 0, 0) }} | Losses: {{ number_format($grandSummary['adjustment_losses'] ?? 0, 0) }}</div>
            </td>
            <td class="summary-card" style="width: {{ $grandSummary['profit_share_enabled'] ? '20%' : '25%' }};">
                <div class="summary-label">Stock Valuation</div>
                <div class="summary-value">{{ number_format($grandSummary['stock_value'], 2) }}</div>
            </td>
        </tr>
    </table>

    <table class="comparison-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">Rank</th>
                <th style="width: {{ $grandSummary['profit_share_enabled'] ? '15%' : '18%' }};">Branch Name</th>
                <th class="text-end" style="width: {{ $grandSummary['profit_share_enabled'] ? '11%' : '12%' }};">Revenue ({{ business_setting('currency', 'TZS') }})</th>
                <th class="text-end" style="width: 9%;">COGS</th>
                <th class="text-end" style="width: 8%;">OPEX</th>
                <th class="text-end" style="width: 8%;">Losses</th>
                <th class="text-end" style="width: 11%;">Net Profit</th>
                <th class="text-center" style="width: 6%;">Margin</th>
                @if($grandSummary['profit_share_enabled'])
                    <th class="text-end" style="width: 9%; color: #6b21a8;">Share ({{ number_format($grandSummary['profit_share_percentage'], 1) }}%)</th>
                    <th class="text-end" style="width: 9%; color: #15803d;">Net After</th>
                @endif
                <th class="text-end" style="width: 10%;">Stock Value</th>
                <th class="text-center" style="width: 5%;">Alerts</th>
            </tr>
        </thead>
        <tbody>
            @foreach($branchMetrics as $index => $b)
            <tr>
                <td class="text-center fw-bold">#{{ $index + 1 }}</td>
                <td>
                    <span class="fw-bold">{{ $b['name'] }}</span>
                    @if($b['is_main'])
                        <span class="badge badge-main">MAIN</span>
                    @endif
                </td>
                <td class="text-end fw-bold">{{ number_format($b['total_sales'], 2) }}</td>
                <td class="text-end text-muted">{{ number_format($b['cogs'], 2) }}</td>
                <td class="text-end">{{ number_format($b['operating_expenses'] ?? 0, 2) }}</td>
                <td class="text-end text-danger">{{ number_format($b['adjustment_losses'] ?? 0, 2) }}</td>
                <td class="text-end fw-bold {{ $b['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ number_format($b['net_profit'], 2) }}
                </td>
                <td class="text-center fw-bold">{{ $b['margin_percent'] }}%</td>
                @if($grandSummary['profit_share_enabled'])
                    <td class="text-end fw-bold" style="color: #6b21a8;">({{ number_format($b['profit_share_amount'], 2) }})</td>
                    <td class="text-end fw-bold">{{ number_format($b['net_profit_after_share'], 2) }}</td>
                @endif
                <td class="text-end">{{ number_format($b['stock_value'], 2) }}</td>
                <td class="text-center fw-bold">{{ $b['low_stock_count'] }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="2" class="fw-bold">TOTAL (All Branches)</td>
                <td class="text-end fw-bold">{{ number_format($grandSummary['total_sales'], 2) }}</td>
                <td class="text-end">{{ number_format($grandSummary['cogs'], 2) }}</td>
                <td class="text-end">{{ number_format($grandSummary['operating_expenses'] ?? 0, 2) }}</td>
                <td class="text-end text-danger">{{ number_format($grandSummary['adjustment_losses'] ?? 0, 2) }}</td>
                <td class="text-end text-success fw-bold">{{ number_format($grandSummary['net_profit'], 2) }}</td>
                <td class="text-center fw-bold">{{ $grandSummary['margin_percent'] }}%</td>
                @if($grandSummary['profit_share_enabled'])
                    <td class="text-end fw-bold" style="color: #6b21a8;">({{ number_format($grandSummary['profit_share_amount'], 2) }})</td>
                    <td class="text-end fw-bold">{{ number_format($grandSummary['net_profit_after_share'], 2) }}</td>
                @endif
                <td class="text-end fw-bold">{{ number_format($grandSummary['stock_value'], 2) }}</td>
                <td class="text-center fw-bold">{{ $grandSummary['low_stock_count'] }}</td>
            </tr>
        </tfoot>
    </table>

    @if(!empty($insights['paymentMatrix']))
    <div style="font-size: 11px; font-weight: bold; color: #334155; margin-bottom: 6px; text-transform: uppercase;">Payment Modes &amp; Receivables Breakdown by Branch</div>
    <table class="comparison-table">
        <thead>
            <tr>
                <th>Branch</th>
                <th class="text-end">Cash</th>
                <th class="text-end">Mobile Money</th>
                <th class="text-end">Bank / POS Card</th>
                <th class="text-end">Total Collected</th>
                <th class="text-end">Period Credit</th>
                <th class="text-end">Total Outstanding Debt</th>
            </tr>
        </thead>
        <tbody>
            @foreach($insights['paymentMatrix'] as $pm)
            <tr>
                <td class="fw-bold">{{ $pm['branch'] }}</td>
                <td class="text-end">{{ number_format($pm['cash'], 2) }}</td>
                <td class="text-end">{{ number_format($pm['mobile_money'], 2) }}</td>
                <td class="text-end">{{ number_format($pm['bank_card'] + $pm['other'], 2) }}</td>
                <td class="text-end fw-bold text-success">{{ number_format($pm['total_collected'], 2) }}</td>
                <td class="text-end">{{ number_format($pm['period_credit'], 2) }}</td>
                <td class="text-end text-danger fw-bold">{{ number_format($pm['outstanding_receivables'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(!empty($insights['suggestions']))
    <div style="font-size: 11px; font-weight: bold; color: #334155; margin-bottom: 6px; text-transform: uppercase;">Smart Stock Transfer Suggestions</div>
    <table class="comparison-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>From Branch (Surplus)</th>
                <th>To Branch (Low/Out)</th>
                <th class="text-center">Suggested Transfer Qty</th>
                <th class="text-end">Est. Transfer Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach(array_slice($insights['suggestions'], 0, 10) as $sug)
            <tr>
                <td class="fw-bold">{{ $sug['name'] }}</td>
                <td>{{ $sug['from'] }} (Avail: {{ number_format($sug['from_available'] ?? 0, 0) }})</td>
                <td>{{ $sug['to'] }} (Left: {{ number_format($sug['to_available'] ?? 0, 0) }})</td>
                <td class="text-center fw-bold">{{ number_format($sug['quantity'], 0) }}</td>
                <td class="text-end">{{ number_format($sug['estimated_value'] ?? 0, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="footer">
        {{ $business->name }} - Consolidated Multi-Branch Performance Report | 
        Generated by: {{ auth()->user()->first_name }} {{ auth()->user()->last_name }} | {{ date('Y-m-d H:i:s') }}
    </div>
</body>
</html>
