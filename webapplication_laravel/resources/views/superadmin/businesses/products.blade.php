@extends('layouts.superadmin')

@section('title', $business->name . ' - Products & Sales')

@section('header_title')
<span class="d-inline-flex align-items-center">
    <i class="fas fa-boxes me-2 text-warning"></i>
    <span>{{ $business->name }}</span>
    <span class="fs-6 fw-normal text-white-50 ms-2">&mdash; Products & Sales</span>
</span>
@endsection

@section('header_subtitle')
Live inventory catalog, pricing profit margins, available stock, and real-time sales transactions.
@endsection

@section('header_actions')
<div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
    <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-light shadow-sm fw-semibold">
        <i class="fas fa-arrow-left me-1"></i> Businesses
    </a>
    <a href="{{ route('superadmin.businesses.branches', $business->id) }}" class="btn btn-sm btn-outline-light fw-semibold">
        <i class="fas fa-code-branch me-1"></i> Branches ({{ $branches->count() }})
    </a>
    <a href="{{ route('superadmin.businesses.subscription.edit', $business->id) }}" class="btn btn-sm btn-outline-light fw-semibold">
        <i class="fas fa-calendar-check me-1"></i> Subscription
    </a>
</div>
@endsection

@push('styles')
<style>
    /* Smart Dashboard Overrides */
    .smart-dashboard-wrap {
        position: relative;
        margin-top: 0.5rem;
    }
    .kpi-card {
        border-radius: 14px;
        border: 1px solid rgba(0, 0, 0, 0.05);
        background: #ffffff;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
    }
    .kpi-icon-box {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }
    .bg-gradient-teal {
        background: linear-gradient(135deg, rgba(0, 128, 128, 0.15) 0%, rgba(0, 128, 128, 0.25) 100%);
        color: #008080;
    }
    .bg-gradient-blue {
        background: linear-gradient(135deg, rgba(13, 110, 253, 0.12) 0%, rgba(13, 110, 253, 0.22) 100%);
        color: #0d6efd;
    }
    .bg-gradient-amber {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, rgba(217, 119, 6, 0.25) 100%);
        color: #d97706;
    }
    .bg-gradient-emerald {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.25) 100%);
        color: #059669;
    }
    .filter-pill-btn {
        border-radius: 30px;
        font-size: 0.8rem;
        padding: 5px 14px;
        font-weight: 500;
        transition: all 0.2s;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    .filter-pill-btn:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    .filter-pill-btn.active {
        background: #008080;
        color: #ffffff;
        border-color: #008080;
        box-shadow: 0 2px 6px rgba(0, 128, 128, 0.3);
    }
    .filter-pill-btn .count-badge {
        background: rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        padding: 1px 7px;
        margin-left: 6px;
        font-size: 0.72rem;
    }
    .filter-pill-btn.active .count-badge {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }
    .smart-table thead th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
        border-top: none;
        padding: 12px 16px;
    }
    .smart-table tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .smart-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .profit-chip {
        font-size: 0.68rem;
        padding: 2px 6px;
        border-radius: 6px;
        font-weight: 600;
        background: rgba(16, 185, 129, 0.1);
        color: #059669;
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .progress-micro {
        height: 4px;
        border-radius: 4px;
        background-color: #e2e8f0;
        overflow: hidden;
    }
    .nav-tabs-smart {
        border-bottom: 2px solid #e2e8f0;
    }
    .nav-tabs-smart .nav-link {
        border: none;
        color: #64748b;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 10px 18px;
        border-radius: 0;
        position: relative;
        background: transparent;
    }
    .nav-tabs-smart .nav-link.active {
        color: #008080;
        background: transparent;
    }
    .nav-tabs-smart .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #008080;
    }
</style>
@endpush

