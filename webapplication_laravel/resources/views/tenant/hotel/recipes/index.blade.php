@extends('layouts.business')

@section('title', 'Food Recipes & Costing')

@push('styles')
<style>
    .recipes-wrapper { padding: 1.5rem; }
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
<div class="recipes-wrapper container-fluid">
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
                <i class="bi bi-journal-richtext text-primary me-2"></i>{{ __('messages.recipes_management') }}
            </h3>
            <p class="text-muted mb-0 small">{{ __('messages.recipes_desc') }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('tenant.hotel.conversions.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left-right me-1"></i> {{ __('messages.unit_conversions') }}
            </a>
            <a href="{{ route('tenant.hotel.production.index') }}" class="btn btn-dark rounded-pill px-3 shadow-sm">
                <i class="bi bi-fire me-1"></i> {{ __('messages.kitchen_production_command_center') }}
            </a>
            <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-egg-fried me-1"></i> {{ __('messages.ingredients_list') }}
            </a>
            <a href="{{ route('tenant.hotel.recipes.create') }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> {{ __('messages.create_new_recipe') }}
            </a>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.recipes.index') }}" class="row g-2 align-items-center">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('messages.search_production_placeholder') }}" value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all_production_statuses') }}</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('messages.active_status') }}</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>{{ __('messages.inactive_status') }}</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> {{ __('messages.filter') }}</button>
                    @if(request()->anyFilled(['search', 'status']))
                        <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-outline-secondary rounded-3" title="{{ __('messages.clear_filters') }}"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Recipes List Table -->
    <div class="card border-0 rounded-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="sf-table-thead small text-uppercase fw-semibold">
                    <tr>
                        <th class="ps-4">{{ __('messages.code') }}</th>
                        <th>{{ __('messages.recipe_name') }}</th>
                        <th>{{ __('messages.target_product') }}</th>
                        <th>{{ __('messages.standard_yield') }}</th>
                        <th>{{ __('messages.ingredients_list') }}</th>
                        <th class="text-end">Selling Price</th>
                        <th class="text-end">{{ __('messages.cost_per_portion') }}</th>
                        <th class="text-center">Food Cost %</th>
                        <th class="text-center">{{ __('messages.status') }}</th>
                        <th class="text-end pe-4">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recipes as $recipe)
                        @php
                            $sellPrice = (float) ($recipe->product?->sell_price ?? 0);
                            $costPerPortion = (float) $recipe->cost_per_portion;
                            $foodCostPct = $sellPrice > 0 ? round(($costPerPortion / $sellPrice) * 100, 1) : 0;
                            $costColor = $foodCostPct > 35 ? 'text-danger' : ($foodCostPct > 28 ? 'text-warning' : 'text-success');
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <span class="font-monospace fw-bold text-primary">{{ $recipe->code }}</span>
                            </td>
                            <td>
                                <a href="{{ route('tenant.hotel.recipes.show', $recipe->id) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $recipe->name }}
                                </a>
                                @if($recipe->description)
                                    <div class="small text-muted text-truncate" style="max-width: 250px;">{{ $recipe->description }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $recipe->product?->name ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ number_format($recipe->yield_quantity, 2) }} {{ $recipe->yieldUnit?->short_name }} ({{ number_format($recipe->portion_quantity, 0) }} ptn)
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5">
                                    {{ $recipe->items->count() }} item(s)
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark font-monospace">
                                TZS {{ number_format($sellPrice, 2) }}
                            </td>
                            <td class="text-end fw-bold text-dark font-monospace">
                                TZS {{ number_format($costPerPortion, 2) }}
                            </td>
                            <td class="text-center fw-bold fs-6 {{ $costColor }}">
                                {{ $foodCostPct }}%
                            </td>
                            <td class="text-center">
                                @if($recipe->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">{{ __('messages.active_status') }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1">{{ __('messages.inactive_status') }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="{{ route('tenant.hotel.production.create', ['recipe_id' => $recipe->id]) }}" class="btn btn-sm btn-success" title="Cook / Plan Production Batch">
                                        <i class="bi bi-fire me-1"></i> {{ __('messages.plan_cook_new_batch') }}
                                    </a>
                                    <a href="{{ route('tenant.hotel.recipes.show', $recipe->id) }}" class="btn btn-sm btn-outline-info" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('tenant.hotel.recipes.edit', $recipe->id) }}" class="btn btn-sm btn-outline-primary" title="Edit Recipe">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('tenant.hotel.recipes.destroy', $recipe->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this recipe?');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Recipe"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <h6>No food recipes configured yet</h6>
                                <p class="small mb-3">Create master recipes to define food preparation formulas and ingredient proportions.</p>
                                <a href="{{ route('tenant.hotel.recipes.create') }}" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                                    <i class="bi bi-plus-lg me-1"></i> Create First Recipe
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($recipes->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $recipes->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
