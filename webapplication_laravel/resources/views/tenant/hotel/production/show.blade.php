@extends('layouts.business')

@section('title', 'Batch #' . $batch->batch_no . ' - ' . __('messages.kitchen_command_center'))

@push('styles')
<style>
    .show-batch-wrapper { padding: 1.5rem; }
    .sf-table-thead { background-color: #f8fafc; color: #475569; }

    /* Theme Adaptive Overrides */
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
<div class="show-batch-wrapper container-fluid">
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

    <!-- Header Banner -->
    <div class="card border-0 rounded-4 shadow-sm mb-4 bg-dark text-white">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="font-monospace fs-5 text-warning fw-bold">{{ $batch->batch_no }}</span>
                        @if($batch->status === 'draft')
                            <span class="badge bg-secondary rounded-pill px-3">{{ __('messages.draft') ?? 'Draft' }}</span>
                        @elseif($batch->status === 'planned')
                            <span class="badge bg-info text-dark rounded-pill px-3">{{ __('messages.planned') ?? 'Planned' }}</span>
                        @elseif($batch->status === 'in_progress')
                            <span class="badge bg-warning text-dark rounded-pill px-3"><i class="bi bi-fire me-1"></i>{{ __('messages.in_progress') ?? 'In Progress' }}</span>
                        @elseif($batch->status === 'completed')
                            <span class="badge bg-success rounded-pill px-3"><i class="bi bi-check-circle me-1"></i>{{ __('messages.completed') ?? 'Completed' }}</span>
                        @elseif($batch->status === 'cancelled')
                            <span class="badge bg-danger rounded-pill px-3">{{ __('messages.cancelled') ?? 'Cancelled' }}</span>
                        @endif

                        @if($batch->status === 'completed')
                            @if(!$batch->is_perishable)
                                <span class="badge bg-info text-dark rounded-pill px-3">Long Shelf-Life</span>
                            @elseif(($batch->remaining_yield_qty ?? 0) <= 0)
                                <span class="badge bg-secondary rounded-pill px-3">Fully Consumed</span>
                            @elseif($batch->is_expired)
                                <span class="badge bg-danger text-white rounded-pill px-3"><i class="bi bi-exclamation-triangle-fill me-1"></i>Expired</span>
                            @elseif($batch->hours_until_expiry !== null && $batch->hours_until_expiry <= 3)
                                <span class="badge bg-warning text-dark rounded-pill px-3"><i class="bi bi-clock-history me-1"></i>Expiring Soon</span>
                            @else
                                <span class="badge bg-success text-white rounded-pill px-3"><i class="bi bi-shield-check me-1"></i>Fresh (Expires {{ $batch->expires_at?->format('d M H:i') }})</span>
                            @endif
                        @endif
                    </div>
                    <h3 class="fw-bold mb-1">{{ $batch->recipe?->name ?? $batch->product?->name }}</h3>
                    <div class="text-white-50 small d-flex flex-wrap gap-3">
                        <span><i class="bi bi-box-seam me-1"></i> {{ __('messages.food_product') }}: <strong>{{ $batch->product?->name }}</strong></span>
                        <span><i class="bi bi-geo-alt me-1"></i> {{ __('messages.location') }}: <strong>{{ $batch->inventoryLocation?->name }}</strong></span>
                        <span><i class="bi bi-clock me-1"></i> {{ __('messages.created') ?? 'Created' }}: <strong>{{ $batch->created_at->format('d M Y, H:i') }}</strong></span>
                    </div>
                </div>

                <!-- Action Controls -->
                <div class="d-flex gap-2 flex-wrap">
                    @if($batch->status === 'planned')
                        <form action="{{ route('tenant.hotel.production.start', $batch->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-warning rounded-pill px-3 shadow-sm">
                                <i class="bi bi-play-fill me-1"></i> {{ __('messages.start_cooking') }}
                            </button>
                        </form>
                    @endif

                    @if(in_array($batch->status, ['planned', 'in_progress']))
                        <button type="button" class="btn btn-outline-light rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#recordUsageModal">
                            <i class="bi bi-plus-circle me-1"></i> {{ __('messages.record_actual_usage') }}
                        </button>
                        <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#completeBatchModal">
                            <i class="bi bi-check-lg me-1"></i> {{ __('messages.complete_production') }}
                        </button>
                    @endif

                    @if($batch->status === 'completed' && ($batch->remaining_yield_qty ?? 0) > 0)
                        <button type="button" class="btn btn-outline-danger rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#recordSpoilageModal">
                            <i class="bi bi-trash3 me-1"></i> Record Spoilage / Waste
                        </button>
                    @endif

                    <button type="button" class="btn btn-outline-info text-white rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#editBatchModal">
                        <i class="bi bi-pencil-square me-1"></i> Edit Batch
                    </button>

                    @if($batch->status !== 'completed' && $batch->status !== 'cancelled')
                        <form action="{{ route('tenant.hotel.production.cancel', $batch->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this batch?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger rounded-pill px-3">
                                <i class="bi bi-x-circle me-1"></i> {{ __('messages.cancel') }}
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('tenant.hotel.production.destroy', $batch->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete Batch #{{ $batch->batch_no }}? This action cannot be undone.');" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger rounded-pill px-3 shadow-sm" title="{{ __('messages.delete_batch') }}">
                            <i class="bi bi-trash me-1"></i> {{ __('messages.delete_batch') }}
                        </button>
                    </form>

                    <a href="{{ route('tenant.hotel.production.index') }}" class="btn btn-secondary rounded-pill px-3">
                        <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold text-uppercase">{{ __('messages.target_vs_actual_yield') }}</div>
                    <div class="fs-4 fw-bold text-dark mt-1">
                        {{ number_format($batch->target_yield_qty, 2) }} {{ $batch->targetYieldUnit?->short_name }}
                    </div>
                    @if($batch->status === 'completed')
                        <div class="small text-success fw-bold font-monospace">
                            {{ __('messages.actual') }}: {{ number_format($batch->actual_yield_qty, 2) }} {{ $batch->actualYieldUnit?->short_name }}
                            <span class="{{ $batch->yield_variance_qty < 0 ? 'text-danger' : 'text-success' }}">
                                ({{ $batch->yield_variance_qty > 0 ? '+' : '' }}{{ number_format($batch->yield_variance_qty, 2) }})
                            </span>
                        </div>
                        <div class="small text-primary font-monospace fw-bold mt-1">
                            <i class="bi bi-box-seam me-1"></i>Remaining Batch Stock: {{ number_format($batch->remaining_yield_qty ?? $batch->actual_yield_qty, 2) }} {{ $batch->actualYieldUnit?->short_name }}
                        </div>
                    @else
                        <div class="small text-muted">{{ __('messages.pending_completion') }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold text-uppercase">{{ __('messages.material_cost') }}</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">
                        TZS {{ number_format($batch->material_cost, 2) }}
                    </div>
                    <div class="small text-muted">{{ __('messages.raw_ingredients_cost') }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold text-uppercase">{{ __('messages.labor_overhead') }}</div>
                    <div class="fs-4 fw-bold text-dark mt-1 font-monospace">
                        TZS {{ number_format($batch->labor_cost + $batch->overhead_cost, 2) }}
                    </div>
                    <div class="small text-muted">{{ __('messages.labor') }}: TZS {{ number_format($batch->labor_cost, 2) }} | {{ __('messages.overhead') }}: TZS {{ number_format($batch->overhead_cost, 2) }}</div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 rounded-4 shadow-sm h-100 bg-primary-subtle text-primary border-primary-subtle">
                <div class="card-body p-3">
                    <div class="text-primary small fw-bold text-uppercase">{{ __('messages.food_cost_portion') }}</div>
                    <div class="fs-4 fw-bold text-primary mt-1 font-monospace">
                        TZS {{ number_format($batch->cost_per_unit, 2) }}
                    </div>
                    <div class="small text-primary-emphasis">
                        {{ __('messages.total') }}: TZS {{ number_format($batch->total_actual_cost, 2) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Requirements & Actual Usages Section -->
    <div class="row g-4 mb-4">
        <!-- Requirements Snapshot -->
        <div class="col-lg-12">
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center flex-wrap gap-2">
                        <i class="bi bi-file-earmark-text text-primary"></i>
                        <span>{{ __('messages.expected_ingredient_requirements') }}</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-7"><i class="bi bi-layers-half me-1"></i>{{ __('messages.active_fifo_store_pricing') }}</span>
                    </h5>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill">{{ __('messages.scaling_factor') }}: {{ number_format($batch->scaling_factor, 2) }}x</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-hover mb-0">
                            <thead class="sf-table-thead small text-uppercase fw-semibold">
                                <tr>
                                    <th class="ps-4">{{ __('messages.ingredient_name') }}</th>
                                    <th>{{ __('messages.source_recipe_qty') }}</th>
                                    <th>{{ __('messages.waste_percent') }}</th>
                                    <th>{{ __('messages.expected_gross_qty') }}</th>
                                    <th>{{ __('messages.store_raw_stock_available') }}</th>
                                    <th>{{ __('messages.store_fifo_unit_cost') }}</th>
                                    <th>{{ __('messages.fifo_total_cost') }}</th>
                                    <th>{{ __('messages.consumption_type') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($batch->requirements as $req)
                                    @php
                                        $storeStockRecord = $req->ingredientProduct?->stocks->firstWhere('inventory_location_id', $batch->inventory_location_id);
                                        $availableStoreStock = $storeStockRecord ? (float) $storeStockRecord->quantity : 0.0;
                                        $isSufficient = $availableStoreStock >= (float) $req->expected_qty;
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $req->ingredientProduct?->name }}</div>
                                            @if($req->notes)
                                                <div class="small text-muted">{{ $req->notes }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="font-monospace fw-semibold">{{ number_format($req->recipe_source_qty, 2) }}</span>
                                            <span class="small text-muted">{{ $req->recipeSourceUnit?->short_name }}</span>
                                        </td>
                                        <td>
                                            @if($req->waste_percent > 0)
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">{{ number_format($req->waste_percent, 1) }}% Waste</span>
                                            @else
                                                <span class="text-muted small">0%</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary font-monospace fs-6">
                                                {{ number_format($req->expected_qty, 4) }} {{ $req->unit?->short_name }}
                                            </div>
                                        </td>
                                        <td>
                                            @if($availableStoreStock > 0)
                                                <span class="badge {{ $isSufficient ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }} rounded-pill px-3 py-1.5 font-monospace fw-bold" style="font-size: 12px;">
                                                    <i class="bi {{ $isSufficient ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>
                                                    {{ number_format($availableStoreStock, 2) }} {{ $req->unit?->short_name }}
                                                </span>
                                                @if(!$isSufficient)
                                                    <small class="d-block text-danger fw-semibold mt-1" style="font-size: 10.5px;">
                                                        {{ __('messages.shortfall') }}: {{ number_format((float) $req->expected_qty - $availableStoreStock, 2) }}
                                                    </small>
                                                @endif
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1.5 font-monospace fw-bold" style="font-size: 12px;">
                                                    <i class="bi bi-x-circle-fill me-1"></i> {{ __('messages.out_of_stock') }} (0.00)
                                                </span>
                                            @endif
                                        </td>
                                        <td><span class="font-monospace">TZS {{ number_format($req->estimated_unit_cost, 2) }}</span></td>
                                        <td><span class="font-monospace fw-bold text-dark">TZS {{ number_format($req->estimated_total_cost, 2) }}</span></td>
                                        <td>
                                            <span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $req->consumption_type) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">{{ __('messages.no_requirement_snapshots') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actual Usages Recorded -->
        <div class="col-lg-12">
            <div class="card border-0 rounded-4 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-egg-fried text-success me-2"></i>{{ __('messages.actual_kitchen_withdrawals_log') }}
                    </h5>
                    @if(in_array($batch->status, ['planned', 'in_progress']))
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#recordUsageModal">
                            <i class="bi bi-plus-lg me-1"></i> {{ __('messages.record_withdrawal') }}
                        </button>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-hover mb-0">
                            <thead class="sf-table-thead small text-uppercase fw-semibold">
                                <tr>
                                    <th class="ps-4">{{ __('messages.ingredient_product') }}</th>
                                    <th>{{ __('messages.actual_qty') }}</th>
                                    <th>{{ __('messages.reusable_process_detail') }}</th>
                                    <th>{{ __('messages.unit_cost') }}</th>
                                    <th>{{ __('messages.total_cost') }}</th>
                                    <th>{{ __('messages.logged_by') }}</th>
                                    <th>{{ __('messages.recorded_at') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($batch->actualUsages as $usage)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $usage->ingredientProduct?->name }}</div>
                                            @if($usage->notes)
                                                <div class="small text-muted">{{ $usage->notes }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold text-success font-monospace fs-6">
                                                {{ number_format($usage->actual_qty, 4) }} {{ $usage->unit?->short_name }}
                                            </div>
                                        </td>
                                        <td>
                                            @if($usage->opening_qty !== null && $usage->closing_qty !== null)
                                                <div class="small font-monospace">
                                                    Open: {{ number_format($usage->opening_qty, 1) }}L | Issued: {{ number_format($usage->issued_qty ?? 0, 1) }}L | Close: {{ number_format($usage->closing_qty, 1) }}L
                                                </div>
                                                <div class="small text-primary fw-bold">
                                                    {{ __('messages.actual_consumed') }}: {{ number_format($usage->actual_consumed_qty ?? 0, 1) }} L
                                                </div>
                                            @else
                                                <span class="text-muted small">{{ __('messages.standard_direct_withdrawal') }}</span>
                                            @endif
                                        </td>
                                        <td><span class="font-monospace">TZS {{ number_format($usage->unit_cost, 2) }}</span></td>
                                        <td><span class="font-monospace fw-bold text-dark">TZS {{ number_format($usage->total_cost, 2) }}</span></td>
                                        <td><span class="small text-muted">{{ $usage->user?->name ?? 'System' }}</span></td>
                                        <td><span class="small text-muted">{{ $usage->created_at->format('H:i, d M') }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            <i class="bi bi-clipboard-x fs-2 d-block mb-1 text-secondary opacity-50"></i>
                                            <span>{{ __('messages.no_actual_withdrawals_logged') }}</span>
                                            <p class="small mb-0">{{ __('messages.auto_populate_requirements_help') }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            <!-- Smart Audit Trail: Food Spoilage & Waste Write-Off History -->
            @if($batch->wastes && $batch->wastes->count() > 0)
                <div class="card border-0 rounded-4 shadow-sm mb-4 border-start border-danger border-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-danger">
                            <i class="bi bi-shield-check me-2"></i>Smart Audit Trail: Food Spoilage & Loss Write-Offs
                        </h5>
                        <span class="badge bg-danger rounded-pill px-3 py-1">
                            {{ $batch->wastes->count() }} Spoilage Audits (TZS {{ number_format($batch->wastes->sum('total_cost'), 2) }})
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle table-hover mb-0">
                                <thead class="sf-table-thead small text-uppercase fw-semibold">
                                    <tr>
                                        <th class="ps-4">Audit Date & Time</th>
                                        <th>Wasted Quantity</th>
                                        <th>Cost per Portion</th>
                                        <th>Total P&L Spoilage Loss</th>
                                        <th>Reason / Trigger</th>
                                        <th>Recorded By (User)</th>
                                        <th class="pe-4">Stock Movement Reference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($batch->wastes as $w)
                                        <tr>
                                            <td class="ps-4 fw-semibold text-dark">
                                                {{ $w->recorded_at->format('d M Y, H:i:s') }}
                                            </td>
                                            <td>
                                                <span class="badge bg-danger bg-opacity-10 text-danger font-monospace fs-6">
                                                    {{ number_format($w->quantity, 2) }} {{ $batch->targetYieldUnit?->short_name }}
                                                </span>
                                            </td>
                                            <td><span class="font-monospace">TZS {{ number_format($w->unit_cost, 2) }}</span></td>
                                            <td><span class="font-monospace fw-bold text-danger">TZS {{ number_format($w->total_cost, 2) }}</span></td>
                                            <td>
                                                <span class="badge bg-secondary bg-opacity-10 text-dark px-2 py-1 rounded-pill text-uppercase">
                                                    {{ str_replace('_', ' ', $w->reason) }}
                                                </span>
                                                @if($w->notes)
                                                    <div class="small text-muted text-truncate" style="max-width: 200px;" title="{{ $w->notes }}">{{ $w->notes }}</div>
                                                @endif
                                            </td>
                                            <td><span class="small fw-semibold text-dark">{{ $w->user?->name ?? 'System' }}</span></td>
                                            <td class="pe-4">
                                                @if($w->stock_movement_id)
                                                    <span class="badge bg-light text-muted border font-monospace">
                                                        SM-#{{ $w->stock_movement_id }} (OUT)
                                                    </span>
                                                @else
                                                    <span class="text-muted small">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal: Record Actual Usage -->
<div class="modal fade" id="recordUsageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-plus-circle-fill text-primary me-2"></i>{{ __('messages.record_kitchen_withdrawal') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.hotel.production.record-usage', $batch->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">{{ __('messages.linked_expected_requirement') }}</label>
                        <select name="production_ingredient_requirement_id" class="form-select" onchange="onRequirementSelect(this)">
                            <option value="">{{ __('messages.custom_ingredient_extra') }}</option>
                            @foreach($batch->requirements as $req)
                                @php
                                    $stRecord = $req->ingredientProduct?->stocks->firstWhere('inventory_location_id', $batch->inventory_location_id);
                                    $stQty = $stRecord ? (float) $stRecord->quantity : 0.0;
                                @endphp
                                <option value="{{ $req->id }}" 
                                    data-product-id="{{ $req->ingredient_product_id }}"
                                    data-unit-id="{{ $req->unit_id }}"
                                    data-unit-cost="{{ $req->estimated_unit_cost }}"
                                    data-expected-qty="{{ $req->expected_qty }}">
                                    {{ $req->ingredientProduct?->name }} (In Store Stock: {{ number_format($stQty, 2) }} {{ $req->unit?->short_name }} | Expected: {{ number_format($req->expected_qty, 2) }} {{ $req->unit?->short_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">{{ __('messages.ingredient_product') }} <span class="text-danger">*</span></label>
                            <select name="ingredient_product_id" id="usage_ingredient_product_id" class="form-select" required>
                                <option value="">{{ __('messages.select_option') }}</option>
                                @foreach($batch->requirements as $req)
                                    <option value="{{ $req->ingredient_product_id }}">{{ $req->ingredientProduct?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-secondary">{{ __('messages.actual_qty') }} <span class="text-danger">*</span></label>
                            <input type="number" step="0.0001" name="actual_qty" id="usage_actual_qty" class="form-control font-monospace" placeholder="e.g. 20" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-secondary">{{ __('messages.unit') }} <span class="text-danger">*</span></label>
                            <select name="unit_id" id="usage_unit_id" class="form-select" required>
                                @foreach($batch->requirements as $req)
                                    <option value="{{ $req->unit_id }}">{{ $req->unit?->short_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">{{ __('messages.unit_cost_optional') }}</label>
                        <input type="number" step="0.01" name="unit_cost" id="usage_unit_cost" class="form-control font-monospace" placeholder="{{ __('messages.leave_empty_fifo_help') }}">
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-3">
                        <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-droplet-fill text-warning me-1"></i> {{ __('messages.reusable_process_detail_help') }}</h6>
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label small text-muted">{{ __('messages.opening_qty') }}</label>
                                <input type="number" step="0.0001" name="opening_qty" class="form-control form-control-sm font-monospace" placeholder="12">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">{{ __('messages.issued_qty') }}</label>
                                <input type="number" step="0.0001" name="issued_qty" class="form-control form-control-sm font-monospace" placeholder="5">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">{{ __('messages.topup_qty') }}</label>
                                <input type="number" step="0.0001" name="topup_qty" class="form-control form-control-sm font-monospace" placeholder="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">{{ __('messages.closing_qty') }}</label>
                                <input type="number" step="0.0001" name="closing_qty" class="form-control form-control-sm font-monospace" placeholder="13">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">{{ __('messages.notes_reason') }}</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Sifted rice extra withdrawal"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">{{ __('messages.save_withdrawal') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Complete Production Batch -->
<div class="modal fade" id="completeBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-check-circle-fill text-success me-2"></i>{{ __('messages.complete_production_batch', ['batch_no' => $batch->batch_no]) }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.hotel.production.complete', $batch->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-0 rounded-3 small mb-3">
                        <i class="bi bi-shield-lock-fill me-1"></i> <strong>{{ __('messages.atomic_safeguard') }}</strong> {{ __('messages.atomic_safeguard_desc') }}
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">{{ __('messages.actual_usable_yield_qty') }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.0001" name="actual_yield_qty" class="form-control form-control-lg font-monospace fw-bold" value="{{ old('actual_yield_qty', $batch->target_yield_qty) }}" required>
                            <span class="input-group-text font-monospace">{{ $batch->targetYieldUnit?->short_name }}</span>
                        </div>
                        <div class="form-text small">{{ __('messages.actual_yield_help', ['qty' => number_format($batch->target_yield_qty, 2), 'unit' => $batch->targetYieldUnit?->short_name]) }}</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">{{ __('messages.actual_labor_cost') }}</label>
                            <input type="number" step="0.01" name="labor_cost" class="form-control font-monospace" value="{{ old('labor_cost', $batch->labor_cost) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">{{ __('messages.actual_overhead_cost') }}</label>
                            <input type="number" step="0.01" name="overhead_cost" class="form-control font-monospace" value="{{ old('overhead_cost', $batch->overhead_cost) }}">
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="add_to_finished_stock" id="add_to_finished_stock" value="1" checked>
                        <label class="form-check-label fw-bold small text-dark" for="add_to_finished_stock">
                            {{ __('messages.credit_finished_food_stock', ['name' => $batch->product?->name]) }}
                        </label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">{{ __('messages.completion_remarks') }}</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Excellent taste, yield variance within acceptable 2%"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> {{ __('messages.confirm_complete_production') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Record Food Spoilage / Waste -->
<div class="modal fade" id="recordSpoilageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger">
                    <i class="bi bi-trash3-fill me-2"></i>Record Food Spoilage / Waste Write-off
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.hotel.production.spoilage', $batch->id) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-danger border-0 rounded-3 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>P&L Loss Notice:</strong> Recorded spoilage will reduce remaining batch inventory (Remaining: {{ number_format($batch->remaining_yield_qty, 2) }} {{ $batch->targetYieldUnit?->short_name }}) and charge <strong>Food Spoilage Expense</strong> directly to the P&L report.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Spoiled Quantity Wasted <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.0001" name="quantity" class="form-control form-control-lg font-monospace fw-bold" placeholder="e.g. 2.0" max="{{ $batch->remaining_yield_qty }}" required>
                            <span class="input-group-text font-monospace">{{ $batch->targetYieldUnit?->short_name }}</span>
                        </div>
                        <div class="form-text small">Maximum remaining quantity available to discard: {{ number_format($batch->remaining_yield_qty, 2) }} {{ $batch->targetYieldUnit?->short_name }}.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Spoilage Reason <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select" required>
                            <option value="spoilage" selected>Expired / Food Spoilage</option>
                            <option value="quality_reject">Quality Control Reject</option>
                            <option value="damaged">Spilled / Physical Damage</option>
                            <option value="overproduction">Unsold Overproduction</option>
                            <option value="contamination">Contamination</option>
                            <option value="other">Other Reason</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Audit Notes / Comments</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Discarded after 18 hours shelf-life expired at end of evening shift"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 shadow-sm fw-bold">
                        <i class="bi bi-trash3 me-1"></i> Confirm Spoilage Write-Off
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Production Batch -->
<div class="modal fade" id="editBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="bi bi-pencil-square text-primary me-2"></i>Edit Production Batch #{{ $batch->batch_no }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.hotel.production.update', $batch->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Kitchen Store Location <span class="text-danger">*</span></label>
                        <select name="inventory_location_id" class="form-select" {{ $batch->status === 'completed' ? 'disabled' : 'required' }}>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ $batch->inventory_location_id == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($batch->status === 'completed')
                            <input type="hidden" name="inventory_location_id" value="{{ $batch->inventory_location_id }}">
                            <div class="form-text small text-warning">Location locked for completed batch.</div>
                        @endif
                    </div>

                    @if(in_array($batch->status, ['draft', 'planned', 'in_progress']))
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Target Yield Quantity <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.0001" name="target_yield_qty" class="form-control font-monospace fw-bold" value="{{ old('target_yield_qty', $batch->target_yield_qty) }}" required>
                                <span class="input-group-text font-monospace">{{ $batch->targetYieldUnit?->short_name }}</span>
                            </div>
                            <div class="form-text small">Updating target yield automatically recalculates BoM ingredient requirements!</div>
                        </div>
                    @endif

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_perishable" id="editIsPerishable" value="1" {{ old('is_perishable', $batch->is_perishable) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold small text-dark" for="editIsPerishable">
                                    Perishable Food
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Shelf Life (Hours)</label>
                            <input type="number" name="shelf_life_hours" class="form-control font-monospace" placeholder="18" value="{{ old('shelf_life_hours', $batch->shelf_life_hours) }}" min="1">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Labor Cost (TZS)</label>
                            <input type="number" step="0.01" name="labor_cost" class="form-control font-monospace" value="{{ old('labor_cost', $batch->labor_cost) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Overhead Cost (TZS)</label>
                            <input type="number" step="0.01" name="overhead_cost" class="form-control font-monospace" value="{{ old('overhead_cost', $batch->overhead_cost) }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Notes / Remarks</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Batch notes or instructions...">{{ old('notes', $batch->notes) }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">
                        <i class="bi bi-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function onRequirementSelect(selectEl) {
        const option = selectEl.options[selectEl.selectedIndex];
        if (!option.value) return;

        const prodId = option.getAttribute('data-product-id');
        const unitId = option.getAttribute('data-unit-id');
        const unitCost = option.getAttribute('data-unit-cost');
        const expectedQty = option.getAttribute('data-expected-qty');

        if (prodId) document.getElementById('usage_ingredient_product_id').value = prodId;
        if (unitId) document.getElementById('usage_unit_id').value = unitId;
        if (unitCost) document.getElementById('usage_unit_cost').value = unitCost;
        if (expectedQty) document.getElementById('usage_actual_qty').value = expectedQty;
    }
</script>
@endpush
@endsection
