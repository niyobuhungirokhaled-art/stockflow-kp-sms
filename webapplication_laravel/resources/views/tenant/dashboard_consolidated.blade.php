@extends('layouts.business')
@section('title', 'Consolidated Dashboard')

@section('content')
@include('tenant.expenses.dashboard_reminders')
@php
    $currency = business_setting('currency', 'TZS');
    $money = fn ($value) => $currency . ' ' . number_format((float) $value, 0);
    $totalTransactions = array_sum(array_column($branchMetrics, 'sales_count'));
    $reportUrl = route('tenant.reports.consolidated', $filters);
    $priorityRecommendations = collect($insights['smartRecommendations'] ?? [])
        ->reject(fn ($rec) => ($rec['severity'] ?? '') === 'success')
        ->sortBy(fn ($rec) => ['danger' => 0, 'warning' => 1, 'primary' => 2, 'info' => 3][$rec['severity'] ?? ''] ?? 4)
        ->take(2);
@endphp

<style>
    /* Theme Variables for Perfect Light & Dark Mode */
    :root {
        --cd-card-bg: #ffffff;
        --cd-card-border: #e6ebf2;
        --cd-card-hover-border: #cbd5e1;
        --cd-inner-bg: #f8fafc;
        --cd-inner-border: #e2e8f0;
        --cd-title-color: #0f172a;
        --cd-sub-color: #64748b;
        --cd-text-main: #334155;
        --cd-kpi-val-color: #0f172a;
        --cd-period-bg: #ffffff;
        --cd-period-color: #475569;
        --cd-period-border: #e2e8f0;
        --cd-period-active-bg: #0f172a;
        --cd-period-active-color: #ffffff;
        --cd-period-hover-bg: #f8fafc;
        --cd-table-th-bg: #f8fafc;
        --cd-table-th-color: #64748b;
        --cd-table-td-border: #f1f5f9;
        --cd-table-tfoot-bg: #f8fafc;
        --cd-neutral-badge-bg: #f1f5f9;
        --cd-neutral-badge-color: #475569;
        --cd-neutral-badge-border: #e2e8f0;
        --cd-progress-track: #f1f5f9;
    }

    html[data-bs-theme="dark"] {
        --cd-card-bg: #0b1329;
        --cd-card-border: #1e293b;
        --cd-card-hover-border: #334155;
        --cd-inner-bg: #0e172e;
        --cd-inner-border: #1e293b;
        --cd-title-color: #f8fafc;
        --cd-sub-color: #94a3b8;
        --cd-text-main: #cbd5e1;
        --cd-kpi-val-color: #ffffff;
        --cd-period-bg: #0e172e;
        --cd-period-color: #94a3b8;
        --cd-period-border: #1e293b;
        --cd-period-active-bg: #1264f4;
        --cd-period-active-color: #ffffff;
        --cd-period-hover-bg: #1e293b;
        --cd-table-th-bg: #0e172e;
        --cd-table-th-color: #94a3b8;
        --cd-table-td-border: #1e293b;
        --cd-table-tfoot-bg: #0e172e;
        --cd-neutral-badge-bg: #0e172e;
        --cd-neutral-badge-color: #cbd5e1;
        --cd-neutral-badge-border: #1e293b;
        --cd-progress-track: #1e293b;
    }

    .sf-header-title {
        font-size: 1.45rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--cd-title-color) !important;
    }
    .sf-header-sub {
        font-size: 0.84rem;
        color: var(--cd-sub-color) !important;
    }

    .sf-kpi-card {
        background: var(--cd-card-bg) !important;
        border: 1px solid var(--cd-card-border) !important;
        border-radius: 12px;
        padding: 1.25rem 1.35rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sf-kpi-card:hover {
        border-color: var(--cd-card-hover-border) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }
    .sf-kpi-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--cd-sub-color) !important;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .sf-kpi-value {
        font-size: 1.65rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--cd-kpi-val-color);
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .sf-delta-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
    }
    .sf-delta-up {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #d1fae5;
    }
    html[data-bs-theme="dark"] .sf-delta-up {
        background: rgba(8, 166, 108, 0.2) !important;
        color: #34d399 !important;
        border-color: rgba(8, 166, 108, 0.35) !important;
    }
    .sf-delta-down {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fee2e2;
    }
    html[data-bs-theme="dark"] .sf-delta-down {
        background: rgba(239, 68, 68, 0.2) !important;
        color: #f87171 !important;
        border-color: rgba(239, 68, 68, 0.35) !important;
    }
    .sf-delta-neutral {
        background: var(--cd-neutral-badge-bg) !important;
        color: var(--cd-neutral-badge-color) !important;
        border: 1px solid var(--cd-neutral-badge-border) !important;
    }

    .sf-period-btn {
        font-size: 0.8125rem;
        padding: 6px 12px;
        border-radius: 8px;
        border: 1px solid var(--cd-period-border) !important;
        background: var(--cd-period-bg) !important;
        color: var(--cd-period-color) !important;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .sf-period-btn:hover {
        background: var(--cd-period-hover-bg) !important;
        color: var(--cd-title-color) !important;
        border-color: var(--cd-card-hover-border) !important;
    }
    .sf-period-btn.active {
        background: var(--cd-period-active-bg) !important;
        color: var(--cd-period-active-color) !important;
        border-color: var(--cd-period-active-bg) !important;
        font-weight: 600;
    }

    .sf-highlights-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
        gap: 1rem;
    }
    .sf-highlights-grid > .sf-action-card {
        min-width: 0;
        gap: 1rem;
        overflow-wrap: anywhere;
    }
    .sf-action-card {
        background: var(--cd-card-bg) !important;
        border: 1px solid var(--cd-card-border) !important;
        border-radius: 10px;
        padding: 1rem 1.15rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sf-action-card:hover {
        border-color: var(--cd-card-hover-border) !important;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
    }

    .sf-card {
        background: var(--cd-card-bg) !important;
        border: 1px solid var(--cd-card-border) !important;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
    }

    .sf-inner-box {
        background: var(--cd-inner-bg) !important;
        border: 1px solid var(--cd-inner-border) !important;
        border-radius: 8px;
    }
    .sf-inner-strip {
        background: var(--cd-inner-bg) !important;
        border-color: var(--cd-inner-border) !important;
    }

    .sf-btn-action {
        background-color: var(--cd-period-bg) !important;
        border: 1px solid var(--cd-card-border) !important;
        color: var(--cd-text-main) !important;
        transition: all 0.15s ease;
    }
    .sf-btn-action:hover {
        background-color: var(--cd-period-hover-bg) !important;
        color: var(--cd-title-color) !important;
        border-color: var(--cd-card-hover-border) !important;
    }

    .sf-table {
        font-size: 0.84rem;
    }
    .sf-table th {
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: var(--cd-table-th-color) !important;
        background-color: var(--cd-table-th-bg) !important;
        border-bottom: 1px solid var(--cd-inner-border) !important;
        padding: 10px 14px;
    }
    .sf-table td {
        padding: 11px 14px;
        border-bottom: 1px solid var(--cd-table-td-border) !important;
        font-variant-numeric: tabular-nums;
        color: var(--cd-text-main) !important;
        background-color: transparent !important;
    }
    .sf-table td.text-danger { color: var(--bs-danger) !important; }
    .sf-table td.text-success { color: var(--bs-success) !important; }
    .sf-table tfoot td {
        font-weight: 700;
        background-color: var(--cd-table-tfoot-bg) !important;
        color: var(--cd-title-color) !important;
        border-top: 1px solid var(--cd-inner-border) !important;
        padding: 12px 14px;
    }

    /* Dark Mode Text & Contrast Overrides */
    html[data-bs-theme="dark"] .text-dark {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .text-secondary {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .text-muted {
        color: #64748b !important;
    }
    html[data-bs-theme="dark"] .border-top,
    html[data-bs-theme="dark"] .border-bottom,
    html[data-bs-theme="dark"] .border-start,
    html[data-bs-theme="dark"] .border-end,
    html[data-bs-theme="dark"] .border {
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .progress {
        background-color: #1e293b !important;
    }
</style>

<!-- 1. HEADER & PRIMARY ACTIONS -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="sf-delta-badge sf-delta-neutral">
                <i class="bi bi-buildings me-1"></i>All Branches &bull; {{ $startDate->format('d M Y') }} &ndash; {{ $endDate->format('d M Y') }} ({{ count($branchMetrics) }} locations)
            </span>
        </div>
        <h1 class="sf-header-title mb-0">Consolidated Dashboard</h1>
        <p class="sf-header-sub mb-0">A quick overview of sales, profit and stock across your branches.</p>
    </div>

    <!-- Clean, Theme-Aware Action Buttons -->
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary btn-sm px-3 py-1.5 fw-semibold d-flex align-items-center gap-1.5 rounded-2 shadow-xs">
            <i class="bi bi-plus-lg"></i> New Sale
        </a>
        <a href="{{ route('tenant.purchases.create') }}" class="btn sf-btn-action btn-sm px-3 py-1.5 fw-medium d-flex align-items-center gap-1.5 rounded-2">
            <i class="bi bi-bag-plus"></i> New Purchase
        </a>
        <a href="{{ route('tenant.reports.consolidated', $filters) }}" class="btn sf-btn-action btn-sm px-3 py-1.5 fw-medium d-flex align-items-center gap-1.5 rounded-2">
            <i class="bi bi-file-earmark-bar-graph"></i> Detailed Report
        </a>
    </div>
</div>

<!-- Date filter -->
<div class="sf-card p-3 mb-4">
    <form action="{{ route('tenant.dashboard.consolidated') }}" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-1.5">
            <span class="text-secondary small fw-medium me-1">Period:</span>
            @foreach(['today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This Week', 'this_month' => 'This Month', 'last_month' => 'Last Month'] as $pKey => $pLabel)
                <a href="{{ route('tenant.dashboard.consolidated', ['date_range' => $pKey]) }}" 
                   class="sf-period-btn {{ $filters['date_range'] === $pKey ? 'active' : '' }}">
                    {{ $pLabel }}
                </a>
            @endforeach
            <a href="javascript:void(0)" onclick="toggleCustomRange()" 
               class="sf-period-btn {{ $filters['date_range'] === 'custom' ? 'active' : '' }}">
                Custom Range
            </a>
        </div>

        <!-- Custom date pickers -->
        <div id="custom-range-inputs" class="align-items-center flex-wrap gap-2" style="{{ $filters['date_range'] === 'custom' ? 'display: flex;' : 'display: none;' }}">
            <input type="hidden" name="date_range" id="filter-date-range-hidden" value="{{ $filters['date_range'] }}">
            <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="form-control form-control-sm" style="width: 135px;" required>
            <span class="text-muted small">&ndash;</span>
            <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="form-control form-control-sm" style="width: 135px;" required>
            <button type="submit" class="btn btn-sm btn-primary px-3 fw-medium">Apply</button>
        </div>

    </form>
</div>

<!-- Key figures for the selected period -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="sf-kpi-card gap-2">
            <span class="sf-kpi-label">Sales</span>
            <div class="sf-kpi-value text-break">{{ $money($grandSummary['total_sales']) }}</div>
            <span class="small text-secondary">{{ number_format($totalTransactions) }} orders</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="sf-kpi-card gap-2">
            <span class="sf-kpi-label">Net Profit</span>
            <div class="sf-kpi-value text-break {{ $grandSummary['net_profit'] < 0 ? 'text-danger' : '' }}">{{ $money($grandSummary['net_profit']) }}</div>
            <span class="small text-secondary">{{ number_format($grandSummary['margin_percent'], 1) }}% margin</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="sf-kpi-card gap-2">
            <span class="sf-kpi-label">Expenses &amp; Losses</span>
            <div class="sf-kpi-value text-break">{{ $money($grandSummary['expenses']) }}</div>
            <span class="small text-secondary">Operating costs and stock losses</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="sf-kpi-card gap-2">
            <span class="sf-kpi-label">Stock Value</span>
            <div class="sf-kpi-value text-break">{{ $money($grandSummary['stock_value']) }}</div>
            <span class="small {{ $grandSummary['low_stock_count'] > 0 ? 'text-danger' : 'text-secondary' }}">{{ number_format($grandSummary['low_stock_count']) }} low-stock items</span>
        </div>
    </div>
</div>

<div class="sf-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-dark mb-1">Sales by branch</h2>
            <p id="branch-sales-chart-description" class="small text-secondary mb-0">{{ $startDate->isSameDay($endDate) ? 'Compare branch sales for the selected day.' : 'Daily sales across your branches.' }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="small text-muted">{{ $currency }}</span>
            @if(count($branchMetrics) > 0)
                <label for="branch-sales-chart-type" class="visually-hidden">Chart type</label>
                <select id="branch-sales-chart-type" class="form-select form-select-sm w-auto" aria-controls="branch-sales-chart" disabled>
                    <option value="bar" @selected($startDate->isSameDay($endDate))>Bar chart</option>
                    <option value="line" @selected(!$startDate->isSameDay($endDate))>Line chart</option>
                    <option value="area">Area chart</option>
                    <option value="pie">Pie chart</option>
                    <option value="doughnut">Doughnut chart</option>
                    <option value="radar">Radar chart</option>
                </select>
            @endif
        </div>
    </div>
    @if(count($branchMetrics) > 0)
        <div style="height: 280px; position: relative;">
            <canvas id="branch-sales-chart" role="img" aria-label="{{ $startDate->isSameDay($endDate) ? 'Sales comparison by branch. Exact values are listed in the branch overview below.' : 'Daily sales trend by branch for the selected period.' }}"></canvas>
        </div>
        <p id="branch-sales-chart-fallback" class="small text-muted mb-0" hidden>View sales figures in the branch overview below.</p>
    @else
        <p class="text-muted small mb-0">No branch sales to display.</p>
    @endif
</div>

@if($priorityRecommendations->isNotEmpty())
<div class="sf-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0 text-dark">Needs attention</h2>
        <a href="{{ $reportUrl }}" class="small text-primary text-decoration-none">View all insights &rarr;</a>
    </div>
    <div class="sf-highlights-grid">
        @foreach($priorityRecommendations as $rec)
            <div class="sf-action-card">
                <div>
                    <span class="sf-delta-badge {{ ($rec['severity'] ?? '') === 'danger' ? 'sf-delta-down' : 'sf-delta-neutral' }} mb-2">
                        <i class="bi {{ $rec['icon'] ?? 'bi-info-circle' }}"></i>{{ $rec['badge'] ?? 'Notice' }}
                    </span>
                    <p class="small fw-semibold text-dark mb-0">{{ $rec['title'] }}</p>
                </div>
                @if(!empty($rec['action_label']))
                    <a href="{{ $reportUrl . ($rec['action_target'] ?? '') }}" class="small text-primary text-decoration-none fw-medium">{{ $rec['action_label'] }} &rarr;</a>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="sf-card mb-4">
    <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="h6 fw-bold mb-0 text-dark">Branch overview</h2>
        <a href="{{ $reportUrl }}" class="small text-primary text-decoration-none">Detailed comparison &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="table sf-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Branch</th>
                    <th class="text-end">Sales</th>
                    <th class="text-end">Net Profit</th>
                    <th class="text-center">Low Stock</th>
                    <th class="pe-4 text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($branchMetrics as $branch)
                    <tr>
                        <td class="ps-4 fw-semibold text-dark">{{ $branch['name'] }}</td>
                        <td class="text-end text-nowrap">{{ $money($branch['total_sales']) }}</td>
                        <td class="text-end text-nowrap {{ $branch['net_profit'] < 0 ? 'text-danger' : 'text-success' }}">{{ $money($branch['net_profit']) }}</td>
                        <td class="text-center {{ ($branch['low_stock_count'] ?? 0) > 0 ? 'text-danger' : 'text-muted' }}">{{ number_format($branch['low_stock_count'] ?? 0) }}</td>
                        <td class="pe-4 text-end">
                            <a class="btn btn-sm sf-btn-action rounded-2" href="{{ route('tenant.branches.switch', $branch['id']) }}" aria-label="Open {{ $branch['name'] }}">Open &rarr;</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No branches available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('tenant.partials.online-branch-users', ['cardClass' => 'sf-card mb-4'])

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    function toggleCustomRange() {
        const container = document.getElementById('custom-range-inputs');
        const hiddenInput = document.getElementById('filter-date-range-hidden');
        const show = container.style.display === 'none' || container.style.display === '';
        container.style.display = show ? 'flex' : 'none';
        hiddenInput.value = show ? 'custom' : @json($filters['date_range']);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById('branch-sales-chart');
        if (!canvas) return;
        if (typeof Chart === 'undefined') {
            canvas.parentElement.hidden = true;
            document.getElementById('branch-sales-chart-fallback').hidden = false;
            return;
        }

        const singleDay = @json($startDate->isSameDay($endDate));
        const branches = @json(collect($branchMetrics)->map(fn ($branch) => ['name' => $branch['name'], 'sales' => (float) $branch['total_sales']])->values());
        const dailyLabels = @json($insights['trendChart']['labels'] ?? []);
        const dailySeries = @json($insights['trendChart']['series'] ?? []);
        const currency = @json($currency);
        const colors = ['#1264f4', '#08a66c', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4'];
        const compareTotals = singleDay || dailyLabels.length === 0 || dailySeries.length === 0;
        const chartTypeSelect = document.getElementById('branch-sales-chart-type');
        const description = document.getElementById('branch-sales-chart-description');
        let selectedType = compareTotals ? 'bar' : 'line';
        let chart;

        function renderChart() {
            const circular = ['pie', 'doughnut'].includes(selectedType);
            const radar = selectedType === 'radar';
            const area = selectedType === 'area';
            const totals = compareTotals || circular || radar;
            const styles = getComputedStyle(document.documentElement);
            const text = styles.getPropertyValue('--cd-sub-color').trim();
            const grid = styles.getPropertyValue('--cd-inner-border').trim();
            const compactNumber = value => new Intl.NumberFormat(undefined, { notation: 'compact' }).format(value);
            const datasets = totals ? [{
                label: 'Sales',
                data: branches.map(branch => branch.sales),
                backgroundColor: radar || area ? colors[0] + '30' : branches.map((_, index) => colors[index % colors.length]),
                borderColor: colors[0],
                borderWidth: circular ? 0 : 2,
                pointBackgroundColor: branches.map((_, index) => colors[index % colors.length]),
                pointRadius: 3,
                pointHitRadius: 12,
                borderRadius: circular || radar ? 0 : 6,
                maxBarThickness: 56,
                fill: area || radar,
            }] : dailySeries.map((series, index) => ({
                label: series.name,
                data: series.data,
                borderColor: colors[index % colors.length],
                backgroundColor: colors[index % colors.length] + (area ? '30' : ''),
                borderWidth: 2,
                tension: 0.25,
                pointRadius: 2,
                pointHitRadius: 12,
                borderRadius: 6,
                maxBarThickness: 56,
                fill: area,
            }));
            const options = {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: circular || radar ? 'nearest' : 'index', intersect: circular },
                plugins: {
                    legend: {
                        display: circular || !totals,
                        position: 'bottom',
                        labels: { color: text, usePointStyle: true, boxWidth: 8 },
                    },
                    tooltip: { callbacks: {
                        label: context => {
                            const value = typeof context.parsed === 'number' ? context.parsed : (radar ? context.parsed.r : context.parsed.y);
                            return `${circular ? context.label : context.dataset.label}: ${currency} ${Number(value).toLocaleString()}`;
                        },
                    } },
                },
            };
            if (radar) {
                options.scales = { r: {
                    beginAtZero: true,
                    grid: { color: grid },
                    angleLines: { color: grid },
                    pointLabels: { color: text },
                    ticks: { color: text, backdropColor: 'transparent', callback: compactNumber },
                } };
            } else if (!circular) {
                options.scales = {
                    x: { grid: { display: false }, ticks: { color: text, maxRotation: 0, autoSkip: true } },
                    y: { beginAtZero: true, grid: { color: grid }, ticks: { color: text, callback: compactNumber } },
                };
            }

            if (chart) chart.destroy();
            chart = new Chart(canvas, {
                type: area ? 'line' : selectedType,
                data: { labels: totals ? branches.map(branch => branch.name) : dailyLabels, datasets },
                options,
            });
            description.textContent = totals
                ? 'Compare branch sales totals for the selected period.'
                : 'Daily sales across your branches.';
            canvas.setAttribute('aria-label', `${selectedType} chart. ${description.textContent} Sales totals are listed in the branch overview below.`);
        }

        chartTypeSelect.value = selectedType;
        chartTypeSelect.disabled = false;
        chartTypeSelect.addEventListener('change', function () {
            if (!['bar', 'line', 'area', 'pie', 'doughnut', 'radar'].includes(this.value)) return;
            selectedType = this.value;
            renderChart();
        });
        renderChart();
        new MutationObserver(renderChart).observe(document.documentElement, {
            attributes: true, attributeFilter: ['data-bs-theme'],
        });
    });
</script>
@endsection
