@extends('layouts.business')
@section('title', __('serial_tracking.title'))

@push('styles')
<style>
    .sf-serials-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }
    .sf-serials-table th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #e2e8f0;
    }
    .sf-serials-table td {
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.88rem;
    }
    .sf-serial-badge {
        background-color: #f1f5f9;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.8rem;
        padding: 3px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .sf-purchase-link {
        color: #1264f4;
        font-weight: 700;
        text-decoration: none;
    }
    .sf-purchase-link:hover {
        color: #0d4bc3;
        text-decoration: underline;
    }
    .sf-sale-link {
        color: #0284c7;
        font-weight: 700;
        text-decoration: none;
    }
    .sf-sale-link:hover {
        color: #0369a1;
        text-decoration: underline;
    }
    .sf-cost-tag {
        font-size: 0.78rem;
        font-weight: 600;
        color: #64748b;
    }

    /* Dark Mode Theme Support */
    html[data-bs-theme="dark"] .sf-serials-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-serials-table th {
        background-color: #0e172e !important;
        color: #94a3b8 !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-serials-table td {
        background-color: transparent !important;
        color: #cbd5e1 !important;
        border-bottom-color: #172445 !important;
    }
    html[data-bs-theme="dark"] .sf-serial-badge {
        background-color: #152243 !important;
        color: #38bdf8 !important;
        border-color: #1e3a8a !important;
    }
    html[data-bs-theme="dark"] .sf-serial-badge i {
        color: #60a5fa !important;
    }
    html[data-bs-theme="dark"] .sf-purchase-link {
        color: #60a5fa !important;
    }
    html[data-bs-theme="dark"] .sf-purchase-link:hover {
        color: #93c5fd !important;
    }
    html[data-bs-theme="dark"] .sf-sale-link {
        color: #38bdf8 !important;
    }
    html[data-bs-theme="dark"] .sf-sale-link:hover {
        color: #7dd3fc !important;
    }
    html[data-bs-theme="dark"] .sf-cost-tag {
        color: #cbd5e1 !important;
    }
    html[data-bs-theme="dark"] .sf-sku-text {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sf-search-addon {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .sf-search-input,
    html[data-bs-theme="dark"] .sf-search-select {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sf-opening-badge {
        background-color: #1e293b !important;
        color: #94a3b8 !important;
        border-color: #334155 !important;
    }

    /* Smart Filter Pills */
    .sf-stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 30px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .sf-stat-pill:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .sf-stat-pill.active {
        background: #1264f4;
        color: #ffffff;
        border-color: #1264f4;
    }
    .sf-stat-pill.active-success {
        background: #16a34a;
        color: #ffffff;
        border-color: #16a34a;
    }
    .sf-stat-pill.active-success i {
        color: #ffffff !important;
    }
    .sf-stat-pill.active-sold {
        background: #64748b;
        color: #ffffff;
        border-color: #64748b;
    }
    .sf-stat-pill.active-sold i {
        color: #ffffff !important;
    }
    .sf-pill-count {
        background: #f1f5f9;
        color: #475569;
        border-radius: 12px;
        padding: 1px 8px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    .sf-stat-pill.active .sf-pill-count,
    .sf-stat-pill.active-success .sf-pill-count,
    .sf-stat-pill.active-sold .sf-pill-count {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }

    /* Dark Mode Pills */
    html[data-bs-theme="dark"] .sf-stat-pill {
        background: #0b1329;
        border-color: #1e293b;
        color: #94a3b8;
    }
    html[data-bs-theme="dark"] .sf-stat-pill:hover {
        background: #152243;
        color: #f8fafc;
        border-color: #334155;
    }
    html[data-bs-theme="dark"] .sf-stat-pill.active {
        background: #1264f4 !important;
        border-color: #1264f4 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-stat-pill.active-success {
        background: #059669 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-stat-pill.active-sold {
        background: #475569 !important;
        border-color: #475569 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-pill-count {
        background: #1e293b;
        color: #cbd5e1;
    }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-1">{{ $product->name }}</h4>
        <span class="text-muted small">
            <i class="bi bi-upc-scan me-1"></i>{{ __('serial_tracking.title') }} · 
            <span class="fw-semibold sf-sku-text">{{ $product->sku }}</span>
        </span>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#recordSerialModal">
            <i class="bi bi-plus-circle"></i> Rekodi IMEI / Serial Mpya
        </button>
        <a href="{{ route('tenant.inventory.index', ['branch_id' => $branchId]) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i> {{ __('messages.back') }}
        </a>
    </div>
</div>

<!-- Smart Status Pills -->
<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('tenant.products.serials', ['product' => $product->id, 'branch_id' => $branchId, 'search' => request('search')]) }}" 
       class="sf-stat-pill {{ !request('status') ? 'active' : '' }}">
        <span>{{ __('messages.all') }}</span>
        <span class="sf-pill-count">{{ $totalCount }}</span>
    </a>
    <a href="{{ route('tenant.products.serials', ['product' => $product->id, 'branch_id' => $branchId, 'status' => 'in_stock', 'search' => request('search')]) }}" 
       class="sf-stat-pill {{ request('status') === 'in_stock' ? 'active-success' : '' }}">
        <i class="bi bi-check-circle-fill text-success"></i>
        <span>{{ __('serial_tracking.in_stock') }}</span>
        <span class="sf-pill-count">{{ $inStockCount }}</span>
    </a>
    <a href="{{ route('tenant.products.serials', ['product' => $product->id, 'branch_id' => $branchId, 'status' => 'sold', 'search' => request('search')]) }}" 
       class="sf-stat-pill {{ request('status') === 'sold' ? 'active-sold' : '' }}">
        <i class="bi bi-bag-check-fill text-secondary"></i>
        <span>{{ __('serial_tracking.sold') }}</span>
        <span class="sf-pill-count">{{ $soldCount }}</span>
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-3" role="status">
        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form method="GET" class="d-flex flex-wrap gap-2 mb-3">
    <input type="hidden" name="branch_id" value="{{ $branchId }}">
    @if(request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}">
    @endif
    <div class="input-group input-group-sm w-auto" style="min-width: 250px;">
        <span class="input-group-text sf-search-addon"><i class="bi bi-search text-muted"></i></span>
        <input type="search" name="search" class="form-control sf-search-input" value="{{ request('search') }}" placeholder="IMEI / Serial / Unique ID" aria-label="{{ __('serial_tracking.entries') }}">
    </div>
    <button class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-funnel"></i> {{ __('messages.filter') }}
    </button>
    @if(request('search') || request('status'))
        <a href="{{ route('tenant.products.serials', ['product' => $product->id, 'branch_id' => $branchId]) }}" class="btn btn-sm btn-outline-secondary">
            {{ __('messages.reset') }}
        </a>
    @endif
</form>

<div class="sf-serials-card table-responsive">
    <table class="table sf-serials-table align-middle mb-0">
        <thead>
            <tr>
                <th class="ps-3 py-3" style="width: 100px;">{{ __('serial_tracking.device_id') }}</th>
                <th class="py-3">{{ __('serial_tracking.entries') }}</th>
                <th class="py-3">{{ __('serial_tracking.purchase_info') }}</th>
                <th class="py-3 text-center" style="width: 130px;">{{ __('messages.status') }}</th>
                <th class="pe-3 py-3" style="width: 190px;">{{ __('serial_tracking.sale_info') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($serials as $serial)
                @php
                    $pi = $serial->purchaseItem;
                    $purchase = $pi?->purchase;
                    $currency = business_setting('currency', 'TZS');
                @endphp
                <tr>
                    <td class="ps-3 fw-bold text-muted">#{{ $serial->id }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($serial->identifiers as $ident)
                                <span class="sf-serial-badge">
                                    <i class="bi bi-upc"></i>{{ $ident->identifier }}
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        @if($purchase)
                            <div class="d-flex flex-column gap-1">
                                <a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="sf-purchase-link d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-receipt"></i> {{ $purchase->purchase_no }}
                                </a>
                                @if($purchase->supplier)
                                    <div class="text-muted small">
                                        <i class="bi bi-truck me-1"></i>{{ $purchase->supplier->name }}
                                    </div>
                                @endif
                                <div class="text-muted small">
                                    <i class="bi bi-calendar3 me-1"></i>{{ ($purchase->purchase_date ?? $pi->created_at)?->format('d M Y') }}
                                </div>
                                @if($pi && $pi->effective_buy_price > 0)
                                    <div class="sf-cost-tag">
                                        <i class="bi bi-tag me-1"></i>{{ __('serial_tracking.buying_price') }}: {{ number_format((float) $pi->effective_buy_price, 2) }} {{ $currency }}
                                    </div>
                                @endif
                            </div>
                        @elseif($pi)
                            <div class="d-flex flex-column gap-1">
                                <div>
                                    <span class="badge sf-opening-badge border d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-box-seam"></i> {{ __('serial_tracking.opening_stock') }}
                                    </span>
                                </div>
                                <div class="text-muted small">
                                    <i class="bi bi-calendar3 me-1"></i>{{ $pi->created_at?->format('d M Y') }}
                                </div>
                                @if($pi->effective_buy_price > 0)
                                    <div class="sf-cost-tag">
                                        <i class="bi bi-tag me-1"></i>{{ __('serial_tracking.buying_price') }}: {{ number_format((float) $pi->effective_buy_price, 2) }} {{ $currency }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($serial->status === 'in_stock')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5">
                                <i class="bi bi-check-circle-fill me-1"></i>{{ __('serial_tracking.in_stock') }}
                            </span>
                        @elseif($serial->status === 'sold')
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5">
                                <i class="bi bi-bag-check-fill me-1"></i>{{ __('serial_tracking.sold') }}
                            </span>
                        @else
                            <span class="badge bg-light text-dark border px-2 py-1">{{ $serial->status }}</span>
                        @endif
                    </td>
                    <td class="pe-3">
                        @if($serial->saleItem?->sale)
                            <div class="d-flex flex-column gap-1">
                                <a href="{{ route('tenant.sales.show', $serial->saleItem->sale_id) }}" class="sf-sale-link d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-receipt-cutoff"></i> {{ $serial->saleItem->sale->sale_no ? ('#' . $serial->saleItem->sale->sale_no) : ('#' . $serial->saleItem->sale_id) }}
                                </a>
                                <div class="text-muted small">
                                    <i class="bi bi-calendar3 me-1"></i>{{ $serial->saleItem->sale->created_at?->format('d M Y') }}
                                </div>
                            </div>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center py-4 text-muted">{{ __('serial_tracking.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $serials->links() }}</div>

<!-- Modal: Record New IMEI / Serial -->
<div class="modal fade" id="recordSerialModal" tabindex="-1" aria-labelledby="recordSerialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold" id="recordSerialModalLabel">
                        <i class="bi bi-upc-scan text-primary me-2"></i>Rekodi IMEI / Serial Mpya
                    </h5>
                    <span class="text-muted small">{{ $product->name }} ({{ $product->sku }})</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.products.serials.record', $product) }}" method="POST">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branchId }}">
                <div class="modal-body py-3">
                    @if($errors->any())
                        <div class="alert alert-danger py-2 small mb-3">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">IMEI / SERIAL YA KWANZA (PRIMARY) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-upc"></i></span>
                            <input type="text" name="identifier" class="form-control border-start-0" required autofocus placeholder="mfano: 354894589485948" value="{{ old('identifier') }}" style="text-transform: uppercase;">
                        </div>
                        <div class="form-text small">Namba kuu ya kitambulisho (k.m. IMEI 1 au Serial Number).</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted">IMEI YA PILI / KITAMBULISHO CHA NYONGEZA (OPTIONAL)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-phone"></i></span>
                            <input type="text" name="additional_identifiers" class="form-control border-start-0" placeholder="mfano: 354894589485949" value="{{ old('additional_identifiers') }}" style="text-transform: uppercase;">
                        </div>
                        <div class="form-text small">Kwa simu zenye laini mbili (Dual SIM), weka IMEI ya 2 hapa.</div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Hifadhi Kifaa (Save)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