@section('content')
<div class="smart-dashboard-wrap">

    <!-- 1. Smart Business Context Bar -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; background: linear-gradient(to right, #ffffff, #fbfcfd);">
        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center">
                        <div class="avatar-48 rounded-3 me-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="background: linear-gradient(135deg, #008080 0%, #005959 100%); width: 48px; height: 48px; font-size: 1.25rem;">
                            {{ strtoupper(substr($business->name, 0, 2)) }}
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0 fw-bold text-dark">{{ $business->name }}</h5>
                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">
                                    CODE: {{ $business->code }}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-3 mt-1 small text-muted">
                                <span><i class="fas fa-user-tie text-teal me-1" style="color: #008080;"></i> {{ $business->owner->name ?? 'Owner: N/A' }}</span>
                                <span><i class="fas fa-phone text-teal me-1" style="color: #008080;"></i> {{ $business->owner->phone ?? ($business->phone ?? 'N/A') }}</span>
                                <span class="badge bg-soft-info text-info border" style="font-size: 0.68rem;">
                                    <i class="fas fa-crown me-1 text-warning"></i> {{ $business->activeSubscription->plan->name ?? ($business->plan->name ?? 'Standard') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                        @if($selectedBranch)
                            <div class="badge bg-soft-teal text-teal border px-3 py-2" style="background-color: rgba(0, 128, 128, 0.1); color: #008080;">
                                <i class="fas fa-store me-1"></i> Filtered by: <strong>{{ $selectedBranch->name }}</strong>
                                <a href="{{ route('superadmin.businesses.products', ['id' => $business->id]) }}" class="ms-2 text-danger text-decoration-none" title="Show All Branches">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                            </div>
                        @else
                            <div class="badge bg-light text-muted border px-3 py-2">
                                <i class="fas fa-store-alt me-1 text-teal" style="color: #008080;"></i> Showing <strong>All Branches</strong> ({{ $branches->count() }})
                            </div>
                        @endif

                        <a href="javascript:window.print()" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-print me-1"></i> Print Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Smart Executive KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Products Count -->
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase tracking-wider">Product Catalog</span>
                    <div class="kpi-icon-box bg-gradient-teal">
                        <i class="fas fa-boxes"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalProductsCount) }}</h3>
                    <span class="text-muted small">items</span>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-muted">
                    <span><i class="fas fa-folder me-1 text-muted"></i> {{ $categories->count() }} Categories</span>
                    <span class="text-teal fw-semibold" style="color: #008080;">Live sync</span>
                </div>
            </div>
        </div>

        <!-- Available Stock -->
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase tracking-wider">Available Stock</span>
                    <div class="kpi-icon-box bg-gradient-blue">
                        <i class="fas fa-warehouse"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-bold mb-0 text-primary">{{ number_format($totalStockUnits, 0) }}</h3>
                    <span class="text-muted small">units</span>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small">
                    <span class="text-success"><i class="fas fa-check-circle me-1"></i> {{ $inStockCount }} Healthy</span>
                    @if($lowStockCount > 0 || $outOfStockCount > 0)
                        <span class="text-danger fw-semibold">{{ $lowStockCount + $outOfStockCount }} Need Restock</span>
                    @else
                        <span class="text-muted">Optimal Level</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Total Sold Units -->
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase tracking-wider">Total Units Sold</span>
                    <div class="kpi-icon-box bg-gradient-amber">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-bold mb-0 text-warning" style="color: #d97706 !important;">{{ number_format($totalSoldUnits, 0) }}</h3>
                    <span class="text-muted small">units sold</span>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-muted">
                    <span><i class="fas fa-chart-line me-1 text-warning"></i> Volume movement</span>
                    <span class="fw-semibold text-dark">{{ $soldCount }} products active</span>
                </div>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase tracking-wider">Total Sales Revenue</span>
                    <div class="kpi-icon-box bg-gradient-emerald">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <h3 class="fw-bold mb-0 text-success">{{ number_format($totalSoldRevenue, 0) }}</h3>
                    <span class="text-muted small fw-bold">TZS</span>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-muted">
                    <span>Gross Sales Recorded</span>
                    <span class="badge bg-soft-success text-success fw-bold">Realtime</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Smart Unified Filter Toolbar -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-3">
            <!-- Quick Status Filter Pills -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small text-muted fw-bold me-1 text-uppercase" style="font-size: 0.72rem;">Filter Status:</span>
                    <a href="{{ route('superadmin.businesses.products', array_merge(request()->query(), ['id' => $business->id, 'stock_status' => null, 'page' => 1])) }}"
                       class="filter-pill-btn {{ empty($stockStatus) ? 'active' : '' }}">
                        <i class="fas fa-layer-group me-1"></i> All Products
                        <span class="count-badge">{{ $totalProductsCount }}</span>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', array_merge(request()->query(), ['id' => $business->id, 'stock_status' => 'in_stock', 'page' => 1])) }}"
                       class="filter-pill-btn {{ $stockStatus === 'in_stock' ? 'active' : '' }}">
                        <i class="fas fa-check-circle me-1 text-success"></i> In Stock
                        <span class="count-badge">{{ $inStockCount }}</span>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', array_merge(request()->query(), ['id' => $business->id, 'stock_status' => 'low_stock', 'page' => 1])) }}"
                       class="filter-pill-btn {{ $stockStatus === 'low_stock' ? 'active' : '' }}">
                        <i class="fas fa-exclamation-triangle me-1 text-warning"></i> Low Stock
                        <span class="count-badge">{{ $lowStockCount }}</span>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', array_merge(request()->query(), ['id' => $business->id, 'stock_status' => 'out_of_stock', 'page' => 1])) }}"
                       class="filter-pill-btn {{ $stockStatus === 'out_of_stock' ? 'active' : '' }}">
                        <i class="fas fa-times-circle me-1 text-danger"></i> Out of Stock
                        <span class="count-badge">{{ $outOfStockCount }}</span>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', array_merge(request()->query(), ['id' => $business->id, 'stock_status' => 'sold', 'page' => 1])) }}"
                       class="filter-pill-btn {{ $stockStatus === 'sold' ? 'active' : '' }}">
                        <i class="fas fa-shopping-cart me-1 text-primary"></i> Sold Items
                        <span class="count-badge">{{ $soldCount }}</span>
                    </a>
                </div>

                @if($search || $categoryId || $selectedBranchId || $stockStatus || $sortBy !== 'revenue_desc')
                <div>
                    <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="btn btn-sm btn-outline-danger" style="border-radius: 20px; font-size: 0.75rem;">
                        <i class="fas fa-undo-alt me-1"></i> Reset All Filters
                    </a>
                </div>
                @endif
            </div>

            <!-- Detailed Search & Dropdown Form -->
            <form action="{{ route('superadmin.businesses.products', $business->id) }}" method="GET" class="row g-2 align-items-center">
                @if($stockStatus)
                    <input type="hidden" name="stock_status" value="{{ $stockStatus }}">
                @endif

                <!-- Branch Filter -->
                <div class="col-md-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-store"></i></span>
                        <select name="branch_id" class="form-select form-select-sm border-start-0" onchange="this.form.submit()">
                            <option value="">All Branches ({{ $branches->count() }})</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ (string)$selectedBranchId === (string)$b->id ? 'selected' : '' }}>
                                    {{ $b->name }} {{ $b->is_main ? '(Main)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Category Filter -->
                <div class="col-md-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-folder"></i></span>
                        <select name="category_id" class="form-select form-select-sm border-start-0" onchange="this.form.submit()">
                            <option value="">All Categories ({{ $categories->count() }})</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Sort Filter -->
                <div class="col-md-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-sort-amount-down"></i></span>
                        <select name="sort_by" class="form-select form-select-sm border-start-0" onchange="this.form.submit()">
                            <option value="revenue_desc" {{ $sortBy === 'revenue_desc' ? 'selected' : '' }}>Highest Revenue Sold</option>
                            <option value="qty_desc" {{ $sortBy === 'qty_desc' ? 'selected' : '' }}>Most Quantity Sold</option>
                            <option value="stock_desc" {{ $sortBy === 'stock_desc' ? 'selected' : '' }}>Highest Stock First</option>
                            <option value="stock_low" {{ $sortBy === 'stock_low' ? 'selected' : '' }}>Low Stock First</option>
                            <option value="name_asc" {{ $sortBy === 'name_asc' ? 'selected' : '' }}>Name (A to Z)</option>
                        </select>
                    </div>
                </div>

                <!-- Keyword Search -->
                <div class="col-md-3">
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, SKU, barcode..." value="{{ $search }}">
                        <button class="btn btn-teal text-white px-3" type="submit" style="background-color: #008080;">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 4. Tabbed Content Interface -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-header bg-white pt-3 pb-0 px-3 border-bottom-0">
            <ul class="nav nav-tabs nav-tabs-smart" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products-panel" type="button" role="tab">
                        <i class="fas fa-boxes me-2 text-teal" style="color: #008080;"></i>
                        Product Inventory & Performance
                        <span class="badge bg-light text-dark border ms-2">{{ $products->total() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-panel" type="button" role="tab">
                        <i class="fas fa-receipt me-2 text-primary"></i>
                        Recent Sales Receipts & Orders
                        <span class="badge bg-light text-dark border ms-2">{{ $recentSales->count() }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content">
            <!-- TAB 1: PRODUCTS INVENTORY -->
            <div class="tab-pane fade show active" id="products-panel" role="tabpanel">
                <div class="table-responsive">
                    <table class="table smart-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="40" class="ps-4">#</th>
                                <th>Product Details</th>
                                <th>Category</th>
                                <th class="text-end">Pricing & Margins</th>
                                <th class="text-center">Current Stock</th>
                                <th class="text-center">Units Sold</th>
                                <th class="text-end">Sales Revenue</th>
                                <th class="text-center">Orders</th>
                                <th class="text-center">Last Sold</th>
                                <th width="90" class="text-center pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                            @php
                                $stock = (float)$product->available_stock;
                                $alertLevel = (float)($product->stock_alert_level ?? 5);
                                $price = (float)($product->sell_price ?? 0);
                                $cost = (float)($product->buy_price ?? 0);
                                $profit = $price - $cost;
                                $profitMargin = $cost > 0 ? round(($profit / $cost) * 100, 1) : 0;
                                $revenuePercent = $totalSoldRevenue > 0 ? round(($product->total_sold_revenue / $totalSoldRevenue) * 100, 1) : 0;
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted small">
                                    {{ ($products->currentPage() - 1) * $products->perPage() + $loop->iteration }}
                                </td>

                                <!-- Product Info -->
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-40 rounded-3 me-3 d-flex align-items-center justify-content-center bg-light border text-muted shadow-none" style="width: 44px; height: 44px; min-width: 44px;">
                                            @if($product->image_url)
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded-3" style="width: 100%; height: 100%; object-fit: cover;">
                                            @else
                                                <i class="fas fa-box text-teal" style="color: #008080; font-size: 1.1rem;"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark fs-6">{{ $product->name }}</div>
                                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1 small">
                                                @if($product->sku)
                                                    <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.65rem;">
                                                        SKU: {{ $product->sku }}
                                                    </span>
                                                @endif
                                                @if($product->barcode)
                                                    <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.65rem;">
                                                        BAR: {{ $product->barcode }}
                                                    </span>
                                                @endif
                                                @if($product->branch)
                                                    <span class="text-muted" style="font-size: 0.7rem;">
                                                        <i class="fas fa-store me-1"></i>{{ $product->branch->name }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Category -->
                                <td>
                                    <span class="badge bg-soft-info text-info border px-2 py-1" style="font-size: 0.72rem;">
                                        {{ $product->category->name ?? 'General' }}
                                    </span>
                                </td>

                                <!-- Pricing & Profit -->
                                <td class="text-end">
                                    <div class="fw-bold text-dark">{{ number_format($price, 2) }} <small class="text-muted">TZS</small></div>
                                    @if($cost > 0)
                                        <div class="small text-muted" style="font-size: 0.7rem;">
                                            Cost: {{ number_format($cost, 2) }}
                                        </div>
                                        @if($profit > 0)
                                            <span class="profit-chip mt-1 d-inline-block">
                                                +{{ number_format($profit, 0) }} (+{{ $profitMargin }}%)
                                            </span>
                                        @endif
                                    @endif
                                </td>

                                <!-- Current Stock Health -->
                                <td class="text-center">
                                    @if($stock <= 0)
                                        <span class="badge bg-soft-danger text-danger border px-2 py-1" style="font-size: 0.72rem;">
                                            <i class="fas fa-times-circle me-1"></i> Out of stock (0)
                                        </span>
                                    @elseif($stock <= $alertLevel)
                                        <span class="badge bg-soft-warning text-warning border px-2 py-1" style="color: #b78103 !important; font-size: 0.72rem;">
                                            <i class="fas fa-exclamation-triangle me-1"></i> {{ number_format($stock, 0) }} {{ $product->unit->short_name ?? 'Pcs' }} (Low)
                                        </span>
                                    @else
                                        <span class="badge bg-soft-success text-success border px-2 py-1" style="font-size: 0.72rem;">
                                            <i class="fas fa-check-circle me-1"></i> {{ number_format($stock, 0) }} {{ $product->unit->short_name ?? 'Pcs' }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Units Sold -->
                                <td class="text-center">
                                    @if($product->total_sold_qty > 0)
                                        <span class="badge bg-soft-primary text-primary border px-2 py-1 fw-bold" style="font-size: 0.75rem;">
                                            {{ number_format($product->total_sold_qty, 0) }} {{ $product->unit->short_name ?? 'Pcs' }}
                                        </span>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Sales Revenue -->
                                <td class="text-end">
                                    @if($product->total_sold_revenue > 0)
                                        <div class="fw-bold text-success fs-6">{{ number_format($product->total_sold_revenue, 2) }} <small>TZS</small></div>
                                        @if($totalSoldRevenue > 0)
                                            <div class="d-flex align-items-center justify-content-end gap-1 mt-1">
                                                <div class="progress progress-micro w-50">
                                                    <div class="progress-bar bg-success" style="width: {{ $revenuePercent }}%;"></div>
                                                </div>
                                                <span class="text-muted" style="font-size: 0.65rem;">{{ $revenuePercent }}%</span>
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted small">0.00</span>
                                    @endif
                                </td>

                                <!-- Orders Count -->
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border px-2 py-1">
                                        {{ number_format($product->sales_orders_count ?? 0) }}
                                    </span>
                                </td>

                                <!-- Last Sold -->
                                <td class="text-center small text-muted">
                                    @if($product->last_sold_at)
                                        <span title="{{ \Carbon\Carbon::parse($product->last_sold_at)->format('d M Y H:i') }}">
                                            <i class="far fa-clock me-1"></i>{{ \Carbon\Carbon::parse($product->last_sold_at)->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>

                                <!-- Status -->
                                <td class="text-center pe-4">
                                    <span class="badge rounded-pill bg-{{ $product->status === 'active' ? 'success' : 'secondary' }}" style="font-size: 0.68rem;">
                                        {{ ucfirst($product->status) }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="fas fa-boxes fa-3x mb-2 d-block text-muted opacity-50"></i>
                                    <h6 class="text-muted fw-bold">No Products Found</h6>
                                    <p class="small text-muted mb-0">Try adjusting your filters or search keyword above.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Smart Pagination Footer -->
                @if($products->hasPages())
                <div class="p-3 border-top bg-light-soft d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted">
                        Showing <strong>{{ $products->firstItem() ?? 0 }}</strong> to <strong>{{ $products->lastItem() ?? 0 }}</strong> of <strong>{{ $products->total() }}</strong> products
                    </small>
                    <div>
                        {{ $products->links() }}
                    </div>
                </div>
                @endif
            </div>

            <!-- TAB 2: RECENT SALES RECEIPTS -->
            <div class="tab-pane fade" id="sales-panel" role="tabpanel">
                <div class="table-responsive">
                    <table class="table smart-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th width="40" class="ps-4">#</th>
                                <th>Receipt / Sale No</th>
                                <th>Sale Date</th>
                                <th>Branch</th>
                                <th>Customer Details</th>
                                <th class="text-end">Total Bill</th>
                                <th class="text-end">Amount Paid</th>
                                <th class="text-center">Payment Status</th>
                                <th class="text-center pe-4">Order Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSales as $sale)
                            <tr>
                                <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-bold font-monospace text-dark fs-6">{{ $sale->sale_no }}</span>
                                    </div>
                                </td>
                                <td class="small text-muted">
                                    <i class="far fa-calendar-alt me-1 text-muted"></i>
                                    {{ optional($sale->sale_date)->format('d M Y') ?? optional($sale->created_at)->format('d M Y H:i') }}
                                </td>
                                <td>
                                    <span class="badge bg-light text-muted border">
                                        <i class="fas fa-store me-1"></i> {{ $sale->branch->name ?? 'Main Branch' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="small">
                                        <span class="fw-semibold text-dark">{{ $sale->customer->name ?? 'Walk-in Customer' }}</span>
                                        @if($sale->customer?->phone)
                                            <div class="text-muted" style="font-size: 0.7rem;"><i class="fas fa-phone me-1"></i>{{ $sale->customer->phone }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end fw-bold text-dark fs-6">
                                    {{ number_format($sale->total, 2) }} <small class="text-muted">TZS</small>
                                </td>
                                <td class="text-end text-success fw-bold">
                                    {{ number_format($sale->paid_amount, 2) }} <small class="text-muted">TZS</small>
                                </td>
                                <td class="text-center">
                                    @php
                                        $paymentBadge = match(strtolower($sale->payment_status ?? 'paid')) {
                                            'paid' => 'success',
                                            'partial' => 'warning',
                                            'unpaid' => 'danger',
                                            default => 'secondary'
                                        };
                                    @endphp
                                    <span class="badge bg-soft-{{ $paymentBadge }} text-{{ $paymentBadge }} border px-2 py-1" style="font-size: 0.72rem;">
                                        {{ ucfirst($sale->payment_status ?? 'Paid') }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <span class="badge bg-light text-muted border px-2 py-1" style="font-size: 0.72rem;">
                                        {{ ucfirst($sale->sale_status ?? 'Completed') }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="fas fa-receipt fa-3x mb-2 d-block text-muted opacity-50"></i>
                                    <h6 class="text-muted fw-bold">No Sales Orders Recorded</h6>
                                    <p class="small text-muted mb-0">Sales transactions made by this business will appear here in real-time.</p>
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
@endsection
