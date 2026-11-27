@if(auth()->user()->isBusinessOwner() && ($sale->service_request_id || $sale->items->contains(fn ($item) => $item->service_id || $item->product?->is_service)))
    <button type="button"
            class="btn btn-sm btn-outline-danger delete-sale-btn"
            data-sale-id="{{ $sale->id }}"
            data-sale-no="{{ $sale->sale_no }}"
            data-delete-url="{{ route('tenant.sales.destroy', $sale->id) }}"
            title="{{ __('messages.delete') }} — {{ $sale->sale_no }}"
            aria-label="{{ __('messages.delete') }} — {{ $sale->sale_no }}">
        <i class="bi bi-trash" aria-hidden="true"></i>
    </button>
@endif
