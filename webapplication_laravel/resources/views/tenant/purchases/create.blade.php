@extends('layouts.business')

@section('title', __('messages.new_purchase'))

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

    .purchase-optional summary {
        cursor: pointer;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--pe-text-muted);
        user-select: none;
    }

    .purchase-optional summary:hover {
        color: var(--pe-text-title);
    }

    .purchase-basic-fields, .purchase-extra-fields {
        display: grid;
        grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
        gap: 16px;
    }

    /* Clean Segmented Toggle */
    .sf-toggle-group {
        display: flex;
        background: var(--pe-inner-bg);
        border: 1px solid var(--pe-inner-border);
        border-radius: 6px;
        padding: 2.5px;
        gap: 2px;
    }

    .sf-toggle-btn {
        flex: 1;
        border: none;
        background: transparent;
        color: var(--pe-text-muted);
        font-size: 0.78rem;
        font-weight: 500;
        padding: 5px 8px;
        border-radius: 5px;
        transition: all 0.15s ease;
        cursor: pointer;
    }

    .sf-toggle-btn:hover {
        color: var(--pe-text-title);
    }

    .sf-toggle-btn.active {
        background: var(--pe-card-bg);
        color: var(--pe-text-title);
        font-weight: 600;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    html[data-bs-theme="dark"] .sf-toggle-btn.active {
        background: #1e293b !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3) !important;
    }

    @media(max-width: 767px) {
        .purchase-entry #items-table, .purchase-entry #items-table tbody { display: block; width: 100%; }
        .purchase-entry #items-table thead { display: none; }
        .purchase-entry #items-table .item-row { display: grid; grid-template-columns: 1fr 1fr; padding: 12px; gap: 10px; }
        .purchase-entry #items-table .item-row td { display: block; padding: 0 !important; width: auto; }
        .purchase-entry #items-table .item-row td:first-child { grid-column: 1 / -1; }
        .purchase-summary > .card { position: static; }
    }

    @media(max-width: 575px) {
        .purchase-basic-fields, .purchase-extra-fields { grid-template-columns: minmax(0, 1fr); gap: 8px; }
    }
</style>
@endpush

@section('content')
@php
    $previousPurchaseItems = array_values(old('items', []));
@endphp
<div class="container-fluid px-0 purchase-entry">
    <!-- Header: Clean, direct, and spacious -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('tenant.purchases.index') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 mb-1">
                <i class="bi bi-arrow-left"></i> {{ __('messages.purchases') }}
            </a>
            <h1 class="h4 fw-bold mb-0 text-dark">{{ __('messages.new_purchase') }}</h1>
            <p class="text-secondary small mb-0">{{ __('messages.purchase_entry_intro') }}</p>
        </div>
        <div>
            <a href="{{ route('tenant.purchases.index') }}" class="btn btn-sm btn-outline-secondary px-3 py-1.5 fw-medium rounded-2">
                {{ __('messages.cancel') }}
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success border-0 shadow-xs mb-3 py-2.5 px-3 rounded-2 d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger border-0 shadow-xs mb-3 py-2.5 px-3 rounded-2 d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger border-0 shadow-xs mb-3 py-2.5 px-3 rounded-2">
        <div class="fw-bold mb-1 small"><i class="bi bi-exclamation-octagon-fill me-1"></i> {{ __('messages.please_correct_errors') ?? 'Please correct the errors below:' }}</div>
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('tenant.purchases.store') }}" method="POST" id="purchase-form">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Supplier & Products -->
            <div class="col-lg-8">
                <!-- 1. Supplier & Dates -->
                <div class="card mb-4">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-semibold mb-0 text-dark">{{ __('messages.purchase_step_supplier') }}</h2>
                    </div>
                    <div class="card-body px-4 py-3">
                        <div class="purchase-basic-fields">
                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1.5">
                                    <label for="supplier-select" class="form-label fw-medium text-dark small mb-0">{{ __('messages.supplier') }}</label>
                                    @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_suppliers'))
                                        <button type="button" class="btn btn-sm btn-link text-primary p-0 text-decoration-none small" data-bs-toggle="modal" data-bs-target="#quick-supplier-modal" style="font-size: 11.5px;">
                                            + {{ __('quick_supplier.title') }}
                                        </button>
                                    @endif
                                </div>
                                <select name="supplier_id" id="supplier-select" class="form-select select2">
                                    <option value="">{{ __('messages.purchase_supplier_walk_in') }}</option>
                                    @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-medium text-dark small mb-1.5">{{ __('messages.purchase_date') }}</label>
                                <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', now()->toDateString()) }}" required>
                            </div>
                        </div>

                        <details class="purchase-optional mt-2" @if(old('due_date') || old('purchase_no')) open @endif>
                            <summary>{{ __('messages.purchase_optional_details') }} <span class="text-muted fw-normal">({{ __('messages.optional') }})</span></summary>
                            <div class="purchase-extra-fields pt-2">
                                <div class="mb-2">
                                    <label class="form-label fw-medium text-dark small mb-1">{{ __('messages.due_date_optional') }}</label>
                                    <input type="date" name="due_date" value="{{ old('due_date') }}" class="form-control">
                                    <div class="form-text text-muted small">{{ __('messages.defaults_to_30_days') }}</div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-medium text-dark small mb-1">{{ __('messages.reference_invoice_no_optional') }}</label>
                                    <input type="text" name="purchase_no" value="{{ old('purchase_no') }}" class="form-control" placeholder="{{ __('messages.purchase_no_placeholder') }}">
                                </div>
                            </div>
                        </details>
                    </div>
                </div>

                <!-- 2. Products Table -->
                <div class="card mb-4 overflow-hidden">
                    <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h2 class="h6 fw-semibold mb-0 text-dark">{{ __('messages.purchase_products_receiving') }}</h2>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm fw-medium px-2.5 py-1 rounded-2" data-bs-toggle="modal" data-bs-target="#quick-product-modal" style="font-size: 0.8rem;">
                                <i class="bi bi-plus-lg me-1"></i> {{ __('quick_product.register') }}
                            </button>
                            <button type="button" class="btn btn-primary btn-sm fw-medium px-3 py-1 rounded-2" id="add-item" style="font-size: 0.8rem;">
                                <i class="bi bi-plus-lg me-1"></i> {{ __('messages.add_product') }}
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="items-table" aria-label="Products in this purchase">
                                <thead style="font-size: 11px; letter-spacing: 0.03em;">
                                    <tr>
                                        <th style="width: 44%;" class="ps-4 py-2.5 text-uppercase text-secondary">{{ __('messages.product') }}</th>
                                        <th style="width: 16%;" class="text-center py-2.5 text-uppercase text-secondary">{{ __('messages.quantity') }}</th>
                                        <th style="width: 20%;" class="py-2.5 text-uppercase text-secondary">{{ __('messages.purchase_buying_price') }}</th>
                                        <th style="width: 15%;" class="text-end py-2.5 text-uppercase text-secondary">{{ __('messages.total') }}</th>
                                        <th style="width: 5%;" class="pe-4 py-2.5"></th>
                                    </tr>
                                </thead>
                                <tbody id="purchase-items">
                                    <tr id="no-items-placeholder">
                                        <td colspan="5" class="text-center py-5 text-secondary">
                                            <div class="d-flex flex-column align-items-center gap-1.5">
                                                <i class="bi bi-box-seam fs-3 text-secondary" style="opacity: 0.6;"></i>
                                                <span class="small fw-medium">{{ __('messages.no_products_added') }}</span>
                                                <span class="small text-muted" style="font-size: 11.5px;">Click "Add Product" above to receive inventory items.</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 3. Notes -->
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <details class="purchase-optional" @if(old('note')) open @endif>
                            <summary>{{ __('messages.purchase_add_note') }} <span class="text-muted fw-normal">({{ __('messages.optional') }})</span></summary>
                            <textarea name="note" id="note-textarea" class="form-control mt-2" rows="3" placeholder="{{ __('messages.enter_purchase_terms') }}" maxlength="500">{{ old('note') }}</textarea>
                            <div class="text-end mt-1"><span class="text-muted small" id="char-counter">0 / 500</span></div>
                        </details>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary & Payment -->
            <div class="col-lg-4 purchase-summary">
                <input type="hidden" name="branch_id" value="{{ $branchId }}">

                <div class="card mb-4">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-semibold mb-0 text-dark">{{ __('messages.purchase_review_save') }}</h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2.5">
                            <span class="text-secondary small">{{ __('messages.subtotal') }}</span>
                            <div>
                                <span id="purchase-item-count" class="text-muted small me-2">0 products</span>
                                <strong id="subtotal-display" class="text-dark">0.00 {{ business_setting('currency', 'TZS') }}</strong>
                            </div>
                        </div>

                        <details class="purchase-optional mb-3" @if(old('discount', 0) || old('tax', 0)) open @endif>
                            <summary>{{ __('messages.purchase_adjustments') }} <span class="text-muted fw-normal">({{ __('messages.optional') }})</span></summary>
                            <div class="pt-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-secondary small">{{ __('messages.discount') }}</span>
                                    <div class="input-group input-group-sm" style="max-width: 140px;">
                                        <input type="number" id="discount-input" name="discount" class="form-control text-end py-1 px-2" value="{{ old('discount', 0) }}" step="0.01" min="0">
                                    </div>
                                </div>
                                <div class="text-end small text-danger mb-2" id="discount-amount">- 0.00 {{ business_setting('currency', 'TZS') }}</div>

                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-secondary small">{{ __('messages.tax') }} (%)</span>
                                    <div class="input-group input-group-sm" style="max-width: 140px;">
                                        <input type="number" id="tax-input" name="tax" class="form-control text-end py-1 px-2" value="{{ old('tax', 0) }}" step="0.01" min="0">
                                        <span class="input-group-text py-1 px-2">%</span>
                                    </div>
                                </div>
                                <div class="text-end small text-primary mb-2" id="tax-amount">0.00 {{ business_setting('currency', 'TZS') }}</div>
                            </div>
                        </details>

                        <div class="border-top pt-3 mb-3">
                            <div class="d-flex justify-content-between align-items-baseline mb-3">
                                <span class="fw-bold text-dark fs-6">{{ __('messages.grand_total') }}</span>
                                <h3 class="fw-bold text-dark mb-0 fs-5" id="grand-total-display">0.00 {{ business_setting('currency', 'TZS') }}</h3>
                            </div>
                        </div>

                        @php
                            $isEnterpriseFinance = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user());
                        @endphp

                        <!-- Amount Paid & Payment Option -->
                        <div class="mb-3 {{ $isEnterpriseFinance ? 'd-none' : '' }}">
                            <label for="paid-amount" class="form-label fw-medium text-dark small mb-1.5">{{ __('messages.amount_paid') }}</label>
                            <div class="sf-toggle-group mb-2" role="group">
                                <button type="button" class="sf-toggle-btn {{ $isEnterpriseFinance ? '' : 'active' }}" id="pay-full">{{ __('messages.purchase_pay_full') }}</button>
                                <button type="button" class="sf-toggle-btn {{ $isEnterpriseFinance ? 'active' : '' }}" id="pay-later">{{ __('messages.purchase_pay_later') }}</button>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text small text-secondary">{{ business_setting('currency', 'TZS') }}</span>
                                <input type="number" name="paid_amount" id="paid-amount" class="form-control text-end fw-semibold" step="0.01" min="0" value="{{ $isEnterpriseFinance ? 0 : old('paid_amount', 0) }}" {{ $isEnterpriseFinance ? 'readonly' : '' }}>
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

                        <!-- Payment Status Box (Subtle, clean, not screaming green alert) -->
                        <div class="p-2.5 rounded-2 border d-flex align-items-center justify-content-between mb-4 sf-inner-box" id="due-alert-container">
                            <div class="d-flex align-items-center gap-2">
                                <i id="due-alert-icon" class="bi bi-info-circle text-secondary"></i>
                                <span id="due-alert-text" class="small text-secondary">{{ __('messages.you_havent_added_any_items_yet') }}</span>
                            </div>
                        </div>

                        @if($isEnterpriseFinance && !app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canSubmitPurchaseDraft(auth()->user()) && !app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                            <div class="alert alert-warning small mb-3" role="alert">{{ __('accounting.purchase_decision_permission_required') }}</div>
                        @endif

                        <!-- Action Buttons -->
                        <div class="d-flex flex-column gap-2">
                            @if($isEnterpriseFinance)
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canSubmitPurchaseDraft(auth()->user()))
                                <button type="submit" name="store_status" value="draft" class="btn btn-primary py-2.5 fw-semibold rounded-2 shadow-xs submit-purchase-btn" disabled>
                                    <i class="bi bi-file-earmark-check me-1"></i> {{ __('accounting.payables_save_draft_for_finance') }}
                                </button>
                                @endif
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                                <button type="submit" name="store_status" value="active" class="btn btn-outline-secondary py-2 fw-medium rounded-2 submit-purchase-btn" disabled>
                                    <i class="bi bi-box-seam me-1"></i> {{ __('accounting.payables_receive_stock_unpaid') }}
                                </button>
                                @endif
                            @else
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                                <button type="submit" name="store_status" value="active" class="btn btn-primary py-2.5 fw-semibold rounded-2 shadow-xs submit-purchase-btn" disabled>
                                    {{ __('messages.purchase_save_receive') }}
                                </button>
                                @endif
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canSubmitPurchaseDraft(auth()->user()))
                                <button type="submit" name="store_status" value="draft" class="btn btn-outline-secondary py-2 fw-medium rounded-2 submit-purchase-btn" disabled>
                                    {{ __('messages.purchase_save_draft') }}
                                </button>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Template for product options -->
