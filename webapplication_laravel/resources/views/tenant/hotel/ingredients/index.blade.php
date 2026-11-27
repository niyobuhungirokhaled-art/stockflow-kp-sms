@extends('layouts.business')

@section('title', 'Kitchen Ingredients & Raw Materials')

@push('styles')
<style>
    .ingredients-wrapper {
        padding: 1.5rem;
    }
    .badge-type-ingredient { background: #fef3c7; color: #92400e; }
    .badge-type-both { background: #e0e7ff; color: #3730a3; }

    .sf-table-thead {
        background-color: #f8fafc;
        color: #475569;
    }

    .extra-small {
        font-size: 0.75rem;
    }

    /* Dark Theme Adaptive Overrides */
    html[data-bs-theme="dark"] .badge-type-ingredient {
        background: rgba(245, 158, 11, 0.2) !important;
        color: #fbbf24 !important;
        border: 1px solid rgba(245, 158, 11, 0.3) !important;
    }
    html[data-bs-theme="dark"] .badge-type-both {
        background: rgba(99, 102, 241, 0.2) !important;
        color: #818cf8 !important;
        border: 1px solid rgba(99, 102, 241, 0.3) !important;
    }
    html[data-bs-theme="dark"] .sf-table-thead,
    html[data-bs-theme="dark"] .sf-table-thead th,
    html[data-bs-theme="dark"] .table-light,
    html[data-bs-theme="dark"] .table-light th,
    html[data-bs-theme="dark"] .table-light-header th {
        background-color: #0b1329 !important;
        color: #94a3b8 !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .modal-content {
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .modal-header,
    html[data-bs-theme="dark"] .modal-footer {
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .table-bordered,
    html[data-bs-theme="dark"] .table-bordered td,
    html[data-bs-theme="dark"] .table-bordered th {
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .subtotal-cell {
        color: #60a5fa !important;
    }
    html[data-bs-theme="dark"] .bg-success-subtle {
        background-color: rgba(16, 185, 129, 0.15) !important;
        color: #34d399 !important;
    }
    html[data-bs-theme="dark"] .border-success-subtle {
        border-color: rgba(16, 185, 129, 0.3) !important;
    }
    html[data-bs-theme="dark"] .text-success-emphasis {
        color: #34d399 !important;
    }
    html[data-bs-theme="dark"] .location-breakdown-badge,
    html[data-bs-theme="dark"] .batch-card-item {
        background-color: #0b1329 !important;
        color: #e2e8f0 !important;
        border-color: #1e293b !important;
    }
</style>
@endpush

@section('content')
<div class="ingredients-wrapper container-fluid">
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
    <div class="row align-items-center g-3 mb-4">
        <div class="col-xl-6 col-12">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle p-2.5 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 48px; height: 48px; min-width: 48px;">
                    <i class="bi bi-egg-fried fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-dark mb-0">{{ __('messages.ingredients_list') }}</h4>
                    <p class="text-muted mb-0 extra-small">{{ __('messages.recipes_desc') }}</p>
                </div>
            </div>
        </div>
        <div class="col-xl-6 col-12 text-xl-end">
            <div class="d-inline-flex flex-wrap gap-2 align-items-center justify-content-xl-end">
                <div class="btn-group shadow-sm rounded-pill overflow-hidden" role="group">
                    <a href="{{ route('tenant.hotel.ingredients.fifo-batches') }}" class="btn btn-sm btn-outline-info px-3" title="{{ __('messages.fifo_batches') }}">
                        <i class="bi bi-layers me-1"></i> {{ __('messages.fifo_batches') }}
                    </a>
                    <a href="{{ route('tenant.hotel.inventory-locations.index') }}" class="btn btn-sm btn-outline-secondary px-3" title="{{ __('messages.all_locations') }}">
                        <i class="bi bi-geo-alt me-1"></i> {{ __('messages.all_locations') }}
                    </a>
                </div>
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                    <i class="bi bi-file-earmark-excel me-1"></i> Import Excel
                </button>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#bulkPurchaseModal">
                    <i class="bi bi-cart-plus me-1"></i> {{ __('messages.new_food_order') }}
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#createIngredientModal">
                    <i class="bi bi-plus-lg me-1"></i> {{ __('messages.create_new_recipe') }}
                </button>
            </div>
        </div>
    </div>

    <!-- 4 Summary Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-0 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-box-seam fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Total Ingredients</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ number_format($totalIngredientsCount ?? 0) }}</h3>
                        <small class="text-muted extra-small">All registered ingredients</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-0 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-warning-subtle text-warning p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Low Stock Items</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ number_format($lowStockCount ?? 0) }}</h3>
                        <small class="text-muted extra-small">Require attention</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-0 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background-color: rgba(147, 51, 234, 0.15); color: #9333ea;">
                        <i class="bi bi-layers-fill fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Active FIFO Batches</span>
                        <h3 class="fw-bold text-dark mb-0 font-monospace">{{ number_format($activeFifoBatchesCount ?? 0) }}</h3>
                        <small class="text-muted extra-small">Across all locations</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 rounded-0 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success-subtle text-success p-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                        <i class="bi bi-currency-dollar fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted extra-small fw-bold text-uppercase d-block mb-0.5">Inventory Value</span>
                        <h3 class="fw-bold text-success mb-0 font-monospace fs-4">TZS {{ number_format($totalInventoryValuation ?? 0, 2) }}</h3>
                        <small class="text-muted extra-small">Total value in stock</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.ingredients.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search ingredient name, SKU, or code..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="product_type" class="form-select" onchange="this.form.submit()">
                        <option value="">All Ingredient Types</option>
                        <option value="ingredient" {{ request('product_type') === 'ingredient' ? 'selected' : '' }}>Raw Ingredient Only</option>
                        <option value="both" {{ request('product_type') === 'both' ? 'selected' : '' }}>Both (Sellable & Ingredient)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="unit_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All Units</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" {{ request('unit_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> Apply Filters</button>
                    @if(request()->anyFilled(['search', 'product_type', 'category_id', 'unit_id']))
                        <a href="{{ route('tenant.hotel.ingredients.index') }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i> Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Ingredients Table Card -->
    <div class="card border-0 rounded-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead">
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>SKU / Code</th>
                        <th>Ingredient Name</th>
                        <th>Type & Category</th>
                        <th class="text-center">Unit</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-center">Total Stock</th>
                        <th>FIFO Batches & Purchase Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ingredients as $ing)
                        @php
                            $totalOnHand = $ing->stocks->sum('quantity');
                            $totalReserved = $ing->stocks->sum('reserved_quantity');
                            $available = max(0, $totalOnHand - $totalReserved);
                            $isLowStock = $available <= ($ing->stock_alert_level ?? 5);
                            $activeBatches = $ing->inventoryBatches->where('quantity_remaining', '>', 0);
                        @endphp
                        <tr>
                            <td class="ps-4 text-muted small fw-bold font-monospace">
                                {{ $ingredients->firstItem() ? ($ingredients->firstItem() + $loop->index) : ($loop->index + 1) }}
                            </td>
                            <td class="fw-bold font-monospace text-primary">{{ $ing->sku }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $ing->name }}</div>
                                @if($ing->description)
                                    <small class="text-muted d-block text-truncate" style="max-width: 230px;">{{ $ing->description }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill px-2.5 py-1 badge-type-{{ $ing->product_type }}">
                                    {{ strtoupper($ing->product_type) }}
                                </span>
                                @if($ing->category)
                                    <small class="text-muted d-block mt-0.5"><i class="bi bi-tag me-1"></i>{{ $ing->category->name }}</small>
                                @endif
                            </td>
                            <td class="text-center fw-bold text-dark">
                                {{ $ing->unit?->name ?? 'Pcs' }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($ing->buy_price, 2) }}
                            </td>
                            <td class="text-center">
                                <div class="fw-bold fs-6 {{ $isLowStock ? 'text-danger' : 'text-dark' }}">
                                    {{ number_format($totalOnHand, 2) }}
                                </div>
                                @if($totalReserved > 0)
                                    <small class="text-muted d-block" title="Reserved Stock">({{ number_format($totalReserved, 2) }} reserved)</small>
                                @endif
                                @if($isLowStock)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-1.5 py-0.5 small mt-0.5"><i class="bi bi-exclamation-triangle me-0.5"></i>Low Stock</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1" style="max-width: 280px;">
                                    @if($activeBatches->isNotEmpty())
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                                <i class="bi bi-layers me-1"></i> {{ $activeBatches->count() }} Active Batch(es)
                                            </span>
                                            <small class="text-muted font-monospace">TZS {{ number_format($activeBatches->sum(fn($b) => $b->quantity_remaining * $b->unit_cost), 2) }}</small>
                                        </div>
                                    @else
                                        <span class="badge bg-light text-muted border px-2 py-1 w-auto">No Active FIFO Batches</span>
                                    @endif

                                    <div class="mt-1">
                                        @foreach($ing->stocks as $st)
                                            <span class="badge location-breakdown-badge border px-2 py-0.5 extra-small text-dark me-1 mb-0.5">
                                                {{ $st->inventoryLocation?->name ?? 'Main Store' }}: <strong>{{ number_format($st->quantity, 1) }}</strong>
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="{{ route('tenant.hotel.ingredients.fifo', $ing->id) }}" class="btn btn-sm btn-outline-info" title="View Specific FIFO Batches & Payments">
                                        <i class="bi bi-eye me-1"></i> FIFO Details
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#receiveBatchModal{{ $ing->id }}" title="Receive New Stock Batch">
                                        <i class="bi bi-plus-square me-1"></i> Receive
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#transferModal{{ $ing->id }}" title="Stock Transfer">
                                        <i class="bi bi-arrow-left-right me-1"></i> Transfer
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editIngredientModal{{ $ing->id }}" title="Edit Ingredient">
                                        <i class="bi bi-pencil me-1"></i> Edit
                                    </button>
                                    <form action="{{ route('tenant.hotel.ingredients.destroy', $ing->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this ingredient?');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Ingredient"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Receive New Batch Modal -->
                        <div class="modal fade" id="receiveBatchModal{{ $ing->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('tenant.hotel.ingredients.receive-batch', $ing->id) }}" method="POST">
                                        @csrf
                                        <div class="modal-header border-bottom bg-info-subtle">
                                            <h5 class="modal-title fw-bold text-info-emphasis"><i class="bi bi-box-arrow-in-down me-2"></i>Receive New Stock Purchase Batch: {{ $ing->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body row g-3 p-4">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Quantity Received <span class="text-danger">*</span></label>
                                                <input type="number" step="0.0001" min="0.0001" name="quantity" class="form-control" placeholder="0.00" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Unit Cost Price <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" min="0" name="unit_cost" class="form-control" value="{{ $ing->buy_price }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Target Store Location <span class="text-danger">*</span></label>
                                                <select name="inventory_location_id" class="form-select" required>
                                                    @foreach($locations as $loc)
                                                        <option value="{{ $loc->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $loc->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Supplier</label>
                                                <input type="text" name="supplier_name" list="suppliersDataList" class="form-control" placeholder="Type or select supplier name (Optional)...">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Batch Code / No</label>
                                                <input type="text" name="batch_no" class="form-control font-monospace text-uppercase" placeholder="Auto-generated if empty">
                                            </div>

                                            <div class="col-12 p-3 bg-light rounded-3 border">
                                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                    <div>
                                                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-credit-card me-1"></i> Purchase & Payment Details</h6>
                                                        <small class="text-muted">Calculates total purchase cost in real time</small>
                                                    </div>
                                                    <div class="text-end">
                                                        <span class="extra-small text-muted d-block fw-bold">TOTAL PURCHASE COST:</span>
                                                        <span class="fs-4 fw-bold text-success font-monospace" id="receiveTotalCost{{ $ing->id }}">TZS 0.00</span>
                                                    </div>
                                                </div>
                                                <div class="row g-3">
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-bold small">Payment Status <span class="text-danger">*</span></label>
                                                        <select name="payment_status" class="form-select" required>
                                                            <option value="paid" selected>PAID (Fully Paid)</option>
                                                            <option value="unpaid">UNPAID (On Credit)</option>
                                                            <option value="partial">PARTIAL (Partial Payment)</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-bold small">Payment Method</label>
                                                        <select name="payment_method" class="form-select">
                                                            <option value="cash" selected>Cash</option>
                                                            <option value="mobile_money">Mobile Money (M-Pesa / TigoPesa / Airtel)</option>
                                                            <option value="bank_transfer">Bank Transfer / Cheque</option>
                                                            <option value="credit">Credit / On Account</option>
                                                            <option value="other">Other</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label fw-bold small">Paid Amount (If Partial)</label>
                                                        <input type="number" step="0.01" min="0" name="paid_amount" class="form-control" placeholder="0.00">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Expiry Date</label>
                                                <input type="date" name="expiry_date" class="form-control">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Notes / Reference</label>
                                                <input type="text" name="note" class="form-control" placeholder="Optional reference notes...">
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top p-3">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-info rounded-pill px-5 shadow-sm fw-bold text-white">Receive Stock Batch</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Ingredient Modal -->
                        <div class="modal fade" id="editIngredientModal{{ $ing->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('tenant.hotel.ingredients.update', $ing->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Raw Material / Ingredient</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body row g-3 p-4">
                                            <div class="col-md-7">
                                                <label class="form-label fw-bold">Ingredient Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ $ing->name }}" required>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label fw-bold">SKU / Code</label>
                                                <input type="text" name="sku" class="form-control text-uppercase" value="{{ $ing->sku }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Category</label>
                                                <select name="category_id" class="form-select">
                                                    <option value="">-- Select Category --</option>
                                                    @foreach($categories as $cat)
                                                        <option value="{{ $cat->id }}" {{ $ing->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Unit of Measure</label>
                                                <select name="unit_id" class="form-select">
                                                    <option value="">-- Select Unit --</option>
                                                    @foreach($units as $u)
                                                        <option value="{{ $u->id }}" {{ $ing->unit_id == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Classification <span class="text-danger">*</span></label>
                                                <select name="product_type" class="form-select" required>
                                                    <option value="ingredient" {{ $ing->product_type === 'ingredient' ? 'selected' : '' }}>Ingredient Only (Raw Material)</option>
                                                    <option value="both" {{ $ing->product_type === 'both' ? 'selected' : '' }}>Both (Sellable & Ingredient)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Unit Cost Price</label>
                                                <input type="number" step="0.01" min="0" name="buy_price" class="form-control" value="{{ $ing->buy_price }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Stock Alert Threshold</label>
                                                <input type="number" step="0.01" min="0" name="stock_alert_level" class="form-control" value="{{ $ing->stock_alert_level ?? 5.00 }}">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-bold">Description / Notes</label>
                                                <textarea name="description" class="form-control" rows="2">{{ $ing->description }}</textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top p-3">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm fw-bold">Update Ingredient</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Stock Transfer Modal -->
                        <div class="modal fade" id="transferModal{{ $ing->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('tenant.hotel.ingredients.transfer') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $ing->id }}">
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-arrow-left-right me-2 text-success"></i>Transfer Ingredient Stock: {{ $ing->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body row g-3 p-4">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">From Location (Source) <span class="text-danger">*</span></label>
                                                <select name="source_location_id" class="form-select" required>
                                                    <option value="">-- Select Source --</option>
                                                    @foreach($locations as $loc)
                                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">To Location (Destination) <span class="text-danger">*</span></label>
                                                <select name="destination_location_id" class="form-select" required>
                                                    <option value="">-- Select Destination --</option>
                                                    @foreach($locations as $loc)
                                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-bold">Quantity to Transfer ({{ $ing->unit?->name ?? 'Pcs' }}) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.0001" min="0.0001" name="quantity" class="form-control" placeholder="0.00" required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-bold">Transfer Note</label>
                                                <textarea name="note" class="form-control" rows="2" placeholder="Reason for transfer (e.g. Issue to Main Kitchen)..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top p-3">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success rounded-pill px-5 shadow-sm fw-bold">Complete Transfer</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-egg-fried fs-1 d-block mb-2 text-secondary"></i>
                                No kitchen ingredients or raw materials added yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ingredients->hasPages() || $ingredients->total() > 0)
            <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <div class="text-muted small">
                    Showing <span class="fw-bold text-dark">{{ $ingredients->firstItem() ?? 0 }}</span> to <span class="fw-bold text-dark">{{ $ingredients->lastItem() ?? 0 }}</span> of <span class="fw-bold text-dark">{{ number_format($ingredients->total()) }}</span> ingredients
                </div>
                <div>
                    {{ $ingredients->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Create Ingredient Modal -->
<div class="modal fade" id="createIngredientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.hotel.ingredients.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Kitchen Ingredient / Raw Material Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3 p-4">
                    <div class="col-md-7">
                        <label class="form-label fw-bold">Ingredient Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Raw Potato, Cooking Oil, Chicken Breast" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold">SKU / Code</label>
                        <input type="text" name="sku" class="form-control text-uppercase" placeholder="e.g. POTATO01">
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0">Category</label>
                            <button type="button" class="btn btn-sm btn-link p-0 text-primary fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#quickCategoryModal">
                                <i class="bi bi-plus-circle-fill me-0.5"></i> New
                            </button>
                        </div>
                        <select name="category_id" class="form-select category-select">
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0">Unit of Measure</label>
                            <button type="button" class="btn btn-sm btn-link p-0 text-primary fw-bold text-decoration-none" data-bs-toggle="modal" data-bs-target="#quickUnitModal">
                                <i class="bi bi-plus-circle-fill me-0.5"></i> New
                            </button>
                        </div>
                        <select name="unit_id" class="form-select unit-select">
                            <option value="">-- Select Unit --</option>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Classification <span class="text-danger">*</span></label>
                        <select name="product_type" class="form-select" required>
                            <option value="ingredient" selected>Ingredient Only (Raw Material)</option>
                            <option value="both">Both (Sellable & Ingredient)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Unit Cost Price</label>
                        <input type="number" step="0.01" min="0" name="buy_price" class="form-control" placeholder="0.00">
                    </div>
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 mb-1">
                                <label class="form-check-label fw-bold fs-6" for="createTrackInventorySwitch">
                                    <i class="bi bi-box-seam text-primary me-1.5"></i> Track Physical Inventory Balance
                                </label>
                                <input class="form-check-input ms-0 fs-5" type="checkbox" name="track_inventory" value="1" id="createTrackInventorySwitch" checked onchange="toggleTrackInventoryFields(this, 'createStockFields')">
                            </div>
                            <small class="text-muted d-block">
                                When enabled, physical stock, purchases, payments, and FIFO batches are logged.
                            </small>
                        </div>
                    </div>

                    <div id="createStockFields" class="row g-3 col-12 m-0 p-0">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Initial Opening Stock</label>
                            <input type="number" step="0.0001" min="0" name="initial_stock" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Target Store Location <span class="text-danger">*</span></label>
                            <select name="inventory_location_id" class="form-select" required>
                                <option value="">-- Select Target Store Location --</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Stock Alert Threshold</label>
                            <input type="number" step="0.01" min="0" name="stock_alert_level" class="form-control" value="5.00">
                        </div>

                        <!-- Purchase & Payment Details for Initial Stock -->
                        <div class="col-12 p-3 bg-light rounded-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <div>
                                    <h6 class="fw-bold text-primary mb-0"><i class="bi bi-receipt me-1"></i> Background Purchase & Payment Details</h6>
                                    <small class="text-muted">Calculates total purchase cost in real time</small>
                                </div>
                                <div class="text-end">
                                    <span class="extra-small text-muted d-block fw-bold">TOTAL PURCHASE COST:</span>
                                    <span class="fs-4 fw-bold text-success font-monospace" id="createTotalCost">TZS 0.00</span>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Supplier</label>
                                    <input type="text" name="supplier_name" list="suppliersDataList" class="form-control" placeholder="Type or select supplier name (Optional)...">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Batch Code / No</label>
                                    <input type="text" name="batch_no" class="form-control font-monospace text-uppercase" placeholder="Auto-generated if blank">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Payment Status <span class="text-danger">*</span></label>
                                    <select name="payment_status" class="form-select" required>
                                        <option value="paid" selected>PAID (Fully Paid)</option>
                                        <option value="unpaid">UNPAID (On Credit)</option>
                                        <option value="partial">PARTIAL (Partial Payment)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Payment Method</label>
                                    <select name="payment_method" class="form-select">
                                        <option value="cash" selected>Cash</option>
                                        <option value="mobile_money">Mobile Money (M-Pesa / TigoPesa / Airtel)</option>
                                        <option value="bank_transfer">Bank Transfer / Cheque</option>
                                        <option value="credit">Credit / On Account</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small">Paid Amount (If Partial)</label>
                                    <input type="number" step="0.01" min="0" name="paid_amount" class="form-control" placeholder="0.00">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small">Expiry Date</label>
                                    <input type="date" name="expiry_date" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold">Description / Notes</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm fw-bold">Save Ingredient Batch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Category Modal -->
<div class="modal fade" id="quickCategoryModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="quickCategoryForm">
                @csrf
                <div class="modal-header border-bottom py-2">
                    <h6 class="modal-title fw-bold text-primary"><i class="bi bi-plus-circle me-1"></i> Quick Add Category</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <label class="form-label fw-bold small">Category Name <span class="text-danger">*</span></label>
                    <input type="text" id="quickCategoryName" class="form-control" placeholder="e.g. Vegetables, Spices, Meat" required>
                </div>
                <div class="modal-footer border-top p-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick Add Unit Modal -->
<div class="modal fade" id="quickUnitModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="quickUnitForm">
                @csrf
                <div class="modal-header border-bottom py-2">
                    <h6 class="modal-title fw-bold text-primary"><i class="bi bi-plus-circle me-1"></i> Quick Add Unit</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 row g-2">
                    <div class="col-12">
                        <label class="form-label fw-bold small">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" id="quickUnitName" class="form-control" placeholder="e.g. Kilogram (KG)" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Short Code</label>
                        <input type="text" id="quickUnitShort" class="form-control text-uppercase" placeholder="e.g. KG, LTR, PCS">
                    </div>
                </div>
                <div class="modal-footer border-top p-2">
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import Excel Modal -->
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.hotel.ingredients.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-bottom bg-success-subtle">
                    <h5 class="modal-title fw-bold text-success-emphasis">
                        <i class="bi bi-file-earmark-excel me-2"></i>Import Ingredients from Excel / CSV
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 rounded-3 mb-3 small">
                        <div class="fw-bold mb-1"><i class="bi bi-info-circle me-1"></i> Price Data is NOT Required!</div>
                        You can upload raw material names, categories, units, and SKU codes now without price data. Price and stock batches can be added later when receiving stock.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Excel or CSV File <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv,.txt" required>
                        <small class="text-muted d-block mt-1">Supported formats: .xlsx, .xls, .csv (Max: 5MB)</small>
                    </div>

                    <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-bold small text-dark"><i class="bi bi-file-earmark-spreadsheet me-1 text-success"></i> Need a sample file?</div>
                            <small class="text-muted">Download the official pre-formatted Excel/CSV template.</small>
                        </div>
                        <a href="{{ route('tenant.hotel.ingredients.download-template') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 text-nowrap">
                            <i class="bi bi-download me-1"></i> Template
                        </a>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-5 shadow-sm fw-bold">Upload & Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Datalist for ingredient autocomplete & auto-creation -->
<datalist id="ingredientsDataList">
    @foreach($ingredients as $ing)
        <option value="{{ $ing->name }}">{{ $ing->name }} ({{ $ing->unit?->name ?? 'Pcs' }})</option>
    @endforeach
</datalist>

<!-- Datalist for supplier autocomplete & auto-creation -->
<datalist id="suppliersDataList">
    @foreach($suppliers as $sup)
        <option value="{{ $sup->name }}">{{ $sup->name }}</option>
    @endforeach
</datalist>

<!-- Bulk Stock Purchase Modal -->
<div class="modal fade" id="bulkPurchaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.hotel.ingredients.bulk-purchase') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-3 bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="bi bi-cart-plus-fill fs-4"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0">Bulk Ingredient Purchase Batch Entry</h5>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 row g-3">
                    <div class="alert alert-success border border-success-subtle bg-success-subtle rounded-3 mb-2 p-3">
                        <div class="d-flex align-items-start gap-2">
                            <div class="rounded-circle bg-success text-white p-1 d-flex align-items-center justify-content-center mt-0.5" style="width: 24px; height: 24px; min-width: 24px;">
                                <i class="bi bi-info-circle-fill extra-small"></i>
                            </div>
                            <div class="small text-success-emphasis">
                                Purchase multiple raw materials at once. Select an existing ingredient or supplier, or <strong>type a new ingredient or supplier name directly</strong> — if it doesn't exist yet, StockFlow will auto-create it in the database.
                            </div>
                        </div>
                    </div>

                    <!-- Purchase Header Info -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted"><i class="bi bi-geo-alt me-1 text-primary"></i> Target Store Location <span class="text-danger">*</span></label>
                        <select name="inventory_location_id" class="form-select" required>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted"><i class="bi bi-truck me-1 text-secondary"></i> Supplier</label>
                        <input type="text" name="supplier_name" list="suppliersDataList" class="form-control" placeholder="Type or select supplier (Opt)...">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted"><i class="bi bi-credit-card me-1 text-warning"></i> Payment Status <span class="text-danger">*</span></label>
                        <select name="payment_status" id="bulkPaymentStatus" class="form-select" required onchange="calcBulkTotals()">
                            <option value="paid" selected>PAID (Fully Paid)</option>
                            <option value="unpaid">UNPAID (On Credit)</option>
                            <option value="partial">PARTIAL (Partial Payment)</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted"><i class="bi bi-wallet2 me-1 text-info"></i> Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash" selected>Cash</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="credit">Credit / On Account</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted"><i class="bi bi-cash-stack me-1 text-success"></i> Paid Amount (If Partial)</label>
                        <input type="number" step="0.01" min="0" name="paid_amount" id="bulkPaidAmount" class="form-control" placeholder="0.00">
                    </div>

                    <!-- Items Table -->
                    <div class="col-12 mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-2 bg-success text-white p-1 d-flex align-items-center justify-content-center" style="width: 26px; height: 26px;">
                                    <i class="bi bi-list-check extra-small"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-0">Purchased Ingredients List</h6>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold" onclick="addBulkRow()">
                                <i class="bi bi-plus-lg me-1"></i> Add Another Ingredient
                            </button>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-bordered align-middle mb-0" id="bulkPurchaseTable">
                                <thead class="sf-table-thead">
                                    <tr class="small text-muted fw-bold">
                                        <th style="min-width: 220px;">Ingredient Name [Select or Type New] <span class="text-danger">*</span></th>
                                        <th style="width: 140px;">Category</th>
                                        <th style="width: 130px;">Unit</th>
                                        <th style="width: 120px;">Quantity <span class="text-danger">*</span></th>
                                        <th style="width: 130px;">Unit Cost Price <span class="text-danger">*</span></th>
                                        <th style="width: 140px;" class="text-end">Subtotal (TZS)</th>
                                        <th style="width: 140px;">Batch / Expiry</th>
                                        <th style="width: 50px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="bulkPurchaseTbody">
                                    <tr class="bulk-item-row" id="bulkRow0">
                                        <td>
                                            <input type="text" name="items[0][name]" list="ingredientsDataList" class="form-control ingredient-name-input" placeholder="Type or select ingredient..." onchange="checkDuplicateIngredient(this)" required>
                                        </td>
                                        <td>
                                            <select name="items[0][category_id]" class="form-select category-select">
                                                <option value="">-- Category --</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="items[0][unit_id]" class="form-select unit-select">
                                                <option value="">-- Unit --</option>
                                                @foreach($units as $u)
                                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.0001" min="0.0001" name="items[0][quantity]" class="form-control qty-input" placeholder="0.00" oninput="calcBulkTotals()" required>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="items[0][unit_cost]" class="form-control cost-input" placeholder="0.00" oninput="calcBulkTotals()" required>
                                        </td>
                                        <td class="text-end fw-bold font-monospace text-primary subtotal-cell">
                                            TZS 0.00
                                        </td>
                                        <td>
                                            <input type="text" name="items[0][batch_no]" class="form-control form-control-sm font-monospace text-uppercase mb-1" placeholder="BATCH NO (OPT)">
                                            <input type="date" name="items[0][expiry_date]" class="form-control form-control-sm" title="Expiry Date">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeBulkRow(this)" title="Remove Row"><i class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Grand Total Banner -->
                    <div class="col-12 p-3 bg-success-subtle border border-success-subtle rounded-4 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success text-white p-2.5 d-flex align-items-center justify-content-center" style="width: 46px; height: 46px;">
                                <i class="bi bi-calculator fs-4"></i>
                            </div>
                            <div>
                                <span class="fw-bold text-success-emphasis fs-6 d-block text-uppercase">GRAND TOTAL PURCHASE COST</span>
                                <small class="text-muted d-block">(Sum of all ingredient purchase rows)</small>
                            </div>
                        </div>
                        <div class="fs-2 fw-bold text-success font-monospace" id="bulkGrandTotal">
                            TZS 0.00
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-5 shadow-sm fw-bold">
                        <i class="bi bi-check-lg me-1"></i> Save Bulk Stock Purchase
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleTrackInventoryFields(checkbox, fieldsId) {
    const fieldsContainer = document.getElementById(fieldsId);
    if (fieldsContainer) {
        fieldsContainer.style.display = checkbox.checked ? 'flex' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Quick Add Category AJAX
    const catForm = document.getElementById('quickCategoryForm');
    if (catForm) {
        catForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = document.getElementById('quickCategoryName').value.trim();
            if (!name) return;

            fetch("{{ route('tenant.hotel.ingredients.quick-category') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Accept": "application/json"
                },
                body: JSON.stringify({ name: name })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.category) {
                    document.querySelectorAll('.category-select').forEach(select => {
                        const opt = new Option(data.category.name, data.category.id, true, true);
                        select.add(opt);
                    });
                    const modalEl = document.getElementById('quickCategoryModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    document.getElementById('quickCategoryName').value = '';
                } else {
                    alert(data.message || 'Error saving category');
                }
            })
            .catch(err => console.error(err));
        });
    }

    // Quick Add Unit AJAX
    const unitForm = document.getElementById('quickUnitForm');
    if (unitForm) {
        unitForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = document.getElementById('quickUnitName').value.trim();
            const shortName = document.getElementById('quickUnitShort').value.trim();
            if (!name) return;

            fetch("{{ route('tenant.hotel.ingredients.quick-unit') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}",
                    "Accept": "application/json"
                },
                body: JSON.stringify({ name: name, short_name: shortName })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.unit) {
                    document.querySelectorAll('.unit-select').forEach(select => {
                        const opt = new Option(data.unit.name, data.unit.id, true, true);
                        select.add(opt);
                    });
                    const modalEl = document.getElementById('quickUnitModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                    document.getElementById('quickUnitName').value = '';
                    document.getElementById('quickUnitShort').value = '';
                } else {
                    alert(data.message || 'Error saving unit');
                }
            })
            .catch(err => console.error(err));
        });
    }

    // Live calculation for Purchase Batch totals & payments
    function setupBatchCalculations() {
        const createModal = document.getElementById('createIngredientModal');
        if (createModal) {
            const qtyInput = createModal.querySelector('input[name="initial_stock"]');
            const costInput = createModal.querySelector('input[name="buy_price"]');
            const statusSelect = createModal.querySelector('select[name="payment_status"]');
            const paidInput = createModal.querySelector('input[name="paid_amount"]');
            const totalDisplay = document.getElementById('createTotalCost');

            function updateCreateTotal() {
                const qty = parseFloat(qtyInput?.value) || 0;
                const cost = parseFloat(costInput?.value) || 0;
                const total = qty * cost;
                if (totalDisplay) {
                    totalDisplay.textContent = 'TZS ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                if (statusSelect && paidInput) {
                    if (statusSelect.value === 'paid') {
                        paidInput.value = total.toFixed(2);
                    } else if (statusSelect.value === 'unpaid') {
                        paidInput.value = '0.00';
                    }
                }
            }

            qtyInput?.addEventListener('input', updateCreateTotal);
            costInput?.addEventListener('input', updateCreateTotal);
            statusSelect?.addEventListener('change', updateCreateTotal);
            updateCreateTotal();
        }

        document.querySelectorAll('[id^="receiveBatchModal"]').forEach(function(modal) {
            const ingredientId = modal.id.replace('receiveBatchModal', '');
            const qtyInput = modal.querySelector('input[name="quantity"]');
            const costInput = modal.querySelector('input[name="unit_cost"]');
            const statusSelect = modal.querySelector('select[name="payment_status"]');
            const paidInput = modal.querySelector('input[name="paid_amount"]');
            const totalDisplay = document.getElementById('receiveTotalCost' + ingredientId);

            function updateReceiveTotal() {
                const qty = parseFloat(qtyInput?.value) || 0;
                const cost = parseFloat(costInput?.value) || 0;
                const total = qty * cost;
                if (totalDisplay) {
                    totalDisplay.textContent = 'TZS ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                if (statusSelect && paidInput) {
                    if (statusSelect.value === 'paid') {
                        paidInput.value = total.toFixed(2);
                    } else if (statusSelect.value === 'unpaid') {
                        paidInput.value = '0.00';
                    }
                }
            }

            qtyInput?.addEventListener('input', updateReceiveTotal);
            costInput?.addEventListener('input', updateReceiveTotal);
            statusSelect?.addEventListener('change', updateReceiveTotal);

            modal.addEventListener('shown.bs.modal', updateReceiveTotal);
            updateReceiveTotal();
        });
    }

    setupBatchCalculations();
});

