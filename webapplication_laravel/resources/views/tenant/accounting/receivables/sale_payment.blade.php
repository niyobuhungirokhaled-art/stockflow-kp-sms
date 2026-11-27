@extends('layouts.business')
@section('title', __('receivables.receive_payment').' · '.$sale->sale_no)
@include('tenant.accounting.journals.styles')
@section('content')
<div class="coa-page">
    <header class="coa-header"><div><h1>{{ __('receivables.receive_payment') }} · {{ $sale->sale_no }}</h1><p>{{ $sale->customer?->name ?? __('receivables.unnamed') }} · {{ $sale->branch?->name }}</p></div><a class="coa-button" href="{{ route('tenant.accounting.receivables.index', ['branch_id' => $sale->branch_id]) }}">{{ __('accounting.debtors_title') }}</a></header>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="coa-panel p-4">
        <p>{{ __('accounting.debtor_outstanding') }}: <strong>{{ number_format($sale->due_amount, 2) }} {{ business_setting('currency', 'TZS') }}</strong></p>
        <form method="POST" action="{{ route('tenant.accounting.receivables.sales.pay', $sale) }}">
            @csrf
            <input type="hidden" name="token" value="{{ old('token', (string) \Illuminate\Support\Str::uuid()) }}">
            <label class="form-label" for="sale-receipt-amount">{{ __('accounting.debtor_payment_amount') }}</label>
            <input id="sale-receipt-amount" class="form-control mb-3" name="amount" type="number" min="0.01" max="{{ $sale->due_amount }}" step="0.01" value="{{ old('amount', $sale->due_amount) }}" required>
            <label class="form-label" for="sale-receipt-method">{{ __('messages.payment_method') }}</label>
            <select id="sale-receipt-method" name="method" class="form-select mb-3" required>
                @foreach(['cash', 'bank', 'mobile_money', 'cheque'] as $method)<option value="{{ $method }}" @selected(old('method', 'cash') === $method)>{{ __('messages.'.$method) }}</option>@endforeach
            </select>
            <label class="form-label" for="sale-receipt-date">{{ __('accounting.debtor_paid_on') }}</label>
            <input id="sale-receipt-date" name="paid_at" type="date" class="form-control mb-3" min="{{ $sale->sale_date->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('paid_at', now()->toDateString()) }}" required>
            <label class="form-label" for="sale-receipt-note">{{ __('accounting.debtor_note') }}</label>
            <textarea id="sale-receipt-note" name="note" maxlength="500" class="form-control mb-3">{{ old('note') }}</textarea>
            <button type="submit" class="coa-button coa-button-primary">{{ __('receivables.receive_payment') }}</button>
        </form>
    </section>
</div>
@endsection
