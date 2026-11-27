<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $transfer->status === 'completed' ? __('messages.goods_received_note') : __('messages.dispatch_note') }} - {{ $transfer->transfer_number }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.5;
            font-size: 13px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1264f4;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .business-name {
            font-size: 20px;
            font-weight: bold;
            color: #1264f4;
            margin-bottom: 5px;
        }
        .report-title {
            font-size: 15px;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 5px;
        }
        .box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.items-table th {
            background-color: #1264f4;
            color: white;
            text-align: left;
            padding: 8px 10px;
            font-size: 11px;
            text-transform: uppercase;
        }
        table.items-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #eee;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .total-row {
            background-color: #edf4ff;
            font-weight: bold;
        }
        .grand-total-row {
            background-color: #dbeafe;
            font-weight: bold;
            font-size: 14px;
        }
        .signatures {
            margin-top: 40px;
            width: 100%;
        }
        .signatures td {
            width: 50%;
            vertical-align: top;
            padding-top: 30px;
        }
        .sig-line {
            border-top: 1px solid #333;
            width: 80%;
            margin-top: 40px;
            padding-top: 5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="business-name">{{ auth()->user()->business->name }}</div>
        <div class="report-title">{{ $transfer->status === 'completed' ? __('messages.goods_received_note') : __('messages.dispatch_note') }}</div>
        <div>Transfer #: <strong>{{ $transfer->transfer_number }}</strong></div>
    </div>

    <table class="meta-table">
        <tr>
            <td width="50%">
                <div class="box">
                    <strong style="color: #1264f4;">{{ strtoupper(__('messages.from_branch')) }}:</strong><br>
                    <strong>{{ $transfer->fromBranch?->name }}</strong><br>
                    {{ __('messages.sender') }}: {{ $transfer->sender?->name ?? 'System' }}<br>
                    {{ __('messages.date') }}: {{ $transfer->dispatched_at ? $transfer->dispatched_at->format('Y-m-d H:i') : $transfer->created_at->format('Y-m-d H:i') }}
                </div>
            </td>
            <td width="50%">
                <div class="box">
                    <strong style="color: #16a34a;">{{ strtoupper(__('messages.to_branch')) }}:</strong><br>
                    <strong>{{ $transfer->toBranch?->name }}</strong><br>
                    {{ __('messages.receiver') }}: {{ $transfer->receiver?->name ?? __('messages.awaiting_receipt') }}<br>
                    {{ __('messages.status') }}: <strong>{{ strtoupper($transfer->status) }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="45%">{{ __('messages.product') }}</th>
                <th width="15%" class="text-center">{{ __('messages.sent_qty') }}</th>
                <th width="15%" class="text-center">{{ __('messages.received_qty') }}</th>
                <th width="20%" class="text-end">{{ __('messages.total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transfer->items as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>
                    <strong>{{ $item->product?->name }}</strong><br>
                    <small style="color: #777;">SKU: {{ $item->product?->sku ?? '-' }}</small>
                </td>
                <td class="text-center fw-bold">{{ format_quantity($item->quantity_sent) }} {{ $item->product?->unit?->name }}
                    @if($item->input_unit_name && (float) $item->conversion_factor != 1)<br><small>{{ format_quantity($item->input_quantity) }} {{ $item->input_unit_name }}</small>@endif</td>
                <td class="text-center fw-bold">{{ $item->quantity_received !== null ? format_quantity($item->quantity_received) : '-' }} {{ $item->product?->unit?->name }}</td>
                <td class="text-end fw-bold">{{ number_format($item->total_cost, 2) }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2" class="fw-bold">{{ __('messages.subtotal_cost') }}</td>
                <td class="text-center fw-bold">{{ format_quantity($transfer->total_sent_quantity) }}</td>
                <td class="text-center fw-bold">{{ $transfer->total_received_quantity ? format_quantity($transfer->total_received_quantity) : '-' }}</td>
                <td class="text-end fw-bold">{{ number_format($transfer->total_cost, 2) }} {{ $currency }}</td>
            </tr>
            @if(($transfer->shipping_cost ?? 0) > 0)
            <tr>
                <td colspan="4" class="fw-bold">{{ __('messages.shipping_cost') }}</td>
                <td class="text-end fw-bold">{{ number_format($transfer->shipping_cost, 2) }} {{ $currency }}</td>
            </tr>
            @endif
            <tr class="grand-total-row">
                <td colspan="4" class="fw-bold">{{ __('messages.grand_total_cost') }}</td>
                <td class="text-end fw-bold">{{ number_format($transfer->total_cost + ($transfer->shipping_cost ?? 0), 2) }} {{ $currency }}</td>
            </tr>
        </tbody>
    </table>

    @if($transfer->notes)
    <div class="box" style="margin-bottom: 20px;">
        <strong>{{ __('messages.notes_instructions') }}:</strong><br>
        {{ $transfer->notes }}
    </div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line">
                    {{ __('messages.sender_signature') }}<br>
                    {{ __('messages.name') }}: {{ $transfer->sender?->name }}
                </div>
            </td>
            <td>
                <div class="sig-line">
                    {{ __('messages.receiver_signature') }}<br>
                    {{ __('messages.name') }}: {{ $transfer->receiver?->name ?? '____________________' }}
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