let bulkRowIndex = 1;

function addBulkRow() {
    const tbody = document.getElementById('bulkPurchaseTbody');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.className = 'bulk-item-row';
    tr.id = 'bulkRow' + bulkRowIndex;

    const catOptions = document.querySelector('.category-select')?.innerHTML || '<option value="">-- Category --</option>';
    const unitOptions = document.querySelector('.unit-select')?.innerHTML || '<option value="">-- Unit --</option>';

    tr.innerHTML = `
        <td>
            <input type="text" name="items[${bulkRowIndex}][name]" list="ingredientsDataList" class="form-control ingredient-name-input" placeholder="Type or select ingredient..." onchange="checkDuplicateIngredient(this)" required>
        </td>
        <td>
            <select name="items[${bulkRowIndex}][category_id]" class="form-select category-select">
                ${catOptions}
            </select>
        </td>
        <td>
            <select name="items[${bulkRowIndex}][unit_id]" class="form-select unit-select">
                ${unitOptions}
            </select>
        </td>
        <td>
            <input type="number" step="0.0001" min="0.0001" name="items[${bulkRowIndex}][quantity]" class="form-control qty-input" placeholder="0.00" oninput="calcBulkTotals()" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="items[${bulkRowIndex}][unit_cost]" class="form-control cost-input" placeholder="0.00" oninput="calcBulkTotals()" required>
        </td>
        <td class="text-end fw-bold font-monospace text-primary subtotal-cell">
            TZS 0.00
        </td>
        <td>
            <input type="text" name="items[${bulkRowIndex}][batch_no]" class="form-control form-control-sm font-monospace text-uppercase mb-1" placeholder="Batch No (Opt)">
            <input type="date" name="items[${bulkRowIndex}][expiry_date]" class="form-control form-control-sm" title="Expiry Date">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeBulkRow(this)" title="Remove Row"><i class="bi bi-trash"></i></button>
        </td>
    `;

    tbody.appendChild(tr);
    bulkRowIndex++;
    calcBulkTotals();
}

