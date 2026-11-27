<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('batch_prices.report_title') }}</title>
<style>
    @page { margin: 30px 32px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #263449; line-height: 1.5; }
    h1 { font-size: 19px; color: #173e72; margin: 0 0 8px; }
    h2 { font-size: 13px; margin: 18px 0 6px; }
    h3 { font-size: 11px; margin: 12px 0 5px; }
    .muted { color: #607088; font-size: 9px; }
    .metadata { padding: 10px; background: #eff4fb; margin: 12px 0; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; table-layout: fixed; }
    th, td { text-align: left; padding: 6px; border: 1px solid #dce3ed; vertical-align: top; overflow-wrap: break-word; }
    th { background: #eff4fb; font-size: 9px; }
    .batch-title { border-bottom: 2px solid #173e72; padding-bottom: 5px; }
</style>
</head>
<body>
<h1>{{ __('batch_prices.report_title') }}</h1>
<strong>{{ $business->name }}</strong>
<div class="muted">{{ __('batch_prices.generated_at') }}: {{ $generatedAt->format('d/m/Y H:i') }} (EAT)</div>
<div class="metadata">
    @if($changedOnly)<div><strong>{{ __('batch_prices.changed_products') }}</strong></div>@endif
    <div><strong>{{ __('batch_prices.search') }}:</strong> {{ $search ?: '—' }}</div>
    <div><strong>{{ __('batch_prices.branch') }}:</strong> {{ $branchName ?? ($branchId ?? __('batch_prices.all_branches')) }}</div>
</div>
@forelse($batches as $batch)
    @php
        $unit = $batch->product?->unit?->short_name ?: $batch->product?->unit?->name;
        $currency = business_setting('currency', 'TZS');
        $price = fn ($value) => rtrim(rtrim(number_format((float) $value, 6, '.', ','), '0'), '.') . ' ' . $currency;
    @endphp
    <h2 class="batch-title">{{ $batch->product?->name }} · #{{ $batch->id }}</h2>
    <table>
        <tr><th>{{ __('batch_prices.batch') }}</th><td>{{ $batch->purchase?->purchase_no ?: __('batch_prices.opening') }}</td><th>{{ __('batch_prices.branch') }}</th><td>{{ $batch->branch?->name ?: __('batch_prices.not_recorded') }}</td></tr>
        <tr><th>{{ __('batch_prices.supplier') }}</th><td>{{ $batch->purchase?->supplier?->name ?: __('batch_prices.not_recorded') }}</td><th>{{ __('batch_prices.received_date') }}</th><td>{{ $batch->purchase?->purchase_date?->format('d/m/Y') ?: __('batch_prices.not_recorded') }}</td></tr>
        <tr><th>{{ __('batch_prices.entered_by') }}</th><td>{{ $batch->purchase?->creator?->name ?: __('batch_prices.not_recorded') }}</td><th>{{ __('batch_prices.entered_at') }}</th><td>{{ ($batch->purchase?->created_at ?? $batch->created_at)?->format('d/m/Y H:i') ?: __('batch_prices.not_recorded') }}</td></tr>
        <tr><th>{{ __('batch_prices.original_quantity') }}</th><td>{{ format_quantity($batch->quantity) }} {{ $unit }}</td><th>{{ __('batch_prices.remaining') }}</th><td>{{ format_quantity($batch->remaining_qty) }} {{ $unit }}</td></tr>
        <tr><th>{{ __('batch_prices.invoice_price') }}</th><td>{{ $price($batch->buy_price) }} / {{ $unit }}</td><th>{{ __('batch_prices.price') }}</th><td>{{ $price($batch->effective_buy_price) }} / {{ $unit }}</td></tr>
        <tr><th>{{ __('batch_prices.total_cost') }}</th><td>{{ number_format($batch->subtotal, 2) }} {{ $currency }}</td><th>{{ __('batch_prices.remaining_value') }}</th><td>{{ number_format($batch->remaining_qty * $batch->effective_buy_price, 2) }} {{ $currency }}</td></tr>
    </table>
    @if($batch->priceAdjustments->isNotEmpty())
    <h3>{{ __('batch_prices.history') }}</h3>
    <table>
        <thead><tr><th style="width: 22%">{{ __('batch_prices.date') }}</th><th style="width: 45%">{{ __('batch_prices.history') }}</th><th>{{ __('batch_prices.entered_by') }}</th></tr></thead>
        <tbody>@foreach($batch->priceAdjustments as $change)
        <tr>
            <td>{{ $change->created_at->format('d/m/Y H:i') }}</td>
            <td><strong>{{ __('batch_prices.change_note', ['old' => $price($change->old_price), 'new' => $price($change->new_price)]) }}</strong><br>{{ __('batch_prices.remaining') }}: {{ format_quantity($change->remaining_qty) }} {{ $unit }}<br>{{ __('batch_prices.reason') }}: {{ $change->reason }}</td>
            <td>{{ $change->creator?->name ?: __('batch_prices.not_recorded') }}</td>
        </tr>
        @endforeach</tbody>
    </table>
    @endif
    @if($batch->stockAdjustments->isNotEmpty())
    <h3>{{ __('batch_prices.stock_history') }}</h3>
    <table>
        <thead><tr><th style="width: 22%">{{ __('batch_prices.date') }}</th><th style="width: 45%">{{ __('batch_prices.stock_history') }}</th><th>{{ __('batch_prices.entered_by') }}</th></tr></thead>
        <tbody>@foreach($batch->stockAdjustments as $change)
        <tr>
            <td>{{ $change->created_at->format('d/m/Y H:i') }}</td>
            <td><strong>{{ __('batch_prices.stock_note', ['old' => format_quantity($change->old_quantity) . ' ' . $unit, 'new' => format_quantity($change->new_quantity) . ' ' . $unit]) }}</strong><br>{{ __('batch_prices.reason') }}: {{ $change->reason }}</td>
            <td>{{ $change->creator?->name ?: __('batch_prices.not_recorded') }}</td>
        </tr>
        @endforeach</tbody>
    </table>
    @endif
    @if($batch->priceAdjustments->isEmpty() && $batch->stockAdjustments->isEmpty())
        <p class="muted">{{ __('batch_prices.no_changes') }}</p>
    @endif
@empty
    <p>{{ __('batch_prices.empty') }}</p>
@endforelse
</body>
</html>
