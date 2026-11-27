@extends('layouts.business')

@section('title', __('messages.staff'))

@section('content')
@php
    $business = auth()->user()->business;
    $plan = $business?->plan;

    $staffCount = $staff->total();
    $activeStaff = $staff->getCollection()
        ->where('status', 'active')
        ->count();

    $inactiveStaff = $staff->getCollection()
        ->where('status', '!=', 'active')
        ->count();

    $maxStaff = $plan?->max_staff;
    $canAdd = is_null($maxStaff) || $staffCount < $maxStaff;

    $usagePercentage = $maxStaff
        ? min(100, ($staffCount / $maxStaff) * 100)
        : 0;
@endphp

<style>
    .staff-page-wrapper {
        --sp-bg-hero: #ffffff;
        --sp-hero-text: #0f172a;
        --sp-bg-card: #ffffff;
        --sp-bg-card-hover: #f8fafc;
        --sp-bg-input: #f8fafc;
        --sp-bg-th: #f1f5f9;
        --sp-border-color: #e2e8f0;
        --sp-border-subtle: #e2e8f0;
        --sp-text-main: #0f172a;
        --sp-text-muted: #64748b;
        --sp-primary-gradient: linear-gradient(135deg, #2563eb, #7c3aed);
        --sp-primary-glow: rgba(37, 99, 235, 0.25);
    }

    html[data-bs-theme="dark"] .staff-page-wrapper {
        --sp-bg-hero: linear-gradient(135deg, #0c0f1c 0%, #13172b 50%, #0d101f 100%);
        --sp-hero-text: #ffffff;
        --sp-bg-card: #0e111a;
        --sp-bg-card-hover: #121624;
        --sp-bg-input: #141826;
        --sp-bg-th: #121524;
        --sp-border-color: #1e2436;
        --sp-border-subtle: #181d2e;
        --sp-text-main: #f8fafc;
        --sp-text-muted: #94a3b8;
        --sp-primary-glow: rgba(37, 99, 235, 0.35);
    }

    .sp-title-text {
        color: var(--sp-text-main) !important;
    }

    /* Hero Card */
    .staff-hero-card {
        position: relative;
        overflow: hidden;
        background: var(--sp-bg-hero);
        border: 1px solid var(--sp-border-color);
        border-radius: 12px;
        padding: 16px 18px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
    }

    .staff-hero-card::before {
        display: none;
    }

    .staff-hero-card::after {
        display: none;
    }

    .hero-icon-wrapper {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: linear-gradient(135deg, #6366f1, #4f46e5);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
        flex-shrink: 0;
    }

    .staff-hero-card .text-white {
        color: var(--sp-hero-text) !important;
    }

    .staff-hero-card .text-secondary {
        color: var(--sp-text-muted) !important;
    }

    .btn-gradient-add {
        background: var(--sp-primary-gradient);
        color: #ffffff !important;
        border: 0;
        padding: 9px 18px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 3px 12px var(--sp-primary-glow);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-gradient-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(37, 99, 235, 0.5);
    }

    /* KPI Metric Cards */
    .metric-card-item {
        background: var(--sp-bg-card);
        border: 1px solid var(--sp-border-color);
        border-radius: 12px;
        padding: 16px 18px;
        position: relative;
        transition: all 0.25s ease;
        height: 100%;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: flex-start;
        gap: 14px;
    }

    .metric-card-item:hover {
        background: var(--sp-bg-card-hover);
        border-color: var(--sp-border-color);
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }

    .metric-badge-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }

    .badge-icon-blue {
        background: rgba(59, 130, 246, 0.15);
        color: #3b82f6;
    }

    .badge-icon-green {
        background: rgba(16, 185, 129, 0.15);
        color: #10b981;
    }

    .badge-icon-orange {
        background: rgba(245, 158, 11, 0.15);
        color: #f59e0b;
    }

    .trend-graph-btn {
        display: none;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: var(--sp-bg-input);
        border: 1px solid var(--sp-border-color);
        color: var(--sp-text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .trend-graph-btn:hover {
        background: var(--sp-bg-card-hover);
        color: var(--sp-text-main);
    }

    /* Main Table Container */
    .staff-table-card {
        background: var(--sp-bg-card);
        border: 1px solid var(--sp-border-color);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }

    .staff-table-toolbar {
        padding: 12px 16px;
        border-bottom: 1px solid var(--sp-border-color);
        background: var(--sp-bg-card);
    }

    .toolbar-badge-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(99, 102, 241, 0.15);
        color: #818cf8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .dark-search-box {
        position: relative;
        width: 320px;
        max-width: 100%;
        min-width: 0;
    }

    .dark-search-box .search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sp-text-muted);
        font-size: 15px;
    }

    .dark-search-input {
        width: 100%;
        height: 38px;
        padding-left: 42px;
        padding-right: 16px;
        background: var(--sp-bg-input);
        border: 1px solid var(--sp-border-color);
        border-radius: 10px;
        color: var(--sp-text-main);
        font-size: 13.5px;
        transition: all 0.2s ease;
    }

    .dark-search-input::placeholder {
        color: var(--sp-text-muted);
    }

    .dark-search-input:focus {
        outline: 0;
        background: var(--sp-bg-card);
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
    }

    .filter-btn-square {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: var(--sp-bg-input);
        border: 1px solid var(--sp-border-color);
        color: #818cf8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .filter-btn-square:hover {
        background: var(--sp-bg-card-hover);
        border-color: #4f46e5;
        color: #a5b4fc;
    }

    /* Table styling */
    .custom-staff-table {
        margin-bottom: 0;
        width: 100%;
    }

    .custom-staff-table thead th {
        background: var(--sp-bg-th);
        color: var(--sp-text-muted);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        padding: 12px 16px;
        border-bottom: 1px solid var(--sp-border-color);
        white-space: nowrap;
    }

    .sort-indicator {
        display: inline-block;
        margin-left: 4px;
        opacity: 0.6;
        font-size: 11px;
    }

    .custom-staff-table tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--sp-border-subtle);
        vertical-align: middle;
        color: var(--sp-text-main);
    }

    .custom-staff-table tbody tr {
        transition: background-color 0.2s ease;
    }

    .custom-staff-table tbody tr:hover {
        background: var(--sp-bg-card-hover);
    }

    .staff-user-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, #3b82f6, #6366f1);
        color: #ffffff;
        font-weight: 700;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
    }

    .pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .role-pill {
        background: rgba(99, 102, 241, 0.12);
        color: #818cf8;
        border: 1px solid rgba(99, 102, 241, 0.25);
    }

    .branch-pill {
        background: rgba(148, 163, 184, 0.12);
        color: var(--sp-text-main);
        border: 1px solid var(--sp-border-color);
    }

    .status-active-pill {
        background: rgba(16, 185, 129, 0.12);
        color: #10b981;
        border: 1px solid rgba(16, 185, 129, 0.25);
    }

    .status-inactive-pill {
        background: rgba(100, 116, 139, 0.12);
        color: var(--sp-text-muted);
        border: 1px solid var(--sp-border-color);
    }

    .status-dot-glow {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
        box-shadow: 0 0 8px currentColor;
    }

    .tbl-action-btn {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 0;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .tbl-btn-edit {
        background: rgba(59, 130, 246, 0.12);
        color: #3b82f6;
        border: 1px solid rgba(59, 130, 246, 0.25);
    }

    .tbl-btn-edit:hover {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
        transform: translateY(-2px);
    }

    .tbl-btn-delete {
        background: rgba(239, 68, 68, 0.12);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.25);
    }

    .tbl-btn-delete:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
        transform: translateY(-2px);
    }

    /* Empty State */
    .empty-state-wrapper {
        padding: 70px 20px;
        text-align: center;
        position: relative;
        background: radial-gradient(ellipse at center, rgba(99, 102, 241, 0.05) 0%, transparent 75%);
    }

    .empty-graphic-ring {
        width: 100px;
        height: 100px;
        margin: 0 auto 22px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.2) 0%, rgba(15, 18, 29, 0.4) 70%);
        border: 1px dashed rgba(99, 102, 241, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .empty-avatar-icon {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4f46e5, #3b82f6);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        box-shadow: 0 0 25px rgba(99, 102, 241, 0.5);
        position: relative;
    }

    .empty-avatar-plus {
        position: absolute;
        bottom: -2px;
        right: -2px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #10b981;
        color: #ffffff;
        font-size: 13px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--sp-bg-card);
    }

    .extra-small {
        font-size: 11.5px;
    }

    .staff-page-wrapper .staff-hero-card h3 { font-size: 24px; letter-spacing: -.4px; }
    .staff-page-wrapper .staff-metric-value { font-size: 25px; line-height: 1.15; }
    .staff-page-wrapper .metric-card-item { min-height: 100px; }
    .staff-page-wrapper .staff-table-toolbar h5 { font-size: 17px; }
    .staff-page-wrapper .btn-gradient-add { background: #1264f4; border-radius: 8px; box-shadow: none; min-height: 38px; font-size: 13px; }
    .staff-page-wrapper .btn-gradient-add:hover { transform: none; box-shadow: none; background: #0f54d1; }
    .staff-page-wrapper .staff-hero-card { box-shadow: none; }
    .staff-page-wrapper .hero-icon-wrapper { width: 38px; height: 38px; background: #1264f4; box-shadow: none; }
    .staff-page-wrapper .staff-user-avatar { width: 34px; height: 34px; box-shadow: none; }
    .staff-page-wrapper .staff-table-toolbar .toolbar-badge-icon { width: 32px; height: 32px; font-size: 16px; }
    .staff-page-wrapper .pill-badge { padding: 5px 10px; }
    @media (max-width: 767.98px) {
        .staff-page-wrapper .dark-search-box { width: 100%; }
        .staff-page-wrapper .staff-table-toolbar .col-md-auto { width: 100%; }
        .staff-page-wrapper .staff-table-toolbar .col-md-auto > div { width: 100%; }
        .staff-page-wrapper .metric-card-item { min-height: 86px; padding: 12px 14px; }
        .staff-page-wrapper .staff-hero-card .col-lg-auto { width: auto; }
        .staff-page-wrapper .staff-hero-card .col-lg { flex: 1; }
    }

</style>

<div class="staff-page-wrapper">

    {{-- Hero Banner --}}
    <div class="staff-hero-card mb-3">
        <div class="row align-items-center g-3">
            <div class="col-lg">
                <div class="d-flex align-items-center gap-3">
                    <div class="hero-icon-wrapper">
                        <i class="bi bi-people-fill fs-4 text-white"></i>
                    </div>

                    <div>
                        <h3 class="fw-bold text-white mb-1">
                            {{ __('messages.staff') }}
                        </h3>

                        <p class="text-secondary small mb-0">
                            {{ __('messages.manage_staff') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-auto">
                <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                    @if($canViewEmployeeSalaries)
                        <a href="{{ route('tenant.hr.salaries.index') }}" class="btn btn-outline-light">
                            <i class="bi bi-cash-stack me-1"></i>{{ __('hr.salaries') }}
                        </a>
                    @endif
                    @if($canAdd)
                        <a href="{{ route('tenant.staff.create') }}" class="btn-gradient-add">
                            <i class="bi bi-plus-lg fs-6"></i>
                            {{ __('messages.add_staff') }}
                        </a>
                    @else
                    <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);">
                        <div class="d-flex justify-content-between align-items-center mb-1 gap-3">
                            <span class="small fw-bold text-warning">
                                <i class="bi bi-lock-fill me-1"></i>
                                {{ __('messages.plan_limit_reached') }}
                            </span>
                            <span class="small text-white-50">{{ $staffCount }}/{{ $maxStaff }}</span>
                        </div>
                        <div class="progress mb-1" style="height: 5px; background: rgba(255,255,255,0.1);">
                            <div class="progress-bar bg-warning" style="width: {{ $usagePercentage }}%"></div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Session Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4 text-white" style="background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(16, 185, 129, 0.4) !important;">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2 fs-5 text-success"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 mb-4 text-white" style="background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4) !important;">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5 text-danger"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- KPI Metric Summary Cards --}}
    <div class="staff-metrics row g-3 mb-3">
        {{-- Total Staff --}}
        <div class="col-md-4">
            <div class="metric-card-item metric-total">
                <div class="d-flex align-items-center">
                    <div class="metric-badge-icon badge-icon-blue">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
                <div>
                    <div class="text-uppercase text-secondary extra-small fw-bold tracking-wider mb-1">
                        {{ __('messages.total_staff') }}
                    </div>
                    <div class="staff-metric-value fw-bold sp-title-text mb-0">
                        {{ $staffCount }}
                    </div>
                    <div class="text-muted extra-small mt-1">
                        All members
                    </div>
                </div>
            </div>
        </div>

        {{-- Active Staff --}}
        <div class="col-md-4">
            <div class="metric-card-item metric-active">
                <div class="d-flex align-items-center">
                    <div class="metric-badge-icon badge-icon-green">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                </div>
                <div>
                    <div class="text-uppercase text-secondary extra-small fw-bold tracking-wider mb-1">
                        {{ __('messages.active_staff') }}
                    </div>
                    <div class="staff-metric-value fw-bold sp-title-text mb-0">
                        {{ $activeStaff }}
                    </div>
                    <div class="text-muted extra-small mt-1">
                        Currently active
                    </div>
                </div>
            </div>
        </div>

        {{-- Inactive Staff --}}
        <div class="col-md-4">
            <div class="metric-card-item metric-inactive">
                <div class="d-flex align-items-center">
                    <div class="metric-badge-icon badge-icon-orange">
                        <i class="bi bi-person-dash-fill"></i>
                    </div>
                </div>
                <div>
                    <div class="text-uppercase text-secondary extra-small fw-bold tracking-wider mb-1">
                        {{ __('messages.inactive_staff') }}
                    </div>
                    <div class="staff-metric-value fw-bold sp-title-text mb-0">
                        {{ $inactiveStaff }}
                    </div>
                    <div class="text-muted extra-small mt-1">
                        Currently inactive
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Staff List Table Container --}}
    <div class="staff-table-card mb-3">
        {{-- Card Toolbar --}}
        <div class="staff-table-toolbar">
            <div class="row align-items-center g-3">
                <div class="col-md">
                    <div class="d-flex align-items-center gap-3">
                        <div class="toolbar-badge-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold sp-title-text mb-1">
                                {{ __('messages.all_staff_members') }}
                            </h5>
                            <p class="text-secondary small mb-0">
                                {{ __('messages.view_and_manage_staff') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-md-auto">
                    <div class="d-flex align-items-center gap-2">
                        <div class="dark-search-box">
                            <i class="bi bi-search search-icon"></i>
                            <input type="search"
                                   id="staffSearch"
                                   class="dark-search-input"
                                   placeholder="{{ __('messages.search_staff_placeholder') }}">
                        </div>


                    </div>
                </div>
            </div>
        </div>

        {{-- Table Content --}}
        <div class="table-responsive">
            <table class="table custom-staff-table align-middle">
                <thead>
                    <tr>
                        <th>
                            {{ __('messages.staff_details') }}
                            <span class="sort-indicator">↕</span>
                        </th>
                        <th class="text-center">
                            {{ __('messages.role') }}
                            <span class="sort-indicator">↕</span>
                        </th>
                        <th class="text-center">
                            {{ __('messages.branch') }}
                            <span class="sort-indicator">↕</span>
                        </th>
                        <th class="text-center">
                            {{ __('messages.status') }}
                            <span class="sort-indicator">↕</span>
                        </th>
                        <th class="text-end">
                            {{ __('messages.actions') }}
                            <span class="sort-indicator">↕</span>
                        </th>
                    </tr>
                </thead>

                <tbody id="staffTableBody">
                    @forelse($staff as $member)
                        @php
                            $initials = collect(explode(' ', trim($member->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                ->implode('');
                        @endphp

                        <tr class="staff-row"
                            data-search="{{ strtolower(
                                $member->name . ' ' .
                                $member->email . ' ' .
                                ($member->role ?? '') . ' ' . ($member->job_title ?? '') . ' ' .
                                ($member->canAccessMultipleBranches() ? $member->managedBranches->pluck('name')->push($member->branch?->name)->filter()->unique()->implode(' ') : ($member->branch->name ?? ''))
                            ) }}">

                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="staff-user-avatar">
                                        {{ $initials ?: 'U' }}
                                    </div>

                                    <div class="min-width-0">
                                        <div class="fw-bold sp-title-text font-size-14">
                                            {{ $member->name }}

                                            @if($member->id === auth()->id())
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill ms-1 extra-small">
                                                    {{ __('messages.you') }}
                                                </span>
                                            @endif
                                        </div>

                                        <span class="text-secondary extra-small d-block text-truncate mt-1" style="max-width: 240px;">
                                            <i class="bi bi-envelope me-1"></i>{{ $member->email }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td class="text-center">
                                <span class="pill-badge role-pill">
                                    <i class="bi bi-shield-check"></i>
                                    {{ $member->display_role }}
                                </span>
                            </td>

                            <td class="text-center">
                                <span class="pill-badge branch-pill">
                                    <i class="bi bi-shop"></i>
                                    {{ $member->canAccessMultipleBranches() ? $member->managedBranches->pluck('name')->push($member->branch?->name)->filter()->unique()->implode(', ') : ($member->branch->name ?? 'No branch') }}
                                </span>
                            </td>

                            <td class="text-center">
                                @if($member->status === 'active')
                                    <span class="pill-badge status-active-pill">
                                        <span class="status-dot-glow"></span>
                                        {{ __('messages.active_status') }}
                                    </span>
                                @else
                                    <span class="pill-badge status-inactive-pill">
                                        <span class="status-dot-glow"></span>
                                        {{ __('messages.inactive_status') }}
                                    </span>
                                @endif
                            </td>

                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('tenant.staff.edit', $member->id) }}"
                                       class="tbl-action-btn tbl-btn-edit"
                                       title="{{ __('messages.edit') }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    @if($member->id !== auth()->id())
                                        <form action="{{ route('tenant.staff.destroy', $member->id) }}"
                                              method="POST"
                                              class="m-0"
                                              onsubmit="return confirm('{{ __('messages.confirm_delete_staff') }}');">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="tbl-action-btn tbl-btn-delete"
                                                    title="{{ __('messages.delete') }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="databaseEmptyRow">
                            <td colspan="5">
                                <div class="empty-state-wrapper">
                                    <div class="empty-graphic-ring">
                                        <div class="empty-avatar-icon">
                                            <i class="bi bi-person-fill"></i>
                                            <span class="empty-avatar-plus">+</span>
                                        </div>
                                    </div>

                                    <h4 class="fw-bold text-dark mb-2">
                                        {{ __('messages.no_staff_members_yet') }}
                                    </h4>

                                    <p class="text-secondary mb-4 mx-auto" style="max-width: 420px; font-size: 13.5px;">
                                        {{ __('messages.no_staff_empty_desc') }}
                                    </p>

                                    @if($canAdd)
                                        <a href="{{ route('tenant.staff.create') }}" class="btn-gradient-add px-4 py-2 text-decoration-none">
                                            <i class="bi bi-plus-lg fs-6"></i>
                                            {{ __('messages.add_staff') }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse

                    <tr id="searchEmptyRow" class="d-none">
                        <td colspan="5">
                            <div class="empty-state-wrapper py-5">
                                <div class="empty-graphic-ring" style="width: 70px; height: 70px;">
                                    <i class="bi bi-search fs-3 text-secondary"></i>
                                </div>
                                <h5 class="fw-bold text-white mb-1">{{ __('messages.no_matching_staff') }}</h5>
                                <p class="text-secondary extra-small mb-0">
                                    {{ __('messages.try_searching_different') }}
                                </p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($staff->hasPages())
            <div class="p-3 border-top border-secondary-subtle">
                {{ $staff->withQueryString()->links() }}
            </div>
        @endif
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('staffSearch');
        const staffRows = document.querySelectorAll('.staff-row');
        const searchEmptyRow = document.getElementById('searchEmptyRow');

        if (!searchInput) {
            return;
        }

        searchInput.addEventListener('input', function () {
            const searchValue = this.value.toLowerCase().trim();
            let visibleRows = 0;

            staffRows.forEach(function (row) {
                const searchableText = row.dataset.search || '';
                const shouldDisplay = searchableText.includes(searchValue);

                row.style.display = shouldDisplay ? '' : 'none';

                if (shouldDisplay) {
                    visibleRows++;
                }
            });

            if (searchEmptyRow) {
                searchEmptyRow.classList.toggle(
                    'd-none',
                    visibleRows > 0 || staffRows.length === 0
                );
            }
        });
    });
</script>
@endsection
