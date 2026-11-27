@extends('layouts.business')

@section('title', 'Recipe Production History')

@push('styles')
<style>
    .prod-wrapper { padding: 1.5rem; }
    .sf-table-thead { background-color: #f8fafc; color: #475569; }

    /* Dark Theme Adaptive Overrides */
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
<div class="prod-wrapper container-fluid">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-sm btn-outline-secondary rounded-circle px-2 py-1" title="Back to Recipes">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="bi bi-play-circle-fill text-success me-2"></i>Recipe Production History
                </h3>
            </div>
            <p class="text-muted mb-0 small ms-4">Complete audit trail of actual recipe preparation events, FIFO raw material consumption, total costs, and unit preparation costs.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-journal-text me-1"></i> Food Recipes Formula
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 rounded-4 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.recipes.productions') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search Production No, Recipe Name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="location_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Store / Kitchen Locations</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> Filter</button>
                    @if(request()->anyFilled(['search', 'location_id']))
                        <a href="{{ route('tenant.hotel.recipes.productions') }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Productions Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead">
                    <tr>
                        <th class="ps-4">Production No</th>
                        <th>Recipe & Product</th>
                        <th>Kitchen Location</th>
                        <th class="text-center">Quantity Produced</th>
                        <th class="text-end">Total Raw Cost</th>
                        <th class="text-end">Cost / Unit</th>
                        <th class="text-center">Produced By</th>
                        <th class="text-center">Date & Time</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productions as $prod)
                        <tr>
                            <td class="ps-4 fw-bold font-monospace text-primary">
                                <i class="bi bi-receipt-cutoff me-1"></i>{{ $prod->production_no }}
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $prod->recipe?->name ?? '—' }}</div>
                                <small class="text-muted"><i class="bi bi-box-seam me-1"></i>Item: {{ $prod->product?->name ?? 'Made-To-Order' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2.5 py-1">
                                    <i class="bi bi-building me-1"></i>{{ $prod->inventoryLocation?->name ?? 'Main Kitchen' }}
                                </span>
                            </td>
                            <td class="text-center fw-bold text-dark">
                                <span class="badge bg-success-subtle text-success fs-6 px-3 py-1 font-monospace">
                                    {{ number_format($prod->quantity_produced, 2) }}
                                </span>
                                @if($prod->added_to_finished_stock)
                                    <small class="text-success d-block fw-bold mt-0.5"><i class="bi bi-check-all me-1"></i>Added to Finished Stock</small>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-dark font-monospace">
                                TZS {{ number_format($prod->total_raw_material_cost, 2) }}
                            </td>
                            <td class="text-end fw-bold text-primary font-monospace">
                                TZS {{ number_format($prod->cost_per_unit, 2) }}
                            </td>
                            <td class="text-center text-muted small">
                                <i class="bi bi-person me-1"></i>{{ $prod->producer?->name ?? 'System' }}
                            </td>
                            <td class="text-center text-muted small">
                                {{ $prod->created_at->format('Y-m-d H:i') }}
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('tenant.hotel.recipes.show-production', $prod->id) }}" class="btn btn-sm btn-outline-info" title="View Audit Details & FIFO Batches">
                                    <i class="bi bi-eye me-1"></i> Audit Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-play-circle fs-1 d-block mb-2 text-secondary"></i>
                                No recipe production events recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($productions->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $productions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
