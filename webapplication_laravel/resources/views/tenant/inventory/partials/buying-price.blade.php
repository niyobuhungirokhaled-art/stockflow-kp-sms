@php
    $displayBuyingPrice = $product->activeRecipe
        ? $product->average_buy_price
        : ($product->active_batch_buy_price ?? $product->buy_price);
    $showAverageCost = !$product->activeRecipe
        && $product->average_buy_price !== null
        && abs((float) $product->average_buy_price - (float) $displayBuyingPrice) >= 0.005;
@endphp
<span class="fw-bold text-primary" style="font-size: 13.5px;" data-buying-price="{{ number_format((float) $displayBuyingPrice, 2, '.', '') }}">{{ number_format($displayBuyingPrice, 2) }}</span>
<span class="small text-muted fw-normal" style="font-size: 11px;">{{ $currency }} / {{ $stockUnitLabel }}</span>
@if($showAverageCost)
    <small class="d-block text-muted" style="font-size: 10px;">{{ __('messages.average_stock_cost') }}: {{ number_format($product->average_buy_price, 2) }} {{ $currency }} / {{ $stockUnitLabel }}</small>
@endif
