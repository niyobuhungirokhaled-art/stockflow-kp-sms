<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Order - {{ $purchase->purchase_no }}</title>
    <style>
        @page {
            margin: 40px 50px;
        }
        body {
            font-family: 'Helvetica Neue', 'Helvetica', Arial, sans-serif;
            font-size: 13px;
            color: #333;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header {
            width: 100%;
            margin-bottom: 40px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 20px;
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .header td {
            vertical-align: middle;
        }
        .company-name {
            font-size: 26px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .branch-info {
            color: #7f8c8d;
            font-size: 12px;
        }
        .doc-title {
            text-align: right;
            font-size: 24px;
            color: #34495e;
            font-weight: 300;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-meta {
            text-align: right;
            margin-top: 10px;
        }
        .meta-table {
            width: auto;
            float: right;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 3px 10px;
            font-size: 12px;
        }
        .meta-label {
            font-weight: bold;
            color: #7f8c8d;
            text-align: right;
        }
        .meta-value {
            text-align: left;
            color: #2c3e50;
        }
        .info-section {
            width: 100%;
            margin-bottom: 30px;
        }
        .info-section table {
            width: 100%;
        }
        .info-section td {
            vertical-align: top;
            width: 50%;
        }
        .info-box {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #e9ecef;
        }
        .info-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #95a5a6;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .items-table th {
            background-color: #2c3e50;
            color: #ffffff;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 10px;
            text-align: left;
        }
        .items-table th.right {
            text-align: right;
        }
        .items-table th.center {
            text-align: center;
        }
        .items-table td {
            padding: 12px 10px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: top;
        }
        .items-table td.right {
            text-align: right;
        }
        .items-table td.center {
            text-align: center;
        }
        .product-name {
            font-weight: bold;
            color: #2c3e50;
        }
        .product-sku {
            font-size: 11px;
            color: #7f8c8d;
            margin-top: 2px;
        }
        .totals-wrapper {
            width: 100%;
            margin-top: 10px;
        }
        .totals-table {
            width: 320px;
            float: right;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 8px 10px;
            font-size: 13px;
        }
        .totals-label {
            text-align: right;
            color: #7f8c8d;
        }
        .totals-value {
            text-align: right;
            font-weight: bold;
            color: #2c3e50;
        }
        .total-row td {
            border-top: 2px solid #2c3e50;
            padding-top: 12px;
            font-size: 15px;
        }
        .total-row .totals-label {
            color: #2c3e50;
            font-weight: bold;
        }
        .notes-section {
            margin-top: 40px;
            clear: both;
        }
        .footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 30px;
            text-align: center;
            font-size: 11px;
            color: #95a5a6;
            border-top: 1px solid #e9ecef;
            padding-top: 10px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-paid { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status-partial { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .status-due { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .status-draft { background-color: #cce5ff; color: #004085; border: 1px solid #b8daff; }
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
                <td style="width: 50%;">
                    <div class="company-name">{{ $purchase->business->name }}</div>
                    <div class="branch-info">
                        Branch: {{ $purchase->branch->name }}<br>
                        {{ $purchase->business->email ?? '' }}
                    </div>
                </td>
                <td style="width: 50%;">
                    <div class="doc-title">
                        {{ $purchase->store_status === 'draft' ? 'PURCHASE PROPOSAL' : 'PURCHASE ORDER' }}
                    </div>
                    <div class="doc-meta">
                        <table class="meta-table">
                            <tr>
                                <td class="meta-label">Reference #:</td>
                                <td class="meta-value">{{ $purchase->purchase_no }}</td>
                            </tr>
                            <tr>
                                <td class="meta-label">Date:</td>
                                <td class="meta-value">{{ $purchase->purchase_date->format('d M, Y') }}</td>
                            </tr>
                            @if($purchase->due_date)
                            <tr>
                                <td class="meta-label">Due Date:</td>
                                <td class="meta-value">{{ $purchase->due_date->format('d M, Y') }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-section">
        <table>
            <tr>
                <td style="padding-right: 15px;">
                    <div class="info-box">
                        <div class="info-title">Supplier Information</div>
                        <div style="font-size: 14px; font-weight: bold; color: #2c3e50; margin-bottom: 5px;">
                            {{ $purchase->supplier->name ?? 'Walk-in Supplier' }}
                        </div>
                        @if($purchase->supplier)
                            @if($purchase->supplier->phone)<div>{{ $purchase->supplier->phone }}</div>@endif
                            @if($purchase->supplier->email)<div>{{ $purchase->supplier->email }}</div>@endif
                            @if($purchase->supplier->address)<div style="margin-top: 5px;">{{ $purchase->supplier->address }}</div>@endif
                        @endif
                    </div>
                </td>
                <td style="padding-left: 15px;">
                    <div class="info-box">
                        <div class="info-title">Payment & Status</div>
                        <table style="width: 100%; font-size: 13px;">
                            <tr>
                                <td style="padding-bottom: 8px; color: #7f8c8d;">Store Status:</td>
                                <td style="padding-bottom: 8px; text-align: right;">
                                    <span class="status-badge {{ $purchase->store_status === 'draft' ? 'status-draft' : 'status-paid' }}">
                                        {{ strtoupper($purchase->store_status) }}
                                    </span>
                                </td>
                            </tr>
                            @if($purchase->store_status !== 'draft')
                            <tr>
                                <td style="color: #7f8c8d;">Payment Status:</td>
                                <td style="text-align: right;">
                                    @php
                                        $pStatusClass = 'status-due';
                                        if($purchase->status == 'paid') $pStatusClass = 'status-paid';
                                        if($purchase->status == 'partial') $pStatusClass = 'status-partial';
                                    @endphp
                                    <span class="status-badge {{ $pStatusClass }}">
                                        {{ strtoupper($purchase->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 45%;">Item Description</th>
                <th class="center" style="width: 15%;">Quantity</th>
                <th class="right" style="width: 15%;">Unit Cost</th>
                <th class="right" style="width: 20%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchase->items as $index => $item)
            <tr>
                <td style="color: #7f8c8d;">{{ $index + 1 }}</td>
                <td>
                    <div class="product-name">{{ $item->product->name }}</div>
                    @if($item->product->sku)
                        <div class="product-sku">SKU: {{ $item->product->sku }}</div>
                    @endif
                </td>
                <td class="center">{{ format_quantity($item->quantity) }}</td>
                <td class="right">{{ number_format($item->buy_price, 2) }}</td>
                <td class="right">{{ number_format($item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-wrapper clearfix">
        <table class="totals-table">
            <tr>
                <td class="totals-label">Subtotal</td>
                <td class="totals-value">{{ number_format($purchase->subtotal, 2) }}</td>
            </tr>
            @if($purchase->discount > 0)
            <tr>
                <td class="totals-label">Discount</td>
                <td class="totals-value" style="color: #e74c3c;">- {{ number_format($purchase->discount, 2) }}</td>
            </tr>
            @endif
            @if($purchase->tax > 0)
            <tr>
                <td class="totals-label">Tax</td>
                <td class="totals-value">+ {{ number_format($purchase->tax, 2) }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td class="totals-label">Grand Total</td>
                <td class="totals-value">{{ number_format($purchase->total, 2) }} {{ business_setting('currency', 'TZS') }}</td>
            </tr>
            
            @if($purchase->store_status !== 'draft')
            <tr>
                <td colspan="2" style="padding: 10px 0;">
                    <div style="border-top: 1px dashed #bdc3c7;"></div>
                </td>
            </tr>
            <tr>
                <td class="totals-label">Amount Paid</td>
                <td class="totals-value" style="color: #27ae60;">{{ number_format($purchase->paid_amount, 2) }}</td>
            </tr>
            <tr>
                <td class="totals-label">Balance Due</td>
                <td class="totals-value" style="color: #e74c3c;">{{ number_format($purchase->due_amount, 2) }}</td>
            </tr>
            @endif
        </table>
    </div>

    @if($purchase->note)
    <div class="notes-section">
        <div class="info-title">Remarks / Instructions</div>
        <div style="font-size: 13px; color: #34495e; background: #fdfdfd; padding: 10px; border-left: 3px solid #3498db;">
            {{ nl2br(e($purchase->note)) }}
        </div>
    </div>
    @endif

    <div class="footer">
        Generated on {{ now()->format('d M, Y H:i') }} | {{ business_setting('receipt_footer', 'Powered by StockFlow KP') }}
    </div>
</body>
</html>