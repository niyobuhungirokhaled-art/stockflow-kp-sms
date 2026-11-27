@extends('layouts.business')

@section('title', __('messages.stock_history') . ': ' . $product->name)

@section('content')
<style>
    :root {
        --history-primary: #1264f4;
        --history-success: #08a66c;
        --history-warning: #fd7e14;
        --history-danger: #ef3340;
        --history-text-dark: #101828;
        --history-text-muted: #64748b;
        --history-border-color: #e2e8f0;
    }

    .history-card {
        background: #ffffff;
        border: 1px solid var(--history-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .batch-stat-box {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 16px;
        background: #ffffff;
        border: 1px solid var(--history-border-color);
        border-radius: 8px;
        min-width: 140px;
        flex: 1;
    }

    .batch-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        font-size: 1.1rem;
    }

    .status-badge-sale {
        background-color: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .status-badge-purchase {
        background-color: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .status-badge-opening {
        background-color: #e0f2fe;
        color: #0369a1;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .status-badge-adjustment {
        background-color: #fef3c7;
        color: #b45309;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .status-badge-return {
        background-color: #faf5ff;
        color: #6b21a8;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .status-badge-transfer-in {
        background-color: #e0f2fe;
        color: #0284c7;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .status-badge-transfer-out {
        background-color: #fff7ed;
        color: #c2410c;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .history-table {
        min-width: 980px;
    }

    .history-table thead th {
        background: #f8fafc;
        color: #64748b;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.045em;
        padding-top: 14px;
        padding-bottom: 14px;
        white-space: nowrap;
    }

    .history-table tbody tr {
        transition: background-color 0.15s ease;
    }

    .history-table tbody tr:hover {
        background: #f8fbff;
    }

    .history-balance-flow {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        white-space: nowrap;
    }

    .history-balance-value {
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 64px;
        gap: 1px;
        padding: 4px 8px;
        border: 1px solid var(--history-border-color);
        border-radius: 7px;
        background: #f8fafc;
        color: #475569;
        line-height: 1.15;
    }

    .history-balance-value small {
        color: #64748b;
        font-size: 0.58rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .history-balance-value strong {
        font-size: 0.78rem;
        font-weight: 600;
    }

    .history-balance-value.after {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
        font-weight: 800;
    }

    .history-section-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 24px;
        border-bottom: 1px solid var(--history-border-color);
    }

    /* Dark Mode Overrides for Stock History View */
    html[data-bs-theme="dark"] {
        --history-text-dark: #f8fafc;
        --history-text-muted: #94a3b8;
        --history-border-color: #1e293b;
    }

    html[data-bs-theme="dark"] .history-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .batch-card-row {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .batch-stat-box {
        background-color: #162238 !important;
        border-color: #2a3a58 !important;
    }

    html[data-bs-theme="dark"] .batch-stat-box .text-muted {
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .batch-stat-box .text-dark {
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .bg-light-subtle {
        background-color: #0b1329 !important;
    }

    html[data-bs-theme="dark"] .history-table thead th,
    html[data-bs-theme="dark"] .history-table tbody tr:hover {
        background-color: #162238 !important;
        color: #cbd5e1;
    }

    html[data-bs-theme="dark"] .history-balance-value {
        background-color: #162238;
        border-color: #2a3a58;
        color: #cbd5e1;
    }

    html[data-bs-theme="dark"] .history-balance-value.after {
        background-color: rgba(59, 130, 246, 0.18);
        border-color: rgba(96, 165, 250, 0.4);
        color: #93c5fd;
    }

    html[data-bs-theme="dark"] .batch-value-box {
        background-color: rgba(34, 197, 94, 0.15) !important;
        border: 1px solid rgba(34, 197, 94, 0.3) !important;
    }

    html[data-bs-theme="dark"] .batch-value-box small,
    html[data-bs-theme="dark"] .batch-value-box h5,
    html[data-bs-theme="dark"] .batch-value-box i {
        color: #4ade80 !important;
    }
</style>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">Stock History</h3>
            <p class="text-muted mb-0 small">
                Product: <strong>{{ $product->name }}</strong>
                @if($branchId) | Branch: <strong>{{ \App\Models\Branch::find($branchId)->name ?? 'N/A' }}</strong> @endif
            </p>
        </div>

        <div class="d-flex align-items-center gap-3">
            @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases'))
            <a href="{{ route('tenant.purchases.batch-prices.index', ['branch_id' => $branchId, 'q' => $product->sku ?: ($product->barcode ?: mb_substr($product->name, 0, 150))]) }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-sliders"></i> {{ __('batch_prices.edit_stock') }}
            </a>
            @endif
            <a href="{{ route('tenant.inventory.index', ['branch_id' => $branchId]) }}" class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold bg-white text-dark border-secondary-subtle" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-arrow-left"></i> Back to Inventory
            </a>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>{{ session('success') }}</div>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
    <div>{{ session('error') }}</div>
</div>
@endif

@php
    $currency = business_setting('currency', 'TZS');
    $unitLabel = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
    $supplyContributors = $supplyContributors ?? collect();
    $sellerContributors = $sellerContributors ?? collect();
    $totalSuppliedQty = $totalSuppliedQty ?? 0;
    $totalRemainingBatchQty = $totalRemainingBatchQty ?? 0;
    $totalSuppliedCost = $totalSuppliedCost ?? 0;
    $productQtySold = $productQtySold ?? 0;
@endphp

@if(!empty($stockIntegrity['issues']))
    <div class="alert alert-warning mb-4 p-4 rounded-3 border-warning-subtle shadow-sm" role="alert">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="fw-bold mb-1 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>{{ __('stock_integrity.review_required') }}</span>
                </div>
                <div class="small mb-1">
                    {{ __('stock_integrity.balances', ['stock' => format_quantity($stockIntegrity['stock']), 'batch' => format_quantity($stockIntegrity['batch']), 'history' => $stockIntegrity['history'] === null ? '—' : format_quantity($stockIntegrity['history'])]) }}
                </div>
                <div class="small text-muted">
                    {{ __('stock_integrity.verify_count') }}
                </div>
            </div>

            @if((auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_inventory') || auth()->user()->hasPermission('manage_purchases')) && $branchId)
                <form action="{{ route('tenant.inventory.reconcile', $product) }}" method="POST" class="d-flex flex-wrap align-items-end gap-2 bg-white bg-opacity-75 p-3 rounded-3 border">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                    <div>
                        <label class="form-label small fw-bold mb-1 text-dark">{{ __('stock_integrity.verified_quantity') }} ({{ $unitLabel }})</label>
                        <input
                            type="number"
                            name="verified_quantity"
                            step="{{ $product->allowsDecimalQuantity() ? '0.001' : '1' }}"
                            min="0"
                            value="{{ old('verified_quantity', max(0, (float) $stockIntegrity['stock'])) }}"
                            class="form-control form-control-sm fw-bold"
                            style="width: 150px;"
                            required
                        >
                    </div>
                    <div style="min-width: 220px;">
                        <label class="form-label small fw-bold mb-1 text-dark">{{ __('stock_integrity.reconcile_reason') }}</label>
                        <input
                            type="text"
                            name="reason"
                            value="{{ old('reason', 'Verified physical stock count') }}"
                            placeholder="{{ __('stock_integrity.reconcile_reason_placeholder') }}"
                            class="form-control form-control-sm"
                        >
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold px-3 py-1.5 d-flex align-items-center gap-1">
                        <i class="bi bi-check2-circle"></i>
                        <span>{{ __('stock_integrity.reconcile_btn') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>
@endif

<div class="row g-4 mb-4">
    <!-- Left Column: Product Sales Revenue & Sellers Contribution -->
    <div class="col-12 col-xl-5 d-flex">
        <div class="history-card p-4 w-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <div class="small text-muted text-uppercase fw-bold d-flex align-items-center gap-1.5">
                            <i class="bi bi-graph-up-arrow text-primary"></i>
                            <span>Sales & Sellers Contribution</span>
                        </div>
                        <div class="text-muted small mt-1">
                            Share of gross sales revenue (proforma excluded)
                            @if($branchId)
                                · {{ \App\Models\Branch::find($branchId)->name ?? 'Selected branch' }}
                            @else
                                · All branches
                            @endif
                            @if($startDate || $endDate)
                                · {{ $startDate ? \Illuminate\Support\Carbon::parse($startDate)->format('d M Y') : 'Beginning' }}
                                – {{ $endDate ? \Illuminate\Support\Carbon::parse($endDate)->format('d M Y') : 'Today' }}
                            @else
                                · All time
                            @endif
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fs-3 fw-bold text-primary">{{ number_format($salesContributionPercentage, $salesContributionPrecision) }}%</div>
                        <div class="small text-muted">of total sales revenue</div>
                    </div>
                </div>

                <div class="progress mb-3" role="progressbar"
                     aria-label="Product share of sales revenue"
                     aria-valuenow="{{ min(100, max(0, $salesContributionPercentage)) }}"
                     aria-valuemin="0" aria-valuemax="100"
                     style="height: 10px; border-radius: 999px;">
                    <div class="progress-bar bg-primary" style="width: {{ min(100, max(0, $salesContributionPercentage)) }}%; border-radius: 999px;"></div>
                </div>

                <div class="d-flex justify-content-between flex-wrap gap-2 small pb-3 border-bottom">
                    <span class="text-dark fw-semibold">
                        {{ $product->name }}: {{ $currency }} {{ number_format($productRevenue, 2) }}
                        <span class="text-muted fw-normal">({{ format_quantity($productQtySold) }} {{ $unitLabel }} sold)</span>
                    </span>
                    <span class="text-muted">
                        Total sales: {{ $currency }} {{ number_format($totalSalesRevenue, 2) }}
                    </span>
                </div>

                <!-- Sellers Breakdown (Waliouza Bidhaa Hii) -->
                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-uppercase text-muted" style="font-size: 0.7rem; letter-spacing: 0.04em;">
                            <i class="bi bi-person-check-fill text-danger me-1"></i>Waliouza Bidhaa Hii (Sold By)
                        </span>
                        <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.68rem;">
                            {{ $sellerContributors->count() }} {{ $sellerContributors->count() === 1 ? 'Seller' : 'Sellers' }}
                        </span>
                    </div>

                    @if($sellerContributors->isNotEmpty())
                        <div class="d-flex flex-column gap-2" style="max-height: 210px; overflow-y: auto;">
                            @foreach($sellerContributors as $seller)
                                @php
                                    $sellerShare = $productQtySold > 0 ? (((float) $seller->total_qty_sold / $productQtySold) * 100) : 0;
                                @endphp
                                <div class="p-2.5 rounded-3 border bg-light-subtle d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark small d-flex align-items-center gap-1.5 flex-wrap">
                                            <i class="bi bi-person-badge text-primary"></i>
                                            <span class="text-truncate">{{ $seller->seller_name }}</span>
                                            @if($seller->seller_role)
                                                <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.62rem;">
                                                    {{ ucwords(str_replace('_', ' ', $seller->seller_role)) }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ number_format((int) $seller->sales_count) }} {{ (int) $seller->sales_count === 1 ? 'sale' : 'sales' }}
                                            · {{ number_format($sellerShare, 1) }}% of units sold
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <div class="fw-bold text-danger small">
                                            {{ format_quantity((float) $seller->total_qty_sold) }} {{ $unitLabel }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $currency }} {{ number_format((float) $seller->total_revenue, 0) }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-muted small py-2">
                            <i class="bi bi-info-circle me-1"></i>Hakuna mauzo yaliyorekodiwa kwa kipindi hiki.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column (Pembeni): Supply Contributors & Batches -->
    <div class="col-12 col-xl-7 d-flex">
        <div class="history-card p-4 w-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 pb-2 border-bottom">
                <div>
                    <div class="small text-muted text-uppercase fw-bold d-flex align-items-center gap-1.5">
                        <i class="bi bi-truck text-success"></i>
                        <span>Supply Contributors & Batches (Waliochangia Kusupply Bidhaa Hii)</span>
                    </div>
                    <div class="text-muted small mt-1">
                        Suppliers, staff & batches that supplied this product, with buying prices and remaining batch stock
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5 fw-bold" style="font-size: 0.72rem;">
                        Supplied: {{ format_quantity($totalSuppliedQty) }} {{ $unitLabel }}
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1.5 fw-bold" style="font-size: 0.72rem;">
                        In Batches: {{ format_quantity($totalRemainingBatchQty) }} {{ $unitLabel }}
                    </span>
                </div>
            </div>

            @if($supplyContributors->isNotEmpty())
                <div class="d-flex flex-column gap-3" style="max-height: 320px; overflow-y: auto; padding-right: 4px;">
                    @foreach($supplyContributors as $contributor)
                        <div class="p-3 rounded-3 border bg-light-subtle batch-card-row">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap" style="font-size: 0.92rem;">
                                        <i class="bi {{ $contributor['type'] === 'Supplier' ? 'bi-building-check text-success' : 'bi-person-workspace text-primary' }}"></i>
                                        <span>{{ $contributor['name'] }}</span>
                                        <span class="badge {{ $contributor['type'] === 'Supplier' ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info-emphasis' }} rounded-pill" style="font-size: 0.65rem;">
                                            {{ $contributor['type'] }}
                                        </span>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.65rem;">
                                            {{ $contributor['batches_count'] }} {{ $contributor['batches_count'] === 1 ? 'Batch' : 'Batches' }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mt-0.5" style="font-size: 0.74rem;">
                                        {{ $contributor['subtext'] }}
                                        @if(!empty($contributor['recorded_by']))
                                            · <span class="text-dark fw-medium">Received by: {{ implode(', ', $contributor['recorded_by']) }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="text-end">
                                    <div class="fw-extrabold text-success" style="font-size: 0.95rem;">
                                        {{ number_format($contributor['share_percentage'], 1) }}%
                                        <span class="small fw-normal text-muted" style="font-size: 0.72rem;">of supply</span>
                                    </div>
                                    <div class="small fw-semibold text-dark" style="font-size: 0.75rem;">
                                        Buy Price:
                                        @if(abs($contributor['min_buy_price'] - $contributor['max_buy_price']) < 0.01)
                                            <span class="text-primary fw-bold">{{ $currency }} {{ number_format($contributor['latest_buy_price'], 2) }}</span>
                                        @else
                                            <span class="text-primary fw-bold">{{ $currency }} {{ number_format($contributor['min_buy_price'], 2) }} – {{ number_format($contributor['max_buy_price'], 2) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="progress mb-2" style="height: 6px; border-radius: 999px;">
                                <div class="progress-bar bg-success" style="width: {{ min(100, max(2, $contributor['share_percentage'])) }}%; border-radius: 999px;"></div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small mb-2" style="font-size: 0.74rem;">
                                <div>
                                    <span class="text-muted">Supplied:</span>
                                    <strong class="text-dark">{{ format_quantity($contributor['supplied_qty']) }} {{ $unitLabel }}</strong>
                                    <span class="text-muted mx-1">·</span>
                                    <span class="text-muted">Sold/Used:</span>
                                    <strong class="text-danger">{{ format_quantity($contributor['sold_qty']) }} {{ $unitLabel }}</strong>
                                    <span class="text-muted mx-1">·</span>
                                    <span class="text-muted">Remaining:</span>
                                    <strong class="text-success">{{ format_quantity($contributor['remaining_qty']) }} {{ $unitLabel }}</strong>
                                </div>
                                <div class="text-muted">
                                    Supply Value: <strong class="text-dark">{{ $currency }} {{ number_format($contributor['total_cost'], 2) }}</strong>
                                </div>
                            </div>

                            <!-- Individual Batches from this Contributor -->
                            <div class="d-flex flex-wrap gap-1.5 pt-1">
                                @foreach(array_slice($contributor['batches'], 0, 6) as $bItem)
                                    @if(!empty($bItem['purchase_id']))
                                        <a href="{{ route('tenant.purchases.show', $bItem['purchase_id']) }}"
                                           class="badge bg-white text-dark border text-decoration-none d-inline-flex align-items-center gap-1 px-2 py-1"
                                           style="font-size: 0.68rem; font-weight: 600;"
                                           title="Date: {{ $bItem['date'] }} | Supplied: {{ format_quantity($bItem['quantity']) }} {{ $unitLabel }} | Remaining: {{ format_quantity($bItem['remaining_qty']) }} {{ $unitLabel }}">
                                            <i class="bi bi-box-seam text-primary"></i>
                                            <span>{{ $bItem['batch_no'] }}</span>
                                            <span class="text-muted">({{ $bItem['date'] }})</span>
                                            <span class="text-primary fw-bold">@ {{ $currency }} {{ number_format($bItem['buy_price'], 0) }}</span>
                                            <span class="badge {{ $bItem['remaining_qty'] > 0 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill ms-1" style="font-size: 0.6rem;">
                                                Rem: {{ format_quantity($bItem['remaining_qty']) }}
                                            </span>
                                        </a>
                                    @else
                                        <span class="badge bg-white text-dark border d-inline-flex align-items-center gap-1 px-2 py-1" style="font-size: 0.68rem; font-weight: 600;">
                                            <i class="bi bi-box-seam text-primary"></i>
                                            <span>{{ $bItem['batch_no'] }}</span>
                                            <span class="text-muted">({{ $bItem['date'] }})</span>
                                            <span class="text-primary fw-bold">@ {{ $currency }} {{ number_format($bItem['buy_price'], 0) }}</span>
                                        </span>
                                    @endif
                                @endforeach
                                @if(count($contributor['batches']) > 6)
                                    <span class="badge bg-light text-muted border px-2 py-1" style="font-size: 0.68rem;">
                                        +{{ count($contributor['batches']) - 6 }} more batches
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-4 text-muted small my-auto">
                    <i class="bi bi-inbox fs-2 opacity-25 d-block mb-2"></i>
                    Hakuna taarifa za manunuzi (batches/suppliers) zilizopatikana kwa bidhaa hii.
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Movement Logs Card -->
<div class="history-card">
    <div class="history-section-heading">
        <div>
            <h5 class="fw-bold mb-1">Stock movement history</h5>
            <div class="small text-muted">See how each transaction changed the available stock, which batch & buying price was used, and who sold or recorded it.</div>
            <div class="small text-muted mt-1">@include('tenant.inventory.partials.unit-note')</div>
        </div>
        <span class="badge rounded-pill bg-light text-secondary border">
            {{ number_format($movements->total()) }} records
        </span>
    </div>
    <div class="p-4 border-bottom">
        <form method="GET" action="{{ route('tenant.inventory.history', $product->id) }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-building me-1"></i>{{ __('messages.branch') }}</label>
                <select name="branch_id" class="form-select form-select-sm border-secondary-subtle">
                    <option value="">{{ __('messages.all_branches') }}</option>
                    @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string)$branchId === (string)$b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i>{{ __('messages.from_date') ?? 'Kuanzia Tarehe' }}</label>
                <input type="date" name="start_date" class="form-control form-control-sm border-secondary-subtle" value="{{ $startDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-event me-1"></i>{{ __('messages.to_date') ?? 'Hadi Tarehe' }}</label>
                <input type="date" name="end_date" class="form-control form-control-sm border-secondary-subtle" value="{{ $endDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-funnel me-1"></i>{{ __('messages.movement_type') ?? 'Aina ya Mzigo' }}</label>
                <select name="type" class="form-select form-select-sm border-secondary-subtle">
                    <option value="">{{ __('messages.all') }}</option>
                    <option value="in" {{ $type === 'in' ? 'selected' : '' }}>{{ __('messages.stock_in') ?? 'Mzigo Ulioingia (+)' }}</option>
                    <option value="out" {{ $type === 'out' ? 'selected' : '' }}>{{ __('messages.stock_out') ?? 'Mzigo Uliotoka (-)' }}</option>
                    <option value="purchase" {{ $type === 'purchase' ? 'selected' : '' }}>Purchase (Manunuzi)</option>
                    <option value="sale" {{ $type === 'sale' ? 'selected' : '' }}>Sale (Mauzo)</option>
                    <option value="adjustment_add" {{ $type === 'adjustment_add' ? 'selected' : '' }}>Adjustment Add</option>
                    <option value="internal_use" @selected($type === 'internal_use')>{{ __('messages.expense_from_stock') }}</option>
                    <option value="adjustment_reduce" {{ $type === 'adjustment_reduce' ? 'selected' : '' }}>Adjustment Reduce</option>
                    <option value="transfer_in" {{ $type === 'transfer_in' ? 'selected' : '' }}>Transfer In</option>
                    <option value="transfer_out" {{ $type === 'transfer_out' ? 'selected' : '' }}>Transfer Out</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-center gap-2">
                <button type="submit" class="btn btn-sm btn-primary d-flex align-items-center gap-1.5 px-3 py-1.5 fw-semibold" style="border-radius: 6px; background-color: #1264f4; border-color: #1264f4;">
                    <i class="bi bi-filter"></i> {{ __('messages.filter') }}
                </button>
                <button type="submit" name="export" value="pdf" class="btn btn-sm btn-danger d-flex align-items-center gap-1.5 px-3 py-1.5 fw-semibold" style="border-radius: 6px;">
                    <i class="bi bi-file-earmark-pdf-fill"></i> {{ __('messages.export_pdf') ?? 'Export PDF' }}
                </button>
                @if($startDate || $endDate || $type || $branchId)
                <a href="{{ route('tenant.inventory.history', $product->id) }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1.5 px-2.5 py-1.5 fw-semibold border-secondary-subtle" title="{{ __('messages.clear_filters') }}" style="border-radius: 6px;">
                    <i class="bi bi-x-circle"></i>
                </a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 history-table">
            <thead class="text-uppercase">
                <tr>
                    <th class="ps-4">Date & Time</th>
                    <th>Movement</th>
                    <th class="text-center">Change</th>
                    <th class="text-center">Stock balance</th>
                    <th>Branch</th>
                    <th>Reference / Details</th>
                    <th>Batch & Buying Price</th>
                    <th class="pe-4">Sold / Recorded By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $movement)
                @php
                $isPositive = in_array($movement->type, ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'sale_return', 'add', 'transfer_in', 'transfer_cancel']);
                $typeClass = $isPositive ? 'purchase' : 'sale';
                if ($movement->type === 'opening_stock') $typeClass = 'opening';
                if (str_contains($movement->type, 'adjustment')) $typeClass = 'adjustment';
                if (str_contains($movement->type, 'return')) $typeClass = 'return';
                if ($movement->type === 'transfer_in' || $movement->type === 'transfer_cancel') $typeClass = 'transfer-in';
                if ($movement->type === 'transfer_out') $typeClass = 'transfer-out';
                
                $typeLabel = $movement->type === 'internal_use' ? __('messages.expense_from_stock') : str_replace('_', ' ', ucfirst($movement->type));

                // 1. Resolve Actor (Who sold / Who recorded)
                $actorUser = null;
                $actorRoleBadge = null;
                $isSaleMovement = $movement->type === 'sale' || ($movement->reference instanceof \App\Models\Sale && !$isPositive);

                if ($movement->reference instanceof \App\Models\Sale) {
                    $actorUser = $movement->reference->creator ?? $movement->creator;
                } elseif ($movement->reference instanceof \App\Models\Purchase) {
                    $actorUser = $movement->creator ?? $movement->reference->creator;
                } elseif ($movement->reference instanceof \App\Models\SaleReturn) {
                    $actorUser = $movement->creator ?? $movement->reference->returnedBy ?? $movement->reference->sale?->creator;
                } else {
                    $actorUser = $movement->creator;
                }

                $actorName = $actorUser?->name ?: (trim(($actorUser?->first_name ?? '') . ' ' . ($actorUser?->last_name ?? '')) ?: 'System');
                $actorRole = $actorUser?->role ? ucwords(str_replace('_', ' ', $actorUser->role)) : null;

                // 2. Resolve Batch(es) & Buying Price for this movement
                $resolvedBatches = [];
                $saleLineItem = null;

                if ($movement->reference instanceof \App\Models\Sale) {
                    $saleLineItem = ($movement->reference->items ?? collect())->firstWhere('product_id', $product->id)
                        ?? ($movement->reference->items ?? collect())->first();
                }

                if ($movement->relationLoaded('allocations') && $movement->allocations->isNotEmpty()) {
                    foreach ($movement->allocations as $alloc) {
                        $pi = $alloc->purchaseItem;
                        $pur = $pi?->purchase;
                        $resolvedBatches[] = [
                            'purchase_id' => $pur?->id ?? $pi?->purchase_id,
                            'batch_no' => $pur?->purchase_no ?? ($pi ? 'Batch #' . $pi->id : 'Batch #' . $alloc->purchase_item_id),
                            'batch_date' => $pur?->purchase_date ? \Illuminate\Support\Carbon::parse($pur->purchase_date)->format('d M Y') : optional($pi?->created_at)->format('d M Y'),
                            'buy_price' => (float) ($alloc->unit_cost ?: ($pi?->effective_buy_price ?? $pi?->buy_price ?? $movement->unit_cost ?? 0)),
                            'quantity' => (float) $alloc->quantity,
                            'supplier_name' => $pur?->supplier?->name ?? ($pur?->creator?->name ? 'Direct (' . $pur->creator->name . ')' : null),
                        ];
                    }
                } elseif ($saleLineItem && $saleLineItem->relationLoaded('allocations') && $saleLineItem->allocations->isNotEmpty()) {
                    foreach ($saleLineItem->allocations as $alloc) {
                        $pi = $alloc->purchaseItem;
                        $pur = $pi?->purchase;
                        $resolvedBatches[] = [
                            'purchase_id' => $pur?->id ?? $pi?->purchase_id,
                            'batch_no' => $pur?->purchase_no ?? ($pi ? 'Batch #' . $pi->id : 'Batch #' . $alloc->purchase_item_id),
                            'batch_date' => $pur?->purchase_date ? \Illuminate\Support\Carbon::parse($pur->purchase_date)->format('d M Y') : optional($pi?->created_at)->format('d M Y'),
                            'buy_price' => (float) ($alloc->unit_cost ?: ($pi?->effective_buy_price ?? $pi?->buy_price ?? $movement->unit_cost ?? 0)),
                            'quantity' => (float) $alloc->quantity,
                            'supplier_name' => $pur?->supplier?->name ?? ($pur?->creator?->name ? 'Direct (' . $pur->creator->name . ')' : null),
                        ];
                    }
                } elseif ($movement->reference instanceof \App\Models\Purchase) {
                    $pi = ($movement->reference->items ?? collect())->firstWhere('product_id', $product->id)
                        ?? $batches->firstWhere('purchase_id', $movement->reference_id);
                    $buyPrice = (float) ($pi?->effective_buy_price ?? $pi?->buy_price ?? $movement->unit_cost ?? $product->buy_price ?? 0);
                    $resolvedBatches[] = [
                        'purchase_id' => $movement->reference_id,
                        'batch_no' => $movement->reference->purchase_no ?? ('Purchase #' . $movement->reference_id),
                        'batch_date' => $movement->reference->purchase_date ? \Illuminate\Support\Carbon::parse($movement->reference->purchase_date)->format('d M Y') : null,
                        'buy_price' => $buyPrice,
                        'quantity' => (float) $movement->quantity,
                        'supplier_name' => $movement->reference->supplier?->name ?? ($movement->reference->creator?->name ? 'Direct (' . $movement->reference->creator->name . ')' : null),
                    ];
                } elseif ($movement->reference instanceof \App\Models\SaleReturn) {
                    $retItems = ($movement->reference->items ?? collect());
                    foreach ($retItems as $rItem) {
                        $pi = $rItem->purchaseItem;
                        if ($pi && (int) $pi->product_id === (int) $product->id) {
                            $pur = $pi->purchase;
                            $resolvedBatches[] = [
                                'purchase_id' => $pur?->id ?? $pi->purchase_id,
                                'batch_no' => $pur?->purchase_no ?? ('Batch #' . $pi->id),
                                'batch_date' => $pur?->purchase_date ? \Illuminate\Support\Carbon::parse($pur->purchase_date)->format('d M Y') : null,
                                'buy_price' => (float) ($rItem->unit_cost ?: ($pi->effective_buy_price ?? $pi->buy_price ?? $movement->unit_cost ?? 0)),
                                'quantity' => (float) $rItem->quantity,
                                'supplier_name' => $pur?->supplier?->name,
                            ];
                        }
                    }
                }

                // Fallback for historical sales/movements where explicit allocation row wasn't stored
                if (empty($resolvedBatches)) {
                    $fallbackBuyPrice = (float) ($movement->unit_cost ?: ($saleLineItem?->cost_price ?? $product->buy_price ?? 0));
                    $matchedBatch = null;

                    if ($batches->isNotEmpty()) {
                        $matchedBatch = $batches->first(function ($b) use ($fallbackBuyPrice, $movement) {
                            $bPrice = (float) ($b->stock_buy_price ?? $b->buy_price);
                            $invPrice = (float) $b->buy_price;
                            $priceMatch = $fallbackBuyPrice > 0 && (abs($bPrice - $fallbackBuyPrice) < 0.01 || abs($invPrice - $fallbackBuyPrice) < 0.01);
                            $timeMatch = !$b->created_at || !$movement->created_at || $b->created_at->lte($movement->created_at);
                            return $priceMatch && $timeMatch;
                        }) ?? $batches->first(function ($b) use ($fallbackBuyPrice) {
                            $bPrice = (float) ($b->stock_buy_price ?? $b->buy_price);
                            $invPrice = (float) $b->buy_price;
                            return $fallbackBuyPrice > 0 && (abs($bPrice - $fallbackBuyPrice) < 0.01 || abs($invPrice - $fallbackBuyPrice) < 0.01);
                        }) ?? $batches->first(function ($b) use ($movement) {
                            return !$b->created_at || !$movement->created_at || $b->created_at->lte($movement->created_at);
                        }) ?? $batches->first();
                    }

                    if ($matchedBatch) {
                        $pur = $matchedBatch->purchase;
                        $resolvedBatches[] = [
                            'purchase_id' => $pur?->id ?? $matchedBatch->purchase_id,
                            'batch_no' => $pur?->purchase_no ?? ('Batch #' . $matchedBatch->id),
                            'batch_date' => $pur?->purchase_date ? \Illuminate\Support\Carbon::parse($pur->purchase_date)->format('d M Y') : optional($matchedBatch->created_at)->format('d M Y'),
                            'buy_price' => $fallbackBuyPrice > 0 ? $fallbackBuyPrice : (float) ($matchedBatch->stock_buy_price ?? $matchedBatch->buy_price),
                            'quantity' => (float) $movement->quantity,
                            'supplier_name' => $pur?->supplier?->name ?? ($pur?->creator?->name ? 'Direct (' . $pur->creator->name . ')' : null),
                        ];
                    } elseif ($fallbackBuyPrice > 0 || $isSaleMovement) {
                        $resolvedBatches[] = [
                            'purchase_id' => null,
                            'batch_no' => $movement->type === 'opening_stock' ? 'Opening Stock' : 'Initial / Default Stock',
                            'batch_date' => null,
                            'buy_price' => $fallbackBuyPrice,
                            'quantity' => (float) $movement->quantity,
                            'supplier_name' => null,
                        ];
                    }
                }
                @endphp
                <tr>
                    <td class="ps-4">
                        <div class="small fw-semibold text-dark">{{ $movement->created_at->format('d M Y') }}</div>
                        <div class="small text-muted"><i class="bi bi-clock me-1"></i>{{ $movement->created_at->format('H:i') }}</div>
                    </td>
                    <td>
                        <span class="status-badge-{{ $typeClass }}">
                            <i class="bi {{ $isPositive ? 'bi-plus-circle' : 'bi-dash-circle' }} me-1"></i>{{ $typeLabel }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="fw-bold text-{{ $isPositive ? 'success' : 'danger' }}" style="font-size: 0.95rem;">
                            @include('tenant.inventory.partials.quantity', ['quantity' => $movement->quantity, 'prefix' => $isPositive ? '+' : '-'])
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="history-balance-flow">
                            <span class="history-balance-value">
                                <small>Before</small>
                                <strong>@include('tenant.inventory.partials.quantity', ['quantity' => $movement->before_quantity])</strong>
                            </span>
                            <i class="bi bi-arrow-right text-muted small"></i>
                            <span class="history-balance-value after">
                                <small>After</small>
                                <strong>@include('tenant.inventory.partials.quantity', ['quantity' => $movement->after_quantity])</strong>
                            </span>
                        </div>
                    </td>
                    <td>
                        <span class="small text-dark"><i class="bi bi-building me-1 text-muted"></i>{{ $movement->branch->name ?? '-' }}</span>
                    </td>
                    <td>
                        @if($movement->reference instanceof \App\Models\Purchase)
                            <a href="{{ route('tenant.purchases.show', $movement->reference_id) }}" class="small fw-semibold text-primary text-decoration-none">
                                <i class="bi bi-box-seam me-1"></i>{{ $movement->reference->purchase_no ?? ('Purchase #' . $movement->reference_id) }}
                            </a>
                            @if($movement->note)
                                <div class="small text-muted mt-0.5" style="font-size: 0.72rem;">{{ $movement->note }}</div>
                            @endif
                        @elseif($movement->reference instanceof \App\Models\Sale)
                            <a href="{{ route('tenant.sales.show', $movement->reference->id) }}" class="small fw-bold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                <i class="bi {{ $movement->type === 'sale_return' ? 'bi-arrow-return-left' : 'bi-receipt' }}"></i>
                                {{ $movement->type === 'sale_return' ? 'Return · Sale' : 'Sale' }} {{ $movement->reference->sale_no }}
                            </a>
                            @if($saleLineItem)
                                <div class="small text-dark mt-0.5" style="font-size: 0.73rem;">
                                    Sell Price: <strong>{{ $currency }} {{ number_format((float) $saleLineItem->price, 2) }}</strong> / {{ $unitLabel }}
                                </div>
                            @endif
                            @if($movement->reference->customer)
                                <div class="small text-muted" style="font-size: 0.71rem;">
                                    <i class="bi bi-person me-1"></i>Customer: {{ $movement->reference->customer->name }}
                                </div>
                            @endif
                        @elseif($movement->reference instanceof \App\Models\SaleReturn)
                            @if($movement->reference->sale)
                                <a href="{{ route('tenant.sales.show', $movement->reference->sale->id) }}" class="small fw-semibold text-primary text-decoration-none d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-arrow-return-left"></i>
                                    Return {{ $movement->reference->return_no }}
                                </a>
                                <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                    Sale {{ $movement->reference->sale->sale_no }}
                                    @if($movement->reference->reason)
                                        · {{ ucwords(str_replace('_', ' ', $movement->reference->reason)) }}
                                    @endif
                                </div>
                            @else
                                <span class="small text-muted">{{ $movement->reference->return_no }} · Sale unavailable</span>
                            @endif
                        @else
                            <span class="small text-muted">{{ $movement->note ?? '-' }}</span>
                        @endif
                    </td>
                    <td>
                        @if(!empty($resolvedBatches))
                            <div class="d-flex flex-column gap-1">
                                @foreach($resolvedBatches as $rb)
                                    <div class="p-1.5 rounded-2 border bg-light-subtle" style="font-size: 0.74rem; line-height: 1.3;">
                                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                            @if(!empty($rb['purchase_id']))
                                                <a href="{{ route('tenant.purchases.show', $rb['purchase_id']) }}" class="fw-bold text-primary text-decoration-none">
                                                    <i class="bi bi-layers me-1"></i>{{ $rb['batch_no'] }}
                                                </a>
                                            @else
                                                <span class="fw-semibold text-dark">
                                                    <i class="bi bi-layers me-1 text-muted"></i>{{ $rb['batch_no'] }}
                                                </span>
                                            @endif
                                            @if(count($resolvedBatches) > 1)
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.62rem;">
                                                    {{ format_quantity($rb['quantity']) }} {{ $unitLabel }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-dark mt-0.5">
                                            <span class="text-muted">Buy Price:</span>
                                            <strong class="text-success">{{ $currency }} {{ number_format((float) $rb['buy_price'], 2) }}</strong>
                                            <span class="text-muted">/ {{ $unitLabel }}</span>
                                        </div>
                                        @if(!empty($rb['supplier_name']))
                                            <div class="text-muted" style="font-size: 0.69rem;">
                                                <i class="bi bi-truck me-1"></i>Supplier: <span class="fw-medium text-dark">{{ $rb['supplier_name'] }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <span class="small text-muted">-</span>
                        @endif
                    </td>
                    <td class="pe-4">
                        <div class="d-flex flex-column">
                            @if($isSaleMovement)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 mb-1 align-self-start" style="font-size: 0.63rem;">
                                    <i class="bi bi-bag-check-fill me-1"></i>SOLD BY
                                </span>
                            @endif
                            <span class="small fw-semibold text-dark d-flex align-items-center gap-1">
                                <i class="bi bi-person-circle text-primary"></i>
                                <span>{{ $actorName }}</span>
                            </span>
                            @if($actorRole)
                                <span class="text-muted" style="font-size: 0.7rem; padding-left: 1.1rem;">{{ $actorRole }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted small">
                        <i class="bi bi-clock-history fs-1 opacity-25 d-block mb-3"></i>
                        No stock movements found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($movements->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $movements->firstItem() }} to {{ $movements->lastItem() }} of {{ $movements->total() }} entries
        </div>
        <div>
            {{ $movements->appends(request()->query())->links() }}
        </div>
    </div>
    @endif
</div>

@endsection
