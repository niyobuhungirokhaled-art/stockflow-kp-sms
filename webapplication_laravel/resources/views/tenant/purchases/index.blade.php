@extends('layouts.business')

@section('title', __('messages.purchases'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<style>
    /* Styling to make Select2 look beautiful inside our modal dialog */
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        min-height: 40px !important;
        display: flex !important;
        align-items: center !important;
        background-color: #f8fafc !important;
        font-size: 0.88rem !important;
        color: #1e293b !important;
    }
    .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #ffffff !important;
        border-color: var(--purchase-primary) !important;
        box-shadow: 0 0 0 4px rgba(18, 100, 244, 0.12) !important;
    }
    .select2-dropdown {
        border-radius: 8px !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1) !important;
        z-index: 9999 !important; /* Make sure it shows above modal layers */
    }
    .input-group > .select2-container--bootstrap-5 {
        flex: 1 1 auto !important;
        width: 1% !important;
    }
    .input-group > .select2-container--bootstrap-5 .select2-selection {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
    }
</style>
@endpush

@section('content')
<style>
    :root {
        --purchase-primary: #1264f4;
        --purchase-success: #08a66c;
        --purchase-warning: #fd7e14;
        --purchase-danger: #ef3340;
        --purchase-text-dark: #101828;
        --purchase-text-muted: #64748b;
        --purchase-border-color: #e2e8f0;
    }

    /* Premium Backdrop & Full Width Dialog */
    .modal-backdrop.show {
        backdrop-filter: blur(8px) saturate(180%);
        background-color: rgba(15, 23, 42, 0.40) !important;
    }

    .modal-full-width {
        max-width: 95% !important;
        width: 95% !important;
    }
    
    @media (max-width: 1200px) {
        .modal-full-width {
            max-width: 98% !important;
            width: 98% !important;
        }
    }

    /* Modal Styling Improvements */
    .modal-content {
        border-radius: 16px !important;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25) !important;
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        background: #ffffff;
    }

    .modal-card {
        border: 1px solid var(--purchase-border-color);
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        background: #ffffff;
        transition: all 0.3s ease;
    }
    
    .modal-card:hover {
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        border-color: #cbd5e1;
    }

    .modal-content .form-control, 
    .modal-content .form-select {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.6rem 0.80rem;
        background-color: #f8fafc;
        color: #1e293b;
        font-size: 0.88rem;
        transition: all 0.2s ease-in-out;
    }

    .modal-content .form-control:focus, 
    .modal-content .form-select:focus {
        background-color: #ffffff;
        border-color: var(--purchase-primary) !important;
        box-shadow: 0 0 0 4px rgba(18, 100, 244, 0.12) !important;
    }

    .modal-content .input-group-text {
        border: 1px solid #cbd5e1;
        background-color: #f1f5f9;
        color: #64748b;
        font-size: 0.88rem;
        border-radius: 8px;
    }

    .qty-input-group {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #f8fafc;
        transition: all 0.2s;
    }
    
    .qty-input-group:focus-within {
        border-color: var(--purchase-primary);
        box-shadow: 0 0 0 4px rgba(18, 100, 244, 0.12);
    }

    .purchase-list-card {
        background: #ffffff;
        border: 1px solid var(--purchase-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .purchase-list-card.allow-dropdown-overflow {
        overflow: visible;
    }

    .purchase-list-card.allow-dropdown-overflow .table-responsive {
        overflow: visible;
    }

    .purchase-list-card .dropdown-menu {
        z-index: 1060;
    }

    @media (max-width: 991.98px) {
        .purchase-list-card.allow-dropdown-overflow .table-responsive {
            overflow-x: auto;
            overflow-y: visible;
        }
    }

    .badge-status-paid {
        background-color: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-status-partial {
        background-color: #fef3c7;
        color: #b45309;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-status-due {
        background-color: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    /* Modal Form Styling */
    .modal-card {
        background: #ffffff;
        border: 1px solid var(--purchase-border-color);
        border-radius: 12px;
        overflow: hidden;
    }
    
    .modal-card-header {
        padding: 16px 20px;
        background: #ffffff;
        border-bottom: 1px solid var(--purchase-border-color);
    }

    .modal-card-body {
        padding: 20px;
    }

    .qty-input-group {
        display: flex;
        align-items: center;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        max-width: 110px;
    }

    .qty-btn {
        border: none;
        background: transparent;
        color: #64748b;
        padding: 6px 10px;
        font-weight: bold;
        cursor: pointer;
        transition: background 0.15s;
    }

    .qty-btn:hover {
        background: #e2e8f0;
    }

    .qty-val {
        border: none;
        background: transparent;
        width: 38px;
        text-align: center;
        font-weight: 700;
        color: #1e293b;
        outline: none;
    }

    .qty-val::-webkit-outer-spin-button,
    .qty-val::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
</style>

@php
    $isEnterpriseFinance = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user());
@endphp

@foreach(($purchaseCorrectionAlerts ?? collect()) as $correctionAlert)
    @php
        $correction = $correctionAlert->data;
    @endphp
    <div class="alert alert-warning d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3" role="alert">
        <div>
            <h6 class="fw-bold mb-1"><i class="bi bi-arrow-return-left me-1"></i>{{ __('accounting.purchase_correction_title') }} — {{ $correction['purchase_no'] }}</h6>
            <p class="mb-1">{{ __('accounting.purchase_correction_message', ['no' => $correction['purchase_no'], 'name' => $correction['requested_by']]) }}</p>
            <p class="mb-0"><strong>{{ __('accounting.purchase_correction_reason') }}:</strong> {{ $correction['reason'] }}</p>
        </div>
        <a href="{{ route('tenant.purchases.edit', $correction['purchase_id']) }}" class="btn btn-warning btn-sm fw-semibold">
            <i class="bi bi-pencil-square me-1"></i>{{ __('accounting.purchase_correction_edit') }}
        </a>
    </div>
@endforeach

@unless($isEnterpriseFinance)
@if(($supplierDebtTotals['purchases_count'] ?? 0) > 0)
<div class="alert alert-warning border-0 shadow-sm d-flex align-items-center justify-content-between p-3 rounded-3 mb-4" style="background-color: #fffbeb; border: 1px solid #fef3c7 !important;">
    <div class="d-flex align-items-center gap-3">
        <div class="bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background-color: #d97706 !important;">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        </div>
        <div>
            <h6 class="fw-bold mb-0 text-dark">{{ __('messages.supplier_debts') ?? 'Supplier Debts' }}</h6>
            <p class="text-muted small mb-0">
                {{ __('messages.you_owe_suppliers_summary') ?? 'You owe suppliers' }}
                <strong>{{ number_format($supplierDebtTotals['total_due'] ?? 0, 2) }} {{ business_setting('currency', 'TZS') }}</strong>
                {{ __('messages.across_purchases') ?? 'across' }}
                <strong>{{ number_format($supplierDebtTotals['purchases_count'] ?? 0) }}</strong>
                {{ __('messages.purchases') }}.
            </p>
        </div>
    </div>
    <a href="{{ route('tenant.purchases.index', array_merge(request()->query(), ['status' => 'due'])) }}" class="btn btn-warning btn-sm fw-bold px-3 py-1.5 rounded-pill text-dark" style="background-color: #fbbf24; border: none;">
        {{ __('messages.view_due_purchases') ?? 'View Due Purchases' }}
    </a>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="purchase-list-card p-3 h-100">
            <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: .04em;">{{ __('messages.total_supplier_debt') ?? 'Total Supplier Debt' }}</span>
            <h4 class="fw-extrabold text-danger mb-0">{{ number_format($supplierDebtTotals['total_due'] ?? 0, 2) }}</h4>
            <small class="text-muted">{{ business_setting('currency', 'TZS') }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="purchase-list-card p-3 h-100">
            <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: .04em;">{{ __('messages.suppliers_owed') ?? 'Suppliers Owed' }}</span>
            <h4 class="fw-extrabold text-dark mb-0">{{ number_format($supplierDebtTotals['suppliers_count'] ?? 0) }}</h4>
            <small class="text-muted">{{ __('messages.suppliers') ?? 'Suppliers' }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="purchase-list-card p-3 h-100">
            <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: .04em;">{{ __('messages.due_purchases') ?? 'Due Purchases' }}</span>
            <h4 class="fw-extrabold text-dark mb-0">{{ number_format($supplierDebtTotals['purchases_count'] ?? 0) }}</h4>
            <small class="text-muted">{{ __('messages.pending_balances') ?? 'Pending balances' }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="purchase-list-card p-3 h-100">
            <span class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: .04em;">{{ __('messages.overdue') ?? 'Overdue' }}</span>
            <h4 class="fw-extrabold text-warning mb-0">{{ number_format($supplierDebtTotals['overdue_count'] ?? 0) }}</h4>
            <small class="text-muted">{{ __('messages.need_attention') ?? 'Need attention' }}</small>
        </div>
    </div>
</div>

@if(($supplierDebts ?? collect())->count() > 0)
<div class="purchase-list-card mb-4">
    <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1 text-dark">{{ __('messages.supplier_debt_breakdown') ?? 'Supplier Debt Breakdown' }}</h5>
            <small class="text-muted">{{ __('messages.supplier_debt_breakdown_desc') ?? 'Suppliers with pending purchase balances.' }}</small>
        </div>
        <a href="{{ route('tenant.purchases.index', array_merge(request()->query(), ['status' => 'due'])) }}" class="btn btn-outline-warning btn-sm rounded-pill fw-bold px-3">
            <i class="bi bi-filter-circle me-1"></i> {{ __('messages.show_only_due') ?? 'Show Only Due' }}
        </a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3">{{ __('messages.supplier') }}</th>
                    <th class="py-3 text-end">{{ __('messages.purchases') }}</th>
                    <th class="py-3 text-end">{{ __('messages.total') }}</th>
                    <th class="py-3 text-end">{{ __('messages.paid') }}</th>
                    <th class="py-3 text-end">{{ __('messages.balance_due') }}</th>
                    <th class="py-3 text-center">{{ __('messages.oldest_due_date') ?? 'Oldest Due Date' }}</th>
                    <th class="py-3 text-center">{{ __('messages.overdue') ?? 'Overdue' }}</th>
                    <th class="py-3 text-end pe-4">{{ __('messages.action') ?? 'Action' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($supplierDebts as $debt)
                    <tr>
                        <td class="ps-4">
                            <span class="fw-bold text-dark">{{ $debt->supplier->name ?? __('messages.unknown_supplier') ?? 'Unknown Supplier' }}</span>
                            @if($debt->supplier?->phone)
                                <small class="text-muted d-block">{{ $debt->supplier->phone }}</small>
                            @endif
                        </td>
                        <td class="text-end fw-bold">{{ number_format($debt->purchases_count) }}</td>
                        <td class="text-end">{{ number_format($debt->total_purchases, 2) }}</td>
                        <td class="text-end text-success">{{ number_format($debt->total_paid, 2) }}</td>
                        <td class="text-end fw-bold text-danger">{{ number_format($debt->total_due, 2) }}</td>
                        <td class="text-center">
                            {{ $debt->oldest_due_date ? \Carbon\Carbon::parse($debt->oldest_due_date)->format('d M Y') : '-' }}
                        </td>
                        <td class="text-center">
                            @if((int) $debt->overdue_count > 0)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ number_format($debt->overdue_count) }}</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">0</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            @if($debt->next_due_purchase_id)
                                <a href="{{ $isEnterpriseFinance ? route('tenant.accounting.payables.index', ['purchase_id' => $debt->next_due_purchase_id]) : route('tenant.purchases.payments.create', $debt->next_due_purchase_id) }}"
                                   class="btn btn-sm {{ $isEnterpriseFinance ? 'btn-primary' : 'btn-success' }} rounded-pill fw-bold px-3">
                                    <i class="bi {{ $isEnterpriseFinance ? 'bi-bank2' : 'bi-cash-coin' }} me-1"></i>
                                    {{ $isEnterpriseFinance ? __('accounting.payables_pay_via_finance') : (__('messages.make_payment') ?? 'Make Payment') }}
                                </a>
                                <small class="text-muted d-block mt-1">
                                    {{ $debt->next_due_purchase_no }} · {{ number_format((float) $debt->next_due_amount, 2) }}
                                </small>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endunless

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.purchases') }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.manage_purchase_records') }}</p>
        </div>

        <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
            <form action="{{ route('tenant.purchases.index') }}" method="GET" class="d-flex align-items-center gap-3">
                @if($branches->count() > 1)
                <div class="d-flex align-items-center gap-2">
                    <label class="small fw-bold text-muted text-uppercase mb-0 text-nowrap">{{ __('messages.branch') }}:</label>
                    <select name="branch_id" class="form-select form-select-sm border-0 bg-light rounded-pill px-3" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all') }}</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id || session('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="d-flex align-items-center gap-2">
                    <label class="small fw-bold text-muted text-uppercase mb-0 text-nowrap">{{ __('messages.status') }}:</label>
                    <select name="status" class="form-select form-select-sm border-0 bg-light-subtle rounded-pill px-3 fw-semibold text-secondary" onchange="this.form.submit()" style="font-size: 0.82rem; height: 32px; min-width: 130px; border: 1px solid #e2e8f0 !important;">
                        <option value="">{{ __('messages.all_statuses') }}</option>
                        <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>{{ __('messages.paid') }}</option>
                        <option value="partial" {{ request('status') == 'partial' ? 'selected' : '' }}>{{ __('messages.partial') }}</option>
                        <option value="due" {{ request('status') == 'due' ? 'selected' : '' }}>{{ __('messages.due_unpaid') }}</option>
                    </select>
                </div>
            </form>

            @if(auth()->user()?->isBusinessOwner())
            <button type="button" class="btn btn-danger d-flex align-items-center gap-2 px-4 py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#deleteAllPurchasesModal" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-trash3"></i> Delete All
            </button>
            @endif

            <a href="{{ route('tenant.purchases.usage-guide.pdf') }}" class="btn btn-outline-secondary">
                <i class="bi bi-file-earmark-pdf"></i> {{ __('purchase_guide.download') }}
            </a>

            <a href="{{ route('tenant.purchases.batch-prices.index', ['branch_id' => request('branch_id', session('branch_id'))]) }}" class="btn btn-outline-primary">
                <i class="bi bi-tags"></i> {{ __('batch_prices.title') }}
            </a>

            <a href="{{ route('tenant.purchases.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
                <i class="bi bi-plus-lg"></i> {{ __('messages.new_purchase') }}
            </a>
        </div>
    </div>
</div>

<div class="purchase-list-card allow-dropdown-overflow">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3">{{ __('messages.purchase_no') }}</th>
                    <th class="py-3">{{ __('messages.date') }}</th>
                    <th class="py-3">{{ __('messages.supplier') }}</th>
                    @if($branches->count() > 1)
                    <th class="py-3">{{ __('messages.branch') }}</th>
                    @endif
                    <th class="py-3">{{ __('messages.products') }}</th>
                    <th class="py-3 text-end">{{ __('messages.total') }}</th>
                    <th class="py-3 text-end">{{ __('messages.balance_due') }}</th>
                    <th class="py-3 text-end">{{ __('messages.expected_profit') }}</th>
                    <th class="py-3 text-center">{{ __('messages.status') }}</th>
                    <th class="py-3 text-center">{{ __('messages.stock_status') }}</th>
                    <th class="text-end pe-4 py-3">{{ __('messages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $purchase)
                <tr>
                    <td class="ps-4 fw-bold text-primary">{{ $purchase->purchase_no }}</td>
                    <td>{{ $purchase->purchase_date->format('d M Y') }}</td>
                    <td>{{ $purchase->supplier->name ?? '-' }}</td>
                    @if($branches->count() > 1)
                    <td>{{ $purchase->branch->name }}</td>
                    @endif
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($purchase->items->take(2) as $item)
                            <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 11px; font-weight: 500;">
                                {{ Str::limit($item->product->name, 15) }} ({{ $item->quantity }})
                            </span>
                            @endforeach
                            @if($purchase->items->count() > 2)
                            <span class="text-muted small" style="font-size: 11px;">+{{ $purchase->items->count() - 2 }} extra</span>
                            @endif
                        </div>
                    </td>
                    <td class="fw-bold text-end">{{ number_format($purchase->total, 2) }}</td>
                    <td class="text-end">
                        @if((float) $purchase->due_amount > 0)
                            <a href="{{ $isEnterpriseFinance ? route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id]) : route('tenant.purchases.payments.create', $purchase->id) }}" class="fw-bold text-danger text-decoration-none">
                                {{ number_format($purchase->due_amount, 2) }}
                                <i class="bi bi-box-arrow-up-right ms-1 small opacity-50"></i>
                            </a>
                        @else
                            <span class="fw-bold text-success">0.00</span>
                        @endif
                    </td>
                    <td class="fw-bold text-end">
                        @php
                            $expectedSellingTotal = $purchase->items->sum(function($item) {
                                return ($item->product->sell_price ?? 0) * $item->quantity;
                            });
                            $expectedProfit = $expectedSellingTotal - $purchase->total;
                        @endphp
                        <span class="{{ $expectedProfit >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ number_format($expectedProfit, 2) }}
                        </span>
                    </td>
                    <td class="text-center">
                        @if($purchase->store_status === 'draft')
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 11px;">Draft</span>
                        @else
                            @if($purchase->status == 'paid')
                                <span class="badge-status-paid">Paid</span>
                            @elseif($purchase->status == 'partial')
                                <span class="badge-status-partial">Partial</span>
                            @else
                                <span class="badge-status-due">Due</span>
                            @endif
                        @endif
                    </td>
                    <td>
                        @if($purchase->store_status === 'draft')
                        <div class="d-flex justify-content-center">
                            <span class="text-muted small" style="font-size: 11px;"><i class="bi bi-dash"></i></span>
                        </div>
                        @else
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <div class="progress flex-grow-1" style="height: 6px; min-width: 60px; border-radius: 3px;">
                                <div class="progress-bar bg-{{ $purchase->batch_stock_status == 'sold_out' ? 'danger' : ($purchase->batch_stock_status == 'partial_stock' ? 'warning' : 'success') }}"
                                    role="progressbar"
                                    style="width: {{ $purchase->remaining_percentage }}%"
                                    aria-valuenow="{{ $purchase->remaining_percentage }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100">
                                </div>
                            </div>
                            <span class="badge bg-{{ $purchase->batch_stock_status == 'sold_out' ? 'danger-subtle text-danger' : ($purchase->batch_stock_status == 'partial_stock' ? 'warning-subtle text-warning' : 'success-subtle text-success') }} rounded-pill px-2.5 py-1 text-capitalize fw-semibold" style="font-size: 11px;">
                                {{ $purchase->batch_stock_status == 'sold_out' ? 'Sold Out' : ($purchase->batch_stock_status == 'partial_stock' ? 'Partial' : 'In Stock') }}
                            </span>
                        </div>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                Actions
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.purchases.show', $purchase->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-eye me-2 text-primary"></i> View
                                    </a>
                                </li>
                                @if($purchase->store_status === 'draft')
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-primary" href="{{ route('tenant.purchases.edit', $purchase->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-pencil-square me-2"></i> Edit Proposal
                                    </a>
                                </li>
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                                <li>
                                    <form action="{{ route('tenant.purchases.activate', $purchase->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to convert this proposal to final and move items to inventory?');">
                                        @csrf
                                        <button type="submit" class="dropdown-item py-2 fw-semibold text-success" style="font-size: 0.88rem;">
                                            <i class="bi bi-check-circle me-2"></i> Convert to Final
                                        </button>
                                    </form>
                                </li>
                                @endif
                                @endif
                                @if($purchase->store_status === 'active' && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases(auth()->user()))
                                <li><a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.purchases.edit', $purchase) }}"><i class="bi bi-pencil-square me-2"></i>{{ (auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases')) && (!$isEnterpriseFinance || app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManagePayables(auth()->user())) ? 'Edit Supplier / Discount' : 'Edit Supplier' }}</a></li>
                                @endif
                                @if($purchase->due_amount > 0)
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ $isEnterpriseFinance ? route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id]) : route('tenant.purchases.payments.create', $purchase->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi {{ $isEnterpriseFinance ? 'bi-bank2 text-primary' : 'bi-wallet2 text-success' }} me-2"></i> {{ $isEnterpriseFinance ? __('accounting.payables_pay_via_finance') : 'Record Payment' }}
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.purchases.pdf', $purchase->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-download me-2 text-danger"></i> Download PDF
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form action="{{ route('tenant.purchases.destroy', $purchase->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this purchase? This action cannot be undone!');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item py-2 fw-semibold text-danger" style="font-size: 0.88rem;">
                                            <i class="bi bi-trash me-2"></i> Delete Purchase
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $branches->count() > 1 ? 10 : 9 }}" class="text-center text-muted py-5 small">
                        <i class="bi bi-bag-x fs-1 opacity-25 d-block mb-3"></i>
                        {{ __('messages.no_purchases_records_found') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-light fw-bold">
                <tr>
                    <td colspan="{{ $branches->count() > 1 ? 5 : 4 }}" class="ps-4 py-3">{{ __('messages.total') }}</td>
                    <td class="py-3 fw-bold text-primary">
                        {{ number_format($totalPurchaseAmount, 2) }} {{ business_setting('currency', 'TZS') }}
                    </td>
                    <td class="py-3 fw-bold text-danger text-end">
                        {{ number_format($purchases->sum('due_amount'), 2) }}
                    </td>
                    <td colspan="4"></td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if($purchases->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $purchases->firstItem() }} to {{ $purchases->lastItem() }} of {{ $purchases->total() }} results
        </div>
        <div>
            {{ $purchases->links() }}
        </div>
    </div>
    @endif
</div>

@if(auth()->user()?->isBusinessOwner())
<div class="modal fade" id="deleteAllPurchasesModal" tabindex="-1" aria-labelledby="deleteAllPurchasesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form action="{{ route('tenant.purchases.delete-all') }}" method="POST" onsubmit="return document.getElementById('deleteAllPurchasesConfirmText').value === 'DELETE ALL';">
                @csrf
                @method('DELETE')
                <input type="hidden" name="branch_id" value="{{ request('branch_id') }}">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger" id="deleteAllPurchasesModalLabel">Delete all purchases</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">
                        This will delete all purchases{{ request('branch_id') ? ' for the selected branch' : '' }}. If purchase stock was already sold, the related sales will be deleted first.
                    </p>
                    <label class="form-label fw-bold">Type DELETE ALL to confirm</label>
                    <input type="text" name="confirm_text" id="deleteAllPurchasesConfirmText" class="form-control" autocomplete="off" required>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-bold">
                        <i class="bi bi-trash3 me-1"></i> Delete All
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