function removeBulkRow(btn) {
    const rows = document.querySelectorAll('.bulk-item-row');
    if (rows.length <= 1) {
        alert('At least one ingredient row is required for bulk purchase.');
        return;
    }
    btn.closest('tr').remove();
    calcBulkTotals();
}

function calcBulkTotals() {
    let grandTotal = 0;
    document.querySelectorAll('.bulk-item-row').forEach(function(tr) {
        const qtyInput = tr.querySelector('.qty-input');
        const costInput = tr.querySelector('.cost-input');
        const subtotalCell = tr.querySelector('.subtotal-cell');

        const qty = parseFloat(qtyInput?.value) || 0;
        const cost = parseFloat(costInput?.value) || 0;
        const subtotal = qty * cost;
        grandTotal += subtotal;

        if (subtotalCell) {
            subtotalCell.textContent = 'TZS ' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    });

    const grandTotalDisplay = document.getElementById('bulkGrandTotal');
    if (grandTotalDisplay) {
        grandTotalDisplay.textContent = 'TZS ' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    const payStatus = document.getElementById('bulkPaymentStatus')?.value;
    const paidInput = document.getElementById('bulkPaidAmount');
    if (payStatus && paidInput) {
        if (payStatus === 'paid') {
            paidInput.value = grandTotal.toFixed(2);
        } else if (payStatus === 'unpaid') {
            paidInput.value = '0.00';
        }
    }
}

function checkDuplicateIngredient(input) {
    const val = input.value.trim().toLowerCase();
    if (!val) return;

    let count = 0;
    document.querySelectorAll('.ingredient-name-input').forEach(function(inp) {
        if (inp !== input && inp.value.trim().toLowerCase() === val) {
            count++;
        }
    });

    if (count > 0) {
        alert(`Warning: '${input.value.trim()}' is already selected in the list! Please adjust quantity in the existing row instead of adding a duplicate.`);
        input.value = '';
        input.focus();
        calcBulkTotals();
    }
}
</script>
@endpush
@endsection
