@extends('layouts.business')

@section('title', __('messages.food_and_kitchen_orders'))

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-egg-fried text-primary me-2"></i>{{ __('messages.food_and_kitchen_orders') }}
            </h3>
            <p class="text-muted mb-0 small">{{ __('messages.food_orders_desc') }}</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#createFoodOrderModal">
                <i class="bi bi-plus-circle me-1"></i> {{ __('messages.new_food_order') }}
            </button>
        </div>
    </div>

    <!-- Filters & Search Card -->
    <div class="card border-0 rounded-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.food-orders.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('messages.search_food_orders_placeholder') }}" value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all_order_statuses') }}</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                        <option value="accepted" {{ request('status') === 'accepted' ? 'selected' : '' }}>{{ __('messages.accepted') }}</option>
                        <option value="preparing" {{ request('status') === 'preparing' ? 'selected' : '' }}>{{ __('messages.preparing') }}</option>
                        <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>{{ __('messages.ready') }}</option>
                        <option value="delivering" {{ request('status') === 'delivering' ? 'selected' : '' }}>{{ __('messages.delivering') }}</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>{{ __('messages.delivered') }}</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="order_type" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all_order_types') }}</option>
                        <option value="room_service" {{ request('order_type') === 'room_service' ? 'selected' : '' }}>{{ __('messages.room_service') }}</option>
                        <option value="restaurant" {{ request('order_type') === 'restaurant' ? 'selected' : '' }}>{{ __('messages.restaurant') }}</option>
                        <option value="takeaway" {{ request('order_type') === 'takeaway' ? 'selected' : '' }}>{{ __('messages.takeaway') }}</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> {{ __('messages.filter') }}</button>
                    @if(request()->anyFilled(['search', 'status', 'order_type']))
                        <a href="{{ route('tenant.hotel.food-orders.index') }}" class="btn btn-outline-secondary rounded-3"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Food Orders Table -->
    <div class="card border-0 rounded-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="sf-table-thead small text-uppercase fw-semibold bg-light">
                    <tr>
                        <th class="ps-4">{{ __('messages.order_number') }}</th>
                        <th>{{ __('messages.type_and_location') }}</th>
                        <th>{{ __('messages.guest_customer') }}</th>
                        <th>{{ __('messages.items_ordered') }}</th>
                        <th>{{ __('messages.total_amount') }}</th>
                        <th class="text-center">{{ __('messages.status') }}</th>
                        <th class="text-end pe-4">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('tenant.hotel.food-orders.show', $order->id) }}" class="font-monospace fw-bold text-primary text-decoration-none">
                                    #{{ $order->order_no }}
                                </a>
                                <div class="small text-muted">{{ $order->ordered_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border me-1">
                                    @if($order->order_type === 'room_service') 🛏️ {{ __('messages.room_service') }}
                                    @elseif($order->order_type === 'restaurant') 🍽️ {{ __('messages.restaurant') }}
                                    @else 🥡 {{ __('messages.takeaway') }} @endif
                                </span>
                                @if($order->room)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        Room {{ $order->room->room_number }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $order->guest?->name ?? $order->creator?->name ?? __('messages.guest_user') }}</div>
                                <div class="small text-muted">{{ $order->guest?->phone ?? __('messages.walk_in_guest') }}</div>
                            </td>
                            <td>
                                <ul class="list-unstyled mb-0 small text-dark">
                                    @foreach($order->items as $item)
                                        <li>• {{ number_format($item->quantity, 0) }}x <strong>{{ $item->product?->name }}</strong></li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <div class="fw-bold text-dark font-monospace">{{ number_format($order->total_amount, 2) }} TZS</div>
                                @if($order->charged_to_room)
                                    <span class="badge bg-success-subtle text-success small border border-success-subtle"><i class="bi bi-journal-check me-1"></i>Charged to Room</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($order->status === 'pending')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3">{{ __('messages.pending') }}</span>
                                @elseif($order->status === 'accepted')
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3">{{ __('messages.accepted') }}</span>
                                @elseif($order->status === 'preparing')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3"><i class="bi bi-fire me-1"></i>{{ __('messages.preparing') }}</span>
                                @elseif($order->status === 'ready')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">{{ __('messages.ready') }}</span>
                                @elseif($order->status === 'delivering')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3">{{ __('messages.delivering') }}</span>
                                @elseif($order->status === 'delivered')
                                    <span class="badge bg-success text-white rounded-pill px-3"><i class="bi bi-check-circle me-1"></i>{{ __('messages.delivered') }}</span>
                                @elseif($order->status === 'cancelled')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">{{ __('messages.cancelled') }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-1">
                                    @if(in_array($order->status, ['pending', 'accepted']))
                                        <form action="{{ route('tenant.hotel.food-orders.status', $order->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="preparing">
                                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark rounded-pill px-2" title="Start Preparing">
                                                <i class="bi bi-fire me-1"></i> Start Prep
                                            </button>
                                        </form>
                                    @endif
                                    @if($order->status === 'preparing')
                                        <form action="{{ route('tenant.hotel.food-orders.status', $order->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="ready">
                                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Mark Ready">
                                                <i class="bi bi-box-seam me-1"></i> Mark Ready
                                            </button>
                                        </form>
                                    @endif
                                    @if(in_array($order->status, ['ready', 'delivering']))
                                        <form action="{{ route('tenant.hotel.food-orders.status', $order->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="status" value="delivered">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm fw-bold">
                                                <i class="bi bi-check-lg me-1"></i> Complete & Deliver
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('tenant.hotel.food-orders.show', $order->id) }}" class="btn btn-sm btn-outline-secondary rounded-circle" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted small">
                                <i class="bi bi-egg-fried fs-4 d-block mb-1 opacity-50"></i>
                                No food orders found right now.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top-0 py-3 px-4">
            {{ $orders->links() }}
        </div>
    </div>
