<details class="mt-2">
    <summary class="text-primary small">{{ __('request_materials.adjust') }}</summary>
    <form method="POST" action="{{ route('tenant.service-requests.materials.update', [$service_request->id, $item->pivot->id]) }}" class="border rounded-3 p-3 mt-2" style="min-width: 260px;">
        @csrf
        @method('PATCH')
        <p class="small text-muted mb-2">{{ __('request_materials.help') }}</p>
        @if($item->relationLoaded('stocks'))
            <p class="small mb-2">{{ __('request_materials.available') }}: <strong>{{ format_quantity($item->stocks->sum('quantity')) }}</strong></p>
        @endif
        <label class="form-label small" for="shop-qty-{{ $item->pivot->id }}">{{ __('request_materials.shop_quantity') }}</label>
        <input id="shop-qty-{{ $item->pivot->id }}" class="form-control form-control-sm mb-2" type="number" name="quantity" min="0" max="{{ $iQty }}" step="{{ $item->acceptsDecimalQuantity() ? '0.001' : '1' }}" value="{{ $iQty }}" required>
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="buy_outside" value="1" id="outside-{{ $item->pivot->id }}">
            <label class="form-check-label small" for="outside-{{ $item->pivot->id }}">{{ __('request_materials.buy_outside') }}</label>
        </div>
        <label class="form-label small" for="outside-price-{{ $item->pivot->id }}">{{ __('request_materials.outside_price') }} ({{ $currency }})</label>
        <input id="outside-price-{{ $item->pivot->id }}" class="form-control form-control-sm mb-2" type="number" name="outside_price" min="0" max="1000000000" step="0.01" value="{{ $iBillable ? $iPrice : 0 }}" required>
        <button class="btn btn-sm btn-primary" type="submit">{{ __('request_materials.save') }}</button>
    </form>
</details>
