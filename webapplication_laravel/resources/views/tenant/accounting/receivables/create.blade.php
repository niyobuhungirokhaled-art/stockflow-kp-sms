@extends('layouts.business')
@section('title', __('receivables.add_historical'))
@include('tenant.accounting.journals.styles')
@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $validationConfig = [
        'today' => now()->toDateString(), 'errors' => $errors->messages(),
        'messages' => __('receivables.live_validation') + [
            'history_mismatch' => __('receivables.history_mismatch'),
            'schedule_date_order' => __('receivables.schedule_date_order'),
            'schedule_total_mismatch' => __('receivables.schedule_total_mismatch'),
            'schedule_summary' => __('receivables.schedule_summary'),
        ],
    ];
@endphp
<div class="coa-page">
    <header class="coa-header">
        <div><h1>{{ __('receivables.add_historical') }}</h1><p>{{ __('receivables.create_accounting_intro') }}</p></div>
        <a class="coa-button" href="{{ route('tenant.accounting.receivables.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('receivables.back_to_receivables') }}</a>
    </header>
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form id="receivable-create-form" class="coa-panel p-4" method="POST" enctype="multipart/form-data" action="{{ route('tenant.accounting.receivables.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ old('token', (string) \Illuminate\Support\Str::uuid()) }}">
        <p class="small text-muted">{{ __('receivables.required_hint') }}</p>
        <div class="row g-3">
            <div class="col-12">
                <label for="debtor-affects-accounting" class="form-label">{{ __('receivables.affects_accounting') }} *</label>
                <select id="debtor-affects-accounting" name="affects_accounting" class="form-select" aria-describedby="debtor-accounting-hint" required>
                    <option value="1" @selected((string) old('affects_accounting', '1') === '1')>{{ __('receivables.create_accounting_yes') }}</option>
                    <option value="0" @selected((string) old('affects_accounting', '1') === '0')>{{ __('receivables.create_accounting_no') }}</option>
                </select>
                <div id="debtor-accounting-hint" class="form-text" aria-live="polite"><span data-debt-posting-hint>{{ __('accounting.debtor_opening_hint') }}</span><span data-debt-record-only-hint hidden>{{ __('receivables.create_record_only_hint') }}</span></div>
            </div>
            <div class="col-md-6"><label for="debtor-name" class="form-label">{{ __('accounting.debtor_name') }} *</label><input id="debtor-name" name="debtor_name" value="{{ old('debtor_name') }}" class="form-control" maxlength="150" required></div>
            <div class="col-md-6"><label for="debtor-phone" class="form-label">{{ __('accounting.debtor_phone') }} ({{ __('receivables.optional') }})</label><input id="debtor-phone" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="40"></div>
            <div class="col-md-4"><label for="debtor-amount" class="form-label">{{ __('accounting.debtor_amount') }} ({{ $currency }}) *</label><input id="debtor-amount" type="text" inputmode="decimal" data-money-input name="amount" value="{{ old('amount') }}" class="form-control" min="0.01" max="9999999999.99" step="0.01" required></div>
            <div class="col-md-4"><label for="debtor-date" class="form-label">{{ __('accounting.entry_date') }} *</label><input id="debtor-date" type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control" required></div>
            <div class="col-md-4"><label for="debtor-due" class="form-label">{{ __('accounting.debtor_due') }} ({{ __('receivables.optional') }})</label><input id="debtor-due" type="date" name="due_date" value="{{ old('due_date') }}" class="form-control"></div>
            <div class="col-md-6"><label for="debtor-branch" class="form-label">{{ __('accounting.branch') }} *</label><select id="debtor-branch" name="branch_id" class="form-select" required>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) old('branch_id', session('branch_id', auth()->user()->branch_id)) === (int) $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label for="debtor-reference" class="form-label">{{ __('accounting.reference') }} ({{ __('receivables.optional') }})</label><input id="debtor-reference" name="reference" value="{{ old('reference') }}" class="form-control" maxlength="120"></div>
            <div class="col-md-6"><label for="debtor-contract" class="form-label">{{ __('receivables.contract_number') }} ({{ __('receivables.optional') }})</label><input id="debtor-contract" name="contract_number" value="{{ old('contract_number') }}" class="form-control" maxlength="120"></div>
            <div class="col-md-6"><label for="debtor-address" class="form-label">{{ __('receivables.debtor_address') }} ({{ __('receivables.optional') }})</label><input id="debtor-address" name="debtor_address" value="{{ old('debtor_address') }}" class="form-control" maxlength="255"></div>
            <div class="col-12"><h3 class="h6 mt-3">{{ __('receivables.historical_details') }}</h3><p class="small text-muted mb-0">{{ __('receivables.history_hint') }}</p></div>
            <div class="col-md-6"><label for="debt-historical_invoice_number" class="form-label">{{ __('receivables.historical_invoice_number') }} ({{ __('receivables.optional') }})</label><input id="debt-historical_invoice_number" type="text" name="historical_invoice_number" value="{{ old('historical_invoice_number') }}" class="form-control" maxlength="120"></div>
            <div class="col-md-6"><label for="debt-contract_date" class="form-label">{{ __('receivables.contract_date') }} ({{ __('receivables.optional') }})</label><input id="debt-contract_date" type="date" name="contract_date" value="{{ old('contract_date') }}" class="form-control"></div>
            <div class="col-md-6"><label for="debt-original_amount" class="form-label">{{ __('receivables.original_amount') }} ({{ __('receivables.optional') }})</label><input id="debt-original_amount" type="text" inputmode="decimal" data-money-input name="original_amount" value="{{ old('original_amount') }}" class="form-control" min="0.01" max="9999999999.99" step="0.01"></div>
            <div class="col-md-6"><label for="debt-historical_paid_amount" class="form-label">{{ __('receivables.historical_paid_amount') }} ({{ __('receivables.optional') }})</label><input id="debt-historical_paid_amount" type="text" inputmode="decimal" data-money-input name="historical_paid_amount" value="{{ old('historical_paid_amount') }}" class="form-control" min="0" max="9999999999.99" step="0.01"></div>
            <div class="col-12"><label for="debt-debt_description" class="form-label">{{ __('receivables.debt_description') }} ({{ __('receivables.optional') }})</label><textarea id="debt-debt_description" name="debt_description" class="form-control" rows="2" maxlength="600">{{ old('debt_description') }}</textarea></div>
            <div class="col-md-6"><label for="debt-installment_amount" class="form-label">{{ __('receivables.installment_amount') }} ({{ __('receivables.optional') }})</label><input id="debt-installment_amount" type="text" inputmode="decimal" data-money-input name="installment_amount" value="{{ old('installment_amount') }}" class="form-control" min="0.01" max="9999999999.99" step="0.01"></div>
            <div class="col-md-6"><label for="debt-payment_frequency" class="form-label">{{ __('receivables.payment_frequency') }} ({{ __('receivables.optional') }})</label><input id="debt-payment_frequency" type="text" name="payment_frequency" value="{{ old('payment_frequency') }}" class="form-control" maxlength="120"></div>
            <div class="col-12"><label for="debt-payment_terms" class="form-label">{{ __('receivables.payment_terms') }} ({{ __('receivables.optional') }})</label><textarea id="debt-payment_terms" name="payment_terms" class="form-control" rows="2" maxlength="2000">{{ old('payment_terms') }}</textarea></div>
            <div class="col-12 border-top pt-3 mt-4">
                <h2 class="h6">{{ __('receivables.schedule_title') }} ({{ __('receivables.optional') }})</h2>
                <p class="small text-muted">{{ __('receivables.schedule_hint') }}</p>
                <div id="payment-schedule-rows">
                    @foreach(old('payment_schedule', []) ?? [] as $stageIndex => $stage)
                        @include('tenant.accounting.receivables.schedule_row', ['stageIndex' => $stageIndex, 'stage' => $stage])
                    @endforeach
                </div>
                <button id="add-payment-stage" class="btn btn-sm btn-outline-primary" type="button">{{ __('receivables.add_stage') }}</button>
                <div id="payment-schedule-total" class="form-text" aria-live="polite"></div>
            </div>
            <div class="col-md-6"><label for="debt-contact_name" class="form-label">{{ __('receivables.contact_name') }} ({{ __('receivables.optional') }})</label><input id="debt-contact_name" type="text" name="contact_name" value="{{ old('contact_name') }}" class="form-control" maxlength="150"></div>
            <div class="col-md-6"><label for="debt-contact_phone" class="form-label">{{ __('receivables.contact_phone') }} ({{ __('receivables.optional') }})</label><input id="debt-contact_phone" type="text" name="contact_phone" value="{{ old('contact_phone') }}" class="form-control" maxlength="40"></div>
            <div class="col-12"><label for="debt-attachments" class="form-label">{{ __('receivables.attachments') }} ({{ __('receivables.optional') }})</label><input id="debt-attachments" type="file" name="attachments[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple aria-describedby="attachment-hint"><div id="attachment-hint" class="form-text">{{ __('receivables.attachments_hint') }}</div></div>
            <div class="col-12"><label for="debtor-note" class="form-label">{{ __('accounting.debtor_note') }} ({{ __('receivables.optional') }})</label><textarea id="debtor-note" name="note" maxlength="600" class="form-control" rows="2">{{ old('note') }}</textarea></div>
        </div>
        <div class="d-flex justify-content-end gap-2 flex-wrap border-top pt-3 mt-4">
            <a class="coa-button" href="{{ route('tenant.accounting.receivables.index') }}">{{ __('accounting.cancel') }}</a>
            <button class="coa-button coa-button-primary" type="submit">{{ __('accounting.debtor_save') }}</button>
        </div>
    </form>
</div>
<template id="payment-stage-template">
    @include('tenant.accounting.receivables.schedule_row', ['stageIndex' => '__INDEX__', 'stage' => []])
</template>
@endsection

@push('scripts')
<script type="application/json" id="receivable-validation-config">
@json($validationConfig)
</script>
<script src="{{ asset('js/receivable-payment-schedule.js') }}" defer></script>
<script src="{{ asset('js/receivable-create-validation.js') }}" defer></script>
<script src="{{ asset('js/receivable-create-accounting.js') }}" defer></script>
@endpush
