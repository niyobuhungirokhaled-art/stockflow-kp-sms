@extends('layouts.business')

@section('title', 'Food Order #' . $foodOrder->order_no)

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <a href="{{ route('tenant.hotel.food-orders.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill mb-2">
                <i class="bi bi-arrow-left me-1"></i> Back to Food Orders
            </a>
            <h3 class="fw-bold text-dark mb-1">
                Order #{{ $foodOrder->order_no }}
                @if($foodOrder->status === 'pending')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill fs-6 px-3">Pending</span>
                @elseif($foodOrder->status === 'accepted')
                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill fs-6 px-3">Accepted</span>
                @elseif($foodOrder->status === 'preparing')
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-6 px-3"><i class="bi bi-fire me-1"></i>Preparing</span>
                @elseif($foodOrder->status === 'ready')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-6 px-3">Ready</span>
                @elseif($foodOrder->status === 'delivering')
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-6 px-3">Delivering</span>
                @elseif($foodOrder->status === 'delivered')
                    <span class="badge bg-success text-white rounded-pill fs-6 px-3"><i class="bi bi-check-circle me-1"></i>Delivered</span>
                @elseif($foodOrder->status === 'cancelled')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill fs-6 px-3">Cancelled</span>
                @endif
            </h3>
            <p class="text-muted mb-0 small">Ordered on {{ $foodOrder->ordered_at->format('l, d M Y, h:i A') }}</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            @if(in_array($foodOrder->status, ['pending', 'accepted']))
                <form action="{{ route('tenant.hotel.food-orders.status', $foodOrder->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="status" value="preparing">
                    <button type="submit" class="btn btn-warning rounded-pill px-3 shadow-sm fw-bold">
                        <i class="bi bi-fire me-1"></i> Start Preparation
                    </button>
                </form>
            @endif

            @if($foodOrder->status === 'preparing')
                <form action="{{ route('tenant.hotel.food-orders.status', $foodOrder->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="status" value="ready">
                    <button type="submit" class="btn btn-primary rounded-pill px-3 shadow-sm fw-bold">
                        <i class="bi bi-box-seam me-1"></i> Mark Ready
                    </button>
                </form>
            @endif

            @if(in_array($foodOrder->status, ['ready', 'delivering']))
                <form action="{{ route('tenant.hotel.food-orders.status', $foodOrder->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="status" value="delivered">
                    <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Complete & Deliver
                    </button>
                </form>
            @endif

            @if(!in_array($foodOrder->status, ['delivered', 'cancelled']))
                <form action="{{ route('tenant.hotel.food-orders.status', $foodOrder->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this order?')">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <input type="hidden" name="cancel_reason" value="Cancelled by staff from show view">
                    <button type="submit" class="btn btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-x-circle me-1"></i> Cancel Order
                    </button>
                </form>
            @endif

            @if(!$foodOrder->charged_to_room && $foodOrder->status === 'delivered')
                <form action="{{ route('tenant.hotel.food-orders.charge-folio', $foodOrder->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-success rounded-pill px-3">
                        <i class="bi bi-journal-plus me-1"></i> Post to Guest Folio
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <!-- Order Items Breakdown -->
        <div class="col-lg-8">
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-header bg-white pt-4 pb-2 px-4 border-bottom-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-list-check text-primary me-2"></i>Ordered Menu Items</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="bg-light small text-uppercase fw-semibold">
                                <tr>
                                    <th class="ps-4">Product / Food Item</th>
                                    <th>Recipe & Batch</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Selling Price</th>
                                    <th class="text-end">Prod. Cost (COGS)</th>
                                    <th class="text-end pe-4">Gross Profit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($foodOrder->items as $item)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $item->product?->name }}</div>
                                            @if($item->notes)
                                                <div class="small text-muted"><i class="bi bi-chat-text me-1"></i>{{ $item->notes }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($item->productionBatch)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle small font-monospace">
                                                    <i class="bi bi-fire me-1"></i>#{{ $item->productionBatch->batch_no }}
                                                </span>
                                            @elseif($item->recipe)
                                                <span class="badge bg-info-subtle text-info border border-info-subtle small">
                                                    <i class="bi bi-journal-richtext me-1"></i>{{ $item->recipe->name }}
                                                </span>
                                            @else
                                                <span class="small text-muted">Direct Item</span>
                                            @endif
                                        </td>
                                        <td class="text-center fw-bold">{{ number_format($item->quantity, 0) }}</td>
                                        <td class="text-end font-monospace">{{ number_format($item->total_amount, 2) }} TZS</td>
                                        <td class="text-end font-monospace text-muted">{{ number_format($item->total_cost, 2) }} TZS</td>
                                        <td class="text-end pe-4 font-monospace fw-bold text-success">{{ number_format($item->gross_profit, 2) }} TZS</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Audit Trail & Timeline -->
            <div class="card border-0 rounded-4 shadow-sm">
                <div class="card-header bg-white pt-4 pb-2 px-4 border-bottom-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Order Timeline & Accountability</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3">
                                <span class="small text-muted d-block">Created By</span>
                                <strong>{{ $foodOrder->creator?->name ?? 'System' }}</strong>
                                <div class="small text-muted">{{ $foodOrder->ordered_at->format('d M, h:i A') }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3">
                                <span class="small text-muted d-block">Accepted / Prepared By</span>
                                <strong>{{ $foodOrder->preparedBy?->name ?? $foodOrder->acceptedBy?->name ?? 'Pending' }}</strong>
                                <div class="small text-muted">{{ $foodOrder->preparing_at?->format('d M, h:i A') ?? '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3">
                                <span class="small text-muted d-block">Delivered By</span>
                                <strong>{{ $foodOrder->deliveredBy?->name ?? 'Pending' }}</strong>
                                <div class="small text-muted">{{ $foodOrder->delivered_at?->format('d M, h:i A') ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Summary & Stay Details -->
        <div class="col-lg-4">
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-header bg-white pt-4 pb-2 px-4 border-bottom-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-receipt text-primary me-2"></i>Order Financial Summary</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Sales Revenue:</span>
                        <span class="font-monospace fw-bold text-dark">{{ number_format($foodOrder->total_amount, 2) }} TZS</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 text-danger">
                        <span>Production Cost (COGS):</span>
                        <span class="font-monospace fw-bold">-{{ number_format($foodOrder->total_food_cost, 2) }} TZS</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 text-success">
                        <span>Gross Profit:</span>
                        <span class="font-monospace fw-bold">+{{ number_format($foodOrder->gross_profit, 2) }} TZS</span>
                    </div>
                    @if($foodOrder->service_charge > 0)
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Service Charge:</span>
                        <span class="font-monospace fw-bold">{{ number_format($foodOrder->service_charge, 2) }} TZS</span>
                    </div>
                    @endif
                    @if($foodOrder->discount_amount > 0)
                    <div class="d-flex justify-content-between mb-2 text-danger">
                        <span>Discount:</span>
                        <span class="font-monospace fw-bold">-{{ number_format($foodOrder->discount_amount, 2) }} TZS</span>
                    </div>
                    @endif
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold text-dark mb-3">
                        <span>Total Payable:</span>
                        <span class="font-monospace text-primary">{{ number_format($foodOrder->total_amount, 2) }} TZS</span>
                    </div>

                    @if($foodOrder->charged_to_room)
                        <div class="alert alert-success border-0 rounded-3 mb-0 small">
                            <i class="bi bi-journal-check me-1"></i> Charged to Guest Folio on {{ $foodOrder->folio_posted_at?->format('d M Y, h:i A') ?? 'Completion' }}.
                        </div>
                    @else
                        <div class="alert alert-warning border-0 rounded-3 mb-0 small">
                            <i class="bi bi-info-circle me-1"></i> Payment Pending / Not posted to Folio yet.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Customer & Stay Info -->
            <div class="card border-0 rounded-4 shadow-sm">
                <div class="card-header bg-white pt-4 pb-2 px-4 border-bottom-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-person text-primary me-2"></i>Guest & Stay Details</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="mb-3">
                        <span class="small text-muted d-block">Guest Name</span>
                        <strong class="text-dark">{{ $foodOrder->guest?->name ?? 'Walk-in Guest' }}</strong>
                    </div>
                    <div class="mb-3">
                        <span class="small text-muted d-block">Room Number</span>
                        @if($foodOrder->room)
                            <span class="badge bg-primary text-white fs-6">Room {{ $foodOrder->room->room_number }}</span>
                        @else
                            <span class="text-muted">N/A (Restaurant / Takeaway)</span>
                        @endif
                    </div>
                    @if($foodOrder->guest_notes)
                    <div class="mb-0">
                        <span class="small text-muted d-block">Guest Notes</span>
                        <p class="small text-dark mb-0 bg-light p-2 rounded-3">{{ $foodOrder->guest_notes }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
