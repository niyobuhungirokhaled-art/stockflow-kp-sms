<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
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

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #fff;
            background-color: #000;
        }
        .bg-success { background-color: #28a745; }
        .bg-danger { background-color: #dc3545; }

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
                    <div class="invoice-title">RECEIPT</div>
                    <div style="margin-top: 10px;">
                        <strong>Order No:</strong> #{{ $order->order_number }}<br>
                        <strong>Date:</strong> {{ $order->created_at->format('Y-m-d H:i') }}<br>
                        <strong>Status:</strong> 
                        @if($order->payment_status == 'paid')
                            <span class="badge bg-success">PAID</span>
                        @else
                            <span class="badge bg-danger">UNPAID</span>
                        @endif
                    </div>
                </td>
                <td class="business-details" style="vertical-align: top;">
                    <div class="business-name">{{ $business->name }}</div>
                    <div>{{ $business->phone ?? 'Phone N/A' }}</div>
                    <div>{{ $business->email ?? 'Email N/A' }}</div>
                    @if($order->branch)
                        <div style="margin-top: 5px; color: #666;">Branch: {{ $order->branch->name }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="customer-info">
        <h4>Customer Details</h4>
        @if($order->customer_name || $order->user)
            <strong>{{ $order->customer_name ?? $order->user->name }}</strong><br>
            @if($order->customer_phone || ($order->user && $order->user->phone)) 
                {{ $order->customer_phone ?? $order->user->phone }}<br> 
            @endif
        @else
            <em>Walk-in / Unregistered Customer</em><br>
        @endif

        @if($order->table)
            <div style="margin-top: 5px;">
                <strong>Table:</strong> {{ $order->table->table_number }}
            </div>
        @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
            <tr>
                <td>{{ $item->product->name ?? 'Unknown Item' }}</td>
                <td class="text-center">{{ $item->quantity }}</td>
                <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-end fw-bold">{{ number_format($item->total_price, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="clearfix">
        <div class="totals">
            <table style="width: 100%;">
                <tr class="total">
                    <td class="text-end">Grand Total:</td>
                    <td class="text-end">{{ number_format($order->total_amount, 2) }} {{ business_setting('currency', 'TZS') }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div style="margin-top: 50px;">
        <strong>Thank you for visiting!</strong><br>
        <span style="color: #666; font-size: 10px;">Please keep this receipt for your records.</span>
    </div>

    <div class="footer">
        Generated on {{ date('Y-m-d H:i') }} | {{ $business->name }}
    </div>
</body>
</html>
