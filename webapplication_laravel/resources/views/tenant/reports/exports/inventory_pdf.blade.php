<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Inventory Stock Report</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.4;
            font-size: 11px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #3a57e8;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .business-name {
            font-size: 18px;
            font-weight: bold;
            color: #3a57e8;
            margin-bottom: 3px;
        }

        .report-title {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .metadata {
            font-size: 10px;
            color: #888;
            margin-top: 5px;
        }

        .summary-cards {
            width: 100%;
            margin-bottom: 20px;
        }

        .summary-card {
            padding: 10px;
            text-align: center;
            border: 1px solid #eee;
            border-radius: 5px;
        }

        .summary-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #888;
            margin-bottom: 5px;
        }

        .summary-value {
            font-size: 14px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: left;
            padding: 8px 10px;
            border-bottom: 2px solid #000;
            font-size: 10px;
        }

        td {
            padding: 8px 10px;
            border-bottom: 1px solid #eee;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-danger {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .badge-warning {
            background-color: #fef3c7;
            color: #d97706;
        }

        .badge-success {
            background-color: #ecfdf5;
            color: #059669;
        }

        .footer {
            position: fixed;
            bottom: 30px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9px;
            color: #aaa;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="business-name">{{ auth()->user()->business->name }}</div>
        <div class="report-title">Inventory Health & Stock Overview</div>
        <div class="metadata">
            Branch: {{ $filters['branch_name'] ?? 'All Branches' }} |
            Status Filter: {{ ucfirst(str_replace('_', ' ', $filters['status'] ?? 'all inventory')) }} |
            Generated: {{ date('Y-m-d H:i') }}
        </div>
    </div>

    <table class="summary-cards">
        <tr>
            <td class="summary-card" style="width: 25%;">
                <div class="summary-label">Total Items</div>
                <div class="summary-value">{{ $summary['total_items'] }}</div>
            </td>
            <td class="summary-card" style="width: 25%;">
                <div class="summary-label">Stock Value</div>
                <div class="summary-value text-success">{{ number_format($summary['total_stock_value'], 2) }}</div>
            </td>
            <td class="summary-card" style="width: 25%;">
                <div class="summary-label">Low Stock</div>
                <div class="summary-value text-warning">{{ $summary['low_stock_count'] }}</div>
            </td>
            <td class="summary-card" style="width: 25%;">
                <div class="summary-label">Out of Stock</div>
                <div class="summary-value text-danger">{{ $summary['out_of_stock_count'] }}</div>
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Category</th>
                <th class="text-center">Qty</th>
                <th class="text-center">Alert</th>
                <th class="text-end">Sell Price</th>
                <th class="text-center">Status</th>
                <th class="text-end">Potential Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
            @php
                $remainingSerials = collect($product->serials ?? [])
                    ->filter(fn ($serial) => ($serial->status ?? 'in_stock') === 'in_stock')
                    ->map(function ($serial) {
                        $vals = collect($serial->identifiers ?? [])
                            ->pluck('identifier')
                            ->map(fn ($v) => trim((string) $v))
                            ->filter()
                            ->values();
                        return $vals->implode(' / ');
                    })
                    ->filter()
                    ->values();
            @endphp
            <tr>
                <td>
                    <span class="fw-bold">{{ $product->name }}</span>
                    @if($remainingSerials->isNotEmpty())
                        <div style="font-size: 9px; color: #047857; margin-top: 3px; font-family: monospace;">
                            <strong>IMEI / Serial ({{ $remainingSerials->count() }}):</strong>
                            {{ $remainingSerials->implode(', ') }}
                        </div>
                    @endif
                </td>
                <td>{{ $product->category->name ?? 'N/A' }}</td>
                <td class="text-center fw-bold">@include('tenant.inventory.partials.quantity', ['quantity' => $product->quantity, 'pdf' => true])</td>
                <td class="text-center text-muted">@include('tenant.inventory.partials.quantity', ['quantity' => $product->alert_quantity, 'pdf' => true])</td>
                <td class="text-end">@include('tenant.reports.partials.unit-price', ['pdf' => true])</td>
                <td class="text-center">
                    @if((float) $product->quantity <= 0)
                        <span class="badge badge-danger">Out of Stock</span>
                        @elseif((float) $product->quantity <= (float) $product->alert_quantity)
                            <span class="badge badge-warning">Low Stock</span>
                            @else
                            <span class="badge badge-success">Healthy</span>
                            @endif
                </td>
                <td class="text-end fw-bold">
                    {{ number_format((float) ($product->potential_sales_value ?? 0), 2) }}
                    <small style="display: block; font-weight: normal;">{{ __('product_units.value_basis', ['unit' => ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs')]) }}</small>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        {{ business_setting('receipt_footer', 'Efficient inventory management is the key to retail success.') }}
        <br>
        Processed by: {{ auth()->user()->name }} | {{ business_setting('currency', 'TZS') }}
    </div>
</body>

</html>
