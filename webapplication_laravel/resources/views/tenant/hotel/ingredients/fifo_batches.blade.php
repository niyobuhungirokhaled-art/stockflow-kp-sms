@extends('layouts.business')

@section('title', 'FIFO Stock Batches Hub')

@push('styles')
<style>
    .fifo-wrapper {
        padding: 1.5rem;
    }
    .badge-paid { background: #dcfce7; color: #166534; }
    .badge-unpaid { background: #fee2e2; color: #991b1b; }
    .badge-partial { background: #fef3c7; color: #92400e; }

    .sf-table-thead {
        background-color: #f8fafc;
        color: #475569;
    }

    /* Dark Theme Adaptive Overrides */
    html[data-bs-theme="dark"] .badge-paid {
        background: rgba(34, 197, 94, 0.2) !important;
        color: #4ade80 !important;
        border: 1px solid rgba(34, 197, 94, 0.3) !important;
    }
    html[data-bs-theme="dark"] .badge-unpaid {
        background: rgba(239, 68, 68, 0.2) !important;
        color: #f87171 !important;
        border: 1px solid rgba(239, 68, 68, 0.3) !important;
    }
    html[data-bs-theme="dark"] .badge-partial {
        background: rgba(245, 158, 11, 0.2) !important;
        color: #fbbf24 !important;
        border: 1px solid rgba(245, 158, 11, 0.3) !important;
    }
    html[data-bs-theme="dark"] .sf-table-thead,
    html[data-bs-theme="dark"] .sf-table-thead th {
        background-color: #0b1329 !important;
        color: #94a3b8 !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .stat-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #e2e8f0 !important;
    }
</style>
@endpush

@section('content')
<div class="fifo-wrapper container-fluid">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-sm btn-outline-secondary rounded-circle px-2 py-1" title="Back to Ingredients">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="bi bi-layers-half text-primary me-2"></i>FIFO Stock Batches Hub
                </h3>
            </div>
            <p class="text-muted mb-0 small ms-4">Dedicated tracking page for First-In-First-Out (FIFO) stock layers, unit costs, expiry dates, and background purchase payments.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-egg-fried me-1"></i> All Ingredients List
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-bold d-block text-uppercase mb-1">Active FIFO Batches</span>
                        <h4 class="fw-bold text-primary mb-0 font-monospace">{{ number_format($totalBatchesCount) }}</h4>
                    </div>
                    <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                        <i class="bi bi-layers fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-bold d-block text-uppercase mb-1">Total Stock Quantity Remaining</span>
                        <h4 class="fw-bold text-success mb-0 font-monospace">{{ number_format($totalStockQty, 2) }}</h4>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-circle">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-bold d-block text-uppercase mb-1">Total Stock Valuation</span>
                        <h4 class="fw-bold text-dark mb-0 font-monospace">TZS {{ number_format($totalInventoryValue, 2) }}</h4>
                    </div>
                    <div class="p-3 bg-warning-subtle text-warning rounded-circle">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 rounded-4 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.ingredients.fifo-batches') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search batch no, ingredient name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="location_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Store Locations</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">All Purchase Payment Statuses</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid (Credit)</option>
                        <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial Payment</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> Filter</button>
                    @if(request()->anyFilled(['search', 'location_id', 'status']))
                        <a href="{{ route('tenant.hotel.ingredients.fifo-batches') }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- FIFO Batches Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead">
                    <tr>
                        <th class="ps-4">Batch Code / No</th>
                        <th>Ingredient & Category</th>
                        <th>Store Location</th>
                        <th class="text-center">Received Qty</th>
                        <th class="text-center">Remaining Qty</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Valuation</th>
                        <th class="text-center">Purchase & Payment</th>
                        <th class="text-center">Received Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        @php
                            $product = $batch->product;
                            $purchase = $batch->purchase;
                            $payStatus = $purchase?->status ?? 'paid';
                            $paymentRecord = $purchase?->payments->first();
                            $payMethod = $paymentRecord?->method ?? 'cash';
                            $remValue = $batch->quantity_remaining * $batch->unit_cost;
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold font-monospace text-primary fs-6"><i class="bi bi-upc-scan me-1"></i>{{ $batch->batch_no }}</div>
                                @if($batch->expiry_date)
                                    <small class="text-danger d-block fw-bold"><i class="bi bi-calendar-event me-1"></i>Exp: {{ $batch->expiry_date->format('Y-m-d') }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $product?->name ?? 'N/A' }}</div>
                                <small class="text-muted"><i class="bi bi-tag me-1"></i>{{ $product?->category?->name ?? 'General' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <i class="bi bi-building me-1"></i>{{ $batch->inventoryLocation?->name ?? 'Main Store' }}
                                </span>
                            </td>
                            <td class="text-center fw-bold text-secondary">
                                {{ number_format($batch->quantity_received, 2) }} {{ $product?->unit?->name }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success fs-6 px-2.5 py-1 font-monospace">
                                    {{ number_format($batch->quantity_remaining, 2) }} {{ $product?->unit?->name }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark">
                                TZS {{ number_format($batch->unit_cost, 2) }}
                            </td>
                            <td class="text-end fw-bold text-primary font-monospace">
                                TZS {{ number_format($remValue, 2) }}
                            </td>
                            <td class="text-center">
                                @if($payStatus === 'paid')
                                    <span class="badge badge-paid px-2.5 py-1 rounded-pill"><i class="bi bi-check-circle me-1"></i>PAID</span>
                                @elseif($payStatus === 'unpaid')
                                    <span class="badge badge-unpaid px-2.5 py-1 rounded-pill"><i class="bi bi-x-circle me-1"></i>UNPAID</span>
                                @else
                                    <span class="badge badge-partial px-2.5 py-1 rounded-pill"><i class="bi bi-clock-history me-1"></i>PARTIAL</span>
                                @endif
                                <small class="text-muted d-block mt-0.5">{{ strtoupper(str_replace('_', ' ', $payMethod)) }}</small>
                            </td>
                            <td class="text-center text-muted small">
                                {{ $batch->received_at->format('Y-m-d H:i') }}
                            </td>
                            <td class="text-end pe-4">
                                @if($product)
                                    <a href="{{ route('tenant.hotel.ingredients.fifo', $product->id) }}" class="btn btn-sm btn-outline-purple" title="View Single Ingredient FIFO Layers">
                                        <i class="bi bi-eye me-1"></i> Ingredient Batches
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-layers fs-1 d-block mb-2 text-secondary"></i>
                                No active FIFO stock batches found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($batches->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $batches->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
