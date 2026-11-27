@extends('layouts.business')

@section('title', __('messages.service_request_details') . ' #' . $service_request->request_number)

@push('styles')
<style>
    /* Premium Enterprise SaaS Design System */
    .sr-container {
        width: 100%;
        max-width: none;
        margin: 0;
        font-family: inherit;
        color: var(--bs-body-color, #0f172a);
    }
    .sr-container, .sr-container *, #recordPaymentModal, #recordPaymentModal * {
        border-radius: 0 !important;
    }
    .sr-quick-nav { display: flex; flex-wrap: wrap; gap: .5rem; margin: 0 0 1.25rem; }
    .sr-quick-nav a { padding: .45rem .8rem; border: 1px solid var(--bs-border-color); border-radius: .5rem; color: var(--bs-body-color); text-decoration: none; font-size: .85rem; font-weight: 600; }
    .sr-quick-nav a:hover, .sr-quick-nav a:focus-visible { color: var(--bs-primary); border-color: var(--bs-primary); }
    .sr-container section[id] { scroll-margin-top: 6rem; }
    @media (max-width: 575.98px) {
        .sr-header-card, .sr-finance-strip { padding: 1rem; }
        .sr-finance-strip .finance-value { font-size: 1.05rem; overflow-wrap: anywhere; }
        .sr-finance-strip .finance-label { font-size: .66rem; }
        .sr-actions-bar { width: 100%; }
        .sr-actions-bar > .btn, .sr-actions-bar > form { flex: 1 1 auto; justify-content: center; }
    }

    .sr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        margin-bottom: 1.25rem;
        overflow: hidden;
        transition: border-color 0.15s ease;
    }
    .sr-card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .sr-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        letter-spacing: -0.01em;
        margin: 0;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .sr-card-body {
        padding: 1.25rem;
    }

    /* Top Service Header */
    .sr-header-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.5rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .sr-title {
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #0f172a;
        margin: 0 0 0.35rem 0;
        line-height: 1.25;
    }
    .sr-mono-ref {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 700;
        font-size: 0.85rem;
        letter-spacing: 0.05em;
        background: #f1f5f9;
        color: #334155;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .sr-meta-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.82rem;
        color: #64748b;
        margin-right: 1.25rem;
    }

    /* Financial Summary Strip */
    .sr-finance-strip {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .finance-col {
        display: flex;
        flex-direction: column;
    }
    .finance-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .finance-value {
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
    }
    .finance-currency {
        font-size: 0.8rem;
        font-weight: 600;
        color: #94a3b8;
        margin-left: 0.25rem;
    }

    /* Stepper Workflow */
    .sr-stepper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        padding: 0.5rem 0;
        margin: 0;
        list-style: none;
    }
    .sr-step {
        flex: 1;
        position: relative;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .sr-step:not(:last-child)::after {
        content: '';
        position: absolute;
        top: 18px;
        left: 50%;
        width: 100%;
        height: 2px;
        background: #e2e8f0;
        z-index: 1;
    }
    .sr-step.is-done:not(:last-child)::after {
        background: #10b981;
    }
    .sr-step.is-active:not(:last-child)::after {
        background: #e2e8f0;
    }
    .sr-step-bubble {
        position: relative;
        z-index: 2;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        font-weight: 700;
        background: #f8fafc;
        border: 2px solid #cbd5e1;
        color: #64748b;
        transition: all 0.2s ease;
    }
    .sr-step.is-done .sr-step-bubble {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
    }
    .sr-step.is-active .sr-step-bubble {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
    }
    .sr-step.is-pending .sr-step-bubble {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #94a3b8;
    }
    .sr-step-title {
        font-size: 0.8rem;
        font-weight: 700;
        color: #0f172a;
        margin-top: 0.6rem;
    }
    .sr-step.is-pending .sr-step-title {
        color: #94a3b8;
    }
    .sr-step-desc {
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 0.15rem;
        max-width: 140px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Key Facts Grid */
    .sr-fact-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #f1f5f9;
    }
    .sr-fact-item {
        display: flex;
        flex-direction: column;
    }
    .sr-fact-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.2rem;
    }
    .sr-fact-val {
        font-size: 0.88rem;
        font-weight: 600;
        color: #0f172a;
    }

    /* Clean Tables */
    .sr-table {
        width: 100%;
        margin-bottom: 0;
        font-size: 0.88rem;
    }
    .sr-table th {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 1rem;
        white-space: nowrap;
    }
    .sr-table td {
        padding: 0.85rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: #0f172a;
    }
    .sr-table tr:last-child td {
        border-bottom: none;
    }

    /* Line item summary */
    .sr-summary-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.55rem 0;
        font-size: 0.9rem;
        color: #334155;
    }
    .sr-summary-line strong {
        color: #0f172a;
    }

    /* Timeline / Activity */
    .sr-timeline {
        position: relative;
        padding-left: 1.5rem;
        list-style: none;
        margin: 0;
    }
    .sr-timeline::before {
        content: '';
        position: absolute;
        top: 5px;
        bottom: 5px;
        left: 7px;
        width: 2px;
        background: #e2e8f0;
    }
    .sr-timeline-item {
        position: relative;
        margin-bottom: 1.25rem;
    }
    .sr-timeline-item:last-child {
        margin-bottom: 0;
    }
    .sr-timeline-dot {
        position: absolute;
        left: -1.5rem;
        top: 3px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ffffff;
        border: 3px solid #2563eb;
        box-shadow: 0 0 0 2px #ffffff;
    }
    .sr-timeline-dot.dot-success { border-color: #10b981; }
    .sr-timeline-dot.dot-warning { border-color: #f59e0b; }
    .sr-timeline-dot.dot-secondary { border-color: #94a3b8; }
    .sr-timeline-content {
        font-size: 0.85rem;
    }
    .sr-timeline-title {
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.15rem;
    }
    .sr-timeline-time {
        font-size: 0.72rem;
        color: #64748b;
    }

    /* Customer Quick Card */
    .avatar-circle {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #e0e7ff;
        color: #4338ca;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1rem;
        flex-shrink: 0;
    }

    /* Buttons */
    .btn-action-primary {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        font-weight: 600;
    }
    .btn-action-primary:hover {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    /* Compatibility details helpers */
    .sr-pad { padding: 1.25rem; }
    .sr-muted { color: #64748b; }
    .sr-count { font-size: 0.8rem; color: #94a3b8; font-weight: normal; margin-left: 0.35rem; }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .sr-card,
    html[data-bs-theme="dark"] .sr-header-card,
    html[data-bs-theme="dark"] .sr-finance-strip {
        background: #0f172a !important;
        border-color: #1e293b !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.4) !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sr-card-header {
        background: #0f172a !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sr-card-title,
    html[data-bs-theme="dark"] .sr-title,
    html[data-bs-theme="dark"] .sr-fact-val,
    html[data-bs-theme="dark"] .sr-step-title,
    html[data-bs-theme="dark"] .sr-timeline-title,
    html[data-bs-theme="dark"] .sr-summary-line strong,
    html[data-bs-theme="dark"] .sr-table td {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sr-mono-ref {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #cbd5e1 !important;
    }
    html[data-bs-theme="dark"] .sr-table th {
        background: #1e293b !important;
        border-bottom-color: #334155 !important;
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .sr-table td,
    html[data-bs-theme="dark"] .sr-fact-grid,
    html[data-bs-theme="dark"] .sr-summary-line,
    html[data-bs-theme="dark"] .sr-step:not(:last-child)::after,
    html[data-bs-theme="dark"] .sr-timeline::before {
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sr-step.is-pending .sr-step-bubble {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #64748b !important;
    }
    html[data-bs-theme="dark"] .sr-timeline-dot {
        background: #0f172a !important;
        box-shadow: 0 0 0 2px #0f172a !important;
    }
    html[data-bs-theme="dark"] .sr-meta-pill,
    html[data-bs-theme="dark"] .sr-fact-label,
    html[data-bs-theme="dark"] .finance-label,
    html[data-bs-theme="dark"] .sr-step-desc,
    html[data-bs-theme="dark"] .sr-timeline-time,
    html[data-bs-theme="dark"] .sr-summary-line,
    html[data-bs-theme="dark"] .sr-muted {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .avatar-circle {
        background: #1e1b4b !important;
        color: #a5b4fc !important;
    }
    html[data-bs-theme="dark"] .modal-content {
        background: #0f172a !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .modal-header,
    html[data-bs-theme="dark"] .modal-footer {
        border-color: #1e293b !important;
    }

    @media print {
        .sr-actions-bar, .sr-back-btn, .sr-quick-nav, .modal, .btn, .dropdown, header.navbar, aside.sf-sidebar {
            display: none !important;
        }
        .sr-card, .sr-header-card, .sr-finance-strip {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
            break-inside: avoid;
        }
    }
</style>
@endpush

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $finalBill = (float) $service_request->final_customer_cost;
    $paidAmount = (float) $service_request->total_paid_amount;
    $dueAmount = (float) $service_request->total_due_amount;
    $labourCost = (float) $service_request->total_service_labor_cost;
    $materialsCost = (float) $service_request->total_material_cost;
    $internalCost = (float) $service_request->total_actual_cost;
    $netProfit = (float) $service_request->estimated_profit;

    $stage = in_array($service_request->status, ['pending', 'in_progress', 'completed', 'cancelled']) ? $service_request->status : 'pending';
    $stageBadge = [
        'pending' => ['bg' => 'bg-warning-subtle text-warning border border-warning-subtle', 'icon' => 'bi-hourglass-split', 'label' => __('service_request_show.status_pending')],
        'in_progress' => ['bg' => 'bg-primary-subtle text-primary border border-primary-subtle', 'icon' => 'bi-play-circle', 'label' => __('service_request_show.status_in_progress')],
        'completed' => ['bg' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'bi-check-circle-fill', 'label' => __('service_request_show.status_completed')],
        'cancelled' => ['bg' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'icon' => 'bi-x-circle', 'label' => __('service_request_show.status_cancelled')],
    ][$stage];

    $cleanPhone = preg_replace('/[^0-9]/', '', $service_request->customer->phone ?? '');
    if ($cleanPhone && str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '255' . substr($cleanPhone, 1);
    }

    $customerInitials = 'CU';
    if (!empty($service_request->customer?->name)) {
        $parts = explode(' ', trim($service_request->customer->name));
        $customerInitials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    }

    $allPayments = $service_request->sales->flatMap(function($s) {
        return $s->payments ?? collect();
    })->sortByDesc('paid_at');
@endphp

<div class="sr-container py-3">
    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3 d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                <strong>{{ __('service_request_show.notice') }}</strong>
            </div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Breadcrumb Navigation --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 sr-back-btn d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>{{ __('service_request_show.requests') }}</span>
        </a>
        <div class="text-muted small">
            <span>{{ $service_request->branch->name ?? __('service_request_show.main_branch') }}</span>
            <span class="mx-1.5">•</span>
            <span>{{ $service_request->requested_date?->format('d M Y') ?? $service_request->created_at->format('d M Y') }}</span>
        </div>
    </div>

    {{-- Compact Service Header --}}
    <header class="sr-header-card">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="sr-mono-ref">
                        #{{ $service_request->request_number }}
                        <button type="button" class="btn btn-link p-0 text-muted border-0 lh-1" onclick="copyRef('{{ $service_request->request_number }}')" title="Copy Reference">
                            <i class="bi bi-clipboard" id="refCopyIcon"></i>
                        </button>
                    </span>
                    <span class="badge rounded-pill px-3 py-1.5 {{ $stageBadge['bg'] }} d-inline-flex align-items-center gap-1.5 small fw-semibold">
                        <i class="bi {{ $stageBadge['icon'] }}"></i>
                        {{ $stageBadge['label'] }}
                    </span>
                    @if($service_request->isCompleted())
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1 small fw-semibold">
                            <i class="bi bi-lock-fill me-1"></i> Locked
                        </span>
                    @endif
                </div>
                <h1 class="sr-title">{{ $service_request->service->name ?? __('service_request_show.general_service') }}</h1>
                <div class="d-flex align-items-center flex-wrap pt-1">
                    <span class="sr-meta-pill">
                        <i class="bi bi-person"></i>
                        <strong>{{ $service_request->customer->name ?? __('service_request_show.guest') }}</strong>
                        @if($service_request->customer?->phone)
                            <span class="text-muted">({{ $service_request->customer->phone }})</span>
                        @endif
                    </span>
                </div>
            </div>

            {{-- Action Toolbar --}}
            <div class="d-flex align-items-center gap-2 flex-wrap sr-actions-bar">
                @if($dueAmount > 0)
                    <button type="button" class="btn btn-success d-inline-flex align-items-center gap-1.5 px-3 py-2 fw-semibold rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                        <i class="bi bi-plus-circle"></i>
                        <span>{{ __('service_request_show.record_payment') }}</span>
                    </button>
                @endif

                @if($service_request->isCompleted())
                    <a href="{{ route('tenant.service-requests.invoice', $service_request->id) }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-1.5 px-3 py-2 fw-semibold rounded-3">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>{{ __('service_request_show.invoice_pdf') }}</span>
                    </a>
                    @include('tenant.service-requests.partials.unlock', ['lockedRequest' => $service_request, 'unlockButtonClass' => 'btn btn-outline-secondary d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 fw-semibold'])
                @else
                    <div class="dropdown">
                        <button class="btn btn-action-primary dropdown-toggle d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-arrow-repeat"></i>
                            <span>{{ __('service_request_show.change_stage') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                            @foreach(['pending' => 'set_pending', 'in_progress' => 'start', 'completed' => 'finish', 'cancelled' => 'cancel_request'] as $nextStage => $label)
                                @if($stage !== $nextStage)
                                    <li>
                                        <form method="POST" action="{{ route('tenant.service-requests.status-update', $service_request->id) }}" @if($nextStage === 'cancelled') onsubmit="return confirm(@js(__('service_request_show.confirm_cancel')))" @endif>
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $nextStage }}">
                                            <button type="submit" class="dropdown-item py-2 {{ $nextStage === 'cancelled' ? 'text-danger' : '' }} d-flex align-items-center gap-2">
                                                @if($nextStage === 'pending') <i class="bi bi-hourglass text-warning"></i>
                                                @elseif($nextStage === 'in_progress') <i class="bi bi-play-circle text-primary"></i>
                                                @elseif($nextStage === 'completed') <i class="bi bi-check-circle text-success"></i>
                                                @else <i class="bi bi-x-circle text-danger"></i> @endif
                                                <span>{{ __('service_request_show.' . $label) }}</span>
                                            </button>
                                        </form>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('tenant.service-requests.edit', $service_request->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 fw-semibold">
                        <i class="bi bi-pencil"></i>
                        <span>{{ __('service_request_show.edit') }}</span>
                    </a>
                @endif

                <button type="button" onclick="window.print()" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 fw-semibold" title="Print Request">
                    <i class="bi bi-printer"></i>
                    <span>{{ __('service_request_show.print') }}</span>
                </button>
            </div>
        </div>
    </header>

    {{-- Compact Financial Summary Strip --}}
    <section class="sr-finance-strip" aria-label="{{ __('service_request_show.customer_bill') }}">
        <div class="row align-items-center g-3">
            <div class="col-6 col-md-4">
                <div class="finance-col">
                    <span class="finance-label">{{ __('service_request_show.bill_total') }}</span>
                    <div class="d-flex align-items-baseline">
                        <span class="finance-value text-dark-emphasis">{{ number_format($finalBill, 2) }}</span>
                        <span class="finance-currency">{{ $currency }}</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 border-start-md">
                <div class="finance-col">
                    <span class="finance-label">{{ __('service_request_show.paid_amount') }}</span>
                    <div class="d-flex align-items-baseline">
                        <span class="finance-value text-success">{{ number_format($paidAmount, 2) }}</span>
                        <span class="finance-currency">{{ $currency }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4 border-start-md">
                <div class="finance-col">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="finance-label mb-0">{{ __('service_request_show.balance') }}</span>
                        @if($dueAmount <= 0)
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5 small fw-semibold">
                                <i class="bi bi-check2"></i> {{ __('service_request_show.fully_paid') }}
                            </span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 small fw-semibold">
                                Due Now
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-baseline">
                        <span class="finance-value {{ $dueAmount > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($dueAmount, 2) }}
                        </span>
                        <span class="finance-currency">{{ $currency }}</span>
                    </div>
                </div>
            </div>
        </div>

    </section>

    <nav class="sr-quick-nav" aria-label="{{ __('service_request_show.request_details') }}">
        <a href="#request-details">{{ __('service_request_show.request_details') }}</a>
        <a href="#request-products">{{ __('service_request_show.products') }}</a>
        <a href="#request-billing">{{ __('service_request_show.bill_breakdown') }}</a>
        <a href="#request-payments">{{ __('service_request_show.payments_history') }}</a>
        <a href="#request-customer">{{ __('service_request_show.customer_details') }}</a>
    </nav>

    {{-- Main Two-Column Layout --}}
    <div class="row g-4">
        {{-- Left Column: Main Content (68%) --}}
        <div class="col-12 col-lg-8">
            {{-- Request Details Card --}}
            <section class="sr-card" id="request-details">
                <div class="sr-card-header">
                    <h2 class="sr-card-title">
                        <i class="bi bi-card-text text-primary"></i>
                        <span>{{ __('service_request_show.request_details') }}</span>
                    </h2>
                    @if(!$service_request->isCompleted())
                        <a href="{{ route('tenant.service-requests.edit', $service_request->id) }}" class="btn btn-sm btn-outline-secondary py-1 px-2.5 rounded-pill small">
                            <i class="bi bi-pencil me-1"></i> Edit
                        </a>
                    @endif
                </div>
                <div class="sr-card-body">
                    <div class="mb-3">
                        <label class="sr-fact-label">{{ __('service_request_show.description') }}</label>
                        <p class="mb-0 text-dark-emphasis" style="white-space: pre-line; line-height: 1.6;">
                            {{ $service_request->problem ?: __('service_request_show.no_description') }}
                        </p>
                    </div>

                    <div class="sr-fact-grid">
                        <div class="sr-fact-item">
                            <span class="sr-fact-label">{{ __('service_request_show.requested') }}</span>
                            <span class="sr-fact-val">{{ $service_request->requested_date?->format('d M Y, H:i') ?? __('service_request_show.not_added') }}</span>
                        </div>
                        <div class="sr-fact-item">
                            <span class="sr-fact-label">{{ __('service_request_show.target') }}</span>
                            <span class="sr-fact-val">{{ $service_request->target_date?->format('d M Y') ?? __('service_request_show.not_scheduled') }}</span>
                        </div>
                        <div class="sr-fact-item">
                            <span class="sr-fact-label">{{ __('service_request_show.priority') }}</span>
                            <span class="sr-fact-val text-capitalize">{{ $service_request->priority ?? 'Normal' }}</span>
                        </div>
                        <div class="sr-fact-item">
                            <span class="sr-fact-label">{{ __('messages.category') }}</span>
                            <span class="sr-fact-val">{{ $service_request->service?->category?->name ?? 'General' }}</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Products & Materials Used --}}
            <section class="sr-card" id="request-products">
                <div class="sr-card-header">
                    <h2 class="sr-card-title">
                        <i class="bi bi-box-seam text-primary"></i>
                        <span>{{ __('service_request_show.products') }}</span>
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill small">{{ $service_request->products->count() }}</span>
                    </h2>
                    @if(!$service_request->isCompleted())
                        <a href="{{ route('tenant.service-requests.edit', $service_request->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2.5 rounded-pill small">
                            <i class="bi bi-plus-lg me-1"></i> {{ __('service_request_show.add_products') }}
                        </a>
                    @endif
                </div>
                <div class="p-0">
                    @include('tenant.service-requests.partials.show-materials')
                </div>
            </section>

            {{-- External Materials (if any) --}}
            @if(!empty($service_request->external_materials))
                <section class="sr-card">
                    <div class="sr-card-header">
                        <h2 class="sr-card-title">
                            <i class="bi bi-cart-check text-primary"></i>
                            <span>{{ __('external_materials.title') }}</span>
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill small">{{ count($service_request->external_materials) }}</span>
                        </h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table sr-table">
                            <thead>
                                <tr>
                                    <th>{{ __('external_materials.name') }}</th>
                                    <th>{{ __('service_request_show.quantity') }}</th>
                                    <th class="text-end">{{ __('service_request_show.material_charge') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($service_request->external_materials as $material)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold">{{ $material['name'] }}</span>
                                            <small class="d-block text-muted">{{ __('external_materials.' . ($material['source'] ?? 'external')) }}</small>
                                        </td>
                                        <td>{{ format_quantity($material['quantity']) }}</td>
                                        <td class="text-end fw-semibold">
                                            {{ number_format(($material['source'] ?? '') === 'customer' ? 0 : ($material['quantity'] * ($material['unit_price'] ?? 0)), 2) }} {{ $currency }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Work Notes & Technical Diagnosis (if present) --}}
            @if($service_request->diagnosis || $service_request->technician_notes || $service_request->customer_notes || $service_request->internal_notes)
                <section class="sr-card">
                    <div class="sr-card-header">
                        <h2 class="sr-card-title">
                            <i class="bi bi-journal-text text-primary"></i>
                            <span>{{ __('service_request_show.work_record') }}</span>
                        </h2>
                    </div>
                    <div class="sr-card-body">
                        @if($service_request->diagnosis)
                            <div class="mb-3">
                                <label class="sr-fact-label">{{ __('service_request_show.diagnosis') }}</label>
                                <p class="text-dark-emphasis mb-0 bg-light p-3 rounded-3 small" style="white-space: pre-line;">{{ $service_request->diagnosis }}</p>
                            </div>
                        @endif
                        @if($service_request->technician_notes)
                            <div class="mb-3">
                                <label class="sr-fact-label">{{ __('service_request_show.action_taken') }}</label>
                                <p class="text-dark-emphasis mb-0 bg-light p-3 rounded-3 small" style="white-space: pre-line;">{{ $service_request->technician_notes }}</p>
                            </div>
                        @endif
                        @if($service_request->customer_notes)
                            <div class="mb-3">
                                <label class="sr-fact-label">{{ __('service_request_show.customer_notes') }}</label>
                                <p class="text-dark-emphasis mb-0 bg-light p-3 rounded-3 small" style="white-space: pre-line;">{{ $service_request->customer_notes }}</p>
                            </div>
                        @endif
                        @if($service_request->internal_notes)
                            <div>
                                <label class="sr-fact-label">{{ __('service_request_show.internal_notes') }}</label>
                                <p class="text-dark-emphasis mb-0 bg-light p-3 rounded-3 small" style="white-space: pre-line;">{{ $service_request->internal_notes }}</p>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Billing Breakdown --}}
            <section class="sr-card" id="request-billing">
                <div class="sr-card-header">
                    <h2 class="sr-card-title">
                        <i class="bi bi-receipt text-primary"></i>
                        <span>{{ __('service_request_show.bill_breakdown') }}</span>
                    </h2>
                </div>
                <div class="sr-card-body">
                    <div class="sr-summary-line">
                        <span>{{ __('service_request_show.service_charge') }}</span>
                        <strong>{{ number_format($service_request->base_service_charge, 2) }} {{ $currency }}</strong>
                    </div>
                    <div class="sr-summary-line">
                        <span>{{ __('service_request_show.shop_materials') }}</span>
                        <span>{{ number_format($service_request->billable_materials_price - $service_request->external_materials_price, 2) }} {{ $currency }}</span>
                    </div>
                    @if($service_request->external_materials_price > 0)
                        <div class="sr-summary-line">
                            <span>{{ __('external_materials.title') }}</span>
                            <span>{{ number_format($service_request->external_materials_price, 2) }} {{ $currency }}</span>
                        </div>
                    @endif
                    <div class="sr-summary-line border-top mt-2 pt-3 fs-5">
                        <strong class="text-dark-emphasis">{{ __('service_request_show.final_bill') }}</strong>
                        <strong class="text-primary">{{ number_format($finalBill, 2) }} {{ $currency }}</strong>
                    </div>

                    {{-- Internal Business Costs & Profit (Collapsible) --}}
                    <div class="mt-4 pt-3 border-top">
                        <button class="btn btn-sm btn-link p-0 text-muted text-decoration-none d-flex align-items-center gap-1.5 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#internalCostDetails" aria-expanded="false">
                            <i class="bi bi-chevron-down"></i>
                            <span>{{ __('service_request_show.business_costs') }} &amp; Margin</span>
                        </button>
                        <div class="collapse mt-3" id="internalCostDetails">
                            <div class="p-3 bg-light rounded-3">
                                <div class="sr-summary-line py-1 small">
                                    <span>{{ __('service_request_show.labour_cost') }}</span>
                                    <span>{{ number_format($labourCost, 2) }} {{ $currency }}</span>
                                </div>
                                <div class="sr-summary-line py-1 small">
                                    <span>{{ __('service_request_show.materials_cost') }}</span>
                                    <span>{{ number_format($materialsCost, 2) }} {{ $currency }}</span>
                                </div>
                                <div class="sr-summary-line py-1 border-top mt-1 pt-1 small fw-bold">
                                    <span>{{ __('service_request_show.internal_cost') }}</span>
                                    <span>{{ number_format($internalCost, 2) }} {{ $currency }}</span>
                                </div>
                                <div class="sr-summary-line py-1 small fw-bold">
                                    <span>{{ __('service_request_show.profit') }}</span>
                                    <span class="{{ $netProfit < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ number_format($netProfit, 2) }} {{ $currency }}
                                    </span>
                                </div>
                            </div>
                            @include('tenant.service-requests.partials.labour-payments')
                        </div>
                    </div>
                </div>
            </section>

            {{-- Payments Received --}}
            <section class="sr-card" id="request-payments">
                <div class="sr-card-header">
                    <h2 class="sr-card-title">
                        <i class="bi bi-cash-stack text-success"></i>
                        <span>{{ __('service_request_show.payments_history') }}</span>
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill small">{{ $allPayments->count() }}</span>
                    </h2>
                    @if($dueAmount > 0)
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                            <i class="bi bi-plus-lg me-1"></i> Record Payment
                        </button>
                    @endif
                </div>
                <div class="p-0">
                    @if($allPayments->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table sr-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th>Note</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($allPayments as $payment)
                                        <tr>
                                            <td>
                                                <span class="fw-semibold">{{ $payment->paid_at ? $payment->paid_at->format('d M Y, H:i') : $payment->created_at->format('d M Y') }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark-emphasis border text-capitalize px-2 py-1">
                                                    {{ str_replace('_', ' ', $payment->method ?? 'Cash') }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="font-monospace small text-muted">{{ $payment->reference ?: '—' }}</span>
                                            </td>
                                            <td>
                                                <span class="small text-muted text-truncate d-inline-block" style="max-width: 180px;">{{ $payment->note ?: '—' }}</span>
                                            </td>
                                            <td class="text-end fw-bold text-success">
                                                {{ number_format($payment->amount, 2) }} {{ $currency }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="sr-pad text-center py-4 text-muted">
                            <i class="bi bi-wallet2 fs-2 d-block mb-2 text-muted opacity-50"></i>
                            <div class="fw-semibold">No payments recorded yet.</div>
                            <small class="d-block text-muted mb-3">Customer has an outstanding balance of {{ number_format($dueAmount, 2) }} {{ $currency }}.</small>
                            @if($dueAmount > 0)
                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                                    <i class="bi bi-plus-lg me-1"></i> Add First Payment
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

        </div>

        {{-- Right Column: Supporting Info (32%) --}}
        <div class="col-12 col-lg-4">
            {{-- Customer Information Card --}}
            <section class="sr-card" id="request-customer">
                <div class="sr-card-header">
                    <h2 class="sr-card-title">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span>{{ __('service_request_show.customer_details') }}</span>
                    </h2>
                </div>
                <div class="sr-card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="avatar-circle">
                            {{ $customerInitials }}
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark-emphasis">{{ $service_request->customer->name ?? __('service_request_show.guest') }}</h6>
                            <small class="text-muted">{{ $service_request->customer?->phone ?: __('service_request_show.no_phone') }}</small>
                        </div>
                    </div>

                    @if($service_request->customer?->email)
                        <div class="mb-3 small text-muted">
                            <i class="bi bi-envelope me-1.5"></i>
                            <span class="text-break">{{ $service_request->customer->email }}</span>
                        </div>
                    @endif

                    @if($cleanPhone)
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <a href="tel:+{{ $cleanPhone }}" class="btn btn-outline-primary btn-sm flex-fill rounded-pill d-inline-flex align-items-center justify-content-center gap-1.5 py-1.5 fw-semibold">
                                <i class="bi bi-telephone"></i>
                                <span>{{ __('service_request_show.call') }}</span>
                            </a>
                            <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode(__('service_request_show.whatsapp_message', ['name' => $service_request->customer->name ?? '', 'number' => $service_request->request_number])) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm flex-fill rounded-pill d-inline-flex align-items-center justify-content-center gap-1.5 py-1.5 fw-semibold">
                                <i class="bi bi-whatsapp"></i>
                                <span>WhatsApp</span>
                            </a>
                        </div>
                    @endif

                </div>
            </section>

            {{-- Assigned Technician Card --}}
            <section class="sr-card">
                <div class="sr-card-header">
                    <h2 class="sr-card-title">
                        <i class="bi bi-person-gear text-primary"></i>
                        <span>{{ __('service_request_show.technicians') }}</span>
                    </h2>
                    @if(!$service_request->isCompleted())
                        <a href="{{ route('tenant.service-requests.dispatch-form', $service_request->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2.5 rounded-pill small">
                            {{ __('service_request_show.change_technician') }}
                        </a>
                    @endif
                </div>
                <div class="sr-card-body">
                    @forelse($service_request->technicians as $tech)
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.8rem;">
                                    {{ strtoupper(substr($tech->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-semibold small text-dark-emphasis">{{ $tech->name }}</div>
                                    <small class="text-muted">{{ $tech->phone ?? 'Technician' }}</small>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success rounded-pill small">Active</span>
                        </div>
                    @empty
                        <div class="text-center py-3 text-muted">
                            <i class="bi bi-person-x fs-3 d-block mb-1 opacity-50"></i>
                            <div class="small">{{ __('service_request_show.no_technicians') }}</div>
                            @if(!$service_request->isCompleted())
                                <a href="{{ route('tenant.service-requests.dispatch-form', $service_request->id) }}" class="btn btn-sm btn-primary rounded-pill px-3 mt-2">
                                    {{ __('service_request_show.assign_now') }}
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Tools & Equipment Issued (if any) --}}
            @if($service_request->tools->isNotEmpty())
                <section class="sr-card">
                    <div class="sr-card-header">
                        <h2 class="sr-card-title">
                            <i class="bi bi-tools text-primary"></i>
                            <span>{{ __('service_request_show.tools') }}</span>
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill small">{{ $service_request->tools->count() }}</span>
                        </h2>
                    </div>
                    <div class="sr-card-body p-0">
                        <ul class="list-group list-group-flush small">
                            @foreach($service_request->tools as $tool)
                                <li class="list-group-item d-flex align-items-center justify-content-between px-3 py-2.5">
                                    <div>
                                        <div class="fw-semibold text-dark-emphasis">{{ $tool->name }}</div>
                                        <div class="text-muted small">Qty: {{ format_quantity($tool->pivot->quantity_used) }} {{ $tool->unit }}</div>
                                    </div>
                                    <span class="badge {{ $tool->pivot->is_returned ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} rounded-pill">
                                        {{ __('service_request_show.' . ($tool->pivot->is_returned ? 'returned' : 'in_use')) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

            {{-- Invoices / Sales (if created) --}}
            @if($service_request->sales->isNotEmpty())
                <section class="sr-card">
                    <div class="sr-card-header">
                        <h2 class="sr-card-title">
                            <i class="bi bi-file-earmark-text text-primary"></i>
                            <span>{{ __('service_request_show.invoices') }}</span>
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill small">{{ $service_request->sales->count() }}</span>
                        </h2>
                    </div>
                    <div class="sr-card-body p-0">
                        <ul class="list-group list-group-flush small">
                            @foreach($service_request->sales as $sale)
                                <li class="list-group-item d-flex align-items-center justify-content-between px-3 py-2.5">
                                    <div>
                                        <a href="{{ route('tenant.sales.show', $sale->id) }}" class="fw-bold text-decoration-none text-primary">
                                            {{ $sale->sale_no ?: '#' . $sale->id }}
                                        </a>
                                        <div class="text-muted small">Due: {{ number_format($sale->due_amount, 2) }} {{ $currency }}</div>
                                    </div>
                                    <span class="fw-bold text-dark-emphasis">{{ number_format($sale->total, 2) }} {{ $currency }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

        </div>
    </div>
</div>

{{-- Record Payment Modal --}}
@if($dueAmount > 0)
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-labelledby="recordPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 rounded-4">
            <form action="{{ route('tenant.service-requests.payment', $service_request->id) }}" method="POST">
                @csrf
                <div class="modal-header px-4 pt-4 pb-2 border-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark-emphasis" id="recordPaymentModalLabel">{{ __('service_request_show.record_payment') }}</h5>
                        <p class="text-muted small mb-0">Record customer payment against Request #{{ $service_request->request_number }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="p-3 bg-light rounded-3 mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="small text-muted d-block">{{ __('service_request_show.balance') }}</span>
                            <span class="fs-4 fw-bold text-danger">{{ number_format($dueAmount, 2) }}</span>
                            <span class="small text-muted">{{ $currency }}</span>
                        </div>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 small">Due Now</span>
                    </div>

                    <div class="mb-3">
                        <label for="request-payment-amount" class="form-label small fw-semibold text-muted mb-1">{{ __('service_request_show.payment_amount') }} ({{ $currency }}) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 fw-semibold text-muted">{{ $currency }}</span>
                            <input id="request-payment-amount" type="number" name="amount" min="0.01" max="{{ $dueAmount }}" step="0.01" value="{{ old('amount', $dueAmount) }}" class="form-control form-control-lg border-start-0 fw-bold fs-4 text-center @error('amount') is-invalid @enderror" required>
                        </div>
                        <div class="form-text small text-muted mt-1">{{ __('service_request_show.payment_help') }} {{ number_format($dueAmount, 2) }} {{ $currency }}.</div>
                        @error('amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="request-payment-method" class="form-label small fw-semibold text-muted mb-1">Njia ya Malipo (Payment Method) <span class="text-danger">*</span></label>
                        @include('tenant.service-requests.partials.payment-method', ['paymentMethodId' => 'request-payment-method'])
                    </div>
                </div>
                <div class="modal-footer px-4 pb-4 pt-2 border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3 fw-semibold" data-bs-dismiss="modal">{{ __('service_request_show.cancel') }}</button>
                    <button type="submit" class="btn btn-success rounded-3 px-4 fw-bold">
                        <i class="bi bi-check2 me-1"></i> {{ __('service_request_show.confirm_payment') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    function copyRef(ref) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(ref).then(showCopied);
        } else {
            const t = document.createElement('input');
            t.value = ref;
            document.body.appendChild(t);
            t.select();
            document.execCommand('copy');
            document.body.removeChild(t);
            showCopied();
        }
    }

    function showCopied() {
        const icon = document.getElementById('refCopyIcon');
        if (icon) {
            icon.classList.remove('bi-clipboard');
            icon.classList.add('bi-check', 'text-success');
            setTimeout(() => {
                icon.classList.remove('bi-check', 'text-success');
                icon.classList.add('bi-clipboard');
            }, 1800);
        }
    }
</script>
@endpush

@endsection
