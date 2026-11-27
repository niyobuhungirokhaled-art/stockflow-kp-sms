@php
    $stockUnit = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
    $alternateUnit = ($product->purchaseUnit->short_name ?? null) ?: ($product->purchaseUnit->name ?? '');
    $factor = (float) ($product->purchase_unit_factor ?? 1);
    $price = (float) ($product->current_sell_price ?? $product->sell_price ?? 0);
@endphp
<span>{{ number_format($price, 2) }} {{ business_setting('currency', 'TZS') }} / {{ $stockUnit }}</span>
@if($product->purchaseUnit && $product->purchase_unit_id != $product->unit_id && $factor > 0)
<small style="display: block; font-size: 0.85em; font-weight: normal;" class="{{ ($pdf ?? false) ? '' : 'text-muted' }}">{{ $product->purchase_unit_sell_price !== null ? number_format($product->purchase_unit_sell_price, 2) : '—' }} {{ business_setting('currency', 'TZS') }} / {{ $alternateUnit }}</small>
@endif
