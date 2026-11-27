@extends('layouts.business')

@section('title', 'Laundry Order #' . $order->order_number)

@push('styles')
<style>
    .laundry-wrapper {
        padding: 1.5rem;
    }
    .status-step {
        flex: 1;
        text-align: center;
        position: relative;
    }
    .status-step .step-icon {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 8px;
        font-size: 1.1rem;
        z-index: 2;
        position: relative;
    }
    .status-step.completed .step-icon {
        background: #10b981;
        color: #ffffff;
    }
    .status-step.active .step-icon {
        background: #3b82f6;
        color: #ffffff;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
    }
    .status-step.cancelled .step-icon {
        background: #ef4444;
        color: #ffffff;
    }
    .status-progress-bar {
        position: absolute;
        top: 19px;
        left: 10%;
        right: 10%;
        height: 3px;
        background: #e2e8f0;
        z-index: 1;
    }
    .status-progress-fill {
        height: 100%;
        background: #10b981;
        transition: width 0.3s ease;
    }
</style>
@endpush

@section('content')
<div class="laundry-wrapper container-fluid">
    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <ul class="mb-0 small fw-bold list-unstyled">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Page Header & Action Controls -->
    <a href="{{ route('tenant.laundry.orders.index') }}" class="d-inline-flex align-items-center gap-2 text-body-secondary text-decoration-none small mb-3">
        <i class="bi bi-arrow-left"></i> Back to Orders
    </a>
    <div class="laundry-order-header d-flex flex-column flex-xl-row justify-content-between align-items-xl-end gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h3 class="fw-semibold text-dark mb-0">Laundry Order #{{ $order->order_number }}</h3>
                @if($order->isExpress())
                    <span class="badge bg-danger rounded-pill px-3 py-1.5"><i class="bi bi-lightning-fill me-1"></i>EXPRESS</span>
                @else
                    <span class="badge bg-secondary rounded-pill px-3 py-1.5">Normal</span>
                @endif
                <span class="badge bg-dark rounded-pill px-3 py-1.5">{{ strtoupper($order->status) }}</span>
            </div>
            <p class="text-muted mb-0 small">Created on {{ $order->order_date ? $order->order_date->format('d M Y, H:i A') : 'N/A' }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(!$order->isCancelled() && !$order->isDelivered())
                <button type="button" class="btn btn-primary btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#updateStatusModal">
                    <i class="bi bi-arrow-repeat me-1"></i> Update Status
                </button>
            @endif

            @if(!$order->isCancelled())
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#correctStageModal">
                    <i class="bi bi-pencil me-1"></i> Correct Stage
                </button>
            @endif

            @if(!$order->isCancelled() && !$order->isDelivered() && !$order->isReady())
                <form action="{{ route('tenant.laundry.orders.update-status', $order->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Mark all laundry items as completed and ready for delivery?');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="ready">
                    <button type="submit" class="btn btn-outline-success btn-sm px-3 py-2">
                        <i class="bi bi-check2-all me-1"></i> Complete Laundry
                    </button>
                </form>
            @endif

            @if($order->canPostToFolio())
                <form action="{{ route('tenant.laundry.orders.post-to-folio', $order->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Post TZS {{ number_format($order->total, 2) }} to Guest Folio #{{ $order->guestFolio?->folio_number }}?');">
                    @csrf
                    <button type="submit" class="btn btn-outline-success btn-sm px-3 py-2">
                        <i class="bi bi-receipt me-1"></i> Post to Guest Folio
                    </button>
                </form>
            @endif

            @if($order->canBeCancelled())
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                    <i class="bi bi-x-circle me-1"></i> Cancel Order
                </button>
            @endif
        </div>
    </div>

    <!-- Status Lifecycle Progress Tracker -->
    @php
        $statuses = ['pending', 'received', 'processing', 'washing', 'drying', 'ironing', 'ready', 'delivered'];
        $currentIndex = array_search($order->status, $statuses);
        $fillPercent = $currentIndex !== false ? ($currentIndex / (count($statuses) - 1)) * 100 : 0;
    @endphp

    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
        <h6 class="fw-bold text-dark mb-4"><i class="bi bi-diagram-3 me-2 text-primary"></i>Order Lifecycle Progress</h6>

        @if($order->isCancelled())
            <div class="alert alert-danger rounded-3 mb-0 d-flex align-items-center">
                <i class="bi bi-x-circle-fill fs-4 me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1">Laundry Order Cancelled</h6>
                    <p class="mb-0 small">Cancelled on {{ $order->cancelled_at ? $order->cancelled_at->format('d M Y, H:i A') : '' }}. Reason: "{{ $order->cancel_reason ?? 'Not specified' }}".</p>
                </div>
            </div>
        @else
            <div class="position-relative d-flex justify-content-between my-2">
                <div class="status-progress-bar">
                    <div class="status-progress-fill" style="width: {{ $fillPercent }}%;"></div>
                </div>
                @foreach($statuses as $idx => $st)
                    @php
                        $isComp = $currentIndex !== false && ($idx < $currentIndex || ($idx === $currentIndex && in_array($order->status, ['ready', 'delivered'])));
                        $isAct = $currentIndex !== false && $idx === $currentIndex;
                        $class = $isComp ? 'completed' : ($isAct ? 'active' : '');
                    @endphp
                    <div class="status-step {{ $class }}">
                        <div class="step-icon">
                            @if($isComp) <i class="bi bi-check"></i>
                            @elseif($isAct) <i class="bi bi-clock-history"></i>
                            @else {{ $idx + 1 }}
                            @endif
                        </div>
                        <div class="small fw-bold text-dark">{{ ucfirst($st) }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="row g-4">
        <!-- Left Side: Order Items Breakdown -->
        <div class="col-lg-8">
            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                    <i class="bi bi-basket me-2 text-primary"></i>Order Items Breakdown
                </h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Item & Service</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Subtotal</th>
                                <th>Condition & Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $index => $item)
                                <tr>
                                    <td class="fw-bold text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $item->item_name }}</div>
                                        @if($item->service_name)
                                            <small class="text-muted">{{ $item->service_name }} ({{ ucfirst(str_replace('_', ' ', $item->service_type)) }})</small>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                    <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end fw-bold text-dark">{{ number_format($item->subtotal, 2) }}</td>
                                    <td class="small text-muted">
                                        @if($item->condition_before)
                                            <div><strong>Condition:</strong> {{ $item->condition_before }}</div>
                                        @endif
                                        @if($item->stain_notes)
                                            <div class="text-danger"><strong>Stain:</strong> {{ $item->stain_notes }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Audit History Log -->
            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                    <i class="bi bi-clock-history me-2 text-primary"></i>Audit Status History Log
                </h5>
                <div class="timeline ps-3">
                    @forelse($order->statusHistories as $history)
                        <div class="d-flex gap-3 mb-3">
                            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                                <i class="bi bi-arrow-right-short fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark">
                                    Status changed to <span class="badge bg-primary rounded-pill">{{ strtoupper($history->to_status) }}</span>
                                    @if($history->from_status)
                                        <small class="text-muted ms-1">(from {{ strtoupper($history->from_status) }})</small>
                                    @endif
                                </div>
                                <small class="text-muted d-block">
                                    By: {{ $history->changedBy?->name ?? 'System/User' }} &bull; {{ $history->changed_at ? $history->changed_at->format('d M Y, H:i A') : '' }}
                                </small>
                                @if($history->notes)
                                    <small class="text-secondary d-block mt-1 fst-italic">"{{ $history->notes }}"</small>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small">No status changes recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Side: Order Summary & Guest Details -->
        <div class="col-lg-4">
            <!-- Guest & Room Details Card -->
            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                    <i class="bi bi-person-badge me-2 text-primary"></i>Guest & Room Context
                </h6>
                <div class="d-flex flex-column gap-2.5 fs-6">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Guest:</span>
                        <span class="fw-bold text-dark">{{ $order->guest?->full_name ?? ($order->guest?->name ?? 'Walk-in Guest') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Room:</span>
                        <span class="fw-bold text-dark">{{ $order->room?->room_number ? 'Room ' . $order->room->room_number : 'N/A' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Guest Folio:</span>
                        <span class="fw-bold text-dark">
                            @if($order->guestFolio)
                                <a href="{{ route('tenant.guest-folios.show', $order->guestFolio->id) }}" class="text-decoration-none font-monospace">
                                    #{{ $order->guestFolio->folio_number }}
                                </a>
                            @else
                                N/A
                            @endif
                        </span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Billing Method:</span>
                        <span class="fw-bold text-dark">{{ ucfirst($order->billing_method) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Folio Posted:</span>
                        <span>
                            @if($order->posted_to_folio)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-all me-1"></i>Yes</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary px-2 py-1">No</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Financial Totals Card -->
            <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                    <i class="bi bi-wallet2 me-2 text-primary"></i>Financial Summary
                </h6>
                <div class="d-flex flex-column gap-2 mb-3">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-bold">{{ number_format($order->subtotal, 2) }}</span>
                    </div>
                    @if($order->express_charge > 0)
                        <div class="d-flex justify-content-between text-danger">
                            <span>Express Charge (+):</span>
                            <span class="fw-bold">{{ number_format($order->express_charge, 2) }}</span>
                        </div>
                    @endif
                    @if($order->discount > 0)
                        <div class="d-flex justify-content-between text-success">
                            <span>Discount (-):</span>
                            <span class="fw-bold">{{ number_format($order->discount, 2) }}</span>
                        </div>
                    @endif
                    <hr class="my-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark fs-5">Grand Total:</span>
                        <span class="fw-bold text-primary fs-4">TZS {{ number_format($order->total, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.laundry.orders.update-status', $order->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="bi bi-arrow-repeat me-2 text-primary"></i>Update Order Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold">New Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach($statuses as $idx => $status)
                                @if($currentIndex !== false && $idx > $currentIndex)
                                    <option value="{{ $status }}">{{ $status === 'ready' ? 'Complete (Ready for Delivery)' : ($status === 'delivered' ? 'Delivered to Guest' : ucfirst($status)) }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Audit Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes for status update..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Correct a stage selected by mistake -->
<div class="modal fade" id="correctStageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.laundry.orders.update-status', $order->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Correct Order Stage</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-bold" for="correct-stage">Correct stage</label>
                    <select id="correct-stage" name="status" class="form-select" required>
                        <option value="">Select a stage</option>
                        @foreach($statuses as $status)
                            @if($status !== $order->status)
                                <option value="{{ $status }}">{{ $status === 'ready' ? 'Complete (Ready for Delivery)' : ($status === 'delivered' ? 'Delivered to Guest' : ucfirst($status)) }}</option>
                            @endif
                        @endforeach
                    </select>
                    <label class="form-label fw-bold mt-3" for="correction-notes">Reason for correction</label>
                    <textarea id="correction-notes" name="notes" class="form-control" rows="2" maxlength="500" placeholder="Optional"></textarea>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Correction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.laundry.orders.cancel', $order->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger"><i class="bi bi-x-circle me-2"></i>Cancel Laundry Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold">Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" class="form-control" rows="3" placeholder="Please specify reason for cancellation..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Confirm Cancellation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
