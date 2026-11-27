<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Profit and Loss Report</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.5;
            font-size: 13px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #3a57e8;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .business-name {
            font-size: 20px;
            font-weight: bold;
            color: #3a57e8;
            margin-bottom: 5px;
        }

        .report-title {
            font-size: 16px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .period {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .section-header {
            background-color: #f8f9fa;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            color: #666;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        .text-end {
            text-align: right;
        }

        .fw-bold {
            font-weight: bold;
        }

        .ps-5 {
            padding-left: 40px;
        }

        .total-row {
            background-color: #f1f4ff;
            font-weight: bold;
            font-size: 15px;
            color: #3a57e8;
        }

        .grand-total {
            background-color: #3a57e8;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-success {
            color: #198754;
        }

        .footer {
            position: fixed;
            bottom: 30px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 10px;
            color: #aaa;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="business-name">{{ auth()->user()->business->name }}</div>
        <div class="report-title">Statement of Profit or Loss</div>
        <div class="period">Period: {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'today')) }} | Branch: {{ $filters['branch_name'] ?? 'All Branches' }}</div>
    </div>

    <table>
        <tbody>
            <tr class="section-header">
                <td colspan="2">Revenue</td>
            </tr>
            @if(($profitData['report_type'] ?? 'all') == 'all' || ($profitData['report_type'] ?? '') == 'sales')
            <tr>
                <td class="ps-5">Product Sales</td>
                <td class="text-end fw-bold">{{ number_format($profitData['product_revenue'], 2) }}</td>
            </tr>
            @endif
            @if(($profitData['report_type'] ?? 'all') == 'all' || ($profitData['report_type'] ?? '') == 'services')
            <tr>
                <td class="ps-5">Service Revenue</td>
                <td class="text-end fw-bold">{{ number_format($profitData['service_revenue'], 2) }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td class="ps-5">Net Sales</td>
                <td class="text-end">{{ number_format($profitData['revenue'], 2) }}</td>
            </tr>

            <tr style="height: 10px;">
                <td></td>
                <td></td>
            </tr>

            @if(($profitData['report_type'] ?? 'all') == 'all' || ($profitData['report_type'] ?? '') == 'sales')
            <tr class="section-header">
                <td colspan="2">Cost of Sales</td>
            </tr>
            <tr>
                <td class="ps-5">Cost of Goods Sold (COGS)</td>
                <td class="text-end fw-bold text-danger">({{ number_format($profitData['cogs'], 2) }})</td>
            </tr>
            @endif

            <tr class="total-row" style="background-color: #e9ecef;">
                <td>Gross Profit</td>
                <td class="text-end">{{ number_format($profitData['gross_profit'], 2) }}</td>
            </tr>

            <tr style="height: 10px;">
                <td></td>
                <td></td>
            </tr>

            <tr class="section-header">
                <td colspan="2">Operating Expenses</td>
            </tr>
            <tr>
                <td class="ps-5">Administrative Expenses</td>
                <td class="text-end fw-bold text-danger">({{ number_format($profitData['expenses'], 2) }})</td>
            </tr>
            <tr>
                <td class="ps-5">Stock Adjustment Losses</td>
                <td class="text-end fw-bold text-danger">({{ number_format($profitData['adjustment_losses'], 2) }})</td>
            </tr>

            <tr style="height: 20px;">
                <td></td>
                <td></td>
            </tr>

            <tr class="grand-total">
                <td style="padding: 20px;">Net Profit / Loss</td>
                <td class="text-end" style="padding: 20px;">
                    {{ number_format($profitData['net_profit'], 2) }} {{ business_setting('currency', 'TZS') }}
                </td>
            </tr>

            @if($profitData['profit_share_enabled'] ?? false)
            <tr style="height: 10px;">
                <td></td>
                <td></td>
            </tr>

            <tr class="section-header">
                <td colspan="2">Profit Sharing ({{ number_format($profitData['profit_share_percentage'], 1) }}%)</td>
            </tr>
            <tr>
                <td class="ps-5">Profit Share Amount</td>
                <td class="text-end fw-bold text-danger">({{ number_format($profitData['profit_share_amount'], 2) }})</td>
            </tr>

            <tr class="grand-total" style="background-color: #6b21a8;">
                <td style="padding: 20px;">Net Profit After Profit Share</td>
                <td class="text-end" style="padding: 20px;">
                    {{ number_format($profitData['net_profit_after_share'], 2) }} {{ business_setting('currency', 'TZS') }}
                </td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        {{ business_setting('receipt_footer', 'Business intelligence report generated for decision support.') }}
        <br>
        Processed by: {{ auth()->user()->name }} | Generated on: {{ date('Y-m-d H:i:s') }}
    </div>
</body>

</html>