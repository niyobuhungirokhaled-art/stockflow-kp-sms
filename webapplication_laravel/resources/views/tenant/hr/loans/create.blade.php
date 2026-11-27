@extends('layouts.business')
@section('title', __('hr.loan_new'))
@section('content')
<div class="container-fluid px-0 w-100">
    <a href="{{ route('tenant.hr.loans.index') }}" class="btn btn-link px-0">{{ __('hr.employee_loans') }}</a>
    <h1 class="h3 mb-4">{{ __('hr.loan_new') }}</h1>
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('tenant.hr.loans.store') }}" class="card card-body gap-3 w-100" id="create-loan-form">
        @csrf
        <div class="row g-3">
            <div class="col-md-6"><label for="employee" class="form-label">{{ __('hr.employee') }}</label><select id="employee" name="user_id" class="form-select" required><option value="">—</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('user_id') == $employee->id)>{{ $employee->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label for="kind" class="form-label">{{ __('hr.loan_kind') }}</label><select id="kind" name="kind" class="form-select">@foreach(['loan', 'advance'] as $kind)<option value="{{ $kind }}" @selected(old('kind', 'loan') === $kind)>{{ __('hr.loan_kind_'.$kind) }}</option>@endforeach</select><div class="form-text">{{ __('hr.loan_advance_hint') }}</div></div>
        </div>
        <div class="row g-3">
            <div class="col-md-3"><label for="principal_amount" class="form-label">{{ __('hr.loan_principal') }}</label><input id="principal_amount" type="number" min="0.01" step="0.01" name="principal_amount" value="{{ old('principal_amount') }}" class="form-control" required></div>
            <div class="col-md-3"><label for="interest_rate" class="form-label">{{ __('hr.loan_interest_rate') }}</label><input id="interest_rate" type="number" min="0" max="1000" step="0.01" name="interest_rate" value="{{ old('interest_rate', '0.00') }}" class="form-control"></div>
            <div class="col-md-3"><label for="interest_amount" class="form-label">{{ __('hr.loan_interest_amount') }}</label><input id="interest_amount" type="number" min="0" step="0.01" name="interest_amount" value="{{ old('interest_amount', '0.00') }}" class="form-control"></div>
            <div class="col-md-3"><label for="monthly_installment" class="form-label">{{ __('hr.loan_installment') }}</label><input id="monthly_installment" type="number" min="0.01" step="0.01" name="monthly_installment" value="{{ old('monthly_installment') }}" class="form-control"></div>
        </div>
        <div class="small text-muted">{{ __('hr.loan_total_payable') }}: <strong id="total_payable_preview">0.00</strong></div>
        <div><label for="start_date" class="form-label">{{ __('hr.loan_start') }}</label><input id="start_date" type="date" name="start_date" value="{{ old('start_date', now()->startOfMonth()->toDateString()) }}" class="form-control" required></div>
        <div><label for="reason" class="form-label">{{ __('hr.loan_reason') }}</label><textarea id="reason" name="reason" rows="3" maxlength="5000" class="form-control" required>{{ old('reason') }}</textarea></div>
        <button class="btn btn-primary align-self-start">{{ __('hr.loan_submit') }}</button>
    </form>
</div>
<script>
(() => {
    const principalEl = document.getElementById('principal_amount');
    const rateEl = document.getElementById('interest_rate');
    const interestEl = document.getElementById('interest_amount');
    const totalEl = document.getElementById('total_payable_preview');
    const format = (num) => Number(num || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const recalcFromRate = () => {
        const principal = parseFloat(principalEl?.value || '0');
        const rate = parseFloat(rateEl?.value || '0');
        const interest = Math.round(principal * (rate / 100) * 100) / 100;
        if (interestEl) interestEl.value = interest.toFixed(2);
        if (totalEl) totalEl.textContent = format(principal + interest);
    };

    const recalcFromAmount = () => {
        const principal = parseFloat(principalEl?.value || '0');
        const interest = parseFloat(interestEl?.value || '0');
        if (rateEl && principal > 0) rateEl.value = ((interest / principal) * 100).toFixed(2);
        if (totalEl) totalEl.textContent = format(principal + interest);
    };

    principalEl?.addEventListener('input', recalcFromRate);
    rateEl?.addEventListener('input', recalcFromRate);
    interestEl?.addEventListener('input', recalcFromAmount);
})();
</script>
@endsection
