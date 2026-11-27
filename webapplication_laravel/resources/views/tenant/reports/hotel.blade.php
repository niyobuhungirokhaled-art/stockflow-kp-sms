@extends('layouts.business')

@section('title', __('messages.hotel_reports_title'))

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp

<style>
    .hotel-report-card {
        border-radius: 16px;
        transition: transform 0.2s ease;
    }
    .hotel-report-card:hover {
        transform: translateY(-2px);
    }
    .hover-link:hover {
        text-decoration: underline !important;
        opacity: 0.85;
    }
    .table-custom thead th {
        padding: 14px 18px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .table-custom tbody td {
        padding: 14px 18px;
        vertical-align: middle;
    }
    @media screen {
        .hotel-report-page .card { border-radius: 0 !important; box-shadow: none !important; }
        .hotel-report-page .hotel-report-card {
            background: var(--bs-body-bg) !important;
            color: var(--bs-body-color) !important;
            border: 1px solid var(--bs-border-color) !important;
            transform: none;
        }
        .hotel-report-page .hotel-report-card > .d-flex > .rounded-3 { display: none !important; }
        .hotel-report-page .hotel-report-card .fs-4 { color: var(--bs-body-color) !important; font-size: 1.25rem !important; }
        .hotel-report-page .hotel-report-card .border-top { border-color: var(--bs-border-color) !important; }
        .hotel-report-page .btn { border-radius: 6px !important; box-shadow: none !important; }
        .hotel-report-page .table-custom thead th { border-color: var(--bs-border-color); letter-spacing: .03em; }
    }
    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm 12mm;
        }
        body {
            background: #ffffff !important;
            color: #0f172a !important;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif !important;
            font-size: 10pt !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print, .sf-sidebar, .sf-topbar, nav, footer, #themeToggle {
            display: none !important;
        }
        .container-fluid {
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .card {
            border: 1px solid #cbd5e1 !important;
            box-shadow: none !important;
            background: #ffffff !important;
            page-break-inside: avoid;
            margin-bottom: 12px !important;
        }
        .hotel-report-card {
            border: 1px solid #cbd5e1 !important;
            background: #f8fafc !important;
            color: #0f172a !important;
        }
        .hotel-report-card .fs-4 {
            font-size: 13pt !important;
            color: #0f172a !important;
        }
        .table-custom thead th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 700 !important;
            border-bottom: 2px solid #0f172a !important;
            padding: 8px 10px !important;
        }
        .table-custom tbody td {
            padding: 8px 10px !important;
            font-size: 9.5pt !important;
            border-bottom: 1px solid #e2e8f0 !important;
            color: #1e293b !important;
        }
        .badge {
            border: 1px solid #94a3b8 !important;
            color: #0f172a !important;
            background: #f1f5f9 !important;
        }
    }
</style>

