@extends('layouts.business')

@section('title', 'Minibar Master Configuration & Catalog')

@push('styles')
<style>
    :root {
        --mb-bg: #0b0f19;
        --mb-card-bg: #131b2e;
        --mb-card-border: #1e293b;
        --mb-header-bg: #0f172a;
        --mb-text-main: #f8fafc;
        --mb-text-sub: #94a3b8;
        --mb-input-bg: #0f172a;
        --mb-table-hover: rgba(30, 41, 59, 0.5);
    }
    html[data-bs-theme="light"] {
        --mb-bg: #f8fafc;
        --mb-card-bg: #ffffff;
        --mb-card-border: #cbd5e1;
        --mb-header-bg: #f1f5f9;
        --mb-text-main: #0f172a;
        --mb-text-sub: #475569;
        --mb-input-bg: #ffffff;
        --mb-table-hover: #f8fafc;
    }
    .mb-wrapper {
        padding: 1.5rem;
        background-color: var(--mb-bg);
        color: var(--mb-text-main);
        min-height: 100vh;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .mb-card {
        background: var(--mb-card-bg);
        border: 1px solid var(--mb-card-border);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        transition: background 0.2s ease, border-color 0.2s ease;
    }
    .mb-card:hover {
        border-color: #3b82f6;
    }
    .mb-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 12px;
        flex-shrink: 0;
    }
    .text-title {
        color: var(--mb-text-main) !important;
    }
    .text-subtitle {
        color: var(--mb-text-sub) !important;
    }
    .mb-input, .mb-select {
        background-color: var(--mb-input-bg) !important;
        border: 1px solid var(--mb-card-border) !important;
        color: var(--mb-text-main) !important;
        border-radius: 10px;
        padding: 0.6rem 0.9rem;
    }
    .mb-input:focus, .mb-select:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2) !important;
    }
    .table-mb-custom {
        background: var(--mb-card-bg);
        border: 1px solid var(--mb-card-border);
        border-radius: 14px;
        overflow: hidden;
    }
    .table-mb-custom table {
        color: var(--mb-text-main);
        margin-bottom: 0;
    }
    .table-mb-custom th {
        background-color: var(--mb-header-bg);
        color: var(--mb-text-sub);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 14px 16px;
        border-bottom: 1px solid var(--mb-card-border);
    }
    .table-mb-custom td {
        padding: 14px 16px;
        border-bottom: 1px solid var(--mb-card-border);
        vertical-align: middle;
    }
    .table-mb-custom tr:hover {
        background-color: var(--mb-table-hover);
    }
    .action-btn-mb {
        background: var(--mb-header-bg);
        border: 1px solid var(--mb-card-border);
        color: var(--mb-text-main);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 12px;
    }
    .action-btn-mb:hover {
        background: #2563eb;
        border-color: #3b82f6;
        color: #ffffff !important;
    }
    .filter-pill-btn {
        background: var(--mb-header-bg);
        border: 1px solid var(--mb-card-border);
        color: var(--mb-text-sub);
        font-size: 12px;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 20px;
        cursor: pointer;
    }
    .filter-pill-btn.active, .filter-pill-btn:hover {
        background: #2563eb;
        color: #ffffff !important;
        border-color: #3b82f6;
    }
    html[data-bs-theme="light"] .modal-content {
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
        color: #0f172a !important;
    }
    html[data-bs-theme="light"] .modal-header,
    html[data-bs-theme="light"] .modal-footer {
        border-color: #e2e8f0 !important;
    }
    html[data-bs-theme="light"] .btn-close-white {
        filter: invert(1) grayscale(100%) brightness(200%) !important;
    }
</style>
@endpush

