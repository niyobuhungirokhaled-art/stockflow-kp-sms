@extends('layouts.business')

@section('title', __('guest_folios.title') . ' - ' . $guestFolio->folio_number)

@section('content')
<style>
    .folio-page {
        --folio-bg: #ffffff;
        --folio-surface-soft: #f8fafc;
        --folio-border: #e2e8f0;
        --folio-text-main: #0f172a;
        --folio-text-muted: #64748b;
        --folio-accent: #2563eb;
        --folio-shadow: 0 6px 24px rgba(15, 23, 42, .05);
        padding-bottom: 84px;
        color: var(--folio-text-main);
    }
    html[data-bs-theme="dark"] .folio-page {
        --folio-bg: #0f172a;
        --folio-surface-soft: #131e33;
        --folio-border: #24324a;
        --folio-text-main: #f1f5f9;
        --folio-text-muted: #94a3b8;
        --folio-accent: #3b82f6;
        --folio-shadow: 0 10px 28px rgba(2, 6, 23, .35);
    }
    .folio-page .printable-folio > .card,
    .folio-page [data-folio-summary] .card {
        background: var(--folio-bg);
        border: 1px solid var(--folio-border);
        border-radius: 0;
        box-shadow: var(--folio-shadow);
        overflow: hidden;
    }
    .folio-page .folio-header { border-top: 1px solid var(--folio-border) !important; }
    .folio-page .folio-eyebrow { color: var(--folio-text-muted); font-size: .75rem; font-weight: 600; letter-spacing: .03em; }
    .folio-page .folio-guest-avatar {
        width: 48px; height: 48px; border-radius: 14px;
        background: var(--folio-surface-soft); color: var(--folio-text-muted);
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.25rem; font-weight: 800; flex-shrink: 0;
    }
    .folio-page .folio-meta { color: var(--folio-text-muted); font-size: .875rem; }
    .folio-page .folio-meta span:not(.badge) { display: inline-flex; align-items: center; gap: .4rem; }
    .folio-page .folio-meta i { color: var(--folio-accent); }
    .folio-page .folio-info-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        margin-top: 1.25rem;
        padding-top: 1.15rem;
        border-top: 1px solid var(--folio-border);
    }
    .folio-page .folio-info-box {
        background: var(--folio-surface-soft);
        border: 1px solid var(--folio-border);
        border-radius: 12px;
        padding: .75rem .95rem;
        font-size: .82rem;
    }
    .folio-page .folio-info-box .folio-info-label {
        font-size: .7rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .05em; color: var(--folio-text-muted); margin-bottom: .25rem;
    }
    .folio-page .folio-summary-card .card-body { position: relative; }
    .folio-page .folio-summary-card .folio-summary-icon {
        display: inline-flex; align-items: center; justify-content: center;
        width: 40px; height: 40px; border-radius: 11px;
        background: rgba(37, 99, 235, .12); color: var(--folio-accent); font-size: 1.15rem;
    }
    .folio-page .folio-summary-icon-paid { background: rgba(16, 185, 129, .14) !important; color: #10b981 !important; }
    .folio-page .folio-summary-icon-due { background: rgba(245, 158, 11, .14) !important; color: #f59e0b !important; }
    .folio-page .folio-summary-card .folio-summary-heading { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: .75rem; font-weight: 600; font-size: .88rem; }
    .folio-page .folio-summary-balance { border-color: rgba(16, 185, 129, .35) !important; }
    .folio-page .folio-summary-balance.is-due { border-color: rgba(37, 99, 235, .45) !important; }
    .folio-page .folio-progress { height: 6px; border-radius: 999px; background: var(--folio-border); overflow: hidden; margin-top: .75rem; }
    .folio-page .folio-progress-bar { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #10b981, #059669); transition: width .3s ease; }
    .folio-page .folio-section-heading { background: var(--folio-bg); border-color: var(--folio-border) !important; }
    .folio-page .btn { border-radius: 10px; font-weight: 600; }
    .folio-page .btn-folio-back {
        color: var(--folio-text-main); background: var(--folio-surface-soft);
        border: 1px solid var(--folio-border);
    }
    .folio-page .btn-folio-back:hover { border-color: var(--folio-accent); color: var(--folio-accent); }
    .folio-page .folio-muted { color: var(--folio-text-muted); }
    .folio-page .folio-amount { font-size: clamp(1.45rem, 2.8vw, 1.95rem); font-weight: 800; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; letter-spacing: -.02em; }
    .folio-page .table-responsive {
        max-height: none !important;
        height: auto !important;
        overflow-x: auto;
    }
    .folio-page .folio-table { color: var(--folio-text-main); }
    .folio-page .folio-table th {
        font-size: .74rem; color: var(--folio-text-muted); font-weight: 700;
        background: var(--folio-surface-soft); border-bottom: 1px solid var(--folio-border);
        text-transform: uppercase; letter-spacing: .04em;
    }
    .folio-page .folio-table td { border-color: var(--folio-border); }
    .folio-page .folio-table td, .folio-page .folio-table th { padding: .95rem 1.25rem; vertical-align: middle; }
    .folio-page .folio-table tbody tr:hover { background: var(--folio-surface-soft); }
    .folio-page .folio-table .text-end { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .folio-page details summary { cursor: pointer; }
    .folio-page .void-row-struck { text-decoration: line-through; }
    .folio-page .folio-description { min-width: 180px; overflow-wrap: anywhere; }
    .folio-page .folio-mobile-label { display: none; }
    .folio-page .folio-card-footer { background: var(--folio-surface-soft); border-color: var(--folio-border) !important; }
    @media (max-width: 575.98px) {
        .folio-page .folio-table-mobile thead { display: none; }
        .folio-page .folio-table-mobile, .folio-page .folio-table-mobile tbody, .folio-page .folio-table-mobile tr, .folio-page .folio-table-mobile td { display: block; width: 100%; }
        .folio-page .folio-table-mobile tr { padding: .75rem 1rem; border-bottom: 1px solid var(--folio-border); }
        .folio-page .folio-table-mobile td { padding: .3rem 0; border: 0; text-align: left !important; white-space: normal; }
        .folio-page .folio-mobile-label { display: inline; color: var(--folio-text-muted); margin-right: .5rem; font-weight: 400; }
        .folio-page .folio-top-actions { width: 100%; }
        .folio-page .folio-top-actions .btn { flex: 1 1 auto; }
    }
    @media print {
        body * { visibility: hidden; }
        .printable-folio, .printable-folio * { visibility: visible; color: #000 !important; background: #fff !important; }
        .folio-page { padding-bottom: 0; }
        .folio-page .printable-folio { position: absolute; left: 0; top: 0; width: 100%; }
        .folio-page .no-print { display: none !important; }
        .folio-page .table-responsive { overflow: visible; }
        .folio-page .card { box-shadow: none; border: 1px solid #ddd; break-inside: avoid; }
    }
</style>

@php
    $guestName = $guestFolio->guest->full_name ?? '—';
    $guestInitials = collect(explode(' ', trim($guestName)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('') ?: 'G';
    $chargesTotal = (float) $guestFolio->charges_total;
    $paymentsTotal = (float) $guestFolio->payments_total;
    $paidPercent = $chargesTotal > 0 ? min(100, max(0, round(($paymentsTotal / $chargesTotal) * 100))) : ($paymentsTotal > 0 ? 100 : 0);
@endphp

<div class="folio-page">
    @if(session('success'))<div class="alert alert-success no-print" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger no-print" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger no-print" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="printable-folio">
        <div class="card folio-header mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="folio-guest-avatar">{{ $guestInitials }}</div>
                        <div>
                            <div class="folio-eyebrow mb-1">{{ __('guest_folios.title') }} · {{ $guestFolio->folio_number }}</div>
                            <h1 class="h4 fw-semibold mb-2">{{ $guestName }}</h1>
                            <div class="d-flex flex-wrap gap-3 align-items-center folio-meta">
                                <span><i class="bi bi-telephone" aria-hidden="true"></i>{{ $guestFolio->guest->phone ?? '—' }}</span>
                                <span><i class="bi bi-door-open" aria-hidden="true"></i>{{ __('guest_folios.room') }} {{ $guestFolio->checkIn?->room?->room_number ?? '—' }}</span>
                                <span class="badge rounded-pill px-2.5 py-1 {{ $guestFolio->isOpen() ? 'bg-primary-subtle text-primary border border-primary-subtle' : ($guestFolio->isClosed() ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle') }}">
                                    {{ __('guest_folios.' . ($guestFolio->isOpen() ? 'open' : ($guestFolio->isClosed() ? 'closed' : 'voided'))) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 folio-top-actions no-print">
                        <a href="{{ route('tenant.guest-folios.index') }}" class="btn btn-sm btn-folio-back"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('guest_folios.back') }}</a>
                        @if($guestFolio->isOpen() && $guestFolio->balance_due > 0 && $guestFolio->payment_status !== 'paid')
                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#receivePaymentModal"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>{{ __('guest_folios.receive_payment') }}</button>
                        @endif
                        <a href="{{ route('tenant.guest-folios.pdf', $guestFolio->id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('guest_folios.pdf') }}</a>
                    </div>
                </div>

                <div class="folio-info-strip">
                    <div class="folio-info-box">
                        <div class="folio-info-label">{{ __('guest_folios.stay') }}</div>
                        <div class="fw-semibold">{{ $guestFolio->checkIn?->room?->roomType?->name ?? '—' }}</div>
                        <div class="folio-muted mt-1">{{ __('guest_folios.booking') }}: {{ $guestFolio->reservation->booking_number ?? '—' }}</div>
                    </div>
                    <div class="folio-info-box">
                        <div class="folio-info-label">{{ __('guest_folios.guest') }}</div>
                        <div class="fw-semibold text-break">{{ $guestFolio->guest->email ?? '—' }}</div>
                        <div class="folio-muted mt-1">{{ $guestFolio->guest->nationality ?? '—' }}@if($guestFolio->guest->id_number) · ID: {{ $guestFolio->guest->id_number }}@endif</div>
                    </div>
                    <div class="folio-info-box">
                        <div class="folio-info-label">{{ $guestFolio->branch?->name ?? $guestFolio->business->name ?? __('guest_folios.title') }}</div>
                        <div class="fw-semibold">{{ __('guest_folios.opened') }}: {{ $guestFolio->opened_at?->format('d M Y, H:i') ?? '—' }}</div>
                        <div class="folio-muted mt-1">
                            {{ __('guest_folios.created_by') }}: {{ $guestFolio->creator->name ?? __('guest_folios.system') }}
                            @if($guestFolio->closedBy)
                                · {{ __('guest_folios.closed_by') }}: {{ $guestFolio->closedBy->name }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4" data-folio-summary>
            <div class="col-12 col-sm-4">
                <div class="card folio-summary-card h-100">
                    <div class="card-body p-4">
                        <div class="folio-summary-heading">
                            <span class="folio-muted">{{ __('guest_folios.total_charges') }}</span>
                            <span class="folio-summary-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                        </div>
                        <div class="folio-amount">{{ number_format($guestFolio->charges_total, 2) }}</div>
                        <div class="small folio-muted mt-1">{{ $guestFolio->currency }} · {{ $guestFolio->items->where('status', '!=', 'voided')->count() }} item(s)</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-4">
                <div class="card folio-summary-card h-100">
                    <div class="card-body p-4">
                        <div class="folio-summary-heading">
                            <span class="folio-muted">{{ __('guest_folios.total_paid') }}</span>
                            <span class="folio-summary-icon folio-summary-icon-paid"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                        </div>
                        <div class="folio-amount text-success">{{ number_format($guestFolio->payments_total, 2) }}</div>
                        <div class="small folio-muted mt-1">{{ $guestFolio->currency }} · {{ $paidPercent }}% settled</div>
                        <div class="folio-progress"><div class="folio-progress-bar" style="width: {{ $paidPercent }}%;"></div></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-4">
                <div class="card folio-summary-card folio-summary-balance h-100 {{ $guestFolio->balance_due > 0 ? 'is-due' : '' }}">
                    <div class="card-body p-4">
                        <div class="folio-summary-heading">
                            <span class="folio-muted">{{ __('guest_folios.' . ($guestFolio->balance_due < 0 ? 'credit_balance' : 'balance_due')) }}</span>
                            <span class="folio-summary-icon {{ $guestFolio->balance_due > 0 ? 'folio-summary-icon-due' : 'folio-summary-icon-paid' }}"><i class="bi bi-calculator" aria-hidden="true"></i></span>
                        </div>
                        <div class="folio-amount {{ $guestFolio->balance_due > 0 ? 'text-primary' : 'text-success' }}">{{ number_format(abs($guestFolio->balance_due), 2) }}</div>
                        <div class="small mt-1 {{ $guestFolio->balance_due > 0 ? 'text-warning' : 'text-success fw-semibold' }}">
                            {{ $guestFolio->currency }} · {{ __('guest_folios.' . ($guestFolio->balance_due < 0 ? 'overpayment' : ($guestFolio->balance_due == 0 ? 'settled' : 'remaining'))) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body folio-section-heading p-4 d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom">
                <div><h2 class="h5 fw-bold mb-1">{{ __('guest_folios.ledger') }}</h2><p class="small folio-muted mb-0">{{ __('guest_folios.charges_hint') }}</p></div>
                @if($guestFolio->isOpen())<button type="button" class="btn btn-outline-primary no-print" data-bs-toggle="modal" data-bs-target="#postManualChargeModal"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('guest_folios.add_charge') }}</button>@endif
            </div>
            <div class="table-responsive">
                <table class="table folio-table folio-table-mobile mb-0" data-folio-charges>
                    <caption class="visually-hidden">{{ __('guest_folios.ledger') }}</caption>
                    <thead><tr><th scope="col">{{ __('guest_folios.description') }}</th><th scope="col">{{ __('guest_folios.date') }}</th><th scope="col" class="text-end">{{ __('guest_folios.quantity') }} × {{ __('guest_folios.unit_price') }}</th><th scope="col" class="text-end">{{ __('guest_folios.total') }} ({{ $guestFolio->currency }})</th></tr></thead>
                    <tbody>
                    @forelse($guestFolio->items as $item)
                        <tr class="{{ $item->isVoided() ? 'opacity-50' : '' }}">
                            <td class="folio-description">
                                <div class="fw-semibold {{ $item->isVoided() ? 'void-row-struck' : '' }}">{{ $item->description }}</div>
                                <div class="small folio-muted mt-1">{{ \Illuminate\Support\Facades\Lang::has('guest_folios.category_' . $item->category) ? __('guest_folios.category_' . $item->category) : ucfirst(str_replace('_', ' ', $item->category ?? '')) }}@if($item->room?->room_number) · {{ __('guest_folios.room') }} {{ $item->room->room_number }}@endif</div>
                                @if($item->isVoided())<span class="badge bg-danger-subtle text-danger">{{ __('guest_folios.voided') }}</span>
                                @elseif($item->entry_type !== 'charge')<span class="badge bg-secondary-subtle text-secondary">{{ __('guest_folios.' . (in_array($item->entry_type, ['credit', 'discount']) ? $item->entry_type : 'adjustment')) }}</span>@endif
                                @php $productsSummary = $item->item_products_summary; @endphp
                                @if($productsSummary)<div class="small mt-1">{{ $productsSummary }}</div>@endif
                                @if($item->posting_key || $item->tax_amount > 0 || $item->discount_amount > 0)
                                <details class="small mt-2"><summary class="folio-muted">{{ __('guest_folios.more_details') }}</summary>
                                    @if($item->tax_amount > 0)<div>{{ __('guest_folios.tax') }}: {{ number_format($item->tax_amount, 2) }}</div>@endif
                                    @if($item->discount_amount > 0)<div>{{ __('guest_folios.discount') }}: {{ number_format($item->discount_amount, 2) }}</div>@endif
                                    @if($item->posting_key)<div>{{ __('guest_folios.reference') }}: {{ $item->posting_key }}</div>@endif
                                </details>
                                @endif
                            </td>
                            <td class="small folio-muted"><span class="folio-mobile-label">{{ __('guest_folios.date') }}:</span>{{ ($item->posted_at ?? $item->created_at)?->format('d M Y, H:i') ?? '—' }}@if($item->service_date)<div>{{ __('guest_folios.service') }}: {{ $item->service_date->format('d M Y') }}</div>@endif</td>
                            <td class="text-end small"><span class="folio-mobile-label">{{ __('guest_folios.quantity') }} × {{ __('guest_folios.unit_price') }}:</span>{{ rtrim(rtrim(number_format($item->quantity, 3, '.', ','), '0'), '.') }} × {{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-end fw-bold {{ $item->isVoided() ? 'void-row-struck' : '' }}"><span class="folio-mobile-label">{{ __('guest_folios.total') }}:</span>{{ $item->decreasesBalance() ? '−' : '' }}{{ number_format($item->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-5"><i class="bi bi-receipt fs-2 folio-muted" aria-hidden="true"></i><p class="fw-semibold mt-2 mb-1">{{ __('guest_folios.no_charges') }}</p><p class="small folio-muted mb-0">{{ __('guest_folios.no_charges_hint') }}</p></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body folio-card-footer px-4 py-3 d-flex justify-content-between flex-wrap gap-3 border-top small">
                <details><summary class="folio-muted">{{ __('guest_folios.breakdown') }}</summary><div class="mt-2">{{ __('guest_folios.subtotal') }}: {{ number_format($guestFolio->subtotal, 2) }} · {{ __('guest_folios.discounts') }}: −{{ number_format($guestFolio->discount_total, 2) }} · {{ __('guest_folios.taxes') }}: {{ number_format($guestFolio->tax_total, 2) }}</div></details>
                <strong>{{ __('guest_folios.total_charges') }}: {{ number_format($guestFolio->charges_total, 2) }} {{ $guestFolio->currency }}</strong>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body folio-section-heading p-4 d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom">
                <div><h2 class="h5 fw-bold mb-1">{{ __('guest_folios.history') }}</h2><p class="small folio-muted mb-0">{{ __('guest_folios.payments_hint') }}</p></div>
                @if($guestFolio->isOpen() && $guestFolio->balance_due > 0 && $guestFolio->payment_status !== 'paid')<button type="button" class="btn btn-primary no-print" data-bs-toggle="modal" data-bs-target="#receivePaymentModal"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>{{ __('guest_folios.receive_payment') }}</button>@endif
            </div>
            <div class="table-responsive">
                <table class="table folio-table folio-table-mobile mb-0" data-folio-payments>
                    <caption class="visually-hidden">{{ __('guest_folios.history') }}</caption>
                    <thead><tr><th scope="col">{{ __('guest_folios.date') }}</th><th scope="col">{{ __('guest_folios.method') }}</th><th scope="col" class="text-end">{{ __('guest_folios.amount') }} ({{ $guestFolio->currency }})</th><th scope="col" class="text-end no-print">{{ __('guest_folios.actions') }}</th></tr></thead>
                    <tbody>
                    @forelse($guestFolio->paymentAllocations as $allocation)
                        <tr class="{{ $allocation->isVoided() ? 'opacity-50' : '' }}">
                            <td class="small"><span class="folio-mobile-label">{{ __('guest_folios.date') }}:</span>{{ $allocation->payment_date?->format('d M Y, H:i') ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ __('guest_folios.method_' . (in_array($allocation->payment_method, ['cash', 'mobile_money', 'card', 'bank_transfer', 'deposit']) ? $allocation->payment_method : 'other')) }}</div>
                                @if($allocation->reference_number)<div class="small folio-muted">{{ __('guest_folios.reference') }}: {{ $allocation->reference_number }}</div>@endif
                                <details class="small mt-1"><summary class="folio-muted">{{ __('guest_folios.more_details') }}</summary><div>{{ __('guest_folios.received_by') }}: {{ $allocation->receiver->name ?? __('guest_folios.system') }}</div>@if(is_array($allocation->metadata))@if(!empty($allocation->metadata['provider']))<div>{{ $allocation->metadata['provider'] }}</div>@endif @if(!empty($allocation->metadata['payer_phone']))<div>{{ $allocation->metadata['payer_phone'] }}</div>@endif @endif @if($allocation->notes)<div>{{ $allocation->notes }}</div>@endif</details>
                                @if($allocation->isVoided())<span class="badge bg-danger-subtle text-danger mt-1">{{ __('guest_folios.voided') }}</span>@if($allocation->void_reason)<div class="small text-danger">{{ __('guest_folios.reason') }}: {{ $allocation->void_reason }}</div>@endif @else<span class="badge bg-success-subtle text-success mt-1">{{ __('guest_folios.posted') }}</span>@endif
                            </td>
                            <td class="text-end fw-bold {{ $allocation->isVoided() ? 'void-row-struck' : 'text-success' }}"><span class="folio-mobile-label">{{ __('guest_folios.amount') }}:</span>{{ number_format($allocation->amount, 2) }}</td>
                            <td class="text-end no-print">@if($allocation->isPosted() && $guestFolio->isOpen())<button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidPaymentModal{{ $allocation->id }}">{{ __('guest_folios.void') }}</button>@else — @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4 folio-muted">{{ __('guest_folios.no_payments') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($guestFolio->notes)<div class="card mb-4"><div class="card-body p-4"><h2 class="h6 fw-bold">{{ __('guest_folios.notes') }}</h2><p class="mb-0">{{ $guestFolio->notes }}</p></div></div>@endif
        <div class="d-none d-print-block text-end py-4">{{ __('guest_folios.signature') }}: ________________________</div>
    </div>

@foreach($guestFolio->paymentAllocations as $allocation)
    @if($allocation->isPosted() && $guestFolio->isOpen())
                                {{-- Void Modal --}}
                                <div class="modal fade" id="voidPaymentModal{{ $allocation->id }}" aria-labelledby="voidPaymentTitle{{ $allocation->id }}" tabindex="-1" aria-hidden="true" style="text-decoration: none;">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content text-start" style="background-color: var(--folio-bg); color: var(--folio-text-main); border: 1px solid var(--folio-border);">
                                            <form action="{{ route('tenant.guest-folios.payments.void', $allocation->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header border-bottom">
                                                    <h6 id="voidPaymentTitle{{ $allocation->id }}" class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ __('guest_folios.void_title') }}</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('guest_folios.close') }}"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="small mb-3">{{ __('guest_folios.void_hint') }} <strong>{{ number_format($allocation->amount, 2) }} {{ $guestFolio->currency }}</strong></p>
                                                    <div class="mb-3">
                                                        <label for="folio_void_reason_{{ $allocation->id }}" class="form-label small fw-bold text-uppercase">{{ __('guest_folios.void_reason') }} <span class="text-danger">*</span></label>
                                                        <input id="folio_void_reason_{{ $allocation->id }}" type="text" name="void_reason" class="form-control form-control-sm" placeholder="{{ __('guest_folios.void_reason_hint') }}" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('guest_folios.cancel') }}</button>
                                                    <button type="submit" class="btn btn-sm btn-danger fw-bold">{{ __('guest_folios.confirm_void') }}</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
    @endif
@endforeach

@if($guestFolio->isOpen())
{{-- Receive Payment Modal --}}
<div class="modal fade no-print" id="receivePaymentModal" tabindex="-1" aria-labelledby="receivePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: var(--folio-bg); color: var(--folio-text-main); border: 1px solid var(--folio-border); border-radius: 16px;">
            <form action="{{ route('tenant.guest-folios.payments.store', $guestFolio->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom" style="border-color: var(--folio-border) !important;">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="receivePaymentModalLabel">
                        <i class="bi bi-cash-coin text-success"></i> {{ __('guest_folios.receive_payment') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('guest_folios.close') }}"></button>
                </div>
                <div class="modal-body p-4">
                    {{-- Balance Summary Card --}}
                    <div class="card bg-success-subtle border-success-subtle mb-4 rounded-3">
                        <div class="card-body p-3">
                            <div class="row align-items-center">
                                <div class="col-6">
                                    <div class="text-uppercase small fw-bold text-success-emphasis" style="letter-spacing: 0.5px;">{{ __('guest_folios.balance_due') }}</div>
                                    <div class="h3 fw-extrabold text-success mb-0" id="current_balance_display">
                                        {{ number_format($guestFolio->balance_due, 2) }} {{ $guestFolio->currency }}
                                    </div>
                                </div>
                                <div class="col-6 text-end">
                                    <button type="button" class="btn btn-sm btn-success fw-bold px-3 py-1.5 rounded-2 shadow-sm" id="btn_pay_full_balance">
                                        <i class="bi bi-check-all me-1"></i> {{ __('guest_folios.pay_full') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        {{-- Amount Field --}}
                        <div class="col-md-6">
                            <label for="payment_amount_input" class="form-label small text-uppercase fw-bold">{{ __('guest_folios.amount') }} ({{ $guestFolio->currency }}) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text font-monospace fw-bold" style="color: var(--folio-text-main);">{{ $guestFolio->currency }}</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="payment_amount_input" class="form-control form-control-lg fw-bold text-primary" placeholder="0.00" required value="{{ old('amount', max(0, $guestFolio->balance_due)) }}">
                            </div>
                        </div>

                        {{-- Payment Method --}}
                        <div class="col-md-6">
                            <label for="payment_method_select" class="form-label small text-uppercase fw-bold">{{ __('guest_folios.method') }} <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method_select" class="form-select form-select-lg fw-semibold" required>
                                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>{{ __('guest_folios.method_cash') }}</option>
                                <option value="mobile_money" @selected(old('payment_method') === 'mobile_money')>{{ __('guest_folios.method_mobile_money') }}</option>
                                <option value="card" @selected(old('payment_method') === 'card')>{{ __('guest_folios.method_card') }}</option>
                                <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>{{ __('guest_folios.method_bank_transfer') }}</option>
                                <option value="deposit" @selected(old('payment_method') === 'deposit')>{{ __('guest_folios.method_deposit') }}</option>
                                <option value="other" @selected(old('payment_method') === 'other')>{{ __('guest_folios.method_other') }}</option>
                            </select>
                        </div>

                        {{-- Mobile Money Provider (Conditional) --}}
                        <div class="col-md-6 d-none" id="provider_field_group">
                            <label for="payment_provider" class="form-label small text-uppercase fw-bold">{{ __('guest_folios.provider') }}</label>
                            <select name="provider" id="payment_provider" class="form-select" disabled>
                                <option value="M-Pesa" @selected(old('provider', 'M-Pesa') === 'M-Pesa')>M-Pesa (Vodacom)</option>
                                <option value="Airtel Money" @selected(old('provider', 'M-Pesa') === 'Airtel Money')>Airtel Money</option>
                                <option value="Mixx by Yas" @selected(old('provider', 'M-Pesa') === 'Mixx by Yas')>Mixx by Yas (Tigo Pesa)</option>
                                <option value="HaloPesa" @selected(old('provider', 'M-Pesa') === 'HaloPesa')>HaloPesa (Halotel)</option>
                                <option value="Other" @selected(old('provider', 'M-Pesa') === 'Other')>{{ __('guest_folios.other_provider') }}</option>
                            </select>
                        </div>

                        {{-- Reference Number --}}
                        <div class="col-md-6">
                            <label for="folio_reference_number" class="form-label small text-uppercase fw-bold" id="ref_label">{{ __('guest_folios.reference') }}</label>
                            <input id="folio_reference_number" type="text" name="reference_number" value="{{ old('reference_number') }}" class="form-control font-monospace" placeholder="MPESA-ABC123XYZ" maxlength="100">
                        </div>

                        {{-- Phone / Payer Info --}}
                        <div class="col-md-6">
                            <label for="folio_payer_phone" class="form-label small text-uppercase fw-bold">{{ __('guest_folios.payer') }}</label>
                            <input id="folio_payer_phone" type="text" name="payer_phone" value="{{ old('payer_phone') }}" class="form-control" placeholder="0788123456">
                        </div>

                        {{-- Payment Date --}}
                        <div class="col-md-6">
                            <label for="folio_payment_date" class="form-label small text-uppercase fw-bold">{{ __('guest_folios.payment_date') }}</label>
                            <input id="folio_payment_date" type="datetime-local" name="payment_date" class="form-control" value="{{ old('payment_date', now()->format('Y-m-d\TH:i')) }}">
                        </div>

                        {{-- Notes --}}
                        <div class="col-12">
                            <label for="folio_notes" class="form-label small text-uppercase fw-bold">{{ __('guest_folios.payment_notes') }}</label>
                            <textarea id="folio_notes" name="notes" class="form-control" rows="2" placeholder="{{ __('guest_folios.optional_notes') }}">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    {{-- Live Projected Balance Preview --}}
                    <div class="p-3 mt-4 border rounded-3 bg-light-subtle d-flex justify-content-between align-items-center">
                        <div class="small fw-semibold" style="color: var(--folio-text-muted);">{{ __('guest_folios.projected') }}</div>
                        <div class="fw-extrabold h5 mb-0" id="projected_balance_display" aria-live="polite">
                            {{ number_format($guestFolio->balance_due - (float) old('amount', max(0, $guestFolio->balance_due)), 2) }} {{ $guestFolio->currency }}
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-secondary fw-semibold px-4" data-bs-dismiss="modal">{{ __('guest_folios.cancel') }}</button>
                    <button type="submit" class="btn btn-success fw-bold px-4 py-2 shadow-sm d-inline-flex align-items-center gap-2">
                        <i class="bi bi-check-lg fs-5"></i> {{ __('guest_folios.confirm_payment') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentBalance = {{ (float)$guestFolio->balance_due }};
    const currency = @json($guestFolio->currency);

    const amountInput = document.getElementById('payment_amount_input');
    const methodSelect = document.getElementById('payment_method_select');
    const providerGroup = document.getElementById('provider_field_group');
    const projectedDisplay = document.getElementById('projected_balance_display');
    const btnPayFull = document.getElementById('btn_pay_full_balance');

    function updateProjected() {
        const val = parseFloat(amountInput.value) || 0;
        const projected = currentBalance - val;
        const value = Math.abs(projected).toLocaleString(document.documentElement.lang || 'en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        projectedDisplay.classList.remove('text-success', 'text-info', 'text-primary');
        projectedDisplay.classList.add(projected === 0 ? 'text-success' : (projected < 0 ? 'text-info' : 'text-primary'));
        projectedDisplay.textContent = value + ' ' + currency + (projected === 0 ? ' · ' + @json(__('guest_folios.paid_full')) : (projected < 0 ? ' · ' + @json(__('guest_folios.credit_overpayment')) : ''));

    }

    if (amountInput) {
        amountInput.addEventListener('input', updateProjected);
    }

    if (btnPayFull) {
        btnPayFull.addEventListener('click', function () {
            amountInput.value = currentBalance > 0 ? currentBalance.toFixed(2) : '0.00';
            updateProjected();
        });
    }

    if (methodSelect) {
        methodSelect.addEventListener('change', function () {
            document.getElementById('payment_provider').disabled = this.value !== 'mobile_money';
            if (this.value === 'mobile_money') {
                providerGroup.classList.remove('d-none');
            } else {
                providerGroup.classList.add('d-none');
            }
        });
    }

    @if($errors->any())
        const retryModal = document.getElementById(@json(old('payment_method') !== null ? 'receivePaymentModal' : (old('category') !== null ? 'postManualChargeModal' : 'voidPaymentModal')));
        if (retryModal && window.bootstrap) bootstrap.Modal.getOrCreateInstance(retryModal).show();
    @endif
    methodSelect.dispatchEvent(new Event('change'));
    updateProjected();
});
</script>
@endif

@if($guestFolio->isOpen())
<!-- Manual Service / Order Charge Modal -->
<div class="modal fade" id="postManualChargeModal" tabindex="-1" aria-labelledby="postManualChargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background-color: var(--folio-bg); color: var(--folio-text-main); border: 1px solid var(--folio-border);">
            <form action="{{ route('tenant.guest-folios.charges.store', $guestFolio->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="postManualChargeModalLabel">
                        <i class="bi bi-plus-circle-fill text-success"></i> {{ __('guest_folios.add_charge') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('guest_folios.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info border-0 rounded-3 mb-3 p-2.5 small bg-info-subtle text-info-emphasis">
                        <i class="bi bi-info-circle me-1"></i> {{ __('guest_folios.charge_hint') }}
                    </div>

                    <div class="mb-3">
                        <label for="folio_category" class="form-label small fw-bold text-uppercase">{{ __('guest_folios.category') }} <span class="text-danger">*</span></label>
                        <select id="folio_category" name="category" class="form-select rounded-2" required>
                            <option value="room_service" @selected(old('category', 'room_service') === 'room_service')>{{ __('guest_folios.category_room_service') }}</option>
                            <option value="restaurant" @selected(old('category') === 'restaurant')>{{ __('guest_folios.category_restaurant') }}</option>
                            <option value="laundry" @selected(old('category') === 'laundry')>{{ __('guest_folios.category_laundry') }}</option>
                            <option value="minibar" @selected(old('category') === 'minibar')>{{ __('guest_folios.category_minibar') }}</option>
                            <option value="extra_bed" @selected(old('category') === 'extra_bed')>{{ __('guest_folios.category_extra_bed') }}</option>
                            <option value="other" @selected(old('category') === 'other')>{{ __('guest_folios.category_other') }}</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="folio_description" class="form-label small fw-bold text-uppercase">{{ __('guest_folios.item_name') }} <span class="text-danger">*</span></label>
                        <input id="folio_description" type="text" name="description" value="{{ old('description') }}" class="form-control rounded-2" placeholder="{{ __('guest_folios.item_hint') }}" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="folio_quantity" class="form-label small fw-bold text-uppercase">{{ __('guest_folios.quantity') }} <span class="text-danger">*</span></label>
                            <input id="folio_quantity" type="number" step="0.01" min="0.01" name="quantity" class="form-control rounded-2" value="{{ old('quantity', 1) }}" required>
                        </div>
                        <div class="col-6">
                            <label for="folio_unit_price" class="form-label small fw-bold text-uppercase">{{ __('guest_folios.unit_price') }} ({{ $guestFolio->currency }}) <span class="text-danger">*</span></label>
                            <input id="folio_unit_price" type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price') }}" class="form-control rounded-2" placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="folio_service_date" class="form-label small fw-bold text-uppercase">{{ __('guest_folios.service_date') }}</label>
                        <input id="folio_service_date" type="date" name="service_date" class="form-control rounded-2" value="{{ old('service_date', now()->toDateString()) }}">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('guest_folios.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-4" style="background-color: #10b981; border-color: #10b981;">
                        <i class="bi bi-check-lg me-1"></i> {{ __('guest_folios.save_charge') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
</div>
@endsection
