@extends('layouts.business')
@section('title', __('accounting.loan_terms').' — '.$loan->lender)
@include('tenant.accounting.journals.styles')
@section('content')
@php($currency = business_setting('currency', 'TZS'))
<div class="coa-page">
    <header class="coa-header">
        <div><div class="coa-eyebrow">{{ __('accounting.liabilities_title') }}</div><h1>{{ $loan->lender }}</h1><p>{{ $loan->reference }} · @if($loan->fixed_interest_amount !== null){{ __('accounting.loan_fixed_interest_summary', ['amount' => number_format((float) $loan->fixed_interest_amount, 2), 'currency' => $currency]) }}@else{{ $loan->interest_rate }}% / {{ __('accounting.loan_'.$loan->rate_period) }}@endif · {{ __('accounting.loan_'.$loan->interest_method) }} · {{ __('accounting.loan_'.$loan->frequency) }}</p></div>
        <div class="fy-actions">
            @if($canManage && $loan->fundingEntry->status === 'posted' && $totalRemaining > 0)<button type="button" class="coa-button coa-button-primary" data-bs-toggle="modal" data-bs-target="#loanPaymentModal">{{ __('accounting.loan_record_payment') }}</button>@endif
            @if($canManage && $loan->fundingEntry->status === 'posted' && $loan->payments->isEmpty())<a class="coa-button" href="{{ route('tenant.accounting.liabilities.edit', $loan) }}">{{ __('accounting.loan_amend') }}</a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLiabilities(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.liabilities.index') }}">{{ __('accounting.liabilities_title') }}</a>@endif
        </div>
    </header>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($loan->fundingEntry->status === 'reversed')<div class="alert alert-warning">{{ __('accounting.loan_cancelled') }} · {{ $loan->fundingEntry->reversal_reason }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($canManage && $loan->fundingEntry->status === 'posted' && $loan->payments->isEmpty())
        <form method="POST" action="{{ route('tenant.accounting.liabilities.destroy', $loan) }}" class="coa-panel p-3 mb-3" onsubmit="return confirm('{{ __('accounting.loan_cancel_confirm') }}')">
            @csrf @method('DELETE')
            <label for="loan-cancel-reason" class="form-label">{{ __('accounting.loan_correction_reason') }} *</label>
            <div class="d-flex gap-2"><input id="loan-cancel-reason" name="reason" class="form-control" maxlength="1000" required><button class="coa-button btn-outline-danger text-nowrap" type="submit">{{ __('accounting.loan_cancel') }}</button></div>
        </form>
    @endif
    <section class="coa-panel mb-3 p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4"><label for="loan-asof" class="form-label">{{ __('accounting.as_of_date') }}</label><input id="loan-asof" type="date" name="as_of_date" value="{{ $asOfDate }}" class="form-control"></div>
            <div class="col-md-3"><button class="coa-button" type="submit">{{ __('accounting.loan_filter') }}</button></div>
        </form>
        <div class="row g-3 mt-1">
            @foreach(['loan_principal_remaining' => $principalRemaining, 'loan_interest_remaining' => $interestRemaining, 'loan_penalty_remaining' => $penaltyRemaining, 'loan_overdue' => $overdueAmount] as $label => $value)
                <div class="col-md-3"><div class="small text-muted">{{ __('accounting.'.$label) }}</div><strong>{{ number_format($value, 2) }} {{ $currency }}</strong></div>
            @endforeach
        </div>
        <div class="mt-3"><span class="small text-muted">{{ __('accounting.loan_total_remaining') }}:</span> <strong>{{ number_format($totalRemaining, 2) }} {{ $currency }}</strong></div>
        <div class="mt-3 small">{{ __('accounting.loan_deadline') }}: <strong>{{ $loan->matures_on->format('d M Y') }}</strong> · {{ __('accounting.loan_grace') }}: {{ $loan->grace_days }} · {{ __('accounting.loan_penalty_type') }}: {{ __('accounting.loan_'.$loan->penalty_type) }} {{ $loan->penalty_type === 'none' ? '' : $loan->penalty_value }}{{ $loan->penalty_type === 'percent' ? '%' : '' }}</div>
        @if($loan->note)<p class="small mt-2 mb-0">{{ $loan->note }}</p>@endif
    </section>
    <div class="alert alert-info small">{{ __('accounting.loan_calculation_hint') }}<br>{{ __('accounting.loan_penalty_hint') }}<br>{{ __('accounting.loan_accounting_hint') }}</div>
    <section class="coa-panel mb-3">
        <div class="coa-panel-heading"><h2>{{ __('accounting.loan_schedule') }}</h2></div>
        <div class="fy-table-scroll"><table class="fy-table">
            <thead><tr><th>#</th><th>{{ __('accounting.loan_due_on') }}</th><th class="text-end">{{ __('accounting.loan_principal') }}</th><th class="text-end">{{ __('accounting.loan_interest') }}</th><th class="text-end">{{ __('accounting.loan_penalty_remaining') }}</th><th class="text-end">{{ __('accounting.loan_remaining') }}</th><th>{{ __('accounting.status') }}</th></tr></thead>
            <tbody>@foreach($rows as $row)
                <tr>
                    <td>{{ $row->installment->sequence }}</td><td>{{ $row->installment->due_on->format('d M Y') }}</td>
                    <td class="text-end">{{ number_format((float) $row->installment->principal, 2) }}</td><td class="text-end">{{ number_format((float) $row->installment->interest, 2) }}</td>
                    <td class="text-end">{{ number_format($row->penalty / 100, 2) }}</td><td class="text-end">{{ number_format($row->remaining / 100, 2) }}</td>
                    <td class="{{ $row->overdue ? 'text-danger' : '' }}">{{ __('accounting.'.($row->remaining === 0 ? 'loan_paid' : ($row->overdue ? 'loan_overdue' : ($row->due ? 'loan_due' : 'loan_upcoming')))) }}</td>
                </tr>
            @endforeach</tbody>
            <tfoot><tr><th colspan="5">{{ __('accounting.loan_total_remaining') }} ({{ $currency }})</th><th class="text-end">{{ number_format($totalRemaining, 2) }}</th><th></th></tr></tfoot>
        </table></div>
    </section>
    <section class="coa-panel">
        <div class="coa-panel-heading"><h2>{{ __('accounting.loan_payments') }}</h2></div>
        <div class="fy-table-scroll"><table class="fy-table">
            <thead><tr><th>{{ __('accounting.entry_date') }}</th><th>{{ __('accounting.reference') }}</th><th>{{ __('accounting.expense_payment_account') }}</th>@if($showPaymentBranch)<th>{{ __('accounting.loan_payment_branch') }}</th>@endif<th class="text-end">{{ __('accounting.loan_principal') }}</th><th class="text-end">{{ __('accounting.loan_interest') }}</th><th class="text-end">{{ __('accounting.loan_penalty') }}</th><th class="text-end">{{ __('messages.total') }}</th><th>PDF</th></tr></thead>
            <tbody>@forelse($loan->payments->filter(fn ($payment) => $payment->paid_on->toDateString() <= $asOfDate) as $payment)
                <tr><td>{{ $payment->paid_on->format('d M Y') }}</td><td>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a href="{{ route('tenant.accounting.journals.show', $payment->journal_entry_id) }}">{{ $payment->journalEntry->entry_number }}</a>@endif<div>{{ $payment->reference }}</div></td>
                    <td>{{ $payment->paymentAccount?->code }} — {{ $payment->paymentAccount?->name }}</td>
                    @if($showPaymentBranch)<td>{{ $payment->journalEntry?->branch?->name ?? __('accounting.cash_bank_company_unallocated') }}</td>@endif
                    @foreach(['principal', 'interest', 'penalty', 'amount'] as $part)<td class="text-end">{{ number_format((float) $payment->$part, 2) }}</td>@endforeach
                    <td>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => $payment->journal_entry_id, 'download' => 1]) }}" aria-label="{{ __('accounting.download_receipt_pdf') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></a>@endif</td>
                </tr>
            @empty<tr><td colspan="{{ $showPaymentBranch ? 9 : 8 }}">{{ __('accounting.loan_no_payments') }}</td></tr>@endforelse</tbody>
        </table></div>
    </section>
</div>
@if($canManage && $loan->fundingEntry->status === 'posted')
<div class="modal fade" id="loanPaymentModal" tabindex="-1" aria-labelledby="loanPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <form method="POST" action="{{ route('tenant.accounting.liabilities.pay', $loan) }}">
            @csrf
            <input type="hidden" name="_loan_payment" value="1"><input type="hidden" name="request_token" value="{{ old('request_token', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="modal-header"><h2 class="modal-title fs-5" id="loanPaymentModalLabel">{{ __('accounting.loan_record_payment') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('accounting.cancel') }}"></button></div>
            <div class="modal-body">
                <div class="alert alert-info small">{{ __('accounting.loan_payment_allocation_hint') }}</div>
                <div class="mb-3 p-3 border rounded">
                    <div>{{ __('accounting.loan_full_balance_today', ['date' => $paymentDate]) }}: <strong>{{ number_format($currentBalance['totalRemaining'], 2) }} {{ $currency }}</strong></div>
                    <p class="small text-muted mt-2">{{ __('accounting.loan_full_payment_hint', ['date' => $paymentDate]) }}</p>
                    @if($currentBalance['totalRemaining'] > 0)
                        <button type="button" class="coa-button" id="loan-pay-full" data-amount="{{ number_format($currentBalance['totalRemaining'], 2, '.', '') }}" data-date="{{ $paymentDate }}">{{ __('accounting.loan_pay_full_schedule') }}</button>
                    @endif
                </div>
                @if($errors->any())<div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @if($showPaymentBranch)
                    <div class="mb-3"><span class="form-label d-block">{{ __('accounting.loan_payment_branch') }}</span><strong>{{ $loanBranchName }}</strong><p class="small text-muted mb-0">{{ __('accounting.loan_payment_branch_hint', ['branch' => $loanBranchName]) }}</p></div>
                @endif
                <div class="row g-3">
                    <div class="col-md-6"><label for="loan-pay-amount" class="form-label">{{ __('messages.amount') }} ({{ $currency }})</label><input id="loan-pay-amount" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required></div>
                    <div class="col-md-6"><label for="loan-pay-date" class="form-label">{{ __('accounting.entry_date') }}</label><input id="loan-pay-date" type="date" name="paid_on" value="{{ old('paid_on', now()->toDateString()) }}" min="{{ $loan->starts_on->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control" required></div>
                    <div class="col-md-6"><label for="loan-pay-account" class="form-label">{{ __('accounting.expense_payment_account') }}</label><select id="loan-pay-account" name="payment_account_id" class="form-select" required>@foreach($paymentAccounts as $account)<option value="{{ $account->id }}" @selected((int) old('payment_account_id', $loan->receiving_account_id) === $account->id)>{{ $account->code }} — {{ $account->name }}@if($showPaymentBranch) · {{ __('accounting.loan_account_owner') }}: {{ $account->owner_label }}@endif · {{ __('accounting.cash_bank_book_balance') }}: {{ number_format($account->book_balance, 2) }} {{ $currency }}</option>@endforeach</select><div class="form-text">{{ __('accounting.loan_payment_balance_hint', ['date' => $paymentDate, 'scope' => $paymentBalanceScope]) }}</div></div>
                    <div class="col-md-6"><label for="loan-pay-reference" class="form-label">{{ __('accounting.reference') }}</label><input id="loan-pay-reference" name="reference" value="{{ old('reference') }}" maxlength="120" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="coa-button" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button><button type="submit" class="coa-button coa-button-primary">{{ __('accounting.loan_record_payment') }}</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection
@push('scripts')
@if($canManage)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fullPayment = document.getElementById('loan-pay-full');
    fullPayment?.addEventListener('click', function () {
        const amount = document.getElementById('loan-pay-amount');
        document.getElementById('loan-pay-date').value = fullPayment.dataset.date;
        amount.value = fullPayment.dataset.amount;
        amount.focus();
    });
});
</script>
@endif
@if($canManage && old('_loan_payment') && $errors->any())
<script>document.addEventListener('DOMContentLoaded', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('loanPaymentModal')).show(); });</script>
@endif
@endpush