<template id="purchase-product-options">
    <option value="">{{ __('messages.search_and_select_product') }}</option>
    @foreach($products as $product)
    <option value="{{ $product->id }}" data-price="{{ $product->buy_price ?? $product->buying_price }}" data-sell-price="{{ $product->sell_price }}"
        data-base-unit-id="{{ $product->unit_id }}" data-base-unit="{{ $product->unit->short_name ?? $product->unit->name ?? 'unit' }}"
        data-purchase-unit-id="{{ $product->purchase_unit_id }}" data-purchase-unit="{{ $product->purchaseUnit->short_name ?? $product->purchaseUnit->name ?? '' }}"
        data-track-serials="{{ $product->track_serials ? 1 : 0 }}" data-factor="{{ $product->purchase_unit_factor }}" data-decimal="{{ $product->acceptsDecimalQuantity() ? '1' : '0' }}">
        {{ $product->name }} (SKU: {{ $product->sku ?? '-' }})
    </option>
    @endforeach
</template>

<!-- Add Product Modal -->
<div class="modal fade" id="add-purchase-product-modal" tabindex="-1" aria-labelledby="add-purchase-product-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="add-purchase-product-form" class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 id="add-purchase-product-title" class="modal-title fw-semibold">{{ __('messages.add_product') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.cancel') }}"></button>
            </div>
            <div id="purchase-product-draft" class="modal-body">
                <div class="mb-3">
                    <label for="purchase-draft-product" class="form-label small fw-medium">{{ __('messages.product') }}</label>
                    <select id="purchase-draft-product" class="form-select product-select" required></select>
                    <button type="button" class="btn btn-link btn-sm px-0 mt-1 purchase-register-product">
                        <i class="bi bi-plus-circle me-1"></i> {{ __('quick_product.missing') }}
                    </button>
                    <div class="selling-price-wrapper text-muted small mt-1" style="display: none;">{{ __('messages.selling_price') }}: <span class="selling-price-val"></span></div>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label for="purchase-draft-quantity" class="form-label small fw-medium">{{ __('messages.quantity') }}</label>
                        <input type="number" id="purchase-draft-quantity" class="form-control quantity" min="0.001" step="0.001" value="1" required>
                    </div>
                    <div class="col-6">
                        <label for="purchase-draft-unit" class="form-label small fw-medium">{{ __('messages.unit') }}</label>
                        <select id="purchase-draft-unit" class="form-select purchase-unit" required></select>
                    </div>
                    <div class="col-12">
                        <label for="purchase-draft-price" class="form-label small fw-medium">{{ __('messages.purchase_buying_price') }} ({{ business_setting('currency', 'TZS') }})</label>
                        <input type="number" id="purchase-draft-price" class="form-control unit-cost" min="0" step="0.000001" required>
                        <small class="purchase-cost-unit text-muted"></small>
                    </div>
                </div>
                <div class="purchase-serial-wrapper mt-3" hidden>
                    <label for="purchase-draft-serials" class="form-label small fw-medium">{{ __('serial_tracking.entries') }}</label>
                    <textarea id="purchase-draft-serials" class="form-control serial-entries" rows="4"></textarea>
                    <small class="text-muted">{{ __('serial_tracking.purchase_help') }}</small>
                </div>
                <div class="purchase-stock-preview small text-muted mt-2"></div>
                <div class="d-flex justify-content-between border-top pt-3 mt-3 fw-semibold">
                    <span>{{ __('messages.total') }}</span>
                    <span><span class="row-total">0.00</span> {{ business_setting('currency', 'TZS') }}</span>
                </div>
                <input type="hidden" class="total-input">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('messages.add_product') }}</button>
            </div>
        </form>
    </div>
