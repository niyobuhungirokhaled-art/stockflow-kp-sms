@extends('layouts.business')

@section('title', __('messages.profit_loss_report') . ' | ' . config('app.name', 'StockFlowKP'))

@section('content')
<style>
    .report-hover-row:hover {
        background-color: rgba(0,0,0,0.03);
    }
    html[data-bs-theme="dark"] .report-hover-row:hover {
        background-color: rgba(255,255,255,0.05) !important;
    }
    .report-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .stat-badge-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .report-card,
    html[data-bs-theme="dark"] .filter-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .text-dark { color: #ffffff !important; }
    html[data-bs-theme="dark"] .text-muted { color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .table { color: #cbd5e1 !important; --bs-table-hover-bg: #0f1a36 !important; }
    html[data-bs-theme="dark"] .table thead th { background-color: #0e172e !important; color: #94a3b8 !important; border-bottom-color: #1e293b !important; }
    html[data-bs-theme="dark"] .table tbody tr td { border-bottom-color: #1e293b !important; }
    html[data-bs-theme="dark"] .table tfoot tr td { background-color: #0e172e !important; border-top-color: #1e293b !important; }
    html[data-bs-theme="dark"] .bg-light { background-color: #0e172e !important; }
    html[data-bs-theme="dark"] .form-control, html[data-bs-theme="dark"] .form-select { background-color: #0e172e !important; border-color: #1e293b !important; color: #ffffff !important; }
</style>

@php
    $currency = business_setting('currency', 'TZS');
    $bType = auth()->user()->business->type ?? 'both';
    $showSales = in_array($bType, ['both', 'retail', 'product']);
    $showServices = in_array($bType, ['both', 'service']);
    $isNetProfitPositive = ($profitData['net_profit'] ?? 0) >= 0;
    $profitShareEnabled = $profitData['profit_share_enabled'] ?? false;
    $cardCol = $profitShareEnabled ? 'col-6 col-md-4 col-lg' : 'col-6 col-lg-3';
@endphp

<div class="container-fluid px-3 px-lg-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-extrabold text-dark mb-1" style="letter-spacing: -0.5px;">⚖️ {{ __('messages.profit_loss_report') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.profit_loss_summary') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('tenant.reports.profit.export-excel', $filters) }}" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold bg-white">
                <i class="bi bi-file-earmark-excel me-1"></i> {{ __('messages.export_excel') }}
            </a>
            <a href="{{ route('tenant.reports.profit.export-pdf', $filters) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold bg-white">
                <i class="bi bi-file-earmark-pdf me-1"></i> {{ __('messages.export_pdf') }}
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold bg-white" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> {{ __('messages.print') }}
            </button>
        </div>
    </div>

    <!-- 1. EXECUTIVE KPI SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <!-- Total Revenue -->
        <div class="{{ $cardCol }}">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #edf4ff; color: #1264f4;">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('messages.total_revenue') }}</span>
                    <h4 class="mb-0 fw-extrabold text-dark">{{ $currency }} {{ number_format($profitData['revenue'], 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('messages.total_revenue_desc') }}</small>
                </div>
            </div>
        </div>

        <!-- Cost of Sales -->
        <div class="{{ $cardCol }}">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #fff8eb; color: #fd7e14;">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('messages.cost_of_sales_cogs') }}</span>
                    <h4 class="mb-0 fw-extrabold text-dark">{{ $currency }} {{ number_format(($profitData['product_cogs'] ?? 0) + ($profitData['service_cogs'] ?? 0), 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('messages.cost_of_sales_desc') }}</small>
                </div>
            </div>
        </div>

        <!-- Operating Expenses -->
        <div class="{{ $cardCol }}">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #fef2f2; color: #ef3340;">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('messages.expenses_losses') }}</span>
                    <h4 class="mb-0 fw-extrabold text-danger">{{ $currency }} {{ number_format(($profitData['expenses'] ?? 0) + ($profitData['adjustment_losses'] ?? 0), 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('messages.expenses_losses_desc') }}</small>
                </div>
            </div>
        </div>

        <!-- Net Profit / Loss -->
        <div class="{{ $cardCol }}">
            <div class="report-card p-3 d-flex align-items-center gap-3" style="border-left: 4px solid {{ $isNetProfitPositive ? '#16a34a' : '#ef3340' }};">
                <div class="stat-badge-icon" style="background-color: {{ $isNetProfitPositive ? '#f0fdf4' : '#fef2f2' }}; color: {{ $isNetProfitPositive ? '#16a34a' : '#ef3340' }};">
                    <i class="bi bi-pie-chart-fill"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('messages.net_profit_loss') }}</span>
                    <h4 class="mb-0 fw-extrabold {{ $isNetProfitPositive ? 'text-success' : 'text-danger' }}">{{ $currency }} {{ number_format($profitData['net_profit'], 2) }}</h4>
                    <small class="fw-semibold {{ $isNetProfitPositive ? 'text-success' : 'text-danger' }}" style="font-size: 11px;">
                        {{ $isNetProfitPositive ? __('messages.net_profit_text') : __('messages.net_loss_text') }}
                    </small>
                </div>
            </div>
        </div>

        @if($profitShareEnabled)
        <!-- Profit Share Card -->
        <div class="{{ $cardCol }}">
            <div class="report-card p-3 d-flex align-items-center gap-3" style="border-left: 4px solid #9333ea;">
                <div class="stat-badge-icon" style="background-color: #f3e8ff; color: #9333ea;">
                    <i class="bi bi-diagram-3-fill"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('messages.profit_sharing') }} ({{ number_format($profitData['profit_share_percentage'], 1) }}%)</span>
                    <h4 class="mb-0 fw-extrabold" style="color: #9333ea;">{{ $currency }} {{ number_format($profitData['profit_share_amount'], 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">
                        {{ __('messages.retained_net_profit') }}: {{ $currency }} {{ number_format($profitData['net_profit_after_share'], 2) }}
                    </small>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- 2. REPORT FILTERS BAR -->
    <div class="filter-card p-3 p-lg-4 mb-4">
        <form action="{{ route('tenant.reports.profit') }}" method="GET" id="profitFilterForm">
            <div class="row g-3 align-items-end">
                <!-- Date Period -->
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-calendar3 me-1 text-primary"></i> {{ __('messages.date_period') }}</label>
                    <select name="date_range" id="date_range_select" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                        <option value="today" {{ ($filters['date_range'] ?? '') == 'today' ? 'selected' : '' }}>{{ __('messages.today') }}</option>
                        <option value="this_week" {{ ($filters['date_range'] ?? '') == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') }}</option>
                        <option value="this_month" {{ ($filters['date_range'] ?? 'this_month') == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') }}</option>
                        <option value="last_month" {{ ($filters['date_range'] ?? '') == 'last_month' ? 'selected' : '' }}>{{ __('messages.last_month') }}</option>
                        <option value="custom" {{ ($filters['date_range'] ?? '') == 'custom' ? 'selected' : '' }}>{{ __('messages.custom_range') }}</option>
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
                @if(count($branches) > 1)
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-geo-alt me-1 text-primary"></i> {{ __('messages.branch') }}</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">{{ __('messages.all_branches') }}</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Action Buttons -->
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                        <i class="bi bi-funnel me-1"></i> {{ __('messages.apply_filter') }}
                    </button>
                    <a href="{{ route('tenant.reports.profit') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- 3. FINANCIAL STATEMENT TABLE -->
    <div class="report-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-receipt-cutoff text-primary"></i> {{ __('messages.statement_of_profit_loss') }}
                </h5>
                <small class="text-muted">{{ __('messages.period') }}: {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'this_month')) }}</small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                <tbody>
                    <!-- REVENUE SECTION -->
                    <tr class="bg-light">
                        <td colspan="2" class="ps-4 py-3 fw-bold text-uppercase small text-primary" style="letter-spacing: 0.5px;">
                            <i class="bi bi-arrow-down-left-circle me-1"></i> 1. {{ __('messages.revenue_section') }}
                        </td>
                        <td class="text-end pe-4 py-3"></td>
                    </tr>
                    @if($showSales)
                    <tr>
                        <td class="ps-5 py-2.5">
                            <span>{{ __('messages.product_sales_revenue') }}</span>
                        </td>
                        <td class="text-end fw-semibold">
                            {{ number_format($profitData['product_revenue'], 2) }}
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>
                    @endif
                    @if($showServices)
                    <tr>
                        <td class="ps-5 py-2.5">
                            <span>{{ __('messages.service_revenue') }}</span>
                        </td>
                        <td class="text-end fw-semibold">
                            {{ number_format($profitData['service_revenue'], 2) }}
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>
                    @endif
                    <tr class="fw-bold border-bottom">
                        <td class="ps-5 py-3 text-primary">{{ __('messages.total_revenue_caps') }}</td>
                        <td class="text-end text-primary fs-6">{{ number_format($profitData['revenue'], 2) }} {{ $currency }}</td>
                        <td class="text-end pe-4"></td>
                    </tr>

                    <!-- COST OF SALES SECTION -->
                    <tr class="bg-light">
                        <td colspan="2" class="ps-4 py-3 fw-bold text-uppercase small text-danger" style="letter-spacing: 0.5px;">
                            <i class="bi bi-box-arrow-up-right me-1"></i> 2. {{ __('messages.cost_of_sales_services') }}
                        </td>
                        <td class="text-end pe-4 py-3"></td>
                    </tr>
                    @if($showSales)
                    <tr>
                        <td class="ps-5 py-2.5">
                            <span>{{ __('messages.cogs_desc') }}</span>
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            ({{ number_format($profitData['product_cogs'], 2) }})
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>
                    @endif
                    @if($showServices)
                    <tr onclick="window.location.href='{{ route('tenant.reports.service-costs', $filters) }}'" style="cursor: pointer;" class="report-hover-row">
                        <td class="ps-5 py-2.5">
                            <a href="{{ route('tenant.reports.service-costs', $filters) }}" class="text-decoration-none text-dark">
                                {{ __('messages.cost_of_services_materials') }}
                                <i class="bi bi-box-arrow-up-right ms-1 small opacity-50"></i>
                            </a>
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            ({{ number_format($profitData['service_cogs'], 2) }})
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>
                    @endif

                    <!-- GROSS PROFIT ROW -->
                    <tr class="table-secondary fw-bold" style="background-color: #f1f5f9;">
                        <td class="ps-4 py-3 fs-6">3. {{ __('messages.gross_profit_caps') }}</td>
                        <td></td>
                        <td class="text-end pe-4 py-3 fs-6 text-primary">
                            {{ number_format($profitData['gross_profit'], 2) }} {{ $currency }}
                        </td>
                    </tr>

                    <!-- OPERATING EXPENSES SECTION -->
                    <tr class="bg-light">
                        <td colspan="2" class="ps-4 py-3 fw-bold text-uppercase small text-warning" style="letter-spacing: 0.5px;">
                            <i class="bi bi-wallet2 me-1"></i> 4. {{ __('messages.operating_expenses_losses') }}
                        </td>
                        <td class="text-end pe-4 py-3"></td>
                    </tr>
                    <tr onclick="window.location.href='{{ route('tenant.reports.expenses', $filters) }}'" style="cursor: pointer;" class="report-hover-row">
                        <td class="ps-5 py-2.5">
                            <a href="{{ route('tenant.reports.expenses', $filters) }}" class="text-decoration-none text-dark">
                                {{ __('messages.admin_operating_expenses') }}
                                <i class="bi bi-box-arrow-up-right ms-1 small opacity-50"></i>
                            </a>
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            ({{ number_format($profitData['expenses'], 2) }})
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>
                    <tr onclick="window.location.href='{{ route('tenant.reports.adjustments', $filters) }}'" style="cursor: pointer;" class="report-hover-row">
                        <td class="ps-5 py-2.5">
                            <a href="{{ route('tenant.reports.adjustments', $filters) }}" class="text-decoration-none text-dark">
                                {{ __('messages.stock_adjustment_losses') }}
                                <i class="bi bi-box-arrow-up-right ms-1 small opacity-50"></i>
                            </a>
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            ({{ number_format($profitData['adjustment_losses'], 2) }})
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>

                    <!-- NET PROFIT / LOSS ROW -->
                    <tr class="fw-extrabold border-top border-3" style="background-color: {{ $isNetProfitPositive ? '#f0fdf4' : '#fef2f2' }};">
                        <td class="ps-4 py-4 fs-5 {{ $isNetProfitPositive ? 'text-success' : 'text-danger' }}">
                            5. {{ __('messages.net_profit_loss_caps') }} - {{ $isNetProfitPositive ? __('messages.net_profit_caps') : __('messages.net_loss_caps') }}
                        </td>
                        <td></td>
                        <td class="text-end pe-4 py-4 fs-4 {{ $isNetProfitPositive ? 'text-success' : 'text-danger' }}">
                            {{ number_format($profitData['net_profit'], 2) }} {{ $currency }}
                        </td>
                    </tr>

                    @if($profitShareEnabled)
                    <!-- PROFIT SHARING SECTION -->
                    <tr class="bg-light">
                        <td colspan="2" class="ps-4 py-3 fw-bold text-uppercase small text-purple" style="letter-spacing: 0.5px; color: #9333ea !important;">
                            <i class="bi bi-diagram-3-fill me-1"></i> 6. {{ __('messages.profit_share_section') }} ({{ number_format($profitData['profit_share_percentage'], 1) }}%)
                        </td>
                        <td class="text-end pe-4 py-3"></td>
                    </tr>
                    <tr>
                        <td class="ps-5 py-2.5">
                            <span>{{ __('messages.profit_share_amount') }} ({{ number_format($profitData['profit_share_percentage'], 1) }}%)</span>
                        </td>
                        <td class="text-end fw-semibold text-danger">
                            ({{ number_format($profitData['profit_share_amount'], 2) }})
                        </td>
                        <td class="text-end pe-4"></td>
                    </tr>
                    <tr class="fw-extrabold border-top border-3" style="background-color: #f3e8ff;">
                        <td class="ps-4 py-4 fs-5" style="color: #6b21a8;">
                            7. {{ __('messages.net_profit_after_share') }}
                        </td>
                        <td></td>
                        <td class="text-end pe-4 py-4 fs-4" style="color: #6b21a8;">
                            {{ number_format($profitData['net_profit_after_share'], 2) }} {{ $currency }}
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>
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