@php
    $currency = $currency ?? business_setting('currency', 'TZS');
    $storageBaseUrl = rtrim(Storage::url(''), '/') . '/';
@endphp
@foreach($products as $product)
    @php
        $stock = (float) ($product->branch_stock_quantity ?? ($product->relationLoaded('stocks') ? ($product->stocks->first()->quantity ?? 0) : 0));
        $hasImage = !empty($product->image);
        $imageUrl = $hasImage
            ? (str_starts_with($product->image, 'http://') || str_starts_with($product->image, 'https://')
                ? $product->image
                : $storageBaseUrl . ltrim($product->image, '/'))
            : '';
        $unitLabel = $product->unit_label ?? ($product->relationLoaded('unit') ? ($product->unit->short_name ?? $product->unit->name ?? 'pcs') : 'pcs');
        $purchaseUnitLabel = $product->purchase_unit_label ?? ($product->relationLoaded('purchaseUnit') ? ($product->purchaseUnit->short_name ?? $product->purchaseUnit->name ?? '') : '');
        $effectiveStock = $product->is_service ? 99999 : $stock;
        $formattedPrice = number_format((float) $product->sell_price, 0);
        $formattedStock = $product->is_service ? 'IN STOCK' : ($stock <= 0 ? 'OUT OF STOCK' : format_quantity($stock) . ' IN STOCK');
    @endphp
    <div class="pos-card {{ $stock <= 0 && !$product->is_service ? 'out-of-stock' : '' }} position-relative"
        tabindex="0"
        role="button"
        data-id="{{ $product->id }}"
        data-track-serials="{{ $product->track_serials ? 1 : 0 }}"
        data-device-identifiers="{{ $product->relationLoaded('serials') ? $product->serials->map(fn ($serial) => ['id' => $serial->id, 'identifiers' => $serial->identifiers->pluck('identifier')->all()])->toJson() : '[]' }}"
        data-type="product"
        data-decimal="{{ $product->acceptsDecimalQuantity() ? '1' : '0' }}"
        data-unit="{{ $unitLabel }}"
        data-unit-id="{{ $product->unit_id }}"
        data-purchase-unit-id="{{ $product->purchase_unit_id }}"
        data-purchase-unit="{{ $purchaseUnitLabel }}"
        data-purchase-factor="{{ $product->purchase_unit_factor ?? 1 }}"
        data-purchase-price="{{ $product->purchase_unit_sell_price }}"
        data-name="{{ $product->name }}"
        data-price="{{ $product->sell_price }}"
        data-stock="{{ $effectiveStock }}"
        data-sku="{{ $product->sku }}"
        data-barcode="{{ $product->barcode }}"
        data-category="{{ $product->category_id }}"
        data-image="{{ $imageUrl }}">

        <div class="selected-badge" data-selected-qty="">
            <i class="bi bi-check-lg"></i>
        </div>

        <div class="pos-card-image-wrapper">
            @if($hasImage)
                <img src="{{ $imageUrl }}" class="pos-card-img" alt="{{ $product->name }}" loading="lazy" decoding="async">
                <button type="button" class="pos-card-zoom-btn btn-zoom-preview"
                    data-image="{{ $imageUrl }}"
                    data-name="{{ $product->name }}"
                    data-sku="{{ $product->sku }}"
                    data-price="{{ $currency }} {{ $formattedPrice }}"
                    data-stock="{{ $formattedStock }}"
                    data-id="{{ $product->id }}"
                    data-type="product"
                    title="Zoom & Inspect Image">
                    <i class="bi bi-zoom-in"></i>
                </button>
            @else
                <div class="pos-card-icon-fallback">
                    <i class="bi bi-box-seam"></i>
                </div>
            @endif
        </div>

        <span class="pos-add-icon" aria-hidden="true"><i class="bi bi-cart-plus"></i></span>
        <div class="pos-card-body">
            <div class="pos-card-name" title="{{ $product->name }}">{{ $product->name }}</div>
            <div class="text-muted mb-2" style="font-size: 11px;">SKU: {{ $product->sku ?: '—' }}</div>
            <div class="d-flex justify-content-between align-items-center mt-2">
                @if($product->is_service)
                    <span class="pos-stock-badge badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">IN STOCK</span>
                @elseif($stock <= 0)
                    <span class="pos-stock-badge badge bg-danger-subtle text-danger rounded-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">OUT OF STOCK</span>
                @elseif($stock <= 5)
                    <span class="pos-stock-badge badge bg-warning-subtle text-warning rounded-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">{{ format_quantity($stock) }} LEFT</span>
                @else
                    <span class="pos-stock-badge badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">{{ $formattedStock }}</span>
                @endif
                <div class="pos-card-price" style="font-weight: 800; color: var(--pos-primary); font-size: 0.9rem;">{{ $currency }} {{ $formattedPrice }} <small>/ {{ $unitLabel }}</small></div>
            </div>
        </div>
    </div>
@endforeach
