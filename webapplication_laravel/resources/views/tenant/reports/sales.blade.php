@extends('layouts.business')

@section('title', __('messages.sales_report') . ' | ' . config('app.name', 'StockFlowKP'))

@section('content')
@php
    $profitShareEnabled = (bool) business_setting('profit_share_enabled', 0);
    $profitSharePercentage = (float) business_setting('profit_share_percentage', 0);
@endphp
<style>
    .sales-report-page {
        width: 100%;
        max-width: none;
    }
    .report-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .metric-card {
        min-height: 92px;
        transition: border-color .18s ease, box-shadow .18s ease;
    }
    .metric-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
    }
    .stat-badge-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .metric-label {
        color: #64748b;
        display: block;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        line-height: 1.2;
        text-transform: uppercase;
    }
    .metric-value {
        color: #0f172a;
        font-size: clamp(1rem, 1.2vw, 1.35rem);
        font-weight: 850;
        letter-spacing: -0.02em;
        line-height: 1.1;
        margin: 0;
        white-space: nowrap;
    }
    .mini-stat {
        border-left: 1px solid #e2e8f0;
        min-width: 140px;
        padding: .25rem .9rem;
    }
    .mini-stat:first-child {
        border-left: 0;
        padding-left: 0;
    }
    .filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .sales-table {
        font-size: .82rem;
    }
    .sales-table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .035em;
        padding-bottom: .75rem;
        padding-top: .75rem;
        text-transform: uppercase;
    }
    .sales-table tbody td {
        border-bottom: 1px solid #eef2f7;
        padding-bottom: .8rem;
        padding-top: .8rem;
    }
    .sales-table tbody tr:hover {
        background: #f8fafc;
    }
    .date-group-row td {
        background: #f1f5f9 !important;
        border-bottom: 1px solid #dbe4ef !important;
        color: #334155;
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .02em;
        padding: .65rem .75rem !important;
    }
    .date-group-meta {
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: 0;
    }
    .sale-link {
        color: #1264f4;
        font-weight: 800;
        text-decoration: none;
    }
    .sale-link:hover {
        text-decoration: underline;
    }
    .badge-status-paid { background-color: #dcfce7; color: #15803d; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-partial { background-color: #fef3c7; color: #b45309; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-unpaid { background-color: #fee2e2; color: #ef3340; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-completed { background-color: #edf4ff; color: #1264f4; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-cancelled { background-color: #f3f4f6; color: #6b7280; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .report-card,
    html[data-bs-theme="dark"] .filter-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .metric-value { color: #f8fafc !important; }
    html[data-bs-theme="dark"] .mini-stat { border-left-color: #1e293b !important; }
    html[data-bs-theme="dark"] .text-dark { color: #ffffff !important; }
    html[data-bs-theme="dark"] .text-muted { color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .table { color: #cbd5e1 !important; --bs-table-hover-bg: #0f1a36 !important; }
    html[data-bs-theme="dark"] .table thead th { background-color: #0e172e !important; color: #94a3b8 !important; border-bottom-color: #1e293b !important; }
    html[data-bs-theme="dark"] .table tbody tr td { border-bottom-color: #1e293b !important; }
    html[data-bs-theme="dark"] .date-group-row td { background: #111c34 !important; border-bottom-color: #1e293b !important; color: #e2e8f0 !important; }
    html[data-bs-theme="dark"] .date-group-meta { color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .table tfoot tr td { background-color: #0e172e !important; border-top-color: #1e293b !important; }
    html[data-bs-theme="dark"] .bg-light { background-color: #0e172e !important; }
    html[data-bs-theme="dark"] .form-control, html[data-bs-theme="dark"] .form-select { background-color: #0e172e !important; border-color: #1e293b !important; color: #ffffff !important; }

    /* Print Styles */
    @media print {
        body { background-color: #fff !important; color: #000 !important; }
        .sidebar, .navbar, .topbar, .app-sidebar, .app-header, .main-header, footer { display: none !important; }
        .app-main, .container-fluid, .main-content { padding: 0 !important; margin: 0 !important; width: 100% !important; max-width: 100% !important; }
        .filter-card, .no-print { display: none !important; }
        .report-card { box-shadow: none !important; border: 1px solid #ddd !important; break-inside: avoid; }
        .table th:last-child, .table td:last-child { display: none !important; } /* Hide action column */
        .stat-badge-icon, .badge-status-paid, .badge-status-partial, .badge-status-unpaid, .badge-status-completed, .badge-status-cancelled { 
            print-color-adjust: exact !important; 
            -webkit-print-color-adjust: exact !important; 
        }
    }
    @media (max-width: 767.98px) {
        .mini-stat {
            border-left: 0;
            border-top: 1px solid #e2e8f0;
            padding: .75rem 0 0;
            width: 100%;
        }
    }
</style>

@php
    $currency = business_setting('currency', 'Tsh');
    $hasActiveAdvancedFilters = !empty($filters['created_by']) || !empty($filters['customer_id']) || (!empty($filters['payment_status']) && $filters['payment_status'] !== 'all') || (!empty($filters['sale_status']) && $filters['sale_status'] !== 'all') || (!empty($filters['tax_status']) && $filters['tax_status'] !== 'all');
    $totalProfit = $summary['item_gross_profit'] ?? 0;
    $profitShareAmount = $profitShareEnabled && $totalProfit > 0 ? ($totalProfit * $profitSharePercentage / 100) : 0;
    $remainingProfit = $totalProfit - $profitShareAmount;
    $averageSale = ($summary['transactions_count'] ?? 0) > 0 ? ($summary['gross_sales'] ?? 0) / $summary['transactions_count'] : 0;
    $paidShare = ($summary['gross_sales'] ?? 0) > 0 ? ($summary['amount_paid'] ?? 0) / $summary['gross_sales'] * 100 : 0;
    $summaryCards = [
        [
            'label' => __('messages.net_sales'),
            'value' => $summary['net_sales'] ?? 0,
            'icon' => 'bi-graph-up-arrow',
            'tone' => '#059669',
            'bg' => '#e8faf5',
        ],
        [
            'label' => __('messages.gross_sales'),
            'value' => $summary['gross_sales'] ?? 0,
            'icon' => 'bi-cash-stack',
            'tone' => '#1264f4',
            'bg' => '#edf4ff',
        ],
        [
            'label' => __('messages.gross_profit'),
            'value' => $totalProfit,
            'icon' => 'bi-pie-chart',
            'tone' => $totalProfit < 0 ? '#dc3545' : '#7c3aed',
            'bg' => '#f5f3ff',
        ],
        [
            'label' => __('messages.outstanding_due'),
            'value' => $summary['outstanding_balance'] ?? 0,
            'icon' => 'bi-exclamation-triangle',
            'tone' => '#ef3340',
            'bg' => '#fef2f2',
        ],
    ];
    $supportingStats = [
        __('messages.net_profit') => $profitSummary['net_profit'] ?? 0,
        __('messages.expenses') => $profitSummary['expenses'] ?? 0,
        __('messages.stock_adjustment_losses') => $profitSummary['adjustment_losses'] ?? 0,
        __('messages.paid_amount') => $summary['amount_paid'] ?? 0,
        __('messages.discount') => $summary['discounts'] ?? 0,
        __('messages.tax') => $summary['tax_collected'] ?? 0,
        __('messages.additional_charges') => $summary['additional_charges'] ?? 0,
    ];
    $salesCollection = method_exists($sales, 'getCollection') ? $sales->getCollection() : collect($sales);
    $salesByDate = $salesCollection->groupBy(function ($sale) {
        return \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d');
    });
    $rowNumber = method_exists($sales, 'currentPage') ? (($sales->currentPage() - 1) * $sales->perPage()) : 0;
@endphp

<div class="container-fluid sales-report-page px-0 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-extrabold text-dark mb-1" style="letter-spacing: -0.5px;">{{ __('messages.sales_report') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.sales_report_subtitle') }}</p>
            <small class="text-muted">{{ __('messages.returned_sales_excluded') }}</small>
            <div class="mt-2">
                <span class="badge bg-light text-dark border px-2 py-1">
                    <i class="bi bi-calendar3 me-1 text-primary"></i>
                    {{ __('messages.report_period') }}: {{ $periodLabel }}
                </span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 no-print">
            <a href="{{ route('tenant.reports.sales.export-pdf', request()->all()) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold bg-white" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i> {{ __('messages.export_pdf') }}
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold bg-white" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> {{ __('messages.print_report') }}
            </button>
        </div>
    </div>

    <!-- 1. SUMMARY CARDS -->
    <div class="row g-3 mb-3">
        @foreach($summaryCards as $card)
            <div class="col-6 col-xl-3">
                <div class="report-card metric-card p-3 d-flex align-items-center gap-3">
                    <div class="stat-badge-icon" style="background-color: {{ $card['bg'] }}; color: {{ $card['tone'] }};">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <span class="metric-label">{{ $card['label'] }}</span>
                        <h4 class="metric-value" style="color: {{ $card['tone'] }};">{{ $currency }} {{ number_format($card['value'], 2) }}</h4>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="report-card px-3 py-2 mb-4 d-flex align-items-center flex-wrap gap-2">
        @foreach($supportingStats as $label => $value)
            <div class="mini-stat">
                <span class="metric-label">{{ $label }}</span>
                <strong class="text-dark">{{ $currency }} {{ number_format($value, 2) }}</strong>
            </div>
        @endforeach
        @if($profitShareEnabled)
            <div class="mini-stat">
                <span class="metric-label">{{ __('messages.profit_share_section') ?? 'Profit share' }} {{ number_format($profitSharePercentage, 1) }}%</span>
                <strong style="color:#9333ea;">{{ $currency }} {{ number_format($profitShareAmount, 2) }}</strong>
            </div>
            <div class="mini-stat">
                <span class="metric-label">{{ __('messages.remaining_profit') ?? 'Remaining profit' }}</span>
                <strong class="{{ $remainingProfit < 0 ? 'text-danger' : 'text-primary' }}">{{ $currency }} {{ number_format($remainingProfit, 2) }}</strong>
            </div>
        @endif
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="report-card p-3 h-100"><span class="metric-label">{{ __('messages.average_sale') }}</span><strong class="text-dark">{{ $currency }} {{ number_format($averageSale, 2) }}</strong></div></div>
        <div class="col-6 col-xl-3"><div class="report-card p-3 h-100"><span class="metric-label">{{ __('messages.paid_share_of_sales') }}</span><strong class="text-dark">{{ number_format($paidShare, 1) }}%</strong></div></div>
        <div class="col-6 col-xl-3"><div class="report-card p-3 h-100"><span class="metric-label">{{ __('messages.best_product_by_revenue') }}</span><strong class="text-dark d-block text-truncate" title="{{ $bestProduct->product_name ?? '' }}">{{ $bestProduct->product_name ?? __('messages.no_sales_yet') }}</strong><small class="text-muted">{{ $bestProduct ? $currency . ' ' . number_format((float) $bestProduct->total_revenue, 2) : '' }}</small></div></div>
        <div class="col-6 col-xl-3"><div class="report-card p-3 h-100"><span class="metric-label">{{ __('messages.top_salesperson') }}</span><strong class="text-dark d-block text-truncate" title="{{ $bestSeller->seller_name ?? '' }}">{{ $bestSeller->seller_name ?? __('messages.no_seller_yet') }}</strong><small class="text-muted">{{ $bestSeller ? $currency . ' ' . number_format((float) $bestSeller->net_sales, 2) : '' }}</small></div></div>
    </div>

    <!-- 2. REPORT FILTERS BAR -->
    <div class="filter-card p-3 p-lg-4 mb-4">
        <form method="GET" action="{{ route('tenant.reports.sales') }}" id="salesFilterForm">
            <div class="row g-3 align-items-end">
                <!-- Search Input -->
                <div class="col-md-4 col-lg-3">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-search me-1 text-primary"></i> {{ __('messages.search') }}</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Sale #, customer, product..." value="{{ $filters['search'] ?? '' }}">
                </div>

                <!-- Date Range Select -->
                <div class="col-md-3 col-lg-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-calendar3 me-1 text-primary"></i> {{ __('messages.date_period') }}</label>
                    <select name="date_range" id="date_range_select" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                        <option value="today" {{ ($filters['date_range'] ?? '') == 'today' ? 'selected' : '' }}> {{ __('messages.today') }}</option>
                        <option value="yesterday" {{ ($filters['date_range'] ?? '') == 'yesterday' ? 'selected' : '' }}> {{ __('messages.yesterday') }}</option>
                        <option value="this_week" {{ ($filters['date_range'] ?? '') == 'this_week' ? 'selected' : '' }}> {{ __('messages.this_week') }}</option>
                        <option value="this_month" {{ ($filters['date_range'] ?? 'this_month') == 'this_month' ? 'selected' : '' }}> {{ __('messages.this_month') }}</option>
                        <option value="last_month" {{ ($filters['date_range'] ?? '') == 'last_month' ? 'selected' : '' }}> {{ __('messages.last_month') }}</option>
                        <option value="custom" {{ ($filters['date_range'] ?? '') == 'custom' ? 'selected' : '' }}> {{ __('messages.custom_range') }}</option>
                    </select>
                </div>

                <!-- Custom Dates -->
                <div class="col-md-2 custom-date-group {{ ($filters['date_range'] ?? '') == 'custom' ? '' : 'd-none' }}">
                    <label class="form-label fw-bold text-dark small mb-1">{{ __('messages.from_date') }}</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $filters['from_date'] ?? '' }}">
                </div>
                <div class="col-md-2 custom-date-group {{ ($filters['date_range'] ?? '') == 'custom' ? '' : 'd-none' }}">
                    <label class="form-label fw-bold text-dark small mb-1">{{ __('messages.to_date') }}</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $filters['to_date'] ?? '' }}">
                </div>

                <!-- Branch Filter -->
                <div class="col-md-3 col-lg-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-geo-alt me-1 text-primary"></i>  {{ __('messages.branch') }}</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="col-md-4 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                        <i class="bi bi-funnel me-1"></i> {{ __('messages.filter') }}
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#advancedFiltersCollapse" aria-expanded="{{ $hasActiveAdvancedFilters ? 'true' : 'false' }}">
                        <i class="bi bi-sliders me-1"></i> {{ __('messages.more') }}
                    </button>
                    <a href="{{ route('tenant.reports.sales') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>

            <!-- Advanced Filters -->
            <div class="collapse {{ $hasActiveAdvancedFilters ? 'show' : '' }} mt-3 pt-3 border-top" id="advancedFiltersCollapse">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-person-badge me-1 text-primary"></i> {{ __('messages.seller') }}</label>
                        <select name="created_by" class="form-select form-select-sm">
                            <option value="">All Sellers</option>
                            @foreach($sellers ?? [] as $seller)
                                <option value="{{ $seller->id }}" {{ ($filters['created_by'] ?? '') == $seller->id ? 'selected' : '' }}>{{ $seller->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-people me-1 text-primary"></i> {{ __('messages.customer') }}</label>
                        <select name="customer_id" class="form-select form-select-sm">
                            <option value="">All Customers</option>
                            @foreach($customers ?? [] as $cust)
                                <option value="{{ $cust->id }}" {{ ($filters['customer_id'] ?? '') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-wallet2 me-1 text-primary"></i> {{ __('messages.payment_status') }}</label>
                        <select name="payment_status" class="form-select form-select-sm">
                            <option value="all" {{ ($filters['payment_status'] ?? 'all') == 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="paid" {{ ($filters['payment_status'] ?? '') == 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="partial" {{ ($filters['payment_status'] ?? '') == 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="unpaid" {{ ($filters['payment_status'] ?? '') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-check2-circle me-1 text-primary"></i> {{ __('messages.sale_status') }}</label>
                        <select name="sale_status" class="form-select form-select-sm">
                            <option value="all" {{ ($filters['sale_status'] ?? 'all') == 'all' ? 'selected' : '' }}>All Sales</option>
                            <option value="completed" {{ ($filters['sale_status'] ?? '') == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ ($filters['sale_status'] ?? '') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-percent me-1 text-primary"></i> {{ __('messages.tax') }} Filter</label>
                        <select name="tax_status" class="form-select form-select-sm">
                            <option value="all" {{ ($filters['tax_status'] ?? 'all') == 'all' ? 'selected' : '' }}>All</option>
                            <option value="with_tax" {{ ($filters['tax_status'] ?? '') == 'with_tax' ? 'selected' : '' }}>With Tax</option>
                            <option value="without_tax" {{ ($filters['tax_status'] ?? '') == 'without_tax' ? 'selected' : '' }}>Without Tax</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- 3. SALES TRANSACTIONS LIST TABLE -->
    <div class="report-card p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-list-columns-reverse text-primary"></i>  {{ __('messages.sales_transactions') }}
            </h5>
            <small class="text-muted">{{ __('messages.showing_sales_count', [
                'from' => $sales->firstItem() ?? 0,
                'to' => $sales->lastItem() ?? 0,
                'total' => $sales->total()
            ]) }}</small>
        </div>

        <div class="table-responsive">
            <table class="table sales-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 40px;" class="text-center">#</th>
                        <th>{{ __('messages.sale_no') }}</th>
                        <th>{{ __('messages.customer') }}</th>
                        <th>{{ __('messages.branch') }} / {{ __('messages.seller') }}</th>
                        <th style="min-width: 180px;">{{ __('messages.products') }}</th>
                        <th class="text-end">{{ __('messages.gross_total') }}</th>
                        <th class="text-end">{{ __('messages.net_sales') }}</th>
                        @if($profitShareEnabled)
                            <th class="text-end">{{ __('messages.profit_loss') }}</th>
                            <th class="text-end">{{ __('messages.remaining_profit') ?? 'Remaining' }}</th>
                        @endif
                        <th class="text-end">{{ __('messages.paid_amount') }}</th>
                        <th class="text-end">{{ __('messages.outstanding_due') }}</th>
                        <th class="text-center">{{ __('messages.status') ?? 'Status' }}</th>
                        <th class="text-center">{{ __('messages.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesByDate as $dateKey => $dateSales)
                        @php
                            $dateGross = $dateSales->sum('total');
                            $dateTax = $dateSales->sum('tax');
                            $dateNet = $dateGross - $dateTax;
                            $datePaid = $dateSales->sum('paid_amount');
                            $groupDate = \Carbon\Carbon::parse($dateKey);
                        @endphp
                        <tr class="date-group-row">
                            <td colspan="{{ $profitShareEnabled ? 13 : 11 }}">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span><i class="bi bi-calendar3 me-2 text-primary"></i>@if($groupDate->isToday()){{ __('messages.today') }} · @elseif($groupDate->isYesterday()){{ __('messages.yesterday') }} · @endif{{ $groupDate->locale(app()->getLocale())->translatedFormat('l, d M Y') }}</span>
                                    <span class="date-group-meta">
                                        {{ $dateSales->count() }} {{ __('messages.sales_on_this_page') }} · Gross {{ $currency }} {{ number_format($dateGross, 2) }} · Net {{ $currency }} {{ number_format($dateNet, 2) }} · Paid {{ $currency }} {{ number_format($datePaid, 2) }}
                                    </span>
                                </div>
                            </td>
                        </tr>
                        @foreach($dateSales as $sale)
                        @php
                            $rowNumber++;
                            $grossTotal = (float) $sale->total;
                            $tax = (float) ($sale->tax ?? 0);
                            $discount = (float) ($sale->discount ?? 0);
                            $additionalCharges = (float) ($sale->additional_charges ?? 0);
                            $netSale = $grossTotal - $tax;
                            $paid = (float) $sale->paid_amount;
                            $due = (float) $sale->due_amount;
                            $rowTotalProfit = ($sale->items_sum_profit_amount ?? 0) - ($sale->discount ?? 0) + ($sale->additional_charges ?? 0);
                            $rowProfitShare = $profitShareEnabled && $rowTotalProfit > 0 ? ($rowTotalProfit * $profitSharePercentage / 100) : 0;
                            $rowRemainingProfit = $rowTotalProfit - $rowProfitShare;
                        @endphp
                        <tr>
                            <td class="text-center fw-bold text-muted small">
                                {{ $rowNumber }}
                            </td>
                            <td><a href="{{ route('tenant.sales.show', $sale->id) }}" class="sale-link">{{ $sale->sale_no }}</a></td>
                            <td>
                                <span class="fw-semibold text-dark d-block">{{ $sale->customer->name ?? 'Walk-in Customer' }}</span>
                                <small class="text-muted">{{ $sale->payment_method ?? 'cash' }}</small>
                            </td>
                            <td>
                                <span class="text-dark d-block">{{ $sale->branch->name ?? 'Main' }}</span>
                                <small class="text-muted">{{ $sale->creator->name ?? 'System' }}</small>
                            </td>
                            <td class="text-dark">@include('tenant.reports.partials.sale-products', ['sale' => $sale])</td>
                            <td class="text-end fw-semibold">{{ number_format($grossTotal, 2) }}</td>
                            <td class="text-end">
                                <span class="fw-bold text-dark d-block">{{ number_format($netSale, 2) }}</span>
                                @if($discount > 0 || $tax > 0)
                                    <small class="text-muted">D {{ number_format($discount, 0) }} · T {{ number_format($tax, 0) }}</small>
                                @endif
                            </td>
                            @if($profitShareEnabled)
                                <td class="text-end fw-bold {{ $rowTotalProfit < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($rowTotalProfit, 2) }}</td>
                                <td class="text-end">
                                    <span class="fw-bold {{ $rowRemainingProfit < 0 ? 'text-danger' : 'text-primary' }}">{{ number_format($rowRemainingProfit, 2) }}</span>
                                    <small class="d-block" style="color:#9333ea;">Share {{ number_format($rowProfitShare, 0) }}</small>
                                </td>
                            @endif
                            <td class="text-end fw-bold text-success">{{ number_format($paid, 2) }}</td>
                            <td class="text-end fw-bold text-danger">{{ number_format($due, 2) }}</td>
                            <td class="text-center">
                                <div class="d-flex flex-column align-items-center gap-1">
                                    @if($sale->payment_status === 'paid')
                                        <span class="badge-status-paid"> {{ __('messages.paid') }}</span>
                                    @elseif($sale->payment_status === 'partial')
                                        <span class="badge-status-partial"> {{ __('messages.partial') }}</span>
                                    @else
                                        <span class="badge-status-unpaid"> {{ __('messages.due_unpaid') }}</span>
                                    @endif
                                    @if($sale->sale_status === 'completed' || empty($sale->sale_status))
                                        <span class="badge-status-completed"> {{ __('messages.completed') }}</span>
                                    @else
                                        <span class="badge-status-cancelled">{{ ucfirst($sale->sale_status) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('tenant.sales.show', $sale->id) }}" class="btn btn-sm btn-outline-primary rounded-circle" title="View Sale Details" style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ $profitShareEnabled ? 13 : 11 }}" class="text-center py-4 text-muted"> {{ __('messages.no_sales_found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <!-- BOTTOM TOTALS ROW -->
                <tfoot class="bg-light fw-bold text-dark">
                    <tr>
                        <td colspan="5" class="text-end text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.filtered_period_totals') }}:</td>
                        <td class="text-end text-dark">{{ number_format($summary['gross_sales'], 2) }}</td>
                        <td class="text-end text-primary">{{ number_format($summary['net_sales'], 2) }}</td>
                        @if($profitShareEnabled)
                            <td class="text-end {{ $totalProfit < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($totalProfit, 2) }}</td>
                            <td class="text-end {{ $remainingProfit < 0 ? 'text-danger' : 'text-primary' }}">{{ number_format($remainingProfit, 2) }}</td>
                        @endif
                        <td class="text-end text-success">{{ number_format($summary['amount_paid'], 2) }}</td>
                        <td class="text-end text-danger">{{ number_format($summary['outstanding_balance'], 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-3 d-flex justify-content-end no-print">
            {{ $sales->links() }}
        </div>
    </div>
</div>

<script>
    function toggleCustomDates(val) {
        const groups = document.querySelectorAll('.custom-date-group');
        groups.forEach(el => {
            if (val === 'custom') {
                el.classList.remove('d-none');
            } else {
                el.classList.add('d-none');
            }
        });
    }
</script>
@endsection
