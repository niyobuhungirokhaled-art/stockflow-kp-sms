@extends('layouts.business')

@section('title', __('customer_invoice.due_sales').' — '.$customer->name)

@section('content')
@include('tenant.customers.partials.due-navigation', ['activeTab' => 'sales'])

<div class="row g-3 mb-4">
    @foreach(['total' => 'total', 'paid_amount' => 'paid', 'due_amount' => 'balance_due'] as $field => $label)
        <div class="col-12 col-md-4">
            <div class="card h-100 shadow-sm border">
                <div class="card-body">
                    <div class="small text-muted mb-2">{{ __('customer_invoice.'.$label) }}</div>
                    <div class="fs-5 fw-bold {{ $field === 'due_amount' ? 'text-danger' : '' }}">{{ $currency }} {{ number_format($totals[$field], 2) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="card shadow-sm border">
    <div class="card-header bg-body d-flex align-items-center justify-content-between flex-wrap gap-2 py-3">
        <h5 class="mb-0 fw-semibold">{{ __('customer_invoice.due_sales') }}</h5>
        <span class="text-muted small">{{ __('customer_invoice.as_of') }} {{ $issuedAt->format('d M Y, H:i') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th class="ps-3">{{ __('customer_invoice.sale') }}</th>
                    <th>{{ __('customer_invoice.date') }}</th>
                    <th>{{ __('customer_invoice.branch') }}</th>
                    <th>{{ __('customer_invoice.payment_status') }}</th>
                    <th class="text-end">{{ __('customer_invoice.total') }}</th>
                    <th class="text-end">{{ __('customer_invoice.paid') }}</th>
                    <th class="text-end">{{ __('customer_invoice.balance_due') }}</th>
                    <th class="text-end pe-3">{{ __('messages.action') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td class="ps-3 text-nowrap"><a class="fw-semibold text-decoration-none" href="{{ route('tenant.sales.show', $sale->id) }}">{{ $sale->sale_no }}</a></td>
                    <td class="text-nowrap">{{ $sale->sale_date?->format('d M Y') }}</td>
                    <td>{{ $sale->branch?->name ?? '—' }}</td>
                    <td><span class="badge {{ $sale->paid_amount > 0 ? 'text-bg-warning' : 'text-bg-danger' }}">{{ __('customer_invoice.'.($sale->paid_amount > 0 ? 'partial' : 'unpaid')) }}</span></td>
                    <td class="text-end text-nowrap">{{ number_format($sale->total, 2) }}</td>
                    <td class="text-end text-nowrap">{{ number_format($sale->paid_amount, 2) }}</td>
                    <td class="text-end text-nowrap fw-semibold text-danger">{{ number_format($sale->due_amount, 2) }}</td>
                    <td class="text-end pe-3 text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.sales.show', $sale->id) }}">{{ __('customer_invoice.view_sale') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-5">{{ __('customer_invoice.empty') }}</td></tr>
            @endforelse
            </tbody>
            @if($sales->isNotEmpty())
                <tfoot class="table-light fw-semibold">
                    <tr><td colspan="4" class="ps-3">{{ $currency }}</td><td class="text-end">{{ number_format($totals['total'], 2) }}</td><td class="text-end">{{ number_format($totals['paid_amount'], 2) }}</td><td class="text-end">{{ number_format($totals['due_amount'], 2) }}</td><td></td></tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
