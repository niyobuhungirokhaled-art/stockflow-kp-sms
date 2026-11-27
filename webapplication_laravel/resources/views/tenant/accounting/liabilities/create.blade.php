@extends('layouts.business')
@section('title', isset($loan) ? __('accounting.loan_amend') : __('accounting.create_loan'))
@include('tenant.accounting.journals.styles')

@section('content')
@php($currency = business_setting('currency', 'TZS'))
<div class="coa-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">{{ __('accounting.liabilities_title') }}</div>
            <h1>{{ isset($loan) ? __('accounting.loan_amend') : __('accounting.create_loan') }}</h1>
            <p>{{ __('accounting.loan_posting_hint') }}</p>
        </div>
        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLiabilities(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.liabilities.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('accounting.liabilities_title') }}</a>@endif
    </header>
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if(isset($loan))<div class="alert alert-warning">{{ __('accounting.loan_amend_hint') }}</div>@endif
    <form method="POST" action="{{ isset($loan) ? route('tenant.accounting.liabilities.update', $loan) : route('tenant.accounting.liabilities.store') }}" class="coa-panel p-4">
        @csrf
        @if(isset($loan))@method('PATCH')@endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="loan-lender" class="form-label">{{ __('accounting.loan_lender') }} *</label>
                        <input id="loan-lender" name="lender" value="{{ old('lender', $loan->lender ?? '') }}" class="form-control" maxlength="150" required>
                    </div>
                    <div class="col-md-3">
                        <label for="loan-amount" class="form-label">{{ __('accounting.loan_amount') }} ({{ $currency }}) *</label>
                        <input id="loan-amount" name="amount" type="number" min="0.01" max="999999999999.99" step="0.01" value="{{ old('amount', $loan->principal ?? '') }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label for="loan-date" class="form-label">{{ __('accounting.entry_date') }} *</label>
                        <input id="loan-date" name="entry_date" type="date" value="{{ old('entry_date', isset($loan) ? $loan->starts_on->toDateString() : now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="loan-liability" class="form-label">{{ __('accounting.loan_liability_account') }} *</label>
                        <select id="loan-liability" name="liability_account_id" class="form-select" required>
                            @foreach($liabilityAccounts->where('is_active', true) as $account)
                                <option value="{{ $account->id }}" @selected((int) old('liability_account_id', $loan->liability_account_id ?? $liabilityAccounts->firstWhere('code', '2210')?->id) === $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="loan-receiving" class="form-label">{{ __('accounting.loan_receiving_account') }} *</label>
                        <select id="loan-receiving" name="receiving_account_id" class="form-select" required>
                            @foreach($receivingAccounts as $account)
                                <option value="{{ $account->id }}" @selected((int) old('receiving_account_id', $loan->receiving_account_id ?? $receivingAccounts->firstWhere('code', '1121')?->id) === $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="loan-branch" class="form-label">{{ __('accounting.branch') }} *</label>
                        <select id="loan-branch" name="branch_id" class="form-select" required>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) old('branch_id', $loan->branch_id ?? session('branch_id', auth()->user()->branch_id)) === $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="loan-reference" class="form-label">{{ __('accounting.reference') }}</label>
                        <input id="loan-reference" name="reference" value="{{ old('reference', $loan->reference ?? '') }}" maxlength="120" class="form-control">
                    </div>
                    @include('tenant.accounting.liabilities.terms')
                    <div class="col-12">
                        <label for="loan-note" class="form-label">{{ __('messages.additional_note') }}</label>
                        <textarea id="loan-note" name="note" rows="2" maxlength="600" class="form-control">{{ old('note', $loan->note ?? '') }}</textarea>
                    </div>
                    @if(isset($loan))<div class="col-12"><label for="loan-correction-reason" class="form-label">{{ __('accounting.loan_correction_reason') }} *</label><textarea id="loan-correction-reason" name="correction_reason" rows="2" maxlength="1000" class="form-control" required>{{ old('correction_reason') }}</textarea></div>@endif
                </div>
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLiabilities(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.liabilities.index') }}">{{ __('accounting.cancel') }}</a>@endif
            <button class="coa-button coa-button-primary" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ isset($loan) ? __('accounting.loan_amend') : __('accounting.record_loan') }}</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function updateLoanTerms() {
        const start = document.getElementById('loan-date').value;
        const term = document.getElementById('loan-term');
        const years = document.getElementById('loan-unit').value === 'years';
        term.max = years ? '30' : '360';
        const months = Number(term.value) * (years ? 12 : 1);
        const preview = document.getElementById('loan-maturity-preview');
        preview.value = '';
        if (start && Number.isInteger(months) && months >= 1 && months <= 360) {
            const date = new Date(start + 'T00:00:00');
            const day = date.getDate();
            date.setDate(1);
            date.setMonth(date.getMonth() + months);
            const lastDay = new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate();
            date.setDate(Math.min(day, lastDay));
            preview.value = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
        }
        document.getElementById('loan-first-due').disabled = document.getElementById('loan-frequency').value === 'end';
        const penaltyType = document.getElementById('loan-penalty-type').value;
        const penaltyValue = document.getElementById('loan-penalty-value');
        penaltyValue.disabled = penaltyType === 'none';
        penaltyValue.max = penaltyType === 'percent' ? '100' : '999999999';
    }
    ['loan-date', 'loan-term', 'loan-unit', 'loan-frequency', 'loan-penalty-type'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', updateLoanTerms);
        document.getElementById(id).addEventListener('change', updateLoanTerms);
    });
    updateLoanTerms();
});
</script>
@endpush