</div>

<!-- Quick Supplier Modal -->
@if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_suppliers'))
<div class="modal fade" id="quick-supplier-modal" tabindex="-1" aria-labelledby="quick-supplier-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="quick-supplier-form" class="modal-content border-0 shadow" method="POST" action="{{ route('tenant.suppliers.store') }}">
            @csrf
            <input type="hidden" name="status" value="active">
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="quick-supplier-title">{{ __('quick_supplier.title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.cancel') }}"></button>
            </div>
            <div class="modal-body">
                <div id="quick-supplier-errors" class="alert alert-danger d-none py-2" role="alert"></div>
                <div class="mb-3">
                    <label for="quick-supplier-name" class="form-label small fw-medium">{{ __('messages.name') }} <span class="text-danger">*</span></label>
                    <input id="quick-supplier-name" name="name" class="form-control" maxlength="255" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="quick-supplier-phone" class="form-label small fw-medium">{{ __('quick_supplier.phone') }}</label>
                        <input id="quick-supplier-phone" name="phone" type="tel" class="form-control" maxlength="20">
                    </div>
                    <div class="col-sm-6">
                        <label for="quick-supplier-email" class="form-label small fw-medium">{{ __('quick_supplier.email') }}</label>
                        <input id="quick-supplier-email" name="email" type="email" class="form-control" maxlength="255">
                    </div>
                </div>
                <label for="quick-supplier-address" class="form-label small fw-medium">{{ __('messages.address') }}</label>
                <textarea id="quick-supplier-address" name="address" class="form-control" rows="2"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" id="quick-supplier-submit" class="btn btn-primary">{{ __('messages.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Quick Register Product Modal -->
