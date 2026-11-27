@extends('layouts.business')

@section('title', __('messages.fifo_stock_layers_title', ['name' => $ingredient->name]))

@push('styles')
<style>
    .fifo-detail-wrapper {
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
<div class="fifo-detail-wrapper container-fluid">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-sm btn-outline-secondary rounded-circle px-2 py-1" title="{{ __('messages.back') }}">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h3 class="fw-bold text-dark mb-0">
                    <i class="bi bi-egg-fried text-primary me-2"></i>{{ __('messages.fifo_stock_layers_title', ['name' => $ingredient->name]) }}
                </h3>
            </div>
            <p class="text-muted mb-0 small ms-4">SKU: <strong class="text-primary font-monospace">{{ $ingredient->sku }}</strong> | {{ __('messages.category') ?? 'Category' }}: <strong>{{ $ingredient->category?->name ?? 'General' }}</strong> | {{ __('messages.unit') }}: <strong>{{ $ingredient->unit?->name ?? 'Pcs' }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.hotel.ingredients.fifo-batches') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-layers-half me-1"></i> {{ __('messages.all_fifo_batches_hub') }}
            </a>
            <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="bi bi-list me-1"></i> {{ __('messages.back') }}
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">{{ __('messages.total_stock_on_hand') }}</span>
                <h4 class="fw-bold text-primary mb-0 font-monospace">{{ number_format($totalOnHand, 2) }} {{ $ingredient->unit?->name }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">{{ __('messages.active_batches') }}</span>
                <h4 class="fw-bold text-success mb-0 font-monospace">{{ number_format($activeBatches->count()) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">{{ __('messages.total_kitchen_usage') }}</span>
                <h4 class="fw-bold text-warning mb-0 font-monospace">{{ number_format($totalUsedQty, 2) }} {{ $ingredient->unit?->name }}</h4>
                <small class="text-muted">TZS {{ number_format($totalUsedCost, 2) }}</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm p-3 stat-card">
                <span class="text-muted small fw-bold text-uppercase d-block mb-1">{{ __('messages.total_valuation') }}</span>
                <h4 class="fw-bold text-dark mb-0 font-monospace">TZS {{ number_format($totalValuation, 2) }}</h4>
            </div>
        </div>
    </div>

    <!-- Active FIFO Layers Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-box-seam me-2"></i>{{ __('messages.active_fifo_layers_title') }}</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead small text-uppercase fw-semibold">
                    <tr>
                        <th class="ps-4">{{ __('messages.order_num') }}</th>
                        <th>{{ __('messages.batch_code') }}</th>
                        <th>{{ __('messages.store_location') }}</th>
                        <th class="text-center">{{ __('messages.received_qty') }}</th>
                        <th class="text-center">{{ __('messages.remaining_qty') }}</th>
                        <th class="text-end">{{ __('messages.unit_cost_col') }}</th>
                        <th class="text-end">{{ __('messages.layer_value') }}</th>
                        <th class="text-center">{{ __('messages.purchase_payment') }}</th>
                        <th class="text-center">{{ __('messages.received_date') }}</th>
                        <th class="text-center">{{ __('messages.usage_details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activeBatches as $index => $batch)
                        @php
                            $purchase = $batch->purchase;
                            $payStatus = $purchase?->status ?? 'paid';
                            $paymentRecord = $purchase?->payments->first();
                            $payMethod = $paymentRecord?->method ?? 'cash';
                            $layerVal = $batch->quantity_remaining * $batch->unit_cost;
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold text-muted">#{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-bold font-monospace text-primary fs-6"><i class="bi bi-upc-scan me-1"></i>{{ $batch->batch_no }}</div>
                                @if($batch->expiry_date)
                                    <small class="text-danger d-block fw-bold"><i class="bi bi-calendar-event me-1"></i>Exp: {{ $batch->expiry_date->format('Y-m-d') }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <i class="bi bi-building me-1"></i>{{ $batch->inventoryLocation?->name ?? 'Main Store' }}
                                </span>
                            </td>
                            <td class="text-center fw-bold text-secondary">
                                {{ number_format($batch->quantity_received, 2) }} {{ $ingredient->unit?->name }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success fs-6 px-2.5 py-1 font-monospace">
                                    {{ number_format($batch->quantity_remaining, 2) }} {{ $ingredient->unit?->name }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark">
                                TZS {{ number_format($batch->unit_cost, 2) }}
                            </td>
                            <td class="text-end fw-bold text-primary font-monospace">
                                TZS {{ number_format($layerVal, 2) }}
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
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#usageDetailsModal_{{ $batch->id }}">
                                    <i class="bi bi-clock-history me-1"></i> {{ __('messages.usage_details') }}
                                </button>
                            </td>
                        </tr>

                        <!-- Modal: Usage Details for Batch #{{ $batch->batch_no }} -->
                        <div class="modal fade" id="usageDetailsModal_{{ $batch->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title fw-bold text-dark">
                                            <i class="bi bi-layers-half text-primary me-2"></i>{{ __('messages.usage_details') }} - Batch #{{ $batch->batch_no }}
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="p-3 bg-light rounded-3 mb-4">
                                            <div class="row g-2 text-dark small">
                                                <div class="col-md-4">
                                                    <span class="text-muted d-block">{{ __('messages.store_location') }}:</span>
                                                    <strong>{{ $batch->inventoryLocation?->name ?? 'Main Store' }}</strong>
                                                </div>
                                                <div class="col-md-4">
                                                    <span class="text-muted d-block">{{ __('messages.received_qty') }}:</span>
                                                    <strong>{{ number_format($batch->quantity_received, 2) }} {{ $ingredient->unit?->name }}</strong>
                                                </div>
                                                <div class="col-md-4">
                                                    <span class="text-muted d-block">{{ __('messages.remaining_qty') }}:</span>
                                                    <strong class="text-success">{{ number_format($batch->quantity_remaining, 2) }} {{ $ingredient->unit?->name }}</strong>
                                                </div>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold text-dark mb-3">
                                            <i class="bi bi-fire text-warning me-1"></i> {{ __('messages.kitchen_production_batch_usages') }}
                                        </h6>

                                        @php
                                            $batchLocationUsages = $productionUsages->filter(function($u) use ($batch) {
                                                return $u->batch?->inventory_location_id == $batch->inventory_location_id;
                                            });
                                        @endphp

                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle mb-0">
                                                <thead class="sf-table-thead small text-uppercase">
                                                    <tr>
                                                        <th>{{ __('messages.production_batch') }}</th>
                                                        <th>{{ __('messages.food_item_produced') }}</th>
                                                        <th class="text-center">{{ __('messages.used_qty') }}</th>
                                                        <th class="text-end">{{ __('messages.usage_cost') }}</th>
                                                        <th>{{ __('messages.logged_by') }}</th>
                                                        <th class="text-center">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($batchLocationUsages as $usage)
                                                        @php $pBatch = $usage->batch; @endphp
                                                        <tr>
                                                            <td>
                                                                <div class="fw-bold font-monospace text-primary small">{{ $pBatch?->batch_no }}</div>
                                                                <small class="text-muted">{{ ucfirst($pBatch?->status ?? 'completed') }}</small>
                                                            </td>
                                                            <td>
                                                                <div class="fw-bold text-dark small">{{ $pBatch?->product?->name }}</div>
                                                                @if($pBatch?->recipe)
                                                                    <div class="small text-muted" style="font-size: 11px;"><i class="bi bi-book me-1"></i>{{ $pBatch->recipe->name }}</div>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                <span class="badge bg-danger-subtle text-danger font-monospace">
                                                                    -{{ number_format($usage->actual_qty, 2) }} {{ $ingredient->unit?->name }}
                                                                </span>
                                                            </td>
                                                            <td class="text-end font-monospace small">
                                                                TZS {{ number_format($usage->total_cost, 2) }}
                                                            </td>
                                                            <td class="small">
                                                                {{ $usage->user?->name ?? 'System' }}
                                                                <div class="text-muted" style="font-size: 11px;">{{ $usage->created_at->format('d M Y, H:i') }}</div>
                                                            </td>
                                                            <td class="text-center">
                                                                @if($pBatch)
                                                                    <a href="{{ route('tenant.hotel.production.show', $pBatch->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5" style="font-size: 11px;">
                                                                        <i class="bi bi-eye"></i> {{ __('messages.view_batch') }}
                                                                    </a>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="6" class="text-center py-3 text-muted small">
                                                                {{ __('messages.no_kitchen_usages_logged') }}
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                {{ __('messages.no_active_fifo_layers') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Depleted Historical Batches Card -->
    @if($depletedBatches->isNotEmpty())
        <div class="card border-0 rounded-4 shadow-sm overflow-hidden opacity-75 mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0 text-secondary"><i class="bi bi-clock-history me-2"></i>{{ __('messages.depleted_historical_batches') }}</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="sf-table-thead small text-uppercase fw-semibold">
                        <tr>
                            <th class="ps-4">{{ __('messages.batch_code') }}</th>
                            <th>{{ __('messages.store_location') }}</th>
                            <th class="text-center">{{ __('messages.received_qty') }}</th>
                            <th class="text-center">{{ __('messages.remaining_qty') }}</th>
                            <th class="text-end">{{ __('messages.unit_cost_col') }}</th>
                            <th class="text-center">{{ __('messages.received_date') }}</th>
                            <th class="text-center">{{ __('messages.usage_details') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($depletedBatches as $batch)
                            <tr class="table-light">
                                <td class="ps-4 font-monospace text-muted">{{ $batch->batch_no }}</td>
                                <td>{{ $batch->inventoryLocation?->name ?? 'Main Store' }}</td>
                                <td class="text-center">{{ number_format($batch->quantity_received, 2) }}</td>
                                <td class="text-center"><span class="badge bg-secondary">0.00</span></td>
                                <td class="text-end">TZS {{ number_format($batch->unit_cost, 2) }}</td>
                                <td class="text-center text-muted small">{{ $batch->received_at->format('Y-m-d H:i') }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#usageDetailsModal_{{ $batch->id }}">
                                        <i class="bi bi-clock-history me-1"></i> {{ __('messages.usage_details') }}
                                    </button>
                                </td>
                            </tr>

                            <!-- Modal: Usage Details for Depleted Batch #{{ $batch->batch_no }} -->
                            <div class="modal fade" id="usageDetailsModal_{{ $batch->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content border-0 shadow-lg rounded-4">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold text-dark">
                                                <i class="bi bi-layers-half text-primary me-2"></i>{{ __('messages.usage_details') }} - Batch #{{ $batch->batch_no }}
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="p-3 bg-light rounded-3 mb-4">
                                                <div class="row g-2 text-dark small">
                                                    <div class="col-md-4">
                                                        <span class="text-muted d-block">{{ __('messages.store_location') }}:</span>
                                                        <strong>{{ $batch->inventoryLocation?->name ?? 'Main Store' }}</strong>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <span class="text-muted d-block">{{ __('messages.received_qty') }}:</span>
                                                        <strong>{{ number_format($batch->quantity_received, 2) }} {{ $ingredient->unit?->name }}</strong>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <span class="text-muted d-block">{{ __('messages.remaining_qty') }}:</span>
                                                        <strong class="text-secondary">0.00 (Depleted)</strong>
                                                    </div>
                                                </div>
                                            </div>

                                            <h6 class="fw-bold text-dark mb-3">
                                                <i class="bi bi-fire text-warning me-1"></i> {{ __('messages.kitchen_production_batch_usages') }}
                                            </h6>

                                            @php
                                                $batchLocationUsages = $productionUsages->filter(function($u) use ($batch) {
                                                    return $u->batch?->inventory_location_id == $batch->inventory_location_id;
                                                });
                                            @endphp

                                            <div class="table-responsive">
                                                <table class="table table-hover align-middle mb-0">
                                                    <thead class="sf-table-thead small text-uppercase">
                                                        <tr>
                                                            <th>{{ __('messages.production_batch') }}</th>
                                                            <th>{{ __('messages.food_item_produced') }}</th>
                                                            <th class="text-center">{{ __('messages.used_qty') }}</th>
                                                            <th class="text-end">{{ __('messages.usage_cost') }}</th>
                                                            <th>{{ __('messages.logged_by') }}</th>
                                                            <th class="text-center">Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($batchLocationUsages as $usage)
                                                            @php $pBatch = $usage->batch; @endphp
                                                            <tr>
                                                                <td>
                                                                    <div class="fw-bold font-monospace text-primary small">{{ $pBatch?->batch_no }}</div>
                                                                    <small class="text-muted">{{ ucfirst($pBatch?->status ?? 'completed') }}</small>
                                                                </td>
                                                                <td>
                                                                    <div class="fw-bold text-dark small">{{ $pBatch?->product?->name }}</div>
                                                                    @if($pBatch?->recipe)
                                                                        <div class="small text-muted" style="font-size: 11px;"><i class="bi bi-book me-1"></i>{{ $pBatch->recipe->name }}</div>
                                                                    @endif
                                                                </td>
                                                                <td class="text-center">
                                                                    <span class="badge bg-danger-subtle text-danger font-monospace">
                                                                        -{{ number_format($usage->actual_qty, 2) }} {{ $ingredient->unit?->name }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-end font-monospace small">
                                                                    TZS {{ number_format($usage->total_cost, 2) }}
                                                                </td>
                                                                <td class="small">
                                                                    {{ $usage->user?->name ?? 'System' }}
                                                                    <div class="text-muted" style="font-size: 11px;">{{ $usage->created_at->format('d M Y, H:i') }}</div>
                                                                </td>
                                                                <td class="text-center">
                                                                    @if($pBatch)
                                                                        <a href="{{ route('tenant.hotel.production.show', $pBatch->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-0.5" style="font-size: 11px;">
                                                                            <i class="bi bi-eye"></i> {{ __('messages.view_batch') }}
                                                                        </a>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="6" class="text-center py-3 text-muted small">
                                                                    {{ __('messages.no_kitchen_usages_logged') }}
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Kitchen Production Batch Usages Summary Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-fire text-warning me-2"></i>{{ __('messages.kitchen_production_batch_usages') }}
            </h5>
            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill font-monospace px-3 py-1.5 fs-7">
                Total Used: {{ number_format($totalUsedQty, 2) }} {{ $ingredient->unit?->name }} (TZS {{ number_format($totalUsedCost, 2) }})
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead small text-uppercase fw-semibold">
                    <tr>
                        <th class="ps-4">{{ __('messages.order_num') }}</th>
                        <th>{{ __('messages.production_batch') }}</th>
                        <th>{{ __('messages.food_item_produced') }}</th>
                        <th>{{ __('messages.store_location') }}</th>
                        <th class="text-center">{{ __('messages.used_qty') }}</th>
                        <th class="text-end">{{ __('messages.unit_cost_col') }}</th>
                        <th class="text-end">{{ __('messages.usage_cost') }}</th>
                        <th>{{ __('messages.logged_by') }}</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productionUsages as $usage)
                        @php
                            $pBatch = $usage->batch;
                        @endphp
                        <tr>
                            <td class="ps-4 fw-bold text-muted">#{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-bold font-monospace text-primary fs-6">
                                    <i class="bi bi-upc-scan me-1"></i>{{ $pBatch?->batch_no }}
                                </div>
                                @if($pBatch?->status === 'completed')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small"><i class="bi bi-check-circle me-1"></i>{{ __('messages.completed') ?? 'Completed' }}</span>
                                @elseif($pBatch?->status === 'in_progress')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill small"><i class="bi bi-fire me-1"></i>{{ __('messages.in_progress') ?? 'In Progress' }}</span>
                                @elseif($pBatch?->status === 'planned')
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill small">{{ __('messages.planned') ?? 'Planned' }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill small">{{ ucfirst($pBatch?->status ?? 'draft') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $pBatch?->product?->name }}</div>
                                @if($pBatch?->recipe)
                                    <div class="small text-muted"><i class="bi bi-book me-1"></i>{{ $pBatch->recipe->name }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <i class="bi bi-building me-1"></i>{{ $pBatch?->inventoryLocation?->name ?? 'Main Store' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-danger-subtle text-danger fs-6 px-2.5 py-1 font-monospace fw-bold">
                                    -{{ number_format($usage->actual_qty, 2) }} {{ $ingredient->unit?->name }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark font-monospace">
                                TZS {{ number_format($usage->unit_cost, 2) }}
                            </td>
                            <td class="text-end fw-bold text-danger font-monospace">
                                TZS {{ number_format($usage->total_cost, 2) }}
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small">{{ $usage->user?->name ?? 'System' }}</div>
                                <small class="text-muted d-block">{{ $usage->created_at->format('H:i, d M Y') }}</small>
                            </td>
                            <td class="text-center">
                                @if($pBatch)
                                    <a href="{{ route('tenant.hotel.production.show', $pBatch->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-eye me-1"></i> {{ __('messages.view_batch') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                <i class="bi bi-clipboard-x fs-2 d-block mb-1 text-secondary opacity-50"></i>
                                {{ __('messages.no_kitchen_usages_logged') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
