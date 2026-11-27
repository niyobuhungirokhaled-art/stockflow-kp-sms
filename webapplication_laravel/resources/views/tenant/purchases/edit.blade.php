@extends('layouts.business')

@section('title', 'Edit Purchase Proposal')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<style>
    /* Clean Enterprise Purchase Styles (Stripe / Odoo / Linear aesthetic) */
    :root {
        --pe-card-bg: #ffffff;
        --pe-card-border: #e6ebf2;
        --pe-inner-bg: #f8fafc;
        --pe-inner-border: #e2e8f0;
        --pe-text-title: #0f172a;
        --pe-text-muted: #64748b;
        --pe-text-body: #334155;
        --pe-input-bg: #ffffff;
        --pe-input-border: #cbd5e1;
    }

    html[data-bs-theme="dark"] {
        --pe-card-bg: #0b1329;
        --pe-card-border: #1e293b;
        --pe-inner-bg: #0e172e;
        --pe-inner-border: #1e293b;
        --pe-text-title: #f8fafc;
        --pe-text-muted: #94a3b8;
        --pe-text-body: #cbd5e1;
        --pe-input-bg: #0e172e;
        --pe-input-border: #1e293b;
    }

    .purchase-entry .card {
        background: var(--pe-card-bg) !important;
        border: 1px solid var(--pe-card-border) !important;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
    }

    .purchase-entry .card-header {
        background: transparent !important;
        border-bottom: 1px solid var(--pe-inner-border) !important;
    }

    .purchase-entry .text-dark {
        color: var(--pe-text-title) !important;
    }

    .purchase-entry .text-muted {
        color: var(--pe-text-muted) !important;
    }

    /* Form controls */
    .purchase-entry .form-control,
    .purchase-entry .form-select,
    .purchase-entry .input-group-text {
        background-color: var(--pe-input-bg) !important;
        border-color: var(--pe-input-border) !important;
        color: var(--pe-text-title) !important;
        font-size: 0.88rem;
    }

    .purchase-entry .form-control:focus,
    .purchase-entry .form-select:focus {
        border-color: #1264f4 !important;
        box-shadow: 0 0 0 3px rgba(18, 100, 244, 0.15) !important;
    }

    /* Select2 */
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid var(--pe-input-border) !important;
        border-radius: 6px !important;
        min-height: 38px !important;
        display: flex !important;
        align-items: center !important;
        background-color: var(--pe-input-bg) !important;
        font-size: 0.88rem !important;
        color: var(--pe-text-title) !important;
    }

    .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    .select2-container--bootstrap-5.select2-container--open .select2-selection {
        border-color: #1264f4 !important;
        box-shadow: 0 0 0 3px rgba(18, 100, 244, 0.15) !important;
    }

    .select2-dropdown {
        background-color: var(--pe-card-bg) !important;
        border-color: var(--pe-card-border) !important;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15) !important;
        color: var(--pe-text-title) !important;
    }

    /* Quantity input group */
    .qty-input-group {
        display: flex;
        align-items: center;
        background: var(--pe-inner-bg);
        border: 1px solid var(--pe-input-border);
        border-radius: 6px;
        overflow: hidden;
        max-width: 110px;
    }

    .qty-btn {
        border: none;
        background: transparent;
        color: var(--pe-text-muted);
        padding: 5px 9px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s;
    }

    .qty-btn:hover {
        background: var(--pe-card-border);
        color: var(--pe-text-title);
    }

    .qty-val {
        border: none;
        background: transparent;
        width: 36px;
        text-align: center;
        font-weight: 600;
        color: var(--pe-text-title);
        outline: none;
        font-size: 0.88rem;
    }

    .qty-val::-webkit-outer-spin-button,
    .qty-val::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .purchase-entry .item-row {
        border-bottom: 1px solid var(--pe-inner-border);
    }

    .purchase-entry .item-row td {
        padding-top: 12px;
        padding-bottom: 12px;
        color: var(--pe-text-body);
        vertical-align: middle;
    }

    .purchase-summary > .card {
        position: sticky;
        top: 85px;
    }

    .purchase-entry .summary-adjustments {
        display: grid;
        gap: 16px;
        margin-top: 16px;
        padding: 16px;
        border: 1px solid var(--pe-inner-border);
        border-radius: 10px;
        background: var(--pe-inner-bg);
    }

    .purchase-entry .summary-adjustment-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px 12px;
        margin-bottom: 8px;
        font-size: 0.82rem;
    }

    .purchase-entry .summary-adjustment-heading label {
        margin: 0;
        color: var(--pe-text-title);
        font-weight: 600;
    }

    .purchase-entry .summary-adjustments .input-group {
        flex-wrap: nowrap;
        border-radius: 8px;
    }

    .purchase-entry .summary-adjustments .form-control,
    .purchase-entry .summary-adjustments .input-group-text {
        min-height: 44px;
        padding: 10px 12px;
        font-size: 0.95rem;
    }

    .purchase-entry .summary-adjustments .form-control {
        min-width: 0;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .purchase-entry .summary-adjustments .input-group-text {
        justify-content: center;
        min-width: 48px;
        color: var(--pe-text-muted) !important;
    }

    .purchase-entry .summary-discount-amount {
        color: #15803d;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    html[data-bs-theme="dark"] .purchase-entry .summary-discount-amount {
        color: #4ade80;
    }

    /* Clean Balance Due / Paid pill */
    .due-status-pill {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 0.82rem;
        font-weight: 500;
        border: 1px solid transparent;
    }
    .due-status-pill.status-neutral {
        background: var(--pe-inner-bg);
        border-color: var(--pe-inner-border);
        color: var(--pe-text-muted);
    }
    .due-status-pill.status-paid {
        background: rgba(16, 185, 129, 0.1);
        border-color: rgba(16, 185, 129, 0.25);
        color: #059669;
    }
    html[data-bs-theme="dark"] .due-status-pill.status-paid {
        background: rgba(16, 185, 129, 0.15);
        color: #34d399;
    }
    .due-status-pill.status-due {
        background: rgba(239, 68, 68, 0.1);
        border-color: rgba(239, 68, 68, 0.25);
        color: #dc2626;
    }
    html[data-bs-theme="dark"] .due-status-pill.status-due {
        background: rgba(239, 68, 68, 0.15);
        color: #f87171;
    }

    @media(max-width: 767px) {
        .purchase-entry #items-table, .purchase-entry #items-table tbody { display: block; width: 100%; }
        .purchase-entry #items-table thead { display: none; }
        .purchase-entry #items-table .item-row { display: grid; grid-template-columns: 1fr 1fr; padding: 12px; gap: 10px; }
        .purchase-entry #items-table .item-row td { display: block; padding: 0 !important; width: auto; }
        .purchase-entry #items-table .item-row td:first-child { grid-column: 1 / -1; }
        .purchase-summary > .card { position: static; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0 purchase-entry">
    <!-- Header: Clean, direct, and spacious -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('tenant.purchases.index') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 mb-1">
                <i class="bi bi-arrow-left"></i> Purchases
            </a>
            <h1 class="h4 fw-bold mb-0 text-dark">Edit Purchase Proposal</h1>
            <p class="text-secondary small mb-0">Update items and quantities for this purchase order</p>
        </div>
        <div>
            <a href="{{ route('tenant.purchases.index') }}" class="btn btn-sm btn-outline-secondary px-3 py-1.5 fw-medium rounded-2">
                Back to Purchases
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success border-0 shadow-xs mb-3 py-2.5 px-3 rounded-2 d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger border-0 shadow-xs mb-3 py-2 px-3 rounded-2">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('tenant.purchases.update', $purchase->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Left Column: Products -->
            <div class="col-lg-8">
                <div class="card border-0 mb-4 overflow-hidden">
                    <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="h6 fw-semibold text-dark mb-0">Items</h2>
                            <span class="text-muted small">Products and inventory quantities being received</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-medium px-3 py-1.5 rounded-2" id="add-item">
                            <i class="bi bi-plus-lg me-1"></i> Add Product
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="items-table">
                                <thead class="border-bottom small text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                    <tr>
                                        <th style="width: 45%;" class="ps-4 py-2.5">Product</th>
                                        <th style="width: 15%;" class="text-center py-2.5">Quantity</th>
                                        <th style="width: 20%;" class="py-2.5">Unit Cost</th>
                                        <th style="width: 15%;" class="text-end py-2.5">Total</th>
                                        <th style="width: 5%;" class="pe-4 py-2.5"></th>
                                    </tr>
                                </thead>
                                <tbody id="purchase-items">
                                    <tr id="no-items-placeholder">
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <div class="d-flex flex-column align-items-center gap-1">
                                                <i class="bi bi-box2 fs-3 text-secondary opacity-50"></i>
                                                <span class="small fw-medium">No products added. Click "Add Product" to get started.</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Notes Card -->
                <div class="card border-0 mb-4">
                    <div class="card-body p-4">
                        <label class="form-label fw-semibold text-dark small mb-1">Additional Notes</label>
                        <div class="mb-0">
                            <textarea name="note" id="note-textarea" class="form-control" rows="3" placeholder="Enter purchase terms, conditions, or references..." maxlength="500">{{ $purchase->note }}</textarea>
                            <div class="d-flex justify-content-end mt-1">
                                <span class="text-muted small" id="char-counter" style="font-size: 11px;">0 / 500</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Details & Summary -->
            <div class="col-lg-4 purchase-summary">
                <input type="hidden" name="branch_id" value="{{ $purchase->branch_id }}">

                <!-- Details Card -->
                <div class="card border-0 mb-3">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-semibold text-dark mb-0">Order Information</h2>
                    </div>
                    <div class="card-body p-4 pt-3">
                        <div class="mb-3">
                            <label for="purchase-branch" class="form-label fw-medium text-dark small mb-1">{{ __('messages.branch') }}</label>
                            <input type="text" id="purchase-branch" class="form-control" value="{{ $purchase->branch?->name }}" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium text-dark small mb-1">Supplier</label>
                            <select name="supplier_id" id="supplier-select" class="form-select select2" required>
                                <option value="">Select supplier...</option>
                                @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ $purchase->supplier_id == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium text-dark small mb-1">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-control" value="{{ $purchase->purchase_date->toDateString() }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium text-dark small mb-1">Due Date (Optional)</label>
                            <input type="date" name="due_date" class="form-control" value="{{ $purchase->due_date ? $purchase->due_date->toDateString() : '' }}">
                            <div class="form-text text-muted small mt-1">Defaults to 30 days from purchase date if empty.</div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-medium text-dark small mb-1">Reference / Invoice No. (Optional)</label>
                            <input type="text" name="purchase_no" class="form-control" placeholder="e.g. INV-0001, PO-0001" value="{{ $purchase->purchase_no }}">
                        </div>
                    </div>
                </div>

                <!-- Summary Card -->
                <div class="card border-0 mb-4">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-semibold text-dark mb-0">Summary & Payment</h2>
                    </div>
                    <div class="card-body p-4 pt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2.5">
                            <span class="text-muted small">Subtotal</span>
                            <span id="subtotal-display" class="fw-semibold text-dark small">0.00 {{ business_setting('currency', 'TZS') }}</span>
                        </div>

                        <div class="summary-adjustments">
                            <div>
                                <div class="summary-adjustment-heading">
                                    <label for="discount-input"><i class="bi bi-tag me-1" aria-hidden="true"></i>Discount</label>
                                    <span class="summary-discount-amount" id="discount-amount">- 0.00 {{ business_setting('currency', 'TZS') }}</span>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                                    <input type="number" id="discount-input" name="discount" class="form-control text-end" value="{{ number_format($purchase->discount, 2, '.', '') }}" step="0.01" min="0" inputmode="decimal">
                                </div>
                            </div>
                            <div>
                                <div class="summary-adjustment-heading">
                                    <label for="tax-input">Tax (%)</label>
                                    <span class="text-muted fw-medium" id="tax-amount">0.00 {{ business_setting('currency', 'TZS') }}</span>
                                </div>
                                <div class="input-group">
                                    @php $taxRate = $purchase->subtotal > 0 ? round(($purchase->tax / ($purchase->subtotal - $purchase->discount)) * 100, 2) : 0; @endphp
                                    <input type="number" id="tax-input" name="tax" class="form-control text-end" value="{{ $taxRate }}" step="0.01" min="0" inputmode="decimal">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        </div>

                        <hr class="my-3 opacity-25">

                        <div class="d-flex justify-content-between align-items-baseline mb-3">
                            <span class="fw-bold text-dark">Grand Total</span>
                            <h4 class="fw-bold text-dark mb-0" id="grand-total-display">0.00 {{ business_setting('currency', 'TZS') }}</h4>
                        </div>

                        @php
                            $isEnterpriseFinance = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user());
                        @endphp

                        <div class="mb-3 {{ $isEnterpriseFinance ? 'd-none' : '' }}">
                            <label class="form-label fw-medium text-dark small mb-1">Amount Paid</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                                <input type="number" name="paid_amount" id="paid-amount" class="form-control fw-bold text-end" step="0.01" min="0" value="{{ $isEnterpriseFinance ? '0.00' : number_format($purchase->paid_amount, 2, '.', '') }}" {{ $isEnterpriseFinance ? 'readonly' : '' }}>
                            </div>
                        </div>

                        @if($isEnterpriseFinance)
                        <div class="p-3 rounded-3 border mb-3" style="background: rgba(18, 100, 244, 0.06); border-color: rgba(18, 100, 244, 0.25) !important;">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-shield-lock-fill text-primary"></i>
                                <span class="fw-bold text-primary small text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em;">Enterprise Finance Workflow</span>
                            </div>
                            <div class="small text-dark fw-medium mb-1">
                                {{ __('accounting.payables_enterprise_purchase_form_title') }}
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem; line-height: 1.45;">
                                {{ __('accounting.payables_enterprise_purchase_form_desc') }}
                            </div>
                        </div>
                        @endif

                        <!-- Status Pill -->
                        <div class="due-status-pill status-neutral mb-4" id="due-alert-container">
                            <span class="d-flex align-items-center gap-1.5">
                                <i id="due-alert-icon" class="bi bi-info-circle"></i>
                                <span id="due-alert-text">No items added</span>
                            </span>
                        </div>

                        @if($isEnterpriseFinance && !app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canSubmitPurchaseDraft(auth()->user()) && !app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                            <div class="alert alert-warning small mb-3" role="alert">{{ __('accounting.purchase_decision_permission_required') }}</div>
                        @endif

                        <div class="d-flex flex-column gap-2">
                            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canSubmitPurchaseDraft(auth()->user()))
                            <button type="submit" name="store_status" value="draft" class="btn {{ $isEnterpriseFinance ? 'btn-primary fw-semibold' : 'btn-outline-secondary fw-medium' }} py-2 rounded-2 submit-purchase-btn" disabled>
                                {{ $isEnterpriseFinance ? __('accounting.payables_save_draft_for_finance') : 'Save as Proposal (Draft)' }}
                            </button>
                            @endif
                            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                            <button type="submit" name="store_status" value="active" class="btn {{ $isEnterpriseFinance ? 'btn-outline-secondary fw-medium' : 'btn-primary fw-semibold' }} py-2 rounded-2 submit-purchase-btn" disabled>
                                {{ $isEnterpriseFinance ? __('accounting.payables_receive_stock_unpaid') : 'Complete Purchase Order' }}
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const itemsTable = document.getElementById('items-table');
        const itemsBody = document.getElementById('purchase-items');
        const addItemBtn = document.getElementById('add-item');
        const placeholder = document.getElementById('no-items-placeholder');

        const subtotalDisplay = document.getElementById('subtotal-display');
        const discountInput = document.getElementById('discount-input');
        const discountAmountDisplay = document.getElementById('discount-amount');
        const taxInput = document.getElementById('tax-input');
        const taxAmountDisplay = document.getElementById('tax-amount');
        const grandTotalDisplay = document.getElementById('grand-total-display');
        const paidAmountInput = document.getElementById('paid-amount');
        const submitPurchaseBtns = document.querySelectorAll('.submit-purchase-btn');

        const dueAlertContainer = document.getElementById('due-alert-container');
        const dueAlertIcon = document.getElementById('due-alert-icon');
        const dueAlertText = document.getElementById('due-alert-text');

        const noteTextarea = document.getElementById('note-textarea');
        const charCounter = document.getElementById('char-counter');

        const currency = "{{ business_setting('currency', 'TZS') }}";
        let rowCount = 0;

        // Initialize Select2 on Supplier
        if (window.jQuery && $.fn.select2) {
            $('#supplier-select').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }

        // Note character counter
        if (noteTextarea) {
            charCounter.textContent = `${noteTextarea.value.length} / 500`;
            noteTextarea.addEventListener('input', function() {
                charCounter.textContent = `${this.value.length} / 500`;
            });
        }

        @include('tenant.purchases.partials.unit-script')

        // Dynamic products selector
        function addPurchaseRow(productId = '', qty = 1, unitCost = '', unitId = null, serialEntries = '') {
            const row = document.createElement('tr');
            row.className = 'item-row';
            row.innerHTML = `
                <td class="ps-4">
                    <select name="items[${rowCount}][product_id]" class="form-select product-select select2" required>
                        <option value="">Search and select product...</option>
                        @foreach($products as $product)
                        <option value="{{ $product->id }}" data-price="{{ $product->buy_price ?? $product->buying_price }}" data-sell-price="{{ $product->sell_price }}"
                            data-base-unit-id="{{ $product->unit_id }}" data-base-unit="{{ $product->unit->short_name ?? $product->unit->name ?? 'unit' }}"
                            data-purchase-unit-id="{{ $product->purchase_unit_id }}" data-purchase-unit="{{ $product->purchaseUnit->short_name ?? $product->purchaseUnit->name ?? '' }}"
                            data-track-serials="{{ $product->track_serials ? 1 : 0 }}" data-factor="{{ $product->purchase_unit_factor }}" data-decimal="{{ $product->acceptsDecimalQuantity() ? '1' : '0' }}">
                            {{ $product->name }} (SKU: {{ $product->sku ?? '-' }})
                        </option>
                        @endforeach
                    </select>
                    <div class="purchase-serial-wrapper mt-2" hidden>
                        <label class="small text-muted mb-1">{{ __('serial_tracking.entries') }}</label>
                        <textarea name="items[${rowCount}][serial_entries]" class="form-control form-control-sm serial-entries" rows="2"></textarea>
                        <small class="text-muted d-block mt-0.5" style="font-size: 11px;">{{ __('serial_tracking.purchase_help') }}</small>
                    </div>
                    <div class="mt-1 text-muted selling-price-wrapper" style="display: none; font-size: 0.76rem;">
                        Sell: <span class="fw-semibold text-success selling-price-val">0.00</span> ${currency}
                    </div>
                </td>
                <td class="text-center">
                    <div class="qty-input-group mx-auto">
                        <button type="button" class="qty-btn qty-minus">−</button>
                        <input type="number" name="items[${rowCount}][quantity]" class="qty-val quantity" step="0.001" min="0.001" value="${qty}" required>
                        <button type="button" class="qty-btn qty-plus">+</button>
                    </div>
                    <select name="items[${rowCount}][unit_id]" class="form-select form-select-sm purchase-unit mt-1.5" aria-label="Purchase unit"></select>
                    <small class="purchase-stock-preview text-muted d-block mt-1" style="font-size: 11px;"></small>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text text-muted">${currency}</span>
                        <input type="number" name="items[${rowCount}][buy_price]" class="form-control unit-cost text-end" step="0.000001" min="0" value="${unitCost}" required>
                    </div>
                    <small class="purchase-cost-unit text-muted d-block mt-1" style="font-size: 11px;"></small>
                </td>
                <td class="text-end fw-semibold text-dark" style="font-size: 0.88rem;">
                    <span class="row-total">0.00</span>
                    <input type="hidden" name="items[${rowCount}][total]" class="total-input">
                </td>
                <td class="text-end pe-4">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-item" title="Remove line">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </td>
            `;
            itemsBody.appendChild(row);

            // Pre-select product if provided
            const selectEl = row.querySelector('.product-select');
            if (productId) {
                $(selectEl).val(productId);
            }

            // Bind Event Listeners for Qty Plus/Minus
            row.querySelector('.qty-minus').addEventListener('click', function() {
                const input = row.querySelector('.quantity');
                const val = parseFloat(input.value) || 0;
                if (val > Number(input.min)) {
                    input.value = Math.max(Number(input.min), Math.round((val - 1) * 1000) / 1000);
                    calculateRowTotal(row);
                }
            });
            row.querySelector('.qty-plus').addEventListener('click', function() {
                const input = row.querySelector('.quantity');
                const val = parseFloat(input.value) || 0;
                input.value = Math.round((val + 1) * 1000) / 1000;
                calculateRowTotal(row);
            });

            const productSelect = row.querySelector('.product-select');
            if (window.jQuery && $.fn.select2) {
                $(productSelect).select2({ theme: 'bootstrap-5', width: '100%' });
            }
            row.querySelector('.serial-entries').value = serialEntries;
            configurePurchaseUnits(row, unitId, unitCost);
            rowCount++;
            updateUIState();
        }

        addItemBtn.addEventListener('click', function() {
            addPurchaseRow();
        });

        // Prepopulate existing items
        @php
            $purchaseRows = $purchase->items->map(fn ($item) => [
                'serial_entries' => collect($item->serial_entries ?? [])->map(fn ($entry) => implode(', ', $entry))->join("\n"),
                'product_id' => $item->product_id,
                'quantity' => (float) ($item->input_quantity ?? $item->quantity),
                'buy_price' => (float) ($item->input_buy_price ?? $item->buy_price),
                'unit_id' => $item->input_unit_id ?? $item->product->unit_id,
            ]);
        @endphp
        const existingItems = @json($purchaseRows);
        existingItems.forEach(item => {
            addPurchaseRow(item.product_id, item.quantity, item.buy_price, item.unit_id, item.serial_entries ?? '');
        });

        // Event delegation for table inputs & removes
        itemsBody.addEventListener('input', function(e) {
            if (e.target.closest('.quantity') || e.target.closest('.unit-cost')) {
                calculateRowTotal(e.target.closest('tr'));
            }
        });

        itemsBody.addEventListener('click', function(e) {
            const removeBtn = e.target.closest('.remove-item');
            if (removeBtn) {
                removeBtn.closest('tr').remove();
                calculateAll();
                updateUIState();
            }
        });

        discountInput.addEventListener('input', calculateAll);
        taxInput.addEventListener('input', calculateAll);
        paidAmountInput.addEventListener('input', calculateAll);

        function calculateRowTotal(row) {
            updatePurchasePreview(row);
            const qty = parseFloat(row.querySelector('.quantity').value) || 0;
            const cost = parseFloat(row.querySelector('.unit-cost').value) || 0;
            const total = qty * cost;

            row.querySelector('.row-total').textContent = total.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            row.querySelector('.total-input').value = total.toFixed(2);

            calculateAll();
        }

        function calculateAll() {
            let subtotal = 0;
            const totals = itemsBody.querySelectorAll('.total-input');
            totals.forEach(function(input) {
                subtotal += parseFloat(input.value) || 0;
            });

            subtotalDisplay.textContent = `${subtotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;

            const discount = parseFloat(discountInput.value) || 0;
            discountAmountDisplay.textContent = `- ${discount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;

            const taxRate = parseFloat(taxInput.value) || 0;
            const taxAmount = (subtotal - discount) * (taxRate / 100);
            taxAmountDisplay.textContent = `${taxAmount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;

            const grandTotal = subtotal - discount + taxAmount;
            grandTotalDisplay.textContent = `${grandTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;

            const paid = parseFloat(paidAmountInput.value) || 0;
            const due = grandTotal - paid;

            updateDueAlert(grandTotal, paid, due);
        }

        function updateDueAlert(grandTotal, paid, due) {
            const totalRows = itemsBody.querySelectorAll('.item-row').length;

            if (totalRows === 0) {
                dueAlertContainer.className = "due-status-pill status-neutral mb-4";
                dueAlertIcon.className = "bi bi-info-circle";
                dueAlertText.innerHTML = "No products added";
                return;
            }

            if (due > 0.009) {
                dueAlertContainer.className = "due-status-pill status-due mb-4";
                dueAlertIcon.className = "bi bi-exclamation-circle";
                dueAlertText.innerHTML = `Balance Due: <strong>${due.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}</strong>`;
            } else {
                dueAlertContainer.className = "due-status-pill status-paid mb-4";
                dueAlertIcon.className = "bi bi-check-circle";
                dueAlertText.innerHTML = "Paid in full (No balance due)";
            }
        }

        function updateUIState() {
            const rows = itemsBody.querySelectorAll('.item-row');
            if (rows.length > 0) {
                if (placeholder) placeholder.style.display = 'none';
                submitPurchaseBtns.forEach(btn => btn.disabled = false);
            } else {
                if (placeholder) placeholder.style.display = '';
                submitPurchaseBtns.forEach(btn => btn.disabled = true);
            }
            calculateAll();
        }

        // Initialize state
        updateUIState();
    });
</script>
@endpush