@section('content')
<div class="mb-wrapper">
    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1 d-flex align-items-center gap-2 text-title">
                <i class="bi bi-cup-straw text-primary fs-3"></i> Minibar Catalog & Settings
            </h3>
            <p class="small mb-0 text-subtitle">Configure Minibar global behavior rules, map POS items, and manage default room par levels.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.minibar.rooms') }}" class="btn btn-outline-primary fw-bold rounded-3 px-3 d-flex align-items-center gap-2">
                <i class="bi bi-door-open"></i> Minibar Rooms Stocking
            </a>
            <a href="{{ route('tenant.inventory.index') }}" class="btn btn-outline-info fw-bold rounded-3 px-3 d-flex align-items-center gap-2">
                <i class="bi bi-boxes"></i> POS Inventory Stock
            </a>
        </div>
    </div>

    {{-- Module Navigation Sub-menu Tabs --}}
    @include('tenant.minibar.partials.nav')

    {{-- System Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KPI Summary Metric Cards --}}
    @php
        $totalItems = $minibarProducts->count();
        $beverageCount = $minibarProducts->where('item_type', 'beverage')->count();
        $foodCount = $minibarProducts->where('item_type', 'food')->count();
        $otherCount = $minibarProducts->where('item_type', 'other')->count();
        $activeItems = $minibarProducts->where('is_active', true)->count();
        $isGlobalEnabled = $settings['hotel_minibar_enabled'] ?? false;
        $autoChargeEnabled = $settings['minibar_auto_charge_consumption'] ?? true;
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Catalog Items</span>
                        <h3 class="fw-bold mb-0 text-title">{{ $totalItems }}</h3>
                        <small class="text-success font-micro"><i class="bi bi-check-circle me-1"></i>{{ $activeItems }} Active</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(37, 99, 235, 0.15); border: 1px solid rgba(59, 130, 246, 0.3); color: #2563eb;">
                        <i class="bi bi-cart-check fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Beverages / Drinks</span>
                        <h3 class="fw-bold text-info mb-0">{{ $beverageCount }}</h3>
                        <small class="font-micro text-subtitle">Drinks & Liquors</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(6, 182, 212, 0.15); border: 1px solid rgba(34, 211, 238, 0.3); color: #0891b2;">
                        <i class="bi bi-cup-straw fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Food & Snacks</span>
                        <h3 class="fw-bold text-warning mb-0">{{ $foodCount }}</h3>
                        <small class="font-micro text-subtitle">Snacks & Confectionery</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(251, 191, 36, 0.3); color: #d97706;">
                        <i class="bi bi-egg-fried fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Global Status</span>
                        @if($isGlobalEnabled)
                            <span class="badge bg-success bg-opacity-20 text-success border border-success px-2 py-1 rounded-pill mb-1">
                                <i class="bi bi-power me-1"></i> ENABLED
                            </span>
                        @else
                            <span class="badge bg-danger bg-opacity-20 text-danger border border-danger px-2 py-1 rounded-pill mb-1">
                                <i class="bi bi-power me-1"></i> DISABLED
                            </span>
                        @endif
                        <div class="font-micro text-subtitle">Folio Auto-Charge: <strong>{{ $autoChargeEnabled ? 'YES' : 'NO' }}</strong></div>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(52, 211, 153, 0.3); color: #059669;">
                        <i class="bi bi-sliders fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Grid Layout --}}
    <div class="row g-4">
        {{-- Settings Panel (Left Column) --}}
        <div class="col-12 col-lg-4">
            <div class="mb-card p-4 h-100">
                <h5 class="fw-bold border-bottom pb-3 mb-3 d-flex align-items-center gap-2 text-title" style="border-color: var(--mb-card-border) !important;">
                    <i class="bi bi-sliders text-primary fs-4"></i> Global Controls & Automation
                </h5>

                <form action="{{ route('tenant.minibar.settings.update') }}" method="POST">
                    @csrf
                    
                    {{-- Master Switch --}}
                    <div class="form-check form-switch mb-4 p-3 rounded-3 border" style="background: var(--mb-header-bg); border-color: var(--mb-card-border) !important;">
                        <input class="form-check-input ms-0 me-3" type="checkbox" name="hotel_minibar_enabled" id="hotel_minibar_enabled" {{ $isGlobalEnabled ? 'checked' : '' }} style="width: 2.5em; height: 1.25em;">
                        <label class="form-check-label fw-bold text-title" for="hotel_minibar_enabled">
                            Enable Minibar Module Globally
                        </label>
                        <div class="small mt-1 text-subtitle">Controls Minibar navigation & room inspections system-wide.</div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="minibar_auto_charge_consumption" id="minibar_auto_charge_consumption" {{ $autoChargeEnabled ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-subtitle" for="minibar_auto_charge_consumption">
                            Auto-charge confirmed consumption to Guest Folio
                        </label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="minibar_require_staff_confirmation" id="minibar_require_staff_confirmation" {{ ($settings['minibar_require_staff_confirmation'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-subtitle" for="minibar_require_staff_confirmation">
                            Require Housekeeping confirmation for charges
                        </label>
                    </div>

                    <hr class="my-3" style="border-color: var(--mb-card-border) !important;">

                    <span class="small fw-bold text-uppercase d-block mb-2 text-subtitle">Item Type Allowed Categories</span>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="minibar_allow_beverage" id="minibar_allow_beverage" {{ ($settings['minibar_allow_beverage'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-subtitle" for="minibar_allow_beverage">
                            Allow Beverage & Drinks
                        </label>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="minibar_allow_food" id="minibar_allow_food" {{ ($settings['minibar_allow_food'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-subtitle" for="minibar_allow_food">
                            Allow Snacks & Food Items
                        </label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="minibar_allow_other" id="minibar_allow_other" {{ ($settings['minibar_allow_other'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-subtitle" for="minibar_allow_other">
                            Allow Amenities & Hygiene Items
                        </label>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" name="minibar_allow_price_override" id="minibar_allow_price_override" {{ ($settings['minibar_allow_price_override'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-subtitle" for="minibar_allow_price_override">
                            Allow Custom Minibar Price Override
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2.5 rounded-3 w-100 shadow-sm">
                        <i class="bi bi-save me-1"></i> Save Configuration
                    </button>
                </form>
            </div>
        </div>

        {{-- Catalog & Mapping Panel (Right Column) --}}
        <div class="col-12 col-lg-8">
            {{-- Add Product Form Card --}}
            <div class="mb-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3" style="border-color: var(--mb-card-border) !important;">
                    <h5 class="fw-bold mb-0 d-flex align-items-center gap-2 text-title">
                        <i class="bi bi-plus-circle-fill text-success fs-4"></i> Map POS Product to Minibar Catalog
                    </h5>
                </div>

                <form action="{{ route('tenant.minibar.products.store') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label small text-uppercase fw-bold text-subtitle">Select POS Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="pos_product_select" class="form-select mb-select" required>
                            <option value="" data-pos-price="0">-- Select Product --</option>
                            @foreach($posProducts as $product)
                                @php
                                    $pPrice = (float)($product->sell_price ?? $product->buy_price ?? 0);
                                @endphp
                                <option value="{{ $product->id }}" data-pos-price="{{ $pPrice }}">
                                    {{ $product->name }} (POS: {{ number_format($pPrice, 2) }})
                                </option>
                            @endforeach
                        </select>
                        <div id="pos_price_badge" class="form-text small fw-semibold text-info mt-1 d-none">
                            Standard POS Price: <span id="pos_price_value">0.00</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-uppercase fw-bold text-subtitle">Classification <span class="text-danger">*</span></label>
                        <select name="item_type" class="form-select mb-select" required>
                            <option value="beverage">Beverage / Drink</option>
                            <option value="food">Food / Snack</option>
                            <option value="other">Other Item (Amenity)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-uppercase fw-bold text-subtitle">Minibar Price</label>
                        <input type="number" step="0.01" name="price_override" class="form-control mb-input" placeholder="Blank for POS price">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-uppercase fw-bold text-subtitle">Default Par Level</label>
                        <input type="number" name="par_level_default" class="form-control mb-input" value="2" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-uppercase fw-bold text-subtitle">Reorder Alert Level</label>
                        <input type="number" name="reorder_level" class="form-control mb-input" value="1" min="0" required>
                    </div>

                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-success fw-bold px-4 py-2 rounded-3 shadow-sm">
                            <i class="bi bi-plus-lg me-1"></i> Add to Minibar Catalog
                        </button>
                    </div>
                </form>
            </div>

            {{-- Configured Catalog Table Card --}}
            <div class="table-mb-custom">
                <div class="p-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background: var(--mb-header-bg); border-color: var(--mb-card-border) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-title">Configured Minibar Products</h6>
                        <span class="badge bg-primary rounded-pill px-2.5">{{ $minibarProducts->count() }}</span>
                    </div>

                    {{-- Search & Filter Controls --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="filter-pill-wrapper d-flex gap-1">
                            <button type="button" class="filter-pill-btn active" data-filter="all">All</button>
                            <button type="button" class="filter-pill-btn" data-filter="beverage">Drinks</button>
                            <button type="button" class="filter-pill-btn" data-filter="food">Food</button>
                            <button type="button" class="filter-pill-btn" data-filter="other">Other</button>
                        </div>
                        <input type="text" id="minibarSearch" class="form-control mb-input py-1 px-3 fs-7" placeholder="Search catalog..." style="max-width: 180px;">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="minibarCatalogTable">
                        <thead>
                            <tr>
                                <th class="ps-4" style="width: 50px;">#</th>
                                <th>Product Name</th>
                                <th>Type</th>
                                <th>POS Price</th>
                                <th>Minibar Price</th>
                                <th>Par Level</th>
                                <th>Status</th>
                                <th class="pe-4 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($minibarProducts as $index => $item)
                            <tr class="catalog-row" data-type="{{ $item->item_type }}" data-name="{{ strtolower($item->product->name ?? '') }}">
                                <td class="ps-4 font-micro fw-bold text-subtitle">{{ $index + 1 }}</td>
                                <td class="fw-bold text-title">
                                    {{ $item->product->name ?? 'N/A' }}
                                </td>
                                <td>
                                    @if($item->item_type === 'beverage')
                                        <span class="badge bg-primary bg-opacity-20 text-primary border border-primary border-opacity-30 px-2 py-1" style="font-size: 11px;">
                                            <i class="bi bi-cup-straw me-1"></i>BEVERAGE
                                        </span>
                                    @elseif($item->item_type === 'food')
                                        <span class="badge bg-warning bg-opacity-20 text-warning border border-warning border-opacity-30 px-2 py-1" style="font-size: 11px;">
                                            <i class="bi bi-egg-fried me-1"></i>FOOD
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-20 text-secondary border border-secondary border-opacity-30 px-2 py-1" style="font-size: 11px;">
                                            <i class="bi bi-box me-1"></i>OTHER
                                        </span>
                                    @endif
                                </td>
                                <td class="text-subtitle">{{ number_format($item->product->sell_price ?? $item->product->buy_price ?? 0, 2) }}</td>
                                <td class="fw-bold text-success fs-6">{{ number_format($item->effective_price, 2) }}</td>
                                <td>
                                    <span class="badge bg-secondary bg-opacity-10 border text-title px-2 py-1 fs-7" style="border-color: var(--mb-card-border) !important;">
                                        Par: {{ $item->par_level_default }} | Min: {{ $item->reorder_level }}
                                    </span>
                                </td>
                                <td>
                                    @if($item->is_active)
                                        <span class="badge bg-success bg-opacity-20 text-success border border-success px-2 py-1" style="font-size: 11px;">ACTIVE</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-20 text-secondary border border-secondary px-2 py-1" style="font-size: 11px;">INACTIVE</span>
                                    @endif
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <button type="button" class="btn action-btn-mb" data-bs-toggle="modal" data-bs-target="#editItemModal_{{ $item->id }}" title="Edit Product Configuration">
                                            <i class="bi bi-pencil-square me-1"></i>Edit
                                        </button>
                                        <form action="{{ route('tenant.minibar.products.toggle-status', $item->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @if($item->is_active)
                                                <button type="submit" class="btn action-btn-mb text-warning" title="Deactivate Item">
                                                    <i class="bi bi-pause-circle me-1"></i>Pause
                                                </button>
                                            @else
                                                <button type="submit" class="btn action-btn-mb text-success" title="Activate Item">
                                                    <i class="bi bi-play-circle me-1"></i>Activate
                                                </button>
                                            @endif
                                        </form>
                                    </div>

                                    {{-- Edit Modal --}}
                                    <div class="modal fade text-start" id="editItemModal_{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <form action="{{ route('tenant.minibar.products.update', $item->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-header border-bottom">
                                                        <h5 class="modal-title fw-bold text-title"><i class="bi bi-pencil-square text-primary me-2"></i>Edit {{ $item->product->name ?? 'Minibar Item' }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <label class="form-label small text-uppercase fw-bold text-subtitle">Classification</label>
                                                            <select name="item_type" class="form-select mb-select" required>
                                                                <option value="beverage" {{ $item->item_type === 'beverage' ? 'selected' : '' }}>Beverage / Drink</option>
                                                                <option value="food" {{ $item->item_type === 'food' ? 'selected' : '' }}>Food / Snack</option>
                                                                <option value="other" {{ $item->item_type === 'other' ? 'selected' : '' }}>Other Item</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small text-uppercase fw-bold text-subtitle">Minibar Price Override</label>
                                                            <input type="number" step="0.01" name="price_override" class="form-control mb-input" value="{{ $item->price_override }}" placeholder="Leave empty for POS price">
                                                            <div class="form-text small text-subtitle">Standard POS Price: {{ number_format($item->product->sell_price ?? $item->product->buy_price ?? 0, 2) }}</div>
                                                        </div>

                                                        <div class="row g-2 mb-3">
                                                            <div class="col-6">
                                                                <label class="form-label small text-uppercase fw-bold text-subtitle">Default Par Level</label>
                                                                <input type="number" name="par_level_default" class="form-control mb-input" value="{{ $item->par_level_default }}" min="0">
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="form-label small text-uppercase fw-bold text-subtitle">Reorder Level</label>
                                                                <input type="number" name="reorder_level" class="form-control mb-input" value="{{ $item->reorder_level }}" min="0">
                                                            </div>
                                                        </div>

                                                        <div class="form-check form-switch mb-2">
                                                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active_{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                                                            <label class="form-check-label fw-semibold text-subtitle" for="is_active_{{ $item->id }}">Active in Minibar Catalog</label>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary fw-bold px-4 rounded-3">Update Minibar Item</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-cart-x fs-2 d-block mb-2 text-subtitle"></i>
                                    No POS products added to Minibar catalog yet. Select a POS product above to get started.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const posSelect = document.getElementById('pos_product_select');
    const posPriceBadge = document.getElementById('pos_price_badge');
    const posPriceValue = document.getElementById('pos_price_value');

    if (posSelect && posPriceBadge && posPriceValue) {
        posSelect.addEventListener('change', function () {
            const selectedOpt = this.options[this.selectedIndex];
            const price = parseFloat(selectedOpt.getAttribute('data-pos-price') || 0);

            if (this.value && price > 0) {
                posPriceValue.textContent = price.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                posPriceBadge.classList.remove('d-none');
            } else {
                posPriceBadge.classList.add('d-none');
            }
        });
    }

    // Client-side Filter Pills & Search
    const searchInput = document.getElementById('minibarSearch');
    const filterBtns = document.querySelectorAll('.filter-pill-btn');
    const rows = document.querySelectorAll('.catalog-row');

    let currentFilter = 'all';

    function filterTable() {
        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';

        rows.forEach(row => {
            const type = row.getAttribute('data-type');
            const name = row.getAttribute('data-name');

            const matchesFilter = (currentFilter === 'all' || type === currentFilter);
            const matchesQuery = (!query || name.includes(query));

            if (matchesFilter && matchesQuery) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter');
            filterTable();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', filterTable);
    }
});
</script>
@endpush
@endsection
