<table>
    <thead>
        <tr>
            <th colspan="4" style="text-align: center; font-size: 16px; font-weight: bold;">
                {{ auth()->user()->business->name }} - Service Performance Report
            </th>
        </tr>
        <tr>
            <th colspan="4" style="text-align: center; font-size: 12px; color: #666;">
                Branch: {{ $filters['branch_name'] ?? 'All Branches' }} | Period: {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'today')) }}
            </th>
        </tr>
        <tr>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        <tr style="background-color: #e9ecef; font-weight: bold;">
            <th colspan="4">REVENUE BY SERVICE</th>
        </tr>
        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <th>Service Name</th>
            <th style="text-align: center;">Volume</th>
            <th style="text-align: right;">Revenue</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        @foreach($serviceBreakdown as $id => $data)
        <tr>
            <td>{{ $data['name'] }}</td>
            <td style="text-align: center;">{{ $data['count'] }}</td>
            <td style="text-align: right;">{{ number_format($data['revenue'], 2) }}</td>
            <td></td>
        </tr>
        @endforeach
        <tr style="font-weight: bold; background-color: #f8f9fa;">
            <td>TOTALS</td>
            <td style="text-align: center;">{{ $summary['total_count'] }}</td>
            <td style="text-align: right;">{{ number_format($summary['total_revenue'], 2) }}</td>
            <td></td>
        </tr>

        <tr>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        <tr style="background-color: #e9ecef; font-weight: bold;">
            <th colspan="4">RECENT SERVICE RECORDS</th>
        </tr>
        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <th>Date</th>
            <th>Service</th>
            <th>Customer</th>
            <th style="text-align: right;">Total Amount</th>
        </tr>
        @foreach($records as $record)
        <tr>
            <td>{{ $record->requested_date->format('Y-m-d') }}</td>
            <td>{{ $record->service->name }}</td>
            <td>{{ $record->customer->name ?? 'N/A' }}</td>
            <td style="text-align: right;">{{ number_format($record->total_billed_amount, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        <tr style="font-weight: bold;">
            <td colspan="3" style="text-align: right;">TOTAL REVENUE:</td>
            <td style="text-align: right;">{{ number_format($summary['total_revenue'], 2) }}</td>
        </tr>
        <tr style="font-weight: bold;">
            <td colspan="3" style="text-align: right;">TOTAL PAID:</td>
            <td style="text-align: right; color: #198754;">{{ number_format($summary['total_paid'], 2) }}</td>
        </tr>
        <tr style="font-weight: bold;">
            <td colspan="3" style="text-align: right;">TOTAL DUE:</td>
            <td style="text-align: right; color: #dc3545;">{{ number_format($summary['total_due'], 2) }}</td>
        </tr>
    </tfoot>
</table>