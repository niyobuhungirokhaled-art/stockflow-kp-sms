@extends('layouts.business')

@section('title', __('messages.sale_details') . ' - ' . $sale->sale_no)

@section('content')
@if(session('success'))<div class="alert alert-success m-3" role="status">{{ session('success') }}</div>@endif
@php
    $isProforma = $sale->sale_status === 'proforma' || $sale->payment_status === 'proforma';
    $salesIndexRoute = $salesIndexRoute ?? route('tenant.sales.index');
    $salesPrintRoute = $salesPrintRoute ?? route('tenant.sales.print', $sale);
    $salesPaymentCreateRoute = $salesPaymentCreateRoute ?? route('tenant.sales.payments.create', $sale->id);
    $salesReturnStoreRoute = $salesReturnStoreRoute ?? route('tenant.sales.returns.store', $sale);
    $invoiceVerifyUrl = route('verify.receipt', $sale->id);
    $customerPhone = $sale->customer?->phone ? preg_replace('/\D+/', '', $sale->customer->phone) : null;
    if ($customerPhone && str_starts_with($customerPhone, '0')) {
        $customerPhone = '255' . substr($customerPhone, 1);
    }
    $customerEmail = $sale->customer?->email;
    $invoiceMessage = implode("\n", [
        ($isProforma ? 'Proforma' : 'Invoice') . ' ' . $sale->sale_no,
        'Customer: ' . ($sale->customer?->name ?? 'Walk-in Customer'),
        'Total: ' . business_setting('currency', 'TZS') . ' ' . number_format((float) $sale->total, 2),
        'Paid: ' . business_setting('currency', 'TZS') . ' ' . number_format((float) $sale->paid_amount, 2),
        'Balance: ' . business_setting('currency', 'TZS') . ' ' . number_format((float) $sale->due_amount, 2),
        'View / verify invoice: ' . $invoiceVerifyUrl,
    ]);
    $whatsappInvoiceUrl = $customerPhone
        ? 'https://wa.me/' . $customerPhone . '?text=' . rawurlencode($invoiceMessage)
        : 'https://wa.me/?text=' . rawurlencode($invoiceMessage);
    $emailInvoiceUrl = 'mailto:' . (string) $customerEmail
        . '?subject=' . rawurlencode(($isProforma ? 'Proforma ' : 'Invoice ') . $sale->sale_no)
        . '&body=' . rawurlencode($invoiceMessage);
    $canReturnSales = auth()->user()->isBusinessOwner()
        || auth()->user()->hasPermission('return_sales');
    $canReturnSales = $canReturnSales && !empty($salesReturnStoreRoute) && !$sale->historical_import_id;
    $originalSaleTotal = (float) $sale->total + (float) $sale->returns->sum('return_value');
    $returnValueFactor = (float) $sale->subtotal > 0
        ? $originalSaleTotal / (float) $sale->subtotal
        : 1;
    $returnedBaseValue = (float) $sale->returns
        ->flatMap(fn ($return) => $return->items)
        ->sum(fn ($item) => (float) $item->quantity * (float) $item->unit_price);
    $returnedCostValue = (float) $sale->returns
        ->flatMap(fn ($return) => $return->items)
        ->sum(fn ($item) => (float) $item->quantity * (float) $item->unit_cost);
    $returnShare = (float) $sale->subtotal > 0
        ? min(1, $returnedBaseValue / (float) $sale->subtotal)
        : 0;
    $netSaleProfit = (float) $sale->profit
        - ($returnedBaseValue - $returnedCostValue)
        + ((float) $sale->discount * $returnShare)
        - ((float) $sale->profit_additional_charges * $returnShare);
