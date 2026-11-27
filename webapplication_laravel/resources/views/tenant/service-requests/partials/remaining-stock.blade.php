@forelse($req->products as $product)
    @php
        $stockBranchId = $product->pivot->branch_id ?? $req->branch_id;
        $remainingStock = $product->stocks
            ->where('business_id', $req->business_id)
            ->where('branch_id', $stockBranchId)
            ->sum('quantity');
        $unit = $product->unit?->short_name ?? $product->unit?->name;
    @endphp
    <div class="small mb-2">
        <span class="d-block fw-semibold">{{ $product->name }}</span>
        <span class="d-block text-muted">{{ $product->sku ?: ('#' . $product->id) }}</span>
        <span class="d-block text-muted">{{ __('service_request_search.request_quantity') }}: {{ number_format((float) $product->pivot->quantity, 3) }} {{ $unit }}</span>
        @if($product->tracksInventory())
            <span class="d-block {{ $remainingStock > 0 ? 'text-success' : 'text-danger' }}">
                {{ __('service_request_search.remaining_stock') }}: {{ number_format($remainingStock, 3) }} {{ $unit }}
            </span>
        @else
            <span class="text-muted">{{ __('service_request_search.stock_not_tracked') }}</span>
        @endif
    </div>
@empty
    <span class="small text-muted">{{ __('service_request_search.no_stock_items') }}</span>
@endforelse
