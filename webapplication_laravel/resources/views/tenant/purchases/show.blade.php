@extends('layouts.business')

@section('title', __('messages.purchase_details_title', ['no' => $purchase->purchase_no]))

@section('content')
<style>
    :root {
        --purchase-primary: #1264f4;
        --purchase-success: #08a66c;
        --purchase-warning: #fd7e14;
        --purchase-danger: #ef3340;
        --purchase-text-dark: #101828;
        --purchase-text-muted: #475569;
        --purchase-border-color: #e2e8f0;
    }

    .purchase-container {
        width: 100%;
        padding-bottom: 40px;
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

    .purchase-card {
        background: #ffffff;
        border: 1px solid var(--purchase-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.02);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .purchase-card-header {
        padding: 20px 24px;
        background: #ffffff;
        border-bottom: 1px solid var(--purchase-border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .purchase-card-body {
        padding: 24px;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
        font-size: 0.9rem;
    }

    .detail-label {
        color: var(--purchase-text-muted);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .detail-value {
        color: var(--purchase-text-dark);
        font-weight: 600;
    }

    .financial-line {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 0.9rem;
    }

    .purchase-container .table th {
        font-size: 0.75rem !important;
        letter-spacing: 0.5px;
        font-weight: 700;
        color: #475569 !important;
    }

    /* Dark Mode Overrides for Purchase Show View */
    html[data-bs-theme="dark"] {
        --purchase-text-dark: #f8fafc;
        --purchase-text-muted: #94a3b8;
        --purchase-border-color: #1e293b;
    }

    html[data-bs-theme="dark"] .purchase-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .purchase-card-header {
        background-color: #0b1329 !important;
        border-bottom-color: #1e293b !important;
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .detail-label {
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .detail-value {
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .text-dark {
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .text-muted {
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .breadcrumb-item.active {
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .financial-line span {
        color: #cbd5e1 !important;
    }

    html[data-bs-theme="dark"] .financial-line strong,
    html[data-bs-theme="dark"] .financial-line h5 {
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .table thead th {
        color: #94a3b8 !important;
        background-color: #0e172e !important;
        border-bottom-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .table tbody tr td {
        border-bottom-color: #1e293b !important;
        color: #cbd5e1 !important;
    }

    html[data-bs-theme="dark"] .bg-light {
        background-color: #0e172e !important;
    }

    html[data-bs-theme="dark"] .bg-white.text-dark,
    html[data-bs-theme="dark"] .btn.bg-white {
        background-color: #0e172e !important;
        color: #f8fafc !important;
        border-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .badge-status-paid {
        background-color: rgba(34, 197, 94, 0.2) !important;
        color: #4ade80 !important;
    }

    html[data-bs-theme="dark"] .badge-status-partial {
        background-color: rgba(245, 158, 11, 0.2) !important;
        color: #fbbf24 !important;
    }

    html[data-bs-theme="dark"] .badge-status-due {
        background-color: rgba(239, 68, 68, 0.2) !important;
        color: #f87171 !important;
    }

    html[data-bs-theme="dark"] .outstanding-box-due {
        background-color: rgba(239, 68, 68, 0.15) !important;
        border-color: rgba(239, 68, 68, 0.3) !important;
    }

    html[data-bs-theme="dark"] .outstanding-box-due span {
        color: #f87171 !important;
    }

    html[data-bs-theme="dark"] .outstanding-box-paid {
        background-color: rgba(34, 197, 94, 0.15) !important;
        border-color: rgba(34, 197, 94, 0.3) !important;
    }

    html[data-bs-theme="dark"] .outstanding-box-paid span {
        color: #4ade80 !important;
    }
    .purchase-header {
        margin-bottom: 24px;
        border: 1px solid var(--purchase-border-color);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 4px 20px rgba(16, 24, 40, 0.03);
        overflow: hidden;
    }
    .purchase-header-main {
        padding: 24px;
        background: linear-gradient(110deg, rgba(18, 100, 244, 0.045), transparent 75%);
    }
    .purchase-title-row { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 14px; }
    .purchase-title {
        margin: 0;
        color: var(--purchase-text-dark);
        font-size: clamp(1.3rem, 2.5vw, 1.75rem);
        font-weight: 800;
        letter-spacing: -0.6px;
        overflow-wrap: anywhere;
    }
    .purchase-draft-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border: 1px solid rgba(18, 100, 244, 0.2);
        border-radius: 999px;
        background: rgba(18, 100, 244, 0.08);
        color: var(--purchase-primary);
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .purchase-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 20px;
        margin-top: 12px;
        color: var(--purchase-text-muted);
        font-size: 0.82rem;
    }
    .purchase-meta span { display: inline-flex; align-items: center; gap: 7px; }
    .purchase-draft-help { margin: 14px 0 0; color: var(--purchase-text-muted); font-size: 0.82rem; }
    .purchase-header-actions {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px 24px;
        padding: 16px 24px;
        border-top: 1px solid var(--purchase-border-color);
    }
    .purchase-action-group { display: flex; flex-wrap: wrap; gap: 10px; }
    .purchase-action-group form { display: flex; margin: 0; }
    .purchase-secondary-actions { margin-left: auto; }
    .purchase-header-actions .btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        min-height: 42px;
        padding: 10px 16px;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.4;
    }
    .purchase-header-actions .btn-outline-secondary {
        --bs-btn-color: var(--purchase-text-dark);
        --bs-btn-border-color: var(--purchase-border-color);
        --bs-btn-hover-bg: #f1f5f9;
        --bs-btn-hover-color: #101828;
        --bs-btn-hover-border-color: #cbd5e1;
    }
    .purchase-container .detail-row { gap: 16px; align-items: flex-start; }
    .purchase-container .detail-label { flex-shrink: 0; }
    .purchase-container .detail-value { text-align: right; overflow-wrap: anywhere; min-width: 0; }
    .purchase-container .financial-line { gap: 12px; flex-wrap: wrap; }
    .purchase-container .table td { padding-top: 16px; padding-bottom: 16px; }
    .purchase-container .table th { white-space: nowrap; }
    .purchase-container #purchase-items-table { min-width: 760px; }
    .purchase-item-search { width: 220px; max-width: 100%; }
    html[data-bs-theme="dark"] .purchase-header { background: #0b1329; }
    html[data-bs-theme="dark"] .purchase-draft-badge { color: #93b8ff; }
    html[data-bs-theme="dark"] .purchase-header-actions .btn-outline-secondary {
        --bs-btn-hover-bg: #1e293b;
        --bs-btn-hover-color: #f8fafc;
        --bs-btn-hover-border-color: #475569;
    }
    @media (max-width: 575.98px) {
        .purchase-header-main { padding: 20px 16px; }
        .purchase-header-actions { padding: 16px; }
        .purchase-action-group { width: 100%; }
        .purchase-action-group > * { flex: 1 1 auto; }
        .purchase-action-group form .btn { width: 100%; }
        .purchase-container .purchase-card-header,
        .purchase-container .purchase-card-body { padding-left: 16px !important; padding-right: 16px !important; }
        .purchase-container .purchase-card-body.p-0 { padding: 0 !important; }
        .purchase-item-search { width: 100%; }
    }
</style>

<div class="purchase-container pt-2 mt-2">
    @if(session('success'))
    <div class="alert alert-success border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div>{{ session('success') }}</div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill fs-5"></i>
        <div>{{ session('error') }}</div>
    </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <!-- Breadcrumbs & Header -->
    <section class="purchase-header" aria-labelledby="purchase-title">
        <div class="purchase-header-main">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb mb-0 small" style="--bs-breadcrumb-divider: '>';">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.purchases.index') }}" class="text-decoration-none fw-semibold text-primary">Purchases</a></li>
                    <li class="breadcrumb-item active text-muted" aria-current="page">Purchase Details</li>
                </ol>
            </nav>
            <div class="purchase-title-row">
                <h1 id="purchase-title" class="purchase-title">Purchase {{ $purchase->purchase_no }}</h1>
                @if($purchase->store_status === 'draft')
                    <span class="purchase-draft-badge"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Proposal · Draft</span>
                @else
                    @if($purchase->status == 'paid')
                        <span class="badge-status-paid">Paid</span>
                    @elseif($purchase->status == 'partial')
                        <span class="badge-status-partial">Partial</span>
                    @else
                        <span class="badge-status-due">Due</span>
                    @endif
                @endif
            </div>
            <div class="purchase-meta">
                <span><i class="bi bi-calendar3 me-1"></i> {{ $purchase->purchase_date->format('d F Y') }}</span>
                <span><i class="bi bi-geo-alt me-1"></i> {{ $purchase->branch->name }}</span>
            </div>
            @if($purchase->store_status === 'draft')
                <p class="purchase-draft-help">Review your proposal, then convert it to a final purchase to add these items to stock.</p>
            @endif
        </div>

        <!-- Header Action Buttons -->
        <div class="purchase-header-actions">
            @if($purchase->store_status === 'active' && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canAccessPurchases(auth()->user()))
            <a href="{{ route('tenant.purchases.edit', $purchase) }}" class="btn btn-primary"><i class="bi bi-pencil-square"></i> {{ (auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases')) && (!app(\App\Services\Tenant\Accounting\PurchaseJournalService::class)->enabled(auth()->user()) || app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManagePayables(auth()->user())) ? 'Edit Supplier / Discount' : 'Edit Supplier' }}</a>
            @endif
            @if($purchase->store_status === 'draft')
            <div class="purchase-action-group">
                <a href="{{ route('tenant.purchases.edit', $purchase->id) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square"></i> Edit Proposal
                </a>
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                <form action="{{ route('tenant.purchases.activate', $purchase->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to activate this proposal? This will add the items to your stock inventory.');">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle-fill"></i> Convert to Final (Add to Stock)
                    </button>
                </form>
                @endif
            </div>
            @endif
            <div class="purchase-action-group purchase-secondary-actions">
                <a href="{{ route('tenant.purchases.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
                <a href="{{ route('tenant.purchases.pdf', $purchase->id) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-download"></i> Download PDF
                </a>
            </div>
        </div>
    </section>


    <!-- Main Content Grid -->
    <div class="row">
        <!-- Left Side: Items & Notes & Stock Impact -->
        <div class="col-lg-8">
            <!-- Purchase Items Card -->
            <div class="purchase-card">
                <div class="purchase-card-header bg-white border-bottom-0 pt-4 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">Purchase Items</h5>
                        <span class="badge rounded-pill px-2.5 py-1 fw-semibold text-primary" style="background-color: #e0f2fe; color: #0369a1; font-size: 0.72rem;">
                            {{ $purchase->items->sum('quantity') }} units
                        </span>
                    </div>

                    <!-- Item Search -->
                    <div class="input-group input-group-sm purchase-item-search">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control border-start-0 bg-light" placeholder="Search items..." aria-label="Search purchase items" id="items-search" style="font-size: 0.82rem;">
                    </div>
                </div>

                <div class="purchase-card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="purchase-items-table">
                            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                                <tr>
                                    <th class="ps-4 py-3" style="width: 40%;">Product</th>
                                    <th class="text-center py-3">Purchased</th>
                                    <th class="text-center py-3 text-warning">Sold (FIFO)</th>
                                    <th class="text-center py-3 text-danger">Returned</th>
                                    <th class="text-center py-3 text-success">Remaining</th>
                                    <th class="text-end py-3">Unit Cost</th>
                                    <th class="text-end pe-4 py-3">Total Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchase->items as $item)
                                @php
                                    $hasImage = !empty($item->product->image);
                                    $imgSrc = $hasImage ? Storage::url($item->product->image) : '';
                                    $soldQty = $item->quantity - $item->remaining_qty;
                                    $returnedQty = $item->saleReturnItems->sum('quantity');
                                @endphp
                                <tr class="item-row" data-name="{{ strtolower($item->product->name) }}">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            @if($imgSrc)
                                                <img src="{{ $imgSrc }}" class="rounded border" style="width: 42px; height: 42px; object-fit: cover;">
                                            @else
                                                <div class="d-flex align-items-center justify-content-center bg-light text-secondary rounded border" style="width: 42px; height: 42px;">
                                                    <i class="bi bi-box-seam fs-5"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.92rem;">{{ $item->product->name }}</h6>
                                                @if($item->serials->isNotEmpty())
                                                    <div class="small mt-2">
                                                        <div class="text-muted mb-1">{{ __('serial_tracking.entries') }}</div>
                                                        @foreach($item->serials as $device)
                                                            @php
                                                                $editingDevice = $errors->any() && old('device_id') == $device->id;
                                                            @endphp
                                                            <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                                                <span class="badge bg-primary-subtle text-primary border px-2 py-2" style="font-size: 0.8rem; overflow-wrap: anywhere; white-space: normal;">{{ $device->identifiers->pluck('identifier')->implode(' / ') }}</span>
                                                                @if($device->status === 'in_stock' && !$device->sale_item_id && (auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases')))
                                                                    <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 fw-bold px-3 py-2" data-bs-toggle="collapse" data-bs-target="#edit-device-{{ $device->id }}" aria-controls="edit-device-{{ $device->id }}" aria-expanded="{{ $editingDevice ? 'true' : 'false' }}">
                                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                                        {{ __('serial_tracking.edit_identifiers') }}
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            @if($device->status === 'in_stock' && !$device->sale_item_id && (auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases')))
                                                                <div id="edit-device-{{ $device->id }}" class="collapse {{ $editingDevice ? 'show' : '' }}">
                                                                    <form method="POST" action="{{ route('tenant.purchases.devices.identifiers.update', [$purchase, $device]) }}" class="border rounded p-3 mb-3">
                                                                        @csrf
                                                                        @method('PUT')
                                                                        <label class="form-label fw-bold" for="device-identifiers-{{ $device->id }}">{{ __('serial_tracking.edit_identifiers') }}</label>
                                                                        <input type="text" id="device-identifiers-{{ $device->id }}" name="identifiers" class="form-control form-control-sm" value="{{ old('device_id') == $device->id ? old('identifiers') : $device->identifiers->pluck('identifier')->implode(', ') }}" required maxlength="1100">
                                                                        <input type="hidden" name="device_id" value="{{ $device->id }}">
                                                                        <div class="form-text">{{ __('serial_tracking.identifier_edit_help') }}</div>
                                                                        <button type="submit" class="btn btn-success btn-sm mt-2 px-3"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('messages.save') }}</button>
                                                                    </form>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @elseif($item->serial_entries)
                                                    <details class="small mt-1"><summary>{{ __('serial_tracking.entries') }}</summary>
                                                        @foreach($item->serial_entries as $device)<div>{{ implode(' / ', $device) }}</div>@endforeach
                                                    </details>
                                                @endif
                                                <small class="text-muted" style="font-size: 11px;">SKU: {{ $item->product->sku ?? '-' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-bold text-dark">{{ format_quantity($item->quantity) }} {{ $item->product->unit->short_name ?? '' }}
                                        @if($item->input_quantity !== null && (float) $item->conversion_factor !== 1.0)
                                            <small class="d-block text-muted">{{ format_quantity($item->input_quantity) }} {{ $item->inputUnit->short_name ?? 'purchase units' }} × {{ format_quantity($item->conversion_factor) }}</small>
                                        @endif</td>
                                    <td class="text-center fw-bold text-warning">{{ format_quantity($soldQty) }}</td>
                                    <td class="text-center">
                                        @if($item->saleReturnItems->isNotEmpty())
                                            <span class="fw-bold text-danger">{{ number_format((float) $returnedQty, 2) }}</span>
                                            @foreach($item->saleReturnItems->groupBy('sale_return_id') as $returnItems)
                                                @php
                                                    $purchaseReturn = $returnItems->first()->saleReturn;
                                                    $returnedSale = $returnItems->first()->saleItem?->sale;
                                                @endphp
                                                @if($purchaseReturn)
                                                    <div class="small mt-1">
                                                        <a href="{{ $returnedSale ? route('tenant.sales.show', $returnedSale) : '#' }}" class="text-danger text-decoration-none" @if(!$returnedSale) aria-disabled="true" @endif>
                                                            {{ $purchaseReturn->return_no }}
                                                        </a>
                                                        <span class="text-muted">
                                                            · {{ number_format((float) $returnItems->sum('quantity'), 2) }}
                                                            · {{ business_setting('currency', 'TZS') }} {{ number_format((float) $returnItems->sum('return_value'), 2) }}
                                                        </span>
                                                        <div class="text-muted">Reason: {{ ucwords(str_replace('_', ' ', $purchaseReturn->reason ?? 'other')) }}</div>
                                                        @if($purchaseReturn->note)
                                                            <div class="text-muted">Note: {{ $purchaseReturn->note }}</div>
                                                        @endif
                                                        @if($returnedSale)
                                                            <div><a href="{{ route('tenant.sales.show', $returnedSale) }}" class="text-muted text-decoration-none">Sale {{ $returnedSale->sale_no }}</a></div>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold text-success">{{ format_quantity($item->remaining_qty) }}</td>
                                    <td class="text-end text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($item->buy_price, 2) }}</td>
                                    <td class="text-end fw-bold text-dark pe-4">{{ business_setting('currency', 'TZS') }} {{ number_format($item->subtotal, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer bg-white border-top px-4 py-3 d-flex justify-content-between align-items-center" style="font-size: 0.88rem; color: #475569;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-box text-muted"></i>
                        <span>Total Items: <strong class="text-dark">{{ $purchase->items->count() }}</strong></span>
                    </div>
                    <div class="fw-bold text-primary">
                        Total Units: {{ $purchase->items->sum('quantity') }}
                    </div>
                </div>
            </div>


            <!-- Notes Card -->
            @if($purchase->note)
            <div class="purchase-card">
                <div class="purchase-card-header bg-white border-bottom-0 py-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-file-earmark-text text-muted"></i> Additional Notes
                    </h5>
                </div>
                <div class="purchase-card-body pt-0">
                    <div class="p-3 border rounded-3 bg-light" style="font-size: 0.9rem; color: var(--purchase-text-dark);">
                        {{ $purchase->note }}
                    </div>
                </div>
            </div>
            @endif
            @if($purchase->store_status === 'active')
            <!-- Related Sales Card -->
            <div class="purchase-card mt-4">
                <div class="purchase-card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-cart-check text-primary"></i> Related Sales (FIFO Allocations)
                    </h5>
                </div>
                <div class="purchase-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px;">
                                <tr>
                                    <th class="ps-3 py-3">Sale No</th>
                                    <th class="py-3">Date</th>
                                    <th class="py-3">Product</th>
                                    <th class="py-3 text-center">Qty Consumed</th>
                                    <th class="py-3 text-end">Sale Price</th>
                                    <th class="pe-3 py-3 text-end">Profit Generated</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $allAllocations = collect();
                                    foreach($purchase->items as $item) {
                                        if($item->saleItemAllocations) {
                                            foreach($item->saleItemAllocations as $allocation) {
                                                if($allocation->saleItem && $allocation->saleItem->sale) {
                                                    $allAllocations->push($allocation);
                                                }
                                            }
                                        }
                                    }
                                    // Sort by sale date descending
                                    $allAllocations = $allAllocations->sortByDesc(function($alloc) {
                                        return $alloc->saleItem->sale->sale_date;
                                    })->values();
                                    
                                    $hasAllocations = $allAllocations->count() > 0;
                                    $recentAllocations = $allAllocations->take(5);
                                    $hiddenAllocations = $allAllocations->slice(5);
                                @endphp

                                @if($hasAllocations)
                                    @foreach($recentAllocations as $allocation)
                                        <tr>
                                            <td class="ps-3">
                                                <a href="{{ route('tenant.sales.show', $allocation->saleItem->sale->id) }}" class="fw-bold text-primary text-decoration-none">
                                                    {{ $allocation->saleItem->sale->sale_no }}
                                                </a>
                                            </td>
                                            <td>{{ $allocation->saleItem->sale->sale_date->format('d M Y') }}</td>
                                            <td>{{ Str::limit($allocation->purchaseItem->product->name ?? 'Unknown', 20) }}</td>
                                            <td class="text-center fw-bold">{{ $allocation->quantity }}</td>
                                            <td class="text-end">{{ number_format($allocation->saleItem->price, 2) }}</td>
                                            <td class="pe-3 text-end fw-bold text-success">
                                                {{ number_format(($allocation->saleItem->price - $allocation->unit_cost) * $allocation->quantity, 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-info-circle d-block fs-3 mb-2 opacity-50"></i>
                                            No sales have been allocated to this purchase yet.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                            
                            @if($hiddenAllocations->count() > 0)
                            <tbody class="collapse" id="allSalesCollapse">
                                @foreach($hiddenAllocations as $allocation)
                                    <tr>
                                        <td class="ps-3">
                                            <a href="{{ route('tenant.sales.show', $allocation->saleItem->sale->id) }}" class="fw-bold text-primary text-decoration-none">
                                                {{ $allocation->saleItem->sale->sale_no }}
                                            </a>
                                        </td>
                                        <td>{{ $allocation->saleItem->sale->sale_date->format('d M Y') }}</td>
                                        <td>{{ Str::limit($allocation->purchaseItem->product->name ?? 'Unknown', 20) }}</td>
                                        <td class="text-center fw-bold">{{ $allocation->quantity }}</td>
                                        <td class="text-end">{{ number_format($allocation->saleItem->price, 2) }}</td>
                                        <td class="pe-3 text-end fw-bold text-success">
                                            {{ number_format(($allocation->saleItem->price - $allocation->unit_cost) * $allocation->quantity, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @endif
                        </table>
                    </div>
                    @if($hiddenAllocations->count() > 0)
                    <div class="text-center py-2 bg-light border-top">
                        <button class="btn btn-sm btn-link text-decoration-none fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#allSalesCollapse" aria-expanded="false" aria-controls="allSalesCollapse" onclick="this.innerText = this.innerText == 'View All Sales' ? 'View Less' : 'View All Sales'">View All Sales</button>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Other Stock Reductions Card -->
            @php
                $adjustmentAllocations = collect();
                foreach($purchase->items as $item) {
                    if($item->stockMovementAllocations) {
                        foreach($item->stockMovementAllocations as $allocation) {
                            if($allocation->stockMovement && $allocation->stockMovement->reference_type !== \App\Models\Sale::class) {
                                $adjustmentAllocations->push($allocation);
                            }
                        }
                    }
                }
                $adjustmentAllocations = $adjustmentAllocations->sortByDesc(function($alloc) {
                    return $alloc->stockMovement->created_at;
                })->values();
                $hasAdjustments = $adjustmentAllocations->count() > 0;
            @endphp

            @if($purchase->store_status === 'active' && $hasAdjustments)
            <div class="purchase-card mt-4" style="border-top: 3px solid #f59e0b !important;">
                <div class="purchase-card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-exclamation-triangle text-warning"></i> Other Reductions (Adjustments)
                    </h5>
                </div>
                <div class="purchase-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px;">
                                <tr>
                                    <th class="ps-3 py-3">Type</th>
                                    <th class="py-3">Date</th>
                                    <th class="py-3">Product</th>
                                    <th class="py-3 text-center">Qty Consumed</th>
                                    <th class="pe-3 py-3 text-end">Loss Generated</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($adjustmentAllocations as $allocation)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark text-capitalize">{{ str_replace('_', ' ', $allocation->stockMovement->type) }}</td>
                                    <td>{{ $allocation->stockMovement->created_at->format('d M Y') }}</td>
                                    <td>{{ Str::limit($allocation->purchaseItem->product->name ?? 'Unknown', 20) }}</td>
                                    <td class="text-center fw-bold">{{ $allocation->quantity }}</td>
                                    <td class="pe-3 text-end fw-bold text-danger">
                                        {{ number_format($allocation->unit_cost * $allocation->quantity, 2) }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right Side: Info & Financials -->
        <div class="col-lg-4">
            <!-- Purchase Information -->
            <div class="purchase-card" style="border-top: 3px solid #08a66c !important;">
                <div class="purchase-card-header bg-white border-bottom-0 pb-1 pt-4">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-info-circle text-primary"></i> Purchase Information
                    </h5>
                </div>
                <div class="purchase-card-body">
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-file-earmark-text"></i> Purchase No</span>
                        <span class="detail-value text-primary">{{ $purchase->purchase_no }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-truck"></i> Supplier</span>
                        <span class="detail-value text-dark">{{ $purchase->supplier->name ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-buildings"></i> Branch</span>
                        <span class="detail-value text-dark">{{ $purchase->branch->name }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-person"></i> Processed By</span>
                        <span class="detail-value text-dark">{{ $purchase->creator->name ?? 'System' }}</span>
                    </div>
                    <div class="detail-row mb-0">
                        <span class="detail-label"><i class="bi bi-calendar3"></i> Date</span>
                        <span class="detail-value text-dark">{{ $purchase->purchase_date->format('d M Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="purchase-card" style="border-top: 3px solid #1264f4 !important;">
                <div class="purchase-card-header bg-white border-bottom-0 pb-1 pt-4">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-pie-chart text-primary"></i> Financial Summary
                    </h5>
                </div>
                <div class="purchase-card-body">
                    <div class="financial-line">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold text-dark">{{ business_setting('currency', 'TZS') }} {{ number_format($purchase->subtotal, 2) }}</span>
                    </div>
                    <div class="financial-line">
                        <span class="text-muted">Discount</span>
                        <span class="text-danger fw-semibold">- {{ business_setting('currency', 'TZS') }} {{ number_format($purchase->discount, 2) }}</span>
                    </div>
                    <div class="financial-line">
                        <span class="text-muted">Tax</span>
                        <span class="text-primary fw-semibold">+ {{ business_setting('currency', 'TZS') }} {{ number_format($purchase->tax, 2) }}</span>
                    </div>

                    <hr class="my-3" style="border-style: dashed; border-top: 1px dashed #cbd5e1; opacity: 1;">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold text-dark fs-6">Grand Total</span>
                        <h4 class="fw-extrabold text-primary mb-0">{{ business_setting('currency', 'TZS') }} {{ number_format($purchase->total, 2) }}</h4>
                    </div>

                    @php
                        $expectedSellingTotal = 0;
                        $actualRevenue = 0;
                        $soldCost = 0;
                        $lossCost = 0;

                        foreach ($purchase->items as $item) {
                            $expectedSellingTotal += ($item->product->sell_price ?? 0) * $item->quantity;
                            
                            // Sum actual revenue from allocations
                            if ($item->saleItemAllocations) {
                                foreach ($item->saleItemAllocations as $allocation) {
                                    if ($allocation->saleItem) {
                                        $actualRevenue += $allocation->quantity * $allocation->saleItem->price;
                                        $soldCost += $allocation->quantity * $allocation->unit_cost;
                                    }
                                }
                            }
                            
                            // Sum losses from stock movement allocations (adjustments/damages)
                            if ($item->stockMovementAllocations) {
                                foreach ($item->stockMovementAllocations as $allocation) {
                                    if ($allocation->stockMovement && $allocation->stockMovement->reference_type !== \App\Models\Sale::class) {
                                        $lossCost += $allocation->quantity * $allocation->unit_cost;
                                    }
                                }
                            }
                        }
                        $expectedProfit = $expectedSellingTotal - $purchase->total;
                        
                        // Actual Profit = Revenue from Sold Items - Cost of Sold Items - Cost of Lost Items
                        $actualProfit = $actualRevenue - $soldCost - $lossCost;
                    @endphp
                    @if($purchase->store_status === 'active')
                    <div class="financial-line mb-2 pb-2">
                        <span class="fw-bold text-dark">Expected Profit</span>
                        <span class="fw-bold {{ $expectedProfit >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ business_setting('currency', 'TZS') }} {{ number_format($expectedProfit, 2) }}
                        </span>
                    </div>
                    
                    @if($lossCost > 0)
                    <div class="financial-line mb-2 pb-2">
                        <span class="fw-bold text-dark">Recorded Losses</span>
                        <span class="fw-bold text-danger">
                            - {{ business_setting('currency', 'TZS') }} {{ number_format($lossCost, 2) }}
                        </span>
                    </div>
                    @endif
                    
                    <div class="financial-line mb-3 pb-3" style="border-bottom: 1px solid #f1f5f9;">
                        <span class="fw-bold text-dark">Actual Profit (Realized)</span>
                        <span class="fw-bold {{ $actualProfit >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ business_setting('currency', 'TZS') }} {{ number_format($actualProfit, 2) }}
                        </span>
                    </div>
                    @endif

                    @php
                        $percentage = $purchase->total > 0 ? min(100, round(($purchase->paid_amount / $purchase->total) * 100)) : 0;
                        $statusClass = $purchase->status == 'paid' ? 'success' : ($purchase->status == 'partial' ? 'warning' : 'danger');
                    @endphp

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1.5">
                            <span class="text-muted small fw-bold text-uppercase" style="font-size: 9px; letter-spacing: 0.5px;">Payment Progress</span>
                            <span class="fw-bold text-{{ $statusClass }} small" style="font-size: 0.8rem;">{{ $percentage }}%</span>
                        </div>
                        <div class="progress" style="height: 6px; border-radius: 3px;">
                            <div class="progress-bar bg-{{ $statusClass }}" role="progressbar" style="width: {{ $percentage }}%" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <div class="financial-line mb-3">
                        <span class="text-muted">Amount Paid</span>
                        <span class="fw-semibold text-success">{{ business_setting('currency', 'TZS') }} {{ number_format($purchase->paid_amount, 2) }}</span>
                    </div>

                    @if($purchase->due_amount > 0)
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 outstanding-box-due" style="background-color: #fee2e2; border: 1px solid #fca5a5;">
                            <span class="fw-bold small" style="color: #991b1b !important;">Outstanding Balance</span>
                            <span class="fw-extrabold" style="color: #991b1b !important;">{{ business_setting('currency', 'TZS') }} {{ number_format($purchase->due_amount, 2) }}</span>
                        </div>
                    @else
                        <div class="d-flex justify-content-between align-items-center p-3 rounded-3 outstanding-box-paid" style="background-color: #dcfce7; border: 1px solid #86efac;">
                            <span class="fw-bold small" style="color: #166534 !important;">Outstanding Balance</span>
                            <span class="fw-extrabold" style="color: #166534 !important;">{{ business_setting('currency', 'TZS') }} 0.00</span>
                        </div>
                    @endif

                    @if($purchase->due_amount > 0)
                    @php
                        $isEnterpriseFinance = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user());
                    @endphp
                    <div class="mt-3">
                        <a href="{{ $isEnterpriseFinance ? route('tenant.accounting.payables.index', ['purchase_id' => $purchase->id]) : route('tenant.purchases.payments.create', $purchase->id) }}" class="btn {{ $isEnterpriseFinance ? 'btn-primary' : 'btn-success' }} w-100 py-2.5 fw-bold rounded-3 d-flex align-items-center justify-content-center gap-2 shadow-xs">
                            <i class="bi {{ $isEnterpriseFinance ? 'bi-bank2' : 'bi-wallet2' }}"></i> {{ $isEnterpriseFinance ? __('accounting.payables_pay_via_finance') : 'Record Payment' }}
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Payment History -->
    <div class="row mt-2">
        <div class="col-12">
            <div class="purchase-card">
                <div class="purchase-card-header">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-clock-history text-muted"></i> Payment History
                    </h5>
                </div>
                <div class="purchase-card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                                <tr>
                                    <th class="ps-4 py-3">Date</th>
                                    <th class="py-3">Payment Method</th>
                                    <th class="py-3">Reference</th>
                                    <th class="py-3">Received By</th>
                                    <th class="py-3 text-center">Paid %</th>
                                    <th class="text-end pe-4 py-3">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $runningPaid = 0;
                                    $paymentRows = $purchase->payments
                                        ->sortBy([['paid_at', 'asc'], ['id', 'asc']])
                                        ->values()
                                        ->map(function ($payment) use (&$runningPaid, $purchase) {
                                            $runningPaid += (float) $payment->amount;
                                            $payment->paid_percentage_after = $purchase->total > 0
                                                ? min(100, round(($runningPaid / $purchase->total) * 100, 1))
                                                : 0;

                                            return $payment;
                                        })
                                        ->sortByDesc('paid_at');
                                @endphp
                                @forelse($paymentRows as $payment)
                                <tr>
                                    <td class="ps-4">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1 text-uppercase fw-semibold" style="font-size: 11px;">
                                            {{ $payment->method }}
                                        </span>
                                    </td>
                                    <td>{{ $payment->reference ?? '-' }}
                                        @if($payment->reversal_of_payment_id)<span class="badge bg-danger-subtle text-danger">{{ __('accounting.purchase_payment_reversal_note', ['id' => $payment->reversal_of_payment_id]) }}</span><small class="d-block text-muted">{{ $payment->note }}</small>@endif
                                    </td>
                                    <td>{{ $payment->receiver->name ?? 'System' }}</td>
                                    <td class="text-center fw-bold text-success">{{ number_format($payment->paid_percentage_after, 1) }}%</td>
                                    <td class="text-end fw-bold {{ (float) $payment->amount < 0 ? 'text-danger' : 'text-success' }} pe-4">{{ business_setting('currency', 'TZS') }} {{ number_format($payment->amount, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted small">No payments recorded yet for this purchase invoice.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('items-search');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                const rows = document.querySelectorAll('#purchase-items-table tbody tr.item-row');
                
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
    });
</script>
@endsection