@endphp
<style>
    :root {
        --invoice-primary: #1264f4;
        --invoice-success: #08a66c;
        --invoice-warning: #fd7e14;
        --invoice-danger: #ef3340;
        --invoice-text-dark: #101828;
        --invoice-text-muted: #667085;
        --invoice-bg-light: #f8fafc;
        --invoice-border-color: #e6ebf2;
    }

    .invoice-container {
        max-width: 100%;
        margin: 0 auto;
        padding-bottom: 84px;
    }

    .badge-payment-due {
        background-color: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 5px 12px;
        border-radius: 6px;
    }
    
    .badge-payment-paid {
        background-color: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 5px 12px;
        border-radius: 6px;
    }

    .badge-payment-partial {
        background-color: #fef3c7;
        color: #b45309;
        font-weight: 600;
        font-size: 0.75rem;
        padding: 5px 12px;
        border-radius: 6px;
    }

    .invoice-card {
        background: #ffffff;
        border: 1px solid var(--invoice-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .invoice-card-header {
        padding: 20px 24px;
        background: #ffffff;
        border-bottom: 1px solid var(--invoice-border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .invoice-card-body {
        padding: 24px;
    }

    .timeline-item {
        position: relative;
        padding-left: 32px;
        padding-bottom: 24px;
    }

    .timeline-item::before {
        content: '';
        position: absolute;
        left: 10px;
        top: 20px;
        bottom: 0;
        width: 2px;
        background-color: var(--invoice-border-color);
    }

    .timeline-item:last-child::before {
        display: none;
    }

    .timeline-icon {
        position: absolute;
        left: 0;
        top: 0;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
    }

    .timeline-icon.completed {
        background-color: var(--invoice-primary);
        color: #ffffff;
        font-size: 11px;
    }

    .timeline-icon.pending {
        background-color: var(--invoice-border-color);
        color: var(--invoice-text-muted);
        border: 2px solid #ffffff;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 14px;
        font-size: 0.9rem;
    }

    .detail-label {
        color: var(--invoice-text-muted);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .detail-value {
        color: var(--invoice-text-dark);
        font-weight: 600;
    }

    .financial-line {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 0.9rem;
    }

    .profit-summary-box {
        background-color: #dcfce7;
        border: 1px solid #bbf7d0;
    }

    html[data-bs-theme="dark"] .profit-summary-box {
        background-color: rgba(16, 185, 129, 0.15) !important;
        border: 1px solid rgba(16, 185, 129, 0.3) !important;
    }

    html[data-bs-theme="dark"] .profit-summary-box .text-success,
    html[data-bs-theme="dark"] .profit-summary-box h5 {
        color: #34d399 !important;
    }

    .outstanding-balance-box {
        background-color: #fcf2f2;
    }

    html[data-bs-theme="dark"] .outstanding-balance-box {
        background-color: rgba(239, 51, 64, 0.15) !important;
        border: 1px solid rgba(239, 51, 64, 0.25) !important;
    }

    /* Dark Theme Overrides */
    html[data-bs-theme="dark"] {
        --invoice-border-color: #2e3d60;
        --invoice-text-dark: #f8fafc;
        --invoice-text-muted: #94a3b8;
        --invoice-bg-light: #0f172a;
    }

    html[data-bs-theme="dark"] .invoice-card,
    html[data-bs-theme="dark"] .invoice-card-header {
        background-color: #1e293b !important;
        border-color: #2e3d60 !important;
    }

    html[data-bs-theme="dark"] .bg-white {
        background-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .bg-light {
        background-color: #151c2f !important;
    }

    html[data-bs-theme="dark"] .border {
        border-color: #2e3d60 !important;
    }

    html[data-bs-theme="dark"] .text-dark {
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .table th,
    html[data-bs-theme="dark"] .table td {
        color: #f8fafc !important;
        border-color: #2e3d60 !important;
    }

    html[data-bs-theme="dark"] .table thead {
        background-color: #151c2f !important;
    }

    .sale-mobile-item {
        padding: 14px 16px;
        border-bottom: 1px solid var(--invoice-border-color);
    }

    .sale-mobile-item:last-child {
        border-bottom: 0;
    }

    .sale-mobile-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px 12px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed var(--invoice-border-color);
        font-size: 0.8rem;
    }

    .sale-mobile-meta-label {
        display: block;
        color: var(--invoice-text-muted);
        font-size: 0.72rem;
    }

    .sale-mobile-meta-val {
        font-weight: 600;
        color: var(--invoice-text-dark);
    }

    .detail-row,
    .financial-line {
        gap: 12px;
    }

    .detail-value {
        text-align: right;
        word-break: break-word;
    }

    @media (max-width: 767.98px) {
        .invoice-card {
            border-radius: 10px;
            margin-bottom: 16px;
        }

        .invoice-card-header {
            padding: 14px 16px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .invoice-card-body {
            padding: 16px;
        }

        .sale-header-actions {
            width: 100%;
        }

        .sale-header-actions > a,
        .sale-header-actions > button,
        .sale-header-actions > .dropdown {
            flex: 1 1 calc(50% - 0.25rem);
        }

        .sale-header-actions > .dropdown > button {
            width: 100%;
            justify-content: center;
        }

        .sale-header-actions > a,
        .sale-header-actions > button {
            justify-content: center;
        }

        .sale-items-tools {
            width: 100%;
        }

        .sale-items-tools .input-group {
            flex: 1 1 auto;
            width: auto !important;
        }
    }

    @media (max-width: 420px) {
        .sale-header-actions > a,
        .sale-header-actions > button,
        .sale-header-actions > .dropdown {
            flex: 1 1 100%;
        }
    }
</style>

<div class="invoice-container">
    <!-- Breadcrumbs & Title Block -->
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    <li class="breadcrumb-item"><a href="{{ $salesIndexRoute }}" class="text-decoration-none">Sales</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Invoice Details</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h3 class="fw-extrabold text-dark mb-0" style="letter-spacing: -0.5px;">{{ $isProforma ? 'Proforma' : 'Invoice' }} {{ $sale->sale_no }}</h3>
                @if($isProforma)
                    <span class="badge bg-info-subtle text-info rounded-pill px-3 py-2 fw-semibold">Proforma</span>
                @elseif($sale->payment_status == 'paid')
                    <span class="badge-payment-paid">Paid</span>
                @elseif($sale->payment_status == 'partial')
                    <span class="badge-payment-partial">Partial Payment</span>
                @elseif($sale->payment_status == 'returned')
                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-semibold">Returned</span>
                @else
                    <span class="badge-payment-due">Payment Due</span>
                @endif
            </div>
            <div class="text-muted small mt-1.5 fw-medium">
                {{ $sale->sale_date->format('d F Y') }} <span class="mx-1.5">•</span> {{ $sale->branch->name }}
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="d-flex flex-wrap gap-2 sale-header-actions">
            @if(request()->routeIs('tenant.sales.show') && (auth()->user()->hasPermission('edit_sales') || auth()->user()->hasPermission('manage_sales')))
                <a href="{{ route('tenant.sales.edit', $sale) }}" class="btn btn-outline-primary d-flex align-items-center gap-1 px-3 py-2 fw-semibold" style="font-size: 0.88rem;"><i class="bi bi-pencil-square"></i><span>{{ __('messages.sale_edit_title') }}</span></a>
            @endif
            <a href="{{ $salesIndexRoute }}" class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold bg-white text-dark border-secondary-subtle" style="font-size: 0.88rem;">
                <i class="bi bi-arrow-left"></i> <span>Back to Sales</span>
            </a>
            <a href="{{ $salesPrintRoute }}?download=pdf" class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold bg-white text-dark border-secondary-subtle" style="font-size: 0.88rem;">
                <i class="bi bi-download"></i> <span>Download PDF</span>
            </a>
            <a href="{{ $salesPrintRoute }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" target="_blank" style="font-size: 0.88rem;">
                <i class="bi bi-printer"></i> <span>Print {{ $isProforma ? 'Proforma' : 'Invoice' }}</span>
            </a>
            <div class="dropdown">
                <button type="button" class="btn btn-outline-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold bg-white" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.88rem;">
                    <i class="bi bi-send"></i> Send Invoice
                </button>
                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm py-2" style="min-width: 220px; border: 1px solid #e6ebf2 !important; border-radius: 10px;">
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ $whatsappInvoiceUrl }}" target="_blank" rel="noopener" style="font-size: 13px;">
                            <i class="bi bi-whatsapp text-success"></i> WhatsApp
                        </a>
                    </li>
                    @if($customerEmail)
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ $emailInvoiceUrl }}" style="font-size: 13px;">
                            <i class="bi bi-envelope text-primary"></i> Email
                        </a>
                    </li>
                    @else
                    <li>
                        <span class="dropdown-item d-flex align-items-center gap-2 py-2 disabled text-muted" style="font-size: 13px;">
                            <i class="bi bi-envelope"></i> Email not available
                        </span>
                    </li>
                    @endif
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ $salesPrintRoute }}?download=pdf" target="_blank" style="font-size: 13px;">
                            <i class="bi bi-file-earmark-pdf text-danger"></i> Download PDF
                        </a>
                    </li>
                </ul>
            </div>
            @if($canReturnSales && !$isProforma && $sale->items->contains(fn ($item) => $item->product_id && $item->product && $item->product->tracksInventory() && (float) $item->quantity > (float) $item->returns->sum('quantity')))
                <button type="button" class="btn btn-outline-danger d-flex align-items-center gap-2 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#returnItemsModal" style="font-size: 0.88rem;">
                    <i class="bi bi-arrow-counterclockwise"></i> Return Items
                </button>
            @endif
        </div>
    </div>

    <!-- Main Layout Grid -->
    <div class="row">
        <!-- Left Column: Items, Notes, Timeline -->
        <div class="col-lg-8">
            <!-- Items Sold Card -->
            <div class="invoice-card">
                <div class="invoice-card-header bg-white border-bottom-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">Items Sold</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1" style="font-size: 11px;">
                            {{ $sale->items->sum('quantity') }} items
                        </span>
                    </div>

                    <!-- Search and Export inside Card Header -->
                    <div class="d-flex align-items-center gap-2 ms-auto sale-items-tools">
                        <div class="input-group input-group-sm" style="width: 200px;">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control form-control-sm border-start-0 bg-light" placeholder="Search items..." id="items-search">
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary border-secondary-subtle dropdown-toggle d-flex align-items-center gap-1.5 bg-white text-dark" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.78rem;">
                                <i class="bi bi-box-arrow-up"></i> Export
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#"><i class="bi bi-file-earmark-excel me-2"></i>Excel</a></li>
                                <li><a class="dropdown-item" href="#"><i class="bi bi-file-earmark-pdf me-2"></i>PDF</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="invoice-card-body p-0">
                    <div class="table-responsive d-none d-md-block">
                        <table class="table align-middle mb-0" id="sale-items-table">
                            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                                <tr>
                                    <th class="ps-4 py-3" style="width: 35%;">Product</th>
                                    <th class="text-center py-3">Quantity</th>
                                    <th class="text-end py-3">Purchase Price</th>
                                    <th class="text-end py-3">Selling Price</th>
                                    <th class="text-end py-3">Tax ({{ (float)($sale->tax ?? 0) > 0 ? (number_format($sale->tax, 0) . '%') : '0%' }})</th>
                                    <th class="text-end py-3">Line Total</th>
                                    <th class="text-end pe-4 py-3">Profit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->items as $item)
                                @php
                                    $itemType = $item->product_id ? 'product' : 'service';
                                    $itemModel = $item->product_id ? $item->product : $item->service;
                                    $hasImage = $itemModel && !empty($itemModel->image);
                                    $imgSrc = $hasImage ? Storage::url($itemModel->image) : '';
                                    
                                    $sku = $itemModel ? ($item->product_id ? $itemModel->sku : 'SRV-' . str_pad($itemModel->id, 4, '0', STR_PAD_LEFT)) : '-';
                                    $name = $itemModel ? $itemModel->name : ($item->product_id ? 'Deleted Product' : 'Deleted Service');
                                    
                                    // Tax calculations based on actual sale tax rate
                                    $saleTaxRate = (float)($sale->tax ?? 0);
                                    $taxAmount = $saleTaxRate > 0 ? ($item->subtotal * ($saleTaxRate / 100)) : 0;
                                @endphp
                                <tr class="item-row" data-name="{{ strtolower($name) }}">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            @if($imgSrc)
                                                <img src="{{ $imgSrc }}" class="rounded border" style="width: 45px; height: 45px; object-fit: cover;">
                                            @else
                                                @if($itemType == 'service')
                                                    <div class="d-flex align-items-center justify-content-center bg-info-subtle text-primary rounded" style="width: 45px; height: 45px;">
                                                        <i class="bi bi-briefcase fs-5"></i>
                                                    </div>
                                                @else
                                                    <div class="d-flex align-items-center justify-content-center bg-light text-secondary rounded" style="width: 45px; height: 45px;">
                                                        <i class="bi bi-box-seam fs-5"></i>
                                                    </div>
                                                @endif
                                            @endif
                                            <div>
                                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.92rem;">{{ $name }}
                                                @if($item->serial_numbers)<small class="d-block text-muted">IMEI / Serial: {{ implode('; ', $item->serial_numbers) }}</small>@endif</h6>
                                                <small class="text-muted" style="font-size: 11px;">SKU: {{ $sku }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-semibold text-dark">{{ format_quantity($item->display_quantity) }} {{ $item->display_unit }}</td>
                                    <td class="text-end text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format((float) $item->cost_price * (float) ($item->conversion_factor ?? 1), 2) }}</td>
                                    <td class="text-end text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($item->display_price, 2) }}</td>
                                    <td class="text-end text-muted">{{ business_setting('currency', 'TZS') }} {{ number_format($taxAmount, 2) }}</td>
                                    <td class="text-end fw-bold text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($item->subtotal, 2) }}</td>
                                    <td class="text-end fw-bold text-success pe-4">{{ business_setting('currency', 'TZS') }} {{ number_format($item->profit_amount, 2) }}</td>
                                </tr>
                                @endforeach

                                @if((float) ($sale->additional_charges ?? 0) > 0)
                                <tr class="item-row" data-name="additional charges">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded" style="width: 45px; height: 45px;">
                                                <i class="bi bi-plus-circle fs-5"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.92rem;">Additional Charges</h6>
                                                <small class="text-muted" style="font-size: 11px;">Extra sale charge</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-semibold text-dark">1</td>
                                    <td class="text-end text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format(0, 2) }}</td>
                                    <td class="text-end text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->additional_charges, 2) }}</td>
                                    <td class="text-end text-muted">{{ business_setting('currency', 'TZS') }} {{ number_format(0, 2) }}</td>
                                    <td class="text-end fw-bold text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->additional_charges, 2) }}</td>
                                    <td class="text-end fw-bold pe-4 {{ $sale->service_request_id ? 'text-muted' : 'text-success' }}">
                                        @if($sale->service_request_id)
                                            <span title="{{ __('external_materials.excluded_from_profit') }}">—</span>
                                        @else
                                            {{ business_setting('currency', 'TZS') }} {{ number_format($sale->profit_additional_charges, 2) }}
                                        @endif
                                    </td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <div class="d-md-none" id="sale-items-mobile">
                        @foreach($sale->items as $item)
                        @php
                            $itemType = $item->product_id ? 'product' : 'service';
                            $itemModel = $item->product_id ? $item->product : $item->service;
                            $hasImage = $itemModel && !empty($itemModel->image);
                            $imgSrc = $hasImage ? Storage::url($itemModel->image) : '';
                            $sku = $itemModel ? ($item->product_id ? $itemModel->sku : 'SRV-' . str_pad($itemModel->id, 4, '0', STR_PAD_LEFT)) : '-';
                            $name = $itemModel ? $itemModel->name : ($item->product_id ? 'Deleted Product' : 'Deleted Service');
                            $saleTaxRate = (float)($sale->tax ?? 0);
                            $taxAmount = $saleTaxRate > 0 ? ($item->subtotal * ($saleTaxRate / 100)) : 0;
                        @endphp
                        <div class="sale-mobile-item mobile-item-row" data-name="{{ strtolower($name) }}">
                            <div class="d-flex align-items-start gap-2.5">
                                @if($imgSrc)
                                    <img src="{{ $imgSrc }}" class="rounded border flex-shrink-0" style="width: 42px; height: 42px; object-fit: cover;">
                                @elseif($itemType == 'service')
                                    <div class="d-flex align-items-center justify-content-center bg-info-subtle text-primary rounded flex-shrink-0" style="width: 42px; height: 42px;">
                                        <i class="bi bi-briefcase"></i>
                                    </div>
                                @else
                                    <div class="d-flex align-items-center justify-content-center bg-light text-secondary rounded flex-shrink-0" style="width: 42px; height: 42px;">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                @endif
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-bold text-dark text-break" style="font-size: 0.92rem;">{{ $name }}</div>
                                    <div class="text-muted" style="font-size: 11px;">SKU: {{ $sku }}</div>
                                    @if($item->serial_numbers)
                                        <div class="text-muted text-break" style="font-size: 11px;">IMEI / Serial: {{ implode('; ', $item->serial_numbers) }}</div>
                                    @endif
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ business_setting('currency', 'TZS') }} {{ number_format($item->subtotal, 2) }}</div>
                                    <div class="fw-semibold text-success" style="font-size: 0.75rem;">+{{ business_setting('currency', 'TZS') }} {{ number_format($item->profit_amount, 2) }}</div>
                                </div>
                            </div>
                            <div class="sale-mobile-meta-grid">
                                <div>
                                    <span class="sale-mobile-meta-label">Quantity</span>
                                    <span class="sale-mobile-meta-val">{{ format_quantity($item->display_quantity) }} {{ $item->display_unit }}</span>
                                </div>
                                <div>
                                    <span class="sale-mobile-meta-label">Selling Price</span>
                                    <span class="sale-mobile-meta-val">{{ business_setting('currency', 'TZS') }} {{ number_format($item->display_price, 2) }}</span>
                                </div>
                                <div>
                                    <span class="sale-mobile-meta-label">Purchase Price</span>
                                    <span class="sale-mobile-meta-val">{{ business_setting('currency', 'TZS') }} {{ number_format((float) $item->cost_price * (float) ($item->conversion_factor ?? 1), 2) }}</span>
                                </div>
                                <div>
                                    <span class="sale-mobile-meta-label">Tax ({{ (float)($sale->tax ?? 0) > 0 ? (number_format($sale->tax, 0) . '%') : '0%' }})</span>
                                    <span class="sale-mobile-meta-val">{{ business_setting('currency', 'TZS') }} {{ number_format($taxAmount, 2) }}</span>
                                </div>
                            </div>
                        </div>
                        @endforeach

                        @if((float) ($sale->additional_charges ?? 0) > 0)
                        <div class="sale-mobile-item mobile-item-row" data-name="additional charges">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded flex-shrink-0" style="width: 42px; height: 42px;">
                                        <i class="bi bi-plus-circle"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.92rem;">Additional Charges</div>
                                        <div class="text-muted" style="font-size: 11px;">Extra sale charge</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->additional_charges, 2) }}</div>
                                    @if(!$sale->service_request_id)
                                        <div class="fw-semibold text-success" style="font-size: 0.75rem;">+{{ business_setting('currency', 'TZS') }} {{ number_format($sale->profit_additional_charges, 2) }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            @if($sale->returns->isNotEmpty())
            <div class="invoice-card">
                <div class="invoice-card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-arrow-counterclockwise text-danger"></i> Returned Items
                    </h5>
                </div>
                <div class="invoice-card-body">
                    @foreach($sale->returns as $saleReturn)
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                            <div>
                                <strong>{{ $saleReturn->return_no }}</strong>
                                <span class="text-muted small ms-2">{{ $saleReturn->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <span class="text-danger fw-bold">
                                Return value: {{ business_setting('currency', 'TZS') }} {{ number_format((float) $saleReturn->return_value, 2) }}
                                ({{ str_replace('_', ' ', $saleReturn->refund_method) }})
                            </span>
                        </div>
                        @foreach($saleReturn->items->groupBy('sale_item_id') as $returnItems)
                            @php
                                $returnedSaleItem = $returnItems->first()->saleItem;
                                $returnedProduct = $returnedSaleItem?->product;
                            @endphp
                            <div class="d-flex justify-content-between text-muted small py-1">
                                <span>{{ $returnedProduct?->name ?? 'Product' }} × {{ rtrim(rtrim(number_format($returnedSaleItem ? $returnedSaleItem->displayQuantityFor((float) $returnItems->sum('quantity')) : (float) $returnItems->sum('quantity'), 6, '.', ','), '0'), '.') }} {{ $returnedSaleItem?->display_unit }}</span>
                                <span>{{ business_setting('currency', 'TZS') }} {{ number_format((float) $returnItems->sum('return_value'), 2) }}</span>
                            </div>
                        @endforeach
                        <div class="text-muted small mt-2">
                            <strong>Reason:</strong> {{ ucwords(str_replace('_', ' ', $saleReturn->reason)) }}
                        </div>
                        @if($saleReturn->note)
                            <div class="text-muted small mt-1"><strong>Note:</strong> {{ $saleReturn->note }}</div>
                        @endif
                    </div>
                    @endforeach
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Total cash refunded</span>
                        <span class="text-danger">{{ business_setting('currency', 'TZS') }} {{ number_format((float) $sale->returns->sum('refund_amount'), 2) }}</span>
                    </div>
                </div>
            </div>
            @endif

            <!-- Notes Card -->
            <div class="invoice-card">
                <div class="invoice-card-header bg-white border-bottom-0 py-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-file-earmark-text text-muted"></i> Sale Notes
                    </h5>
                </div>
                <div class="invoice-card-body pt-0">
                    <div class="p-3 border rounded-3 bg-light" style="font-size: 0.9rem; color: var(--invoice-text-dark);">
                        {{ $sale->note ?: 'Walk-in customer sale' }}
                    </div>
                </div>
            </div>

            <!-- Activity Timeline -->
            <div class="invoice-card">
                <div class="invoice-card-header bg-white border-bottom-0 py-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-clock-history text-muted"></i> Activity Timeline
                    </h5>
                </div>
                <div class="invoice-card-body pt-0">
                    <div class="timeline">
                        <!-- Invoice Created -->
                        <div class="timeline-item">
                            <span class="timeline-icon completed">
                                <i class="bi bi-check-lg"></i>
                            </span>
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Invoice created</h6>
                                    <span class="text-xs text-muted" style="font-size: 11px;">{{ $sale->created_at->format('d F Y • h:i A') }}</span>
                                </div>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1" style="font-size: 11px; font-weight: 600;">
                                    {{ $sale->creator->name }}
                                </span>
                            </div>
                        </div>

                        <!-- Payment Timeline Status -->
                        <div class="timeline-item">
                            <span class="timeline-icon pending">
                                <span class="rounded-circle bg-secondary" style="width: 8px; height: 8px; display: inline-block;"></span>
                            </span>
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    @if($isProforma)
                                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Proforma created</h6>
                                        <span class="text-xs text-muted" style="font-size: 11px;">Stock has not been reduced</span>
                                    @elseif($sale->payment_status == 'paid')
                                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Payment complete</h6>
                                        <span class="text-xs text-muted" style="font-size: 11px;">Invoice fully paid</span>
                                    @elseif($sale->payment_status == 'partial')
                                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Partial payment received</h6>
                                        <span class="text-xs text-muted" style="font-size: 11px;">Awaiting outstanding payment</span>
                                    @elseif($sale->payment_status == 'returned')
                                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Sale fully returned</h6>
                                        <span class="text-xs text-muted" style="font-size: 11px;">All returnable items have been returned</span>
                                    @else
                                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.9rem;">Payment pending</h6>
                                        <span class="text-xs text-muted" style="font-size: 11px;">Awaiting payment</span>
                                    @endif
                                </div>
                                <span class="badge bg-{{ $isProforma ? 'info' : ($sale->payment_status == 'paid' ? 'success' : ($sale->payment_status == 'partial' ? 'warning' : ($sale->payment_status == 'returned' ? 'danger' : 'secondary'))) }}-subtle text-{{ $isProforma ? 'info' : ($sale->payment_status == 'paid' ? 'success' : ($sale->payment_status == 'partial' ? 'warning' : ($sale->payment_status == 'returned' ? 'danger' : 'secondary'))) }} rounded-pill px-2.5 py-1 text-capitalize" style="font-size: 11px; font-weight: 600;">
                                    {{ $isProforma ? 'proforma' : $sale->payment_status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Info & Summary -->
        <div class="col-lg-4">
            <!-- Invoice Information -->
            <div class="invoice-card">
                <div class="invoice-card-header bg-white border-bottom-0 pb-1 pt-4">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-info-circle text-primary"></i> Invoice Information
                    </h5>
                    @if($isProforma)
                        <span class="badge bg-info-subtle text-info rounded-pill px-2.5 py-1" style="font-size: 11px; font-weight: 600;">Proforma</span>
                    @elseif($sale->payment_status == 'paid')
                        <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1" style="font-size: 11px; font-weight: 600;">Paid</span>
                    @elseif($sale->payment_status == 'partial')
                        <span class="badge bg-warning-subtle text-warning rounded-pill px-2.5 py-1" style="font-size: 11px; font-weight: 600;">Partial</span>
                    @elseif($sale->payment_status == 'returned')
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1" style="font-size: 11px; font-weight: 600;">Returned</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2.5 py-1" style="font-size: 11px; font-weight: 600;">Payment Due</span>
                    @endif
                </div>
                <div class="invoice-card-body">
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-receipt"></i> {{ $isProforma ? 'Proforma Number' : 'Invoice Number' }}</span>
                        <span class="detail-value text-primary">{{ $sale->sale_no }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-buildings"></i> Branch</span>
                        <span class="detail-value">{{ $sale->branch->name }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-person"></i> Customer</span>
                        <span class="detail-value">{{ $sale->customer->name ?? 'Walk-in Customer' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-calendar3"></i> Sale Date</span>
                        <span class="detail-value">{{ $sale->sale_date->format('d M Y') }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-person-check"></i> Processed By</span>
                        <span class="detail-value">{{ $sale->creator->name }}</span>
                    </div>
                    <div class="detail-row mb-0">
                        <span class="detail-label"><i class="bi bi-credit-card"></i> Payment Terms</span>
                        <span class="detail-value text-dark">Due on receipt</span>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="invoice-card">
                <div class="invoice-card-header bg-white border-bottom-0 pb-1 pt-4">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-pie-chart text-primary"></i> Financial Summary
                    </h5>
                </div>
                <div class="invoice-card-body">
                    <div class="financial-line">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->subtotal, 2) }}</span>
                    </div>
                    
                    <div class="financial-line">
                        <span class="text-muted">Discount</span>
                        <span class="text-danger">- {{ business_setting('currency', 'TZS') }} {{ number_format($sale->discount, 2) }}</span>
                    </div>
                    
                    <div class="financial-line">
                        <span class="text-muted">Tax ({{ (float)($sale->tax ?? 0) > 0 ? (number_format($sale->tax, 0) . '%') : '0%' }})</span>
                        <span class="text-primary">+ {{ business_setting('currency', 'TZS') }} {{ number_format($sale->tax, 2) }}</span>
                    </div>

                    <div class="financial-line">
                        <span class="text-muted">Additional Charges</span>
                        <span class="text-primary">+ {{ business_setting('currency', 'TZS') }} {{ number_format($sale->additional_charges, 2) }}</span>
                    </div>

                    @if((float) $sale->returns->sum('return_value') > 0)
                    <div class="financial-line">
                        <span class="text-muted">Returned items</span>
                        <span class="text-danger">- {{ business_setting('currency', 'TZS') }} {{ number_format((float) $sale->returns->sum('return_value'), 2) }}</span>
                    </div>
                    @endif

                    <hr class="my-3" style="border-style: dashed;">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <span class="fw-bold text-dark fs-6">Grand Total</span>
                        <h4 class="fw-extrabold text-primary mb-0">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->total, 2) }}</h4>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 p-3 rounded profit-summary-box">
                        <span class="fw-bold text-success fs-6"><i class="bi bi-graph-up-arrow me-1"></i> Profit</span>
                        <h5 class="fw-extrabold text-success mb-0">{{ business_setting('currency', 'TZS') }} {{ number_format($netSaleProfit, 2) }}</h5>
                    </div>

                    @php
                        $percentage = $sale->total > 0 ? min(100, round(($sale->paid_amount / $sale->total) * 100)) : 0;
                        $statusClass = $sale->payment_status == 'paid' ? 'success' : ($sale->payment_status == 'partial' ? 'warning' : 'danger');
                    @endphp
                    
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 10px;">Payment Progress</span>
                            <span class="fw-bold text-{{ $statusClass }} small">{{ $percentage }}%</span>
                        </div>
                        <div class="progress" style="height: 6px; border-radius: 3px;">
                            <div class="progress-bar bg-{{ $statusClass }}" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <div class="financial-line mb-3">
                        <span class="text-muted">Amount Paid</span>
                        <span class="fw-semibold text-success">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->paid_amount, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between p-3 rounded-3 mb-4 outstanding-balance-box">
                        <span class="fw-bold text-danger small">Outstanding Balance</span>
                        <span class="fw-extrabold text-danger">{{ business_setting('currency', 'TZS') }} {{ number_format($sale->due_amount, 2) }}</span>
                    </div>

                    <div class="d-flex flex-column gap-2.5">
                        @if(!$isProforma && $sale->due_amount > 0)
                        <a href="{{ $salesPaymentCreateRoute }}" class="btn btn-success w-100 py-2.5 fw-bold rounded-3 d-flex align-items-center justify-content-center gap-2 shadow-xs" style="background-color: var(--invoice-success); border-color: var(--invoice-success);">
                            <i class="bi bi-wallet2"></i> Record Payment
                        </a>
                        @endif

                        <div class="dropdown w-100">
                            <button type="button" class="btn btn-outline-primary w-100 py-2.5 fw-bold rounded-3 d-flex align-items-center justify-content-center gap-2 border-primary-subtle" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--invoice-primary);">
                                <i class="bi bi-send"></i> Send Invoice
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end w-100 border-0 shadow-sm py-2" style="border: 1px solid var(--invoice-border-color) !important; border-radius: 10px;">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ $whatsappInvoiceUrl }}" target="_blank" rel="noopener" style="font-size: 13px;">
                                        <i class="bi bi-whatsapp text-success"></i> WhatsApp
                                    </a>
                                </li>
                                @if($customerEmail)
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ $emailInvoiceUrl }}" style="font-size: 13px;">
                                        <i class="bi bi-envelope text-primary"></i> Email
                                    </a>
                                </li>
                                @endif
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ $salesPrintRoute }}?download=pdf" target="_blank" style="font-size: 13px;">
                                        <i class="bi bi-file-earmark-pdf text-danger"></i> Download PDF
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="invoice-card">
    <div class="invoice-card-header bg-white py-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                <i class="bi bi-calendar2-check text-primary"></i> Payment Installments
            </h5>
            <small class="text-muted">Payments recorded against this sale, including any refunds.</small>
        </div>
        <span class="badge bg-primary-subtle text-primary rounded-pill">
            {{ $sale->payments->where('amount', '>', 0)->count() }} installment{{ $sale->payments->where('amount', '>', 0)->count() === 1 ? '' : 's' }}
        </span>
    </div>
    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light text-muted small text-uppercase">
                <tr>
                    <th class="ps-4">Payment</th>
                    <th>Date</th>
                    <th>Method</th>
                    <th>Reference / Note</th>
                    <th>Received by</th>
                    <th class="text-end pe-4">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $installmentNumber = 0;
                    $paymentRows = $sale->payments->sortBy('paid_at')->values();
                @endphp
                @forelse($paymentRows as $payment)
                    @php
                        $isRefund = (float) $payment->amount < 0;
                        if (!$isRefund) {
                            $installmentNumber++;
                        }
                    @endphp
                    <tr>
                        <td class="ps-4 fw-semibold {{ $isRefund ? 'text-danger' : 'text-dark' }}">
                            {{ $isRefund ? 'Refund' : 'Installment ' . $installmentNumber }}
                        </td>
                        <td class="text-nowrap">
                            {{ $payment->paid_at?->format('d M Y, H:i') ?? $payment->created_at?->format('d M Y, H:i') ?? '-' }}
                        </td>
                        <td>
                            <span class="badge {{ $isRefund ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }} rounded-pill text-uppercase">
                                {{ str_replace('_', ' ', $payment->method) }}
                            </span>
                        </td>
                        <td>
                            <div>{{ $payment->reference ?? '-' }}</div>
                            @if($payment->note)
                                <small class="text-muted">{{ $payment->note }}</small>
                            @endif
                        </td>
                        <td>{{ $payment->receiver->name ?? 'System' }}</td>
                        <td class="text-end pe-4 fw-bold {{ $isRefund ? 'text-danger' : 'text-success' }}">
                            {{ business_setting('currency', 'TZS') }} {{ number_format((float) $payment->amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            No payment installments have been recorded for this sale.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-md-none">
        @php
            $mobileInstallmentNumber = 0;
        @endphp
        @forelse($paymentRows as $payment)
            @php
                $isRefund = (float) $payment->amount < 0;
                if (!$isRefund) {
                    $mobileInstallmentNumber++;
                }
            @endphp
            <div class="sale-mobile-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold {{ $isRefund ? 'text-danger' : 'text-dark' }}">
                            {{ $isRefund ? 'Refund' : 'Installment ' . $mobileInstallmentNumber }}
                        </div>
                        <div class="text-muted" style="font-size: 12px;">
                            {{ $payment->paid_at?->format('d M Y, H:i') ?? $payment->created_at?->format('d M Y, H:i') ?? '-' }}
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold {{ $isRefund ? 'text-danger' : 'text-success' }}">
                            {{ business_setting('currency', 'TZS') }} {{ number_format((float) $payment->amount, 2) }}
                        </div>
                        <span class="badge {{ $isRefund ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }} rounded-pill text-uppercase" style="font-size: 10px;">
                            {{ str_replace('_', ' ', $payment->method) }}
                        </span>
                    </div>
                </div>
                <div class="mt-2 d-flex justify-content-between flex-wrap gap-2 text-muted" style="font-size: 12px;">
                    <span>Ref: {{ $payment->reference ?? '-' }}@if($payment->note) • {{ $payment->note }}@endif</span>
                    <span>By: {{ $payment->receiver->name ?? 'System' }}</span>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-4 px-3">
                No payment installments have been recorded for this sale.
            </div>
        @endforelse
    </div>
</div>
</div>

@if($canReturnSales && !$isProforma && $sale->items->contains(fn ($item) => $item->product_id && $item->product && $item->product->tracksInventory() && (float) $item->quantity > (float) $item->returns->sum('quantity')))
<div class="modal fade" id="returnItemsModal" tabindex="-1" aria-labelledby="returnItemsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <form action="{{ $salesReturnStoreRoute }}" method="POST" id="returnItemsForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="returnItemsModalLabel">Return Items</h5>
                    <div class="text-muted small">Sale {{ $sale->sale_no }} — select the quantity being returned.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info small">
                    Returned value reduces any outstanding balance first. A cash refund is recorded only for the amount already paid above the value of items kept.
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-center">Sold</th>
                                <th class="text-center">Already returned</th>
                                <th class="text-center">Return now</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sale->items as $item)
                                @if($item->product_id && $item->product && $item->product->tracksInventory())
                                    @php
                                        $returnUnits = app(\App\Services\StockFlowKP\ReturnUnitService::class)->options($item);
                                        $returnedQty = (float) $item->returns->sum('quantity');
                                        $returnableQty = max(0, (float) $item->quantity - $returnedQty);
                                    @endphp
                                    @if($returnableQty > 0)
                                    <tr data-return-row>
                                        <td>
                                            <div class="fw-semibold">{{ $item->product->name }}</div>
                                            @if($item->product->track_serials)<small class="text-muted">{{ __('serial_tracking.full_return') }}</small>@endif
                                            <div class="text-muted small">{{ business_setting('currency', 'TZS') }} <span data-return-price>{{ number_format((float) $item->price * $returnValueFactor, 2) }}</span> / <span data-return-unit>{{ $returnUnits['base']['name'] }}</span></div>
                                        </td>
                                        <td class="text-center"><span data-return-sold="{{ $item->quantity }}">{{ format_quantity($item->quantity) }}</span>
                                            <small class="d-block" data-return-unit>{{ $returnUnits['base']['name'] }}</small></td>
                                        <td class="text-center"><span data-return-previous="{{ $returnedQty }}">{{ format_quantity($returnedQty) }}</span>
                                            <small class="d-block" data-return-unit>{{ $returnUnits['base']['name'] }}</small></td>
                                        <td style="min-width: 155px;">
                                            @if(count($returnUnits) > 1)
                                            <select class="form-select form-select-sm mb-2 return-unit" name="return_units[{{ $item->id }}]" aria-label="Return unit for {{ $item->product->name }}">
                                                @foreach($returnUnits as $key => $returnUnit)
                                                    <option value="{{ $key }}" data-factor="{{ $returnUnit['factor'] }}" @selected($key === ((float) $item->conversion_factor > 1 ? 'package' : 'base'))>{{ $returnUnit['name'] }}</option>
                                                @endforeach
                                            </select>
                                            @else
                                                <div class="small text-muted mb-2">{{ $returnUnits['base']['name'] }}</div>
                                                <input type="hidden" class="return-unit" name="return_units[{{ $item->id }}]" value="base" data-factor="1" data-unit-name="{{ $returnUnits['base']['name'] }}">
                                            @endif
                                            <input
                                                type="number"
                                                class="form-control text-center return-quantity"
                                                name="items[{{ $item->id }}]"
                                                value="0"
                                                min="0"
                                                max="{{ number_format($returnableQty, 3, '.', '') }}"
                                                step="{{ $item->product->acceptsDecimalQuantity() ? '0.001' : '1' }}"
                                                data-base-max="{{ $returnableQty }}"
                                                data-unit-value="{{ (float) $item->price * $returnValueFactor }}"
                                                aria-label="Quantity to return for {{ $item->product->name }}">
                                            <small class="text-muted d-block mt-1" data-return-amount-unit></small>
                                        </td>
                                    </tr>
                                    @endif
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between fw-bold border-top pt-3">
                    <span>Estimated return value</span>
                    <span>{{ business_setting('currency', 'TZS') }} <span id="returnValuePreview">0.00</span></span>
                </div>
                <div class="mt-3">
                    <label for="refund_method" class="form-label fw-semibold">Refund method</label>
                    <select name="refund_method" id="refund_method" class="form-select" required>
                        <option value="cash">Cash</option>
                        <option value="mobile_money">Mobile money</option>
                        <option value="bank">Bank</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="mt-3">
                    <label for="return_reason" class="form-label fw-semibold">Reason for return <span class="text-danger">*</span></label>
                    <select name="reason" id="return_reason" class="form-select" required>
                        <option value="">Select a reason</option>
                        <option value="customer_did_not_like">Customer did not like the product</option>
                        <option value="wrong_item">Wrong item supplied</option>
                        <option value="damaged_item">Product was damaged</option>
                        <option value="quality_issue">Product quality issue</option>
                        <option value="other">Other (explain in note)</option>
                    </select>
                </div>
                <div class="mt-3">
                    <label for="return_note" class="form-label fw-semibold">Note (optional)</label>
                    <textarea name="note" id="return_note" class="form-control" rows="2" maxlength="1000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Return & Refund</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('items-search');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                const rows = document.querySelectorAll('#sale-items-table tbody tr.item-row, #sale-items-mobile .mobile-item-row');
                
                rows.forEach(row => {
                    const productName = row.getAttribute('data-name');
                    if (productName && productName.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }

        const returnForm = document.getElementById('returnItemsForm');
        if (returnForm) {
            const quantityInputs = returnForm.querySelectorAll('.return-quantity');
            const returnValuePreview = document.getElementById('returnValuePreview');
            const selectedReturnUnit = control => ({
                factor: Number(control.selectedOptions?.[0]?.dataset.factor ?? control.dataset.factor),
                name: control.selectedOptions?.[0]?.textContent.trim() ?? control.dataset.unitName,
            });
            const updateReturnPreview = () => {
                let total = 0;
                quantityInputs.forEach((input) => {
                    const quantity = Math.min(
                        Math.max(0, parseFloat(input.value) || 0),
                        parseFloat(input.max) || 0
                    );
                    const row = input.closest('[data-return-row]');
                    const select = row.querySelector('.return-unit');
                    row.querySelector('[data-return-amount-unit]').textContent = `${(Number(input.value) || 0).toLocaleString('en-TZ', {maximumFractionDigits: 6})} ${selectedReturnUnit(select).name}`;
                    total += quantity * selectedReturnUnit(select).factor * (parseFloat(input.dataset.unitValue) || 0);
                });
                returnValuePreview.textContent = total.toLocaleString('en-TZ', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            };

            const updateReturnUnit = (select, convertQuantity = false) => {
                const row = select.closest('[data-return-row]');
                const input = row.querySelector('.return-quantity');
                const factor = selectedReturnUnit(select).factor;
                if (convertQuantity) input.value = Number((Number(input.value) * Number(input.dataset.factor || 1) / factor).toFixed(6));
                input.dataset.factor = factor;
                input.max = Number(input.dataset.baseMax) / factor;
                // Fractional packages are valid when they represent valid stock quantities.
                input.step = 'any';
                row.querySelectorAll('[data-return-unit]').forEach(el => el.textContent = selectedReturnUnit(select).name);
                row.querySelector('[data-return-sold]').textContent = (Number(row.querySelector('[data-return-sold]').dataset.returnSold) / factor).toLocaleString('en-TZ', {maximumFractionDigits: 6});
                row.querySelector('[data-return-previous]').textContent = (Number(row.querySelector('[data-return-previous]').dataset.returnPrevious) / factor).toLocaleString('en-TZ', {maximumFractionDigits: 6});
                row.querySelector('[data-return-price]').textContent = (Number(input.dataset.unitValue) * factor).toLocaleString('en-TZ', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                updateReturnPreview();
            };
            returnForm.querySelectorAll('.return-unit').forEach(select => {
                updateReturnUnit(select);
                if (select.tagName === 'SELECT') select.addEventListener('change', () => updateReturnUnit(select, true));
            });
            quantityInputs.forEach((input) => input.addEventListener('input', updateReturnPreview));
            returnForm.addEventListener('submit', (event) => {
                if (![...quantityInputs].some((input) => (parseFloat(input.value) || 0) > 0)) {
                    event.preventDefault();
                    window.alert('Choose a quantity to return.');
                }
            });
        }
    });
</script>
@endsection
