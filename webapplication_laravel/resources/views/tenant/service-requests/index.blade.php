@extends('layouts.business')

@section('title', __('messages.service_requests'))

@section('content')
@php
    $businessId = auth()->user()->business_id;
    $statsQuery = \App\Models\ServiceRequest::where('business_id', $businessId);
    if (isset($selectedBranch) && $selectedBranch) {
        $statsQuery->where('branch_id', $selectedBranch);
    }

    $totalRequestsCount = (clone $statsQuery)->count();
    $completedCount = (clone $statsQuery)->where('status', 'completed')->count();
    $inProgressCount = (clone $statsQuery)->where('status', 'in_progress')->count();
    $cancelledCount = (clone $statsQuery)->where('status', 'cancelled')->count();

@endphp

<style>
    .sr-payment-balance { min-width: 175px; padding: 12px 14px; border-radius: 10px; }
    .sr-payment-balance .sr-balance-amount { font-size: 1.1rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .sr-payment-balance .sr-balance-currency { font-size: .75rem; font-weight: 600; }

    :root {
        --sr-primary: #1264f4;
        --sr-success: #08a66c;
        --sr-warning: #fd7e14;
        --sr-danger: #ef3340;
        --sr-text-dark: #101828;
        --sr-text-muted: #64748b;
        --sr-border-color: #e2e8f0;
    }

    .sr-card {
        background: #ffffff;
        border: 1px solid var(--sr-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: visible;
    }
    .sr-card .table-responsive {
        overflow-x: auto;
        overflow-y: visible;
        border-radius: 12px;
    }
    @media (min-width: 992px) {
        .sr-card .table-responsive {
            overflow: visible;
        }
    }

    .sf-stat-card {
        background: #ffffff;
        border: 1px solid var(--sr-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.02);
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 20px;
        height: 100%;
    }

    .sf-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 1.25rem;
    }

    .sf-icon-blue { color: var(--sr-primary); background: #f0f6ff; }
    .sf-icon-green { color: var(--sr-success); background: #e8faf5; }
    .sf-icon-orange { color: var(--sr-warning); background: #fff8eb; }
    .sf-icon-red { color: var(--sr-danger); background: #fdefef; }

    .badge-status-completed {
        background-color: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-status-inprogress {
        background-color: #e0f2fe;
        color: #0369a1;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-status-cancelled {
        background-color: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-status-pending {
        background-color: #fef3c7;
        color: #b45309;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-paid-paid {
        background-color: #08a66c;
        color: white;
        font-weight: 700;
        font-size: 0.65rem;
        padding: 2px 8px;
        border-radius: 50px;
        text-transform: uppercase;
    }

    .badge-paid-partial {
        background-color: #fd7e14;
        color: white;
        font-weight: 700;
        font-size: 0.65rem;
        padding: 2px 8px;
        border-radius: 50px;
        text-transform: uppercase;
    }

    .badge-paid-due {
        background-color: #ef3340;
        color: white;
        font-weight: 700;
        font-size: 0.65rem;
        padding: 2px 8px;
        border-radius: 50px;
        text-transform: uppercase;
    }

    /* Dark Mode specific overrides */
    html[data-bs-theme="dark"] .sr-card,
    html[data-bs-theme="dark"] .sf-stat-card,
    html[data-bs-theme="dark"] .card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .text-dark,
    html[data-bs-theme="dark"] h3,
    html[data-bs-theme="dark"] h4,
    html[data-bs-theme="dark"] h5,
    html[data-bs-theme="dark"] h6,
    html[data-bs-theme="dark"] .fw-extrabold {
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .text-muted,
    html[data-bs-theme="dark"] small.text-muted {
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .table {
        color: #cbd5e1 !important;
        --bs-table-bg: transparent !important;
        --bs-table-hover-bg: #0f1a36 !important;
    }

    html[data-bs-theme="dark"] .table thead {
        background-color: #0e172e !important;
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .table tbody tr {
        border-bottom-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .btn-outline-secondary {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .btn-outline-secondary:hover {
        background-color: #1e293b !important;
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .sf-icon-blue { background: rgba(18, 100, 244, 0.15) !important; color: #3b82f6 !important; }
    html[data-bs-theme="dark"] .sf-icon-green { background: rgba(8, 166, 108, 0.15) !important; color: #10b981 !important; }
    html[data-bs-theme="dark"] .sf-icon-orange { background: rgba(253, 126, 20, 0.15) !important; color: #f59e0b !important; }
    html[data-bs-theme="dark"] .sf-icon-red { background: rgba(239, 51, 64, 0.15) !important; color: #ef4444 !important; }

    html[data-bs-theme="dark"] .text-success { color: #10b981 !important; }
    html[data-bs-theme="dark"] .text-warning { color: #f59e0b !important; }
    html[data-bs-theme="dark"] .text-danger { color: #ef4444 !important; }

    html[data-bs-theme="dark"] .bg-light {
        background-color: #0e172e !important;
    }

    html[data-bs-theme="dark"] .form-control,
    html[data-bs-theme="dark"] .form-select {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .form-control::placeholder {
        color: #64748b !important;
    }

    html[data-bs-theme="dark"] .modal-content {
        background-color: #0b1329 !important;
        color: #f8fafc !important;
        border: 1px solid #1e293b !important;
    }

    html[data-bs-theme="dark"] .modal-header,
    html[data-bs-theme="dark"] .modal-footer {
        border-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .dropdown-menu {
        background-color: #0b1329 !important;
        border: 1px solid #1e293b !important;
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .dropdown-item {
        color: #cbd5e1 !important;
    }

    html[data-bs-theme="dark"] .dropdown-item:hover {
        background-color: #1e293b !important;
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .dropdown-divider {
        border-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .badge-status-completed {
        background-color: rgba(16, 185, 129, 0.15) !important;
        color: #10b981 !important;
    }

    html[data-bs-theme="dark"] .badge-status-inprogress {
        background-color: rgba(59, 130, 246, 0.15) !important;
        color: #3b82f6 !important;
    }

    html[data-bs-theme="dark"] .badge-status-cancelled {
        background-color: rgba(239, 68, 68, 0.15) !important;
        color: #ef4444 !important;
    }

    html[data-bs-theme="dark"] .badge-status-pending {
        background-color: rgba(245, 158, 11, 0.15) !important;
        color: #f59e0b !important;
    }

    html[data-bs-theme="dark"] .badge-paid-paid {
        background-color: #10b981 !important;
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .badge-paid-partial {
        background-color: #f59e0b !important;
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .badge-paid-due {
        background-color: #ef4444 !important;
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .bg-white,
    html[data-bs-theme="dark"] .btn-outline-secondary.bg-white {
        background-color: #0b1329 !important;
    }
</style>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.service_requests') }}</h3>
        </div>

        <a href="{{ route('tenant.service-requests.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2.5 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-plus-lg"></i> {{ __('messages.create_request') }}
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>{{ session('success') }}</div>
</div>
@endif

<!-- Filter Card -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-3">
        <form action="{{ route('tenant.service-requests.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 mb-2">
                <label for="customer_search" class="form-label fw-semibold">{{ __('service_request_search.label') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" name="customer_search" id="customer_search" class="form-control" maxlength="150" value="{{ $customerSearch }}" placeholder="{{ __('service_request_search.placeholder') }}">
                </div>
                @error('customer_search')<div class="text-danger small">{{ $message }}</div>@enderror
                @if($selectedCustomer)
                    <input type="hidden" name="customer_id" value="{{ $selectedCustomer->id }}">
                    <div class="small mt-2">{{ __('messages.customer') }}: <strong>{{ $selectedCustomer->name }}</strong></div>
                @endif
            </div>
            <!-- Date Range -->
            <div class="col-lg-4 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 small fw-bold text-muted">{{ __('messages.from') }}</span>
                    <input type="date" name="start_date" class="form-control bg-light border-0 shadow-none" value="{{ request('start_date') }}" style="font-size: 0.85rem;">
                    <span class="input-group-text bg-light border-0 small fw-bold text-muted">{{ __('messages.to') }}</span>
                    <input type="date" name="end_date" class="form-control bg-light border-0 shadow-none" value="{{ request('end_date') }}" style="font-size: 0.85rem;">
                </div>
            </div>

            <!-- Status Filter -->
            <div class="col-lg-2 col-md-3">
                <select name="status" class="form-select bg-light border-0 shadow-none" style="font-weight: 500; font-size: 0.85rem;">
                    <option value="">{{ __('messages.all_statuses') }}</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>{{ __('messages.in_progress') }}</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>{{ __('messages.completed') }}</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                </select>
            </div>

            <!-- Priority Filter -->
            <div class="col-lg-2 col-md-3">
                <select name="priority" class="form-select bg-light border-0 shadow-none" style="font-weight: 500; font-size: 0.85rem;">
                    <option value="">{{ __('messages.all_priorities') }}</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>{{ __('messages.low') }}</option>
                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>{{ __('messages.medium') }}</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>{{ __('messages.high') }}</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="col-lg-2 ms-auto text-end d-flex gap-2">
                <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-outline-secondary px-3 py-2 border-0 bg-light" title="{{ __('messages.reset') }}">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
                <button type="submit" class="btn btn-primary flex-grow-1 border-0 shadow-sm fw-bold px-3 py-2" style="background-color: #1264f4; border-radius: 8px; font-size: 0.85rem;">
                    {{ __('messages.apply_filters') }}
                </button>
            </div>
        </form>
    </div>
</div>

@if($paymentSummary !== null)
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-2">{{ __('service_request_search.summary') }}</h5>
        <p class="text-muted small mb-3">{{ __('service_request_search.scope', ['count' => $paymentSummary['requests']]) }}</p>
        <div class="row g-3">
            @foreach(['billed' => 'text-primary', 'paid' => 'text-success', 'due' => 'text-danger'] as $key => $color)
            <div class="col-md-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted mb-1">{{ __('service_request_search.' . $key) }}</div>
                    <strong class="fs-4 {{ $color }}">{{ number_format($paymentSummary[$key], 2) }} <small class="fs-6">{{ business_setting('currency', 'TZS') }}</small></strong>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="d-flex flex-wrap gap-3 gap-md-4 text-muted small mb-3 px-1">
    <span>{{ __('messages.total_requests') }}: <strong class="text-body">{{ $totalRequestsCount }}</strong></span>
    <span>{{ __('messages.completed') }}: <strong class="text-body">{{ $completedCount }}</strong></span>
    <span>{{ __('messages.in_progress') }}: <strong class="text-body">{{ $inProgressCount }}</strong></span>
    <span>{{ __('messages.cancelled') }}: <strong class="text-body">{{ $cancelledCount }}</strong></span>
</div>

<!-- Table Card -->
<div class="sr-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3">{{ __('messages.request_details') }}</th>
                    <th class="py-3">{{ __('messages.customer_branch') }}</th>
                    <th class="py-3 text-center">{{ __('messages.requested_date') }}</th>
                    <th class="py-3 text-end">{{ __('service_request_search.billed') }}</th>
                    <th class="py-3 text-end">{{ __('service_request_search.due') }}</th>
                    <th class="py-3 text-center">{{ __('messages.status') }}</th>
                    <th class="text-end pe-4 py-3">{{ __('messages.manage') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                @php
                    // Determine icon and color based on service name
                    $serviceName = strtolower($req->service->name ?? '');
                    $icon = 'bi-wrench';
                    $iconColor = '#1264f4';
                    $bgColor = '#f0f6ff';
                    if (str_contains($serviceName, 'software') || str_contains($serviceName, 'web') || str_contains($serviceName, 'code') || str_contains($serviceName, 'dev')) {
                        $icon = 'bi-code-slash';
                        $iconColor = '#08a66c';
                        $bgColor = '#e8faf5';
                    } elseif (str_contains($serviceName, 'maintenance') || str_contains($serviceName, 'repair') || str_contains($serviceName, 'fix')) {
                        $icon = 'bi-gear';
                        $iconColor = '#fd7e14';
                        $bgColor = '#fff8eb';
                    } elseif (str_contains($serviceName, 'yebo') || str_contains($serviceName, 'hair') || str_contains($serviceName, 'salon')) {
                        $icon = 'bi-scissors';
                        $iconColor = '#7447ea';
                        $bgColor = '#f1ecff';
                    }

                    // Customer initials color logic
                    $custInitials = strtoupper(substr($req->customer->name ?? 'G', 0, 1));
                    $avatarBg = '#f0f6ff';
                    $avatarText = '#1264f4';
                    if (in_array($custInitials, ['A','B','C','D','E','F','G'])) {
                        $avatarBg = '#e8faf5';
                        $avatarText = '#08a66c';
                    } elseif (in_array($custInitials, ['H','I','J','K','L','M','N'])) {
                        $avatarBg = '#fff8eb';
                        $avatarText = '#fd7e14';
                    } elseif (in_array($custInitials, ['O','P','Q','R','S','T','U'])) {
                        $avatarBg = '#f1ecff';
                        $avatarText = '#7447ea';
                    }
                    $isFoodOrder = str_contains(strtolower($req->service->name ?? ''), 'food') || str_contains(strtolower($req->problem ?? ''), 'food') || str_contains(strtolower($req->problem ?? ''), 'room service');
                    $currency = business_setting('currency', 'TZS');
                    $finalBillVal = $req->final_customer_cost;
                    $remainingAmount = (float) $req->total_due_amount;
                    $receivedAmount = (float) $req->total_paid_amount;
                @endphp
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <div class="rounded-3 d-flex align-items-center justify-content-center me-3 shadow-xs" style="width: 44px; height: 44px; min-width: 44px; background-color: {{ $bgColor }}; color: {{ $iconColor }}; font-size: 1.15rem;">
                                <i class="bi {{ $isFoodOrder ? 'bi-egg-fried' : $icon }}"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold text-dark fs-15" style="font-size: 0.9rem;">
                                    @if($isFoodOrder)
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle me-1" style="font-size: 0.7rem;">🍲 Food Order</span>
                                    @endif
                                    {{ $req->service->name }}
                                </h6>
                                <span class="text-muted small fw-medium" style="font-size: 0.78rem;">#{{ $req->request_number }}</span>
                                @if($req->problem)
                                <p class="text-muted small mb-0 text-truncate" style="max-width: 220px;" title="{{ $req->problem }}">{{ $req->problem }}</p>
                                @endif
                                @if($req->target_date)
                                <div class="mt-1">
                                    <span class="badge bg-primary-soft text-primary border border-primary-subtle small" style="font-size: 0.7rem; padding: 2px 6px; border-radius: 4px;">
                                        Target: {{ $req->target_date->format('d M, Y') }}
                                    </span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 32px; height: 32px; min-width: 32px; background-color: {{ $avatarBg }}; color: {{ $avatarText }}; font-size: 0.75rem;">
                                {{ $custInitials }}
                            </div>
                            <div>
                                @if($req->customer)
                                <a href="{{ route('tenant.service-requests.index', array_merge(request()->except('page', 'customer_search', 'customer_id'), ['customer_id' => $req->customer_id])) }}" class="d-block fw-bold text-decoration-none">{{ $req->customer->name }}</a>
                                @if($req->customer->phone)<span class="d-block small text-muted">{{ $req->customer->phone }}</span>@endif
                                @if($req->customer->email)<span class="d-block small text-muted text-break">{{ $req->customer->email }}</span>@endif
                                @else
                                <span class="d-block fw-bold">{{ __('messages.guest_user') }}</span>
                                @endif
                                <span class="small text-muted" style="font-size: 0.75rem;"><i class="bi bi-building me-1"></i> {{ $req->branch->name ?? __('messages.main_branch') }}</span>
                            </div>
                        </div>
                        @if($isFoodOrder)
                        <div class="mt-1.5">
                            <span class="badge bg-success-subtle text-success border border-success-subtle small" style="font-size: 0.7rem; padding: 2px 6px; border-radius: 4px;">
                                🍲 Food / Room Service
                            </span>
                        </div>
                        @elseif($req->technicians->isNotEmpty())
                        <div class="mt-1.5 d-flex flex-wrap align-items-center gap-1">
                            <span class="small text-muted me-1" style="font-size: 0.7rem;">Technicians:</span>
                            @foreach($req->technicians as $tech)
                            <span class="badge bg-light text-dark border small" style="font-size: 0.65rem; border-radius: 4px; padding: 1px 5px;" title="{{ $tech->email }}">
                                {{ $tech->name }}
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="fw-bold text-dark d-block" style="font-size: 0.85rem;">{{ \Carbon\Carbon::parse($req->requested_date)->format('d M, Y') }}</span>
                        <span class="small text-muted" style="font-size: 0.75rem;">{{ \Carbon\Carbon::parse($req->requested_date)->format('h:i A') }}</span>
                    </td>
                    <td class="text-end">
                        <span class="fw-semibold">{{ number_format($finalBillVal, 2) }} {{ $currency }}</span>
                        @if($req->products->isNotEmpty())
                        <details class="small mt-1 text-start">
                            <summary class="text-primary" style="cursor: pointer;">{{ __('service_request_search.remaining_stock') }}</summary>
                            <div class="pt-2">@include('tenant.service-requests.partials.remaining-stock', ['req' => $req])</div>
                        </details>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="fw-semibold {{ $remainingAmount > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($remainingAmount, 2) }} {{ $currency }}
                        </div>
                        <div class="small text-muted">{{ __('service_request_search.paid') }}: {{ number_format($receivedAmount, 2) }}</div>
                    </td>
                    <td class="text-center">
                        <!-- Status Badge -->
                        <div class="mb-1.5">
                            @if($req->status === 'completed')
                                <span class="badge-status-completed" title="{{ __('service_request_show.completed_locked') }}"><i class="bi bi-lock-fill me-1"></i>Completed</span>
                            @elseif($req->status === 'in_progress')
                                <span class="badge-status-inprogress"><i class="bi bi-arrow-repeat me-1"></i>In Progress</span>
                            @elseif($req->status === 'cancelled')
                                <span class="badge-status-cancelled"><i class="bi bi-x me-1"></i>Cancelled</span>
                            @else
                                <span class="badge-status-pending"><i class="bi bi-clock me-1"></i>Pending</span>
                            @endif
                        </div>
                        <!-- Payment Status Badge -->
                        <div>
                            @if($req->payment_status === 'paid')
                                <span class="badge-paid-paid">Paid</span>
                            @elseif($req->payment_status === 'partial')
                                <span class="badge-paid-partial">Partial</span>
                            @else
                                <span class="badge-paid-due">Due</span>
                            @endif
                        </div>
                    </td>
                    <td class="text-end pe-4">
                        <div class="d-inline-flex align-items-center gap-2">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                View <i class="bi bi-chevron-down ms-0.5" style="font-size: 8px;"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border" style="z-index: 1060; border-radius: 10px;">
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.service-requests.show', $req->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-eye me-2 text-muted"></i> View Details
                                    </a>
                                </li>
                                @if($req->status === 'completed')
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-primary" href="{{ route('tenant.service-requests.invoice', $req->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-file-pdf me-2"></i> Download Invoice
                                    </a>
                                </li>
                                @endif
                                @if($req->sales->isNotEmpty() && (auth()->user()->hasPermission('view_sales') || auth()->user()->hasPermission('manage_sales')))
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-primary" href="{{ route('tenant.sales.show', $req->sales->first()->id) }}">
                                        <i class="bi bi-receipt me-2" aria-hidden="true"></i>{{ __('service_request_show.view_sale') }} · {{ $req->sales->first()->sale_no }}
                                    </a>
                                </li>
                                @endif
                                @if(in_array($req->status, ['pending', 'in_progress']) && !$isFoodOrder)
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-primary" href="{{ route('tenant.service-requests.dispatch-form', $req->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-person-plus me-2"></i> Assign Technicians
                                    </a>
                                </li>
                                @endif
                                @if($req->status === 'completed' && $req->payment_status !== 'paid')
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-success" href="#" data-bs-toggle="modal" data-bs-target="#recordPaymentModal" data-action-url="{{ route('tenant.service-requests.payment', $req->id) }}" data-req-no="{{ $req->request_number }}" data-cust-name="{{ $req->customer->name ?? 'Walk-in Customer' }}" data-srv-name="{{ $req->service->name }}" data-total-billed="{{ number_format($req->final_customer_cost, 2) }} TZS" data-paid-amount="{{ number_format($req->total_paid_amount, 2) }} TZS" data-remaining-due="{{ number_format($req->total_due_amount, 2) }} TZS" data-raw-due="{{ $req->total_due_amount }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-cash-coin me-2"></i> Record Payment
                                    </a>
                                </li>
                                @endif
                                @if($req->isCompleted() && $req->canUnlock(auth()->user()))
                                    <li>
                                        @include('tenant.service-requests.partials.unlock', ['lockedRequest' => $req, 'unlockButtonClass' => 'dropdown-item py-2 fw-semibold text-warning'])
                                    </li>
                                @endif
                                @if(!$req->isCompleted())
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.service-requests.edit', $req->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-pencil me-2 text-primary"></i> Edit Request & Costs
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                        @if(auth()->user()->isBusinessOwner())
                            <form action="{{ route('tenant.service-requests.destroy', $req->id) }}" method="POST"
                                onsubmit="return confirm(@js(__('messages.delete_service_request_confirm')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold" style="font-size: 0.8rem; border-radius: 6px;">
                                    <i class="bi bi-trash me-1" aria-hidden="true"></i> Delete
                                </button>
                            </form>
                        @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-5 text-center text-muted small">
                        <i class="bi bi-tools fs-1 opacity-25 d-block mb-3"></i>
                        <h5>{{ __('messages.no_service_requests_found') }}</h5>
                        <p class="text-muted small mb-0">{{ __('messages.create_service_request_to_get_started') }}</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($requests->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $requests->firstItem() }} to {{ $requests->lastItem() }} of {{ $requests->total() }} results
        </div>
        <div>
            {{ $requests->links('pagination::bootstrap-5') }}
        </div>
    </div>
    @endif
</div>

<!-- Record Payment Modal -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-labelledby="recordPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="record-payment-form" method="POST" action="">
                @csrf
                <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold text-dark" id="recordPaymentModalLabel">Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded-3 mb-4">
                        <table class="table table-borderless table-sm align-middle mb-0" style="font-size: 0.85rem;">
                            <tr>
                                <td class="text-muted ps-0">Request Number</td>
                                <td class="text-end fw-bold text-dark pe-0" id="payment-req-no">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Customer Name</td>
                                <td class="text-end fw-bold text-dark pe-0" id="payment-cust-name">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Service Required</td>
                                <td class="text-end fw-bold text-dark pe-0" id="payment-srv-name">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Total Billed</td>
                                <td class="text-end fw-extrabold text-primary pe-0" id="payment-total-billed">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Paid Amount</td>
                                <td class="text-end fw-semibold text-success pe-0" id="payment-paid-amount">-</td>
                            </tr>
                            <tr class="border-top">
                                <td class="text-muted ps-0 pt-2">Remaining Debt</td>
                                <td class="text-end fw-extrabold text-danger pe-0 pt-2" id="payment-remaining-due">-</td>
                            </tr>
                        </table>
                    </div>

                    <div class="mb-3">
                        <label for="payment_amount_input" class="form-label fw-semibold text-dark small">Payment Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text border-secondary-subtle bg-light fw-bold text-muted">TZS</span>
                            <input type="number" step="0.01" name="amount" id="payment_amount_input" class="form-control rounded-end-3 border-secondary-subtle fw-bold" style="font-size: 1.1rem; color: #1264f4;" required>
                        </div>
                        <div class="form-text text-muted small mt-2">Enter the amount paid by the customer for this service request.</div>
                    </div>
                    <div class="mb-3">
                        <label for="list-payment-method" class="form-label fw-semibold text-dark small">{{ __('messages.payment_method') }} <span class="text-danger">*</span></label>
                        @include('tenant.service-requests.partials.payment-method', ['paymentMethodId' => 'list-payment-method'])
                    </div>
                </div>
                <div class="modal-footer border-top-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold border-secondary-subtle text-dark rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 py-2.5 fw-bold rounded-3">
                        Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Record Payment Modal dynamic populate
        const recordPaymentModal = document.getElementById('recordPaymentModal');
        if (recordPaymentModal) {
            recordPaymentModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const actionUrl = button.getAttribute('data-action-url');
                const reqNo = button.getAttribute('data-req-no');
                const custName = button.getAttribute('data-cust-name');
                const srvName = button.getAttribute('data-srv-name');
                const totalBilled = button.getAttribute('data-total-billed');
                const paidAmount = button.getAttribute('data-paid-amount');
                const remainingDue = button.getAttribute('data-remaining-due');
                const rawDue = button.getAttribute('data-raw-due');

                const form = recordPaymentModal.querySelector('form');
                form.setAttribute('action', actionUrl);

                document.getElementById('payment-req-no').textContent = '#' + reqNo;
                document.getElementById('payment-cust-name').textContent = custName;
                document.getElementById('payment-srv-name').textContent = srvName;
                document.getElementById('payment-total-billed').textContent = totalBilled;
                document.getElementById('payment-paid-amount').textContent = paidAmount;
                document.getElementById('payment-remaining-due').textContent = remainingDue;

                const amountInput = document.getElementById('payment_amount_input');
                amountInput.value = parseFloat(rawDue) || 0;
                amountInput.setAttribute('max', rawDue);
            });
        }
    });
</script>
@endpush
@endsection
