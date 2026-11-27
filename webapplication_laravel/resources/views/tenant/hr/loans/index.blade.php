@extends('layouts.business')
@section('title', $ownOnly ? __('hr.my_loan_requests') : __('hr.employee_loans'))
@section('content')
<div class="container-fluid px-0 w-100">
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
        <div><h1 class="h3">{{ $ownOnly ? __('hr.my_loan_requests') : ($finance ? __('hr.loan_finance_menu') : __('hr.employee_loans')) }}</h1><p class="text-muted">{{ $ownOnly ? __('hr.my_loan_requests_hint') : __('hr.loan_description') }}</p></div>
        @if($canManage)<a class="btn btn-primary align-self-start" href="{{ route('tenant.hr.loans.create') }}">{{ __('hr.loan_new') }}</a>@endif
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <form method="GET" class="d-flex gap-2 mb-3">
        <label for="loan-status" class="align-self-center">{{ __('hr.status') }}</label>
        <select id="loan-status" name="status" class="form-select w-auto">
            <option value="">{{ __('hr.loan_all_statuses') }}</option>
            @foreach(['pending_approval', 'active', 'completed', 'rejected'] as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('hr.loan_status_'.$status) }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">{{ __('hr.loan_filter') }}</button>
    </form>
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>#</th><th>{{ __('hr.employee') }}</th><th>{{ __('hr.loan_kind') }}</th><th>{{ __('hr.loan_principal') }}</th><th>{{ __('hr.loan_interest') }}</th><th>{{ __('hr.loan_installment') }}</th><th>{{ __('hr.loan_balance') }}</th><th>{{ __('hr.loan_start') }}</th><th>{{ __('hr.status') }}</th>@if($canDisburse || $canRepay)<th>{{ __('messages.actions') }}</th>@endif</tr></thead>
        <tbody>@forelse($loans as $loan)
            <tr><td><a href="{{ route($finance ? 'tenant.accounting.employee-loans.show' : 'tenant.hr.loans.show', $loan) }}">EL-{{ $loan->id }}</a></td><td>{{ $loan->employee?->name }}<small class="d-block text-muted">{{ $loan->branch?->name }}</small></td><td>{{ __('hr.loan_kind_'.$loan->kind) }}</td>
            <td>{{ \App\Support\PayrollMoney::format($loan->principal_amount) }}</td>
            <td>{{ \App\Support\PayrollMoney::format($loan->interest_amount ?? '0.00') }} <small class="text-muted">({{ number_format((float) ($loan->interest_rate ?? 0), 2) }}%)</small></td>
            <td>{{ \App\Support\PayrollMoney::format($loan->monthly_installment) }}</td>
            <td>{{ \App\Support\PayrollMoney::format($loan->remaining_balance) }}</td>
            <td>{{ $loan->start_date->format('Y-m') }}</td><td><span class="badge {{ $loan->status === 'pending_approval' ? 'bg-warning text-dark' : ($loan->status === 'completed' ? 'bg-success' : 'bg-secondary') }}">{{ __('hr.loan_status_'.$loan->status) }}</span></td>
            @if($canDisburse || $canRepay)
                <td>@if($canDisburse && $loan->status === 'pending_approval')
                    <a class="btn btn-sm btn-success text-nowrap" href="{{ route('tenant.accounting.employee-loans.show', $loan) }}#loan-approval">{{ __('hr.loan_approve_disburse') }}</a>
                @elseif($canRepay && $loan->status === 'active')
                    <a class="btn btn-sm btn-outline-success text-nowrap" href="{{ route('tenant.accounting.employee-loans.show', $loan) }}#loan-repayment">{{ __('hr.loan_record_repayment') }}</a>
                @else<span class="text-muted">—</span>@endif</td>
            @endif
            </tr>
        @empty<tr><td colspan="{{ ($canDisburse || $canRepay) ? 10 : 9 }}" class="text-center text-muted py-4">{{ __('hr.loan_empty') }}</td></tr>@endforelse</tbody>
    </table></div></div>
    <div class="mt-3">{{ $loans->links() }}</div>
</div>
@endsection
