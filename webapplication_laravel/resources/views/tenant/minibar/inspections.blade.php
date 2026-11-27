@extends('layouts.business')

@section('title', 'Minibar Inspections & Consumption Checks')

@push('styles')
<style>
    :root {
        --mb-bg: #0b0f19;
        --mb-card-bg: #131b2e;
        --mb-card-border: #1e293b;
        --mb-header-bg: #0f172a;
        --mb-text-main: #f8fafc;
        --mb-text-sub: #94a3b8;
        --mb-input-bg: #0f172a;
        --mb-table-hover: rgba(30, 41, 59, 0.5);
    }
    html[data-bs-theme="light"] {
        --mb-bg: #f8fafc;
        --mb-card-bg: #ffffff;
        --mb-card-border: #cbd5e1;
        --mb-header-bg: #f1f5f9;
        --mb-text-main: #0f172a;
        --mb-text-sub: #475569;
        --mb-input-bg: #ffffff;
        --mb-table-hover: #f8fafc;
    }
    .mb-wrapper {
        padding: 1.5rem;
        background-color: var(--mb-bg);
        color: var(--mb-text-main);
        min-height: 100vh;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .mb-card {
        background: var(--mb-card-bg);
        border: 1px solid var(--mb-card-border);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        transition: background 0.2s ease, border-color 0.2s ease;
    }
    .mb-card:hover {
        border-color: #3b82f6;
    }
    .mb-icon-box {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 12px;
        flex-shrink: 0;
    }
    .text-title {
        color: var(--mb-text-main) !important;
    }
    .text-subtitle {
        color: var(--mb-text-sub) !important;
    }
    .mb-input, .mb-select {
        background-color: var(--mb-input-bg) !important;
        border: 1px solid var(--mb-card-border) !important;
        color: var(--mb-text-main) !important;
        border-radius: 10px;
        padding: 0.6rem 0.9rem;
    }
    .mb-input:focus, .mb-select:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2) !important;
    }
    .table-mb-custom {
        background: var(--mb-card-bg);
        border: 1px solid var(--mb-card-border);
        border-radius: 14px;
        overflow: hidden;
    }
    .table-mb-custom table {
        color: var(--mb-text-main);
        margin-bottom: 0;
    }
    .table-mb-custom th {
        background-color: var(--mb-header-bg);
        color: var(--mb-text-sub);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 14px 16px;
        border-bottom: 1px solid var(--mb-card-border);
    }
    .table-mb-custom td {
        padding: 14px 16px;
        border-bottom: 1px solid var(--mb-card-border);
        vertical-align: middle;
    }
    .table-mb-custom tr:hover {
        background-color: var(--mb-table-hover);
    }
    .badge-status-charged {
        background-color: rgba(16, 185, 129, 0.15);
        color: #059669;
        border: 1px solid #10b981;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-status-pending {
        background-color: rgba(245, 158, 11, 0.15);
        color: #d97706;
        border: 1px solid #f59e0b;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-status-cancelled {
        background-color: rgba(100, 116, 139, 0.15);
        color: #64748b;
        border: 1px solid #94a3b8;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-status-confirmed {
        background-color: rgba(99, 102, 241, 0.15);
        color: #4f46e5;
        border: 1px solid #6366f1;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .action-btn-mb {
        background: var(--mb-header-bg);
        border: 1px solid var(--mb-card-border);
        color: var(--mb-text-main);
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 12px;
    }
    .action-btn-mb:hover {
        background: #2563eb;
        border-color: #3b82f6;
        color: #ffffff !important;
    }
    .filter-pill-btn {
        background: var(--mb-header-bg);
        border: 1px solid var(--mb-card-border);
        color: var(--mb-text-sub);
        font-size: 12px;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 20px;
        cursor: pointer;
    }
    .filter-pill-btn.active, .filter-pill-btn:hover {
        background: #2563eb;
        color: #ffffff !important;
        border-color: #3b82f6;
    }
    html[data-bs-theme="light"] .modal-content {
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
        color: #0f172a !important;
    }
    html[data-bs-theme="light"] .modal-header,
    html[data-bs-theme="light"] .modal-footer {
        border-color: #e2e8f0 !important;
    }
    html[data-bs-theme="light"] .btn-close-white {
        filter: invert(1) grayscale(100%) brightness(200%) !important;
    }
