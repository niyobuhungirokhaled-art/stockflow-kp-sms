<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $service_request->request_number }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.4;
            font-size: 12px;
        }

        .header {
            border-bottom: 2px solid #3a57e8;
            padding-bottom: 15px;
            margin-bottom: 20px;
            width: 100%;
        }

        .header table {
            width: 100%;
            border: none;
        }

        .header td {
            border: none;
            padding: 0;
        }

        .business-details {
            text-align: right;
        }

        .business-name {
            font-size: 22px;
            font-weight: bold;
            color: #3a57e8;
            margin-bottom: 5px;
        }

        .invoice-title {
            font-size: 28px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .customer-info {
            margin-bottom: 20px;
        }

        .customer-info h4 {
            margin-bottom: 5px;
            color: #444;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table.items th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: left;
            padding: 10px;
            border-bottom: 2px solid #000;
        }

        table.items td {
            padding: 10px;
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

        .totals {
            width: 50%;
            float: right;
        }

        .totals table td {
            padding: 8px;
            border: none;
        }

        .totals table tr.total td {
            border-top: 2px solid #000;
            font-weight: bold;
            font-size: 14px;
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

        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }
    </style>
</head>

<body>
    <div class="header">
        <table>
            <tr>
                <td style="vertical-align: top;">
                    <div class="invoice-title">INVOICE</div>
                    <div style="margin-top: 10px;">
                        <strong>Invoice No:</strong> INV-{{ $service_request->request_number }}<br>
                        <strong>Date:</strong> {{ date('Y-m-d') }}<br>
                        <strong>Due Date:</strong> {{ date('Y-m-d', strtotime('+7 days')) }}
                    </div>
                </td>
                <td class="business-details" style="vertical-align: top;">
                    <div class="business-name">{{ $business->name }}</div>
                    <div>{{ $business->phone ?? 'Phone N/A' }}</div>
                    <div>{{ $business->email ?? 'Email N/A' }}</div>
                    @if($service_request->branch)
                        <div style="margin-top: 5px; color: #666;">Branch: {{ $service_request->branch->name }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="customer-info">
        <h4>Bill To</h4>
        @if($service_request->customer)
            <strong>{{ $service_request->customer->name }}</strong><br>
            @if($service_request->customer->phone) {{ $service_request->customer->phone }}<br> @endif
            @if($service_request->customer->email) {{ $service_request->customer->email }}<br> @endif
            @if($service_request->customer->address) {{ $service_request->customer->address }}<br> @endif
        @else
            <em>Walk-in / Unregistered Customer</em>
        @endif
    </div>

    <div style="margin-bottom: 20px;">
        <strong>Service Provided:</strong> {{ $service_request->service->name ?? 'N/A' }}<br>
        <strong>Completion Date:</strong> {{ $service_request->updated_at->format('Y-m-d') }}<br>
        @if($service_request->problem)
            <strong>Description:</strong> {{ $service_request->problem }}
        @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <!-- Labor / Base Service Cost -->
            <tr>
                <td>
                    {{ $service_request->service->name ?? 'Service Labor Cost' }}
                </td>
                <td class="text-center">1</td>
                <td class="text-end">{{ number_format($service_request->base_service_charge, 2) }}</td>
                <td class="text-end">{{ number_format($service_request->base_service_charge, 2) }}</td>
            </tr>

            @foreach($service_request->products as $material)
            <tr>
                <td>{{ $material->name }} @if(!$material->pivot->is_billable)({{ __('service_request_show.included') }})@endif</td>
                <td class="text-center">{{ $material->pivot->input_quantity ?? $material->pivot->quantity }} {{ $material->pivot->input_unit_name ?? $material->unit?->short_name }}</td>
                <td class="text-end">{{ number_format($material->pivot->is_billable ? ($material->pivot->input_price ?? $material->pivot->unit_price) : 0, 2) }}</td>
                <td class="text-end">{{ number_format($material->pivot->is_billable ? $material->pivot->quantity * $material->pivot->unit_price : 0, 2) }}</td>
            </tr>
            @endforeach
            @foreach($service_request->external_materials ?? [] as $material)
            <tr>
                <td>{{ $material['name'] }} ({{ __('external_materials.' . $material['source']) }})</td>
                <td class="text-center">{{ $material['quantity'] }}</td>
                <td class="text-end">{{ number_format($material['source'] === 'customer' ? 0 : $material['unit_price'], 2) }}</td>
                <td class="text-end">{{ number_format($material['source'] === 'customer' ? 0 : $material['quantity'] * $material['unit_price'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="clearfix">
        <div class="totals">
            <table style="width: 100%;">
                <tr>
                    <td class="text-end">Service charge:</td>
                    <td class="text-end" style="width: 100px;">{{ number_format($service_request->base_service_charge, 2) }}</td>
                </tr>
                <tr>
                    <td class="text-end">Material charges:</td>
                    <td class="text-end">{{ number_format($service_request->billable_materials_price, 2) }}</td>
                </tr>
                <tr class="total">
                    <td class="text-end">Total Billed:</td>
                    <td class="text-end">{{ number_format($service_request->total_billed_amount, 2) }} {{ business_setting('currency', 'TZS') }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div style="margin-top: 50px;">
        <strong>Terms & Conditions</strong><br>
        <span style="color: #666; font-size: 10px;">Payment is due within 7 days. Thank you for your business!</span>
    </div>

    <div class="footer">
        Generated on {{ date('Y-m-d H:i') }} | {{ $business->name }}
    </div>
</body>
</html>
