@extends('layouts.business')

@section('title', __('Purchase Report') . ' | ' . config('app.name', 'StockFlowKP'))

@section('content')
<style>
    .report-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .stat-badge-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }
    .badge-status-paid { background-color: #dcfce7; color: #15803d; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-partial { background-color: #fef3c7; color: #b45309; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-unpaid { background-color: #fee2e2; color: #ef3340; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }
    .badge-status-received { background-color: #edf4ff; color: #1264f4; font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 11px; }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .report-card,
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
    html[data-bs-theme="dark"] .table tfoot tr td { background-color: #0e172e !important; border-top-color: #1e293b !important; }
    html[data-bs-theme="dark"] .bg-light { background-color: #0e172e !important; }
    html[data-bs-theme="dark"] .form-control, html[data-bs-theme="dark"] .form-select { background-color: #0e172e !important; border-color: #1e293b !important; color: #ffffff !important; }
</style>

@php
    $currency = business_setting('currency', 'Tsh');
@endphp

<div class="container-fluid px-3 px-lg-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
           <h3 class="fw-extrabold text-dark mb-1" style="letter-spacing: -0.5px;">{{ __('Purchase Report') }}</h3>
           <p class="text-muted small mb-0">{{ __('List of supplier purchases, payments, and outstanding balances.') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold bg-white" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> {{ __('Print Report') }}
            </button>
        </div>
    </div>

    <!-- 1. SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <!-- Total Purchases -->
        <div class="col-6 col-lg-3">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #edf4ff; color: #1264f4;">
                    <i class="bi bi-cart-plus-fill"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('Total Purchases') }}</span>
                    <h4 class="mb-0 fw-extrabold text-dark">{{ $currency }} {{ number_format($summary['total_purchases'], 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('Total purchase cost') }}</small>
                </div>
            </div>
        </div>

        <!-- Paid Amount -->
        <div class="col-6 col-lg-3">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #e8faf5; color: #08a66c;">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('Amount Paid') }}</span>
                    <h4 class="mb-0 fw-extrabold text-success">{{ $currency }} {{ number_format($summary['paid_amount'], 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('Paid to suppliers') }}</small>
                </div>
            </div>
        </div>

        <!-- Outstanding Balance -->
        <div class="col-6 col-lg-3">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #fef2f2; color: #ef3340;">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('Outstanding Due') }}</span>
                    <h4 class="mb-0 fw-extrabold text-danger">{{ $currency }} {{ number_format($summary['due_amount'], 2) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('Supplier balance due') }}</small>
                </div>
            </div>
        </div>

        <!-- Total Records -->
        <div class="col-6 col-lg-3">
            <div class="report-card p-3 d-flex align-items-center gap-3">
                <div class="stat-badge-icon" style="background-color: #faf5ff; color: #6b21a8;">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
                <div>
                    <span class="text-muted d-block text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 0.5px;">{{ __('Total Orders') }}</span>
                    <h4 class="mb-0 fw-extrabold text-dark">{{ number_format($summary['count']) }}</h4>
                    <small class="text-muted" style="font-size: 11px;">{{ __('Purchase transactions') }}</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. REPORT FILTERS BAR -->
    <div class="filter-card p-3 p-lg-4 mb-4">
        <form method="GET" action="{{ route('tenant.reports.purchases') }}" id="purchasesFilterForm">
            <div class="row g-3 align-items-end">
                <!-- Search Input -->
                <div class="col-md-3">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-search me-1 text-primary"></i> {{ __('Search') }}</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Purchase #, supplier...') }}" value="{{ $filters['search'] ?? '' }}">
                </div>

                <!-- Date Range Select -->
                <div class="col-md-3 col-lg-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-calendar3 me-1 text-primary"></i> {{ __('Date Period') }}</label>
                    <select name="date_range" id="date_range_select" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                        <option value="today" {{ ($filters['date_range'] ?? '') == 'today' ? 'selected' : '' }}>{{ __('Today') }}</option>
                        <option value="yesterday" {{ ($filters['date_range'] ?? '') == 'yesterday' ? 'selected' : '' }}>{{ __('Yesterday') }}</option>
                        <option value="this_week" {{ ($filters['date_range'] ?? '') == 'this_week' ? 'selected' : '' }}>{{ __('This Week') }}</option>
                        <option value="this_month" {{ ($filters['date_range'] ?? 'this_month') == 'this_month' ? 'selected' : '' }}>{{ __('This Month') }}</option>
                        <option value="last_month" {{ ($filters['date_range'] ?? '') == 'last_month' ? 'selected' : '' }}>{{ __('Last Month') }}</option>
                        <option value="custom" {{ ($filters['date_range'] ?? '') == 'custom' ? 'selected' : '' }}>{{ __('Custom Range') }}</option>
                    </select>
                </div>

                <!-- Custom Dates -->
                <div class="col-md-2 custom-date-group {{ ($filters['date_range'] ?? '') == 'custom' ? '' : 'd-none' }}">
                    <label class="form-label fw-bold text-dark small mb-1">{{ __('From Date') }}</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $filters['from_date'] ?? '' }}">
                </div>
                <div class="col-md-2 custom-date-group {{ ($filters['date_range'] ?? '') == 'custom' ? '' : 'd-none' }}">
                    <label class="form-label fw-bold text-dark small mb-1">{{ __('To Date') }}</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $filters['to_date'] ?? '' }}">
                </div>

                <!-- Supplier Filter -->
                <div class="col-md-3 col-lg-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-truck me-1 text-primary"></i> {{ __('Supplier') }}</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">{{ __('All Suppliers') }}</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ ($filters['supplier_id'] ?? '') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Branch Filter -->
                <div class="col-md-3 col-lg-2">
                    <label class="form-label fw-bold text-dark small mb-1"><i class="bi bi-geo-alt me-1 text-primary"></i> {{ __('Branch') }}</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">{{ __('All Branches') }}</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                        <i class="bi bi-funnel me-1"></i> {{ __('Filter') }}
                    </button>
                    <a href="{{ route('tenant.reports.purchases') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="{{ __('Reset Filters') }}">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- 3. PURCHASES TRANSACTIONS TABLE -->
    <div class="report-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-list-columns-reverse text-primary"></i> {{ __('Purchase Transactions') }}
            </h5>
            <small class="text-muted">{{ __('Showing') }} {{ $purchases->firstItem() ?? 0 }} {{ __('to') }} {{ $purchases->lastItem() ?? 0 }} {{ __('of') }} {{ $purchases->total() }} {{ __('purchases') }}</small>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="width: 40px;" class="text-center">#</th>
                        <th>{{ __('Purchase #') }}</th>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Supplier') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-center">{{ __('Items') }}</th>
                        <th class="text-end">{{ __('Subtotal') }}</th>
                        <th class="text-end">{{ __('Discount') }}</th>
                        <th class="text-end">{{ __('Tax') }}</th>
                        <th class="text-end">{{ __('Total Amount') }}</th>
                        <th class="text-end">{{ __('Paid Amount') }}</th>
                        <th class="text-end">{{ __('Outstanding') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                        <th class="text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        @php
                            $total = (float) $purchase->total;
                            $paid = (float) $purchase->paid_amount;
                            $due = (float) $purchase->due_amount;
                            $itemsCount = $purchase->items->count();
                        @endphp
                        <tr>
                            <td class="text-center fw-bold text-muted small">
                                {{ ($purchases->currentPage() - 1) * $purchases->perPage() + $loop->iteration }}
                            </td>
                            <td class="fw-bold text-primary">#{{ $purchase->purchase_no }}</td>
                            <td class="text-secondary small">{{ $purchase->purchase_date ? $purchase->purchase_date->format('d M Y') : 'N/A' }}</td>
                            <td class="fw-semibold text-dark">{{ $purchase->supplier->name ?? __('Walk-in Supplier') }}</td>
                            <td class="text-secondary small">{{ $purchase->branch->name ?? __('Main') }}</td>
                            <td class="text-center fw-bold text-dark">{{ number_format($itemsCount) }}</td>
                            <td class="text-end fw-semibold">{{ number_format($purchase->subtotal, 2) }}</td>
                            <td class="text-end text-muted">{{ number_format($purchase->discount, 2) }}</td>
                            <td class="text-end text-muted">{{ number_format($purchase->tax, 2) }}</td>
                            <td class="text-end fw-bold text-dark">{{ number_format($total, 2) }}</td>
                            <td class="text-end fw-bold text-success">{{ number_format($paid, 2) }}</td>
                            <td class="text-end fw-bold text-danger">{{ number_format($due, 2) }}</td>
                            <td class="text-center">
                                @if($due == 0)
                                    <span class="badge-status-paid">{{ __('Paid') }}</span>
                                @elseif($paid > 0)
                                    <span class="badge-status-partial">{{ __('Partial') }}</span>
                                @else
                                    <span class="badge-status-unpaid">{{ __('Unpaid') }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="btn btn-sm btn-outline-primary rounded-circle" title="{{ __('View Purchase Details') }}" style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="text-center py-4 text-muted">{{ __('No purchase transactions found for the selected criteria.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <!-- BOTTOM TOTALS ROW -->
                <tfoot class="bg-light fw-bold text-dark">
                    <tr>
                        <td colspan="6" class="text-end text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('Filtered Period Totals:') }}</td>
                        <td class="text-end text-dark">{{ number_format($summary['total_purchases'], 2) }}</td>
                        <td class="text-end text-muted">-</td>
                        <td class="text-end text-muted">-</td>
                        <td class="text-end text-primary">{{ number_format($summary['total_purchases'], 2) }}</td>
                        <td class="text-end text-success">{{ number_format($summary['paid_amount'], 2) }}</td>
                        <td class="text-end text-danger">{{ number_format($summary['due_amount'], 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-3 d-flex justify-content-end">
            {{ $purchases->links() }}
        </div>
    </div>
</div>

<script>
    function toggleCustomDates(val) {
        const groups = document.querySelectorAll('.custom-date-group');
        groups.forEach(el => {
            if (val === 'custom') {
                el.classList.remove('d-none');
            } else {
                el.classList.add('d-none');
            }
        });
    }
</script>
@endsection