@extends('layouts.business')

@section('title', 'Guest Folios & Hotel Financial Ledger')

@section('content')
<style>
    :root {
        --folio-bg: #0b0f19;
        --folio-card-bg: #131b2e;
        --folio-card-border: #1e293b;
        --folio-header-bg: #0f172a;
        --folio-text-main: #f8fafc;
        --folio-text-sub: #94a3b8;
        --folio-input-bg: #0f172a;
        --folio-table-hover: rgba(30, 41, 59, 0.5);
    }

    html[data-bs-theme="light"] {
        --folio-bg: #f8fafc;
        --folio-card-bg: #ffffff;
        --folio-card-border: #cbd5e1;
        --folio-header-bg: #f1f5f9;
        --folio-text-main: #0f172a;
        --folio-text-sub: #475569;
        --folio-input-bg: #ffffff;
        --folio-table-hover: #f8fafc;
    }

    .folio-wrapper {
        width: 100%;
        padding: 0;
        background-color: var(--folio-bg);
        color: var(--folio-text-main);
        min-height: 100vh;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .folio-header-card {
        background: var(--folio-card-bg);
        border: 1px solid var(--folio-card-border);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        padding: 1.5rem;
        transition: background 0.2s ease, border-color 0.2s ease;
    }

    .folio-stat-card {
        background: var(--folio-card-bg);
        border: 1px solid var(--folio-card-border);
        border-radius: 14px;
        padding: 1.25rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        color: var(--folio-text-main);
    }

    .folio-stat-card:hover {
        transform: translateY(-2px);
        border-color: #3b82f6;
    }

    .folio-stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .folio-filter-card {
        background: var(--folio-card-bg) !important;
        border: 1px solid var(--folio-card-border) !important;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    }

    .folio-filter-card input,
    .folio-filter-card select,
    .folio-filter-card .input-group-text {
        background-color: var(--folio-input-bg) !important;
        border-color: var(--folio-card-border) !important;
        color: var(--folio-text-main) !important;
        border-radius: 10px;
    }

    .folio-table-card {
        background: var(--folio-card-bg);
        border: 1px solid var(--folio-card-border);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .table-folio-index {
        color: var(--folio-text-main);
    }

    .table-folio-index thead th {
        background-color: var(--folio-header-bg) !important;
        color: var(--folio-text-sub) !important;
        border-bottom: 1px solid var(--folio-card-border) !important;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 14px 16px;
    }

    .table-folio-index tbody td {
        border-bottom: 1px solid var(--folio-card-border) !important;
        color: var(--folio-text-main);
        padding: 14px 16px;
        vertical-align: middle;
    }

    .table-folio-index tbody tr:hover {
        background-color: var(--folio-table-hover);
    }

    .folio-badge-open {
        background-color: rgba(16, 185, 129, 0.15);
        color: #059669;
        border: 1px solid #10b981;
    }

    .folio-badge-closed {
        background-color: rgba(100, 116, 139, 0.15);
        color: #64748b;
        border: 1px solid #94a3b8;
    }

    .folio-badge-void {
        background-color: rgba(239, 68, 68, 0.15);
        color: #dc2626;
        border: 1px solid #ef4444;
    }
    .folio-header-card, .folio-stat-card, .folio-filter-card, .folio-table-card { border-radius: 0 !important; }
</style>

<div class="folio-wrapper">
    {{-- Page Header --}}
    <div class="folio-header-card mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h3 class="fw-semibold mb-1" style="color: var(--folio-text-main);">Guest Folios & Statements</h3>
                <p class="mb-0 small" style="color: var(--folio-text-sub);">View guest charges, payments and balances.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('tenant.check-ins.index') }}" class="btn btn-sm btn-outline-primary px-3 py-2 d-flex align-items-center gap-2">
                    <i class="bi bi-door-open"></i> Manage Check-Ins
                </a>
            </div>
        </div>
    </div>

    {{-- Summary Stats Grid --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="folio-stat-card d-flex align-items-center gap-3">
                <div class="folio-stat-icon" style="background: rgba(37, 99, 235, 0.15); border: 1px solid rgba(59, 130, 246, 0.3); color: #2563eb;">
                    <i class="bi bi-receipt"></i>
                </div>
                <div>
                    <div class="small fw-bold text-uppercase" style="color: var(--folio-text-sub);">Total Folios</div>
                    <div class="fs-3 fw-extrabold" style="color: var(--folio-text-main);">{{ number_format($totalFolios) }}</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="folio-stat-card d-flex align-items-center gap-3">
                <div class="folio-stat-icon" style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(52, 211, 153, 0.3); color: #059669;">
                    <i class="bi bi-door-open"></i>
                </div>
                <div>
                    <div class="small fw-bold text-uppercase" style="color: var(--folio-text-sub);">Active Open Folios</div>
                    <div class="fs-3 fw-extrabold text-success">{{ number_format($openFolios) }}</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="folio-stat-card d-flex align-items-center gap-3">
                <div class="folio-stat-icon" style="background: rgba(6, 182, 212, 0.15); border: 1px solid rgba(34, 211, 238, 0.3); color: #0891b2;">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div>
                    <div class="small fw-bold text-uppercase" style="color: var(--folio-text-sub);">Total Charges Posted</div>
                    <div class="fs-3 fw-extrabold" style="color: var(--folio-text-main);">{{ number_format($totalCharges, 2) }}</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="folio-stat-card d-flex align-items-center gap-3">
                <div class="folio-stat-icon" style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(251, 191, 36, 0.3); color: #d97706;">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <div class="small fw-bold text-uppercase" style="color: var(--folio-text-sub);">Total Open Balance Due</div>
                    <div class="fs-3 fw-extrabold text-danger">{{ number_format($totalBalance, 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters Card --}}
    <div class="card border-0 shadow-sm mb-4 folio-filter-card">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.guest-folios.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search by Folio #, Guest name, Phone, Room # or Booking #..." value="{{ request('search') }}">
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                        <option value="void" {{ request('status') === 'void' ? 'selected' : '' }}>Void</option>
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-3 fw-bold flex-grow-1 rounded-3 shadow-sm">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('tenant.guest-folios.index') }}" class="btn btn-outline-secondary px-3 rounded-3" title="Reset filters">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Folios Table --}}
    <div class="folio-table-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0 table-folio-index">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>Folio Number</th>
                        <th>Guest</th>
                        <th>Room</th>
                        <th>Check-In / Booking</th>
                        <th>Currency</th>
                        <th class="text-end">Charges</th>
                        <th class="text-end">Payments</th>
                        <th class="text-end pe-3">Balance Due</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($folios as $folio)
                    <tr>
                        <td class="ps-4 font-micro fw-bold" style="color: var(--folio-text-sub);">
                            {{ ($folios->currentPage() - 1) * $folios->perPage() + $loop->iteration }}
                        </td>

                        <td>
                            <a href="{{ route('tenant.guest-folios.show', $folio->id) }}" class="fw-extrabold text-primary text-decoration-none font-monospace" style="font-size: 0.9rem;">
                                {{ $folio->folio_number }}
                            </a>
                            <div class="small" style="font-size: 0.75rem; color: var(--folio-text-sub);">Opened {{ $folio->opened_at?->format('d M Y, H:i') ?? 'N/A' }}</div>
                        </td>

                        <td>
                            <div class="fw-bold" style="color: var(--folio-text-main);">{{ $folio->guest->full_name ?? 'N/A' }}</div>
                            <div class="small" style="font-size: 0.78rem; color: var(--folio-text-sub);">{{ $folio->guest->phone ?? 'No Phone' }}</div>
                        </td>

                        <td>
                            @if($folio->checkIn?->room)
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-20 fw-bold px-2.5 py-1.5" style="font-size: 11px;">
                                    <i class="bi bi-door-closed me-1"></i>Room {{ $folio->checkIn->room->room_number }}
                                </span>
                            @else
                                <span class="small" style="color: var(--folio-text-sub);">—</span>
                            @endif
                        </td>

                        <td>
                            <div class="fw-semibold" style="font-size: 0.85rem; color: var(--folio-text-main);">
                                #{{ $folio->check_in_id ?? 'N/A' }}
                            </div>
                            @if($folio->reservation)
                                <div class="small" style="font-size: 0.75rem; color: var(--folio-text-sub);">
                                    Booking: <span class="fw-semibold">{{ $folio->reservation->booking_number }}</span>
                                </div>
                            @endif
                        </td>

                        <td>
                            <span class="badge bg-secondary bg-opacity-10 text-subtitle font-monospace px-2 py-1" style="font-size: 11px; color: var(--folio-text-sub);">
                                {{ $folio->currency }}
                            </span>
                        </td>

                        <td class="text-end fw-semibold" style="font-size: 0.85rem; color: var(--folio-text-main);">
                            {{ number_format($folio->charges_total, 2) }}
                        </td>

                        <td class="text-end fw-semibold text-success" style="font-size: 0.85rem;">
                            {{ number_format($folio->payments_total, 2) }}
                        </td>

                        <td class="text-end pe-3">
                            <span class="fw-bold {{ $folio->balance_due > 0 ? 'text-danger' : 'text-success' }}" style="font-size: 0.9rem;">
                                {{ number_format($folio->balance_due, 2) }}
                            </span>
                        </td>

                        <td class="text-center">
                            @if($folio->isOpen())
                                <span class="badge folio-badge-open fw-bold px-2.5 py-1" style="font-size: 11px;">
                                    <i class="bi bi-circle-fill me-1" style="font-size: 7px;"></i> Open
                                </span>
                            @elseif($folio->isClosed())
                                <span class="badge folio-badge-closed fw-bold px-2.5 py-1" style="font-size: 11px;">
                                    Closed
                                </span>
                            @else
                                <span class="badge folio-badge-void fw-bold px-2.5 py-1" style="font-size: 11px;">
                                    Void
                                </span>
                            @endif
                        </td>

                        <td class="text-end pe-4">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="{{ route('tenant.guest-folios.show', $folio->id) }}" class="btn btn-sm btn-outline-primary fw-bold px-2.5 rounded-3" style="font-size: 0.8rem;" title="View Folio">
                                    <i class="bi bi-eye me-1"></i> View
                                </a>
                                <a href="{{ route('tenant.guest-folios.pdf', $folio->id) }}" target="_blank" class="btn btn-sm btn-outline-danger fw-bold px-2.5 rounded-3" style="font-size: 0.8rem;" title="Download / Print PDF">
                                    <i class="bi bi-file-earmark-pdf"></i> PDF
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" class="text-center py-5">
                            <div class="mb-2" style="color: var(--folio-text-sub);"><i class="bi bi-receipt fs-1"></i></div>
                            <h6 class="fw-bold" style="color: var(--folio-text-main);">No Guest Folios Found</h6>
                            <p class="small mb-0" style="color: var(--folio-text-sub);">Guest Folios are generated automatically upon guest check-in.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($folios->hasPages())
        <div class="card-footer border-top p-3" style="background-color: var(--folio-card-bg); border-color: var(--folio-card-border) !important;">
            {{ $folios->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
