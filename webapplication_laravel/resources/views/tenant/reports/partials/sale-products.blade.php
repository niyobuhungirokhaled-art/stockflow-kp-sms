@forelse($sale->items as $item)
    <div style="margin-bottom: 6px;">
        <span style="display: block; font-weight: 600;">{{ $item->product?->name ?? $item->service?->name ?? '-' }}</span>
        <small class="text-muted" style="display: block;">
            {{ format_quantity($item->display_quantity) }} {{ $item->display_unit ?: ($item->product?->unit?->name ?? '') }}
            @if($item->input_quantity !== null && (float) $item->conversion_factor != 1)
                ({{ format_quantity($item->quantity) }} {{ $item->product?->unit?->short_name ?: ($item->product?->unit?->name ?? '') }})
            @endif
        </small>
    </div>
@empty
    <span class="text-muted">-</span>
@endforelse
