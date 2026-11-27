@extends('layouts.business')

@section('title', __('messages.consolidated_report') ?? 'Consolidated Multi-Branch Report')

@section('content')
<style>
    .consolidated-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .kpi-card {
        border-radius: 14px;
        border: none;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08) !important;
    }

    .kpi-icon-badge {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .rank-badge {
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-weight: 700;
        font-size: 0.82rem;
    }

    .rank-1 { background-color: #fef3c7; color: #d97706; }
    .rank-2 { background-color: #f1f5f9; color: #475569; }
    .rank-3 { background-color: #ffedd5; color: #c2410c; }
    .rank-other { background-color: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; }

    /* Dark mode support */
    html[data-bs-theme="dark"] .consolidated-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
</style>

<!-- Header & Filter Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
            <div>
                <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">
                    <i class="bi bi-buildings-fill text-primary me-2"></i>{{ __('messages.consolidated_report') ?? 'Consolidated Multi-Branch Report' }}
                </h3>
                <p class="text-muted mb-0 small">
                    {{ __('messages.consolidated_report_desc') ?? 'Executive overview & financial performance comparison across all active business branches.' }}
                </p>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('tenant.reports.consolidated.export-pdf', request()->query()) }}" class="btn btn-outline-danger d-flex align-items-center gap-2 px-3 py-2 fw-bold" style="border-radius: 8px; font-size: 0.85rem;">
                    <i class="bi bi-file-earmark-pdf-fill"></i> Export PDF
                </a>
                <a href="{{ route('tenant.reports.consolidated.export-excel', request()->query()) }}" class="btn btn-outline-success d-flex align-items-center gap-2 px-3 py-2 fw-bold" style="border-radius: 8px; font-size: 0.85rem;">
                    <i class="bi bi-file-earmark-excel-fill"></i> Export Excel
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('tenant.reports.consolidated') }}" class="row g-3 align-items-end pt-2 border-top">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1"><i class="bi bi-calendar-range me-1"></i>{{ __('messages.date_period') ?? 'Date Period' }}</label>
                <select name="date_range" class="form-select form-select-sm border-secondary-subtle" onchange="toggleCustomDates(this.value)">
                    <option value="today" {{ $filters['date_range'] == 'today' ? 'selected' : '' }}>{{ __('messages.today') }}</option>
                    <option value="yesterday" {{ $filters['date_range'] == 'yesterday' ? 'selected' : '' }}>{{ __('messages.yesterday') }}</option>
                    <option value="this_week" {{ $filters['date_range'] == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') }}</option>
                    <option value="this_month" {{ $filters['date_range'] == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') }}</option>
                    <option value="last_month" {{ $filters['date_range'] == 'last_month' ? 'selected' : '' }}>{{ __('messages.last_month') }}</option>
                    <option value="custom" {{ $filters['date_range'] == 'custom' ? 'selected' : '' }}>{{ __('messages.custom_range') }}</option>
                </select>
            </div>

            <div class="col-md-3 custom-date-container" style="display: {{ $filters['date_range'] == 'custom' ? 'block' : 'none' }};">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('messages.from_date') }}</label>
                <input type="date" name="start_date" class="form-control form-control-sm border-secondary-subtle" value="{{ $filters['start_date'] }}">
            </div>

            <div class="col-md-3 custom-date-container" style="display: {{ $filters['date_range'] == 'custom' ? 'block' : 'none' }};">
                <label class="form-label small fw-semibold text-muted mb-1">{{ __('messages.to_date') }}</label>
                <input type="date" name="end_date" class="form-control form-control-sm border-secondary-subtle" value="{{ $filters['end_date'] }}">
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100 py-1.5 fw-bold d-flex align-items-center justify-content-center gap-1.5" style="border-radius: 6px; background-color: #1264f4; border-color: #1264f4;">
                    <i class="bi bi-filter"></i> {{ __('messages.filter') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Financial KPI Summary Cards -->
@php
    $revDelta = \App\Services\Tenant\Reports\ConsolidatedInsightsService::change((float) $grandSummary['total_sales'], (float) ($insights['previous']['revenue'] ?? 0));
    $profitDelta = \App\Services\Tenant\Reports\ConsolidatedInsightsService::change((float) $grandSummary['net_profit'], (float) ($insights['previous']['profit'] ?? 0));
    $grossProfit = $grandSummary['total_sales'] - $grandSummary['cogs'];
@endphp
<div class="row g-4 mb-4">
    <div class="{{ $grandSummary['profit_share_enabled'] ? 'col-md-4 col-lg' : 'col-md-3' }}">
        <div class="card kpi-card shadow-sm bg-primary text-white h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-uppercase small fw-bold opacity-75">{{ __('messages.total_revenue') }}</span>
                    <div class="kpi-icon-badge">
                        <i class="bi bi-currency-dollar fs-4"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1">{{ number_format($grandSummary['total_sales'], 2) }}</h3>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 small opacity-90">
                    <span>Gross: {{ number_format($grossProfit, 0) }}</span>
                    @if($revDelta !== null)
                        <span class="badge bg-white text-primary fw-bold">{{ $revDelta > 0 ? '+' : '' }}{{ $revDelta }}% vs prev</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="{{ $grandSummary['profit_share_enabled'] ? 'col-md-4 col-lg' : 'col-md-3' }}">
        <div class="card kpi-card shadow-sm bg-success text-white h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-uppercase small fw-bold opacity-75">{{ __('messages.net_profit') }}</span>
                    <div class="kpi-icon-badge">
                        <i class="bi bi-graph-up-arrow fs-4"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1">{{ number_format($grandSummary['net_profit'], 2) }}</h3>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 small opacity-90">
                    <span>Net Margin: <strong>{{ $grandSummary['margin_percent'] }}%</strong></span>
                    @if($profitDelta !== null)
                        <span class="badge bg-white text-success fw-bold">{{ $profitDelta > 0 ? '+' : '' }}{{ $profitDelta }}% vs prev</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($grandSummary['profit_share_enabled'])
    <div class="col-md-4 col-lg">
        <div class="card kpi-card shadow-sm text-white h-100" style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-uppercase small fw-bold opacity-75">{{ __('messages.profit_share_section') }} ({{ number_format($grandSummary['profit_share_percentage'], 1) }}%)</span>
                    <div class="kpi-icon-badge">
                        <i class="bi bi-diagram-3-fill fs-4"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1">{{ number_format($grandSummary['profit_share_amount'], 2) }}</h3>
                <div class="small opacity-90">{{ __('messages.net_profit_after_share') }}: <strong>{{ number_format($grandSummary['net_profit_after_share'], 2) }}</strong></div>
            </div>
        </div>
    </div>
    @endif

    <div class="{{ $grandSummary['profit_share_enabled'] ? 'col-md-4 col-lg' : 'col-md-3' }}">
        <div class="card kpi-card shadow-sm bg-danger text-white h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-uppercase small fw-bold opacity-75">OPEX &amp; Stock Losses</span>
                    <div class="kpi-icon-badge">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1">{{ number_format($grandSummary['expenses'], 2) }}</h3>
                <div class="small opacity-90">OPEX: {{ number_format($grandSummary['operating_expenses'] ?? 0, 0) }} | Losses: {{ number_format($grandSummary['adjustment_losses'] ?? 0, 0) }}</div>
            </div>
        </div>
    </div>

    <div class="{{ $grandSummary['profit_share_enabled'] ? 'col-md-4 col-lg' : 'col-md-3' }}">
        <div class="card kpi-card shadow-sm bg-dark text-white h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-uppercase small fw-bold opacity-75">{{ __('messages.stock_status') }}</span>
                    <div class="kpi-icon-badge">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
                <h3 class="fw-bold mb-1">{{ number_format($grandSummary['stock_value'], 2) }}</h3>
                <div class="small opacity-90">Low Stock: <span class="badge bg-warning text-dark">{{ $grandSummary['low_stock_count'] }}</span> | Transfers: <span class="badge bg-info text-dark">{{ count($insights['suggestions'] ?? []) }}</span></div>
            </div>
        </div>
    </div>
</div>

<!-- Comparison Chart & Branch Performance Table -->
<div class="row g-4 mb-4">
    <div class="col-lg-12">
        <div class="consolidated-card">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line-fill text-primary"></i> {{ __('messages.multi_branch_performance') ?? 'Multi-Branch Performance Comparison' }}
                </h5>
                <span class="badge bg-primary-subtle text-primary px-3 py-1.5 fw-bold" style="border-radius: 6px;">
                    {{ count($branchMetrics) }} {{ __('messages.branches') }} Active
                </span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4 py-3 text-center" style="width: 50px;">Rank</th>
                            <th class="py-3">{{ __('messages.branch') }}</th>
                            <th class="py-3 text-end">{{ __('messages.total_revenue') }}</th>
                            <th class="py-3 text-end">COGS</th>
                            <th class="py-3 text-end">OPEX</th>
                            <th class="py-3 text-end">Stock Losses</th>
                            <th class="py-3 text-end">{{ __('messages.net_profit') }}</th>
                            <th class="py-3 text-center">Net Margin %</th>
                            @if($grandSummary['profit_share_enabled'])
                                <th class="py-3 text-end" style="color: #9333ea;">{{ __('messages.profit_share_amount') }} ({{ number_format($grandSummary['profit_share_percentage'], 1) }}%)</th>
                                <th class="py-3 text-end text-success">{{ __('messages.net_profit_after_share') }}</th>
                            @endif
                            <th class="py-3 text-end">{{ __('messages.remaining_value') }}</th>
                            <th class="py-3 text-center">Cover (Days)</th>
                            <th class="pe-4 py-3 text-center">Low Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($branchMetrics as $index => $b)
                        @php
                            $rankClass = 'rank-other';
                            if ($index === 0) $rankClass = 'rank-1';
                            elseif ($index === 1) $rankClass = 'rank-2';
                            elseif ($index === 2) $rankClass = 'rank-3';
                            $bCover = $insights['cover'][$b['id']] ?? null;
                        @endphp
                        <tr>
                            <td class="ps-4 text-center">
                                <span class="rank-badge {{ $rankClass }}">
                                    @if($index === 0) 🥇 @elseif($index === 1) 🥈 @elseif($index === 2) 🥉 @else {{ $index + 1 }} @endif
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                    {{ $b['name'] }}
                                    @if($b['is_main'])
                                        <span class="badge bg-primary text-white font-micro px-2 py-0.5" style="font-size: 9px;">MAIN</span>
                                    @endif
                                </div>
                                <div class="small text-muted" style="font-size: 11px;">{{ $b['sales_count'] }} {{ __('messages.sales') }} | Credit: {{ number_format($b['due_sales'] ?? 0, 0) }}</div>
                            </td>
                            <td class="text-end fw-bold text-dark">{{ number_format($b['total_sales'], 2) }}</td>
                            <td class="text-end text-muted">{{ number_format($b['cogs'], 2) }}</td>
                            <td class="text-end text-warning-emphasis">{{ number_format($b['operating_expenses'] ?? 0, 2) }}</td>
                            <td class="text-end {{ ($b['adjustment_losses'] ?? 0) > 0 ? 'text-danger fw-bold' : 'text-muted' }}">{{ number_format($b['adjustment_losses'] ?? 0, 2) }}</td>
                            <td class="text-end fw-bold {{ $b['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($b['net_profit'], 2) }}
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $b['margin_percent'] >= 15 ? 'bg-success-subtle text-success' : ($b['margin_percent'] > 0 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') }} fw-bold px-2.5 py-1">
                                    {{ $b['margin_percent'] }}%
                                </span>
                            </td>
                            @if($grandSummary['profit_share_enabled'])
                            <td class="text-end fw-bold" style="color: #9333ea;">
                                ({{ number_format($b['profit_share_amount'], 2) }})
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($b['net_profit_after_share'], 2) }}
                            </td>
                            @endif
                            <td class="text-end fw-semibold text-dark">{{ number_format($b['stock_value'], 2) }}</td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">{{ $bCover !== null ? number_format($bCover, 1).'d' : 'N/A' }}</span>
                            </td>
                            <td class="pe-4 text-center">
                                @if($b['low_stock_count'] > 0)
                                    <span class="badge bg-danger text-white rounded-pill px-2.5 py-1">{{ $b['low_stock_count'] }}</span>
                                @else
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1">0</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $grandSummary['profit_share_enabled'] ? '13' : '11' }}" class="text-center py-5 text-muted">
                                <i class="bi bi-buildings fs-1 opacity-25 d-block mb-3"></i>
                                No active branches found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-light fw-bold">
                        <tr>
                            <td colspan="2" class="ps-4 py-3 text-uppercase small text-dark">TOTAL (All Branches)</td>
                            <td class="text-end py-3 text-dark">{{ number_format($grandSummary['total_sales'], 2) }}</td>
                            <td class="text-end py-3 text-muted">{{ number_format($grandSummary['cogs'], 2) }}</td>
                            <td class="text-end py-3 text-warning-emphasis">{{ number_format($grandSummary['operating_expenses'] ?? 0, 2) }}</td>
                            <td class="text-end py-3 text-danger">{{ number_format($grandSummary['adjustment_losses'] ?? 0, 2) }}</td>
                            <td class="text-end py-3 {{ $grandSummary['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ number_format($grandSummary['net_profit'], 2) }}</td>
                            <td class="text-center py-3">
                                <span class="badge bg-primary text-white fw-bold px-2.5 py-1">{{ $grandSummary['margin_percent'] }}%</span>
                            </td>
                            @if($grandSummary['profit_share_enabled'])
                            <td class="text-end py-3 fw-bold" style="color: #9333ea;">
                                ({{ number_format($grandSummary['profit_share_amount'], 2) }})
                            </td>
                            <td class="text-end py-3 text-dark fw-bold">
                                {{ number_format($grandSummary['net_profit_after_share'], 2) }}
                            </td>
                            @endif
                            <td class="text-end py-3 text-dark">{{ number_format($grandSummary['stock_value'], 2) }}</td>
                            <td class="text-center py-3">—</td>
                            <td class="pe-4 text-center py-3">
                                <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1">{{ $grandSummary['low_stock_count'] }}</span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleCustomDates(value) {
        const customContainers = document.querySelectorAll('.custom-date-container');
        customContainers.forEach(el => {
            el.style.display = (value === 'custom') ? 'block' : 'none';
        });
    }
</script>
@include('tenant.reports.partials.consolidated_insights')
@endsection