<div class="modal fade" id="quick-product-modal" tabindex="-1" aria-labelledby="quick-product-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="quick-product-form" action="{{ route('tenant.products.quick-store') }}" method="POST">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branchId }}">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-semibold" id="quick-product-modal-title">{{ __('quick_product.title') }}</h5>
                        <p class="text-muted small mb-0">{{ __('quick_product.description') }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if(auth()->user()->business->supportsSerialTracking())
                        <div class="form-check mb-3">
                            <input type="checkbox" id="quick-product-serials" name="track_serials" value="1" class="form-check-input">
                            <label for="quick-product-serials" class="form-check-label">{{ __('serial_tracking.enable') }}</label>
                        </div>
                    @endif
                    <div class="alert alert-danger d-none py-2" id="quick-product-errors" role="alert"></div>
                    <div class="mb-3">
                        <label for="quick-product-name" class="form-label small fw-medium">{{ __('messages.product_name') }} <span class="text-danger">*</span></label>
                        <input id="quick-product-name" name="name" type="text" class="form-control" maxlength="255" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="quick-product-category" class="form-label small fw-medium">{{ __('messages.category') }} <span class="text-danger">*</span></label>
                            <select id="quick-product-category" name="category_id" class="form-select" required>
                                <option value="">{{ __('quick_product.select_category') }}</option>
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="quick-product-unit" class="form-label small fw-medium">{{ __('quick_product.stock_unit') }} <span class="text-danger">*</span></label>
                            <select id="quick-product-unit" name="unit_id" class="form-select" required>
                                <option value="">{{ __('quick_product.select_unit') }}</option>
                                @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->short_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="quick-product-buy-price" class="form-label small fw-medium">{{ __('messages.purchase_buying_price') }} <span class="text-danger">*</span></label>
                            <input id="quick-product-buy-price" name="buy_price" type="number" class="form-control" min="0" step="0.01" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="quick-product-sell-price" class="form-label small fw-medium">{{ __('messages.selling_price') }} <span class="text-danger">*</span></label>
                            <input id="quick-product-sell-price" name="sell_price" type="number" class="form-control" min="0" step="0.01" required>
                        </div>
                        <div class="col-12">
                            <label for="quick-product-barcode" class="form-label small fw-medium">Barcode <span class="text-muted fw-normal">({{ __('messages.optional') }})</span></label>
                            <input id="quick-product-barcode" name="barcode" type="text" class="form-control" maxlength="100">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-primary" id="quick-product-submit">
                        <i class="bi bi-check-lg me-1"></i> {{ __('quick_product.register_add') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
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
        const quickProductForm = document.getElementById('quick-product-form');
        const quickProductSubmit = document.getElementById('quick-product-submit');
        const quickProductErrors = document.getElementById('quick-product-errors');
        const quickRegisteredProducts = [];

        const dueAlertContainer = document.getElementById('due-alert-container');
        const dueAlertIcon = document.getElementById('due-alert-icon');
        const dueAlertText = document.getElementById('due-alert-text');

        const noteTextarea = document.getElementById('note-textarea');
        const charCounter = document.getElementById('char-counter');

        const currency = "{{ business_setting('currency', 'TZS') }}";
        let rowCount = 0;
        let payInFull = false;

        document.getElementById('pay-full').addEventListener('click', () => {
            payInFull = true;
            document.getElementById('pay-full').classList.add('active');
            document.getElementById('pay-later').classList.remove('active');
            calculateAll();
        });

        document.getElementById('pay-later').addEventListener('click', () => {
            payInFull = false;
            document.getElementById('pay-later').classList.add('active');
            document.getElementById('pay-full').classList.remove('active');
            paidAmountInput.value = 0;
            calculateAll();
        });

        paidAmountInput.addEventListener('input', () => {
            payInFull = false;
            document.getElementById('pay-full').classList.remove('active');
            document.getElementById('pay-later').classList.remove('active');
        });

        charCounter.textContent = `${noteTextarea.value.length} / 500`;

        // Initialize Select2 on Supplier
        if (window.jQuery && $.fn.select2) {
            $('#supplier-select').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }

        const quickSupplierForm = document.getElementById('quick-supplier-form');
        if (quickSupplierForm) {
            const supplierModal = document.getElementById('quick-supplier-modal');
            const supplierErrors = document.getElementById('quick-supplier-errors');
            const supplierSubmit = document.getElementById('quick-supplier-submit');
            let savingSupplier = false;

            supplierModal.addEventListener('shown.bs.modal', () => document.getElementById('quick-supplier-name').focus());
            supplierModal.addEventListener('hide.bs.modal', event => {
                if (savingSupplier) event.preventDefault();
            });
            supplierModal.addEventListener('hidden.bs.modal', () => {
                supplierErrors.textContent = '';
                supplierErrors.classList.add('d-none');
            });

            quickSupplierForm.addEventListener('submit', async event => {
                event.preventDefault();
                if (savingSupplier || !quickSupplierForm.reportValidity()) return;
                savingSupplier = true;
                supplierSubmit.disabled = true;
                supplierErrors.classList.add('d-none');
                try {
                    const response = await fetch(quickSupplierForm.action, {
                        method: 'POST',
                        body: new FormData(quickSupplierForm),
                        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.supplier?.id) {
                        const messages = Object.values(result.errors || {}).flat();
                        throw new Error(messages.length ? messages.join(' ') : (result.message || @json(__('quick_supplier.error'))));
                    }
                    const supplierSelect = document.getElementById('supplier-select');
                    supplierSelect.add(new Option(result.supplier.name, result.supplier.id, true, true));
                    if (window.jQuery && window.jQuery.fn.select2) {
                        window.jQuery(supplierSelect).trigger('change');
                    } else {
                        supplierSelect.dispatchEvent(new Event('change', {bubbles: true}));
                    }
                    quickSupplierForm.reset();
                    savingSupplier = false;
                    bootstrap.Modal.getOrCreateInstance(supplierModal).hide();
                } catch (error) {
                    supplierErrors.textContent = error.message || @json(__('quick_supplier.error'));
                    supplierErrors.classList.remove('d-none');
                } finally {
                    savingSupplier = false;
                    supplierSubmit.disabled = false;
                }
            });
        }

        // Note character counter
        noteTextarea.addEventListener('input', function() {
            charCounter.textContent = `${this.value.length} / 500`;
        });

        @include('tenant.purchases.partials.unit-script')

        function appendQuickProductOption(select, product) {
            const option = new Option(`${product.name} (SKU: ${product.sku || '-'})`, product.id);
            option.dataset.price = product.buy_price;
            option.dataset.sellPrice = product.sell_price;
            option.dataset.baseUnitId = product.unit_id;
            option.dataset.baseUnit = product.unit_short_name || product.unit_name || 'unit';
            option.dataset.purchaseUnitId = product.purchase_unit_id || '';
            option.dataset.purchaseUnit = product.purchase_unit_short_name || product.purchase_unit_name || '';
            option.dataset.factor = product.purchase_unit_factor || 1;
            option.dataset.decimal = product.allows_decimal ? '1' : '0';
            option.dataset.trackSerials = product.track_serials ? '1' : '0';
            select.add(option);
        }

        // Dynamic products selector
        function addPurchaseItemRow() {
            const row = document.createElement('tr');
            row.className = 'item-row';
            row.innerHTML = `
                <td class="ps-4">
                    <select name="items[${rowCount}][product_id]" class="form-select product-select select2" required style="font-size: 0.88rem;">
                        ${document.getElementById('purchase-product-options').innerHTML}
                    </select>
                    <div class="purchase-serial-wrapper mt-2" hidden>
                        <label class="small text-muted">{{ __('serial_tracking.entries') }}
                            <textarea name="items[${rowCount}][serial_entries]" class="form-control form-control-sm serial-entries" rows="3"></textarea>
                        </label>
                    </div>
                    <div class="mt-1 ms-1 text-muted selling-price-wrapper" style="display: none; font-size: 0.75rem;">
                        {{ __('messages.selling_price') }}: <span class="fw-bold text-success selling-price-val">0.00</span> ${currency}
                    </div>
                </td>
                <td class="text-center" data-label="{{ __('messages.quantity') }}">
                    <div class="qty-input-group mx-auto">
                        <button type="button" class="qty-btn qty-minus">-</button>
                        <input type="number" name="items[${rowCount}][quantity]" class="qty-val quantity" aria-label="{{ __('messages.quantity') }}" inputmode="decimal" step="0.001" min="0.001" value="1" required>
                        <button type="button" class="qty-btn qty-plus">+</button>
                    </div>
                    <select name="items[${rowCount}][unit_id]" class="form-select form-select-sm purchase-unit mt-2" aria-label="Purchase unit"></select>
                    <small class="purchase-stock-preview text-muted d-block mt-1"></small>
                </td>
                <td data-label="{{ __('messages.purchase_buying_price') }}">
                    <input type="number" name="items[${rowCount}][buy_price]" class="form-control unit-cost text-end" step="0.000001" min="0" required style="font-size: 0.88rem;">
                    <small class="purchase-cost-unit text-muted"></small>
                </td>
                <td data-label="{{ __('messages.total') }}: " class="text-end fw-semibold text-dark" style="font-size: 0.88rem;">
                    <span class="row-total">0.00</span>
                    <input type="hidden" name="items[${rowCount}][total]" class="total-input">
                </td>
                <td class="text-end pe-4">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-item" aria-label="{{ __('messages.purchase_remove_product') }}" title="{{ __('messages.purchase_remove_product') }}" style="min-width:32px; min-height:32px; padding: 2px 6px;">
                        <i class="bi bi-trash3"></i>
                    </button>
                </td>
            `;
            quickRegisteredProducts.forEach(product => appendQuickProductOption(row.querySelector('.product-select'), product));
            itemsBody.appendChild(row);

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
            rowCount++;
            updateUIState();
            return row;
        }

        const purchaseProductModal = document.getElementById('add-purchase-product-modal');
        const purchaseProductForm = document.getElementById('add-purchase-product-form');
        const productDraft = document.getElementById('purchase-product-draft');
        const draftProductSelect = productDraft.querySelector('.product-select');
        draftProductSelect.innerHTML = document.getElementById('purchase-product-options').innerHTML;

        const quickProductModal = document.getElementById('quick-product-modal');
        let returnToProductDraft = false;
        let productSearchTerm = '';

        function openQuickProductRegistration(name = '') {
            returnToProductDraft = true;
            quickProductErrors.classList.add('d-none');
            if (name.trim()) document.getElementById('quick-product-name').value = name.trim().slice(0, 255);
            if (window.jQuery && $.fn.select2) $(draftProductSelect).select2('close');
            purchaseProductModal.addEventListener('hidden.bs.modal', () => {
                bootstrap.Modal.getOrCreateInstance(quickProductModal).show();
            }, {once: true});
            bootstrap.Modal.getOrCreateInstance(purchaseProductModal).hide();
        }

        purchaseProductModal.addEventListener('click', event => {
            if (event.target.closest('.purchase-register-product')) openQuickProductRegistration(productSearchTerm);
        });
        quickProductModal.addEventListener('shown.bs.modal', () => document.getElementById('quick-product-name').focus());
        quickProductModal.addEventListener('hide.bs.modal', event => {
            if (quickProductSubmit.disabled) event.preventDefault();
        });
        quickProductModal.addEventListener('hidden.bs.modal', () => {
            if (returnToProductDraft) {
                returnToProductDraft = false;
                bootstrap.Modal.getOrCreateInstance(purchaseProductModal).show();
            }
        });

        if (window.jQuery && $.fn.select2) {
            // A registration result behaves like a normal Select2 option, including Enter.
            // Prevent selecting it until the server has created a real product ID.
            $(draftProductSelect).select2({
                theme: 'bootstrap-5', width: '100%', dropdownParent: $(purchaseProductModal),
                placeholder: @json(__('messages.search_and_select_product')),
                tags: true,
                createTag: params => {
                    const name = (params.term || '').trim();
                    productSearchTerm = name;
                    const normalize = value => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase();
                    const exists = [...draftProductSelect.options].some(option =>
                        option.value && !option.hasAttribute('data-select2-tag') &&
                        normalize(option.textContent.replace(/\s*\(SKU:.*\)\s*$/, '')) === normalize(name)
                    );
                    if (!name || name.length > 255 || exists) return null;
                    return {
                        id: '__register_product__', text: name,
                        registerProduct: true
                    };
                },
                insertTag: (results, tag) => results.push(tag),
                templateResult: result => {
                    if (!result.registerProduct) return result.text;
                    const content = $('<span>', {class: 'd-flex align-items-center gap-2 text-primary'});
                    $('<i>', {class: 'bi bi-plus-circle', 'aria-hidden': 'true'}).appendTo(content);
                    $('<span>').text(@json(__('quick_product.create_named')).replace(':name', () => result.text)).appendTo(content);
                    return content;
                }
            })
                .on('select2:selecting', event => {
                    const result = event.params.args.data;
                    if (!result.registerProduct) return;
                    event.preventDefault();
                    openQuickProductRegistration(result.text);
                })
                .on('select2:open', () => {
                    const search = purchaseProductModal.querySelector('.select2-search__field');
                    if (search) {
                        search.focus();
                        search.oninput = () => { productSearchTerm = search.value; };
                    }
                })
                .on('change', () => configurePurchaseUnits(productDraft));

            // Searchable category and unit lists stay within the registration modal.
            $('#quick-product-category, #quick-product-unit').each(function() {
                $(this).select2({
                    theme: 'bootstrap-5', width: '100%',
                    dropdownParent: $(quickProductModal),
                    placeholder: this.options[0].textContent
                });
            });
        } else {
            draftProductSelect.addEventListener('change', () => configurePurchaseUnits(productDraft));
        }
        productDraft.querySelector('.purchase-unit').addEventListener('change', () => updatePurchaseUnit(productDraft));
        productDraft.addEventListener('input', () => calculateRowTotal(productDraft));

        addItemBtn.addEventListener('click', () => {
            productSearchTerm = '';
            purchaseProductForm.reset();
            draftProductSelect.value = '';
            productDraft.querySelector('.purchase-unit').replaceChildren();
            productDraft.querySelector('.purchase-stock-preview').textContent = '';
            productDraft.querySelector('.purchase-cost-unit').textContent = '';
            productDraft.querySelector('.selling-price-wrapper').style.display = 'none';
            productDraft.querySelector('.row-total').textContent = '0.00';
            productDraft.querySelector('.purchase-serial-wrapper').hidden = true;
            if (window.jQuery && $.fn.select2) $(draftProductSelect).trigger('change.select2');
            bootstrap.Modal.getOrCreateInstance(purchaseProductModal).show();
        });

        purchaseProductModal.addEventListener('shown.bs.modal', () => {
            if (window.jQuery && $.fn.select2) $(draftProductSelect).select2('open');
            else draftProductSelect.focus();
        });

        purchaseProductForm.addEventListener('submit', event => {
            event.preventDefault();
            if (!purchaseProductForm.reportValidity()) return;
            const row = addPurchaseItemRow();
            const select = row.querySelector('.product-select');
            select.value = draftProductSelect.value;
            row.querySelector('.serial-entries').value = productDraft.querySelector('.serial-entries').value;
            row.querySelector('.quantity').value = productDraft.querySelector('.quantity').value;
            configurePurchaseUnits(row, productDraft.querySelector('.purchase-unit').value, productDraft.querySelector('.unit-cost').value);
            if (window.jQuery && $.fn.select2) $(select).trigger('change.select2');
            updateUIState();
            bootstrap.Modal.getInstance(purchaseProductModal).hide();
        });

        purchaseProductModal.addEventListener('hidden.bs.modal', () => addItemBtn.focus());

        quickProductForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            if (quickProductSubmit.disabled) return;
            quickProductErrors.classList.add('d-none');
            quickProductErrors.textContent = '';
            quickProductSubmit.disabled = true;

            try {
                const response = await fetch(quickProductForm.action, {
                    method: 'POST',
                    body: new FormData(quickProductForm),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const result = await response.json();

                if (!response.ok) {
                    const messages = Object.values(result.errors || {}).flat();
                    throw new Error(messages.length ? messages.join(' ') : (result.message || @json(__('quick_product.failed'))));
                }

                const product = result.product;
                quickRegisteredProducts.push(product);
                appendQuickProductOption(draftProductSelect, product);
                itemsBody.querySelectorAll('.product-select').forEach(select => appendQuickProductOption(select, product));

                const row = addPurchaseItemRow();
                const productSelect = row.querySelector('.product-select');
                productSelect.value = String(product.id);
                configurePurchaseUnits(row, product.unit_id, product.buy_price);
                if (window.jQuery && $.fn.select2) $(productSelect).trigger('change.select2');
                updateUIState();

                quickProductForm.reset();
                if (window.jQuery && $.fn.select2) $('#quick-product-category, #quick-product-unit').trigger('change.select2');
                returnToProductDraft = false;
                quickProductSubmit.disabled = false;
                bootstrap.Modal.getOrCreateInstance(quickProductModal).hide();
            } catch (error) {
                quickProductErrors.textContent = error.message || @json(__('quick_product.failed'));
                quickProductErrors.classList.remove('d-none');
            } finally {
                quickProductSubmit.disabled = false;
            }
        });

        itemsBody.addEventListener('focusin', event => {
            if (event.target.matches('.quantity, .unit-cost')) event.target.select();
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

            if (payInFull) paidAmountInput.value = Math.max(0, grandTotal).toFixed(2);
            const paid = parseFloat(paidAmountInput.value) || 0;
            const due = grandTotal - paid;

            updateDueAlert(grandTotal, paid, due);
        }

        function updateDueAlert(grandTotal, paid, due) {
            const totalRows = itemsBody.querySelectorAll('.item-row').length;

            if (totalRows === 0) {
                dueAlertIcon.className = "bi bi-info-circle text-muted";
                dueAlertText.innerHTML = "{{ __('messages.you_havent_added_any_items_yet') }}";
                dueAlertText.className = "small text-muted";
                return;
            }

            if (due > 0.005) {
                dueAlertIcon.className = "bi bi-exclamation-circle text-danger";
                dueAlertText.innerHTML = `{{ __('messages.balance_due') }}: <strong class="text-danger">${due.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}</strong>`;
                dueAlertText.className = "small fw-medium";
            } else {
                dueAlertIcon.className = "bi bi-check-circle text-success";
                dueAlertText.innerHTML = "{{ __('messages.paid_in_full') }}";
                dueAlertText.className = "small fw-semibold text-success";
            }
        }

        function updateUIState() {
            const rows = itemsBody.querySelectorAll('.item-row');
            const selectedCount = [...rows].filter(row => row.querySelector('.product-select').value).length;
            document.getElementById('purchase-item-count').textContent = `${selectedCount} {{ __('messages.products') }}`;
            if (rows.length > 0) {
                if (placeholder) placeholder.style.display = 'none';
                submitPurchaseBtns.forEach(btn => btn.disabled = selectedCount === 0);
            } else {
                if (placeholder) placeholder.style.display = '';
                submitPurchaseBtns.forEach(btn => btn.disabled = true);
            }
            calculateAll();
        }

        $(itemsBody).on('change', '.product-select', updateUIState);
        const previousItems = @json($previousPurchaseItems);
        if (previousItems.length) {
            previousItems.forEach(item => {
                const row = addPurchaseItemRow();
                row.querySelector('.product-select').value = item.product_id;
                row.querySelector('.quantity').value = item.quantity;
                row.querySelector('.serial-entries').value = item.serial_entries || '';
                configurePurchaseUnits(row, item.unit_id ?? null, item.buy_price ?? null);
                $(row.querySelector('.product-select')).trigger('change.select2');
            });
        }
        updateUIState();
    });
</script>
@endpush
