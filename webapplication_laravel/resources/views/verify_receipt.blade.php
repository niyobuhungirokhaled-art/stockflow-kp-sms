<!DOCTYPE html>
@php
    $money = fn ($amount) => number_format((float) $amount, 0);
    $qty = fn ($amount) => ((float) $amount == (int) $amount)
        ? number_format((float) $amount, 0)
        : number_format((float) $amount, 2);
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Receipt - {{ $sale->sale_no }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6; color: #1f2937; margin: 0; padding: 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .receipt-card { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); max-width: 400px; width: 100%; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px dashed #e5e7eb; padding-bottom: 20px; }
        .header-icon { font-size: 40px; color: #10b981; margin-bottom: 10px; }
        .business-name { font-size: 24px; font-weight: bold; margin: 0; color: #111827; }
        .verified-badge { display: inline-block; background-color: #d1fae5; color: #065f46; padding: 4px 12px; border-radius: 9999px; font-size: 14px; font-weight: bold; margin-top: 10px; border: 1px solid #34d399; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .info-label { color: #6b7280; font-weight: 600; }
        .info-value { font-weight: bold; text-align: right; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 20px; margin-bottom: 20px; font-size: 14px; }
        .items-table th, .items-table td { padding: 8px 0; text-align: left; border-bottom: 1px solid #f3f4f6; }
        .items-table th { color: #6b7280; font-weight: 600; }
        .items-table td.qty { text-align: center; }
        .items-table td.price { text-align: right; }
        .total-row { display: flex; justify-content: space-between; margin-top: 8px; font-size: 14px; }
        .total-row strong { font-size: 16px; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="receipt-card">
        <div class="header">
            <div class="header-icon">✅</div>
            <h1 class="business-name">{{ $sale->business->name ?? 'StockFlow KP' }}</h1>
            <div class="verified-badge">Valid Receipt</div>
        </div>

        <div class="info-row">
            <span class="info-label">Receipt No:</span>
            <span class="info-value">{{ $sale->sale_no }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Branch:</span>
            <span class="info-value">{{ $sale->branch->name ?? '-' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Customer:</span>
            <span class="info-value">{{ $sale->customer->name ?? 'Walk-in Customer' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Date:</span>
            <span class="info-value">{{ \Carbon\Carbon::parse($sale->sale_date)->format('d M Y, h:i A') }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Sold By:</span>
            <span class="info-value">{{ $sale->creator->name ?? 'Unknown' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Amount:</span>
            <span class="info-value">{{ $money($sale->total) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Payment Status:</span>
            <span class="info-value">{{ strtoupper($sale->payment_status) }}</span>
        </div>

        <h3 style="margin-top: 25px; margin-bottom: 10px; font-size: 16px; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px;">Items Sold</h3>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="qty">Qty</th>
                    <th class="price">Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $receiptItemCount = max(1, $sale->items->count());
                    $roundedAdditionalCharges = round((float) ($sale->additional_charges ?? 0));
                    $additionalChargeBase = intdiv((int) $roundedAdditionalCharges, $receiptItemCount);
                    $additionalChargeRemainder = (int) $roundedAdditionalCharges % $receiptItemCount;
                    $displaySubtotal = round((float) $sale->subtotal + $roundedAdditionalCharges);
                @endphp
                @forelse($sale->items as $item)
                    @php
                        $chargeShare = $additionalChargeBase + ($additionalChargeRemainder > 0 ? 1 : 0);
                        if ($additionalChargeRemainder > 0) {
                            $additionalChargeRemainder -= 1;
                        }
                        $displayLineTotal = round((float) $item->subtotal + $chargeShare);
                    @endphp
                    <tr>
                        <td>{{ $item->product_name ?? ($item->product->name ?? ($item->service->name ?? 'Unknown Item')) }}</td>
                        <td class="qty">{{ $qty($item->quantity) }}</td>
                        <td class="price">{{ $money($displayLineTotal) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align: center; color: #9ca3af;">No items found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="total-row"><span>Subtotal</span><span>{{ $money($displaySubtotal ?? $sale->subtotal) }}</span></div>
        @if((float) ($sale->discount ?? 0) > 0)
        <div class="total-row"><span>Discount</span><span>-{{ $money($sale->discount) }}</span></div>
        @endif
        @if((float) ($sale->tax ?? 0) > 0)
        <div class="total-row"><span>Tax</span><span>+{{ $money($sale->tax) }}</span></div>
        @endif
        <div class="total-row" style="border-top: 1px solid #e5e7eb; padding-top: 10px;"><strong>Total</strong><strong>{{ $money($sale->total) }}</strong></div>

        <div style="text-align: center; margin-bottom: 20px;">
            <a href="https://dukalangu.stockflow.world/store/{{ $sale->branch_id ?? $sale->business_id }}" target="_blank" style="display: inline-block; background-color: #2563eb; color: #ffffff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 14px;">
                🛒 Visit Our Online Store
            </a>
        </div>

        <div class="footer">
            Verified securely by StockFlow World<br>
            {{ date('Y') }} &copy; StockFlow KP
        </div>
    </div>
</body>
</html>
