@php
    $stockUnit = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
    $alternateUnit = ($product->purchaseUnit->short_name ?? null) ?: ($product->purchaseUnit->name ?? '');
    $factor = (float) ($product->purchase_unit_factor ?? 1);
@endphp
<span>Stock unit: {{ $stockUnit }}.</span>
@if($product->purchaseUnit && $product->purchase_unit_id != $product->unit_id && $factor > 0)
<span>1 {{ $alternateUnit }} = {{ rtrim(rtrim(number_format($factor, 6, '.', ','), '0'), '.') }} {{ $stockUnit }}. Equivalent quantities use the current product unit ratio.</span>
@endif
