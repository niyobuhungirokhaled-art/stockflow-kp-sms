@extends('layouts.business')

@section('title', __('messages.outstanding_due') . ' - ' . __('messages.sales_mgmt'))

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $totalDue = (float) ($summaryRow->total_due ?? 0);
    $totalBilled = (float) ($summaryRow->total_billed ?? 0);
    $totalCollected = (float) ($summaryRow->total_collected ?? 0);
    $invoicesCount = (int) ($summaryRow->invoices_count ?? 0);
    $unpaidCount = (int) ($summaryRow->unpaid_count ?? 0);
    $partialCount = (int) ($summaryRow->partial_count ?? 0);
    $customersCount = (int) ($summaryRow->customers_count ?? 0);
    $collectionRate = $totalBilled > 0 ? min(100, round(($totalCollected / $totalBilled) * 100)) : 0;
@endphp

<style>
    .due-sales-page {
        width: 100%;
        padding-bottom: 84px;
    }

    .due-sales-page .sales-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 14px;
    }

    .due-sales-page .sales-toolbar .sales-document-tabs {
        margin: 0 !important;
    }

    .due-sales-page .sales-toolbar .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 8px 16px !important;
        font-size: 13px !important;
        line-height: 20px;
        white-space: nowrap;
    }

    .due-sales-page .sales-document-tabs .btn-primary {
        background: #1264f4 !important;
        color: #fff !important;
    }

    .due-kpi-card {
        background: #ffffff;
        border: 1px solid #e6ebf2;
        border-radius: 14px;
        padding: 18px;
        height: 100%;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .due-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .due-card {
        background: #ffffff;
        border: 1px solid #e6ebf2;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .due-aging-pill {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border-radius: 9px;
        background: #f8fafc;
        border: 1px solid #e6ebf2;
        font-size: 12px;
    }

    .due-mobile-item {
        padding: 15px 16px;
        border-bottom: 1px solid #e6ebf2;
    }

    .due-mobile-item:last-child {
        border-bottom: 0;
    }

    .due-mobile-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px 12px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e6ebf2;
        font-size: 0.82rem;
    }

    html[data-bs-theme="dark"] .due-kpi-card,
    html[data-bs-theme="dark"] .due-card {
        background: #1e293b !important;
        border-color: #2e3d60 !important;
        color: #f8fafc;
    }

    html[data-bs-theme="dark"] .due-aging-pill {
        background: #151c2f;
        border-color: #2e3d60;
        color: #cbd5e1;
    }

    html[data-bs-theme="dark"] .due-mobile-item,
    html[data-bs-theme="dark"] .due-mobile-grid {
        border-color: #2e3d60 !important;
    }

    html[data-bs-theme="dark"] .due-sales-page {
        --due-muted: #aebed3;
        --due-blue: #86b9ff;
        --due-red: #ff9b9f;
        --due-green: #75d9ad;
        --due-yellow: #fbd477;
        color: #edf4ff;
    }
    html[data-bs-theme="dark"] .due-sales-page .text-dark { color: #edf4ff !important; }
    html[data-bs-theme="dark"] .due-sales-page .text-muted,
    html[data-bs-theme="dark"] .due-sales-page .text-secondary { color: var(--due-muted) !important; }
    html[data-bs-theme="dark"] .due-sales-page .text-primary { color: var(--due-blue) !important; }
    html[data-bs-theme="dark"] .due-sales-page .text-danger { color: var(--due-red) !important; }
    html[data-bs-theme="dark"] .due-sales-page .text-success { color: var(--due-green) !important; }
    html[data-bs-theme="dark"] .due-sales-page .text-warning { color: var(--due-yellow) !important; }
    html[data-bs-theme="dark"] .due-sales-page .badge { padding: .4em .65em; font-size: .72rem; }
    html[data-bs-theme="dark"] .due-sales-page .bg-danger-subtle { background-color: #512832 !important; }
    html[data-bs-theme="dark"] .due-sales-page .bg-warning-subtle { background-color: #51451f !important; }
    html[data-bs-theme="dark"] .due-sales-page .bg-success-subtle { background-color: #174735 !important; }
    html[data-bs-theme="dark"] .due-sales-page .bg-primary-subtle { background-color: #1d3e68 !important; }
    html[data-bs-theme="dark"] .due-sales-page .bg-secondary-subtle { background-color: #344256 !important; }
    html[data-bs-theme="dark"] .due-card .table {
        --bs-table-bg: #1e293b;
        --bs-table-color: #edf4ff;
        --bs-table-hover-bg: #283951;
        --bs-table-hover-color: #fff;
        --bs-table-border-color: #354862;
        color: var(--bs-table-color);
    }
    html[data-bs-theme="dark"] .due-card .table thead th {
        background: #151f33 !important;
        color: var(--due-muted) !important;
        border-color: #354862 !important;
    }
    html[data-bs-theme="dark"] .due-card .table tbody td { border-color: #354862 !important; }
    html[data-bs-theme="dark"] .due-sales-page .form-control,
    html[data-bs-theme="dark"] .due-sales-page .form-select,
    html[data-bs-theme="dark"] .due-sales-page .input-group-text {
        background-color: #111d31 !important;
        border-color: #455875 !important;
        color: #edf4ff !important;
    }
    html[data-bs-theme="dark"] .due-sales-page .form-control::placeholder { color: #a1b2c9; opacity: 1; }
    html[data-bs-theme="dark"] .due-sales-page .form-control:focus,
    html[data-bs-theme="dark"] .due-sales-page .form-select:focus { border-color: #86b9ff !important; box-shadow: 0 0 0 .2rem rgba(96, 165, 250, .25); }
    html[data-bs-theme="dark"] .due-sales-page .border-top,
    html[data-bs-theme="dark"] .due-sales-page .border-bottom { border-color: #354862 !important; }

    @media (max-width: 575.98px) {
        .due-sales-page .sales-toolbar {
            align-items: stretch;
            gap: 10px;
        }
        .due-sales-page .sales-toolbar .sales-document-tabs,
        .due-sales-page .sales-toolbar .page-actions {
            width: 100%;
        }
        .due-sales-page .sales-toolbar .sales-document-tabs .btn {
            flex: 1 1 auto;
            padding: 7px 10px !important;
        }
        .due-sales-page .sales-toolbar .page-actions .btn {
            width: 100%;
        }
    }
</style>

<div class="due-sales-page">
    <div class="mb-2">
        <h3 class="mb-1 fw-bold text-dark" style="font-size: 26px; letter-spacing: -0.5px;">
            {{ __('messages.outstanding_due') }}
        </h3>
        <p class="text-muted mb-0" style="font-size: 14px;">
            Track unpaid and partially paid invoices, monitor aging balances, and collect payments quickly.
        </p>
    </div>

    <div class="sales-toolbar mb-4">
        @include('tenant.sales.partials.document-tabs', ['salesListRoute' => 'tenant.sales.index', 'isProformaList' => false])

        <div class="page-actions d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold d-flex align-items-center gap-2" style="background-color: #1264f4; border-color: #1264f4;">
                <i class="bi bi-plus-lg"></i> {{ __('messages.new_sale') ?? 'New Sale' }}
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="due-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Total Outstanding Due</div>
                        <h3 class="mb-1 fw-extrabold text-danger mt-1" style="font-size: 1.45rem;">{{ number_format($totalDue, 2) }}</h3>
                        <div class="text-muted small">{{ $currency }} across {{ $invoicesCount }} invoice{{ $invoicesCount === 1 ? '' : 's' }}</div>
                    </div>
                    <div class="due-kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-exclamation-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="due-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="w-100">
                        <div class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Collected on Due Sales</div>
                        <h3 class="mb-1 fw-extrabold text-success mt-1" style="font-size: 1.45rem;">{{ number_format($totalCollected, 2) }}</h3>
                        <div class="d-flex justify-content-between align-items-center text-muted small mb-1">
                            <span>{{ $currency }}</span>
                            <span class="fw-semibold text-success">{{ $collectionRate }}% paid</span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-success" style="width: {{ $collectionRate }}%"></div>
                        </div>
                    </div>
                    <div class="due-kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="due-kpi-card">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">Invoice Breakdown</div>
                        <h3 class="mb-1 fw-extrabold text-dark mt-1" style="font-size: 1.45rem;">{{ $invoicesCount }}</h3>
                        <div class="d-flex flex-wrap gap-2 mt-1">
                            <span class="badge bg-danger-subtle text-danger rounded-pill">{{ $unpaidCount }} Unpaid</span>
                            <span class="badge bg-warning-subtle text-warning rounded-pill">{{ $partialCount }} Partial</span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $customersCount }} Customers</span>
                        </div>
                    </div>
                    <div class="due-kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="due-kpi-card">
                <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.5px;">Due Aging Breakdown</div>
                <div class="d-flex flex-column gap-1">
                    <div class="due-aging-pill">
                        <span class="text-muted">0–7 days</span>
                        <span class="fw-bold text-dark">{{ $currency }} {{ number_format($aging['0_7'], 2) }}</span>
                    </div>
                    <div class="due-aging-pill">
                        <span class="text-warning fw-semibold">8–30 days</span>
                        <span class="fw-bold text-warning">{{ $currency }} {{ number_format($aging['8_30'], 2) }}</span>
                    </div>
                    <div class="due-aging-pill">
                        <span class="text-danger fw-semibold">31+ days</span>
                        <span class="fw-bold text-danger">{{ $currency }} {{ number_format($aging['31_plus'], 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="due-card mb-4">
        <div class="p-3">
            <form action="{{ route('tenant.sales.due') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Invoice #, customer, phone...">
                    </div>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Due (Unpaid &amp; Partial)</option>
                        <option value="due" @selected(request('status') === 'due')>Unpaid Only</option>
                        <option value="partial" @selected(request('status') === 'partial')>Partial Only</option>
                    </select>
                </div>

                @if(!auth()->user()->isSeller() && $branches->count() > 1)
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Branch</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Period</label>
                    <select name="date_range" class="form-select form-select-sm">
                        <option value="">All Dates</option>
                        <option value="today" @selected(request('date_range') === 'today')>Today</option>
                        <option value="yesterday" @selected(request('date_range') === 'yesterday')>Yesterday</option>
                        <option value="this_week" @selected(request('date_range') === 'this_week')>This Week</option>
                        <option value="last_7_days" @selected(request('date_range') === 'last_7_days')>Last 7 Days</option>
                        <option value="this_month" @selected(request('date_range') === 'this_month')>This Month</option>
                        <option value="last_month" @selected(request('date_range') === 'last_month')>Last Month</option>
                        <option value="last_30_days" @selected(request('date_range') === 'last_30_days')>Last 30 Days</option>
                        <option value="this_year" @selected(request('date_range') === 'this_year')>This Year</option>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Sort By</label>
                    <select name="sort" class="form-select form-select-sm">
                        <option value="newest" @selected($sort === 'newest')>Newest First</option>
                        <option value="due_desc" @selected($sort === 'due_desc')>Highest Balance</option>
                        <option value="oldest" @selected($sort === 'oldest')>Oldest First</option>
                    </select>
                </div>

                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">
                        <i class="bi bi-funnel me-1"></i>Apply
                    </button>
                    @if(request()->hasAny(['search', 'status', 'branch_id', 'date_range', 'sort']))
                        <a href="{{ route('tenant.sales.due') }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Due Sales List -->
    <div class="due-card">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark" style="font-size: 1rem;">Due Invoices</h5>
                <small class="text-muted">Showing {{ $sales->firstItem() ?? 0 }}–{{ $sales->lastItem() ?? 0 }} of {{ $sales->total() }} invoices with outstanding balance</small>
            </div>
        </div>

        <!-- Desktop Table -->
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Invoice</th>
                        <th>Date / Age</th>
                        <th>Customer</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance Due</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        @php
                            $daysOld = max(0, (int) $sale->sale_date->startOfDay()->diffInDays(now()->startOfDay()));
                            $ageBadgeClass = $daysOld >= 31 ? 'bg-danger-subtle text-danger' : ($daysOld >= 8 ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary');
                            $customerPhone = $sale->customer?->phone ? preg_replace('/\D+/', '', $sale->customer->phone) : null;
                            if ($customerPhone && str_starts_with($customerPhone, '0')) {
                                $customerPhone = '255' . substr($customerPhone, 1);
                            }
                            $waText = rawurlencode(implode("\n", [
                                'Hello ' . ($sale->customer?->name ?? 'Customer') . ',',
                                'Friendly reminder for Invoice ' . $sale->sale_no . ' (' . $sale->sale_date->format('d M Y') . ').',
                                'Total: ' . $currency . ' ' . number_format((float) $sale->total, 2),
                                'Paid: ' . $currency . ' ' . number_format((float) $sale->paid_amount, 2),
                                'Outstanding Balance: ' . $currency . ' ' . number_format((float) $sale->due_amount, 2),
                            ]));
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('tenant.sales.show', $sale) }}" class="fw-bold text-primary text-decoration-none">{{ $sale->sale_no }}</a>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $sale->sale_date->format('d M Y') }}</div>
                                <span class="badge {{ $ageBadgeClass }} rounded-pill" style="font-size: 10px;">{{ $daysOld }}d ago</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $sale->customer?->name ?? 'Walk-in Customer' }}</div>
                                @if($sale->customer?->phone)
                                    <small class="text-muted">{{ $sale->customer->phone }}</small>
                                @endif
                            </td>
                            <td>{{ $sale->branch?->name ?? '-' }}</td>
                            <td>
                                @if($sale->payment_status === 'partial')
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-2.5 py-1">Partial</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1">Unpaid</span>
                                @endif
                            </td>
                            <td class="text-end">{{ $currency }} {{ number_format((float) $sale->total, 2) }}</td>
                            <td class="text-end text-success">{{ $currency }} {{ number_format((float) $sale->paid_amount, 2) }}</td>
                            <td class="text-end fw-bold text-danger">{{ $currency }} {{ number_format((float) $sale->due_amount, 2) }}</td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('tenant.sales.payments.create', $sale->id) }}" class="btn btn-sm btn-success fw-semibold">
                                        <i class="bi bi-wallet2 me-1"></i>Pay
                                    </a>
                                    @if($customerPhone)
                                        <a href="https://wa.me/{{ $customerPhone }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="Send WhatsApp Reminder">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('tenant.sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary" title="View Invoice">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                                <div class="fw-semibold text-dark">No outstanding due sales found</div>
                                <small>All matching invoices are fully paid.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="d-md-none">
            @forelse($sales as $sale)
                @php
                    $daysOld = max(0, (int) $sale->sale_date->startOfDay()->diffInDays(now()->startOfDay()));
                    $ageBadgeClass = $daysOld >= 31 ? 'bg-danger-subtle text-danger' : ($daysOld >= 8 ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary');
                    $customerPhone = $sale->customer?->phone ? preg_replace('/\D+/', '', $sale->customer->phone) : null;
                    if ($customerPhone && str_starts_with($customerPhone, '0')) {
                        $customerPhone = '255' . substr($customerPhone, 1);
                    }
                    $waText = rawurlencode(implode("\n", [
                        'Hello ' . ($sale->customer?->name ?? 'Customer') . ',',
                        'Friendly reminder for Invoice ' . $sale->sale_no . ' (' . $sale->sale_date->format('d M Y') . ').',
                        'Total: ' . $currency . ' ' . number_format((float) $sale->total, 2),
                        'Paid: ' . $currency . ' ' . number_format((float) $sale->paid_amount, 2),
                        'Outstanding Balance: ' . $currency . ' ' . number_format((float) $sale->due_amount, 2),
                    ]));
                @endphp
                <div class="due-mobile-item">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <a href="{{ route('tenant.sales.show', $sale) }}" class="fw-bold text-primary text-decoration-none">{{ $sale->sale_no }}</a>
                            <div class="fw-semibold text-dark mt-1">{{ $sale->customer?->name ?? 'Walk-in Customer' }}</div>
                            <div class="text-muted" style="font-size: 12px;">
                                {{ $sale->sale_date->format('d M Y') }} • {{ $sale->branch?->name ?? '-' }}
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge {{ $sale->payment_status === 'partial' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger' }} rounded-pill mb-1">
                                {{ $sale->payment_status === 'partial' ? 'Partial' : 'Unpaid' }}
                            </span>
                            <div>
                                <span class="badge {{ $ageBadgeClass }} rounded-pill" style="font-size: 10px;">{{ $daysOld }}d ago</span>
                            </div>
                        </div>
                    </div>

                    <div class="due-mobile-grid">
                        <div>
                            <span class="text-muted d-block" style="font-size: 11px;">Total</span>
                            <span class="fw-semibold">{{ $currency }} {{ number_format((float) $sale->total, 2) }}</span>
                        </div>
                        <div>
                            <span class="text-muted d-block" style="font-size: 11px;">Paid</span>
                            <span class="fw-semibold text-success">{{ $currency }} {{ number_format((float) $sale->paid_amount, 2) }}</span>
                        </div>
                        <div class="col-span-2" style="grid-column: span 2;">
                            <span class="text-muted d-block" style="font-size: 11px;">Balance Due</span>
                            <span class="fw-extrabold text-danger fs-6">{{ $currency }} {{ number_format((float) $sale->due_amount, 2) }}</span>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('tenant.sales.payments.create', $sale->id) }}" class="btn btn-sm btn-success fw-semibold flex-grow-1">
                            <i class="bi bi-wallet2 me-1"></i>Record Payment
                        </a>
                        @if($customerPhone)
                            <a href="https://wa.me/{{ $customerPhone }}?text={{ $waText }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="WhatsApp Reminder">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        @endif
                        <a href="{{ route('tenant.sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary" title="View Invoice">
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 px-3 text-muted">
                    <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                    <div class="fw-semibold text-dark">No outstanding due sales found</div>
                    <small>All matching invoices are fully paid.</small>
                </div>
            @endforelse
        </div>

        @if($sales->hasPages())
            <div class="p-3 border-top">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
