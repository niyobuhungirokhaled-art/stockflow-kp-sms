@extends('layouts.business')

@section('title', $location->name . ' - Store Inventory & Allocated Items')

@push('styles')
<style>
    .store-show-wrapper {
        padding: 1.5rem;
    }
    .badge-type-main_store { background: #dbeafe; color: #1e40af; }
    .badge-type-kitchen { background: #fee2e2; color: #991b1b; }
    .badge-type-cold_room { background: #cff4fc; color: #055160; }
    .badge-type-dry_store { background: #fef3c7; color: #92400e; }
    .badge-type-restaurant_kitchen { background: #ffedd5; color: #9a3412; }
    .badge-type-banquet_kitchen { background: #f3e8ff; color: #6b21a8; }
    .badge-type-bar_store { background: #e0e7ff; color: #3730a3; }
    .badge-type-other { background: #f1f5f9; color: #475569; }

    .sf-table-thead {
        background-color: #f8fafc;
        color: #475569;
    }

    .extra-small {
        font-size: 0.75rem;
    }

    /* Dark Theme Adaptive Overrides */
    html[data-bs-theme="dark"] .badge-type-main_store { background: rgba(59, 130, 246, 0.2) !important; color: #60a5fa !important; border: 1px solid rgba(59, 130, 246, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-kitchen { background: rgba(239, 68, 68, 0.2) !important; color: #f87171 !important; border: 1px solid rgba(239, 68, 68, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-cold_room { background: rgba(6, 182, 212, 0.2) !important; color: #22d3ee !important; border: 1px solid rgba(6, 182, 212, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-dry_store { background: rgba(245, 158, 11, 0.2) !important; color: #fbbf24 !important; border: 1px solid rgba(245, 158, 11, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-restaurant_kitchen { background: rgba(249, 115, 22, 0.2) !important; color: #fb923c !important; border: 1px solid rgba(249, 115, 22, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-banquet_kitchen { background: rgba(168, 85, 247, 0.2) !important; color: #c084fc !important; border: 1px solid rgba(168, 85, 247, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-bar_store { background: rgba(99, 102, 241, 0.2) !important; color: #818cf8 !important; border: 1px solid rgba(99, 102, 241, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-other { background: rgba(100, 116, 139, 0.2) !important; color: #94a3b8 !important; border: 1px solid rgba(100, 116, 139, 0.3) !important; }

    html[data-bs-theme="dark"] .sf-table-thead,
    html[data-bs-theme="dark"] .sf-table-thead th {
        background-color: #0b1329 !important;
        color: #94a3b8 !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .card {
        background-color: #0f172a !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .table {
        color: #cbd5e1 !important;
    }
    html[data-bs-theme="dark"] .input-group-text,
    html[data-bs-theme="dark"] .form-control,
    html[data-bs-theme="dark"] .form-select {
        background-color: #0b1329 !important;
        color: #f1f5f9 !important;
        border-color: #1e293b !important;
    }
</style>
@endpush

@section('content')
<div class="store-show-wrapper container-fluid">

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('tenant.hotel.inventory-locations.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 me-2">
                    <i class="bi bi-arrow-left me-1"></i> Back to Stores
                </a>
                <span class="badge font-monospace fs-6 bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">{{ $location->code }}</span>
                <span class="badge rounded-pill px-3 py-1 badge-type-{{ $location->location_type }}">
                    {{ strtoupper(str_replace('_', ' ', $location->location_type)) }}
                </span>
                @if($location->is_default)
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1"><i class="bi bi-star-fill me-1"></i>DEFAULT STORE</span>
                @endif
            </div>
            <h3 class="fw-bold text-dark mb-0">
                <i class="bi bi-boxes text-primary me-2"></i>{{ $location->name }}
            </h3>
            @if($location->description)
                <p class="text-muted mb-0 small mt-1">{{ $location->description }}</p>
            @endif
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="bi bi-egg-fried me-1"></i> Ingredients Directory
            </a>
        </div>
    </div>

    <!-- 4 Summary Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-4 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-box-seam fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Allocated Items</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ number_format($totalItemsCount) }}</h3>
                        <small class="text-muted extra-small">Ingredients stored here</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-4 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-info-subtle text-info p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-boxes fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Total On-Hand Qty</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ number_format($totalQuantityOnHand, 2) }}</h3>
                        <small class="text-muted extra-small">Physical stock balance</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-4 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background-color: rgba(147, 51, 234, 0.15); color: #9333ea;">
                        <i class="bi bi-layers-fill fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Active FIFO Batches</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ number_format($activeBatchesCount) }}</h3>
                        <small class="text-muted extra-small">In {{ $location->name }}</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-4 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success-subtle text-success p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-currency-dollar fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Store Stock Valuation</span>
                        <h3 class="fw-bold text-success mb-0 font-monospace fs-4">TZS {{ number_format($totalValuation, 2) }}</h3>
                        <small class="text-muted extra-small">Active stock value</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-4 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.inventory-locations.show', $location->id) }}" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search allocated ingredient by name or SKU..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="category_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> Filter</button>
                    @if(request()->anyFilled(['search', 'category_id']))
                        <a href="{{ route('tenant.hotel.inventory-locations.show', $location->id) }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i> Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Allocated Stock Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-list-check me-2 text-primary"></i>Allocated Stock Items in {{ $location->name }}
            </h6>
            <span class="badge bg-light text-muted border font-monospace px-2.5 py-1">
                Showing {{ $stocks->count() }} of {{ $stocks->total() }} items
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead">
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>SKU / Code</th>
                        <th>Ingredient Name</th>
                        <th>Category</th>
                        <th class="text-center">Unit</th>
                        <th class="text-end">Latest Cost</th>
                        <th class="text-center">Store On-Hand Stock</th>
                        <th>Active FIFO Batches in Store</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stocks as $stock)
                        @php
                            $prod = $stock->product;
                            $batches = $prod?->inventoryBatches ?? collect();
                            $storeValuation = $batches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost);
                        @endphp
                        <tr>
                            <td class="ps-4 text-muted small fw-bold font-monospace">
                                {{ $stocks->firstItem() ? ($stocks->firstItem() + $loop->index) : ($loop->index + 1) }}
                            </td>
                            <td class="fw-bold font-monospace text-primary">{{ $prod?->sku }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $prod?->name }}</div>
                                @if($prod?->description)
                                    <small class="text-muted d-block text-truncate" style="max-width: 220px;">{{ $prod->description }}</small>
                                @endif
                            </td>
                            <td>
                                @if($prod?->category)
                                    <span class="badge bg-light text-dark border px-2.5 py-1">
                                        <i class="bi bi-tag me-1 text-muted"></i>{{ $prod->category->name }}
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold text-dark">
                                {{ $prod?->unit?->name ?? 'Pcs' }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($stock->average_cost > 0 ? $stock->average_cost : ($prod?->buy_price ?? 0), 2) }}
                            </td>
                            <td class="text-center">
                                <div class="fw-bold fs-6 {{ $stock->quantity <= ($prod?->stock_alert_level ?? 5) ? 'text-danger' : 'text-dark' }}">
                                    {{ number_format($stock->quantity, 2) }}
                                </div>
                                @if($stock->reserved_quantity > 0)
                                    <small class="text-muted d-block">({{ number_format($stock->reserved_quantity, 2) }} reserved)</small>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1" style="max-width: 260px;">
                                    @if($batches->isNotEmpty())
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                                <i class="bi bi-layers me-1"></i> {{ $batches->count() }} Batch(es)
                                            </span>
                                            <small class="text-muted font-monospace">TZS {{ number_format($storeValuation, 2) }}</small>
                                        </div>
                                        <div class="mt-1">
                                            @foreach($batches->take(2) as $b)
                                                <small class="d-block extra-small text-muted font-monospace">
                                                    • {{ $b->batch_no }}: <strong>{{ number_format($b->quantity_remaining, 1) }}</strong> @ TZS {{ number_format($b->unit_cost, 2) }}
                                                </small>
                                            @endforeach
                                            @if($batches->count() > 2)
                                                <small class="text-primary extra-small fw-bold">+{{ $batches->count() - 2 }} more batch(es)</small>
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-1 w-auto">No Active FIFO Batches</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="{{ route('tenant.hotel.ingredients.fifo', $prod?->id) }}" class="btn btn-sm btn-outline-info" title="View Specific FIFO Batches & Payments">
                                        <i class="bi bi-eye me-1"></i> FIFO Details
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                No ingredients or raw materials currently allocated in {{ $location->name }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stocks->hasPages() || $stocks->total() > 0)
            <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="text-muted small">
                    Showing <span class="fw-bold text-dark">{{ $stocks->firstItem() ?? 0 }}</span> to <span class="fw-bold text-dark">{{ $stocks->lastItem() ?? 0 }}</span> of <span class="fw-bold text-dark">{{ number_format($stocks->total()) }}</span> allocated items
                </div>
                <div>
                    {{ $stocks->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
