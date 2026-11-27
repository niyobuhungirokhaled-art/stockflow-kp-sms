@extends('layouts.business')

@section('title', __('messages.stock_transfers') . ' | ' . config('app.name', 'StockFlowKP'))

@section('content')
<style>
    .transfer-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .stat-badge-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }
    .transfer-stat-card {
        min-height: 88px;
    }
    .transfer-stat-label {
        color: #667085;
        display: block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .transfer-stat-value {
        color: #101828;
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1;
        margin-top: 4px;
    }
    .transfer-stat-note {
        color: #667085;
        display: block;
        font-size: 11.5px;
        margin-top: 5px;
    }
    .filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .transfer-card,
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
    html[data-bs-theme="dark"] .bg-light { background-color: #0e172e !important; }
    html[data-bs-theme="dark"] .form-control, html[data-bs-theme="dark"] .form-select { background-color: #0e172e !important; border-color: #1e293b !important; color: #ffffff !important; }
</style>

<div class="container-fluid px-3 px-lg-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-extrabold text-dark mb-1" style="letter-spacing: -0.5px;">⚖️ {{ __('messages.stock_transfers') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.inter_branch_transfer_subtitle') }}</p>
        </div>
        <div>
            @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('create_stock_transfer'))
            <a href="{{ route('tenant.stock-transfers.create') }}" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm" style="background-color: #1264f4; border-color: #1264f4;">
                <i class="bi bi-arrow-left-right me-1"></i> {{ __('messages.new_transfer') }}
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 1. KPI STATS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl">
            <div class="transfer-card transfer-stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
                <div>
                    <span class="transfer-stat-label">{{ __('messages.total_transfers') }}</span>
                    <div class="transfer-stat-value">{{ number_format($totalTransfers) }}</div>
                    <small class="transfer-stat-note">{{ __('messages.all_transactions') }}</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl">
            <div class="transfer-card transfer-stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon">
                    <i class="bi bi-truck"></i>
                </div>
                <div>
                    <span class="transfer-stat-label">Pending incoming</span>
                    <div class="transfer-stat-value">{{ number_format($pendingCount) }}</div>
                    <small class="transfer-stat-note">{{ format_quantity($totalNotReceivedQuantity) }} not received</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl">
            <div class="transfer-card transfer-stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <span class="transfer-stat-label">Completed</span>
                    <div class="transfer-stat-value">{{ number_format($completedCount) }}</div>
                    <small class="transfer-stat-note">{{ format_quantity($totalReceivedQuantity) }} received</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl">
            <div class="transfer-card transfer-stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon">
                    <i class="bi bi-box-seam-fill"></i>
                </div>
                <div>
                    <span class="transfer-stat-label">{{ __('messages.transferred_items') }}</span>
                    <div class="transfer-stat-value">{{ format_quantity($totalSentQuantity) }}</div>
                    <small class="transfer-stat-note">{{ __('messages.total_items_transferred') }}</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl">
            <div class="transfer-card transfer-stat-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <span class="transfer-stat-label">Not received</span>
                    <div class="transfer-stat-value">{{ format_quantity($totalNotReceivedQuantity) }}</div>
                    <small class="transfer-stat-note">Reserved stock still pending</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. FILTER BAR -->
    <div class="filter-card p-3 p-lg-4 mb-4">
        <form action="{{ route('tenant.stock-transfers.index') }}" method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-search me-1 text-primary"></i> {{ __('messages.search') }}</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('messages.search_transfer_placeholder') }}" value="{{ $search }}">
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-geo-alt me-1 text-primary"></i> {{ __('messages.from_branch') }}</label>
                    <select name="from_branch_id" class="form-select form-select-sm">
                        <option value="">{{ __('messages.select_all_branches') }}</option>
                        @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $fromBranchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-geo-alt-fill me-1 text-success"></i> {{ __('messages.to_branch') }}</label>
                    <select name="to_branch_id" class="form-select form-select-sm">
                        <option value="">{{ __('messages.select_all_branches') }}</option>
                        @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $toBranchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-flag me-1 text-primary"></i> {{ __('messages.status') }}</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="all">{{ __('messages.all_statuses') }}</option>
                        <option value="in_transit" {{ $status == 'in_transit' ? 'selected' : '' }}>{{ __('messages.in_transit_status') }}</option>
                        <option value="completed" {{ $status == 'completed' ? 'selected' : '' }}>{{ __('messages.completed_status') }}</option>
                        <option value="cancelled" {{ $status == 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled_status') }}</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                        <i class="bi bi-funnel me-1"></i> {{ __('messages.filter') }}
                    </button>
                    <a href="{{ route('tenant.stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- 3. TRANSFERS TABLE -->
    <div class="transfer-card p-4 mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.88rem;">
                <thead>
                    <tr>
                        <th>Transfer #</th>
                        <th>{{ __('messages.from_branch') }}</th>
                        <th>{{ __('messages.to_branch') }}</th>
                        <th class="text-center">{{ __('messages.products') }} & {{ __('messages.quantity') }}</th>
                        <th>{{ __('messages.sender') }}</th>
                        <th>{{ __('messages.receiver') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th class="text-end">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $t)
                    <tr>
                        <td class="fw-bold text-primary">
                            <a href="{{ route('tenant.stock-transfers.show', $t) }}" class="text-decoration-none fw-bold">
                                {{ $t->transfer_number }}
                            </a>
                            <small class="d-block text-muted" style="font-size: 11px;">{{ $t->dispatched_at ? $t->dispatched_at->format('Y-m-d H:i') : $t->created_at->format('Y-m-d H:i') }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border px-2 py-1"><i class="bi bi-building me-1"></i> {{ $t->fromBranch?->name ?? '-' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border px-2 py-1"><i class="bi bi-buildings-fill me-1 text-primary"></i> {{ $t->toBranch?->name ?? '-' }}</span>
                        </td>
                        <td class="text-center">
                            @php
                                $sentQty = (float) $t->total_sent_quantity;
                                $receivedQty = (float) $t->total_received_quantity;
                                $notReceivedQty = max(0, $sentQty - $receivedQty);
                            @endphp
                            <span class="fw-bold">{{ $t->total_items }}</span> Items
                            <small class="d-block text-muted">Sent: {{ format_quantity($sentQty) }}</small>
                            <small class="d-block text-success">Received: {{ format_quantity($receivedQty) }}</small>
                            @if($notReceivedQty > 0)
                                <small class="d-block text-warning fw-semibold">Not received: {{ format_quantity($notReceivedQty) }}</small>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1.5">
                                <i class="bi bi-person-circle text-muted"></i>
                                <span class="fw-semibold text-dark">{{ $t->sender?->name ?? 'System' }}</span>
                            </div>
                        </td>
                        <td>
                            @if($t->receiver)
                            <div class="d-flex align-items-center gap-1.5 text-success">
                                <i class="bi bi-check-circle-fill"></i>
                                <span class="fw-semibold">{{ $t->receiver->name }}</span>
                            </div>
                            <small class="text-muted d-block" style="font-size: 10.5px;">{{ $t->received_at ? $t->received_at->format('Y-m-d H:i') : '' }}</small>
                            @else
                            <span class="text-muted fs-7">-</span>
                            @endif
                        </td>
                        <td>
                            @if($t->status === 'completed')
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 rounded-pill fw-semibold">
                                    <i class="bi bi-check-all me-1"></i> {{ __('messages.completed_status') }}
                                </span>
                            @elseif(in_array($t->status, ['pending', 'in_transit']))
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1.5 rounded-pill fw-semibold">
                                    <i class="bi bi-truck me-1"></i> {{ __('messages.in_transit_status') }}
                                </span>
                            @elseif($t->status === 'cancelled')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5 rounded-pill fw-semibold">
                                    <i class="bi bi-x-circle me-1"></i> {{ __('messages.cancelled_status') }}
                                </span>
                            @else
                                <span class="badge bg-secondary px-2 py-1 rounded-pill">{{ strtoupper($t->status) }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('tenant.stock-transfers.show', $t) }}" class="btn btn-outline-primary btn-sm rounded-pill px-2.5" title="View Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if(in_array($t->status, ['pending', 'in_transit']) && (auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('receive_stock_transfer')))
                                <a href="{{ route('tenant.stock-transfers.show', $t) }}" class="btn btn-success btn-sm rounded-pill px-2.5 ms-1" title="Receive Stock">
                                    <i class="bi bi-box-arrow-in-down me-1"></i> {{ __('messages.receive_stock') }}
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            {{ __('messages.no_transfers_found') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $transfers->links() }}
        </div>
    </div>
</div>
@endsection
