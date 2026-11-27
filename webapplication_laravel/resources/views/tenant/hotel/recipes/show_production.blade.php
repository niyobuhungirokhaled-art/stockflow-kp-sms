@extends('layouts.business')

@section('title', 'Production Audit #' . $production->production_no)

@push('styles')
<style>
    .prod-audit-wrapper { padding: 1.5rem; }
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
<div class="prod-audit-wrapper container-fluid">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('tenant.hotel.recipes.productions') }}" class="btn btn-sm btn-outline-secondary rounded-circle px-2 py-1" title="Back to Productions">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <span class="badge bg-primary font-monospace fs-6 px-3 py-1">{{ $production->production_no }}</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">Completed</span>
            </div>
            <h3 class="fw-bold text-dark mb-0">Production Audit: {{ $production->recipe?->name }}</h3>
            <p class="text-muted mb-0 small ms-4">Prepared in <strong>{{ $production->inventoryLocation?->name }}</strong> by <strong>{{ $production->producer?->name ?? 'System User' }}</strong> on <strong>{{ $production->created_at->format('Y-m-d H:i') }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.hotel.recipes.productions') }}" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="bi bi-list me-1"></i> Production History
            </a>
        </div>
    </div>

    <!-- Summary Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">Quantity Produced</span>
                <h4 class="fw-bold text-primary mb-0 font-monospace">{{ number_format($production->quantity_produced, 2) }} Portions</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">Total Raw Material Cost</span>
                <h4 class="fw-bold text-danger mb-0 font-monospace">TZS {{ number_format($production->total_raw_material_cost, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">Cost Per Unit / Plate</span>
                <h4 class="fw-bold text-success mb-0 font-monospace">TZS {{ number_format($production->cost_per_unit, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">Stock Integration</span>
                <h6 class="fw-bold text-dark mb-0 mt-1">
                    @if($production->added_to_finished_stock)
                        <span class="badge bg-success-subtle text-success"><i class="bi bi-check-circle me-1"></i>Finished Goods Stock +{{ number_format($production->quantity_produced, 0) }}</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary"><i class="bi bi-dish me-1"></i>Made-To-Order Preparation</span>
                    @endif
                </h6>
            </div>
        </div>
    </div>

    <!-- Consumed Ingredients & FIFO Batch Layers Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-list-check me-2 text-primary"></i>Consumed Raw Material Ingredients & Exact FIFO Batch Layers</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead">
                    <tr>
                        <th class="ps-4">Ingredient Name</th>
                        <th class="text-center">Total Qty Consumed</th>
                        <th class="text-end">Weighted Avg Unit Cost</th>
                        <th class="text-end">Total Ingredient Cost</th>
                        <th class="pe-4">Consumed FIFO Batch Layers (Audit Breakdown)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($production->items as $item)
                        @php
                            $ing = $item->ingredientProduct;
                            $layers = $item->batch_consumption_details ?? [];
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $ing?->name ?? 'N/A' }}</div>
                                <small class="text-muted"><i class="bi bi-upc me-1"></i>SKU: {{ $ing?->sku ?? '—' }}</small>
                            </td>
                            <td class="text-center fw-bold text-dark font-monospace">
                                {{ number_format($item->quantity_consumed, 4) }} {{ $ing?->unit?->name ?? 'units' }}
                            </td>
                            <td class="text-end fw-bold text-dark font-monospace">
                                TZS {{ number_format($item->unit_cost, 2) }}
                            </td>
                            <td class="text-end fw-bold text-primary font-monospace">
                                TZS {{ number_format($item->total_cost, 2) }}
                            </td>
                            <td class="pe-4 py-3">
                                @if(!empty($layers))
                                    <div class="d-flex flex-column gap-1.5" style="max-width: 450px;">
                                        @foreach($layers as $layer)
                                            <div class="p-2 rounded border bg-light text-dark small">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fw-bold text-primary font-monospace extra-small">
                                                        <i class="bi bi-layers me-1"></i>Batch #{{ $layer['batch_no'] ?? $layer['batch_id'] }}
                                                    </span>
                                                    <span class="badge bg-secondary-subtle text-dark extra-small font-monospace">
                                                        TZS {{ number_format($layer['unit_cost'] ?? 0, 2) }} / unit
                                                    </span>
                                                </div>
                                                <div class="d-flex justify-content-between text-muted extra-small">
                                                    <span>Consumed: <strong>{{ number_format($layer['quantity'] ?? 0, 4) }} {{ $ing?->unit?->name }}</strong></span>
                                                    <span>Cost: <strong class="text-dark">TZS {{ number_format($layer['cost'] ?? 0, 2) }}</strong></span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">No FIFO layer (Non-inventory tracked)</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
