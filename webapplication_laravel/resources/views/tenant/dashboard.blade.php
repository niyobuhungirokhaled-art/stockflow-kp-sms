@extends('layouts.business')

@section('title', $isGuestLounge ? __('messages.hotel_guest_lounge_dashboard') : __('messages.dashboard'))

@section('content')
@if($dashboardRestricted ?? false)
<div class="card border-0 shadow-sm p-4">
    <h3>{{ __('messages.dashboard') }}</h3>
    <p class="text-muted mb-0">{{ __('messages.dashboard_permission_required') }}</p>
</div>
@else
@include('tenant.expenses.dashboard_reminders')
<style>
    /* Clean Enterprise Dashboard Styles (StockFlowKP Design System) */
    :root {
        --dash-card-bg: #ffffff;
        --dash-card-border: #e6ebf2;
        --dash-card-hover: #cbd5e1;
        --dash-inner-bg: #f8fafc;
        --dash-inner-border: #e2e8f0;
        --dash-title-color: #0f172a;
        --dash-sub-color: #64748b;
        --dash-text-body: #334155;
        --dash-kpi-val: #0f172a;
    }

    html[data-bs-theme="dark"] {
        --dash-card-bg: #0b1329;
        --dash-card-border: #1e293b;
        --dash-card-hover: #334155;
        --dash-inner-bg: #0e172e;
        --dash-inner-border: #1e293b;
        --dash-title-color: #f8fafc;
        --dash-sub-color: #94a3b8;
        --dash-text-body: #cbd5e1;
        --dash-kpi-val: #ffffff;
    }

    .dash-card {
        background: var(--dash-card-bg) !important;
        border: 1px solid var(--dash-card-border) !important;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .dash-card:hover {
        border-color: var(--dash-card-hover) !important;
    }
    .dash-kpi-card {
        background: var(--dash-card-bg) !important;
        border: 1px solid var(--dash-card-border) !important;
        border-radius: 12px;
        padding: 1.25rem 1.35rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }
    .dash-kpi-card:hover {
        border-color: var(--dash-card-hover) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        transform: translateY(-2px);
    }
    .dash-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 9px;
        display: grid;
        place-items: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .dash-kpi-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--dash-sub-color) !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .dash-kpi-value {
        font-size: 1.6rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--dash-kpi-val);
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .dash-kpi-meta {
        font-size: 0.78rem;
        color: var(--dash-sub-color);
    }
    .dash-kpi-link {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--bs-primary);
        text-decoration: none;
    }
    .dash-kpi-link:hover {
        text-decoration: underline;
    }
    .dash-inner-box {
        background: var(--dash-inner-bg) !important;
        border: 1px solid var(--dash-inner-border) !important;
        border-radius: 8px;
    }

    .workstation-card {
        background: #131b2e;
        border: 1px solid #1e293b;
        color: #f8fafc;
        border-radius: 16px;
        transition: background 0.3s ease, border-color 0.3s ease, color 0.3s ease;
    }
    .workstation-card .text-main {
        color: #f8fafc !important;
    }
    .workstation-card .text-sub {
        color: #94a3b8 !important;
    }
    .workstation-subcard {
        background: #0f172a;
        border: 1px solid #1e293b;
        border-radius: 14px;
        padding: 1rem;
    }
    .workstation-table {
        color: #f8fafc;
    }
    .workstation-table th {
        background: #0f172a;
        color: #94a3b8;
        border-bottom: 1px solid #1e293b;
    }
    .workstation-table td {
        border-bottom: 1px solid #1e293b;
    }

    /* Light Theme Adaptive Overrides */
    html[data-bs-theme="light"] .workstation-card {
        background: #ffffff !important;
        border-color: #cbd5e1 !important;
        color: #0f172a !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05) !important;
    }
    html[data-bs-theme="light"] .workstation-card .text-main {
        color: #0f172a !important;
    }
    html[data-bs-theme="light"] .workstation-card .text-sub {
        color: #64748b !important;
    }
    html[data-bs-theme="light"] .workstation-subcard {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
    }
    html[data-bs-theme="light"] .workstation-table {
        color: #0f172a !important;
    }
    html[data-bs-theme="light"] .workstation-table th {
        background: #f1f5f9 !important;
        color: #475569 !important;
        border-bottom-color: #cbd5e1 !important;
    }
    html[data-bs-theme="light"] .workstation-table td {
        border-bottom-color: #e2e8f0 !important;
    }
</style>

@php
    $user = auth()->user();
    $userName = $user->name ?? 'User';
    $firstName = explode(' ', trim($userName))[0] ?? $userName;
    $currency = business_setting('currency', 'TZS');
    $canSeeSales = $user->hasPermission('view_sales') || $user->hasPermission('manage_sales');
    $canSeeProfit = $user->hasPermission('view_profit_loss') || $user->hasPermission('view_reports');
    $canSeeCustomers = $user->hasPermission('view_customers') || $user->hasPermission('manage_customers');
    $canSeeInventory = $user->hasPermission('view_products') || $user->hasPermission('manage_products');
@endphp

