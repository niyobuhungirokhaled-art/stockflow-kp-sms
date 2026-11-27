@extends('layouts.business')

@section('title', 'Room Minibar Management & Stocking')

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
    .minibar-dark-wrapper {
        background-color: var(--mb-bg);
        color: var(--mb-text-main);
        min-height: 100vh;
        padding: 1.5rem;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .kpi-card-dark, .filter-bar-dark, .table-dark-custom {
        background: var(--mb-card-bg);
        border: 1px solid var(--mb-card-border);
        border-radius: 12px;
    }
    .kpi-card-dark {
        padding: 1rem 1.25rem;
        transition: transform 0.15s ease;
    }
    .kpi-card-dark:hover {
        transform: translateY(-2px);
    }
    .kpi-icon-box {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }
    .dark-input, .dark-select {
        background-color: var(--mb-input-bg) !important;
        border: 1px solid var(--mb-card-border) !important;
        color: var(--mb-text-main) !important;
        border-radius: 8px;
    }
    .dark-input:focus, .dark-select:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
    }
    .table-dark-custom {
        overflow: hidden;
    }
    .table-dark-custom table {
        color: var(--mb-text-main);
        margin-bottom: 0;
    }
    .table-dark-custom th {
        background-color: var(--mb-header-bg);
        color: var(--mb-text-sub);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--mb-card-border);
    }
    .table-dark-custom td {
        padding: 14px 16px;
        border-bottom: 1px solid var(--mb-card-border);
        vertical-align: middle;
    }
    .table-dark-custom tr:hover {
        background-color: var(--mb-table-hover);
    }
    .badge-status-healthy {
        background-color: rgba(16, 185, 129, 0.15);
        color: #059669;
        border: 1px solid #10b981;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .badge-status-warning {
        background-color: rgba(245, 158, 11, 0.15);
        color: #d97706;
        border: 1px solid #f59e0b;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .badge-status-danger {
        background-color: rgba(239, 68, 68, 0.15);
        color: #dc2626;
        border: 1px solid #ef4444;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .badge-status-disabled {
        background-color: rgba(100, 116, 139, 0.15);
        color: #64748b;
        border: 1px solid #94a3b8;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .badge-status-notconfigured {
        background-color: rgba(99, 102, 241, 0.15);
        color: #4f46e5;
        border: 1px solid #6366f1;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .action-btn-dark {
        background: var(--mb-header-bg);
        border: 1px solid var(--mb-card-border);
        color: var(--mb-text-main);
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.15s ease;
    }
    .action-btn-dark:hover {
        background: #2563eb;
        border-color: #3b82f6;
        color: #ffffff !important;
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
    html[data-bs-theme="light"] .text-white {
        color: #0f172a !important;
    }
    html[data-bs-theme="light"] .text-slate-400,
    html[data-bs-theme="light"] .text-muted {
        color: #64748b !important;
    }
</style>
@endpush

@section('content')
<div class="minibar-dark-wrapper">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-white mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-box-seam text-primary"></i>Room Minibar Inventory & Configuration
            </h3>
            <p class="text-slate-400 small mb-0" style="color: #94a3b8;">Configure minibar settings per room, set par levels, and monitor room inventory.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary fw-bold rounded-3 px-3 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#transferStockModal">
                <i class="bi bi-arrow-left-right"></i> Store Stock Transfer
            </button>
            <button type="button" class="btn btn-outline-warning fw-bold rounded-3 px-3 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#returnStockModal">
                <i class="bi bi-arrow-return-left"></i> Return Stock to Store
            </button>
        </div>
    </div>

    @include('tenant.minibar.partials.nav')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm bg-emerald-950 text-emerald-300 border-emerald-800 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm bg-rose-950 text-rose-300 border-rose-800 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- KPI Metric Cards --}}
    <div class="row g-3 mb-4">
        <div class="col">
            <div class="kpi-card-dark d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-uppercase fw-bold text-slate-400 mb-1" style="color: #94a3b8; font-size: 11px;">Total Rooms</div>
                    <div class="fs-2 fw-bold text-white mb-0">{{ $totalRoomsCount }}</div>
                    <div class="small text-muted" style="color: #64748b; font-size: 11px;">All rooms in property</div>
                </div>
                <div class="kpi-icon-box" style="background: #1e1b4b; color: #818cf8;">
                    <i class="bi bi-building"></i>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="kpi-card-dark d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-uppercase fw-bold text-slate-400 mb-1" style="color: #94a3b8; font-size: 11px;">Enabled Rooms</div>
                    <div class="fs-2 fw-bold text-emerald-400 mb-0" style="color: #34d399;">{{ $enabledRoomsCount }}</div>
                    <div class="small text-muted" style="color: #64748b; font-size: 11px;">Minibar is enabled</div>
                </div>
                <div class="kpi-icon-box" style="background: #064e3b; color: #34d399;">
                    <i class="bi bi-shield-check"></i>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="kpi-card-dark d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-uppercase fw-bold text-slate-400 mb-1" style="color: #94a3b8; font-size: 11px;">Needs Restock</div>
                    <div class="fs-2 fw-bold text-amber-400 mb-0" style="color: #fbbf24;">{{ $needsRestockCount }}</div>
                    <div class="small text-muted" style="color: #64748b; font-size: 11px;">Low on assigned items</div>
                </div>
                <div class="kpi-icon-box" style="background: #451a03; color: #fbbf24;">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="kpi-card-dark d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-uppercase fw-bold text-slate-400 mb-1" style="color: #94a3b8; font-size: 11px;">Out of Stock</div>
                    <div class="fs-2 fw-bold text-rose-400 mb-0" style="color: #f87171;">{{ $outOfStockCount }}</div>
                    <div class="small text-muted" style="color: #64748b; font-size: 11px;">Items at zero stock</div>
                </div>
                <div class="kpi-icon-box" style="background: #450a0a; color: #f87171;">
                    <i class="bi bi-x-circle"></i>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="kpi-card-dark d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-uppercase fw-bold text-slate-400 mb-1" style="color: #94a3b8; font-size: 11px;">Pending Checks</div>
                    <div class="fs-2 fw-bold text-blue-400 mb-0" style="color: #60a5fa;">{{ $pendingInspectionsCount }}</div>
                    <div class="small text-muted" style="color: #64748b; font-size: 11px;">Awaiting minibar check</div>
                </div>
                <div class="kpi-icon-box" style="background: #1e3a8a; color: #60a5fa;">
                    <i class="bi bi-clipboard-check"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Server-Side Filter Toolbar --}}
    <form action="{{ route('tenant.minibar.rooms') }}" method="GET" class="filter-bar-dark mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md-3">
                <input type="text" name="search" class="form-control dark-input" placeholder="Search room number or name..." value="{{ request('search') }}">
            </div>
            <div class="col-6 col-md-2">
                <select name="minibar_status" class="form-select dark-select">
                    <option value="">All Statuses</option>
                    <option value="enabled" {{ request('minibar_status') === 'enabled' ? 'selected' : '' }}>Minibar Enabled</option>
                    <option value="disabled" {{ request('minibar_status') === 'disabled' ? 'selected' : '' }}>Minibar Disabled</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="stock_health" class="form-select dark-select">
                    <option value="all">All Stock Health</option>
                    <option value="healthy" {{ request('stock_health') === 'healthy' ? 'selected' : '' }}>Healthy</option>
                    <option value="low_stock" {{ request('stock_health') === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
                    <option value="out_of_stock" {{ request('stock_health') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                    <option value="not_configured" {{ request('stock_health') === 'not_configured' ? 'selected' : '' }}>Not Configured</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="floor_id" class="form-select dark-select">
                    <option value="">All Floors</option>
                    @foreach($floors as $fl)
                        <option value="{{ $fl->id }}" {{ request('floor_id') == $fl->id ? 'selected' : '' }}>{{ $fl->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="room_type_id" class="form-select dark-select">
                    <option value="">All Room Types</option>
                    @foreach($roomTypes as $rt)
                        <option value="{{ $rt->id }}" {{ request('room_type_id') == $rt->id ? 'selected' : '' }}>{{ $rt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary w-100 fw-bold rounded-3" title="Apply Filters">
                    <i class="bi bi-funnel-fill"></i>
                </button>
                <a href="{{ route('tenant.minibar.rooms') }}" class="btn btn-outline-secondary w-100 rounded-3" title="Reset Filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </div>
    </form>

    {{-- Main Rooms Data Table --}}
    <div class="table-dark-custom mb-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th class="ps-4">Room #</th>
                        <th>Type / Floor</th>
                        <th>Minibar</th>
                        <th>Stock Health</th>
                        <th>Last Inspection</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                    @php
                        $health = $room->computeMinibarStockHealth();
                        $lastCheck = $room->latestMinibarCheck;
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold text-white fs-6">Room {{ $room->room_number }}</div>
                            <div class="small text-muted" style="color: #64748b; font-size: 11px;">{{ $room->name ?: 'Standard Unit' }}</div>
                        </td>

                        <td>
                            <div class="fw-semibold text-slate-200" style="color: #e2e8f0;">{{ $room->roomType->name ?? 'Standard Room' }}</div>
                            <div class="small text-muted" style="color: #64748b; font-size: 11px;">{{ $room->floorRelation->name ?? $room->floor ?? 'Ground Floor' }}</div>
                        </td>

                        <td>
                            <form action="{{ route('tenant.minibar.rooms.stock', $room->id) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="has_minibar" value="0">
                                <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" name="has_minibar" value="1" id="has_minibar_{{ $room->id }}" {{ $room->has_minibar ? 'checked' : '' }} onchange="this.form.submit()" style="width: 2.2em; height: 1.1em; cursor: pointer;">
                                    <label class="form-check-label small fw-bold" for="has_minibar_{{ $room->id }}" style="cursor: pointer;">
                                        @if($room->has_minibar)
                                            <span class="badge bg-emerald-950 text-emerald-400 border border-emerald-800" style="background: #064e3b; color: #34d399; font-size: 11px;">ENABLED</span>
                                        @else
                                            <span class="badge-status-disabled">DISABLED</span>
                                        @endif
                                    </label>
                                </div>
                            </form>
                        </td>

                        <td>
                            @if($health === 'no_minibar')
                                <div class="badge-status-disabled d-inline-block">—</div>
                                <div class="small text-muted mt-1" style="color: #64748b; font-size: 11px;">Minibar disabled</div>
                            @elseif($health === 'not_configured')
                                <div class="badge-status-notconfigured d-inline-block">
                                    <i class="bi bi-gear-fill me-1"></i> Not Configured
                                </div>
                                <div class="small text-muted mt-1" style="color: #a5b4fc; font-size: 11px;">Assign minibar items</div>
                            @elseif($health === 'out_of_stock')
                                <div class="badge-status-danger d-inline-block">
                                    <i class="bi bi-x-circle me-1"></i> Out of Stock
                                </div>
                                <div class="small text-slate-400 mt-1" style="color: #f87171; font-size: 11px;">Stock at zero</div>
                            @elseif($health === 'low_stock')
                                <div class="badge-status-warning d-inline-block">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Low Stock
                                </div>
                                <div class="small text-slate-400 mt-1" style="color: #fbbf24; font-size: 11px;">Needs restock</div>
                            @else
                                <div class="badge-status-healthy d-inline-block">
                                    <i class="bi bi-check-circle me-1"></i> Healthy
                                </div>
                                <div class="small text-slate-400 mt-1" style="color: #34d399; font-size: 11px;">Stocked</div>
                            @endif
                        </td>

                        <td>
                            @if($lastCheck)
                                <div class="small text-slate-300" style="color: #cbd5e1;">
                                    <i class="bi bi-calendar-event me-1 text-slate-400"></i>{{ $lastCheck->checked_at?->format('M d, H:i') }}
                                </div>
                                <div class="small text-muted" style="color: #64748b; font-size: 11px;">by {{ $lastCheck->inspector->name ?? 'Staff' }}</div>
                            @else
                                <div class="small text-muted" style="color: #64748b;">No recent checks</div>
                            @endif
                        </td>

                        <td class="pe-4 text-end">
                            <div class="d-flex gap-1 justify-content-end align-items-center">
                                <button type="button" class="btn action-btn-dark px-3 py-1 me-1" data-bs-toggle="modal" data-bs-target="#configModal_{{ $room->id }}">
                                    <i class="bi bi-sliders me-1"></i>Configure Minibar
                                </button>
                                <button type="button" class="btn action-btn-dark px-2 py-1" data-bs-toggle="collapse" data-bs-target="#roomDetail_{{ $room->id }}">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                            </div>
                        </td>
                    </tr>

                    {{-- Collapsible Room Detail Row --}}
                    <tr class="collapse bg-slate-900 border-0" id="roomDetail_{{ $room->id }}" style="background-color: #0b0f19;">
                        <td colspan="6" class="p-3">
                            <div class="detail-panel-dark p-3 rounded-3 border border-slate-800" style="background: #131b2e;">
                                <div class="row g-3 align-items-center">
                                    <div class="col-12 col-md-3">
                                        <div class="text-center p-3 rounded-3" style="background: #0f172a; border: 1px solid #1e293b;">
                                            <i class="bi bi-box-seam fs-1 text-primary mb-2 d-block"></i>
                                            <div class="fw-bold text-white small mb-1">Room {{ $room->room_number }} Minibar</div>
                                            <div class="small text-muted mb-3" style="color: #94a3b8;">
                                                Status: {{ $room->has_minibar ? 'ENABLED' : 'DISABLED' }}
                                            </div>
                                            <form action="{{ route('tenant.minibar.rooms.stock', $room->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="has_minibar" value="{{ $room->has_minibar ? '0' : '1' }}">
                                                <button type="submit" class="btn {{ $room->has_minibar ? 'btn-outline-danger' : 'btn-primary' }} btn-sm fw-bold px-3">
                                                    {{ $room->has_minibar ? 'Disable Minibar' : 'Enable Minibar' }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-5">
                                        <h6 class="fw-bold text-slate-300 border-bottom border-slate-800 pb-2 mb-3" style="color: #cbd5e1;">Configured Room Items</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm text-slate-300 mb-0" style="font-size: 12px;">
                                                <thead>
                                                    <tr class="text-muted">
                                                        <th>Item</th>
                                                        <th class="text-center">Current</th>
                                                        <th class="text-center">Par</th>
                                                        <th class="text-center">Reorder</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($room->minibarStocks as $rStock)
                                                        <tr>
                                                            <td class="fw-bold">{{ $rStock->minibarProduct->product->name ?? 'Item' }}</td>
                                                            <td class="text-center fw-bold text-success">{{ $rStock->current_stock }}</td>
                                                            <td class="text-center">{{ $rStock->par_level }}</td>
                                                            <td class="text-center">{{ $rStock->reorder_level }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-muted small">No items configured for this room.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <h6 class="fw-bold text-slate-300 border-bottom border-slate-800 pb-2 mb-3" style="color: #cbd5e1;">Stock Actions</h6>
                                        <div class="d-flex flex-column gap-2">
                                            <button type="button" class="btn action-btn-dark text-start d-flex justify-content-between align-items-center" data-bs-toggle="modal" data-bs-target="#configModal_{{ $room->id }}">
                                                <span><i class="bi bi-sliders me-2 text-primary"></i>Configure Minibar</span>
                                                <i class="bi bi-chevron-right text-muted"></i>
                                            </button>

                                            <button type="button" class="btn action-btn-dark text-start d-flex justify-content-between align-items-center" data-bs-toggle="modal" data-bs-target="#transferStockModal">
                                                <span><i class="bi bi-arrow-left-right me-2 text-success"></i>Store Stock Transfer</span>
                                                <i class="bi bi-chevron-right text-muted"></i>
                                            </button>

                                            <button type="button" class="btn action-btn-dark text-start d-flex justify-content-between align-items-center" data-bs-toggle="modal" data-bs-target="#returnStockModal">
                                                <span><i class="bi bi-arrow-return-left me-2 text-warning"></i>Return Stock to Store</span>
                                                <i class="bi bi-chevron-right text-muted"></i>
                                            </button>

                                            <a href="{{ route('tenant.minibar.inspections') }}" class="btn action-btn-dark text-start d-flex justify-content-between align-items-center">
                                                <span><i class="bi bi-clipboard-check me-2 text-info"></i>Inspections & Checks</span>
                                                <i class="bi bi-chevron-right text-muted"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>

                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No rooms found matching the specified filters.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rooms->hasPages())
            <div class="p-3 border-top border-slate-800" style="background-color: #0f172a;">
                {{ $rooms->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Configure Room Minibar Modals --}}
@foreach($rooms as $room)
    <div class="modal fade text-start" id="configModal_{{ $room->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="background-color: #131b2e; border: 1px solid #1e293b; color: #f1f5f9;">
                <form action="{{ route('tenant.minibar.rooms.stock', $room->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="has_minibar" value="1">
                    <div class="modal-header border-bottom border-slate-800">
                        <h5 class="modal-title fw-bold text-white"><i class="bi bi-sliders text-primary me-2"></i>Configure Room {{ $room->room_number }} Minibar</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="text-muted small mb-3" style="color: #94a3b8;">
                            Assign catalog items and set desired room par levels. <strong>Current Stock is read-only</strong> and can only be changed via Stock Transfers or Stock Returns.
                        </p>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0" style="font-size: 13px;">
                                <thead>
                                    <tr class="text-muted text-uppercase" style="font-size: 11px;">
                                        <th style="width: 40px;">Assign</th>
                                        <th>Catalog Item</th>
                                        <th class="text-center">Current Stock (Read-Only)</th>
                                        <th class="text-center">Par Level</th>
                                        <th class="text-center">Reorder Level</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($minibarProducts as $mProd)
                                        @php
                                            $rStock = $room->minibarStocks->where('minibar_product_id', $mProd->id)->first();
                                            $isAssigned = $rStock !== null;
                                            $currVal = $rStock ? $rStock->current_stock : 0;
                                            $parVal = $rStock ? $rStock->par_level : $mProd->par_level_default;
                                            $reorderVal = $rStock ? $rStock->reorder_level : ($mProd->reorder_level ?? 1);
                                        @endphp
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" name="stocks[{{ $mProd->id }}][assigned]" value="1" {{ $isAssigned ? 'checked' : '' }} class="form-check-input">
                                            </td>
                                            <td class="fw-bold">
                                                {{ $mProd->product->name ?? 'Minibar Product' }}
                                                <div class="small text-muted fw-normal" style="color: #64748b;">{{ ucfirst($mProd->item_type) }}</div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-slate-800 text-emerald-400 border border-slate-700 px-3 py-1 fs-6 fw-bold" style="background: #0f172a; color: #34d399;">
                                                    {{ $currVal }}
                                                </span>
                                            </td>
                                            <td class="text-center" style="width: 110px;">
                                                <input type="number" name="stocks[{{ $mProd->id }}][par_level]" class="form-control dark-input text-center fw-bold" value="{{ $parVal }}" min="0" required>
                                            </td>
                                            <td class="text-center" style="width: 110px;">
                                                <input type="number" name="stocks[{{ $mProd->id }}][reorder_level]" class="form-control dark-input text-center fw-bold" value="{{ $reorderVal }}" min="0" required>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-slate-800">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
</div>

{{-- Stock Transfer Modal --}}
<div class="modal fade" id="transferStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background-color: #131b2e; border: 1px solid #1e293b; color: #f1f5f9;">
            <form action="{{ route('tenant.minibar.rooms.transfer') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom border-slate-800">
                    <h5 class="modal-title fw-bold text-white"><i class="bi bi-arrow-left-right text-primary me-2"></i>Store Stock Transfer to Room</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small text-uppercase fw-bold text-slate-300">Select Target Room <span class="text-danger">*</span></label>
                        <select name="room_id" class="form-select dark-select" required>
                            <option value="">-- Choose Room --</option>
                            @foreach($rooms->where('has_minibar', true) as $mRoom)
                                <option value="{{ $mRoom->id }}">Room {{ $mRoom->room_number }} ({{ $mRoom->roomType->name ?? 'Standard' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-uppercase fw-bold text-slate-300">Select Minibar Product <span class="text-danger">*</span></label>
                        <select name="minibar_product_id" class="form-select dark-select" required>
                            <option value="">-- Choose Minibar Item --</option>
                            @foreach($minibarProducts as $mProd)
                                <option value="{{ $mProd->id }}">{{ $mProd->product->name ?? 'Minibar Item' }} (Default Par: {{ $mProd->par_level_default }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-uppercase fw-bold text-slate-300">Transfer Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control dark-input" value="1" min="1" required>
                        <div class="form-text small" style="color: #64748b;">Quantity will be deducted from store inventory and added to room stock.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-slate-800">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Transfer Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Return Stock Modal --}}
<div class="modal fade" id="returnStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background-color: #131b2e; border: 1px solid #1e293b; color: #f1f5f9;">
            <form action="{{ route('tenant.minibar.rooms.return') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom border-slate-800">
                    <h5 class="modal-title fw-bold text-white"><i class="bi bi-arrow-return-left text-warning me-2"></i>Return Room Stock to Store</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small text-uppercase fw-bold text-slate-300">Select Source Room <span class="text-danger">*</span></label>
                        <select name="room_id" class="form-select dark-select" required>
                            <option value="">-- Choose Room --</option>
                            @foreach($rooms->where('has_minibar', true) as $mRoom)
                                <option value="{{ $mRoom->id }}">Room {{ $mRoom->room_number }} ({{ $mRoom->roomType->name ?? 'Standard' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-uppercase fw-bold text-slate-300">Select Minibar Product <span class="text-danger">*</span></label>
                        <select name="minibar_product_id" class="form-select dark-select" required>
                            <option value="">-- Choose Item to Return --</option>
                            @foreach($minibarProducts as $mProd)
                                <option value="{{ $mProd->id }}">{{ $mProd->product->name ?? 'Minibar Item' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-uppercase fw-bold text-slate-300">Return Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control dark-input" value="1" min="1" required>
                        <div class="form-text small" style="color: #64748b;">Quantity will be deducted from room minibar stock and returned to central store inventory.</div>
                    </div>
                </div>
                <div class="modal-footer border-top border-slate-800">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning fw-bold px-4 text-dark">Execute Return Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
