@php
    $stockUnit = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
    $alternateUnit = ($product->purchaseUnit->short_name ?? null) ?: ($product->purchaseUnit->name ?? '');
    $factor = (float) ($product->purchase_unit_factor ?? 1);
    $showAlternate = $product->purchaseUnit && $product->purchase_unit_id != $product->unit_id && $factor > 0;
@endphp
<span>{{ $prefix ?? '' }}{{ format_quantity($quantity) }} {{ $stockUnit }}</span>
@if($showAlternate)
<small style="display: block; font-size: 0.85em; font-weight: normal;" class="{{ ($pdf ?? false) ? '' : 'text-muted' }}">= {{ $prefix ?? '' }}{{ format_quantity((float) $quantity / $factor) }} {{ $alternateUnit }}</small>
@endif
