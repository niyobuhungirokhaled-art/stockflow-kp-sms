<!DOCTYPE html>
<html>
<head>
    <title>New Storefront Order</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header { border-bottom: 2px solid #10b981; padding-bottom: 15px; margin-bottom: 20px; }
        .header h2 { margin: 0; color: #10b981; }
        .order-details { margin-bottom: 20px; }
        .order-details p { margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #e5e7eb; padding: 12px; text-align: left; }
        th { background-color: #f3f4f6; color: #4b5563; }
        .total-row { font-weight: bold; font-size: 1.1em; background-color: #f9fafb; }
        .footer { margin-top: 30px; font-size: 0.9em; color: #6b7280; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🎉 New Storefront Order!</h2>
        </div>

        <div class="order-details">
            <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
            <p><strong>Customer:</strong> {{ $order->customer_name ?? ($order->user ? $order->user->name : 'Guest Customer') }}</p>
            @if($order->customer_phone || ($order->user && $order->user->phone))
            <p><strong>Phone:</strong> {{ $order->customer_phone ?? $order->user->phone }}</p>
            @endif
            <p><strong>Payment Method:</strong> {{ ucfirst($order->payment_method ?? 'Cash') }}</p>
            @if($order->transaction_id)
            <p><strong>Transaction ID:</strong> {{ $order->transaction_id }}</p>
            @endif
            <p><strong>Delivery Method:</strong> {{ ucfirst($order->delivery_method ?? 'Pickup') }}</p>
            <p><strong>Customer Note:</strong> {!! nl2br(e($order->note ?? 'None')) !!}</p>
            <p><strong>Status:</strong> Awaiting Confirmation</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                <tr>
                    <td>{{ $item['name'] }}</td>
                    <td>{{ $item['qty'] }}</td>
                    <td>{{ number_format($item['price']) }}</td>
                    <td>{{ number_format($item['price'] * $item['qty']) }}</td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Grand Total (TZS):</td>
                    <td>{{ number_format($order->total_amount) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="footer">
            <p>This is an automated notification from your StockFlow KP Storefront.</p>
            <p>The customer has been redirected to your business WhatsApp to finalize this order.</p>
        </div>
    </div>
</body>
</html>
