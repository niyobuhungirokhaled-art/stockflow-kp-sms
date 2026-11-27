<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Profit and Loss Breakdown</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.5;
            font-size: 13px;
        }

        .header {
            border-bottom: 2px solid #1264f4;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .business-name {
            font-size: 22px;
            font-weight: bold;
            color: #0f172a;
        }

        .report-title {
            font-size: 15px;
            color: #4b5563;
            font-weight: bold;
            margin-top: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .period {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }

        .summary-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .summary-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .summary-value {
            font-size: 32px;
            font-weight: 800;
            margin-top: 5px;
            margin-bottom: 8px;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge-danger {
            background-color: #fef2f2;
            color: #dc3545;
            border: 1px solid #fecaca;
        }

        .badge-success {
            background-color: #ecfdf5;
            color: #198754;
            border: 1px solid #a7f3d0;
        }

        .why-box {
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 25px;
            font-size: 12px;
            line-height: 1.6;
        }

        .why-box-loss {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .why-box-profit {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            padding: 10px 12px;
            text-align: left;
            border-bottom: 2px solid #cbd5e1;
        }

        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .text-end {
            text-align: right;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-success {
            color: #198754;
        }

        .text-purple {
            color: #6d28d9;
        }

        .text-warning {
            color: #d97706;
        }

        .fw-bold {
            font-weight: bold;
        }

        .small {
            font-size: 11px;
            color: #64748b;
        }

        .footer {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <div class="business-name">{{ $business->name }}</div>
        <div class="report-title">Profit & Loss Calculation Statement</div>
        <div class="period">
            Period: {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'this_month')) }} 
            @if(!empty($filters['branch_name']))
                | Branch: {{ $filters['branch_name'] }}
            @endif
        </div>
    </div>

    <!-- Hero Card (Net Profit/Loss) -->
    <div class="summary-card">
        <div class="summary-title">Net Profit / Loss</div>
        <div class="summary-value {{ $currentProfit < 0 ? 'text-danger' : 'text-success' }}">
            {{ $currency }} {{ number_format($currentProfit, 2) }}
        </div>
        @if($currentProfit < 0)
            <span class="badge badge-danger">OPERATING LOSS</span>
        @else
            <span class="badge badge-success">OPERATING PROFIT</span>
        @endif
    </div>

    <!-- Calculations Grid / Table -->
    <div class="section-title">Calculation Details</div>
    <table>
        <thead>
            <tr>
                <th>Component</th>
                <th class="text-end">Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">Total Revenue (A)</td>
                <td class="text-end text-success fw-bold">{{ $currency }} {{ number_format($profitSummary['revenue'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td class="fw-bold">Cost of Goods Sold (B)</td>
                <td class="text-end text-danger fw-bold">- {{ $currency }} {{ number_format($profitSummary['cogs'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td class="fw-bold">Expenses (C)</td>
                <td class="text-end text-warning fw-bold">- {{ $currency }} {{ number_format($profitSummary['expenses'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td class="fw-bold">Adjustment Losses (D)</td>
                <td class="text-end text-purple fw-bold">- {{ $currency }} {{ number_format($profitSummary['adjustment_losses'] ?? 0, 2) }}</td>
            </tr>
            <tr style="background-color: #f8fafc;">
                <td class="fw-bold" style="padding: 12px;">Net Profit / Loss</td>
                <td class="text-end fw-bold {{ $currentProfit < 0 ? 'text-danger' : 'text-success' }}" style="padding: 12px; font-size: 14px;">
                    {{ $currency }} {{ number_format($currentProfit, 2) }}
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Explanation Box -->
    <div class="why-box {{ $currentProfit < 0 ? 'why-box-loss' : 'why-box-profit' }}">
        <strong>{{ $currentProfit < 0 ? 'Why is this a loss?' : 'Why is this a profit?' }}</strong><br>
        @if($currentProfit < 0)
            Your total revenue of <strong>{{ $currency }} {{ number_format($profitSummary['revenue'] ?? 0, 2) }}</strong> was lower than your combined cost of products/services (COGS: <strong>{{ $currency }} {{ number_format($profitSummary['cogs'] ?? 0, 2) }}</strong>), operational expenses (<strong>{{ $currency }} {{ number_format($profitSummary['expenses'] ?? 0, 2) }}</strong>), and stock adjustments (<strong>{{ $currency }} {{ number_format($profitSummary['adjustment_losses'] ?? 0, 2) }}</strong>). This means you are buying/producing items at a higher price than you are selling them, or write-offs are eating into your margins.
        @else
            Congratulations! Your total revenue of <strong>{{ $currency }} {{ number_format($profitSummary['revenue'] ?? 0, 2) }}</strong> successfully exceeded your combined product costs (COGS: <strong>{{ $currency }} {{ number_format($profitSummary['cogs'] ?? 0, 2) }}</strong>), operating expenses (<strong>{{ $currency }} {{ number_format($profitSummary['expenses'] ?? 0, 2) }}</strong>), and stock adjustments (<strong>{{ $currency }} {{ number_format($profitSummary['adjustment_losses'] ?? 0, 2) }}</strong>), resulting in a healthy net margin.
        @endif
    </div>

    <!-- Stock Adjustments Breakdown Section -->
    @if($adjustmentMovements->count() > 0)
        <div class="section-title">Stock Adjustments Breakdown</div>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Date / Time</th>
                    <th>Responsible</th>
                    <th class="text-end">Quantity</th>
                    <th class="text-end">Cost Impact</th>
                </tr>
            </thead>
            <tbody>
                @foreach($adjustmentMovements as $mv)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $mv->product->name ?? 'Unknown Product' }}</div>
                            <span class="small">SKU: {{ $mv->product->sku ?? 'N/A' }}</span>
                            @if($mv->note)
                                <div class="small" style="font-style: italic; margin-top: 3px; color: #475569;">Note: {{ $mv->note }}</div>
                            @endif
                        </td>
                        <td class="small">{{ $mv->created_at->format('d M Y, h:i A') }}</td>
                        <td>{{ $mv->creator->name ?? 'System' }}</td>
                        <td class="text-end text-danger fw-bold">-{{ number_format($mv->quantity) }}</td>
                        <td class="text-end text-danger fw-bold">-{{ $currency }} {{ number_format($mv->total_cost, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Footer -->
    <div class="footer">
        Generated by: {{ auth()->user()->name }} | Date: {{ now()->format('d M Y, h:i A') }} | StockFlow KP Intelligence Report
    </div>
</body>

</html>
