<table>
    <thead>
        <tr>
            <th colspan="3" style="text-align: center; font-size: 16px; font-weight: bold;">
                {{ auth()->user()->business->name }} - Statement of Profit or Loss
            </th>
        </tr>
        <tr>
            <th colspan="3" style="text-align: center; font-size: 12px; color: #666;">
                Period: {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'today')) }}
            </th>
        </tr>
        <tr>
            <th></th>
            <th></th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <td colspan="2">REVENUE</td>
            <td></td>
        </tr>
        @if(($profitData['report_type'] ?? 'all') == 'all' || ($profitData['report_type'] ?? '') == 'sales')
        <tr>
            <td style="padding-left: 20px;">Product Sales</td>
            <td style="text-align: right;">{{ number_format($profitData['product_revenue'], 2) }}</td>
            <td></td>
        </tr>
        @endif
        @if(($profitData['report_type'] ?? 'all') == 'all' || ($profitData['report_type'] ?? '') == 'services')
        <tr>
            <td style="padding-left: 20px;">Service Revenue</td>
            <td style="text-align: right;">{{ number_format($profitData['service_revenue'], 2) }}</td>
            <td></td>
        </tr>
        @endif
        <tr style="font-weight: bold; color: #3a57e8;">
            <td style="padding-left: 20px;">Net Sales</td>
            <td style="text-align: right;">{{ number_format($profitData['revenue'], 2) }}</td>
            <td></td>
        </tr>

        <tr>
            <th></th>
            <th></th>
            <th></th>
        </tr>

        @if(($profitData['report_type'] ?? 'all') == 'all' || ($profitData['report_type'] ?? '') == 'sales')
        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <td colspan="2">COST OF SALES</td>
            <td></td>
        </tr>
        <tr>
            <td style="padding-left: 20px;">Cost of Goods Sold (COGS)</td>
            <td style="text-align: right; color: #ff0000;">({{ number_format($profitData['cogs'], 2) }})</td>
            <td></td>
        </tr>
        @endif

        <tr style="background-color: #e9ecef; font-weight: bold; font-size: 14px;">
            <td style="padding-left: 10px;">GROSS PROFIT</td>
            <td></td>
            <td style="text-align: right; color: #3a57e8;">{{ number_format($profitData['gross_profit'], 2) }}</td>
        </tr>

        <tr>
            <th></th>
            <th></th>
            <th></th>
        </tr>

        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <td colspan="2">OPERATING EXPENSES</td>
            <td></td>
        </tr>
        <tr>
            <td style="padding-left: 20px;">Administrative Expenses</td>
            <td style="text-align: right; color: #ff0000;">({{ number_format($profitData['expenses'], 2) }})</td>
            <td></td>
        </tr>
        <tr>
            <td style="padding-left: 20px;">Stock Adjustment Losses</td>
            <td style="text-align: right; color: #ff0000;">({{ number_format($profitData['adjustment_losses'], 2) }})</td>
            <td></td>
        </tr>

        <tr>
            <th></th>
            <th></th>
            <th></th>
        </tr>

        <tr style="background-color: #cfe2ff; font-weight: bold; font-size: 16px;">
            <td style="padding-left: 10px;">NET PROFIT / LOSS</td>
            <td></td>
            <td style="text-align: right; {{ $profitData['net_profit'] >= 0 ? 'color: #198754;' : 'color: #dc3545;' }}">
                {{ number_format($profitData['net_profit'], 2) }}
            </td>
        </tr>

        @if($profitData['profit_share_enabled'] ?? false)
        <tr>
            <th></th>
            <th></th>
            <th></th>
        </tr>

        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <td colspan="2">PROFIT SHARING ({{ number_format($profitData['profit_share_percentage'], 1) }}%)</td>
            <td></td>
        </tr>
        <tr>
            <td style="padding-left: 20px;">Profit Share Amount</td>
            <td style="text-align: right; color: #ff0000;">({{ number_format($profitData['profit_share_amount'], 2) }})</td>
            <td></td>
        </tr>

        <tr style="background-color: #e9d5ff; font-weight: bold; font-size: 16px;">
            <td style="padding-left: 10px;">NET PROFIT AFTER PROFIT SHARE</td>
            <td></td>
            <td style="text-align: right; color: #6b21a8;">
                {{ number_format($profitData['net_profit_after_share'], 2) }}
            </td>
        </tr>
        @endif
    </tbody>
</table>