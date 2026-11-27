@extends('layouts.business')

@section('title', __('messages.kitchen_production_command_center'))

@push('styles')
<style>
    .production-wrapper { padding: 1.5rem; }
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
<div class="production-wrapper container-fluid">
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

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-fire text-primary me-2"></i>{{ __('messages.kitchen_production_command_center') }}
            </h3>
            <p class="text-muted mb-0 small">{{ __('messages.kitchen_production_desc') }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('tenant.hotel.conversions.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left-right me-1"></i> {{ __('messages.unit_conversions') }}
            </a>
            <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-journal-richtext me-1"></i> {{ __('messages.food_recipes_master') }}
            </a>
            <a href="{{ route('tenant.hotel.production.create') }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="bi bi-play-circle-fill me-1"></i> {{ __('messages.plan_cook_new_batch') }}
            </a>
        </div>
    </div>


    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.production.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('messages.search_production_placeholder') }}" value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all_production_statuses') }}</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>{{ __('messages.draft') ?? 'Draft' }}</option>
                        <option value="planned" {{ request('status') === 'planned' ? 'selected' : '' }}>{{ __('messages.planned') ?? 'Planned' }}</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>{{ __('messages.in_progress') ?? 'In Progress' }}</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>{{ __('messages.completed') ?? 'Completed' }}</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') ?? 'Cancelled' }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="location_id" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all_locations') }}</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> {{ __('messages.filter') }}</button>
                    @if(request()->anyFilled(['search', 'status', 'location_id']))
                        <a href="{{ route('tenant.hotel.production.index') }}" class="btn btn-outline-secondary rounded-3" title="{{ __('messages.clear_filters') }}"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Production Batches Table -->
    <div class="card border-0 rounded-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="sf-table-thead small text-uppercase fw-semibold">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>{{ __('messages.batch_number') }}</th>
                        <th>{{ __('messages.recipe_and_food_item') }}</th>
                        <th>{{ __('messages.kitchen_location') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th>{{ __('messages.target_vs_actual_yield') }}</th>
                        <th>{{ __('messages.total_actual_cost') }}</th>
                        <th>{{ __('messages.cost_per_portion') }}</th>
                        <th class="text-end pe-4">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php $currentDateGroup = null; @endphp
                    @forelse($batches as $b)
                        @php
                            $batchDateStr = $b->created_at->format('Y-m-d');
                        @endphp
                        @if($currentDateGroup !== $batchDateStr)
                            @php $currentDateGroup = $batchDateStr; @endphp
                            <tr class="table-light">
                                <td colspan="9" class="ps-4 py-2 fw-bold text-dark bg-secondary bg-opacity-10 border-top border-bottom">
                                    <div class="d-flex align-items-center justify-content-between pe-3">
                                        <div>
                                            <i class="bi bi-calendar3 text-primary me-2 fs-6"></i>
                                            <span class="fs-6 text-uppercase tracking-wider">{{ $b->created_at->format('l, d F Y') }}</span>
                                        </div>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold">
                                            {{ __('messages.batches_cooked', ['count' => $batches->filter(fn($item) => $item->created_at->format('Y-m-d') === $batchDateStr)->count()]) }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td class="ps-4 text-muted small fw-bold font-monospace">{{ sprintf('%02d', $batches->firstItem() + $loop->index) }}</td>
                            <td>
                                <div class="font-monospace fw-bold text-primary">{{ $b->batch_no }}</div>
                                <div class="small text-muted">{{ $b->created_at->format('H:i A') }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $b->recipe?->name ?? $b->product?->name }}</div>
                                <div class="small text-muted">{{ __('messages.food_item') }}: {{ $b->product?->name }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><i class="bi bi-geo-alt me-1"></i>{{ $b->inventoryLocation?->name ?? 'Main Store' }}</span>
                            </td>
                            <td>
                                @if($b->status === 'draft')
                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-3">{{ __('messages.draft') ?? 'Draft' }}</span>
                                @elseif($b->status === 'planned')
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3">{{ __('messages.planned') ?? 'Planned' }}</span>
                                @elseif($b->status === 'in_progress')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3"><i class="bi bi-fire me-1"></i>{{ __('messages.in_progress') ?? 'In Progress' }}</span>
                                @elseif($b->status === 'completed')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3"><i class="bi bi-check-circle me-1"></i>{{ __('messages.completed') ?? 'Completed' }}</span>
                                @elseif($b->status === 'cancelled')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">{{ __('messages.cancelled') ?? 'Cancelled' }}</span>
                                @endif

                                @if($b->status === 'completed')
                                    @if(!$b->is_perishable)
                                        <div class="mt-1"><span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2" style="font-size: 0.68rem;">{{ __('messages.long_shelf_life') }}</span></div>
                                    @elseif(($b->remaining_yield_qty ?? 0) <= 0)
                                        <div class="mt-1"><span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2" style="font-size: 0.68rem;">{{ __('messages.fully_consumed') }}</span></div>
                                    @elseif($b->is_expired)
                                        <div class="mt-1"><span class="badge bg-danger text-white rounded-pill px-2" style="font-size: 0.68rem;"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ __('messages.expired') }}</span></div>
                                    @elseif($b->hours_until_expiry !== null && $b->hours_until_expiry <= 3)
                                        <div class="mt-1"><span class="badge bg-warning text-dark rounded-pill px-2" style="font-size: 0.68rem;"><i class="bi bi-clock-history me-1"></i>{{ __('messages.expiring_soon') }}</span></div>
                                    @else
                                        <div class="mt-1"><span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2" style="font-size: 0.68rem;"><i class="bi bi-shield-check me-1"></i>{{ __('messages.fresh') }}</span></div>
                                    @endif
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">
                                    {{ __('messages.target') }}: {{ number_format($b->target_yield_qty, 2) }} {{ $b->targetYieldUnit?->short_name }}
                                </div>
                                @if($b->status === 'completed')
                                    <div class="small text-success font-monospace">
                                        {{ __('messages.cooked') }}: {{ number_format($b->actual_yield_qty, 2) }} {{ $b->actualYieldUnit?->short_name ?? $b->targetYieldUnit?->short_name }}
                                    </div>
                                    @php
                                        $soldQty = (float) $b->costAllocations->sum('quantity');
                                        $spoiledQty = (float) $b->wastes->sum('quantity');
                                        $spoiledCost = (float) $b->wastes->sum('total_cost');
                                        $remQty = (float) ($b->remaining_yield_qty ?? 0);
                                    @endphp
                                    @if($soldQty > 0)
                                        <div class="small text-info font-monospace fw-semibold">
                                            <i class="bi bi-cart-check me-1"></i>{{ __('messages.sold') }}: {{ number_format($soldQty, 2) }} {{ $b->actualYieldUnit?->short_name ?? $b->targetYieldUnit?->short_name }}
                                        </div>
                                    @endif
                                    <div class="small {{ $remQty > 0 ? 'text-primary fw-bold' : 'text-muted opacity-75' }} font-monospace">
                                        <i class="bi bi-box-seam me-1"></i>{{ __('messages.rem') }}: {{ number_format($remQty, 2) }} {{ $b->actualYieldUnit?->short_name ?? $b->targetYieldUnit?->short_name }}
                                    </div>
                                    @if($spoiledQty > 0)
                                        <div class="small text-danger font-monospace fw-bold mt-1">
                                            <i class="bi bi-trash3-fill me-1"></i>{{ __('messages.spoiled') }}: {{ number_format($spoiledQty, 2) }} {{ $b->actualYieldUnit?->short_name ?? $b->targetYieldUnit?->short_name }} (TZS {{ number_format($spoiledCost, 2) }})
                                        </div>
                                    @endif
                                @else
                                    <div class="small text-muted">Actual: Pending completion</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">TZS {{ number_format($b->total_actual_cost, 2) }}</div>
                                <div class="small text-muted">{{ __('messages.mat_cost') }}: TZS {{ number_format($b->material_cost, 2) }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-primary font-monospace">TZS {{ number_format($b->cost_per_unit, 2) }}</div>
                                <div class="small text-muted">{{ __('messages.per') }} {{ $b->targetYieldUnit?->short_name }}</div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('tenant.hotel.production.show', $b->id) }}" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                                        <i class="bi bi-eye-fill me-1"></i> {{ __('messages.manage_batch') }}
                                    </a>
                                    @if($b->status === 'planned')
                                        <form action="{{ route('tenant.hotel.production.start', $b->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-warning rounded-pill px-2" title="{{ __('messages.start_cooking') }}">
                                                <i class="bi bi-play-fill me-1"></i> {{ __('messages.start_cooking') }}
                                            </button>
                                        </form>
                                    @endif
                                    <form action="{{ route('tenant.hotel.production.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete Batch #{{ $b->batch_no }}?');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="{{ __('messages.delete_batch') }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-fire fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <h6>{{ __('messages.no_production_batches_found') }}</h6>
                                <p class="small mb-3">{{ __('messages.no_production_batches_desc') }}</p>
                                <a href="{{ route('tenant.hotel.production.create') }}" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                                    <i class="bi bi-play-circle-fill me-1"></i> {{ __('messages.plan_cook_new_batch') }}
                                </a>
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
