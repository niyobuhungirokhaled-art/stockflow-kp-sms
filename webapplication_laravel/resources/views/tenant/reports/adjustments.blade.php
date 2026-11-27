@extends('layouts.business')

@section('title', __('messages.stock_adjustments_report') ?? 'Stock Adjustments Report')

@section('content')
@php
    $currency = auth()->user()->business->currency_symbol ?? 'TZS';
    $totalAddQty = 0;
    $totalReduceQty = 0;
    $totalAddVal = 0;
    $totalReduceVal = 0;
    $totalCorrectionQty = 0;
    $totalCorrectionVal = 0;
    
    foreach($movements as $m) {
        if ($m->type === 'adjustment_add') {
            $totalAddQty += $m->quantity;
            $totalAddVal += $m->total_cost;
        } else {
            $totalReduceQty += $m->quantity;
            $totalReduceVal += $m->total_cost;
        }
        if ($m->isReconciliation()) {
            $totalCorrectionQty += $m->quantity;
            $totalCorrectionVal += $m->total_cost;
        }
    }
@endphp

<!-- Custom Styles for Premium Report Page -->
<style>
    .adj-stat-card {
        border-radius: 16px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .adj-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(16, 24, 40, 0.08) !important;
    }
    .adj-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 1.35rem;
    }
    .adj-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: var(--bs-primary-bg-subtle, #e0f2fe);
        color: var(--bs-primary, #0284c7);
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
    }
    .adj-img-wrapper {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        overflow: hidden;
        background-color: var(--bs-secondary-bg);
        display: grid;
        place-items: center;
        border: 1px solid var(--bs-border-color);
        flex-shrink: 0;
    }
    .adj-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    /* Global Adaptive Dark Mode Styles */
    html[data-bs-theme="dark"] .adj-stat-card {
        background-color: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .card {
        background-color: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .table {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .table-hover tbody tr:hover {
        background-color: rgba(255, 255, 255, 0.02) !important;
    }
    html[data-bs-theme="dark"] thead.bg-light {
        background-color: #131e35 !important;
    }
    html[data-bs-theme="dark"] .table td, html[data-bs-theme="dark"] .table th {
        border-color: #334155 !important;
    }
</style>

<!-- Header & Filters -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h3 class="mb-1 fw-extrabold text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-journal-text text-primary"></i> {{ __('messages.stock_adjustments_report') ?? 'Stock Adjustments Report' }}
                        </h3>
                        <p class="text-muted mb-0 small">{{ __('messages.track_manual_adjustments') ?? 'Track all manual stock additions and reductions.' }}</p>
                    </div>
                    
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <form action="{{ route('tenant.reports.adjustments') }}" method="GET" class="d-flex gap-2">
                            <div class="input-group">
                                <span class="input-group-text border-0 bg-light rounded-start-pill"><i class="bi bi-calendar3 text-muted"></i></span>
                                <select name="date_range" class="form-select border-0 bg-light rounded-end-pill px-3 shadow-none" onchange="this.form.submit()">
                                    <option value="today" {{ ($filters['date_range'] ?? '') == 'today' ? 'selected' : '' }}>{{ __('messages.today') ?? 'Today' }}</option>
                                    <option value="this_week" {{ ($filters['date_range'] ?? '') == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') ?? 'This Week' }}</option>
                                    <option value="this_month" {{ ($filters['date_range'] ?? '') == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') ?? 'This Month' }}</option>
                                    <option value="last_month" {{ ($filters['date_range'] ?? '') == 'last_month' ? 'selected' : '' }}>{{ __('messages.last_month') ?? 'Last Month' }}</option>
                                </select>
                            </div>
                            
                            @if(count($branches) > 1)
                            <div class="input-group">
                                <span class="input-group-text border-0 bg-light rounded-start-pill"><i class="bi bi-building text-muted"></i></span>
                                <select name="branch_id" class="form-select border-0 bg-light rounded-end-pill px-3 shadow-none" onchange="this.form.submit()">
                                    <option value="">{{ __('messages.all_branches') ?? 'All Branches' }}</option>
                                    @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                        </form>
                        <div class="vr bg-secondary-subtle d-none d-md-block" style="height: 30px;"></div>
                        <a href="{{ route('tenant.reports.profit') }}" class="btn btn-light rounded-pill px-4 fw-semibold border-secondary-subtle">
                            <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back_to_profit_report') ?? 'Back to Profit Report' }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-4 mb-4">
    <!-- Stat 1: Total Movements -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm adj-stat-card">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="adj-stat-icon bg-primary-subtle text-primary" style="background-color: rgba(18, 100, 244, 0.1) !important; color: #1264f4 !important;">
                    <i class="bi bi-sliders"></i>
                </div>
                <div>
                    <span class="text-muted small fw-medium d-block">Total Adjustments</span>
                    <h3 class="fw-extrabold mb-0 text-dark">{{ number_format($adjustmentSummary['count']) }}</h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stat 2: Total Additions Value -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm adj-stat-card">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="adj-stat-icon bg-success-subtle text-success" style="background-color: rgba(16, 185, 129, 0.1) !important; color: #10b981 !important;">
                    <i class="bi bi-plus-circle"></i>
                </div>
                <div>
                    <span class="text-muted small fw-medium d-block">Stock Additions Value</span>
                    <h3 class="fw-extrabold mb-0 text-success">+ {{ $currency }} {{ number_format($adjustmentSummary['additions']) }}</h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stat 3: Reconciliation Value -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm adj-stat-card">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="adj-stat-icon bg-info-subtle text-info"><i class="bi bi-arrow-repeat"></i></div>
                <div>
                    <span class="text-muted small fw-medium d-block">Stock Corrections Value</span>
                    <h3 class="fw-extrabold mb-0 text-info">{{ $currency }} {{ number_format($adjustmentSummary['corrections']) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat 4: Loss Value -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm adj-stat-card">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="adj-stat-icon bg-danger-subtle text-danger" style="background-color: rgba(239, 68, 68, 0.1) !important; color: #ef4444 !important;">
                    <i class="bi bi-dash-circle"></i>
                </div>
                <div>
                    <span class="text-muted small fw-medium d-block">Stock Losses Value</span>
                    <h3 class="fw-extrabold mb-0 text-danger">- {{ $currency }} {{ number_format($adjustmentSummary['losses']) }}</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Type Filter Tabs -->
<div class="row mb-3">
    <div class="col-12">
        <ul class="nav nav-pills nav-fill bg-white rounded-pill shadow-sm p-1">
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ empty($filters['type']) ? 'active fw-bold shadow-sm' : 'text-secondary' }}" href="{{ route('tenant.reports.adjustments', array_merge($filters, ['type' => ''])) }}">
                    <i class="bi bi-list-ul me-1"></i> Zote (All)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ ($filters['type'] ?? '') == 'additions' ? 'active fw-bold shadow-sm bg-success' : 'text-success' }}" href="{{ route('tenant.reports.adjustments', array_merge($filters, ['type' => 'additions'])) }}">
                    <i class="bi bi-plus-circle me-1"></i> Zilizoongezwa (Additions)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ ($filters['type'] ?? '') == 'corrections' ? 'active fw-bold shadow-sm bg-info' : 'text-info' }}" href="{{ route('tenant.reports.adjustments', array_merge($filters, ['type' => 'corrections'])) }}">
                    <i class="bi bi-arrow-repeat me-1"></i> Corrections / Reconciliation
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill {{ ($filters['type'] ?? '') == 'reductions' ? 'active fw-bold shadow-sm bg-danger' : 'text-danger' }}" href="{{ route('tenant.reports.adjustments', array_merge($filters, ['type' => 'reductions'])) }}">
                    <i class="bi bi-dash-circle me-1"></i> Hasara / Losses
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Main Table Card -->
<div class="row">
    <div class="col-lg-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-transparent border-0 py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-activity text-muted"></i> {{ __('messages.adjustment_movements') ?? 'Adjustment Movements' }}
                </h5>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-printer me-1"></i> Print Report
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light small text-uppercase fw-bold text-muted">
                            <tr>
                                <th class="ps-4">{{ __('messages.date') }}</th>
                                <th>{{ __('messages.branch') }}</th>
                                <th>{{ __('messages.product') }}</th>
                                <th class="text-center">{{ __('messages.type') }}</th>
                                <th class="text-center">{{ __('messages.quantity') }}</th>
                                <th class="text-end">{{ __('messages.cost') }}</th>
                                <th class="text-end">{{ __('messages.total_cost') }}</th>
                                <th>{{ __('messages.reason_note') }}</th>
                                <th class="pe-4">{{ __('messages.user') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $movement)
                            @php
                            $isAddition = $movement->type === 'adjustment_add';
                            $isCorrection = $movement->isReconciliation();
                            $rowColor = $isCorrection ? 'info' : ($isAddition ? 'success' : 'danger');
                            @endphp
                            <tr>
                                <td class="ps-4 small text-muted">
                                    <div class="fw-semibold text-dark">{{ $movement->created_at->format('d M Y') }}</div>
                                    <div style="font-size: 0.75rem;">{{ $movement->created_at->format('h:i A') }}</div>
                                </td>
                                <td class="small fw-medium text-dark">{{ $movement->branch->name }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="adj-img-wrapper">
                                            @if($movement->product && $movement->product->image)
                                                <img src="{{ asset('storage/' . $movement->product->image) }}" alt="Product Image" class="adj-img">
                                            @else
                                                <i class="bi bi-box text-muted"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <strong class="text-dark">{{ $movement->product->name ?? 'Unknown Product' }}</strong>
                                            <div class="small text-muted">{{ $movement->product->sku ?? 'No SKU' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $rowColor }}-subtle text-{{ $rowColor }} rounded-pill px-3 py-1.5 fw-bold" style="font-size: 11px; background-color: {{ $isCorrection ? 'rgba(14, 165, 233, 0.12)' : ($isAddition ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)') }} !important;">
                                        {{ $isCorrection ? 'Correction' : ($isAddition ? 'Addition' : 'Loss') }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold text-{{ $rowColor }}">
                                        {{ $isAddition ? '+' : '-' }}{{ number_format($movement->quantity) }}
                                    </span>
                                </td>
                                <td class="text-end text-muted small">
                                    {{ $currency }} {{ number_format($movement->unit_cost) }}
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    {{ $currency }} {{ number_format($movement->total_cost) }}
                                </td>
                                <td class="small">
                                    @if($movement->note)
                                        <span class="badge bg-light text-secondary border py-1.5 px-2.5 rounded-3 d-inline-block">
                                            <i class="bi bi-info-circle me-1"></i> {{ $movement->note }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="pe-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="adj-avatar">
                                            {{ strtoupper(substr($movement->creator->name ?? 'S', 0, 2)) }}
                                        </div>
                                        <span class="small text-dark fw-medium">{{ $movement->creator->name ?? 'System' }}</span>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-journal-x fs-1 text-muted mb-2 d-block"></i>
                                    <p class="mb-0">{{ __('messages.no_adjustments_found') ?? 'No stock adjustments found.' }}</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if($movements->count() > 0)
                        <tfoot class="bg-light fw-bold">
                            <tr>
                                <td colspan="4" class="ps-4 text-dark">Total Summary</td>
                                <td class="text-center">
                                    <span class="text-success">+{{ number_format($totalAddQty) }}</span> /
                                    <span class="text-secondary">-{{ number_format($totalReduceQty) }}</span>
                                </td>
                                <td></td>
                                <td class="text-end">
                                    <span class="text-success">+ {{ $currency }} {{ number_format($totalAddVal) }}</span><br>
                                    <span class="text-secondary">- {{ $currency }} {{ number_format($totalReduceVal) }}</span><br>
                                    <span class="text-info">Corrections: {{ $currency }} {{ number_format($totalCorrectionVal) }} ({{ number_format($totalCorrectionQty) }} units)</span>
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @if($movements->hasPages())
            <div class="card-footer bg-transparent border-0 py-4 px-4">
                {{ $movements->appends($filters)->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