</style>
@endpush

@section('content')
<div class="mb-wrapper">
    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1 d-flex align-items-center gap-2 text-title">
                <i class="bi bi-clipboard-check text-primary fs-3"></i> Minibar Inspections & Consumption Checks
            </h3>
            <p class="small mb-0 text-subtitle">Perform daily or checkout minibar checks, record consumption, and post charges to Guest Folio.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary fw-bold rounded-3 px-3 py-2 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#newCheckModal">
                <i class="bi bi-plus-lg fs-5"></i> Record Room Inspection Check
            </button>
        </div>
    </div>

    {{-- Navigation Tabs --}}
    @include('tenant.minibar.partials.nav')

    {{-- System Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KPI Metric Cards Bar --}}
    @php
        $totalChecks = $checks->total();
        $chargedChecks = $checks->where('status', 'charged');
        $chargedTotal = $chargedChecks->sum('total_consumption_amount');
        $chargedCount = $chargedChecks->count();
        $pendingCount = $checks->whereIn('status', ['pending', 'draft'])->count();
        $voidedCount = $checks->where('status', 'cancelled')->count();
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Total Inspections</span>
                        <h3 class="fw-bold mb-0 text-title">{{ $totalChecks }}</h3>
                        <small class="font-micro text-subtitle">Recorded Room Checks</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(37, 99, 235, 0.15); border: 1px solid rgba(59, 130, 246, 0.3); color: #2563eb;">
                        <i class="bi bi-clipboard-check fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Charged to Folios</span>
                        <h3 class="fw-bold text-success mb-0">{{ number_format($chargedTotal, 2) }}</h3>
                        <small class="text-success font-micro">{{ $chargedCount }} Charges Confirmed</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(52, 211, 153, 0.3); color: #059669;">
                        <i class="bi bi-receipt fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Pending Confirmation</span>
                        <h3 class="fw-bold text-warning mb-0">{{ $pendingCount }}</h3>
                        <small class="font-micro text-subtitle">Awaiting Housekeeping</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(251, 191, 36, 0.3); color: #d97706;">
                        <i class="bi bi-hourglass-split fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="mb-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="small fw-bold text-uppercase d-block mb-1 text-subtitle">Voided / Cancelled</span>
                        <h3 class="fw-bold text-danger mb-0">{{ $voidedCount }}</h3>
                        <small class="font-micro text-subtitle">Reversals & Courtesy</small>
                    </div>
                    <div class="mb-icon-box" style="background: rgba(244, 63, 94, 0.15); border: 1px solid rgba(251, 113, 133, 0.3); color: #e11d48;">
                        <i class="bi bi-arrow-counterclockwise fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bulk Delete Form & Table Container --}}
    <form id="bulkDeleteForm" action="{{ route('tenant.minibar.inspections.bulk-delete') }}" method="POST">
        @csrf
        @method('DELETE')

        <div id="bulkActionsBar" class="d-none mb-card p-3 mb-4 d-flex align-items-center justify-content-between" style="border-color: rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.1);">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-trash fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-title">Bulk Actions Selected</h6>
                    <p class="small mb-0 text-subtitle"><strong id="selectedInspectionsCount" class="text-danger">0</strong> inspections selected.</p>
                </div>
            </div>
            <button type="button" id="bulkDeleteBtn" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm" style="font-size: 13px;">
                <i class="bi bi-trash me-1"></i> Delete Selected
            </button>
        </div>

        {{-- Inspections Table Card --}}
        <div class="table-mb-custom mb-4">
            <div class="p-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3" style="background: var(--mb-header-bg); border-color: var(--mb-card-border) !important;">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0 text-title">Recorded Inspections History</h6>
                    <span class="badge bg-primary rounded-pill px-2.5">{{ $totalChecks }}</span>
                </div>

                {{-- Filter & Search Controls --}}
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="filter-pill-wrapper d-flex gap-1">
                        <button type="button" class="filter-pill-btn active" data-filter="all">All</button>
                        <button type="button" class="filter-pill-btn" data-filter="charged">Charged</button>
                        <button type="button" class="filter-pill-btn" data-filter="pending">Pending</button>
                        <button type="button" class="filter-pill-btn" data-filter="cancelled">Voided</button>
                    </div>
                    <input type="text" id="inspectionSearch" class="form-control mb-input py-1 px-3 fs-7" placeholder="Search room/guest..." style="max-width: 180px;">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0" id="inspectionsTable">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 40px;">
                                <input type="checkbox" id="selectAllInspections" class="form-check-input">
                            </th>
                            <th style="width: 50px;">#</th>
                            <th>Date & Time</th>
                            <th>Room</th>
                            <th>Guest / Stay</th>
                            <th>Check Type</th>
                            <th>Consumption Total</th>
                            <th>Inspector</th>
                            <th class="text-center">Status</th>
                            <th class="pe-4 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($checks as $index => $check)
                        <tr class="inspection-row" data-status="{{ $check->status }}" data-room="{{ strtolower($check->room->room_number ?? '') }}" data-guest="{{ strtolower($check->checkIn->guest->full_name ?? '') }}">
                            <td class="ps-4">
                                <input type="checkbox" name="inspection_ids[]" value="{{ $check->id }}" class="form-check-input inspection-checkbox">
                            </td>
                            <td class="font-micro fw-bold text-subtitle">{{ $index + 1 }}</td>
                            <td class="fw-semibold text-title">
                                {{ $check->checked_at?->format('d M Y, H:i') }}
                                <div class="small font-monospace text-subtitle" style="font-size: 11px;">Check #{{ $check->id }}</div>
                            </td>
                            <td>
                                <span class="badge bg-primary text-white fw-bold px-2.5 py-1">Room {{ $check->room->room_number ?? 'N/A' }}</span>
                            </td>
                            <td>
                                @if($check->checkIn?->guest)
                                    <div class="fw-bold text-title">{{ $check->checkIn->guest->full_name }}</div>
                                    <div class="small font-monospace text-subtitle" style="font-size: 11px;">CheckIn #{{ $check->check_in_id }}</div>
                                @else
                                    <span class="small text-subtitle">No active check-in</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-20 text-title border px-2.5 py-1" style="font-size: 11px; border-color: var(--mb-card-border) !important;">
                                    {{ strtoupper(str_replace('_', ' ', $check->check_type)) }}
                                </span>
                            </td>
                            <td class="fw-bold text-success fs-6">
                                {{ number_format($check->total_consumption_amount, 2) }}
                            </td>
                            <td class="text-title">{{ $check->inspector->name ?? 'Staff' }}</td>
                            <td class="text-center">
                                @if($check->status === 'charged')
                                    <span class="badge-status-charged"><i class="bi bi-check-all me-1"></i>CHARGED TO FOLIO</span>
                                @elseif($check->status === 'confirmed')
                                    <span class="badge-status-confirmed"><i class="bi bi-check me-1"></i>CONFIRMED</span>
                                @elseif($check->status === 'cancelled')
                                    <span class="badge-status-cancelled"><i class="bi bi-x-circle me-1"></i>VOIDED / CANCELLED</span>
                                @else
                                    <span class="badge-status-pending"><i class="bi bi-hourglass-split me-1"></i>PENDING</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end">
                                <div class="d-flex align-items-center justify-content-end gap-1">
                                    <button type="button" class="btn action-btn-mb px-2.5 py-1" data-bs-toggle="modal" data-bs-target="#viewInspectionModal_{{ $check->id }}" title="View Line Items">
                                        <i class="bi bi-eye me-1"></i>View
                                    </button>

                                    @if($check->status === 'pending' || $check->status === 'draft')
                                        <form action="{{ route('tenant.minibar.inspections.confirm', $check->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirm and charge {{ number_format($check->total_consumption_amount, 2) }} to Guest Folio?');">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm rounded-3 px-2.5 py-1 fw-bold d-flex align-items-center gap-1 shadow-sm" style="font-size: 12px;" title="Confirm & Charge Folio">
                                                <i class="bi bi-check-circle me-1"></i>Confirm
                                            </button>
                                        </form>
                                        <form action="{{ route('tenant.minibar.inspections.destroy', $check->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this draft inspection record?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn action-btn-mb px-2 py-1 text-danger" title="Delete Inspection">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @elseif($check->status === 'charged' || $check->status === 'confirmed')
                                        <button type="button" class="btn action-btn-mb px-2.5 py-1 text-warning d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#voidInspectionModal_{{ $check->id }}" title="Void / Reverse Inspection" style="font-size: 12px;">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Void
                                        </button>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-20 text-subtitle border px-2 py-1" style="font-size: 10px; border-color: var(--mb-card-border) !important;">VOIDED</span>
                                    @endif
                                </div>

                                {{-- Line Items View Modal --}}
                                <div class="modal fade text-start" id="viewInspectionModal_{{ $check->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header border-bottom">
                                                <h5 class="modal-title fw-bold text-title"><i class="bi bi-clipboard-check text-primary me-2"></i>Inspection Check #{{ $check->id }} — Room {{ $check->room->room_number ?? 'N/A' }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="row g-2 mb-3 small p-3 rounded-3 border" style="background: var(--mb-header-bg); border-color: var(--mb-card-border) !important;">
                                                    <div class="col-6 text-title"><strong>Inspector:</strong> {{ $check->inspector->name ?? 'Staff' }}</div>
                                                    <div class="col-6 text-title"><strong>Date:</strong> {{ $check->checked_at?->format('d M Y, H:i') }}</div>
                                                    <div class="col-6 text-title"><strong>Check Type:</strong> {{ strtoupper(str_replace('_', ' ', $check->check_type)) }}</div>
                                                    <div class="col-6 text-title"><strong>Status:</strong> {{ strtoupper($check->status) }}</div>
                                                    @if($check->isVoided())
                                                        <div class="col-12 text-danger border-top pt-2 mt-2" style="border-color: var(--mb-card-border) !important;">
                                                            <i class="bi bi-info-circle me-1"></i><strong>Voided:</strong> {{ $check->voided_at?->format('d M Y, H:i') }} by {{ $check->voidedBy->name ?? 'Staff' }} (Reason: {{ $check->void_reason ?? 'N/A' }})
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="table-responsive">
                                                    <table class="table table-hover align-middle small mb-0">
                                                        <thead>
                                                            <tr class="text-uppercase text-subtitle" style="font-size: 11px;">
                                                                <th>Item Name</th>
                                                                <th class="text-center">Initial</th>
                                                                <th class="text-center">Remaining</th>
                                                                <th class="text-center text-danger">Consumed</th>
                                                                <th class="text-center text-success">Restocked</th>
                                                                <th class="text-end">Unit Price</th>
                                                                <th class="text-end fw-bold">Line Total</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($check->items as $item)
                                                                <tr>
                                                                    <td class="fw-bold text-title">
                                                                        {{ $item->minibarProduct->product->name ?? 'Minibar Item' }}
                                                                        @if(isset($item->minibarProduct) && !$item->minibarProduct->is_active)
                                                                            <span class="badge bg-warning bg-opacity-20 text-warning border border-warning ms-1" style="font-size: 10px;">Inactive now</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center text-title">{{ $item->initial_stock }}</td>
                                                                    <td class="text-center text-title">{{ $item->initial_stock - $item->consumed_qty }}</td>
                                                                    <td class="text-center fw-bold text-danger">{{ $item->consumed_qty }}</td>
                                                                    <td class="text-center text-success">{{ $item->restocked_qty }}</td>
                                                                    <td class="text-end text-title">{{ number_format($item->unit_price, 2) }}</td>
                                                                    <td class="text-end fw-bold text-title">{{ number_format($item->total_amount, 2) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                        <tfoot>
                                                            <tr style="background: var(--mb-header-bg);">
                                                                <td colspan="6" class="text-end fw-bold text-title">Total Consumption Amount:</td>
                                                                <td class="text-end fw-extrabold text-success fs-6">{{ number_format($check->total_consumption_amount, 2) }}</td>
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer border-top">
                                                <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Void Inspection Modal --}}
                                <div class="modal fade text-start" id="voidInspectionModal_{{ $check->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="{{ route('tenant.minibar.inspections.void', $check->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title fw-bold text-danger"><i class="bi bi-arrow-counterclockwise me-2"></i>Void Inspection Check #{{ $check->id }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small text-uppercase fw-bold text-subtitle">Void Action Type <span class="text-danger">*</span></label>
                                                        <select name="void_type" class="form-select mb-select mb-2" required>
                                                            <option value="billing" selected>Billing Void (Waive charge, room stock unchanged)</option>
                                                            <option value="inspection_error">Inspection Error Reversal (Reverse charge & restore room stock)</option>
                                                        </select>
                                                        <div class="form-text text-subtitle" style="font-size: 11px;">
                                                            <i class="bi bi-info-circle me-1"></i>
                                                            <strong>Billing Void:</strong> Guest consumed item but hotel waives charge. Physical stock remains consumed.<br>
                                                            <strong>Inspection Error:</strong> Staff entry error. Reverses folio charge AND returns stock to room minibar.
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-uppercase fw-bold text-subtitle">Reason for Voiding <span class="text-danger">*</span></label>
                                                        <input type="text" name="reason" class="form-control mb-input" placeholder="e.g. Courtesy waiver, staff count error..." required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger fw-bold px-4 rounded-3">Confirm Void Action</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard-x fs-2 mb-2 d-block text-subtitle"></i>
                                <h6>No Minibar Inspections Recorded Yet</h6>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($checks->hasPages())
                <div class="p-3 border-top" style="background-color: var(--mb-header-bg); border-color: var(--mb-card-border) !important;">
                    {{ $checks->links() }}
                </div>
            @endif
        </div>
    </form>
</div>

{{-- Record New Inspection Modal --}}
<div class="modal fade text-start" id="newCheckModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="{{ route('tenant.minibar.inspections.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-title"><i class="bi bi-clipboard-check text-primary me-2"></i>Record Room Minibar Inspection</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-uppercase fw-bold text-subtitle">Select Room <span class="text-danger">*</span></label>
                            <select name="room_id" id="room_select" class="form-select mb-select" required>
                                <option value="">-- Choose Minibar Room --</option>
                                @foreach($minibarRooms as $mRoom)
                                    <option value="{{ $mRoom->id }}" data-stocks="{{ json_encode($mRoom->minibarStocks) }}">
                                        Room {{ $mRoom->room_number }} ({{ $mRoom->roomType->name ?? 'Standard' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small text-uppercase fw-bold text-subtitle">Inspection Type <span class="text-danger">*</span></label>
                            <select name="check_type" class="form-select mb-select" required>
                                <option value="daily_check">Daily Housekeeping Check</option>
                                <option value="checkout_check">Checkout Final Check</option>
                                <option value="restock_check">Restock Check</option>
                            </select>
                        </div>
                    </div>

                    <div id="items_container" class="p-3 rounded-3 border d-none" style="background: var(--mb-header-bg); border-color: var(--mb-card-border) !important;">
                        <h6 class="fw-bold border-bottom pb-2 mb-3 text-title" style="border-color: var(--mb-card-border) !important;">Room Minibar Items Count</h6>
                        <div id="items_list"></div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold px-4 rounded-3 shadow-sm">Submit Inspection</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAllCheckbox = document.getElementById('selectAllInspections');
    const inspectionCheckboxes = document.querySelectorAll('.inspection-checkbox');
    const bulkActionsBar = document.getElementById('bulkActionsBar');
    const selectedCountEl = document.getElementById('selectedInspectionsCount');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');

    function updateBulkActionsState() {
        const checkedBoxes = document.querySelectorAll('.inspection-checkbox:checked');
        const count = checkedBoxes.length;

        if (selectedCountEl) {
            selectedCountEl.textContent = count;
        }

        if (bulkActionsBar) {
            if (count > 0) {
                bulkActionsBar.classList.remove('d-none');
            } else {
                bulkActionsBar.classList.add('d-none');
            }
        }

        if (selectAllCheckbox) {
            selectAllCheckbox.checked = (inspectionCheckboxes.length > 0 && count === inspectionCheckboxes.length);
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            inspectionCheckboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateBulkActionsState();
        });
    }

    inspectionCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            updateBulkActionsState();
        });
    });

    if (bulkDeleteBtn && bulkDeleteForm) {
        bulkDeleteBtn.addEventListener('click', function () {
            const count = document.querySelectorAll('.inspection-checkbox:checked').length;
            if (count === 0) {
                alert('Please select at least one inspection to delete.');
                return;
            }

            if (confirm(`Are you sure you want to delete ${count} selected minibar inspection(s)? This action cannot be undone.`)) {
                bulkDeleteForm.submit();
            }
        });
    }

    // Client-side Filter Pills & Search
    const searchInput = document.getElementById('inspectionSearch');
    const filterBtns = document.querySelectorAll('.filter-pill-btn');
    const rows = document.querySelectorAll('.inspection-row');

    let currentFilter = 'all';

    function filterTable() {
        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';

        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const room = row.getAttribute('data-room');
            const guest = row.getAttribute('data-guest');

            const matchesFilter = (currentFilter === 'all' || status === currentFilter);
            const matchesQuery = (!query || room.includes(query) || guest.includes(query));

            if (matchesFilter && matchesQuery) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter');
            filterTable();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', filterTable);
    }

    const roomSelect = document.getElementById('room_select');
    const itemsContainer = document.getElementById('items_container');
    const itemsList = document.getElementById('items_list');

    if (roomSelect) {
        roomSelect.addEventListener('change', function () {
            const selectedOpt = this.options[this.selectedIndex];
            const stocksData = selectedOpt.getAttribute('data-stocks');

            if (!stocksData) {
                itemsContainer.classList.add('d-none');
                return;
            }

            const stocks = JSON.parse(stocksData);
            if (stocks.length === 0) {
                itemsList.innerHTML = '<div class="small text-subtitle p-2">No minibar items configured for this room yet.</div>';
            } else {
                let html = `
                    <div class="row g-2 fw-bold small text-uppercase text-subtitle border-bottom pb-2 mb-2" style="font-size: 11px; border-color: var(--mb-card-border) !important;">
                        <div class="col-4">Item Name</div>
                        <div class="col-2 text-center">Initial Stock</div>
                        <div class="col-3 text-center">Remaining Count</div>
                        <div class="col-3 text-center">Restocked Qty</div>
                    </div>
                `;
                stocks.forEach((st, idx) => {
                    const prodName = st.minibar_product && st.minibar_product.product ? st.minibar_product.product.name : 'Minibar Item';
                    const unitPrice = st.minibar_product ? (st.minibar_product.price_override || (st.minibar_product.product ? st.minibar_product.product.selling_price : 0)) : 0;
                    html += `
                        <div class="row g-2 align-items-center mb-2 pb-2 border-bottom" style="border-color: var(--mb-card-border) !important;">
                            <div class="col-4 fw-bold text-title small">
                                ${prodName}
                                <div class="text-subtitle font-monospace" style="font-size: 10px;">Price: ${unitPrice}</div>
                            </div>
                            <div class="col-2 text-center">
                                <input type="number" name="items[${idx}][initial_stock]" class="form-control mb-input text-center fw-bold" value="${st.current_stock}" readonly>
                                <input type="hidden" name="items[${idx}][minibar_product_id]" value="${st.minibar_product_id}">
                            </div>
                            <div class="col-3">
                                <input type="number" name="items[${idx}][remaining_stock]" class="form-control mb-input text-center fw-bold" value="${st.current_stock}" min="0" max="${st.current_stock}" required>
                            </div>
                            <div class="col-3">
                                <input type="number" name="items[${idx}][restocked_qty]" class="form-control mb-input text-center fw-bold" value="0" min="0">
                            </div>
                        </div>
                    `;
                });
                itemsList.innerHTML = html;
            }
            itemsContainer.classList.remove('d-none');
        });
    }
});
</script>
@endpush
@endsection
