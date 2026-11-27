@extends('layouts.business')
@section('title', __('accounting.funding_title'))
@section('content')
<div class="mx-auto" style="max-width: 760px;">
    <a href="{{ route('tenant.purchases.show', $purchase) }}" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left me-2"></i>{{ $purchase->purchase_no }}</a>
    <div class="card rounded-4">
        <div class="card-body p-4">
            <h1 class="h4 fw-bold">{{ __('accounting.funding_title') }}</h1>
            <p class="text-muted">{{ __('accounting.funding_review_hint') }}</p>
            <dl class="row border rounded-3 p-3 mx-0 mb-4">
                <dt class="col-sm-5">{{ __('accounting.branch') }}</dt><dd class="col-sm-7">{{ $purchase->branch?->name }}</dd>
                <dt class="col-sm-5">{{ __('accounting.funding_account') }}</dt><dd class="col-sm-7">{{ $source?->account?->code }} · {{ $source?->account?->name }}</dd>
                <dt class="col-sm-5">{{ __('accounting.payables_field_amount') }}</dt><dd class="col-sm-7">{{ number_format((float) $payment->amount, 2) }}</dd>
                <dt class="col-sm-5">Journal</dt><dd class="col-sm-7 mb-0">{{ $journal->entry_number }} · {{ $journal->entry_date->format('d M Y') }}</dd>
            </dl>
            @if($payment->funding_scope)
                <div class="alert alert-info mb-0">{{ __('accounting.funding_'.$payment->funding_scope) }}</div>
            @else
                <form method="POST" action="{{ route('tenant.accounting.payables.funding.store', [$purchase, $payment]) }}">
                    @csrf
                    <label for="funding-scope" class="form-label fw-semibold">{{ __('accounting.funding_scope') }}</label>
                    <select id="funding-scope" name="funding_scope" class="form-select mb-3" required>
                        <option value="">{{ __('accounting.funding_choose') }}</option>
                        <option value="branch" @selected(old('funding_scope') === 'branch')>{{ __('accounting.funding_branch') }}</option>
                        <option value="company" @selected(old('funding_scope') === 'company')>{{ __('accounting.funding_company') }}</option>
                        <option value="other_branch" @selected(old('funding_scope') === 'other_branch')>{{ __('accounting.funding_other_branch') }}</option>
                    </select>
                    @error('funding_scope')<div class="text-danger mb-3">{{ $message }}</div>@enderror
                    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                    <p class="small text-muted">{{ __('accounting.funding_confirm_hint') }}</p>
                    <button class="btn btn-primary" type="submit">{{ __('accounting.funding_confirm') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
