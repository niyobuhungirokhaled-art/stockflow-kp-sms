@extends('layouts.business')

@section('title', __('expense_payment.summary'))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">{{ __('expense_payment.summary') }}</h3>
            <p class="text-muted mb-0">{{ __('expense_payment.summary_help') }}</p>
        </div>
        <a href="{{ route('tenant.expenses.index', request()->except(['view', 'page'])) }}" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('expense_payment.back') }}
        </a>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th scope="col">{{ __('accounting.expense_payment_account') }}</th>
                    <th scope="col" class="text-end">{{ __('expense_payment.count') }}</th>
                    <th scope="col" class="text-end">{{ __('messages.amount') }}</th>
                </tr></thead>
                <tbody>
                @forelse($accountSummary as $row)
                    <tr>
                        <td>
                            @if($row->source_type === 'stock')
                                {{ __('expense_payment.stock') }}
                            @elseif($row->source_type === 'payable')
                                {{ __('deferred_expense.pay_later') }}
                            @elseif($row->paymentAccount)
                                <span class="fw-semibold">{{ $row->paymentAccount->name }}</span>
                                <small class="d-block text-muted">{{ $row->paymentAccount->code }}</small>
                            @else
                                {{ __('expense_payment.not_recorded') }}
                            @endif
                        </td>
                        <td class="text-end">{{ number_format($row->expense_count) }}</td>
                        <td class="text-end fw-semibold">{{ business_setting('currency', 'TZS') }} {{ number_format($row->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-5">{{ __('messages.no_expenses_found') }}</td></tr>
                @endforelse
                </tbody>
                @if($accountSummary->isNotEmpty())
                    <tfoot><tr>
                        <th scope="row">{{ __('expense_payment.total') }}</th>
                        <th class="text-end">{{ number_format($accountSummary->sum('expense_count')) }}</th>
                        <th class="text-end">{{ business_setting('currency', 'TZS') }} {{ number_format($accountSummary->sum('total_amount'), 2) }}</th>
                    </tr></tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