<div class="container-fluid hotel-report-page px-0 py-2">

    <!-- Header & Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
        <div>
            <h3 class="fw-semibold mb-1">{{ __('messages.hotel_reports_title') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.hotel_reports_desc') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.reports.hotel.export-pdf', request()->all()) }}" class="btn btn-outline-secondary px-3 btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary px-3 btn-sm">
                <i class="bi bi-printer me-1"></i> {{ __('messages.print_report') }}
            </button>
            <a href="{{ route('tenant.reports.index') }}" class="btn btn-outline-secondary px-3 btn-sm">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back') }}
            </a>
        </div>
    </div>

    <!-- Date Range Filter Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 p-3 no-print">
        <form method="GET" action="{{ route('tenant.reports.hotel') }}" class="row g-3 align-items-center">
            <div class="col-md-4">
                <label class="form-label small text-muted text-uppercase fw-bold mb-1">{{ __('messages.date_range') }}</label>
                <select name="date_range" id="dateRangeSelect" class="form-select rounded-3" onchange="toggleCustomDates(this.value)">
                    <option value="today" {{ $dateRange == 'today' ? 'selected' : '' }}>{{ __('messages.today') }}</option>
                    <option value="yesterday" {{ $dateRange == 'yesterday' ? 'selected' : '' }}>{{ __('messages.yesterday') }}</option>
                    <option value="this_week" {{ $dateRange == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') }}</option>
                    <option value="this_month" {{ $dateRange == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') }}</option>
                    <option value="custom" {{ $dateRange == 'custom' ? 'selected' : '' }}>{{ __('messages.custom_range') }}</option>
                </select>
            </div>

            <div class="col-md-3 custom-date-fields {{ $dateRange == 'custom' ? '' : 'd-none' }}">
                <label class="form-label small text-muted text-uppercase fw-bold mb-1">{{ __('messages.start_date') }}</label>
                <input type="date" name="start_date" class="form-control rounded-3" value="{{ request('start_date') }}">
            </div>

            <div class="col-md-3 custom-date-fields {{ $dateRange == 'custom' ? '' : 'd-none' }}">
                <label class="form-label small text-muted text-uppercase fw-bold mb-1">{{ __('messages.end_date') }}</label>
                <input type="date" name="end_date" class="form-control rounded-3" value="{{ request('end_date') }}">
            </div>

            <div class="col-md-2 align-self-end ms-auto">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-filter me-1"></i> {{ __('messages.filter') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">

        <!-- 1. Total Hotel Revenue -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm hotel-report-card p-3 bg-primary bg-opacity-10 text-primary h-100">
                <div class="d-flex align-items-center mb-2">
                    <div class="rounded-3 bg-primary text-white me-3 fs-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <div>
                        <div class="small text-uppercase fw-bold text-muted">Total Hotel Revenue</div>
                        <a href="#reservation-ledger" class="fs-4 fw-extrabold text-primary text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($totalHotelRevenue ?? $totalReservationRevenue, 2) }}
                        </a>
                    </div>
                </div>
                <div class="border-top pt-2 mt-auto d-flex flex-column gap-1 small text-muted">
                    <div class="d-flex justify-content-between">
                        <span>Room Bookings:</span>
                        <a href="#reservation-ledger" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($totalReservationRevenue, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between text-success">
                        <span>Folio Charges (Extras):</span>
                        <a href="#folio-ledger" class="text-success fw-bold text-decoration-none hover-link">
                            +{{ $currency }} {{ number_format($folioExtraRevenue ?? 0, 2) }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Kitchen Production & Ingredient Usage -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm hotel-report-card p-3 bg-warning bg-opacity-10 text-dark h-100">
                <div class="d-flex align-items-center mb-2">
                    <div class="rounded-3 bg-warning text-dark me-3 fs-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="bi bi-egg-fried"></i>
                    </div>
                    <div>
                        <div class="small text-uppercase fw-bold text-muted">Production Ingredient Usage</div>
                        <a href="#kitchen-ledger" class="fs-4 fw-extrabold text-dark text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($productionUsageCost ?? $totalIngredientUsageCost ?? 0, 2) }}
                        </a>
                    </div>
                </div>
                <div class="border-top pt-2 mt-auto d-flex flex-column gap-1 small text-muted">
                    <div class="d-flex justify-content-between">
                        <span>Production Usage:</span>
                        <a href="#kitchen-ledger" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($productionUsageCost ?? 0, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Food COGS (Sold Food):</span>
                        <a href="{{ route('tenant.hotel.food-orders.index') }}" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($foodCogs ?? 0, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Finished Inventory:</span>
                        <a href="{{ route('tenant.hotel.production.index') }}" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($finishedFoodInventory ?? 0, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Ingredient Purchases:</span>
                        <a href="#purchases-ledger" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($totalIngredientPurchaseCost ?? 0, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between text-info" style="font-size: 0.72rem;">
                        <span>Store Stock Valuation:</span>
                        <a href="{{ route('tenant.hotel.ingredients.index') }}" class="text-info fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($totalInventoryValuation ?? 0, 2) }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Total Expenses (P&L) -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm hotel-report-card p-3 bg-danger bg-opacity-10 text-danger h-100">
                <div class="d-flex align-items-center mb-2">
                    <div class="rounded-3 bg-danger text-white me-3 fs-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="bi bi-calculator-fill"></i>
                    </div>
                    <div>
                        <div class="small text-uppercase fw-bold text-muted">Total Expenses (P&L)</div>
                        <a href="#maintenance-ledger" class="fs-4 fw-extrabold text-danger text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($totalOperatingExpenses ?? $totalMaintenanceCost, 2) }}
                        </a>
                    </div>
                </div>
                <div class="border-top pt-2 mt-auto d-flex flex-column gap-1 small text-muted">
                    <div class="d-flex justify-content-between">
                        <span>Maintenance:</span>
                        <a href="#maintenance-ledger" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($totalMaintenanceCost, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Food COGS (Sold):</span>
                        <a href="{{ route('tenant.hotel.food-orders.index') }}" class="text-dark fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($foodCogs ?? 0, 2) }}
                        </a>
                    </div>
                    <div class="d-flex justify-content-between text-danger">
                        <span>Food Spoilage / Waste:</span>
                        <a href="#spoilage-ledger" class="text-danger fw-bold text-decoration-none hover-link">
                            {{ $currency }} {{ number_format($foodSpoilageCost ?? 0, 2) }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Net Hotel Profit -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm hotel-report-card p-3 {{ $netHotelProfit >= 0 ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-dark' }} h-100">
                <div class="d-flex align-items-center mb-2">
                    <div class="rounded-3 {{ $netHotelProfit >= 0 ? 'bg-success' : 'bg-warning' }} text-white me-3 fs-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; min-width: 48px;">
                        <i class="bi bi-piggy-bank-fill"></i>
                    </div>
                    <div>
                        <div class="small text-uppercase fw-bold text-muted">{{ __('messages.net_hotel_profit') }} (P&L)</div>
                        <div class="fs-4 fw-extrabold {{ $netHotelProfit >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $currency }} {{ number_format($netHotelProfit, 2) }}
                        </div>
                    </div>
                </div>
                <div class="border-top pt-2 mt-auto d-flex justify-content-between small text-muted">
                    <span>{{ __('messages.profit_margin') }}: <strong>{{ $profitMargin }}%</strong></span>
                    <span>{{ __('messages.status') }}: <strong>{{ $netHotelProfit >= 0 ? 'Surplus' : 'Deficit' }}</strong></span>
                </div>
            </div>
        </div>

    </div>

    @if($reservations->isNotEmpty())
    <!-- Section 1: Detailed Reservation Revenue Ledger -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="reservation-ledger">
        <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-primary"></i> {{ __('messages.reservation_ledger') }}</h5>
            <span class="badge bg-primary rounded-pill px-3 py-2">{{ $totalReservationsCount }} {{ __('messages.reservations') }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>{{ __('messages.booking_number') }}</th>
                            <th>{{ __('messages.guest') }}</th>
                            <th>{{ __('messages.room') }}</th>
                            <th>{{ __('messages.check_in_date') }} / {{ __('messages.check_out_date') }}</th>
                            <th>{{ __('messages.total_amount') }}</th>
                            <th>{{ __('messages.paid_amount') }}</th>
                            <th>{{ __('messages.payment_status') }}</th>
                            <th class="pe-4">{{ __('messages.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reservations as $index => $res)
                        <tr>
                            <td class="ps-4 text-muted small fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                            <td>
                                <a href="{{ route('tenant.reservations-hotel.show', $res->id) }}" class="fw-bold text-primary text-decoration-none hover-link">
                                    #{{ $res->booking_number }}
                                </a>
                            </td>
                            <td>
                                @if($res->guest_id)
                                    <a href="{{ route('tenant.guests.show', $res->guest_id) }}" class="fw-bold text-dark text-decoration-none hover-link d-block">
                                        {{ $res->guest->full_name ?? 'N/A' }}
                                    </a>
                                @else
                                    <div class="fw-bold">{{ $res->guest->full_name ?? 'N/A' }}</div>
                                @endif
                                <small class="text-muted">{{ $res->guest->phone ?? '' }}</small>
                            </td>
                            <td>
                                @foreach($res->rooms as $r)
                                    <a href="{{ route('tenant.rooms.show', $r->id) }}" class="badge bg-secondary bg-opacity-10 text-body me-1 text-decoration-none hover-link">
                                        Room {{ $r->room_number }}
                                    </a>
                                @endforeach
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ \Carbon\Carbon::parse($res->check_in_date)->format('d M Y') }} - {{ \Carbon\Carbon::parse($res->check_out_date)->format('d M Y') }}</div>
                            </td>
                            <td><span class="fw-bold">{{ $currency }} {{ number_format($res->total_amount, 2) }}</span></td>
                            <td><span class="fw-bold text-success">{{ $currency }} {{ number_format($res->paid_amount, 2) }}</span></td>
                            <td>
                                @if($res->payment_status === 'paid')
                                    <span class="badge bg-success px-3 py-1 rounded-pill">{{ __('messages.paid') }}</span>
                                @elseif($res->payment_status === 'partially_paid')
                                    <span class="badge bg-warning text-dark px-3 py-1 rounded-pill">{{ __('messages.partially_paid') }}</span>
                                @else
                                    <span class="badge bg-danger px-3 py-1 rounded-pill">{{ __('messages.pending') }}</span>
                                @endif
                            </td>
                            <td class="pe-4">
                                @if($res->status === 'checked_in')
                                    <span class="badge bg-primary px-3 py-1 rounded-pill">{{ __('messages.checked_in') }}</span>
                                @elseif($res->status === 'confirmed')
                                    <span class="badge bg-success px-3 py-1 rounded-pill">{{ __('messages.confirmed_booking') }}</span>
                                @else
                                    <span class="badge bg-secondary px-3 py-1 rounded-pill">{{ ucfirst($res->status) }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No reservations found in selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @endif

    @if($folioItems->isNotEmpty())
    <!-- Section 2: Detailed Guest Folio Charges Ledger -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="folio-ledger">
        <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-wallet2 me-2 text-success"></i> Guest Folio Charges Ledger</h5>
            <span class="badge bg-success rounded-pill px-3 py-2">{{ $folioItems->count() }} {{ __('messages.transactions') ?? 'Transactions' }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Date / Time</th>
                            <th>Folio #</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Type</th>
                            <th class="pe-4">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($folioItems as $index => $item)
                        <tr>
                            <td class="ps-4 text-muted small fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                            <td><span class="small fw-semibold text-muted">{{ $item->created_at->format('d M Y, H:i') }}</span></td>
                            <td>
                                @if($item->guest_folio_id)
                                    <a href="{{ route('tenant.guest-folios.show', $item->guest_folio_id) }}" class="fw-bold text-success text-decoration-none hover-link">
                                        #{{ $item->folio->folio_number ?? 'N/A' }}
                                    </a>
                                @else
                                    <span class="fw-bold text-success">#{{ $item->folio->folio_number ?? 'N/A' }}</span>
                                @endif
                            </td>
                            <td>
                                @if(optional($item->folio)->guest_id)
                                    <a href="{{ route('tenant.guests.show', $item->folio->guest_id) }}" class="fw-bold text-dark text-decoration-none hover-link d-block">
                                        {{ $item->folio->guest->full_name ?? 'N/A' }}
                                    </a>
                                @else
                                    <div class="fw-bold">{{ $item->folio->guest->full_name ?? 'N/A' }}</div>
                                @endif
                            </td>
                            <td>
                                @if($item->room)
                                    <a href="{{ route('tenant.rooms.show', $item->room_id) }}" class="badge bg-secondary bg-opacity-10 text-body text-decoration-none hover-link">
                                        Room {{ $item->room->room_number }}
                                    </a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-info bg-opacity-10 text-info px-3 py-1 rounded-pill text-uppercase">
                                    {{ str_replace('_', ' ', $item->category) }}
                                </span>
                            </td>
                            <td>
                                <div class="small fw-semibold text-truncate" style="max-width: 250px;" title="{{ $item->description }}">
                                    {{ $item->description }}
                                </div>
                            </td>
                            <td>
                                @if($item->entry_type === 'charge')
                                    <span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 rounded-pill text-uppercase">Charge</span>
                                @elseif($item->entry_type === 'credit')
                                    <span class="badge bg-success bg-opacity-10 text-success px-2 py-1 rounded-pill text-uppercase">Credit</span>
                                @elseif($item->entry_type === 'discount')
                                    <span class="badge bg-warning bg-opacity-10 text-dark px-2 py-1 rounded-pill text-uppercase">Discount</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1 rounded-pill text-uppercase">{{ $item->entry_type }}</span>
                                @endif
                            </td>
                            <td class="pe-4 fw-bold {{ $item->entry_type === 'charge' ? 'text-dark' : 'text-success' }}">
                                {{ $currency }} {{ number_format($item->total_amount, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No Guest Folio transactions recorded in selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @endif

    @if($maintenanceRequests->isNotEmpty())
    <!-- Section 3: Detailed Maintenance Expense Ledger -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="maintenance-ledger">
        <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-tools me-2 text-danger"></i> {{ __('messages.maintenance_ledger') }}</h5>
            <span class="badge bg-danger rounded-pill px-3 py-2">{{ $totalMaintenanceCount }} {{ __('messages.total_issues') }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>{{ __('messages.location_room') }}</th>
                            <th>{{ __('messages.category') }}</th>
                            <th>{{ __('messages.priority') }}</th>
                            <th>{{ __('messages.problem_details') }}</th>
                            <th>{{ __('messages.assigned_tech') }}</th>
                            <th>{{ __('messages.cost') }}</th>
                            <th class="pe-4">{{ __('messages.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($maintenanceRequests as $index => $mt)
                        <tr>
                            <td class="ps-4 text-muted small fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                            <td>
                                @if($mt->room)
                                    <a href="{{ route('tenant.rooms.show', $mt->room_id) }}" class="fw-bold text-danger text-decoration-none hover-link">
                                        Room {{ $mt->room->room_number }}
                                    </a>
                                @else
                                    <a href="{{ route('tenant.maintenance.index') }}" class="fw-bold text-dark text-decoration-none hover-link">
                                        {{ $mt->area ?: 'Facility Area' }}
                                    </a>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-body px-3 py-1 rounded-pill">
                                    {{ __('messages.' . $mt->category, [], $mt->category) }}
                                </span>
                            </td>
                            <td>
                                @if($mt->priority === 'emergency' || $mt->priority === 'high')
                                    <span class="badge bg-danger px-2 py-1 rounded-pill">{{ strtoupper($mt->priority) }}</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1 rounded-pill">{{ strtoupper($mt->priority) }}</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('tenant.maintenance.edit', $mt->id) }}" class="small fw-semibold text-truncate text-dark text-decoration-none d-block hover-link" style="max-width: 250px;" title="{{ $mt->problem_description }}">
                                    {{ $mt->problem_description }}
                                </a>
                            </td>
                            <td>{{ $mt->assignedStaff->name ?? __('messages.unassigned') }}</td>
                            <td>
                                @php
                                    $act = (float) $mt->actual_cost;
                                    $est = (float) $mt->estimated_cost;
                                    $c = ($act > 0) ? $act : $est;
                                @endphp
                                <span class="fw-bold text-dark">{{ $currency }} {{ number_format($c, 2) }}</span>
                                @if($act > 0)
                                    <div class="small text-success fw-semibold" style="font-size: 0.72rem;">{{ __('messages.actual') }}</div>
                                @elseif($est > 0)
                                    <div class="small text-muted" style="font-size: 0.72rem;">{{ __('messages.estimated') }}</div>
                                @endif
                            </td>
                            <td class="pe-4">
                                @if($mt->status === 'resolved')
                                    <span class="badge bg-success px-3 py-1 rounded-pill">{{ __('messages.resolved') }}</span>
                                @elseif($mt->status === 'in_progress')
                                    <span class="badge bg-info px-3 py-1 rounded-pill">{{ __('messages.in_repair') }}</span>
                                @else
                                    <span class="badge bg-danger px-3 py-1 rounded-pill">{{ __('messages.pending_repair') }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No maintenance expenses recorded in selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @endif

    @if($ingredientUsages->isNotEmpty())
    <!-- Section 4: Detailed Kitchen Ingredients Usage & Raw Materials Cost Ledger -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="kitchen-ledger">
        <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-egg-fried me-2 text-warning"></i> Kitchen Ingredients & Raw Materials Usage Ledger</h5>
            <span class="badge bg-warning text-dark rounded-pill px-3 py-2">{{ $ingredientUsages->count() }} Ingredient Items Consumed</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Usage Date</th>
                            <th>Ingredient Name</th>
                            <th>Quantity Consumed</th>
                            <th>Unit Cost</th>
                            <th class="pe-4">Total Ingredient Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingredientUsages as $index => $usage)
                        <tr>
                            <td class="ps-4 text-muted small fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                            <td>
                                @if($usage->kitchen_production_batch_id)
                                    <a href="{{ route('tenant.hotel.production.show', $usage->kitchen_production_batch_id) }}" class="small fw-semibold text-primary text-decoration-none hover-link" title="View Batch Details">
                                        {{ $usage->created_at->format('d M Y, H:i') }} <i class="bi bi-box-arrow-up-right ms-1" style="font-size: 0.7rem;"></i>
                                    </a>
                                @else
                                    <span class="small fw-semibold text-muted">{{ $usage->created_at->format('d M Y, H:i') }}</span>
                                @endif
                            </td>
                            <td>
                                @if($usage->ingredient_product_id)
                                    <a href="{{ route('tenant.hotel.ingredients.fifo', $usage->ingredient_product_id) }}" class="fw-bold text-dark text-decoration-none hover-link">
                                        {{ $usage->ingredientProduct->name ?? 'N/A' }}
                                    </a>
                                @else
                                    <span class="fw-bold text-dark">{{ $usage->ingredientProduct->name ?? 'N/A' }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-body font-monospace fs-6">
                                    {{ number_format($usage->actual_qty, 2) }} {{ $usage->ingredientProduct->unit->short_name ?? $usage->ingredientProduct->unit->name ?? 'Units' }}
                                </span>
                            </td>
                            <td>
                                <span class="small text-muted">{{ $currency }} {{ number_format($usage->unit_cost_snapshot > 0 ? $usage->unit_cost_snapshot : ($usage->actual_qty > 0 ? $usage->total_cost / $usage->actual_qty : 0), 2) }}</span>
                            </td>
                            <td class="pe-4 fw-bold text-danger">
                                {{ $currency }} {{ number_format($usage->total_cost, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No raw kitchen ingredients consumption recorded in selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @endif

    @if($ingredientPurchases->isNotEmpty())
    <!-- Section 5: Detailed Raw Ingredient Purchases & Inventory Stock Acquisition Ledger -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="purchases-ledger">
        <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-cart-check me-2 text-info"></i> Raw Ingredient Purchases & Stock Acquisition Ledger</h5>
            <div class="d-flex gap-2 align-items-center">
                <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle rounded-pill px-3 py-2">
                    Store Stock Valuation: <strong>{{ $currency }} {{ number_format($totalInventoryValuation ?? 0, 2) }}</strong>
                </span>
                <span class="badge bg-info rounded-pill px-3 py-2">{{ $ingredientPurchases->count() }} Purchase Transactions</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Purchase Date</th>
                            <th>Purchase #</th>
                            <th>Supplier</th>
                            <th>Ingredient Name</th>
                            <th>Qty Purchased</th>
                            <th>Unit Cost</th>
                            <th class="pe-4">Total Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ingredientPurchases as $index => $pItem)
                        <tr>
                            <td class="ps-4 text-muted small fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                            <td><span class="small fw-semibold text-muted">{{ $pItem->created_at->format('d M Y, H:i') }}</span></td>
                            <td>
                                @if($pItem->purchase)
                                    <span class="fw-bold text-info">#{{ $pItem->purchase->purchase_no ?? 'N/A' }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $pItem->purchase->supplier->name ?? 'N/A' }}</span>
                            </td>
                            <td>
                                @if($pItem->product_id)
                                    <a href="{{ route('tenant.hotel.ingredients.fifo', $pItem->product_id) }}" class="fw-bold text-dark text-decoration-none hover-link">
                                        {{ $pItem->product->name ?? 'N/A' }}
                                    </a>
                                @else
                                    <span class="fw-bold text-dark">{{ $pItem->product->name ?? 'N/A' }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-body font-monospace fs-6">
                                    {{ number_format($pItem->quantity, 2) }} {{ $pItem->product->unit->short_name ?? $pItem->product->unit->name ?? 'Units' }}
                                </span>
                            </td>
                            <td>
                                <span class="small text-muted">{{ $currency }} {{ number_format($pItem->unit_price, 2) }}</span>
                            </td>
                            <td class="pe-4 fw-bold text-dark">
                                {{ $currency }} {{ number_format($pItem->subtotal, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No raw ingredient purchases recorded in selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @endif

    @if($spoilageWastes->isNotEmpty())
    <!-- Section 6: Detailed Food Spoilage & Waste Write-off Ledger -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4" id="spoilage-ledger">
        <div class="card-header bg-transparent border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-trash3 me-2 text-danger"></i> Food Spoilage & Waste Write-off Ledger</h5>
            <span class="badge bg-danger rounded-pill px-3 py-2">{{ $spoilageWastes->count() }} Spoilage Incidents ({{ $currency }} {{ number_format($foodSpoilageCost ?? 0, 2) }})</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle table-custom mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Recorded Date</th>
                            <th>Batch #</th>
                            <th>Food Item</th>
                            <th>Quantity Wasted</th>
                            <th>Unit Cost</th>
                            <th>Total Spoilage Cost</th>
                            <th>Reason</th>
                            <th class="pe-4">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($spoilageWastes as $index => $wItem)
                        <tr>
                            <td class="ps-4 text-muted small fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                            <td><span class="small fw-semibold text-muted">{{ $wItem->recorded_at->format('d M Y, H:i') }}</span></td>
                            <td>
                                @if($wItem->kitchen_production_batch_id)
                                    <a href="{{ route('tenant.hotel.production.show', $wItem->kitchen_production_batch_id) }}" class="fw-bold text-primary text-decoration-none hover-link">
                                        #{{ $wItem->batch->batch_no ?? 'N/A' }}
                                    </a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td><span class="fw-bold text-dark">{{ $wItem->product->name ?? 'N/A' }}</span></td>
                            <td>
                                <span class="badge bg-danger bg-opacity-10 text-danger font-monospace fs-6">
                                    {{ number_format($wItem->quantity, 2) }} {{ $wItem->product->unit->short_name ?? $wItem->product->unit->name ?? 'Units' }}
                                </span>
                            </td>
                            <td><span class="small text-muted">{{ $currency }} {{ number_format($wItem->unit_cost, 2) }}</span></td>
                            <td><span class="fw-bold text-danger">{{ $currency }} {{ number_format($wItem->total_cost, 2) }}</span></td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-body px-2 py-1 rounded-pill text-uppercase">
                                    {{ str_replace('_', ' ', $wItem->reason) }}
                                </span>
                            </td>
                            <td class="pe-4 small text-muted">{{ $wItem->user->name ?? 'System' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No food spoilage or waste write-offs recorded in selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @endif

</div>

<script>
function toggleCustomDates(value) {
    const fields = document.querySelectorAll('.custom-date-fields');
    fields.forEach(field => {
        if (value === 'custom') {
            field.classList.remove('d-none');
        } else {
            field.classList.add('d-none');
        }
    });
}
</script>
@endsection
