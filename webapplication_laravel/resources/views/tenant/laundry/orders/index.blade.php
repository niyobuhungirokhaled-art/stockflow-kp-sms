@extends('layouts.business')

@section('title', 'Laundry Orders Management')

@push('styles')
<style>
    .laundry-wrapper {
        width: 100%;
        padding: 0;
    }
    .badge-status-pending { background: #fef3c7; color: #92400e; }
    .badge-status-received { background: #dbeafe; color: #1e40af; }
    .badge-status-processing { background: #e0e7ff; color: #3730a3; }
    .badge-status-washing { background: #cff4fc; color: #055160; }
    .badge-status-drying { background: #e2e8f0; color: #334155; }
    .badge-status-ironing { background: #fef08a; color: #854d0e; }
    .badge-status-ready { background: #d1fae5; color: #065f46; }
    .badge-status-delivered { background: #10b981; color: #ffffff; }
    .badge-status-cancelled { background: #fee2e2; color: #991b1b; }

    .badge-priority-express { background: #dc2626; color: #ffffff; }
    .badge-priority-normal { background: #f1f5f9; color: #475569; }
    .laundry-wrapper .card { border-radius: 0 !important; }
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

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-basket text-primary me-2"></i>Laundry Orders Management
            </h3>
            <p class="text-muted mb-0 small">Track laundry orders from receipt through washing, drying, ironing, and guest folio charges.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.laundry.services.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-gear me-1"></i> Catalog & Pricing
            </a>
            <a href="{{ route('tenant.laundry.orders.create') }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> New Laundry Order
            </a>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-4 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.laundry.orders.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, Guest name, Room..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Received</option>
                        <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>Processing</option>
                        <option value="washing" {{ request('status') === 'washing' ? 'selected' : '' }}>Washing</option>
                        <option value="drying" {{ request('status') === 'drying' ? 'selected' : '' }}>Drying</option>
                        <option value="ironing" {{ request('status') === 'ironing' ? 'selected' : '' }}>Ironing</option>
                        <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>Ready</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="priority" class="form-select" onchange="this.form.submit()">
                        <option value="">All Priorities</option>
                        <option value="normal" {{ request('priority') === 'normal' ? 'selected' : '' }}>Normal</option>
                        <option value="express" {{ request('priority') === 'express' ? 'selected' : '' }}>Express</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="billing_method" class="form-select" onchange="this.form.submit()">
                        <option value="">Billing Method</option>
                        <option value="folio" {{ request('billing_method') === 'folio' ? 'selected' : '' }}>Guest Folio</option>
                        <option value="direct" {{ request('billing_method') === 'direct' ? 'selected' : '' }}>Direct Cash</option>
                        <option value="complimentary" {{ request('billing_method') === 'complimentary' ? 'selected' : '' }}>Complimentary</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel"></i></button>
                    @if(request()->anyFilled(['search', 'status', 'priority', 'billing_method', 'date_from', 'date_to']))
                        <a href="{{ route('tenant.laundry.orders.index') }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Order #</th>
                        <th>Guest & Room</th>
                        <th>Source & Priority</th>
                        <th class="text-center">Items</th>
                        <th class="text-end">Total</th>
                        <th>Billing & Folio</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('tenant.laundry.orders.show', $order->id) }}" class="fw-bold text-decoration-none font-monospace">
                                    {{ $order->order_number }}
                                </a>
                                <small class="text-muted d-block">{{ $order->order_date ? $order->order_date->format('d M Y H:i') : '' }}</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $order->guest?->full_name ?? ($order->guest?->name ?? 'Walk-in Guest') }}</div>
                                <small class="text-muted">
                                    <i class="bi bi-door-closed me-1"></i>{{ $order->room?->room_number ? 'Room ' . $order->room->room_number : 'N/A' }}
                                </small>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ ucfirst(str_replace('_', ' ', $order->source)) }}</div>
                                @if($order->isExpress())
                                    <span class="badge rounded-pill badge-priority-express px-2 py-0.5 small"><i class="bi bi-lightning-fill me-1"></i>EXPRESS</span>
                                @else
                                    <span class="badge rounded-pill badge-priority-normal px-2 py-0.5 small">Normal</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold">
                                {{ $order->items_count }}
                            </td>
                            <td class="text-end fw-bold text-dark fs-6">
                                {{ number_format($order->total, 2) }}
                            </td>
                            <td>
                                <div class="small fw-bold text-dark">{{ ucfirst($order->billing_method) }}</div>
                                @if($order->posted_to_folio)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 small"><i class="bi bi-check-all me-1"></i>Posted to Folio</span>
                                @elseif($order->canPostToFolio())
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-0.5 small">Pending Folio Post</span>
                                @else
                                    <span class="badge bg-light text-muted border px-2 py-0.5 small">N/A</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill px-3 py-1.5 badge-status-{{ $order->status }}">
                                    {{ strtoupper($order->status) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('tenant.laundry.orders.show', $order->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    Manage <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-basket fs-1 d-block mb-2 text-secondary"></i>
                                No laundry orders found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