</div>

<!-- Modal: Create Food Order -->
<div class="modal fade" id="createFoodOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('tenant.hotel.food-orders.store') }}" method="POST" class="modal-content rounded-4 border-0 shadow">
            @csrf
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-cart-plus me-2 text-primary"></i>New Hotel Food Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Order Type</label>
                        <select name="order_type" class="form-select" required>
                            <option value="room_service" selected>Room Service</option>
                            <option value="restaurant">Restaurant</option>
                            <option value="takeaway">Takeaway</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Target Room (Optional)</label>
                        <select name="room_id" class="form-select">
                            <option value="">-- Select Room --</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">Room {{ $room->room_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Customer / Guest (Optional)</label>
                        <select name="guest_id" class="form-select">
                            <option value="">-- Select Guest --</option>
                            @foreach($guests as $guest)
                                <option value="{{ $guest->id }}">{{ $guest->full_name ?? $guest->name }} @if($guest->phone)({{ $guest->phone }})@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end mb-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="charged_to_room" value="1" id="chargedToRoomSwitch" checked>
                            <label class="form-check-label small fw-bold text-dark" for="chargedToRoomSwitch">Charge to Folio</label>
                        </div>
                    </div>

                    <div class="col-12"><hr class="my-2"></div>
                    <div class="col-12 d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-egg-fried text-warning me-1"></i> Food Items & Quantities</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="addMoreItemBtn">
                            <i class="bi bi-plus-circle me-1"></i> Add Another Item
                        </button>
                    </div>

                    <div id="foodItemsRowsContainer">
                        <div class="row g-2 align-items-end food-item-row mb-2">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Food Item / Meal</label>
                                <select name="items[0][product_id]" class="form-select product-select" required>
                                    <option value="">-- Choose Product --</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} ({{ number_format($p->sell_price ?? $p->buy_price, 2) }} TZS)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Quantity</label>
                                <input type="number" step="1" min="1" name="items[0][quantity]" class="form-control" value="1" required>
                            </div>
                            <div class="col-md-2 text-end">
                                <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-item-btn" style="width: 36px; height: 36px;" disabled>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Kitchen Notes / Special Requests</label>
                        <textarea name="kitchen_notes" class="form-control" rows="2" placeholder="e.g. No chilli, extra sauce..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">Submit Order</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let itemIndex = 1;
    const container = document.getElementById('foodItemsRowsContainer');
    const addBtn = document.getElementById('addMoreItemBtn');

    if (addBtn && container) {
        addBtn.addEventListener('click', function () {
            const firstRow = container.querySelector('.food-item-row');
            if (!firstRow) return;

            const newRow = firstRow.cloneNode(true);

            // Update input names
            const select = newRow.querySelector('select');
            const input = newRow.querySelector('input');
            const removeBtn = newRow.querySelector('.remove-item-btn');

            select.name = `items[${itemIndex}][product_id]`;
            select.value = '';
            input.name = `items[${itemIndex}][quantity]`;
            input.value = '1';
            removeBtn.removeAttribute('disabled');

            container.appendChild(newRow);
            itemIndex++;

            updateRemoveButtons();
        });

        container.addEventListener('click', function (e) {
            const btn = e.target.closest('.remove-item-btn');
            if (btn && !btn.hasAttribute('disabled')) {
                const rows = container.querySelectorAll('.food-item-row');
                if (rows.length > 1) {
                    btn.closest('.food-item-row').remove();
                    updateRemoveButtons();
                }
            }
        });

        function updateRemoveButtons() {
            const rows = container.querySelectorAll('.food-item-row');
            rows.forEach((row) => {
                const btn = row.querySelector('.remove-item-btn');
                if (rows.length === 1) {
                    btn.setAttribute('disabled', 'disabled');
                } else {
                    btn.removeAttribute('disabled');
                }
            });
        }
    }
});
</script>
@endpush
@endsection
