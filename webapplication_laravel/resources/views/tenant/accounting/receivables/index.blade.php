@extends('layouts.business')
@section('title', __('accounting.debtors_title'))
@include('tenant.accounting.journals.styles')
@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<div class="coa-page">
    <header class="coa-header">
        <div><h1>{{ __('accounting.debtors_title') }}</h1><p>{{ __('receivables.intro') }}</p></div>
        @if($canManage)
            <a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.receivables.create') }}">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('receivables.add_historical') }}
            </a>
        @endif
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row g-3 mb-4">
        @foreach(['debtor_total' => $total, 'debtor_paid' => $paid, 'debtor_outstanding' => max(0, $total - $paid)] as $label => $value)
            <div class="col-md-4"><div class="coa-panel p-3"><div>{{ __('accounting.'.$label) }}</div><strong>{{ $currency }} {{ number_format($value, 2) }}</strong></div></div>
        @endforeach
    </div>
    <section class="coa-panel p-3">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-6"><label for="debt-search" class="visually-hidden">{{ __('receivables.search') }}</label><input id="debt-search" name="search" value="{{ request('search') }}" placeholder="{{ __('receivables.search') }}" maxlength="150" class="form-control"></div>
            <div class="col-md-4"><label for="debt-filter-branch" class="visually-hidden">{{ __('accounting.branch') }}</label><select id="debt-filter-branch" name="branch_id" class="form-select"><option value="">{{ __('accounting.debtor_all_branches') }}</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) request('branch_id') === (int) $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="coa-button" type="submit">{{ __('accounting.debtor_filter') }}</button></div>
        </form>
        <h2 class="fs-5">{{ __('receivables.sales_title') }}</h2>
        <p>{{ __('accounting.debtor_outstanding') }}: <strong>{{ number_format($salesOutstanding, 2) }} {{ $currency }}</strong></p>
        <div class="table-responsive mb-3">
            <table class="table table-hover align-middle">
                <thead><tr>
                    <th>{{ __('accounting.reference') }}</th><th>{{ __('accounting.debtor_name') }}</th>
                    <th>{{ __('accounting.branch') }}</th><th>{{ __('accounting.entry_date') }}</th><th>{{ __('receivables.registered_by') }}</th>
                    <th class="text-end">{{ __('accounting.debtor_amount') }}</th>
                    <th class="text-end">{{ __('accounting.debtor_paid') }}</th>
                    <th class="text-end">{{ __('accounting.debtor_outstanding') }}</th>
                    <th class="text-end">{{ __('accounting.debtor_actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($dueSales as $sale)
                        @php
                            $saleIsUnpaid = (float) $sale->paid_amount <= 0;
                        @endphp
                        <tr @class(['receivable-unpaid' => $saleIsUnpaid, 'receivable-partial' => ! $saleIsUnpaid])>
                            <td>@if($canViewSales)<a href="{{ route('tenant.sales.show', $sale) }}">{{ $sale->sale_no }}</a>@else{{ $sale->sale_no }}@endif
                                <div class="mt-1"><span @class(['receivable-status', 'receivable-status-unpaid' => $saleIsUnpaid, 'receivable-status-partial' => ! $saleIsUnpaid])><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ __($saleIsUnpaid ? 'accounting.debtor_status_unpaid' : 'accounting.debtor_status_partial') }}</span></div>
                            </td>
                            <td>{{ $sale->customer?->name ?? __('receivables.unnamed') }}@if($sale->customer?->phone)<div class="small text-muted">{{ $sale->customer->phone }}</div>@endif</td>
                            <td>{{ $sale->branch?->name }}</td><td class="text-nowrap">{{ $sale->sale_date->format('Y-m-d') }}</td>
                            <td>{{ $sale->creator?->name ?? '—' }}</td>
                            <td class="text-end">{{ number_format($sale->total, 2) }}</td>
                            <td class="text-end">{{ number_format($sale->paid_amount, 2) }}</td>
                            <td class="text-end fw-semibold receivable-balance">{{ number_format($sale->due_amount, 2) }}</td>
                            <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.accounting.receivables.sales.pdf', $sale) }}" aria-label="{{ __('receivables.pdf_report') }} — {{ $sale->sale_no }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF</a> @if($canManage)<a class="btn btn-sm btn-primary text-nowrap" href="{{ route('tenant.accounting.receivables.sales.payment', $sale) }}">{{ __('receivables.receive_payment') }}</a>@else—@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-3">{{ __('receivables.sales_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $dueSales->links() }}
        <p class="small text-muted">{{ __('receivables.collection_hint') }}</p>
        <h2 class="fs-5 mt-4">{{ __('receivables.manual_title') }}</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle receivables-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('accounting.debtor_name') }}</th>
                        <th scope="col">{{ __('receivables.contract_number') }}</th>
                        <th scope="col">{{ __('accounting.branch') }}</th>
                        <th scope="col">{{ __('accounting.entry_date') }}</th>
                        <th scope="col">{{ __('receivables.registered_by') }}</th>
                        <th scope="col">{{ __('accounting.debtor_due') }}</th>
                        <th scope="col" class="text-end">{{ __('accounting.debtor_amount') }}<small class="d-block fw-normal text-muted">{{ $currency }}</small></th>
                        <th scope="col" class="text-end">{{ __('accounting.debtor_paid') }}<small class="d-block fw-normal text-muted">{{ $currency }}</small></th>
                        <th scope="col" class="text-end">{{ __('accounting.debtor_outstanding') }}<small class="d-block fw-normal text-muted">{{ $currency }}</small></th>
                        <th scope="col">{{ __('accounting.debtor_payment_status') }}</th>
                        <th scope="col" class="text-end">{{ __('accounting.debtor_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($receivables as $debt)
                    @php
                        $outstanding = (float) $debt->outstanding;
                        $paidAmount = (float) ($debt->payments_sum_amount ?? 0);
                        $isSettled = $outstanding <= 0;
                        $isPartial = ! $isSettled && $paidAmount > 0;
                    @endphp
                    <tr @class(['receivable-unpaid' => ! $isSettled && ! $isPartial, 'receivable-partial' => $isPartial])>
                        <td>
                            <a class="fw-semibold text-decoration-none" href="{{ route('tenant.accounting.receivables.show', $debt) }}">{{ $debt->debtor_name }}</a>
                            <div class="small text-muted">#{{ $debt->id }}@if($debt->phone) · {{ $debt->phone }}@endif</div>
                        </td>
                        <td>{{ $debt->contract_number ?? '—' }}</td>
                        <td>{{ $debt->branch?->name }}</td>
                        <td class="text-nowrap">{{ $debt->entry_date->format('Y-m-d') }}</td>
                        <td>{{ $debt->creator?->name ?? '—' }}</td>
                        <td class="text-nowrap">
                            @if($debt->due_date)
                                <span @class(['text-danger' => $debt->due_date->isBefore(today()) && ! $isSettled])>{{ $debt->due_date->format('Y-m-d') }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">{{ number_format((float) $debt->amount, 2) }}</td>
                        <td class="text-end text-nowrap text-success">{{ number_format($paidAmount, 2) }}</td>
                        <td @class(['text-end text-nowrap fw-semibold receivable-balance', 'text-success' => $isSettled])>{{ number_format($outstanding, 2) }}</td>
                        <td>
                            @if($isSettled)
                                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ __('accounting.debtor_status_paid') }}</span>
                            @elseif($isPartial)
                                <span class="receivable-status receivable-status-partial"><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ __('accounting.debtor_status_partial') }}</span>
                            @else
                                <span class="receivable-status receivable-status-unpaid"><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ __('accounting.debtor_status_unpaid') }}</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.accounting.receivables.pdf', $debt) }}" aria-label="{{ __('receivables.pdf_report') }} — {{ $debt->debtor_name }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.accounting.receivables.show', $debt) }}">{{ __($isSettled ? 'accounting.debtor_history' : 'accounting.debtor_view') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">{{ __('accounting.debtor_empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $receivables->links() }}
    </section>
</div>
@endsection

@push('styles')
<style>
    .coa-page {
        --receivable-unpaid-bg: #fff5f5;
        --receivable-unpaid-hover: #ffebee;
        --receivable-unpaid-text: #b42335;
        --receivable-unpaid-pill: #ffe1e6;
        --receivable-partial-text: #925c0c;
        --receivable-partial-pill: #fff0cf;
    }
    [data-bs-theme="dark"] .coa-page {
        --receivable-unpaid-bg: #2d1d2b;
        --receivable-unpaid-hover: #3a2434;
        --receivable-unpaid-text: #ffacb8;
        --receivable-unpaid-pill: #4c2537;
        --receivable-partial-text: #ffd084;
        --receivable-partial-pill: #423322;
    }
    .coa-page .receivable-unpaid > td {
        --bs-table-bg: var(--receivable-unpaid-bg);
        --bs-table-hover-bg: var(--receivable-unpaid-hover);
    }
    .coa-page .receivable-unpaid > td:first-child { border-inline-start: 3px solid var(--receivable-unpaid-text); }
    .coa-page .receivable-unpaid .receivable-balance { color: var(--receivable-unpaid-text); }
    .coa-page .receivable-partial .receivable-balance { color: var(--receivable-partial-text); }
    .receivable-status { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.3; white-space: nowrap; }
    .receivable-status .bi { font-size: 6px; }
    .receivable-status-unpaid { background: var(--receivable-unpaid-pill); color: var(--receivable-unpaid-text); }
    .receivable-status-partial { background: var(--receivable-partial-pill); color: var(--receivable-partial-text); }
    .receivables-table { min-width: 1100px; }
    .receivables-table th { background: var(--coa-soft); color: var(--coa-muted); font-size: 13px; }
    .receivables-table th, .receivables-table td { padding: 14px 12px; }
    .receivables-table .text-end { font-variant-numeric: tabular-nums; }
    .receivables-table .badge { white-space: nowrap; }
</style>
@endpush
