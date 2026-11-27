@extends('layouts.business')
@section('title', __('hr.employee_loans').' EL-'.$loan->id)
@section('content')
@php
    $interestRate = number_format((float) ($loan->interest_rate ?? 0), 2, '.', '');
    $interestAmount = (string) ($loan->interest_amount ?? '0.00');
    $totalPayable = $loan->totalPayableAmount();
@endphp
<div class="container-fluid px-0 w-100">
    <a href="{{ route($finance ? 'tenant.accounting.employee-loans.index' : 'tenant.hr.loans.index') }}" class="btn btn-link px-0">{{ __('hr.employee_loans') }}</a>
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
        <h1 class="h3 mb-0">EL-{{ $loan->id }} · {{ $loan->employee?->name }}</h1>
        <span class="badge bg-secondary align-self-center">{{ __('hr.loan_status_'.$loan->status) }}</span>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl">
            <div class="card card-body h-100">
                <span class="text-muted small">{{ __('hr.loan_principal') }}</span>
                <strong class="fs-4">{{ \App\Support\PayrollMoney::format($loan->principal_amount) }}</strong>
            </div>
        </div>
        <div class="col-6 col-xl">
            <div class="card card-body h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">{{ __('hr.loan_interest') }}</span>
                    <span class="badge bg-info-subtle text-info">{{ $interestRate }}%</span>
                </div>
                <strong class="fs-4">{{ \App\Support\PayrollMoney::format($interestAmount) }}</strong>
            </div>
        </div>
        <div class="col-6 col-xl">
            <div class="card card-body h-100">
                <span class="text-muted small">{{ __('hr.loan_total_payable') }}</span>
                <strong class="fs-4">{{ \App\Support\PayrollMoney::format($totalPayable) }}</strong>
            </div>
        </div>
        <div class="col-6 col-xl">
            <div class="card card-body h-100">
                <span class="text-muted small">{{ __('hr.loan_installment') }}</span>
                <strong class="fs-4">{{ \App\Support\PayrollMoney::format($loan->monthly_installment) }}</strong>
            </div>
        </div>
        <div class="col-12 col-xl">
            <div class="card card-body h-100">
                <span class="text-muted small">{{ __('hr.loan_balance') }}</span>
                <strong class="fs-4 text-primary">{{ \App\Support\PayrollMoney::format($loan->remaining_balance) }}</strong>
            </div>
        </div>
    </div>

    <div class="card card-body mb-4">
        <dl class="row mb-0">
            <dt class="col-sm-3">{{ __('hr.loan_kind') }}</dt><dd class="col-sm-9">{{ __('hr.loan_kind_'.$loan->kind) }}</dd>
            <dt class="col-sm-3">{{ __('hr.loan_interest') }}</dt><dd class="col-sm-9">{{ \App\Support\PayrollMoney::format($interestAmount) }} ({{ $interestRate }}%)</dd>
            <dt class="col-sm-3">{{ __('hr.loan_total_payable') }}</dt><dd class="col-sm-9 fw-semibold">{{ \App\Support\PayrollMoney::format($totalPayable) }}</dd>
            <dt class="col-sm-3">{{ __('hr.loan_start') }}</dt><dd class="col-sm-9">{{ $loan->start_date->format('Y-m-d') }}</dd>
            <dt class="col-sm-3">{{ __('hr.loan_reason') }}</dt><dd class="col-sm-9 text-break">{{ $loan->reason }}</dd>
            <dt class="col-sm-3">{{ __('hr.loan_requested_by') }}</dt><dd class="col-sm-9">{{ $loan->creator?->name }} · {{ $loan->created_at->format('Y-m-d H:i') }}</dd>
            @if($loan->approved_at)<dt class="col-sm-3">{{ __('hr.loan_decided_by') }}</dt><dd class="col-sm-9">{{ $loan->approver?->name }} · {{ $loan->approved_at->format('Y-m-d H:i') }}</dd>@endif
            @if($loan->disbursed_at)<dt class="col-sm-3">{{ __('hr.loan_disbursement') }}</dt><dd class="col-sm-9">{{ $loan->disbursed_at->format('Y-m-d') }} · {{ $loan->paymentAccount?->code }} {{ $loan->paymentAccount?->name }} · {{ $loan->reference }}</dd>@endif
            @if($loan->decision_comments)<dt class="col-sm-3">{{ __('hr.loan_reason') }}</dt><dd class="col-sm-9">{{ $loan->decision_comments }}</dd>@endif
        </dl>
    </div>

    @if($loan->status === 'pending_approval')
        @if($canDisburse)
            <div class="row g-3 mb-4" id="loan-approval">
                <div class="col-lg-8">
                    <form method="POST" action="{{ route('tenant.accounting.employee-loans.disburse', $loan) }}" class="card card-body gap-3" data-loan-calc data-principal="{{ (float) $loan->principal_amount }}">
                        @csrf
                        <h2 class="h5 mb-0">{{ __('hr.loan_approve_disburse') }}</h2>
                        <p class="text-muted mb-0">{{ __('hr.loan_posting_hint') }}</p>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="disburse_interest_rate" class="form-label">{{ __('hr.loan_interest_rate') }}</label>
                                <input id="disburse_interest_rate" name="interest_rate" type="number" min="0" max="1000" step="0.01" value="{{ old('interest_rate', $interestRate) }}" class="form-control" data-interest-rate>
                            </div>
                            <div class="col-md-4">
                                <label for="disburse_interest_amount" class="form-label">{{ __('hr.loan_interest_amount') }}</label>
                                <input id="disburse_interest_amount" name="interest_amount" type="number" min="0" step="0.01" value="{{ old('interest_amount', $interestAmount) }}" class="form-control" data-interest-amount>
                            </div>
                            <div class="col-md-4">
                                <label for="disburse_monthly_installment" class="form-label">{{ __('hr.loan_installment') }}</label>
                                <input id="disburse_monthly_installment" name="monthly_installment" type="number" min="0.01" step="0.01" value="{{ old('monthly_installment', $loan->monthly_installment) }}" class="form-control" required>
                            </div>
                        </div>
                        <div class="small text-muted">
                            {{ __('hr.loan_total_payable') }}: <strong data-total-payable>{{ \App\Support\PayrollMoney::format($totalPayable) }}</strong>
                        </div>
                        <div><label for="payment_account_id" class="form-label">{{ __('hr.loan_payment_account') }}</label><select id="payment_account_id" name="payment_account_id" class="form-select" required><option value="">—</option>@foreach($paymentAccounts as $account)<option value="{{ $account->id }}" @selected(old('payment_account_id') == $account->id)>{{ $account->code }} · {{ $account->name }}</option>@endforeach</select></div>
                        <div><label for="disbursed_at" class="form-label">{{ __('hr.loan_disbursement_date') }}</label><input id="disbursed_at" name="disbursed_at" type="date" value="{{ old('disbursed_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control" required></div>
                        <div><label for="reference" class="form-label">{{ __('hr.loan_reference') }}</label><input id="reference" name="reference" maxlength="120" value="{{ old('reference') }}" class="form-control"></div>
                        <button class="btn btn-success align-self-start">{{ __('hr.loan_approve_disburse') }}</button>
                    </form>
                </div>
                <div class="col-lg-4"><form method="POST" action="{{ route('tenant.accounting.employee-loans.reject', $loan) }}" class="card card-body gap-3">
                    @csrf<label for="comments" class="form-label">{{ __('hr.loan_rejection_reason') }}</label><textarea id="comments" name="comments" maxlength="2000" class="form-control" required>{{ old('comments') }}</textarea><button class="btn btn-outline-danger">{{ __('hr.loan_reject') }}</button>
                </form></div>
            </div>
        @elseif(!$finance)
            <div class="alert alert-info">{{ __('hr.loan_awaiting_finance') }}</div>
        @endif
    @endif

    @if($canDisburse && $loan->status === 'active')
        <form id="loan-interest" method="POST" action="{{ route('tenant.accounting.employee-loans.interest.update', $loan) }}" class="card card-body gap-3 mb-4" data-loan-calc data-principal="{{ (float) $loan->principal_amount }}">
            @csrf
            <h2 class="h5 mb-0">{{ __('hr.loan_interest_settings') }}</h2>
            <p class="text-muted mb-0">{{ __('hr.loan_interest_hint') }}</p>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="active_interest_rate" class="form-label">{{ __('hr.loan_interest_rate') }}</label>
                    <input id="active_interest_rate" name="interest_rate" type="number" min="0" max="1000" step="0.01" value="{{ old('interest_rate', $interestRate) }}" class="form-control" data-interest-rate>
                </div>
                <div class="col-md-4">
                    <label for="active_interest_amount" class="form-label">{{ __('hr.loan_interest_amount') }}</label>
                    <input id="active_interest_amount" name="interest_amount" type="number" min="0" step="0.01" value="{{ old('interest_amount', $interestAmount) }}" class="form-control" data-interest-amount>
                </div>
                <div class="col-md-4">
                    <label for="active_monthly_installment" class="form-label">{{ __('hr.loan_installment') }}</label>
                    <input id="active_monthly_installment" name="monthly_installment" type="number" min="0.01" step="0.01" value="{{ old('monthly_installment', $loan->monthly_installment) }}" class="form-control" required>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">{{ __('hr.loan_total_payable') }}: <strong data-total-payable>{{ \App\Support\PayrollMoney::format($totalPayable) }}</strong></span>
                <button class="btn btn-primary">{{ __('hr.loan_save_interest') }}</button>
            </div>
        </form>
    @endif

    @if($canRepay && $loan->status === 'active')
        <form id="loan-repayment" method="POST" action="{{ route('tenant.accounting.employee-loans.repayments.store', $loan) }}" class="card card-body gap-3 mb-4">
            @csrf
            <input type="hidden" name="request_id" value="{{ old('request_id', $repaymentRequestId) }}">
            <h2 class="h5 mb-0">{{ __('hr.loan_record_repayment') }}</h2>
            <p class="text-muted mb-0">{{ __('hr.loan_direct_repayment_hint') }}</p>
            <div class="row g-3">
                <div class="col-md-6"><label for="repayment_amount" class="form-label">{{ __('hr.loan_repayment_amount') }}</label><input id="repayment_amount" type="number" name="amount" min="0.01" step="0.01" max="{{ $loan->remaining_balance }}" value="{{ old('amount', \App\Support\PayrollMoney::compareAmounts($loan->monthly_installment, $loan->remaining_balance) < 0 ? $loan->monthly_installment : $loan->remaining_balance) }}" class="form-control" required></div>
                <div class="col-md-6"><label for="repayment_date" class="form-label">{{ __('hr.loan_repayment_date') }}</label><input id="repayment_date" type="date" name="payment_date" min="{{ $loan->disbursed_at?->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('payment_date', now()->toDateString()) }}" class="form-control" required></div>
            </div>
            <div><label for="repayment_account" class="form-label">{{ __('hr.loan_receiving_account') }}</label><select id="repayment_account" name="payment_account_id" class="form-select" required><option value="">—</option>@foreach($paymentAccounts as $account)<option value="{{ $account->id }}" @selected(old('payment_account_id') == $account->id)>{{ $account->code }} · {{ $account->name }}</option>@endforeach</select></div>
            <div><label for="repayment_reference" class="form-label">{{ __('hr.loan_reference') }}</label><input id="repayment_reference" name="reference" maxlength="120" value="{{ old('reference') }}" class="form-control"></div>
            <div><label for="repayment_notes" class="form-label">{{ __('hr.loan_reason') }}</label><textarea id="repayment_notes" name="notes" maxlength="2000" class="form-control">{{ old('notes') }}</textarea></div>
            <button class="btn btn-success align-self-start">{{ __('hr.loan_record_repayment') }}</button>
        </form>
    @endif
    <h2 class="h5">{{ __('hr.loan_direct_repayments') }}</h2>
    <div class="card mb-4"><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>{{ __('hr.loan_repayment_date') }}</th><th>{{ __('hr.loan_repayment_amount') }}</th><th>{{ __('hr.loan_receiving_account') }}</th><th>{{ __('hr.loan_reference') }}</th><th>{{ __('hr.loan_recorded_by') }}</th></tr></thead>
        <tbody>@forelse($loan->directPayments as $payment)
            <tr><td>{{ $payment->payment_date->format('Y-m-d') }}</td><td>{{ \App\Support\PayrollMoney::format($payment->amount) }}</td><td>{{ $payment->paymentAccount?->code }} · {{ $payment->paymentAccount?->name }}</td><td>{{ $payment->reference }}@if($payment->notes)<small class="d-block text-muted">{{ $payment->notes }}</small>@endif</td><td>{{ $payment->creator?->name }}</td></tr>
        @empty<tr><td colspan="5" class="text-center text-muted py-3">{{ __('hr.loan_no_direct_repayments') }}</td></tr>@endforelse</tbody>
    </table></div></div>
    <h2 class="h5">{{ __('hr.loan_repayments') }}</h2>
    <div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('hr.payroll_menu') }}</th><th>{{ __('hr.loan_recovery_month') }}</th><th>{{ __('hr.loan_recovery') }}</th><th>{{ __('hr.status') }}</th></tr></thead><tbody>
        @forelse($loan->repayments as $repayment)<tr><td>{{ $repayment->run?->run_number }}</td><td>{{ $repayment->recovery_month->format('Y-m') }}</td><td>{{ \App\Support\PayrollMoney::format($repayment->amount) }}</td><td>{{ $repayment->reversed_at ? __('hr.loan_reversed') : __('hr.loan_recovered') }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-muted py-3">{{ __('hr.loan_no_repayments') }}</td></tr>@endforelse
    </tbody></table></div></div>
</div>
<script>
(() => {
    document.querySelectorAll('[data-loan-calc]').forEach((form) => {
        const principal = parseFloat(form.dataset.principal || '0');
        const rateInput = form.querySelector('[data-interest-rate]');
        const amountInput = form.querySelector('[data-interest-amount]');
        const totalEl = form.querySelector('[data-total-payable]');
        const format = (num) => Number(num || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        rateInput?.addEventListener('input', () => {
            const rate = parseFloat(rateInput.value || '0');
            const interest = Math.round(principal * (rate / 100) * 100) / 100;
            if (amountInput) amountInput.value = interest.toFixed(2);
            if (totalEl) totalEl.textContent = format(principal + interest);
        });

        amountInput?.addEventListener('input', () => {
            const interest = parseFloat(amountInput.value || '0');
            if (rateInput && principal > 0) {
                rateInput.value = ((interest / principal) * 100).toFixed(2);
            }
            if (totalEl) totalEl.textContent = format(principal + interest);
        });
    });
})();
</script>
@endsection
