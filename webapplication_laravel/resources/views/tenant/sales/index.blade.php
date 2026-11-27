@extends('layouts.business')



@section('title', __('messages.sales_mgmt'))



@section('content')

@php

    $canDeleteSales = auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('delete_sales');

    $profitShareEnabled = (bool) business_setting('profit_share_enabled', 0);

    $profitSharePercentage = (float) business_setting('profit_share_percentage', 0);

@endphp

<style>
    .sales-index-page {
        width: 100%;
        margin: 0;
    }

    .sales-index-page .page-actions .btn {
        border-color: #d8e1ef !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04) !important;
        font-size: 13px !important;
        min-height: 38px;
    }

    .sales-index-page .page-actions .btn.new-sale-action {
        min-height: 38px;
        min-width: 128px;
        padding: 8px 18px !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        background: #1264f4 !important;
        border: 2px solid #4488ff !important;
        color: #fff !important;
        box-shadow: 0 4px 14px rgba(18, 100, 244, .28) !important;
        justify-content: center;
    }
    .sales-index-page .page-actions .btn.new-sale-action:hover {
        background: #0f54d1 !important;
    }
    .sales-index-page .page-actions .btn.new-sale-action:focus-visible {
        outline: 3px solid #93c5fd;
        outline-offset: 3px;
    }
    .sales-index-page .sales-document-tabs .btn-primary {
        background: #1264f4 !important;
        color: #fff !important;
    }


    .sales-index-page .sales-page-header h3 { font-size: 24px !important; }
    .sales-index-page .sales-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 14px;
    }
    .sales-index-page .sales-toolbar .sales-document-tabs { margin: 0 !important; }
    .sales-index-page .sales-toolbar .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 8px 16px !important;
        font-size: 13px !important;
        line-height: 20px;
        white-space: nowrap;
    }
    .sales-index-page .sales-toolbar .page-actions { margin-left: auto; }
    .sales-index-page .sales-toolbar .page-actions .btn.new-sale-action {
        min-width: auto;
        border-width: 1px !important;
        box-shadow: none !important;
    }
    @media (max-width: 575.98px) {
        .sales-index-page .sales-toolbar { align-items: stretch; gap: 10px; }
        .sales-index-page .sales-toolbar .sales-document-tabs,
        .sales-index-page .sales-toolbar .page-actions { width: 100%; margin-left: 0; }
        .sales-index-page .sales-toolbar .sales-document-tabs .btn { flex: 1 1 auto; padding: 7px 10px !important; }
        .sales-index-page .sales-toolbar .page-actions > * { flex: 1; }
        .sales-index-page .sales-toolbar .page-actions .btn { width: 100%; }
    }

    .sales-index-page .summary-card {
        border: 1px solid #e2e8f0 !important;
        border-radius: 0 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04) !important;
        transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    .sales-index-page .summary-card:hover {
        border-color: #cbd5e1 !important;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .06) !important;
        transform: translateY(-1px);
    }

    .sales-index-page .summary-card .card-body {
        padding: 12px !important;
    }

    .sales-index-page .summary-icon {
        border-radius: 0 !important;
        height: 40px !important;
        width: 40px !important;
    }

    .sales-index-page .summary-icon i {
        font-size: 1.15rem !important;
    }

    .sales-index-page .summary-card h3 {
        font-size: 19px !important;
        letter-spacing: -.02em;
        line-height: 1.1;
    }

    .sales-index-page .summary-card span {
        font-size: 10px !important;
        letter-spacing: .04em !important;
    }

    .sales-index-page .filter-panel,
    .sales-index-page .sales-table-card {
        border: 1px solid #e2e8f0 !important;
        border-radius: 0 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04) !important;
    }

    .sales-index-page .filter-panel .card-body {
        padding: 10px 12px !important;
    }

    .sales-index-page .filter-panel select,
    .sales-index-page .filter-panel input,
    .sales-index-page .table-filter-head input {
        border-color: #d8e1ef !important;
        box-shadow: none !important;
    }

    .sales-index-page .sales-table {
        border-collapse: separate;
        border-spacing: 0 8px;
        display: block;
        font-size: 11.5px;
        width: 100%;
    }

    .sales-index-page .table-responsive {
        overflow-x: hidden;
    }

    .sales-index-page .sales-table tfoot {
        display: none;
    }

    .sales-index-page .sales-table thead:first-child {
        display: block;
        padding: 10px 10px 0;
    }

    .sales-index-page .sales-table thead:first-child tr {
        align-items: center;
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 10px;
        display: grid;
        gap: 8px;
        grid-template-columns: 28px 36px minmax(92px, .75fr) minmax(130px, 1fr) minmax(145px, 1.25fr) minmax(95px, .75fr) minmax(100px, .8fr) minmax(100px, .8fr) minmax(105px, .85fr) 76px 32px;
        padding: 8px 12px;
    }

    .sales-index-page .sales-table.no-bulk thead:first-child tr {
        grid-template-columns: 36px minmax(92px, .75fr) minmax(130px, 1fr) minmax(145px, 1.25fr) minmax(95px, .75fr) minmax(100px, .8fr) minmax(100px, .8fr) minmax(105px, .85fr) 76px 32px;
    }

    .sales-index-page .sales-table tbody {
        display: block;
        padding: 8px 10px 12px;
    }

    .sales-index-page .sales-table thead:first-child th {
        background: #f8fafc;
        border-bottom: 0;
        color: #64748b !important;
        display: block;
        font-size: 9px !important;
        letter-spacing: .04em !important;
        line-height: 1.2;
        min-width: 0;
        padding: 0 !important;
        white-space: normal;
    }

    .sales-index-page .sales-table tbody tr {
        align-items: center;
        background: #ffffff;
        border: 1px solid #edf2f7;
        border-radius: 10px;
        display: grid;
        gap: 8px;
        grid-template-columns: 28px 36px minmax(92px, .75fr) minmax(130px, 1fr) minmax(145px, 1.25fr) minmax(95px, .75fr) minmax(100px, .8fr) minmax(100px, .8fr) minmax(105px, .85fr) 76px 32px;
        margin-bottom: 8px;
        padding: 10px 12px;
        transition: background-color .16s ease;
    }

    .sales-index-page .sales-table.no-bulk tbody tr {
        grid-template-columns: 36px minmax(92px, .75fr) minmax(130px, 1fr) minmax(145px, 1.25fr) minmax(95px, .75fr) minmax(100px, .8fr) minmax(100px, .8fr) minmax(105px, .85fr) 76px 32px;
    }

    .sales-index-page .sales-table tbody tr:hover {
        background: #f8fafc;
    }

    .sales-index-page .sales-table tbody td {
        border-bottom: 0;
        display: block;
        line-height: 1.25;
        min-width: 0;
        padding: 0 !important;
        word-break: normal;
    }

    .sales-index-page .sales-table tbody td > * {
        min-width: 0;
    }

    .sales-index-page .sales-table tbody tr .d-none {
        display: none !important;
    }

    .sales-index-page .sales-table thead:first-child tr .d-none {
        display: none !important;
    }

    .sales-index-page .table-filter-head th {
        background: #ffffff !important;
    }

    .sales-index-page .table-filter-head,
    .sales-index-page .table-filter-head tr,
    .sales-index-page .table-filter-head th {
        display: block;
        width: 100%;
    }

    .sales-index-page .sale-primary-link {
        color: #1264f4 !important;
        font-size: 13px !important;
        font-weight: 800 !important;
    }

    .sales-index-page .smart-subtext {
        color: #64748b;
        display: block;
        font-size: 10px;
        margin-top: 2px;
    }

    .sales-index-page .money-main {
        font-size: 11.5px !important;
        white-space: normal;
    }

    .sales-index-page .smart-label {
        color: #94a3b8;
        display: block;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: .05em;
        margin-bottom: 2px;
        text-transform: uppercase;
    }

    .sales-index-page .compact-badge {
        font-size: 9.5px !important;
        padding: 4px 7px !important;
        white-space: normal;
    }

    @media (max-width: 1199.98px) {
        .sales-index-page .sales-table thead:first-child tr,
        .sales-index-page .sales-table tbody tr,
        .sales-index-page .sales-table.no-bulk thead:first-child tr,
        .sales-index-page .sales-table.no-bulk tbody tr {
            grid-template-columns: 36px minmax(120px, 1fr) minmax(150px, 1fr) minmax(150px, 1.2fr) minmax(100px, .8fr) minmax(100px, .8fr);
        }

        .sales-index-page .sales-table.has-bulk thead:first-child tr,
        .sales-index-page .sales-table.has-bulk tbody tr {
            grid-template-columns: 28px 36px minmax(120px, 1fr) minmax(150px, 1fr) minmax(150px, 1.2fr) minmax(100px, .8fr) minmax(100px, .8fr);
        }

        .sales-index-page .sales-table thead:first-child th:nth-last-child(-n+4),
        .sales-index-page .sales-table tbody td:nth-last-child(-n+4) {
            display: none !important;
        }

        .sales-index-page .sales-table tbody td.sale-actions {
            display: flex !important;
            grid-column: 1 / -1;
            justify-content: flex-end;
        }
    }

    @media (max-width: 767.98px) {
        .sales-index-page .sales-table thead:first-child {
            display: none;
        }

        .sales-index-page .sales-table tbody tr,
        .sales-index-page .sales-table.has-bulk tbody tr,
        .sales-index-page .sales-table.no-bulk tbody tr {
            grid-template-columns: 1fr;
        }

        .sales-index-page .sales-table tbody td,
        .sales-index-page .money-main,
        .sales-index-page .sales-table tbody td.text-end,
        .sales-index-page .sales-table tbody td.text-center {
            text-align: left !important;
        }
    }

    .sales-index-page tfoot td {
        background: #f8fafc;
        border-top: 1px solid #dbe4ef !important;
    }

    html[data-bs-theme="dark"] .sales-index-page {
        --sales-surface: #101b30;
        --sales-raised: #17253d;
        --sales-border: #2b3b55;
        --sales-text: #e5edf7;
        --sales-muted: #a7b8ce;
    }

    html[data-bs-theme="dark"] .sales-index-page .summary-card,
    html[data-bs-theme="dark"] .sales-index-page .filter-panel,
    html[data-bs-theme="dark"] .sales-index-page .sales-table-card {
        background: var(--sales-surface) !important;
        border-color: var(--sales-border) !important;
        box-shadow: none !important;
    }

    html[data-bs-theme="dark"] .sales-index-page .sales-table thead,
    html[data-bs-theme="dark"] .sales-index-page .sales-table thead:first-child tr,
    html[data-bs-theme="dark"] .sales-index-page .sales-table thead:first-child th,
    html[data-bs-theme="dark"] .sales-index-page tfoot td {
        background: var(--sales-raised) !important;
        border-color: var(--sales-border) !important;
    }

    html[data-bs-theme="dark"] .sales-index-page .sales-table thead:first-child th {
        color: #c4d2e5 !important;
        font-size: 10px !important;
        border-bottom: 0 !important;
    }

    html[data-bs-theme="dark"] .sales-index-page .table-filter-head,
    html[data-bs-theme="dark"] .sales-index-page .table-filter-head tr,
    html[data-bs-theme="dark"] .sales-index-page .table-filter-head th {
        background: var(--sales-surface) !important;
        border-color: var(--sales-border) !important;
    }

    html[data-bs-theme="dark"] .sales-index-page .sales-table tbody tr {
        background: var(--sales-surface) !important;
        border-color: var(--sales-border) !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .sales-table tbody tr:hover {
        background: var(--sales-raised) !important;
        border-color: #435b7c !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .sales-table tbody td {
        color: var(--sales-text);
        font-size: 12px;
    }
    html[data-bs-theme="dark"] .sales-index-page .text-secondary {
        color: #d3deed !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .smart-subtext,
    html[data-bs-theme="dark"] .sales-index-page .smart-label,
    html[data-bs-theme="dark"] .sales-index-page .text-muted {
        color: var(--sales-muted) !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .smart-subtext { font-size: 11px; }
    html[data-bs-theme="dark"] .sales-index-page .smart-label { font-size: 10px; }
    html[data-bs-theme="dark"] .sales-index-page .money-main { font-size: 13px !important; }
    html[data-bs-theme="dark"] .sales-index-page .sale-primary-link,
    html[data-bs-theme="dark"] .sales-index-page .text-primary {
        color: #93c5fd !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .text-success { color: #6ee7b7 !important; }
    html[data-bs-theme="dark"] .sales-index-page .text-danger { color: #fda4af !important; }
    html[data-bs-theme="dark"] .sales-index-page .profit-share-value { color: #d8b4fe !important; }

    html[data-bs-theme="dark"] .sales-index-page .page-actions .btn,
    html[data-bs-theme="dark"] .sales-index-page .dropdown-menu,
    html[data-bs-theme="dark"] .sales-index-page .border,
    html[data-bs-theme="dark"] .sales-index-page .border-bottom {
        border-color: var(--sales-border) !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .page-actions .btn:not(.btn-primary) {
        color: var(--sales-text) !important;
        background: var(--sales-surface) !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .page-actions .btn:not(.btn-primary):hover {
        background: var(--sales-raised) !important;
        border-color: #6683a8 !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .form-control,
    html[data-bs-theme="dark"] .sales-index-page .form-select,
    html[data-bs-theme="dark"] .sales-index-page .input-group-text,
    html[data-bs-theme="dark"] .sales-index-page .form-check-input {
        background-color: #0b1426 !important;
        border-color: #435b7c !important;
        color: var(--sales-text) !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .form-control::placeholder { color: var(--sales-muted) !important; }
    html[data-bs-theme="dark"] .sales-index-page .form-control:focus,
    html[data-bs-theme="dark"] .sales-index-page .form-select:focus {
        border-color: #93c5fd !important;
        box-shadow: 0 0 0 3px rgba(147, 197, 253, .15) !important;
    }
    html[data-bs-theme="dark"] .sales-index-page .form-check-input:checked { background-color: #2563eb !important; }
    html[data-bs-theme="dark"] .sales-index-page .summary-icon { background: #1e3357 !important; color: #93c5fd !important; }
    html[data-bs-theme="dark"] .sales-index-page .summary-icon--gross { background: #153b36 !important; color: #6ee7b7 !important; }
    html[data-bs-theme="dark"] .sales-index-page .summary-icon--net { background: #302449 !important; color: #d8b4fe !important; }
    html[data-bs-theme="dark"] .sales-index-page .summary-icon--tax,
    html[data-bs-theme="dark"] .sales-index-page .summary-icon--charges { background: #3c2b20 !important; color: #fdba74 !important; }
    html[data-bs-theme="dark"] .sales-index-page .sale-status-badge.status-success { background: #153b36 !important; color: #6ee7b7 !important; }
    html[data-bs-theme="dark"] .sales-index-page .sale-status-badge.status-warning { background: #3c301c !important; color: #fcd34d !important; }
    html[data-bs-theme="dark"] .sales-index-page .sale-status-badge.status-danger { background: #422433 !important; color: #fda4af !important; }
    html[data-bs-theme="dark"] .sales-index-page .sale-status-badge.status-info { background: #19374a !important; color: #7dd3fc !important; }
    html[data-bs-theme="dark"] .sales-index-page .sale-status-badge.status-secondary { background: #28364b !important; color: #d3deed !important; }
    .sales-index-page.sales-index-page,
    .sales-index-page.sales-index-page *,
    .sales-index-page.sales-index-page *::before,
    .sales-index-page.sales-index-page *::after,
    #bulkDeleteConfirmModal, #bulkDeleteConfirmModal *,
    #deleteSaleConfirmModal, #deleteSaleConfirmModal *,
    #convertProformaModal, #convertProformaModal * {
        border-radius: 0 !important;
    }
</style>

<div class="sales-index-page">

<!-- Page Header -->

<div class="sales-page-header mb-3">

    <div>

        <h3 class="mb-1 fw-bold text-dark" style="font-size: 26px; letter-spacing: -0.5px;">{{ $isProformaList ? 'Proforma Invoices' : ($isReturnedList ? __('sales_returns.returned_sales') : __('messages.sales_records')) }}</h3>

        <p class="text-muted mb-0" style="font-size: 14px;">{{ $isProformaList ? 'Quotations awaiting conversion to sales.' : ($isReturnedList ? __('sales_returns.help') : __('messages.track_manage_sales')) }}</p>

    </div>

    <div class="sales-toolbar">
        @include('tenant.sales.partials.document-tabs', ['salesListRoute' => 'tenant.sales.index'])

    <div class="page-actions d-flex align-items-center gap-2 flex-wrap">

        @if(!$isProformaList && !$isReturnedList)
        <a href="{{ route('tenant.sales.index', array_merge(request()->except(['page', 'days_page', 'export']), ['view' => 'daily_paid'])) }}" class="btn btn-outline-primary rounded-pill px-4 py-2 d-flex align-items-center gap-2">
            <i class="bi bi-calendar3" aria-hidden="true"></i> {{ __('daily_paid.button') }}
        </a>
        @endif

        <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary new-sale-action rounded-pill px-4 py-2 d-flex align-items-center gap-2" style="background-color: #1264f4; border-color: #1264f4; font-weight: 600; font-size: 13.5px; box-shadow: 0 1px 2px rgba(16,24,40,0.05); transition: all 0.2s;" onmouseover="this.style.backgroundColor='#0f54d1';" onmouseout="this.style.backgroundColor='#1264f4';">

            <i class="bi bi-plus-lg"></i> {{ __('messages.new_sale') ?? 'New Sale' }}

        </a>

        @if(!$isProformaList)
        <div class="dropdown">
            <button type="button" id="salesExportMenu" class="btn btn-outline-primary rounded-pill px-4 py-2 bg-white dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download fs-5" aria-hidden="true"></i> Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow rounded-3 p-2" aria-labelledby="salesExportMenu">
                <li>
                    <a href="{{ route('tenant.sales.index', array_merge(request()->except(['page', 'export']), ['export' => 'pdf'])) }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" target="_blank" rel="noopener">
                        <i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i> PDF
                    </a>
                </li>
                <li>
                    <a href="{{ route('tenant.sales.index', array_merge(request()->except(['page', 'export']), ['export' => 'excel'])) }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i> Excel
                    </a>
                </li>
            </ul>
        </div>



        @endif


    </div>

</div>

</div>




@if(!$isProformaList)
<!-- Summary Cards Row -->

<div class="row g-2 mb-3">

    <!-- Total Quantity Sold Card -->

    <div class="col-6 col-xl">

        <div class="summary-card card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">

            <div class="card-body p-4 d-flex align-items-center gap-3">

                <div class="summary-icon summary-icon--quantity rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #edf4ff; color: #1264f4; flex-shrink: 0;">

                    <i class="bi bi-cart3 fs-3"></i>

                </div>

                <div>

                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.total_qty_sold') ?? 'TOTAL QUANTITY SOLD' }}</span>

                    <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($totalQuantitySold) }}</h3>

                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ __('messages.items') ?? 'Items' }}</small>

                </div>

            </div>

        </div>

    </div>



    <!-- Gross Total Card -->

    <div class="col-6 col-xl">

        <div class="summary-card card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">

            <div class="card-body p-4 d-flex align-items-center gap-3">

                <div class="summary-icon summary-icon--gross rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #e8faf5; color: #08a66c; flex-shrink: 0;">

                    <i class="bi bi-graph-up-arrow fs-4"></i>

                </div>

                <div>

                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.gross_total') ?? 'GROSS TOTAL' }}</span>

                    <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($totalSalesAmount, 2) }}</h3>

                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ business_setting('currency', 'TZS') }}</small>

                </div>

            </div>

        </div>

    </div>



    <!-- Net Total Card -->

    <div class="col-6 col-xl">

        <div class="summary-card card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">

            <div class="card-body p-4 d-flex align-items-center gap-3">

                <div class="summary-icon summary-icon--net rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #f1ecff; color: #7447ea; flex-shrink: 0;">

                    <i class="bi bi-wallet2 fs-4"></i>

                </div>

                <div>

                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.net_total') ?? 'NET TOTAL' }}</span>

                    <h3 class="mb-0 fw-extrabold text-primary" style="font-weight: 800; font-size: 24px; color: #1264f4;">{{ number_format($netSalesAmount, 2) }}</h3>

                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ business_setting('currency', 'TZS') }}</small>

                </div>

            </div>

        </div>

    </div>



    <!-- Total Tax Card -->

    <div class="col-6 col-xl">

        <div class="summary-card card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">

            <div class="card-body p-4 d-flex align-items-center gap-3">

                <div class="summary-icon summary-icon--tax rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #fff4eb; color: #fd7e14; flex-shrink: 0;">

                    <i class="bi bi-percent fs-4"></i>

                </div>

                <div>

                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.total_tax') ?? 'TOTAL TAX' }}</span>

                    <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($totalTaxAmount, 2) }}</h3>

                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ business_setting('currency', 'TZS') }}</small>

                </div>

            </div>

        </div>

    </div>

    <!-- Additional Charges Card -->

    <div class="col-6 col-xl">

        <div class="summary-card card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">

            <div class="card-body p-4 d-flex align-items-center gap-3">

                <div class="summary-icon summary-icon--charges rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #fff7ed; color: #ea580c; flex-shrink: 0;">

                    <i class="bi bi-receipt-cutoff fs-4"></i>

                </div>

                <div>

                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.additional_charges') ?? 'ADDITIONAL CHARGES' }}</span>

                    <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($totalAdditionalCharges ?? 0, 2) }}</h3>

                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ business_setting('currency', 'TZS') }}</small>

                </div>

            </div>

        </div>

    </div>

</div>



<div class="row g-3 mb-3">
    <div class="col-6">
        <div class="summary-card card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <span class="text-uppercase text-muted fw-bold d-block mb-1">{{ __('messages.collected') }}</span>
                <h3 class="mb-0 fw-bold text-success">{{ number_format($totalPaidAmount, 2) }}</h3>
                <small class="text-muted">{{ business_setting('currency', 'TZS') }}</small>
            </div>
        </div>
    </div>
    <div class="col-6">
        <a href="{{ route('tenant.sales.due', request()->only(['branch_id', 'date_range'])) }}" class="summary-card card border-0 shadow-sm rounded-4 text-decoration-none">
            <div class="card-body p-4">
                <span class="text-uppercase text-muted fw-bold d-inline-flex align-items-center gap-2 mb-1">
                    @if(($totalDueAmount ?? 0) > 0)
                        <span class="due-blink-dot" aria-hidden="true"></span>
                    @endif
                    {{ __('messages.outstanding_due') }} <i class="bi bi-arrow-right"></i>
                </span>
                <h3 class="mb-0 fw-bold text-danger">{{ number_format($totalDueAmount, 2) }}</h3>
                <small class="text-muted">{{ business_setting('currency', 'TZS') }}</small>
            </div>
        </a>
    </div>
</div>
@else
<div class="alert alert-info">Proforma invoices are quotations. They are excluded from sales totals until converted to a sale.</div>
@endif

<!-- Filters Card Row -->

<div class="filter-panel card border-0 shadow-sm mb-3 rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">

    <div class="card-body p-3">

        @if($selectedSeller ?? null)
            <div class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span>{{ __('hr.profile_sales_for', ['name' => $selectedSeller->name]) }}</span>
                <a href="{{ route('tenant.sales.index') }}" class="btn btn-sm btn-outline-primary">{{ __('hr.profile_show_everyone_sales') }}</a>
            </div>
        @endif
        <form action="{{ route('tenant.sales.index') }}" method="GET" id="filterForm" class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            @if($selectedSeller ?? null)<input type="hidden" name="created_by" value="{{ $selectedSeller->id }}">@endif
            @if($isProformaList)<input type="hidden" name="document_type" value="proforma">@endif
            @if($isReturnedList)<input type="hidden" name="return_status" value="returned">@endif
            @if($selectedReturnDate ?? null)<input type="hidden" name="return_date" value="{{ $selectedReturnDate }}">@endif

            @if(($isProformaList || $isReturnedList) && request('payment_status'))
                <input type="hidden" name="payment_status" value="{{ request('payment_status') }}">
            @endif



            <div class="d-flex align-items-center flex-wrap gap-4">

                <!-- Date Range -->
                @unless($isProformaList || $isReturnedList)
                <div class="d-flex align-items-center gap-2">
                    <label for="payment_status" class="text-muted fw-semibold" style="font-size: 13.5px;">{{ __('messages.payment_status') }}:</label>
                    <select name="payment_status" id="payment_status" class="form-select form-select-sm rounded-pill px-3" style="min-width: 140px; height: 36px;" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all') }}</option>
                        <option value="loan" @selected(request('payment_status') === 'loan')>{{ __('messages.outstanding_due') }} ({{ __('messages.due_status') }} + {{ __('messages.partial_status') }})</option>
                        <option value="due" @selected(request('payment_status') === 'due')>{{ __('messages.due_status') }}</option>
                        <option value="partial" @selected(request('payment_status') === 'partial')>{{ __('messages.partial_status') }}</option>
                        <option value="paid" @selected(request('payment_status') === 'paid')>{{ __('messages.paid_status') }}</option>
                    </select>
                </div>
                @endunless

                <div class="d-flex align-items-center gap-2">

                    <span class="text-muted fw-semibold" style="font-size: 13.5px;">{{ __('messages.date_range') ?? 'Date Range' }}:</span>

                    <select name="date_range" id="date_range" class="form-select form-select-sm border border-secondary-subtle rounded-pill px-3" style="min-width: 140px; height: 36px; cursor: pointer;" onchange="handleDateRangeChange(this)">

                        <option value="">{{ __('messages.all') ?? 'All' }}</option>

                        <option value="today" {{ request('date_range') == 'today' ? 'selected' : '' }}>{{ __('messages.today') ?? 'Today' }}</option>

                        <option value="yesterday" {{ request('date_range') == 'yesterday' ? 'selected' : '' }}>{{ __('messages.yesterday') ?? 'Yesterday' }}</option>

                        <option value="this_week" {{ request('date_range') == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') ?? 'This Week' }}</option>

                        <option value="last_7_days" {{ request('date_range') == 'last_7_days' ? 'selected' : '' }}>{{ __('messages.last_7_days') ?? 'Last 7 Days' }}</option>

                        <option value="this_month" {{ request('date_range') == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') ?? 'This Month' }}</option>

                        <option value="last_month" {{ request('date_range') == 'last_month' ? 'selected' : '' }}>{{ __('messages.last_month') ?? 'Last Month' }}</option>

                        <option value="last_30_days" {{ request('date_range') == 'last_30_days' ? 'selected' : '' }}>{{ __('messages.last_30_days') ?? 'Last 30 Days' }}</option>

                        <option value="this_year" {{ request('date_range') == 'this_year' ? 'selected' : '' }}>{{ __('messages.this_year') ?? 'This Year' }}</option>

                        <option value="custom" {{ request('date_range') == 'custom' ? 'selected' : '' }}>{{ __('messages.custom') ?? 'Custom' }}</option>

                    </select>

                </div>



                <!-- Custom Dates -->

                <div id="custom_dates" class="d-flex align-items-center gap-2 {{ request('date_range') == 'custom' ? '' : 'd-none' }}">

                    <input type="date" name="start_date" class="form-control form-control-sm rounded-pill px-3 border border-secondary-subtle" style="height: 36px;" value="{{ request('start_date') }}" onchange="this.form.submit()">

                    <span class="text-muted small">to</span>

                    <input type="date" name="end_date" class="form-control form-control-sm rounded-pill px-3 border border-secondary-subtle" style="height: 36px;" value="{{ request('end_date') }}" onchange="this.form.submit()">

                </div>



                <!-- Branch -->

                @if($branches->count() > 0)

                <div class="d-flex align-items-center gap-2">

                    <span class="text-muted fw-semibold" style="font-size: 13.5px;">{{ __('messages.branch') ?? 'Branch' }}:</span>

                    <select name="branch_id" class="form-select form-select-sm border border-secondary-subtle rounded-pill px-3" style="min-width: 140px; height: 36px; cursor: pointer;" onchange="this.form.submit()">

                        @unless(auth()->user()->isSeller())
                        <option value="">{{ __('messages.all') ?? 'All' }}</option>
                        @endunless

                        @foreach($branches as $branch)

                        <option value="{{ $branch->id }}" {{ (auth()->user()->isSeller() && auth()->user()->branch_id == $branch->id) || (!auth()->user()->isSeller() && (request('branch_id') == $branch->id || (!request()->has('branch_id') && session('branch_id') == $branch->id))) ? 'selected' : '' }}>{{ $branch->name }}</option>

                        @endforeach

                    </select>

                </div>

                @endif



                <!-- Tax -->

                <div class="d-flex align-items-center gap-2">

                    <span class="text-muted fw-semibold" style="font-size: 13.5px;">{{ __('messages.tax') ?? 'Tax' }}:</span>

                    <select name="has_tax" class="form-select form-select-sm border border-secondary-subtle rounded-pill px-3" style="min-width: 120px; height: 36px; cursor: pointer;" onchange="this.form.submit()">

                        <option value="">{{ __('messages.all') ?? 'All' }}</option>

                        <option value="yes" {{ request('has_tax') == 'yes' ? 'selected' : '' }}>{{ __('messages.with_tax') ?? 'With Tax' }}</option>

                        <option value="no" {{ request('has_tax') == 'no' ? 'selected' : '' }}>{{ __('messages.without_tax') ?? 'Without Tax' }}</option>

                    </select>

                </div>

            </div>



            <!-- Clear Filters -->

            <div class="d-flex align-items-center gap-2">

                <button type="submit" class="btn btn-primary rounded-pill px-4 d-flex align-items-center gap-2" style="background-color: #1264f4; border-color: #1264f4; font-weight: 600; height: 36px; font-size: 13px;">

                    <i class="bi bi-search"></i> Search

                </button>

                <a href="{{ route('tenant.sales.index', array_merge($isProformaList ? ['document_type' => 'proforma'] : ($isReturnedList ? ['return_status' => 'returned'] : []), ($selectedSeller ?? null) ? ['created_by' => $selectedSeller->id] : [])) }}" class="btn btn-outline-primary rounded-pill px-4 d-flex align-items-center gap-2" style="border: 1px solid #1264f4; color: #1264f4; font-weight: 600; height: 36px; font-size: 13px; transition: all 0.2s;" onmouseover="this.style.backgroundColor='#1264f4'; this.style.color='#fff';" onmouseout="this.style.backgroundColor='transparent'; this.style.color='#1264f4';">

                    <i class="bi bi-funnel"></i> {{ __('messages.clear_filters') ?? 'Clear Filters' }}

                </a>

            </div>

        </form>

    </div>

</div>



<form id="bulkDeleteForm" action="{{ route('tenant.sales.bulk-delete') }}" method="POST">

    @csrf

    @method('DELETE')



    @if($canDeleteSales)

    <!-- Bulk Actions Bar (hidden by default) -->

    <div id="bulkActionsBar" class="d-none bg-danger-subtle border-danger-subtle border rounded-4 p-3 mb-4 d-flex align-items-center justify-content-between align-middle" style="background-color: rgba(239, 51, 64, 0.08) !important; border: 1px solid rgba(239, 51, 64, 0.2) !important;">

        <div class="d-flex align-items-center gap-3">

            <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #ef3340;">

                <i class="bi bi-trash fs-5"></i>

            </div>

            <div>

                <h6 class="fw-bold mb-0 text-dark">Bulk Actions</h6>

                <p class="text-muted small mb-0"><strong id="selectedSalesCount" class="text-danger">0</strong> sales selected.</p>

            </div>

        </div>

        <button type="button" id="bulkDeleteBtn" class="btn btn-danger rounded-pill px-4 fw-semibold d-flex align-items-center gap-2" style="font-size: 13px;">

            <i class="bi bi-trash"></i> Delete Selected

        </button>

    </div>

    @endif



    @if($isReturnedList && !($selectedReturnDate ?? null))
        @include('tenant.sales.partials.returned-dates')
    @else
        @if($isReturnedList && ($selectedReturnDate ?? null))
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="mb-0 fw-semibold">{{ __('sales_returns.returned_sales') }} · {{ \Carbon\Carbon::parse($selectedReturnDate)->format('d M Y') }}</h5>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.sales.index', request()->except(['return_date', 'page', 'days_page', 'export'])) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('sales_returns.all_dates') }}</a>
            </div>
        @endif
    <!-- Sales Table Card -->

    <div class="sales-table-card card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important; overflow: hidden;">

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="sales-table table table-hover align-middle mb-0 {{ $canDeleteSales ? 'has-bulk' : 'no-bulk' }}">

                    <thead style="background-color: #f8fafc; border-bottom: 1px solid #e6ebf2;">

                        <tr>

                            @if($canDeleteSales)

                            <th class="ps-4 py-3" style="width: 40px;">

                                <input type="checkbox" id="selectAllSales" class="form-check-input">

                            </th>

                            @endif

                        <th class="py-3 text-center text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">#</th>

                        <th class="{{ $canDeleteSales ? '' : 'ps-4' }} py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.sale_no') ?? 'SALE NO' }}</th>

                        <th class="d-none py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.date') ?? 'DATE' }}</th>

                        <th class="py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.customer') ?? 'CUSTOMER' }}</th>

                        <th class="d-none py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.payment_method') ?? 'METHOD' }}</th>

                        <th class="py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.items') ?? 'ITEMS' }}</th>

                        <th class="d-none py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.branch') ?? 'BRANCH' }}</th>

                        <th class="d-none py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.buying_price') ?? 'BUYING PRICE' }}</th>

                        <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.selling_price') ?? 'SELLING PRICE' }}</th>

                        <th class="d-none py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.discount') ?? 'DISCOUNT' }}</th>

                        @if($profitShareEnabled)

                        <th class="d-none py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.total_profit') ?? 'TOTAL PROFIT' }}</th>

                        <th class="d-none py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px; color: #9333ea;">{{ __('messages.profit_share_section') ?? 'PROFIT SHARE' }} ({{ number_format($profitSharePercentage, 1) }}%)</th>

                        <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.remaining_profit') ?? 'REMAINING PROFIT' }}</th>

                        @else

                        <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.profit') ?? 'PROFIT/LOSS' }}</th>

                        @endif

                        <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.paid') ?? 'PAID' }}</th>

                        <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.balance_loan') ?? 'BALANCE' }}</th>

                        <th class="py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.status') ?? 'STATUS' }}</th>

                        <th class="py-3 text-uppercase text-muted fw-bold text-end pe-4" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.action') ?? 'ACTION' }}</th>

                    </tr>

                </thead>

                <!-- Table-specific Filter -->
                <thead class="table-filter-head">
                    <tr>
                        <th colspan="{{ ($canDeleteSales ? 16 : 15) + ($profitShareEnabled ? 2 : 0) }}" class="p-3 bg-white border-bottom">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 flex-grow-1">
                                    <span class="text-muted fw-semibold text-nowrap" style="font-size: 13px;">
                                        <i class="bi bi-funnel me-1"></i> Filter this table:
                                    </span>

                                    <div class="input-group input-group-sm" style="max-width: 420px;">
                                        <span class="input-group-text bg-white border border-secondary-subtle rounded-start-pill ps-3">
                                            <i class="bi bi-search text-muted"></i>
                                        </span>

                                        <input type="text"
                                               id="smart_table_search"
                                               value="{{ request('search', request('customer_name')) }}"
                                               class="form-control border border-secondary-subtle border-start-0 pe-3"
                                               style="height: 36px;"
                                               placeholder="Sale, customer, item, IMEI / serial, branch, amount"
                                               autocomplete="off">

                                        <button type="button"
                                                id="smart_table_search_btn"
                                                class="btn btn-primary rounded-end-pill px-3"
                                                style="background-color: #1264f4; border-color: #1264f4;">
                                            Search
                                        </button>
                                    </div>

                                    @if(request('search') || request('customer_name'))
                                        <button type="button"
                                                id="clear_table_search"
                                                class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                            <i class="bi bi-x-lg me-1"></i> Clear
                                        </button>
                                    @endif
                                </div>

                                <small class="text-muted">
                                    Search across sale no, customer, items, IMEI/serial, branch and amount.
                                </small>
                            </div>
                        </th>
                    </tr>
                </thead>

                <tbody style="border-top: none;">

                    @forelse($sales as $sale)

                    @php

                        $isProforma = $sale->sale_status === 'proforma' || $sale->payment_status === 'proforma';

                        $returnedValue = (float) $sale->returns->sum('return_value');
                        $returnedProfitValue = (float) $sale->returns
                            ->flatMap(fn ($return) => $return->items)
                            ->sum(fn ($returnItem) => (float) $returnItem->return_value - ((float) $returnItem->quantity * (float) $returnItem->unit_cost));
                        $returnedQtyBySaleItem = $sale->returns
                            ->flatMap(fn ($return) => $return->items)
                            ->groupBy('sale_item_id')
                            ->map(fn ($returnItems) => (float) $returnItems->sum('quantity'));
                        $netSaleTotal = (float) $sale->total;

                        $percentage = $netSaleTotal > 0 ? min(100, round(((float) $sale->paid_amount / $netSaleTotal) * 100)) : 0;

                        $isRefunded = $sale->payment_status === 'returned';

                        $statusClass = $isProforma ? 'info' : ($isRefunded ? 'secondary' : ($sale->payment_status == 'paid' ? 'success' : ($sale->payment_status == 'partial' ? 'warning' : 'danger')));

                        $swStatus = $isProforma ? 'Proforma' : ($isRefunded ? 'Returned' : ($sale->payment_status == 'paid' ? __('messages.paid_status') : ($sale->payment_status == 'partial' ? __('messages.partial_status') : __('messages.due_status'))));

                    @endphp

                    <tr style="border-bottom: 1px solid #f0f2f5;">

                        @if($canDeleteSales)

                        <!-- Checkbox -->

                        <td class="ps-4">

                            <input type="checkbox" name="sale_ids[]" value="{{ $sale->id }}" class="form-check-input sale-checkbox">

                        </td>

                        @endif

                        <td class="text-center">
                            <span class="badge bg-light text-secondary border rounded-pill px-2 py-1">
                                {{ ($sales->firstItem() ?? 1) + $loop->index }}
                            </span>
                        </td>

                        <!-- Sale No -->

                        <td class="fw-bold {{ $canDeleteSales ? '' : 'ps-4' }}">

                            <a href="{{ route('tenant.sales.show', $sale->id) }}" class="sale-primary-link text-decoration-none" style="color: #1264f4; font-size: 13.5px; font-weight: 600;">

                                {{ $sale->sale_no }}

                            </a>
                            <span class="smart-subtext">{{ $sale->sale_date->format('d M Y') }}</span>

                        </td>

                        <!-- Date -->

                        <td class="d-none">

                            <div class="d-flex align-items-center gap-2 text-secondary" style="font-size: 13.5px;">

                                <i class="bi bi-calendar3 text-muted" style="font-size: 14px;"></i>

                                <span>{{ $sale->sale_date->format('d M Y') }}</span>

                            </div>

                        </td>

                        <!-- Customer -->

                        <td>

                            <div class="d-flex align-items-center gap-2 text-secondary" style="font-size: 13.5px;">

                                <i class="bi bi-person text-muted" style="font-size: 15px;"></i>

                                <span>

                                    @if($sale->customer)

                                        {{ $sale->customer->name }}

                                    @elseif($sale->order)

                                        <span class="text-primary fw-medium" title="Storefront Order">

                                            <i class="bi bi-globe me-1"></i> {{ $sale->order->customer_name ?? ($sale->order->user ? $sale->order->user->name : __('messages.walk_in_customer')) }}

                                        </span>

                                    @else

                                        {{ __('messages.walk_in_customer') ?? 'Walk-in Customer' }}

                                    @endif

                                </span>

                            </div>
                            <span class="smart-subtext">
                                {{ $sale->branch->name ?? 'Main' }}
                                @if($sale->creator)
                                    · {{ $sale->creator->name }}
                                @endif
                            </span>

                        </td>

                        <!-- Payment Method -->

                        <td class="d-none text-center">

                            @php

                                $pmMethod = null;

                                if ($sale->relationLoaded('payments') && $sale->payments->count() > 0) {

                                    $pmMethod = $sale->payments->first()->method;

                                }

                                if (!$pmMethod && !empty($sale->payment_method)) {

                                    $pmMethod = $sale->payment_method;

                                }

                                $pmLabel = match(strtolower((string)$pmMethod)) {

                                    'cash' => '💵 Cash',

                                    'mobile_money', 'm-pesa', 'mpesa', 'tigo_pesa', 'airtel_money', 'halo_pesa' => '📱 Mobile',

                                    'bank', 'bank_transfer' => '🏦 Bank',

                                    'card', 'credit_card' => '💳 Card',

                                    'cheque' => '📝 Cheque',

                                    default => $pmMethod ? ucfirst(str_replace('_', ' ', $pmMethod)) : ($isProforma ? '📄 Proforma' : ($sale->payment_status === 'paid' ? '💵 Cash' : '—'))

                                };

                                $pmBg = '#f1f5f9';

                                $pmColor = '#475569';

                                if (str_contains($pmLabel, 'Cash')) { $pmBg = '#e8f5e9'; $pmColor = '#2e7d32'; }

                                elseif (str_contains($pmLabel, 'Mobile')) { $pmBg = '#eff6ff'; $pmColor = '#1d4ed8'; }

                                elseif (str_contains($pmLabel, 'Bank')) { $pmBg = '#f0fdf4'; $pmColor = '#15803d'; }

                                elseif (str_contains($pmLabel, 'Card')) { $pmBg = '#fdf4ff'; $pmColor = '#86198f'; }

                                elseif (str_contains($pmLabel, 'Cheque')) { $pmBg = '#fff7ed'; $pmColor = '#c2410c'; }

                            @endphp

                            <span class="compact-badge badge px-2.5 py-1.5 rounded-2 fw-semibold" style="background-color: {{ $pmBg }}; color: {{ $pmColor }}; font-size: 11px;">

                                {{ $pmLabel }}

                            </span>

                        </td>

                        <!-- Items -->

                        <td>

                            @php

                                $itemNames = [];
                                $itemSerials = [];

                                foreach($sale->items as $item) {
                                    $netItemQty = max(0, (float) $item->quantity - (float) ($returnedQtyBySaleItem[$item->id] ?? 0));

                                    if (!empty($item->serial_numbers) && is_array($item->serial_numbers)) {
                                        foreach ($item->serial_numbers as $sn) {
                                            if ($sn) {
                                                $itemSerials[] = $sn;
                                            }
                                        }
                                    }

                                    if ($netItemQty <= 0) {
                                        continue;
                                    }

                                    if($item->product) {

                                        $itemNames[] = $item->product->name . ' (x' . number_format($netItemQty, 0) . ')';

                                    } elseif($item->service) {

                                        $itemNames[] = $item->service->name . ' (x' . number_format($netItemQty, 0) . ')';

                                    } else {

                                        $itemNames[] = 'Deleted Item (x' . number_format($netItemQty, 0) . ')';

                                    }

                                }

                                if (empty($itemNames) && $returnedValue > 0) {
                                    $itemNames[] = 'All returnable items returned';
                                }

                            @endphp

                            <span class="smart-label">{{ __('messages.items') ?? 'Items' }}</span>
                            <div class="text-secondary" style="font-size: 11.5px;" title="{{ implode(', ', $itemNames) }}">

                                {{ implode(', ', $itemNames) }}

                            </div>
                            @if(!empty($itemSerials))
                                <div class="mt-1 d-flex flex-wrap gap-1" title="IMEI / Serial: {{ implode(', ', $itemSerials) }}">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5" style="font-size: 9.5px; font-weight: 700;">
                                        <i class="bi bi-upc-scan me-1"></i>{{ implode(', ', array_slice($itemSerials, 0, 2)) }}{{ count($itemSerials) > 2 ? ' +' . (count($itemSerials) - 2) : '' }}
                                    </span>
                                </div>
                            @endif
                            <span class="smart-subtext">{{ $pmLabel }}</span>

                        </td>

                        <!-- Branch -->

                        <td class="d-none">

                            <div class="d-flex align-items-center gap-2 text-secondary" style="font-size: 13.5px;">

                                <i class="bi bi-geo-alt text-muted" style="font-size: 14px;"></i>

                                <span>{{ $sale->branch->name ?? 'Main' }}</span>

                            </div>

                        </td>

                        <!-- Buying Price -->

                        <td class="d-none text-end text-muted" style="font-size: 13.5px;">

                            {{ number_format($sale->items_sum_total_cost ?? 0, 2) }}

                        </td>

                        <!-- Selling Price -->

                        <td class="money-main text-end fw-bold text-dark" style="font-size: 13.5px;">
                            <span class="smart-label">{{ __('messages.selling_price') ?? 'Selling' }}</span>

                            {{ number_format($netSaleTotal, 2) }}
                            @if(($sale->discount ?? 0) > 0)
                                <span class="smart-subtext">Disc {{ number_format($sale->discount ?? 0, 0) }}</span>
                            @endif
                            @if($returnedValue > 0)
                                <span class="smart-subtext text-danger">Returned {{ number_format($returnedValue, 0) }}</span>
                            @endif

                        </td>

                        <!-- Discount -->

                        <td class="d-none text-end text-muted" style="font-size: 13.5px;">

                            {{ number_format($sale->discount ?? 0, 2) }}

                        </td>

                        <!-- Profit / Loss & Profit Share -->

                        @php

                            $rowProfit = $isProforma ? 0 : (($sale->items_sum_profit_amount ?? 0) - ($sale->discount ?? 0) + ($sale->additional_charges ?? 0) - $returnedProfitValue);

                        @endphp

                        @if($profitShareEnabled)

                            @php

                                $rowProfitShare = $rowProfit > 0 ? ($rowProfit * $profitSharePercentage / 100) : 0;

                                $rowRemainingProfit = $rowProfit - $rowProfitShare;

                            @endphp

                            <!-- Total Profit -->

                            <td class="d-none money-main text-end fw-bold {{ $rowProfit < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 13.5px;">

                                {{ number_format($rowProfit, 2) }}

                            </td>

                            <!-- Profit Share Amount -->

                            <td class="d-none text-end fw-semibold" style="color: #9333ea !important; font-size: 13.5px;">

                                {{ number_format($rowProfitShare, 2) }}

                            </td>

                            <!-- Remaining Profit -->

                            <td class="money-main text-end fw-bold {{ $rowRemainingProfit < 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 13.5px;">
                                <span class="smart-label">{{ __('messages.remaining_profit') ?? 'Profit' }}</span>

                                {{ number_format($rowRemainingProfit, 2) }}
                                @if($rowProfitShare > 0)
                                    <span class="smart-subtext profit-share-value" style="color:#9333ea;">Share {{ number_format($rowProfitShare, 0) }}</span>
                                @endif

                            </td>

                        @else

                            <td class="money-main text-end fw-bold {{ $rowProfit < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 13.5px;">
                                <span class="smart-label">{{ __('messages.profit') ?? 'Profit' }}</span>

                                {{ number_format($rowProfit, 2) }}

                            </td>

                        @endif

                        <!-- Paid -->

                        <td class="money-main text-end fw-bold text-success" style="color: #08a66c; font-size: 13.5px;">
                            <span class="smart-label">{{ __('messages.paid') ?? 'Paid' }}</span>

                            {{ number_format($sale->paid_amount, 2) }}

                        </td>

                        <!-- Balance / Loan -->

                        <td class="money-main text-end fw-bold text-danger" style="color: #ef3340; font-size: 13.5px;">
                            <span class="smart-label">{{ __('messages.balance_loan') ?? 'Balance' }}</span>

                            @if($isProforma)
                            &mdash;
                            @elseif($sale->due_amount > 0)

                            <a href="{{ route('tenant.sales.payments.create', $sale->id) }}" class="text-danger text-decoration-none">

                                {{ number_format($sale->due_amount, 2) }} {{ business_setting('currency', 'TZS') }}

                                <i class="bi bi-box-arrow-up-right ms-1 small opacity-50"></i>

                            </a>

                            @else

                            {{ number_format($sale->due_amount, 2) }} {{ business_setting('currency', 'TZS') }}

                            @endif

                        </td>

                        <!-- Status -->

                        <td class="text-center">

                            @php

                                $badgeBg = '#e8faf5';

                                $badgeColor = '#08a66c';

                                if ($sale->payment_status == 'partial') {

                                    $badgeBg = '#fff8eb';

                                    $badgeColor = '#fd7e14';

                                } elseif ($isProforma) {

                                    $badgeBg = '#e0f2fe';

                                    $badgeColor = '#0369a1';

                                } elseif (in_array($sale->payment_status, ['due', 'unpaid'])) {

                                    $badgeBg = '#fdf2f2';

                                    $badgeColor = '#ef3340';

                                }

                            @endphp

                            <span class="compact-badge sale-status-badge status-{{ $statusClass }} badge px-3 py-2 rounded-pill fw-semibold" style="background-color: {{ $badgeBg }}; color: {{ $badgeColor }}; font-size: 11.5px; letter-spacing: 0.2px;">

                                {{ ucfirst($swStatus) }}

                            </span>

                        </td>

                        <!-- Action -->

                        <td class="text-end pe-4 sale-actions">

                            <div class="dropdown d-flex flex-column align-items-end gap-2">

                                @include('tenant.sales.partials.owner-service-delete', ['sale' => $sale])

                                <button class="btn btn-link text-secondary p-0 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="box-shadow: none;">

                                    <i class="bi bi-three-dots-vertical fs-5"></i>

                                </button>

                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm py-2" style="background-color: #fff; min-width: 160px; border: 1px solid #e6ebf2 !important; border-radius: 10px;">

                                    <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.sales.show', $sale->id) }}" style="font-size: 13px;"><i class="bi bi-eye text-info"></i> {{ __('messages.view_details') ?? 'View Details' }}</a></li>
                                    @if(auth()->user()->hasPermission('edit_sales') || auth()->user()->hasPermission('manage_sales'))
                                        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.sales.edit', $sale) }}"><i class="bi bi-pencil-square text-primary"></i>{{ __('messages.sale_edit_title') }}</a></li>
                                    @endif

                                    @if($isProforma)

                                    <li>

                                        <button type="button" 

                                                class="dropdown-item text-primary d-flex align-items-center gap-2 py-2 convert-proforma-btn" 

                                                style="font-size: 13px;"

                                                data-sale-id="{{ $sale->id }}"

                                                data-sale-no="{{ $sale->sale_no }}"

                                                data-sale-total="{{ number_format($sale->total, 2, '.', '') }}"

                                                data-serial-items="{{ json_encode($sale->items->filter(fn ($item) => $item->product?->track_serials)->map(fn ($item) => ['id' => $item->id, 'name' => $item->product->name, 'quantity' => $item->quantity, 'serials' => implode("\n", $item->serial_numbers ?? [])])->values()) }}"
                                                data-convert-url="{{ route('tenant.sales.convert-proforma', $sale->id) }}">

                                            <i class="bi bi-arrow-repeat text-primary"></i> Convert to Sale

                                        </button>

                                    </li>

                                    @endif

                                    @if(!$isProforma && $sale->due_amount > 0)

                                    <li>

                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.sales.payments.create', $sale->id) }}" style="font-size: 13px;">

                                            <i class="bi bi-cash-coin text-success"></i> {{ __('messages.record_payment') ?? 'Record Payment' }}

                                        </a>

                                    </li>

                                    @endif



                                    @if($canDeleteSales)

                                    <li>

                                        <hr class="dropdown-divider my-1">

                                    </li>

                                    <li>

                                        <button type="button" 

                                                class="dropdown-item text-danger d-flex align-items-center gap-2 py-2 delete-sale-btn" 

                                                style="font-size: 13px;"

                                                data-sale-id="{{ $sale->id }}"

                                                data-sale-no="{{ $sale->sale_no }}"

                                                data-delete-url="{{ route('tenant.sales.destroy', $sale->id) }}">

                                            <i class="bi bi-trash"></i> {{ __('messages.delete') ?? 'Delete' }}

                                        </button>

                                    </li>

                                    @endif

                                </ul>

                            </div>

                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td colspan="{{ ($canDeleteSales ? 15 : 14) + ($profitShareEnabled ? 2 : 0) }}" class="text-center py-5 text-muted">

                            <i class="bi bi-cart-x fs-1 opacity-20 mb-3 d-block"></i>

                            <p class="mb-0 fw-medium">{{ __('messages.no_sales_found') ?? 'No sales found.' }}</p>

                        </td>

                    </tr>

                    @endforelse

                </tbody>

                <!-- Footer / Totals -->

                <tfoot class="fw-bold" style="background-color: #f8fafc; border-top: 2px solid #e6ebf2;">

                    <tr>

                        <td colspan="{{ $canDeleteSales ? 7 : 6 }}" class="ps-4 py-3 text-uppercase small text-muted" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">{{ __('messages.total_this_page') ?? 'TOTAL THIS PAGE' }}</td>

                        <!-- Buying Price -->

                        <td class="d-none text-end py-3 text-dark" style="font-size: 13.5px;">{{ number_format($sales->sum('items_sum_total_cost'), 2) }}</td>

                        <!-- Selling Price -->

                        <td class="text-end py-3" style="color: #1264f4; font-size: 13.5px;">{{ number_format($sales->sum('total'), 2) }}</td>

                        <!-- Discount -->

                        <td class="d-none text-end py-3 text-muted" style="font-size: 13.5px;">{{ number_format($sales->sum('discount'), 2) }}</td>

                        <!-- Profit & Profit Share Totals -->

                        @php

                            $pageReturnedProfitValue = (float) $sales->sum(function ($sale) {
                                return $sale->returns
                                    ->flatMap(fn ($return) => $return->items)
                                    ->sum(fn ($returnItem) => (float) $returnItem->return_value - ((float) $returnItem->quantity * (float) $returnItem->unit_cost));
                            });
                            $pageTotalProfit = $sales->sum('items_sum_profit_amount') - $sales->sum('discount') + $sales->sum('additional_charges') - $pageReturnedProfitValue;

                        @endphp

                        @if($profitShareEnabled)

                            @php

                                $pageProfitShare = $pageTotalProfit > 0 ? ($pageTotalProfit * $profitSharePercentage / 100) : 0;

                                $pageRemainingProfit = $pageTotalProfit - $pageProfitShare;

                            @endphp

                            <!-- Total Profit -->

                            <td class="text-end py-3 {{ $pageTotalProfit < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 13.5px;">{{ number_format($pageTotalProfit, 2) }}</td>

                            <!-- Profit Share -->

                            <td class="d-none text-end py-3" style="color: #9333ea !important; font-size: 13.5px;">{{ number_format($pageProfitShare, 2) }}</td>

                            <!-- Remaining Profit -->

                            <td class="text-end py-3 {{ $pageRemainingProfit < 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 13.5px;">{{ number_format($pageRemainingProfit, 2) }}</td>

                        @else

                            <td class="text-end py-3 {{ $pageTotalProfit < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 13.5px;">{{ number_format($pageTotalProfit, 2) }}</td>

                        @endif

                        <!-- Paid -->

                        <td class="text-end py-3 text-success" style="color: #08a66c; font-size: 13.5px;">{{ number_format($sales->sum('paid_amount'), 2) }}</td>

                        <!-- Balance -->

                        <td class="text-end py-3 text-danger" style="color: #ef3340; font-size: 13.5px;">{{ number_format($sales->sum('due_amount'), 2) }}</td>

                        <!-- Status & Action -->

                        <td colspan="2" class="py-3"></td>

                    </tr>

                </tfoot>

            </table>

        </div>



        @if($sales->hasPages())

        <div class="card-footer bg-white border-top-0 py-4 d-flex justify-content-between align-items-center">

            <div class="small text-muted fw-medium">

                {{ __('messages.showing') ?? 'Showing' }} {{ $sales->firstItem() }} {{ __('messages.to') ?? 'to' }} {{ $sales->lastItem() }} {{ __('messages.of') ?? 'of' }} {{ $sales->total() }} {{ __('messages.results') ?? 'results' }}

            </div>

            <div>

                {{ $sales->links() }}

            </div>

        </div>

        @endif

    </div>
    @endif

</div>

</form>

</div>



<!-- Bulk Delete Confirmation Modal -->

<div class="modal fade" id="bulkDeleteConfirmModal" tabindex="-1" aria-labelledby="bulkDeleteConfirmModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow-lg rounded-4">

            <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">

                <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 48px; height: 48px;">

                    <i class="bi bi-exclamation-triangle fs-4"></i>

                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>

            <div class="modal-body px-4 pt-3 pb-2">

                <h5 class="modal-title fw-bold text-dark mb-2" id="bulkDeleteConfirmModalLabel">Delete Selected Sales</h5>

                <p class="text-secondary mb-4">Are you sure you want to delete <strong id="bulkDeleteCountText" class="text-danger">0</strong> selected sales? This action will reverse stock, delete payments, and remove the records permanently.</p>

            </div>

            <div class="modal-footer border-top-0 px-4 pb-4 pt-2">

                <button type="button" class="btn btn-light rounded-pill px-4 flex-grow-1 fw-semibold text-secondary" style="border: 1px solid #c8d6eb;" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>

                <button type="button" id="confirmBulkDeleteSubmit" class="btn btn-danger rounded-pill px-4 flex-grow-1 fw-semibold">Yes, Delete All Selected</button>

            </div>

        </div>

    </div>

</div>



<!-- Delete Sale Confirmation Modal -->

<div class="modal fade" id="deleteSaleConfirmModal" tabindex="-1" aria-labelledby="deleteSaleConfirmModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow-lg rounded-4">

            <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">

                <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 48px; height: 48px;">

                    <i class="bi bi-exclamation-triangle fs-4"></i>

                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>

            </div>

            <div class="modal-body px-4 pt-3 pb-2">

                <h5 class="modal-title fw-bold text-dark mb-2" id="deleteSaleConfirmModalLabel">{{ __('messages.delete_sale_confirm_title') }}</h5>

                <p class="text-secondary mb-4" id="deleteSaleModalDesc"></p>

                <div class="d-flex flex-column gap-3 mb-3">

                    <!-- Stock Reversal -->

                    <div class="d-flex align-items-start gap-3">

                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-success-subtle text-success mt-1" style="width: 28px; height: 28px; flex-shrink: 0;">

                            <i class="bi bi-arrow-counterclockwise" style="font-size: 14px;"></i>

                        </div>

                        <div>

                            <h6 class="mb-0 fw-semibold text-dark">{{ __('messages.delete_sale_process_stock') }}</h6>

                            <span class="text-muted small">{{ __('messages.delete_sale_process_stock_desc') }}</span>

                        </div>

                    </div>



                    <!-- Payments Deletion -->

                    <div class="d-flex align-items-start gap-3">

                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger mt-1" style="width: 28px; height: 28px; flex-shrink: 0;">

                            <i class="bi bi-cash-stack" style="font-size: 14px;"></i>

                        </div>

                        <div>

                            <h6 class="mb-0 fw-semibold text-dark">{{ __('messages.delete_sale_process_payments') }}</h6>

                            <span class="text-muted small">{{ __('messages.delete_sale_process_payments_desc') }}</span>

                        </div>

                    </div>



                    <!-- Records Removal -->

                    <div class="d-flex align-items-start gap-3">

                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-warning-subtle text-warning mt-1" style="width: 28px; height: 28px; flex-shrink: 0;">

                            <i class="bi bi-file-earmark-x" style="font-size: 14px;"></i>

                        </div>

                        <div>

                            <h6 class="mb-0 fw-semibold text-dark">{{ __('messages.delete_sale_process_records') }}</h6>

                            <span class="text-muted small">{{ __('messages.delete_sale_process_records_desc') }}</span>

                        </div>

                    </div>

                </div>

            </div>

            <div class="modal-footer border-top-0 px-4 pb-4 pt-2">

                <form id="deleteSaleForm" method="POST" class="w-100 d-flex gap-2">

                    @csrf

                    @method('DELETE')

                    <button type="button" class="btn btn-light rounded-pill px-4 flex-grow-1 fw-semibold text-secondary" style="border: 1px solid #c8d6eb;" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>

                    <button type="submit" class="btn btn-danger rounded-pill px-4 flex-grow-1 fw-semibold">{{ __('messages.delete_sale_btn_confirm') }}</button>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- Convert Proforma Modal -->
<div class="modal fade" id="convertProformaModal" tabindex="-1" aria-labelledby="convertProformaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="convertProformaForm" method="POST" action="">
                @csrf
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold" id="convertProformaModalLabel" style="color: #1e293b;">
                        <i class="bi bi-arrow-repeat text-primary me-2"></i>Badili Proforma Kuwa Mauzo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary mb-3 fs-6">
                        Je, una uhakika unataka kubadili proforma <strong id="modalProformaNo" class="text-dark"></strong> kuwa mauzo rasmi? Stock itapunguzwa kiotomatiki (FIFO).
                    </p>

                    <div id="proforma-serial-inputs"></div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Njia ya Malipo (Payment Method)</label>
                        <select name="payment_method" class="form-select rounded-3 py-2" style="font-size: 14px;" required>
                            <option value="cash" selected>💵 Cash</option>
                            <option value="mobile_money">📱 Mobile Money (M-Pesa / Tigo Pesa / Airtel Money)</option>
                            <option value="bank">🏦 Bank Transfer</option>
                            <option value="card">💳 Card</option>
                            <option value="cheque">📝 Cheque</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Kiasi Kilicholipwa (Paid Amount)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary border-end-0" style="font-size: 13px;">{{ business_setting('currency', 'TZS') }}</span>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="modalPaidAmount" class="form-control py-2" style="font-size: 14px;" required>
                        </div>
                        <div class="form-text text-muted" style="font-size: 11.5px;">Weka kiasi kilicholipwa na mteja.</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4 gap-2">
                    <button type="button" class="btn btn-light px-4 py-2 rounded-3" data-bs-dismiss="modal" style="font-size: 13px;">Ghairi (Cancel)</button>
                    <button type="submit" class="btn btn-primary px-4 py-2 rounded-3 fw-semibold" style="font-size: 13px;">
                        <i class="bi bi-check-circle me-1"></i> Thibitisha & Badili (Convert)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection



@push('scripts')

<script>

    function handleDateRangeChange(select) {

        const customDates = document.getElementById('custom_dates');

        if (select.value === 'custom') {

            customDates.classList.remove('d-none');

        } else {

            customDates.classList.add('d-none');

            select.form.submit();

        }

    }



    $(document).ready(function() {

        const smartTableSearch = $('#smart_table_search');
        const smartTableSearchBtn = $('#smart_table_search_btn');
        const clearTableSearch = $('#clear_table_search');

        function applyTableSearch() {
            const value = (smartTableSearch.val() || '').trim();
            const url = new URL(window.location.href);

            if (value.length > 0) {
                url.searchParams.set('search', value);
                url.searchParams.delete('customer_name');
            } else {
                url.searchParams.delete('search'); 
                url.searchParams.delete('customer_name');
            }

            // Always return to page 1 after changing the table filter.
            url.searchParams.delete('page');

            window.location.href = url.toString();
        }

        smartTableSearchBtn.on('click', function() {
            applyTableSearch();
        });

        smartTableSearch.on('keydown', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                applyTableSearch();
            }
        });

        clearTableSearch.on('click', function() {
            const url = new URL(window.location.href);

            url.searchParams.delete('search');
            url.searchParams.delete('customer_name');
            url.searchParams.delete('page');

            window.location.href = url.toString();
        });



        const selectAllCheckbox = $('#selectAllSales');

        const saleCheckboxes = $('.sale-checkbox');

        const bulkActionsBar = $('#bulkActionsBar');

        const selectedCountSpan = $('#selectedSalesCount');

        const bulkDeleteCountText = $('#bulkDeleteCountText');



        function updateBulkActionsBar() {

            const checkedCount = $('.sale-checkbox:checked').length;

            if (checkedCount > 0) {

                bulkActionsBar.removeClass('d-none');

                selectedCountSpan.text(checkedCount);

                bulkDeleteCountText.text(checkedCount);

            } else {

                bulkActionsBar.addClass('d-none');

            }

        }



        selectAllCheckbox.on('change', function() {

            saleCheckboxes.prop('checked', this.checked);

            updateBulkActionsBar();

        });



        saleCheckboxes.on('change', function() {

            const allChecked = saleCheckboxes.length === $('.sale-checkbox:checked').length;

            selectAllCheckbox.prop('checked', allChecked);

            updateBulkActionsBar();

        });



        $('#bulkDeleteBtn').on('click', function() {

            const bulkModal = new bootstrap.Modal(document.getElementById('bulkDeleteConfirmModal'));

            bulkModal.show();

        });



        $('#confirmBulkDeleteSubmit').on('click', function() {

            $('#bulkDeleteForm').submit();

        });



        $('.delete-sale-btn').on('click', function() {

            const saleNo = $(this).data('sale-no');

            const deleteUrl = $(this).data('delete-url');

            // Set form action url

            $('#deleteSaleForm').attr('action', deleteUrl);

            // Set text for description

            const descPattern = "{{ __('messages.delete_sale_confirm_text', ['sale_no' => ':sale_no']) }}";

            const descText = descPattern.replace(':sale_no', saleNo);

            $('#deleteSaleModalDesc').html(descText);

            // Show modal

            const myModal = new bootstrap.Modal(document.getElementById('deleteSaleConfirmModal'));

            myModal.show();

        });

        $('.convert-proforma-btn').on('click', function() {
            const url = $(this).data('convert-url');
            const saleNo = $(this).data('sale-no');
            const total = $(this).data('sale-total');

            const serialContainer = document.getElementById('proforma-serial-inputs');
            serialContainer.replaceChildren();
            ($(this).data('serial-items') || []).forEach(item => {
                const label = document.createElement('label');
                label.className = 'form-label d-block';
                label.textContent = `${item.name} (${item.quantity}) — IMEI / Serial`;
                const input = document.createElement('textarea');
                input.className = 'form-control mb-3';
                input.name = `serial_numbers[${item.id}]`;
                input.value = item.serials;
                input.rows = 3;
                input.required = true;
                label.appendChild(input);
                serialContainer.appendChild(label);
            });
            $('#convertProformaForm').attr('action', url);
            $('#modalProformaNo').text(saleNo);
            $('#modalPaidAmount').val(total);

            const modal = new bootstrap.Modal(document.getElementById('convertProformaModal'));
            modal.show();
        });

    });

</script>

@endpush
