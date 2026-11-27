@extends('layouts.business')

@section('title', 'Recipe Details - ' . $recipe->name)

@push('styles')
<style>
    .recipe-show-wrapper { padding: 1.5rem; }
    .sf-table-thead { background-color: #f8fafc; color: #475569; }
</style>
@endpush

@section('content')
<div class="recipe-show-wrapper container-fluid">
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
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary font-monospace fs-6 px-3 py-1">{{ $recipe->code }}</span>
                @if($recipe->is_active)
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">Active Recipe</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1">Inactive</span>
                @endif
            </div>
            <h3 class="fw-bold text-dark mb-0">{{ $recipe->name }}</h3>
            <p class="text-muted mb-0 small">Configured for menu item: <strong>{{ $recipe->product?->name }}</strong></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('tenant.hotel.production.create', ['recipe_id' => $recipe->id]) }}" class="btn btn-success rounded-pill px-4 shadow-sm">
                <i class="bi bi-fire me-1"></i> Cook / Plan Production Batch
            </a>
            <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Recipes List
            </a>
            <a href="{{ route('tenant.hotel.recipes.edit', $recipe->id) }}" class="btn btn-primary rounded-pill px-4 shadow-sm">
                <i class="bi bi-pencil me-1"></i> Edit Recipe
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Ingredients Breakdown Card -->
        <div class="col-lg-8">
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-journal-text me-2 text-primary"></i>Recipe Ingredient Proportions</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="sf-table-thead">
                                <tr>
                                    <th class="ps-4">Ingredient Product</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-center">Unit</th>
                                    <th class="text-center">Tracking Type</th>
                                    <th class="text-center">Waste %</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recipe->items as $item)
                                    @php
                                        $ing = $item->ingredientProduct;
                                        $isCostOnly = $item->isCostOnly();
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $ing?->name ?? '—' }}</div>
                                            @if($item->notes)
                                                <small class="text-muted"><i class="bi bi-info-circle me-1"></i>{{ $item->notes }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center fw-bold font-monospace">
                                            {{ number_format($item->quantity, 4) }}
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border px-2 py-1">
                                                {{ $item->unit?->short_name ?? $item->unit?->name ?? '—' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $item->tracking_type) }}</span>
                                        </td>
                                        <td class="text-center">
                                            @if($item->waste_percentage > 0)
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">{{ number_format($item->waste_percentage, 1) }}%</span>
                                            @else
                                                <span class="text-muted small">0%</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No items configured in this recipe.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if($recipe->description)
                <div class="card border-0 rounded-4 shadow-sm p-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="bi bi-text-paragraph me-2 text-primary"></i>Chef Preparation Guidelines</h6>
                    <p class="text-muted mb-0" style="white-space: pre-line;">{{ $recipe->description }}</p>
                </div>
            @endif
        </div>

        <!-- Formula Master Guide Card -->
        <div class="col-lg-4">
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-info-circle-fill me-2 text-primary"></i>Formula Master Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Menu Selling Price:</span>
                        <span class="fw-bold fs-6 text-dark">TZS {{ number_format($sellPrice, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Base Yield Quantity:</span>
                        <span class="fw-bold text-dark">{{ number_format($recipe->yield_quantity, 2) }} {{ $recipe->yieldUnit?->short_name }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Sellable Portions:</span>
                        <span class="fw-bold text-dark">{{ number_format($recipe->portion_quantity, 0) }} portion(s)</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Labor Cost Estimate:</span>
                        <span class="fw-bold font-monospace">TZS {{ number_format($recipe->labor_cost, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Overhead Cost Estimate:</span>
                        <span class="fw-bold font-monospace">TZS {{ number_format($recipe->overhead_cost, 2) }}</span>
                    </div>

                    <hr>

                    <div class="p-3 bg-light rounded-3 small text-muted">
                        <i class="bi bi-shield-check text-success me-1"></i> Exact ingredient costs and food cost per portion are dynamically calculated during batch execution via <strong>Kitchen Production Engine</strong>.
                    </div>
                </div>
            </div>

            <div class="card border-0 rounded-4 shadow-sm p-4">
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-fire me-2 text-warning"></i>Launch Cooking Order</h6>
                <p class="text-muted small mb-3">
                    Click below to open the Kitchen Production Command Center, calculate scaled BoM requirements, and cook a batch.
                </p>
                <a href="{{ route('tenant.hotel.production.create', ['recipe_id' => $recipe->id]) }}" class="btn btn-success rounded-pill w-100 shadow-sm fw-bold">
                    <i class="bi bi-play-circle-fill me-1"></i> Cook / Plan Production Batch
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