@if(in_array(($userRole ?? ''), ['housekeeper', 'maintenance']))
    @if(($userRole ?? '') === 'housekeeper')
    <!-- Housekeeper Dedicated Workstation Dashboard -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 workstation-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="fw-bold mb-1 text-main">
                    <i class="bi bi-brush text-primary me-2"></i>{{ __('messages.housekeeping_workstation') }} — {{ $firstName }} 🧹
                </h3>
                <p class="small mb-0 text-sub">{{ __('messages.housekeeping_workstation_desc') }}</p>
            </div>
            <a href="{{ route('tenant.housekeeping.index') }}" class="btn btn-primary rounded-pill px-4 py-2 font-semibold shadow-sm">
                <i class="bi bi-list-task me-1"></i> {{ __('messages.housekeeping_management') }}
            </a>
        </div>

        <div class="row g-3 mt-3">
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-warning small fw-bold text-uppercase">{{ __('messages.pending_clean') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $housekeepingPending }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-info small fw-bold text-uppercase">{{ __('messages.in_progress') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $housekeepingInProgress }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-danger small fw-bold text-uppercase">{{ __('messages.dirty_rooms') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $dirtyRoomsCount }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-success small fw-bold text-uppercase">{{ __('messages.clean_and_ready') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $availableRoomsCount }}</div>
                </div>
            </div>
        </div>

        @if(isset($myHousekeepingTasks) && $myHousekeepingTasks->count() > 0)
        <div class="mt-4 pt-3 border-top" style="border-color: rgba(148, 163, 184, 0.2) !important;">
            <h5 class="fw-bold mb-3 text-main"><i class="bi bi-person-check me-2 text-primary"></i>{{ __('messages.my_assigned_cleaning_tasks') }}</h5>
            <div class="table-responsive">
                <table class="table align-middle mb-0 workstation-table">
                    <thead>
                        <tr>
                            <th>{{ __('messages.room') }}</th>
                            <th>{{ __('messages.task_type') }}</th>
                            <th>{{ __('messages.priority') }}</th>
                            <th>{{ __('messages.status') }}</th>
                            <th class="text-end">{{ __('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($myHousekeepingTasks as $task)
                        <tr>
                            <td class="fw-bold text-main">{{ __('messages.room') }} {{ $task->room->room_number ?? 'N/A' }}</td>
                            <td><span class="badge bg-primary text-uppercase">{{ str_replace('_', ' ', $task->task_type) }}</span></td>
                            <td><span class="badge bg-danger">{{ strtoupper($task->priority) }}</span></td>
                            <td><span class="badge bg-warning text-dark">{{ ucfirst($task->status) }}</span></td>
                            <td class="text-end">
                                <form action="{{ route('tenant.housekeeping.update-status', $task->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    @if($task->status === 'pending')
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit" class="btn btn-sm btn-info rounded-pill px-3 fw-bold shadow-sm"><i class="bi bi-play-fill me-1"></i> {{ __('messages.start') }}</button>
                                    @else
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-sm"><i class="bi bi-check-lg me-1"></i> {{ __('messages.mark_clean') }}</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    @elseif(($userRole ?? '') === 'maintenance')
    <!-- Maintenance Dedicated Workstation Dashboard -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 workstation-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="fw-bold mb-1 text-main">
                    <i class="bi bi-tools text-danger me-2"></i>{{ __('messages.maintenance_workstation') }} — {{ $firstName }} 🔧
                </h3>
                <p class="small mb-0 text-sub">{{ __('messages.maintenance_workstation_desc') }}</p>
            </div>
            <a href="{{ route('tenant.maintenance.index') }}" class="btn btn-danger rounded-pill px-4 py-2 font-semibold shadow-sm">
                <i class="bi bi-wrench me-1"></i> {{ __('messages.maintenance_management') }}
            </a>
        </div>

        <div class="row g-3 mt-3">
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-danger small fw-bold text-uppercase">{{ __('messages.pending_repairs') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $maintenancePending }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-info small fw-bold text-uppercase">{{ __('messages.in_repair') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $maintenanceInProgress }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-warning small fw-bold text-uppercase">{{ __('messages.maintenance_rooms') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $maintenanceRoomsCount }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 workstation-subcard text-center">
                    <div class="text-success small fw-bold text-uppercase">{{ __('messages.available_rooms') }}</div>
                    <div class="fs-2 fw-bold text-main">{{ $availableRoomsCount }}</div>
                </div>
            </div>
        </div>

        @if(isset($myMaintenanceRequests) && $myMaintenanceRequests->count() > 0)
        <div class="mt-4 pt-3 border-top" style="border-color: rgba(148, 163, 184, 0.2) !important;">
            <h5 class="fw-bold mb-3 text-main"><i class="bi bi-wrench me-2 text-danger"></i>{{ __('messages.my_assigned_maintenance_tasks') }}</h5>
            <div class="table-responsive">
                <table class="table align-middle mb-0 workstation-table">
                    <thead>
                        <tr>
                            <th>{{ __('messages.location_room') }}</th>
                            <th>{{ __('messages.category') }}</th>
                            <th>{{ __('messages.problem_details') }}</th>
                            <th>{{ __('messages.status') }}</th>
                            <th class="text-end">{{ __('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($myMaintenanceRequests as $item)
                        <tr>
                            <td class="fw-bold text-main">{{ $item->room ? __('messages.room') . ' ' . $item->room->room_number : ($item->area ?: 'General Facility') }}</td>
                            <td><span class="badge bg-secondary text-uppercase">{{ $item->category }}</span></td>
                            <td class="small text-main">{{ Str::limit($item->problem_description, 50) }}</td>
                            <td><span class="badge bg-danger">{{ ucfirst($item->status) }}</span></td>
                            <td class="text-end">
                                <form action="{{ route('tenant.maintenance.update-status', $item->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    @if($item->status === 'pending')
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit" class="btn btn-sm btn-info rounded-pill px-3 fw-bold shadow-sm"><i class="bi bi-play-fill me-1"></i> {{ __('messages.start_repair') }}</button>
                                    @else
                                        <input type="hidden" name="status" value="resolved">
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-sm"><i class="bi bi-check-lg me-1"></i> {{ __('messages.mark_fixed') }}</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    @endif
@else
    @if($isGuestLounge)
    @php
        $isOwner = $user->isBusinessOwner();
        $canViewReservations = $isOwner || $user->hasPermission('view_reservations') || $user->hasPermission('manage_reservations') || $user->hasPermission('create_reservations');
        $canViewRooms = $isOwner || $user->hasPermission('view_rooms') || $user->hasPermission('manage_rooms') || $user->hasPermission('create_rooms') || $user->hasPermission('view_occupancy_reports');
        $canViewFinancials = $isOwner || $user->hasPermission('view_reports') || $user->hasPermission('view_profit_loss') || $user->hasPermission('view_sales') || $user->hasPermission('view_expenses');
        $canViewCheckins = $isOwner || $user->hasPermission('view_checkins') || $user->hasPermission('manage_checkins') || $user->hasPermission('create_checkins') || $user->hasPermission('manage_checkins_full');
        $canViewCheckouts = $isOwner || $user->hasPermission('view_checkouts') || $user->hasPermission('manage_checkouts') || $user->hasPermission('create_checkouts') || $user->hasPermission('manage_checkouts_full');
        $canViewHousekeeping = $isOwner || $user->hasPermission('manage_housekeeping');
        $canViewMaintenance = $isOwner || $user->hasPermission('manage_maintenance');
        $hasAnyPermission = $isOwner || $canViewReservations || $canViewRooms || $canViewFinancials || $canViewCheckins || $canViewCheckouts || $canViewHousekeeping || $canViewMaintenance || $user->hasPermission('view_dashboard');

        $visibleKpiCount = 0;
        if ($canViewRooms) $visibleKpiCount++;
        if ($canViewFinancials) $visibleKpiCount++;
        if ($canViewCheckins) $visibleKpiCount++;
        if ($canViewCheckouts) $visibleKpiCount++;

        $kpiColClass = match($visibleKpiCount) {
            1 => 'col-12',
            2 => 'col-12 col-md-6',
            3 => 'col-12 col-md-4',
            4 => 'col-12 col-sm-6 col-md-3',
            default => 'col-12 col-sm-6 col-xl-2-4'
        };

    @endphp

    @if(!$hasAnyPermission)
    <div class="dash-card p-5 text-center my-4 border-warning shadow-sm">
        <div class="dash-kpi-icon bg-warning-subtle text-warning mx-auto mb-3" style="width: 60px; height: 60px; font-size: 28px; border-radius: 14px;">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h4 class="dash-title fw-bold mb-2">{{ __('messages.no_permissions_assigned_title') }}</h4>
        <p class="dash-sub mx-auto mb-4" style="max-width: 520px; font-size: 0.95rem;">
            {{ __('messages.no_permissions_assigned_desc') }}
        </p>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 dash-inner-box rounded-pill font-micro">
            <i class="bi bi-info-circle text-primary me-1"></i>
            <span>{{ __('messages.role_label') }}: <strong style="color: var(--dash-title-color);">{{ auth()->user()->display_role }}</strong></span>
        </div>
    </div>
    @endif

    <!-- Top Header Banner -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h3 class="dash-title mb-1 d-flex align-items-center flex-wrap gap-2">
                <span>{{ now()->hour < 12 ? __('messages.good_morning') : (now()->hour < 18 ? __('messages.good_afternoon') : __('messages.good_evening')) }}, {{ $firstName }}!</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-7 fw-semibold px-2.5 py-1">
                    {{ auth()->user()->display_role }}
                </span>
            </h3>
            <p class="dash-sub mb-0">
                {{ __('messages.showing_metrics_for') }} <strong style="color: var(--dash-title-color);">{{ $targetDateLabel ?? ('Today (' . now()->format('d M Y') . ')') }}</strong>
                @if(auth()->user()->branch)
                    <span class="mx-1">·</span> <i class="bi bi-geo-alt me-0.5"></i>{{ auth()->user()->branch->name }}
                @endif
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- Date Filter Dropdown -->
            <div class="dropdown">
                <button class="btn btn-sm dash-inner-box d-flex align-items-center gap-2 px-3 py-2 dropdown-toggle shadow-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--dash-text-body); font-weight: 500;">
                    <i class="bi bi-calendar3 text-muted"></i>
                    <span>{{ $targetDateLabel ?? ('Today (' . now()->format('d M Y') . ')') }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="background: var(--dash-card-bg); border-color: var(--dash-card-border) !important;">
                    <li><a class="dropdown-item small py-2 {{ ($selectedDateFilter ?? 'today') === 'today' ? 'active' : '' }}" href="{{ route('tenant.dashboard', ['date' => 'today']) }}"><i class="bi bi-calendar-event me-2"></i>{{ __('messages.today') }}</a></li>
                    <li><a class="dropdown-item small py-2 {{ ($selectedDateFilter ?? 'today') === 'yesterday' ? 'active' : '' }}" href="{{ route('tenant.dashboard', ['date' => 'yesterday']) }}"><i class="bi bi-clock-history me-2"></i>{{ __('messages.yesterday') }}</a></li>
                </ul>
            </div>

            @if($canViewReservations)
            <!-- New Reservation Quick Button -->
            <a href="{{ route('tenant.reservations-hotel.create') }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 px-3 py-2 fw-semibold rounded-3 shadow-sm">
                <i class="bi bi-plus-lg"></i>
                <span>{{ __('messages.new_reservation') }}</span>
            </a>
            @endif
        </div>
    </div>

    @if($user->isBusinessOwner()
        && in_array($subscription?->status, ['active', 'trial'], true)
        && $subscriptionDaysRemaining !== null
        && $subscriptionDaysRemaining >= 0
        && $subscriptionDaysRemaining <= 5)
    <div class="alert alert-warning border-0 rounded-3 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 px-3 px-md-4 py-3 mb-4">
        <div class="d-flex align-items-start gap-3">
            <span class="d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis flex-shrink-0" style="width: 42px; height: 42px;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </span>
            <div>
                <div class="fw-bold text-dark">
                    Subscription inaisha {{ $subscriptionDaysRemaining === 0 ? 'leo' : 'baada ya siku ' . $subscriptionDaysRemaining }}
                </div>
                <div class="small text-dark-emphasis">
                    Plan: <strong>{{ $subscription?->plan?->name ?? $planName }}</strong>
                    @if($subscriptionExpiresAt)
                        <span class="mx-1">·</span> Tarehe ya mwisho: {{ $subscriptionExpiresAt->format('d M Y') }}
                    @endif
                </div>
            </div>
        </div>
        <a href="{{ route('billing.plans') }}" class="btn btn-dark rounded-pill px-4 fw-semibold flex-shrink-0">
            <i class="bi bi-arrow-repeat me-1"></i> Renew subscription
        </a>
    </div>
    @endif

    <!-- Top KPI Cards Row -->
    <div class="row g-3 mb-4">
        @if($canViewRooms)
        <!-- 2. Occupancy Rate -->
        <div class="{{ $kpiColClass }}">
            <a href="{{ route('tenant.rooms.index') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="dash-kpi-label">{{ __('messages.occupancy_rate') }}</span>
                            <div class="dash-kpi-icon bg-info-subtle text-info">
                                <i class="bi bi-door-open"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ $occupancyRate }}%
                        </div>
                        <div class="progress rounded-pill my-2" style="height: 5px; background: var(--dash-inner-border);">
                            <div class="progress-bar bg-info" role="progressbar" style="width: {{ $occupancyRate }}%"></div>
                        </div>
                    </div>
                    <div class="pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.view_rooms') }} <i class="bi bi-arrow-right"></i></span>
                        <span class="dash-kpi-meta">{{ __('messages.rooms_occupied', ['occupied' => $occupiedRoomsCount, 'total' => $roomsCount]) }}</span>
                    </div>
                </div>
            </a>
        </div>
        @endif

        @if($canViewFinancials)
        <!-- 3. Revenue (Today) -->
        <div class="{{ $kpiColClass }}">
            <a href="{{ route('tenant.reports.hotel') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="dash-kpi-label">{{ __('messages.revenue_today') }}</span>
                            <div class="dash-kpi-icon bg-success-subtle text-success">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ $currency }} {{ number_format($todayRevenue) }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.view_report') }} <i class="bi bi-arrow-right"></i></span>
                        <span class="dash-kpi-meta">{{ __('messages.this_month') }}: <strong style="color: var(--dash-kpi-val);">{{ $currency }} {{ number_format($monthlyRevenue) }}</strong></span>
                    </div>
                </div>
            </a>
        </div>
        @endif

        @if($canViewCheckins)
        <!-- 4. Expected Check-ins -->
        <div class="{{ $kpiColClass }}">
            <a href="{{ route('tenant.check-ins.index') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="dash-kpi-label">{{ __('messages.expected_check_ins') }}</span>
                            <div class="dash-kpi-icon bg-warning-subtle text-warning">
                                <i class="bi bi-box-arrow-in-right"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ $todayCheckIns }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.today') }}: <strong style="color: var(--dash-kpi-val);">{{ $todayCheckIns }}</strong></span>
                        <span class="dash-kpi-meta">{{ __('messages.tomorrow') }}: <strong style="color: var(--dash-kpi-val);">{{ \App\Models\ReservationHotel::where('business_id', $user->business_id)->where('check_in_date', now()->addDay()->toDateString())->count() }}</strong></span>
                    </div>
                </div>
            </a>
        </div>
        @endif

        @if($canViewCheckouts)
        <!-- 5. Expected Check-outs -->
        <div class="{{ $kpiColClass }}">
            <a href="{{ route('tenant.check-outs.index') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="dash-kpi-label">{{ __('messages.expected_check_outs') }}</span>
                            <div class="dash-kpi-icon bg-danger-subtle text-danger">
                                <i class="bi bi-box-arrow-left"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ $todayCheckOuts }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.today') }}: <strong style="color: var(--dash-kpi-val);">{{ $todayCheckOuts }}</strong></span>
                        <span class="dash-kpi-meta">{{ __('messages.tomorrow') }}: <strong style="color: var(--dash-kpi-val);">{{ \App\Models\ReservationHotel::where('business_id', $user->business_id)->where('check_out_date', now()->addDay()->toDateString())->count() }}</strong></span>
                    </div>
                </div>
            </a>
        </div>
        @endif
    </div>

    <!-- Recent reservations -->
    <div class="row g-3 mb-4">
        @if($canViewReservations)
        <!-- 1. Recent Reservations -->
        <div class="col-12">
            <div class="dash-card h-100 p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="dash-title mb-0">{{ __('messages.recent_reservations') }}</h6>
                        <a href="{{ route('tenant.reservations-hotel.index') }}" class="dash-kpi-link font-micro">{{ __('messages.view_all') }} &rarr;</a>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @forelse($recentReservations->take(4) as $res)
                            @php
                                $guestName = $res->guest->full_name ?? ($res->guest_name ?? 'Guest');
                                $initials = collect(explode(' ', trim($guestName)))->filter()->take(2)->map(fn ($n) => strtoupper(substr($n, 0, 1)))->implode('');
                                $roomName = $res->rooms->first()->roomType->name ?? ($res->room->room_number ?? 'Room');
                                $roomNo = $res->rooms->first()->room_number ?? ($res->room_number ?? '');
                                
                                $statusBadgeClass = match(strtolower($res->status ?? 'pending')) {
                                    'checked_in' => 'bg-success-subtle text-success border border-success-subtle',
                                    'confirmed' => 'bg-primary-subtle text-primary border border-primary-subtle',
                                    'checked_out' => 'bg-secondary-subtle text-secondary border',
                                    'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                    default => 'bg-warning-subtle text-warning border border-warning-subtle'
                                };
                                $statusLabel = match(strtolower($res->status ?? 'pending')) {
                                    'checked_in' => __('messages.checked_in'),
                                    'confirmed' => __('messages.confirmed'),
                                    'checked_out' => __('messages.checked_out'),
                                    'cancelled' => __('messages.cancelled'),
                                    default => __('messages.pending')
                                };
                            @endphp
                            <a href="{{ route('tenant.reservations-hotel.edit', $res->id) }}" class="text-decoration-none">
                                <div class="dash-inner-box p-2 d-flex align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <div class="avatar-circle-sm bg-primary-subtle text-primary fw-bold flex-shrink-0">
                                            {{ $initials ?: 'G' }}
                                        </div>
                                        <div class="text-truncate">
                                            <strong class="d-block small text-truncate" style="color: var(--dash-kpi-val);">{{ $guestName }}</strong>
                                            <span class="dash-sub font-micro d-block text-truncate">{{ $roomName }} @if($roomNo) ({{ $roomNo }}) @endif</span>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <span class="badge {{ $statusBadgeClass }} rounded-pill font-micro px-2 py-0.5 d-block mb-0.5">
                                            {{ $statusLabel }}
                                        </span>
                                        <span class="dash-sub font-micro">{{ \Carbon\Carbon::parse($res->check_in_date ?? $res->created_at)->format('d M') }}</span>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x fs-2 text-muted opacity-50 d-block mb-1"></i>
                                <span class="small text-muted">{{ __('messages.no_reservations_found') }}</span>
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="pt-2 border-top mt-2" style="border-color: var(--dash-inner-border) !important;">
                    <a href="{{ route('tenant.reservations-hotel.index') }}" class="dash-kpi-link font-micro">{{ __('messages.view_all_reservations') }} &rarr;</a>
                </div>
            </div>
        </div>
        @endif

    </div>

</div>
@else
<!-- Modern Retail / POS Dashboard View -->
<div class="pos-dashboard-wrap">
    <!-- Header Banner -->
    <div class="dash-card p-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="dash-title mb-1 d-flex align-items-center flex-wrap gap-2">
                    <span>{{ __('messages.welcome_back') }}, {{ $firstName }}!</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-7 fw-semibold px-2.5 py-1">
                        {{ auth()->user()->display_role }}
                    </span>
                    @if($isNewMonth ?? false)
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-7 fw-semibold px-2.5 py-1">
                        <i class="bi bi-stars me-1"></i>{{ $currentMonthName ?? now()->translatedFormat('F Y') }}
                    </span>
                    @endif
                </h3>
                <p class="dash-sub mb-0">
                    {{ __('messages.pos_sales_performance_desc', ['branch' => auth()->user()->branch->name ?? __('messages.main_branch')]) }}
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <!-- Date Filter Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-sm dash-inner-box d-flex align-items-center gap-2 px-3 py-2 dropdown-toggle shadow-none" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--dash-text-body); font-weight: 500;">
                        <i class="bi bi-calendar3 text-muted"></i>
                        <span>
                            @if(($filters['date_range'] ?? 'this_month') === 'this_month')
                                {{ __('messages.this_month') }} ({{ $currentMonthShort ?? now()->translatedFormat('M') }})
                            @elseif(($filters['date_range'] ?? '') === 'last_month')
                                {{ __('messages.last_month') }} ({{ $previousMonthShort ?? now()->subMonth()->translatedFormat('M') }})
                            @elseif(($filters['date_range'] ?? '') === 'today')
                                {{ __('messages.today') }}
                            @elseif(($filters['date_range'] ?? '') === 'yesterday')
                                {{ __('messages.yesterday') }}
                            @elseif(($filters['date_range'] ?? '') === 'this_week')
                                {{ __('messages.this_week') }}
                            @elseif(($filters['date_range'] ?? '') === 'this_year')
                                {{ now()->year }}
                            @elseif(($filters['date_range'] ?? '') === 'all')
                                {{ __('messages.all_time_sales') }}
                            @else
                                {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'this_month')) }}
                            @endif
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="background: var(--dash-card-bg); border-color: var(--dash-card-border) !important;">
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? 'this_month') === 'this_month' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'this_month']) }}">
                                <i class="bi bi-calendar2-month me-2"></i>{{ __('messages.this_month') }} ({{ $currentMonthName ?? now()->translatedFormat('F Y') }})
                                @if($isNewMonth ?? false) <span class="badge bg-success ms-1">{{ __('messages.new_month') }}</span> @endif
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? '') === 'last_month' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'last_month']) }}">
                                <i class="bi bi-clock-history me-2"></i>{{ __('messages.last_month') }} ({{ $previousMonthName ?? now()->subMonth()->translatedFormat('F Y') }})
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? '') === 'today' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'today']) }}">
                                <i class="bi bi-calendar-event me-2"></i>{{ __('messages.today') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? '') === 'yesterday' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'yesterday']) }}">
                                <i class="bi bi-calendar-minus me-2"></i>{{ __('messages.yesterday') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? '') === 'this_week' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'this_week']) }}">
                                <i class="bi bi-calendar-range me-2"></i>{{ __('messages.this_week') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? '') === 'this_year' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'this_year']) }}">
                                <i class="bi bi-calendar3 me-2"></i>{{ now()->year }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2 {{ ($filters['date_range'] ?? '') === 'all' ? 'active' : '' }}" 
                               href="{{ route('tenant.dashboard', ['date_range' => 'all']) }}">
                                <i class="bi bi-infinity me-2"></i>{{ __('messages.all_time_sales') }}
                            </a>
                        </li>
                    </ul>
                </div>

                @if($user->hasPermission('create_sales') || $user->hasPermission('manage_sales'))
                <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1.5 px-3 py-2 fw-semibold rounded-3 shadow-sm">
                    <i class="bi bi-cart-plus-fill"></i>
                    <span>{{ __('messages.open_pos_terminal') }}</span>
                </a>
                @endif
                @if($user->hasPermission('view_reports'))
                <a href="{{ route('tenant.reports.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1.5 px-3 py-2 fw-semibold rounded-3 shadow-none">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>{{ __('messages.analytics_hub') }}</span>
                </a>
                @endif
            </div>
        </div>
    </div>

    <!-- New Month Kickoff Banner (Simple, Clean & Compact) -->
    @if($isNewMonth ?? false)
    <div class="dash-card border-0 py-2.5 px-3 px-md-3.5 mb-4" 
         style="background: rgba(0, 128, 128, 0.07); border-left: 3px solid #008080 !important; border-radius: 4px !important;">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2.5">
            <div class="d-flex align-items-center gap-2.5 flex-wrap">
                <span class="badge bg-teal text-white px-2.5 py-1 font-micro fw-semibold rounded-1" style="background-color: #008080; border-radius: 3px !important;">
                    <i class="bi bi-calendar2-check me-1"></i>{{ $currentMonthName ?? now()->translatedFormat('F Y') }}
                </span>
                <span class="small" style="color: var(--dash-sub-color);">
                    {{ __('messages.previous_month') }} ({{ $previousMonthShort ?? now()->subMonth()->translatedFormat('M') }}): 
                    <strong style="color: var(--dash-title-color);">{{ $currency }} {{ number_format($lastMonthSales['total_amount'] ?? 0) }}</strong>
                </span>
                <span class="small d-none d-sm-inline" style="color: var(--dash-sub-color);">•</span>
                <span class="small" style="color: var(--dash-sub-color);">
                    {{ __('messages.this_month') }}: 
                    <strong style="color: #008080;" class="fw-bold">{{ $currency }} {{ number_format($thisMonthSales['total_amount'] ?? 0) }}</strong>
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="{{ route('tenant.dashboard', ['date_range' => 'last_month']) }}" class="btn btn-sm btn-outline-secondary px-3 py-1 font-micro fw-semibold shadow-none text-nowrap rounded-1" style="border-radius: 4px !important;">
                    <i class="bi bi-clock-history me-1"></i>{{ __('messages.view_previous_month') }}
                </a>
                @if($user->hasPermission('create_sales') || $user->hasPermission('manage_sales'))
                <a href="{{ route('tenant.sales.create') }}" class="btn btn-sm btn-primary px-3 py-1 font-micro fw-semibold shadow-sm text-nowrap rounded-1" style="border-radius: 4px !important;">
                    <i class="bi bi-cart-plus me-1"></i>{{ ($thisMonthSales['total_amount'] ?? 0) == 0 ? __('messages.first_sale_prompt') : __('messages.new_sale') }}
                </a>
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- 4 Top POS KPI Cards -->
    <div class="pos-kpi-grid mb-4">
        <!-- 1. Total Sales Today/This Month -->
        @if($canSeeSales)
        <div class="pos-kpi-item">
            <a href="{{ route('tenant.sales.index') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="dash-kpi-label">{{ __('messages.total_sales') }}</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-micro px-2 py-0.5">
                                    @if(($filters['date_range'] ?? 'this_month') === 'this_month')
                                        {{ $currentMonthName ?? now()->translatedFormat('F Y') }}
                                    @elseif(($filters['date_range'] ?? '') === 'last_month')
                                        {{ $previousMonthName ?? now()->subMonth()->translatedFormat('F Y') }}
                                    @elseif(($filters['date_range'] ?? '') === 'today')
                                        {{ __('messages.today') }}
                                    @else
                                        {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? '')) }}
                                    @endif
                                </span>
                                @if(($isNewMonth ?? false) && ($filters['date_range'] ?? 'this_month') === 'this_month')
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill font-micro px-1.5 py-0.5">
                                    <i class="bi bi-stars me-0.5"></i>{{ __('messages.new_month') }}
                                </span>
                                @endif
                            </div>
                            <div class="dash-kpi-icon bg-primary-subtle text-primary">
                                <i class="bi bi-bag-check"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ $currency }} {{ number_format($summary['sales']['total_amount'] ?? 0) }}
                        </div>

                        <!-- Comparative Context -->
                        <div class="mt-2 pt-1.5 d-flex flex-wrap align-items-center justify-content-between gap-1 small text-muted font-micro">
                            <span>
                                <i class="bi bi-clock-history me-1 text-muted"></i>{{ $previousMonthShort ?? now()->subMonth()->translatedFormat('M') }}:
                                <strong class="text-dark">{{ $currency }} {{ number_format($lastMonthSales['total_amount'] ?? 0) }}</strong>
                            </span>
                            @if(($summary['sales']['total_amount'] ?? 0) == 0 && ($filters['date_range'] ?? 'this_month') === 'this_month')
                                <span class="text-warning fw-semibold"><i class="bi bi-hourglass-split me-0.5"></i>{{ __('messages.no_sales_yet_this_month') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.view_sales_history') }} <i class="bi bi-arrow-right"></i></span>
                        <span class="dash-kpi-meta" title="{{ __('messages.all_time_sales') }}">
                            {{ __('messages.all_time_total') }}: <strong class="text-dark">{{ $currency }} {{ number_format($allTimeSalesTotal ?? 0) }}</strong> ({{ $salesCount ?? 0 }})
                        </span>
                    </div>
                </div>
            </a>
        </div>
        @endif

        <!-- 2. Smart Net Profit / Loss -->
        @php
            $netProfit = $summary['profit']['net_profit'] ?? 0;
            $isLoss = $netProfit < 0;
        @endphp
        @if($canSeeProfit)
        <div class="pos-kpi-item">
            <a href="{{ route('tenant.reports.profit') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="dash-kpi-label">{{ ($isGuestLounge ?? false) ? __('messages.net_hotel_profit') : __('messages.net_profit') }}</span>
                                <span class="badge bg-secondary-subtle text-secondary border rounded-pill font-micro px-2 py-0.5">
                                    @if(($filters['date_range'] ?? 'this_month') === 'this_month')
                                        {{ $currentMonthShort ?? now()->translatedFormat('M') }}
                                    @else
                                        {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? '')) }}
                                    @endif
                                </span>
                            </div>
                            <div class="dash-kpi-icon {{ $isLoss ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                                <i class="bi {{ $isLoss ? 'bi-graph-down-arrow' : 'bi-graph-up-arrow' }}"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value {{ $isLoss ? 'text-danger' : '' }}">
                            {{ $currency }} {{ number_format($netProfit) }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.view_profit_breakdown') }} <i class="bi bi-arrow-right"></i></span>
                        <span class="badge {{ $isLoss ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} border rounded-pill font-micro">
                            {{ __('messages.margin') }}: {{ number_format($summary['profit']['profit_margin'] ?? 0, 1) }}%
                        </span>
                    </div>
                </div>
            </a>
        </div>
        @endif

        <!-- 3. Registered Customers -->
        @if($canSeeCustomers)
        <div class="pos-kpi-item">
            <a href="{{ route('tenant.customers.index') }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="dash-kpi-label">{{ __('messages.registered_customers') }}</span>
                            <div class="dash-kpi-icon bg-info-subtle text-info">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ number_format($customersCount ?? 0) }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('messages.manage_customers') }} <i class="bi bi-arrow-right"></i></span>
                        <span class="dash-kpi-meta">{{ __('messages.active_registered_accounts') }}</span>
                    </div>
                </div>
            </a>
        </div>
        @endif

        <!-- 4. Outstanding customer sales -->
        @if($canSeeSales)
        <div class="pos-kpi-item">
            <a href="{{ route('tenant.sales.due', array_filter(['branch_id' => $filters['branch_id'] ?? null])) }}" class="text-decoration-none d-block h-100">
                <div class="dash-kpi-card">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="dash-kpi-label">{{ __('dashboard_due.title') }}</span>
                            <div class="dash-kpi-icon bg-warning-subtle text-warning">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                        <div class="dash-kpi-value">
                            {{ $currency }} {{ number_format($customerSalesDue ?? 0, 2) }}
                        </div>
                    </div>
                    <div class="mt-3 pt-2 d-flex align-items-center justify-content-between border-top" style="border-color: var(--dash-inner-border) !important;">
                        <span class="dash-kpi-link">{{ __('dashboard_due.view') }} <i class="bi bi-arrow-right"></i></span>
                        <span class="dash-kpi-meta">{{ __('dashboard_due.all_dates') }}</span>
                    </div>
                </div>
            </a>
        </div>
        @endif
    </div>

    <!-- Middle Row: Sales Trend & Top Selling Products -->
    <div class="pos-detail-grid {{ $canSeeSales && $canSeeProfit ? '' : 'pos-detail-grid-without-overview' }}">
        <!-- Sales Overview Chart -->
        @if($canSeeSales && $canSeeProfit)
        <div class="pos-overview-panel">
            <div class="dash-card h-100 p-3 p-md-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="dash-title mb-0">{{ __('messages.pos_sales_overview') }}</h5>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-micro px-2 py-0.5">
                                @if(($filters['date_range'] ?? 'this_month') === 'this_month')
                                    {{ $currentMonthName ?? now()->translatedFormat('F Y') }}
                                @else
                                    {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? '')) }}
                                @endif
                            </span>
                            @if(($isNewMonth ?? false) && ($filters['date_range'] ?? 'this_month') === 'this_month')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill font-micro px-1.5 py-0.5">
                                {{ __('messages.new_month') }}
                            </span>
                            @endif
                        </div>
                        @if($user->hasPermission('view_reports'))
                        <a href="{{ route('tenant.reports.index') }}" class="dash-kpi-link font-micro">{{ __('messages.detailed_sales_report') }} &rarr;</a>
                        @endif
                    </div>

                    <div class="row g-2 mb-2 pb-3 border-bottom" style="border-color: var(--dash-inner-border) !important;">
                        <div class="col-4">
                            <div class="dash-inner-box p-2 text-center">
                                <span class="dash-sub font-micro d-block">{{ __('messages.total_revenue') }}</span>
                                <strong class="fs-6 fw-bold d-block text-truncate" style="color: var(--dash-kpi-val);">{{ $currency }} {{ number_format($summary['sales']['total_amount'] ?? 0) }}</strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="dash-inner-box p-2 text-center">
                                <span class="dash-sub font-micro d-block">{{ __('messages.total_cost') }}</span>
                                <strong class="fs-6 fw-bold d-block text-truncate" style="color: var(--dash-kpi-val);">{{ $currency }} {{ number_format($summary['profit']['cogs'] ?? $summary['profit']['product_cogs'] ?? $summary['profit']['total_cost'] ?? 0) }}</strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="dash-inner-box p-2 text-center">
                                <span class="dash-sub font-micro d-block">{{ __('messages.gross_profit') }}</span>
                                <strong class="text-success fs-6 fw-bold d-block text-truncate">{{ $currency }} {{ number_format($summary['profit']['gross_profit'] ?? 0) }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- New Month & Comparative Footer Strip -->
                    <div class="p-2 rounded-3 dash-inner-box d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 font-micro text-muted">
                        <div>
                            <i class="bi bi-clock-history me-1 text-primary"></i>
                            <span>{{ __('messages.previous_month_sales') }} (<strong>{{ $previousMonthName ?? now()->subMonth()->translatedFormat('F Y') }}</strong>): <strong class="text-dark">{{ $currency }} {{ number_format($lastMonthSales['total_amount'] ?? 0) }}</strong></span>
                        </div>
                        <div>
                            <i class="bi bi-award me-1 text-warning"></i>
                            <span>{{ __('messages.all_time_sales') }}: <strong class="text-dark">{{ $currency }} {{ number_format($allTimeSalesTotal ?? 0) }}</strong></span>
                        </div>
                    </div>
                </div>

                <!-- Area Chart Canvas -->
                <div style="height: 240px; position: relative;">
                    <canvas id="posSalesOverviewChart"></canvas>
                </div>
            </div>
        </div>
        @endif

        <!-- Top Selling Products -->
        @if($canSeeSales)
        <div class="pos-products-panel">
            <div class="dash-card h-100 p-3 p-md-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="dash-title mb-0">{{ __('messages.top_selling_products') }}</h5>
                        @if($canSeeInventory)
<a href="{{ route('tenant.products.index') }}" class="dash-kpi-link font-micro">{{ __('messages.view_all') }} &rarr;</a>
@endif
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @forelse($topSellingProducts ?? [] as $product)
                            <div class="dash-inner-box p-2 d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                                    <div class="dash-kpi-icon bg-primary-subtle text-primary flex-shrink-0" style="width: 32px; height: 32px; font-size: 14px;">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                    <div class="text-truncate">
                                        <strong class="small d-block text-truncate" style="color: var(--dash-kpi-val);">{{ $product->product_name ?? $product->name ?? 'Product' }}</strong>
                                        <span class="dash-sub font-micro">{{ number_format($product->quantity_sold ?? $product->total_quantity ?? $product->total_qty ?? $product->quantity ?? 0, 0) }} {{ __('messages.units_sold') }}</span>
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <strong class="text-success small d-block">{{ $currency }} {{ number_format($product->sales_value ?? $product->total_revenue ?? $product->total_amount ?? 0) }}</strong>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <i class="bi bi-inbox fs-2 opacity-50 d-block mb-1 text-muted"></i>
                                <span class="small text-muted">{{ __('messages.no_sales_recorded') }}</span>
                            </div>
                        @endforelse
                    </div>
                </div>

                @if($user->hasPermission('view_reports'))
                <div class="pt-3 border-top mt-3" style="border-color: var(--dash-inner-border) !important;">
                    <a href="{{ route('tenant.reports.index') }}" class="dash-kpi-link font-micro">{{ __('messages.full_product_analytics') }} &rarr;</a>
                </div>
                @endif
            </div>
        </div>
        @endif

    <!-- Recent sales and quick actions share the same responsive grid. -->
        <!-- Recent Orders Feed -->
        @if($canSeeSales)
        <div class="pos-recent-panel">
            <div class="dash-card h-100 p-3 p-md-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="dash-title mb-0">{{ __('messages.recent_sales_checkout_feed') }}</h5>
                    <a href="{{ route('tenant.sales.index') }}" class="dash-kpi-link font-micro">{{ __('messages.view_all_sales') }} &rarr;</a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="color: var(--dash-text-body);">
                        <thead>
                            <tr class="font-micro text-uppercase dash-sub" style="border-bottom: 2px solid var(--dash-inner-border);">
                                <th>{{ __('messages.sale_no') }}</th>
                                <th>{{ __('messages.customer') }}</th>
                                <th>{{ __('messages.amount') }}</th>
                                <th>{{ __('messages.status') }}</th>
                                <th>{{ __('messages.date') }}</th>
                                <th class="text-end">{{ __('messages.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders ?? [] as $sale)
                                <tr style="border-bottom: 1px solid var(--dash-inner-border);">
                                    <td>
                                        <strong class="font-micro" style="color: var(--dash-kpi-val);">#{{ $sale->sale_no ?? $sale->id }}</strong>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold" style="color: var(--dash-kpi-val);">{{ $sale->customer->name ?? __('messages.walk_in_customer') }}</div>
                                    </td>
                                    <td>
                                        <strong class="text-success small">{{ $currency }} {{ number_format($sale->total ?? 0) }}</strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill font-micro">{{ __('messages.paid') }}</span>
                                    </td>
                                    <td>
                                        <span class="dash-sub font-micro">{{ $sale->created_at ? $sale->created_at->format('d M, H:i') : '-' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('tenant.sales.show', $sale->id) }}" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 font-micro">
                                            {{ __('messages.receipt') }} <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">{{ __('messages.no_recent_transactions') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <!-- Quick Retail Actions Card -->
        @if($user->hasPermission('create_sales') || $user->hasPermission('manage_sales') || $user->hasPermission('create_product') || $user->hasPermission('manage_products') || $user->hasPermission('create_customers') || $user->hasPermission('manage_customers') || $user->hasPermission('manage_expenses') || $user->hasPermission('view_reports'))
        <div class="pos-actions-panel">
            <div class="dash-card h-100 p-3 p-md-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="dash-title mb-0">{{ __('messages.pos_quick_actions') }}</h5>
                        <span class="dash-sub font-micro">Shortcuts</span>
                    </div>

                    <div class="pos-shortcut-grid">
                        @if($user->hasPermission('create_sales') || $user->hasPermission('manage_sales'))
                        <div class="pos-shortcut-item">
                            <a href="{{ route('tenant.sales.create') }}" class="quick-action-btn d-flex flex-column align-items-center justify-content-center p-3 rounded-3 text-decoration-none">
                                <div class="action-icon-wrap bg-primary-subtle text-primary mb-2">
                                    <i class="bi bi-cart-plus fs-5"></i>
                                </div>
                                <span class="font-micro fw-semibold text-center">{{ __('messages.new_sale_pos') }}</span>
                            </a>
                        </div>
                        @endif
                        @if($user->hasPermission('create_product') || $user->hasPermission('manage_products'))
                        <div class="pos-shortcut-item">
                            <a href="{{ route('tenant.products.create') }}" class="quick-action-btn d-flex flex-column align-items-center justify-content-center p-3 rounded-3 text-decoration-none">
                                <div class="action-icon-wrap bg-info-subtle text-info mb-2">
                                    <i class="bi bi-box-seam fs-5"></i>
                                </div>
                                <span class="font-micro fw-semibold text-center">{{ __('messages.add_product') }}</span>
                            </a>
                        </div>
                        @endif
                        @if($user->hasPermission('create_customers') || $user->hasPermission('manage_customers'))
                        <div class="pos-shortcut-item">
                            <a href="{{ route('tenant.customers.create') }}" class="quick-action-btn d-flex flex-column align-items-center justify-content-center p-3 rounded-3 text-decoration-none">
                                <div class="action-icon-wrap bg-success-subtle text-success mb-2">
                                    <i class="bi bi-person-plus fs-5"></i>
                                </div>
                                <span class="font-micro fw-semibold text-center">{{ __('messages.add_customer') }}</span>
                            </a>
                        </div>
                        @endif
                        @if($user->hasPermission('manage_expenses'))
                        <div class="pos-shortcut-item">
                            <a href="{{ route('tenant.expenses.create') }}" class="quick-action-btn d-flex flex-column align-items-center justify-content-center p-3 rounded-3 text-decoration-none">
                                <div class="action-icon-wrap bg-danger-subtle text-danger mb-2">
                                    <i class="bi bi-wallet2 fs-5"></i>
                                </div>
                                <span class="font-micro fw-semibold text-center">{{ __('messages.add_expense') }}</span>
                            </a>
                        </div>
                        @endif
                    </div>
                </div>

                @if($user->hasPermission('view_reports'))
                <div class="pt-3 border-top mt-3" style="border-color: var(--dash-inner-border) !important;">
                    <a href="{{ route('tenant.reports.index') }}" class="dash-kpi-link font-micro">{{ __('messages.explore_all_reports') }} &rarr;</a>
                </div>
                @endif
            </div>
        </div>
        @endif
    </div>
    @include('tenant.partials.online-branch-users', ['cardClass' => 'dash-card mt-4'])
</div>
@endif
@endif
@endif
@endsection

@push('styles')
<style>

    .pos-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
        gap: 16px;
    }
    .pos-kpi-item, .pos-detail-grid > div { min-width: 0; }
    .pos-detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
        gap: 20px;
        align-items: start;
    }
    .pos-overview-panel, .pos-recent-panel { grid-column: 1; }
    .pos-products-panel, .pos-actions-panel { grid-column: 2; }
    .pos-detail-grid-without-overview .pos-recent-panel { grid-row: 1 / span 2; }
    .pos-detail-grid-without-overview .pos-products-panel { grid-row: 1; }
    .pos-detail-grid-without-overview .pos-actions-panel { grid-row: 2; }
    .pos-detail-grid-without-overview:not(:has(.pos-recent-panel)) > div {
        grid-column: 1 / -1;
        grid-row: auto;
    }
    .pos-shortcut-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 10px;
    }
    .pos-shortcut-item .quick-action-btn { height: 100%; }
    .pos-kpi-item .dash-kpi-card > .mt-3 { flex-wrap: wrap; gap: 8px; }
    @media (max-width: 1199.98px) {
        .pos-detail-grid { grid-template-columns: minmax(0, 1fr); }
        .pos-detail-grid > div,
        .pos-detail-grid-without-overview .pos-recent-panel,
        .pos-detail-grid-without-overview .pos-products-panel,
        .pos-detail-grid-without-overview .pos-actions-panel {
            grid-column: 1;
            grid-row: auto;
        }
        .pos-recent-panel { order: 1; }
        .pos-products-panel { order: 2; }
        .pos-actions-panel { order: 3; }
    }

    .dash-title {
        color: var(--dash-title-color) !important;
        font-weight: 700;
        letter-spacing: -0.02em;
    }
    .dash-sub {
        color: var(--dash-sub-color) !important;
    }
    .font-micro {
        font-size: 11px;
    }

    /* Column 2.4 layout for 5 top KPI cards */
    @media (min-width: 1200px) {
        .col-xl-2-4 {
            flex: 0 0 auto;
            width: 20%;
        }
    }

    /* Donut Center Overlay */
    .donut-center-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .avatar-circle-sm {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-size: 11px;
    }

    /* Quick Action Button Tiles */
    .quick-action-btn {
        background: var(--dash-inner-bg);
        border: 1px solid var(--dash-inner-border);
        color: var(--dash-text-body);
        transition: all 0.15s ease;
    }
    .quick-action-btn:hover {
        background: var(--dash-card-hover);
        border-color: var(--dash-card-hover);
        color: var(--dash-title-color);
        transform: translateY(-2px);
    }

    .action-icon-wrap {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 16px;
    }
</style>
@endpush

@push('scripts')
@if(!($dashboardRestricted ?? false))
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const isDarkMode = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.06)' : 'rgba(0, 0, 0, 0.05)';
        const tickColor = isDarkMode ? '#94a3b8' : '#64748b';
        const tooltipBg = isDarkMode ? '#0e172e' : '#0f172a';

        @if($canSeeSales && $canSeeProfit)
        // 4. POS Sales Overview Line Chart
        const posCtx = document.getElementById('posSalesOverviewChart')?.getContext('2d');
        if (posCtx) {
            const posGradient = posCtx.createLinearGradient(0, 0, 0, 240);
            posGradient.addColorStop(0, 'rgba(18, 100, 244, 0.28)');
            posGradient.addColorStop(1, 'rgba(18, 100, 244, 0.0)');

            @php
                $trendLabels = collect($salesTrend ?? [])->pluck('date')->toArray();
                $trendValues = collect($salesTrend ?? [])->map(function($item) {
                    return is_object($item) ? ($item->total_sales ?? $item->total_amount ?? $item->total ?? 0) : ($item['total_sales'] ?? $item['total_amount'] ?? $item['total'] ?? 0);
                })->toArray();
            @endphp

            new Chart(posCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($trendLabels) !!}.length ? {!! json_encode($trendLabels) !!} : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'Sales Total ({{ $currency }})',
                        data: {!! json_encode($trendValues) !!}.length ? {!! json_encode($trendValues) !!} : [0, 0, 0, 0, 0, 0, 0],
                        borderColor: '#1264f4',
                        borderWidth: 2.5,
                        backgroundColor: posGradient,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#1264f4',
                        pointHoverBackgroundColor: '#1264f4',
                        pointHoverBorderColor: '#ffffff',
                        pointHoverBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: tooltipBg,
                            titleColor: '#cbd5e1',
                            bodyColor: '#ffffff',
                            borderColor: isDarkMode ? '#1e293b' : '#e2e8f0',
                            borderWidth: 1,
                            padding: 10,
                            displayColors: false,
                            callbacks: {
                                label: function(context) {
                                    return '{{ $currency }} ' + context.parsed.y.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: tickColor, font: { size: 10 } }
                        },
                        y: {
                            grid: { color: gridColor },
                            ticks: {
                                color: tickColor,
                                font: { size: 10 },
                                callback: function(val) {
                                    return val >= 1000000 ? (val / 1000000).toFixed(1) + 'M' : (val >= 1000 ? (val / 1000).toFixed(0) + 'k' : val);
                                }
                            }
                        }
                    }
                }
            });
        }

        @endif
    });
</script>
@endif
@endpush
