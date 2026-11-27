@extends('layouts.business')

@section('title', __('messages.reports_menu'))

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $trendLabels = collect($salesTrend ?? [])->map(fn ($item) => $item->date ?? $item->label)->values();
    $trendSales = collect($salesTrend ?? [])->map(fn ($item) => round((float) ($item->gross_sales ?? $item->total_sales ?? 0), 0))->values();
    $trendOrders = collect($salesTrend ?? [])->map(fn ($item) => (int) ($item->orders_count ?? 0))->values();
    $sellerLabels = collect($sellerPerformance ?? [])->pluck('seller_name')->values();
    $sellerSales = collect($sellerPerformance ?? [])->map(fn ($item) => round((float) ($item->net_sales ?? 0), 0))->values();
    $totalSales = $summary['sales']['total_amount'] ?? 0;
    $salesCount = $summary['sales']['count'] ?? 0;
    $avgSale = $salesCount > 0 ? $totalSales / $salesCount : 0;
@endphp

<style>
    .reports-smart-page { max-width: 1720px; margin: 0 auto; }
    .reports-smart-page .panel,
    .reports-smart-page .insight-card,
    .reports-smart-page .filter-panel {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    }
    .reports-smart-page .page-title {
        color: #0f172a;
        font-size: 24px;
        font-weight: 850;
        letter-spacing: 0;
        line-height: 1.15;
    }
    .reports-smart-page .page-subtitle { color: #64748b; font-size: 13px; }
    .reports-smart-page .metric-label {
        color: #64748b;
        display: block;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .reports-smart-page .metric-value {
        color: #0f172a;
        font-size: 22px;
        font-weight: 850;
        letter-spacing: 0;
        line-height: 1.1;
        margin: 4px 0 0;
    }
    .reports-smart-page .icon-box {
        align-items: center;
        border-radius: 9px;
        display: inline-flex;
        height: 36px;
        justify-content: center;
        width: 36px;
    }
    .reports-smart-page .chart-box { height: 320px; position: relative; }
    .reports-smart-page .chart-box.short { height: 260px; }
    .reports-smart-page .rank-row {
        align-items: center;
        border-bottom: 1px solid #eef2f7;
        display: flex;
        gap: 12px;
        padding: 12px 0;
    }
    .reports-smart-page .rank-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .reports-smart-page .rank-badge {
        align-items: center;
        background: #f1f5f9;
        border-radius: 8px;
        color: #334155;
        display: inline-flex;
        flex: 0 0 34px;
        font-size: 12px;
        font-weight: 850;
        height: 34px;
        justify-content: center;
    }
    .reports-smart-page .progress-track {
        background: #e2e8f0;
        border-radius: 999px;
        height: 7px;
        overflow: hidden;
    }
    .reports-smart-page .progress-fill { border-radius: 999px; height: 100%; }
    .reports-smart-page .slow-table th {
        color: #64748b;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .reports-smart-page .slow-table td { font-size: 13px; vertical-align: middle; }
    html[data-bs-theme="dark"] .reports-smart-page .panel,
    html[data-bs-theme="dark"] .reports-smart-page .insight-card,
    html[data-bs-theme="dark"] .reports-smart-page .filter-panel {
        background: #0b1329;
        border-color: #1e293b;
    }
    html[data-bs-theme="dark"] .reports-smart-page .page-title,
    html[data-bs-theme="dark"] .reports-smart-page .metric-value,
    html[data-bs-theme="dark"] .reports-smart-page .text-dark { color: #f8fafc !important; }
    html[data-bs-theme="dark"] .reports-smart-page .rank-row,
    html[data-bs-theme="dark"] .reports-smart-page .slow-table td,
    html[data-bs-theme="dark"] .reports-smart-page .slow-table th { border-color: #1e293b; }
</style>

<div class="reports-smart-page px-2 px-lg-3 py-3">
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
        <div>
            <h3 class="page-title mb-1">{{ __('messages.sales_intelligence') }}</h3>
            <p class="page-subtitle mb-0">{{ __('messages.sales_intelligence_desc') }}</p>
            <small class="text-muted">{{ __('messages.report_period') }}: {{ $periodLabel }}</small>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user()) && (auth()->user()->hasPermission('view_reports') || auth()->user()->hasPermission('view_expense_reports')))
        <a href="{{ route('tenant.reports.expense-analysis') }}" class="btn btn-outline-primary btn-sm px-3">
            <i class="bi bi-pie-chart me-1" aria-hidden="true"></i> {{ __('expense_analysis.title') }}
        </a>
        @endif
        <a href="{{ route('tenant.reports.returns') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-counterclockwise me-1"></i> Returned Sales
        </a>
        <form action="{{ route('tenant.reports.index') }}" method="GET" class="filter-panel p-2 d-flex align-items-center flex-wrap gap-2">
            <select name="date_range" class="form-select form-select-sm border-0 bg-light rounded-pill px-3" onchange="this.form.submit()">
                <option value="today" {{ $filters['date_range'] == 'today' ? 'selected' : '' }}>{{ __('messages.today') }}</option>
                <option value="yesterday" {{ $filters['date_range'] == 'yesterday' ? 'selected' : '' }}>{{ __('messages.yesterday') }}</option>
                <option value="this_week" {{ $filters['date_range'] == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') }}</option>
                <option value="this_month" {{ $filters['date_range'] == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') }}</option>
                <option value="last_month" {{ $filters['date_range'] == 'last_month' ? 'selected' : '' }}>{{ __('messages.last_month') }}</option>
            </select>
            @if(count($branches) > 1)
                <select name="branch_id" class="form-select form-select-sm border-0 bg-light rounded-pill px-3" onchange="this.form.submit()">
                    <option value="">{{ __('messages.all_branches') }}</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                    @endforeach
                </select>
            @endif
        </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach($adviceCards as $card)
            <div class="col-6 col-xl-3">
                <div class="insight-card p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <span class="metric-label">{{ $card['title'] }}</span>
                            <h4 class="metric-value text-truncate">{{ $card['value'] }}</h4>
                            <small class="text-muted fw-semibold">{{ $card['note'] }}</small>
                        </div>
                        <span class="icon-box" style="background: {{ $card['tone'] }}1a; color: {{ $card['tone'] }};">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-4 col-xl"><div class="panel p-3 h-100"><span class="metric-label">{{ __('messages.total_sales') }}</span><h4 class="metric-value">{{ $currency }} {{ number_format($totalSales, 0) }}</h4></div></div>
        <div class="col-6 col-lg-4 col-xl"><div class="panel p-3 h-100"><span class="metric-label">{{ __('messages.transactions') }}</span><h4 class="metric-value">{{ number_format($salesCount) }}</h4></div></div>
        <div class="col-6 col-lg-4 col-xl"><div class="panel p-3 h-100"><span class="metric-label">{{ __('messages.average_sale') }}</span><h4 class="metric-value">{{ $currency }} {{ number_format($avgSale, 0) }}</h4></div></div>
        <div class="col-6 col-lg-4 col-xl"><div class="panel p-3 h-100"><span class="metric-label">{{ __('messages.best_product_by_revenue') }}</span><h4 class="metric-value text-truncate" title="{{ $bestProduct->product_name ?? '' }}">{{ $bestProduct->product_name ?? __('messages.no_sales_yet') }}</h4><small class="text-muted">{{ $bestProduct ? $currency . ' ' . number_format((float) $bestProduct->total_revenue, 0) : __('messages.no_sales_yet') }}</small></div></div>
        <div class="col-6 col-lg-4 col-xl"><div class="panel p-3 h-100"><span class="metric-label">{{ __('messages.best_supplier_by_purchases') }}</span><h4 class="metric-value text-truncate" title="{{ $bestSupplier->supplier_name ?? '' }}">{{ $bestSupplier->supplier_name ?? __('messages.no_supplier_purchases') }}</h4><small class="text-muted">{{ $bestSupplier ? $currency . ' ' . number_format((float) $bestSupplier->gross_purchases, 0) : __('messages.no_supplier_purchases') }}</small></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="panel p-3 h-100">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">{{ __('messages.sales_by_day') }}</h5>
                        <small class="text-muted">{{ __('messages.sales_by_day_desc') }}</small>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <select id="salesTrendMetric" class="form-select form-select-sm w-auto" aria-label="{{ __('messages.graph_metric') }}">
                            <option value="both">{{ __('messages.sales_and_orders') }}</option>
                            <option value="sales">{{ __('messages.sales') }}</option>
                            <option value="orders">{{ __('messages.orders') }}</option>
                        </select>
                        <select id="salesTrendType" class="form-select form-select-sm w-auto" aria-label="{{ __('messages.graph_style') }}">
                            <option value="line">{{ __('messages.line_graph') }}</option>
                            <option value="bar">{{ __('messages.bar_graph') }}</option>
                        </select>
                        <a href="{{ route('tenant.reports.sales', request()->all()) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="bi bi-list-ul me-1"></i> {{ __('messages.view_details') }}
                        </a>
                    </div>
                </div>
                <div class="chart-box"><canvas id="salesTrendChart"></canvas></div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel p-3 h-100">
                <h5 class="fw-bold text-dark mb-1">{{ __('messages.seller_performance') }}</h5>
                <small class="text-muted d-block mb-3">{{ __('messages.seller_performance_desc') }}</small>
                <div class="chart-box short"><canvas id="sellerChart"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-5">
            <div class="panel p-3 h-100">
                <h5 class="fw-bold text-dark mb-1">{{ __('messages.top_selling_products') }}</h5>
                <small class="text-muted d-block mb-3">{{ __('messages.top_selling_products_desc') }}</small>
                @php
                    $maxQty = max(1, (float) collect($topProducts ?? [])->max(fn ($item) => (float) ($item->quantity_sold ?? $item->total_quantity ?? 0)));
                @endphp
                @forelse($topProducts as $item)
                    @php
                        $qty = (float) ($item->quantity_sold ?? $item->total_quantity ?? 0);
                        $width = min(100, ($qty / $maxQty) * 100);
                    @endphp
                    <div class="rank-row">
                        <span class="rank-badge">#{{ $loop->iteration }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between gap-2 mb-1">
                                <div class="min-w-0">
                                    @if($reportProducts->has($item->product_id))
                                        <a class="text-dark fw-bold text-truncate d-block" href="{{ route('tenant.inventory.history', [$item->product_id, 'branch_id' => $filters['branch_id'] ?? '']) }}">{{ $item->product_name ?: __('messages.unknown_product') }}</a>
                                    @else
                                        <strong class="text-dark">{{ $item->product_name ?: __('messages.unknown_product') }}</strong>
                                        @if($item->example_sale_id ?? null)
                                            <a class="d-block small" href="{{ route('tenant.sales.show', $item->example_sale_id) }}">{{ __('messages.inspect_source_sale') }}</a>
                                        @endif
                                        @if(!$item->product_name)<small class="text-muted d-block">{{ __('messages.report_product_missing') }}@if($item->product_id) (ID: {{ $item->product_id }})@endif</small>@endif
                                    @endif
                                </div>
                                <span class="text-primary fw-bold text-end">
                                    @include('tenant.reports.partials.product-quantity', ['quantity' => $qty, 'quantityProduct' => $reportProducts->get($item->product_id)])
                                </span>
                            </div>
                            <div class="progress-track"><div class="progress-fill" style="width: {{ $width }}%; background: #1264f4;"></div></div>
                            <small class="text-muted">{{ $currency }} {{ number_format((float) ($item->total_revenue ?? $item->sales_value ?? 0), 0) }}</small>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">{{ __('messages.no_product_sales_period') }}</div>
                @endforelse
            </div>
        </div>

        <div class="col-xl-7">
            <div class="panel p-3 h-100">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">{{ __('messages.slow_moving_products') }}</h5>
                        <small class="text-muted">{{ __('messages.slow_moving_products_desc') }}</small>
                    </div>
                    <a href="{{ route('tenant.reports.inventory') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="bi bi-box-seam me-1"></i> {{ __('messages.inventory') }}
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table slow-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('messages.product') }}</th>
                                <th class="text-end">{{ __('messages.stock') }}</th>
                                <th class="text-end">{{ __('messages.sold') }}</th>
                                <th class="text-end">{{ __('messages.days_quiet') }}</th>
                                <th>{{ __('messages.advice') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($slowMovingProducts as $product)
                                <tr>
                                    <td><a class="text-dark fw-bold" href="{{ route('tenant.inventory.history', [$product->id, 'branch_id' => $filters['branch_id'] ?? '']) }}">{{ $product->name }}</a><small class="text-muted d-block">{{ $product->sku ?? __('messages.no_sku') }}</small></td>
                                    <td class="text-end fw-bold">@include('tenant.reports.partials.product-quantity', ['quantity' => $product->stock_on_hand, 'quantityProduct' => $reportProducts->get($product->id)])</td>
                                    <td class="text-end">@include('tenant.reports.partials.product-quantity', ['quantity' => $product->period_quantity_sold, 'quantityProduct' => $reportProducts->get($product->id)])</td>
                                    <td class="text-end text-warning fw-bold">{{ number_format((int) $product->days_without_sale) }}</td>
                                    <td>
                                        @if((float) $product->stock_on_hand <= 1)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ __('messages.review_stock') }}</span>
                                        @elseif((float) $product->period_quantity_sold <= 0 && (int) $product->days_without_sale >= 30)
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ __('messages.push_promo') }}</span>
                                        @elseif((int) $product->days_without_sale >= 30)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ __('messages.review_stock') }}</span>
                                        @else
                                            <span class="badge bg-light text-dark border">{{ __('messages.watch') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-5">{{ __('messages.no_slow_moving_stock_found') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const currency = @json($currency);
        const money = (value) => currency + ' ' + Number(value || 0).toLocaleString();
        const compactMoney = (value) => new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 }).format(Number(value));
        const gridColor = 'rgba(148, 163, 184, .18)';
        const textColor = '#64748b';

        const trendCtx = document.getElementById('salesTrendChart');
        if (trendCtx) {
            const trendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: @json($trendLabels),
                    datasets: [
                        { label: @json(__('messages.sales')), data: @json($trendSales), borderColor: '#1264f4', backgroundColor: 'rgba(18, 100, 244, .12)', fill: true, borderWidth: 2.5, pointRadius: 3, pointHoverRadius: 5, tension: .35, yAxisID: 'y' },
                        { label: @json(__('messages.orders')), data: @json($trendOrders), borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, .12)', borderWidth: 2, pointRadius: 2, tension: .35, yAxisID: 'y1' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: textColor, boxWidth: 10, usePointStyle: true } },
                        tooltip: { callbacks: { label: (ctx) => ctx.dataset.label === @json(__('messages.sales')) ? @json(__('messages.sales')) + ': ' + money(ctx.parsed.y) : @json(__('messages.orders')) + ': ' + ctx.parsed.y.toLocaleString() } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: textColor, maxRotation: 0, autoSkip: true, callback: function (value) { const label = this.getLabelForValue(value); return /^\d{4}-\d{2}-\d{2}$/.test(label) ? label.slice(5) : label; } } },
                        y: { beginAtZero: true, title: { display: true, text: @json($currency), color: textColor }, grid: { color: gridColor }, ticks: { color: textColor, callback: compactMoney } },
                        y1: { beginAtZero: true, position: 'right', title: { display: true, text: @json(__('messages.orders')), color: textColor }, grid: { drawOnChartArea: false }, ticks: { color: textColor, precision: 0 } }
                    }
                }
            });
            const metricSelect = document.getElementById('salesTrendMetric');
            const typeSelect = document.getElementById('salesTrendType');
            const updateTrendChart = () => {
                const graphType = typeSelect.value;
                trendChart.data.datasets[0].hidden = metricSelect.value === 'orders';
                trendChart.data.datasets[1].hidden = metricSelect.value === 'sales';
                trendChart.data.datasets.forEach((dataset, index) => {
                    dataset.type = graphType;
                    dataset.fill = graphType === 'line' && index === 0;
                    dataset.backgroundColor = graphType === 'bar'
                        ? (index === 0 ? '#1264f4' : '#f59e0b')
                        : (index === 0 ? 'rgba(18, 100, 244, .12)' : 'rgba(245, 158, 11, .12)');
                    dataset.borderRadius = graphType === 'bar' ? 4 : 0;
                });
                trendChart.options.scales.y.display = metricSelect.value !== 'orders';
                trendChart.options.scales.y1.display = metricSelect.value !== 'sales';
                trendChart.update();
            };
            metricSelect.addEventListener('change', updateTrendChart);
            typeSelect.addEventListener('change', updateTrendChart);
        }

        const sellerCtx = document.getElementById('sellerChart');
        if (sellerCtx) {
            new Chart(sellerCtx, {
                type: 'bar',
                data: {
                    labels: @json($sellerLabels),
                    datasets: [{ label: @json(__('messages.net_sales')), data: @json($sellerSales), backgroundColor: ['#1264f4', '#059669', '#f59e0b', '#7c3aed', '#dc2626', '#0f766e', '#334155', '#db2777'], borderRadius: 8, maxBarThickness: 34 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => money(ctx.parsed.x) } } },
                    scales: {
                        x: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, callback: (value) => Number(value).toLocaleString() } },
                        y: { grid: { display: false }, ticks: { color: textColor } }
                    }
                }
            });
        }
    });
</script>
@endpush
