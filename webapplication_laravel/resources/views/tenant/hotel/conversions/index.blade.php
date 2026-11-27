@extends('layouts.business')

@section('title', 'Unit Conversions Engine')

@push('styles')
<style>
    .conversions-wrapper { padding: 1.5rem; }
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
<div class="conversions-wrapper container-fluid">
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
                <i class="bi bi-arrow-left-right text-primary me-2"></i>{{ __('messages.unit_conversions_management') }}
            </h3>
            <p class="text-muted mb-0 small">{{ __('messages.unit_conversions_desc') }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-egg-fried me-1"></i> {{ __('messages.ingredients_list') }}
            </a>
            <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-journal-richtext me-1"></i> {{ __('messages.food_recipes_master') }}
            </a>
            <a href="{{ route('tenant.hotel.production.index') }}" class="btn btn-dark rounded-pill px-3">
                <i class="bi bi-gear-wide-connected me-1"></i> {{ __('messages.kitchen_production_command_center') }}
            </a>
            <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addConversionModal">
                <i class="bi bi-plus-lg me-1"></i> {{ __('messages.add_unit_conversion') }}
            </button>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.conversions.index') }}" class="row g-2 align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('messages.search_production_placeholder') }}" value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="product_id" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all') }} Scope (Global + Product Specific)</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" {{ request('product_id') == $prod->id ? 'selected' : '' }}>
                                {{ $prod->name }} (Density Specific)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> {{ __('messages.filter') }}</button>
                    @if(request()->anyFilled(['search', 'product_id']))
                        <a href="{{ route('tenant.hotel.conversions.index') }}" class="btn btn-outline-secondary rounded-3" title="{{ __('messages.clear_filters') }}"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Conversions Table -->
    <div class="card border-0 rounded-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="sf-table-thead small text-uppercase fw-semibold">
                    <tr>
                        <th class="ps-4">Scope / Product</th>
                        <th>From Unit</th>
                        <th>Formula / Math Factor</th>
                        <th>To Unit</th>
                        <th>Precedence Tier</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($conversions as $conv)
                        <tr>
                            <td class="ps-4">
                                @if($conv->product)
                                    <div class="fw-bold text-dark"><i class="bi bi-box-seam text-primary me-1"></i> {{ $conv->product->name }}</div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">Product-Specific Density</span>
                                @elseif($conv->business_id)
                                    <div class="fw-bold text-dark"><i class="bi bi-building text-success me-1"></i> Tenant Override</div>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Tenant Wide</span>
                                @else
                                    <div class="fw-bold text-muted"><i class="bi bi-globe text-secondary me-1"></i> System Global</div>
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill">Global Standard</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $conv->fromUnit?->name ?? 'N/A' }}</span>
                                <span class="text-muted ms-1">({{ $conv->fromUnit?->short_name }})</span>
                            </td>
                            <td>
                                <div class="font-monospace fw-bold text-primary fs-6">
                                    1 {{ $conv->fromUnit?->short_name }} = {{ number_format($conv->conversion_factor, 4) }} {{ $conv->toUnit?->short_name }}
                                </div>
                                <div class="small text-muted font-monospace">
                                    (Reverse: 1 {{ $conv->toUnit?->short_name }} = {{ number_format(1 / max(0.0000001, $conv->conversion_factor), 6) }} {{ $conv->fromUnit?->short_name }})
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $conv->toUnit?->name ?? 'N/A' }}</span>
                                <span class="text-muted ms-1">({{ $conv->toUnit?->short_name }})</span>
                            </td>
                            <td>
                                @if($conv->product_id)
                                    <span class="badge bg-danger text-white">Tier 1: Density High</span>
                                @elseif($conv->business_id)
                                    <span class="badge bg-warning text-dark">Tier 2: Business Override</span>
                                @else
                                    <span class="badge bg-info text-dark">Tier 3: System Global</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <form action="{{ route('tenant.hotel.conversions.destroy', $conv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this unit conversion rule?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Delete Conversion Rule">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-arrow-left-right fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <h6>No unit conversion rules found</h6>
                                <p class="small mb-3">Add density or volumetric conversion rules to enable automatic UoM translation during recipe explosion.</p>
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addConversionModal">
                                    <i class="bi bi-plus-lg me-1"></i> Add Conversion Rule
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($conversions->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $conversions->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal: Add Conversion Rule -->
<div class="modal fade" id="addConversionModal" tabindex="-1" aria-labelledby="addConversionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="addConversionModalLabel">
                    <i class="bi bi-plus-circle-fill text-primary me-2"></i>Add Unit Conversion Rule
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.hotel.conversions.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Specific Product / Ingredient (Optional)</label>
                        <select name="product_id" class="form-select">
                            <option value="">-- None (Global System/Tenant Rule) --</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} (Density Specific, e.g. Oil)</option>
                            @endforeach
                        </select>
                        <div class="form-text small">Select a product for density-based rules (e.g. 1 L Oil = 0.92 KG). Leave empty for standard volumetric/weight rules.</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">From Unit <span class="text-danger">*</span></label>
                            <select name="from_unit_id" class="form-select" required>
                                <option value="">Select From Unit</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">To Unit <span class="text-danger">*</span></label>
                            <select name="to_unit_id" class="form-select" required>
                                <option value="">Select To Unit</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Conversion Factor <span class="text-danger">*</span></label>
                        <input type="number" step="0.00000001" name="conversion_factor" class="form-control font-monospace" placeholder="e.g. 1000 for 1 KG = 1000 Grams" required>
                        <div class="form-text small">Rule Formula: <code>1 [From Unit] = [Conversion Factor] [To Unit]</code></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Notes / Remarks</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Tested oil density at 25C"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">Save Conversion Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
