@extends('layouts.business')
@section('title', $run->run_number.' · '.__('hr.payroll_finance_title'))

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $hasOutstanding = \App\Support\PayrollMoney::compareAmounts($totalOutstanding, '0.00') > 0;
    $totalInitiallyPlanned = \App\Support\PayrollMoney::sum(
        $run->items->map(fn ($item) => (string) ($item->planned_payment_amount ?? $item->net_salary))->all()
    );
    $amountToPayNow = \App\Support\PayrollMoney::sum(
        $run->items->reject(fn ($item) => in_array($item->status, ['paid', 'blocked'], true))
            ->map(function ($item) {
                $paid = \App\Support\PayrollMoney::sum($item->payments->pluck('amount')->all());
                $remaining = \App\Support\PayrollMoney::subtract(
                    (string) ($item->planned_payment_amount ?? $item->net_salary), $paid, allowNegative: true
                );
                return \App\Support\PayrollMoney::compareAmounts($remaining, '0.00') > 0 ? $remaining : '0.00';
            })->all()
    );
@endphp
<div class="container-fluid py-3 py-md-4">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.accounting.payroll.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="small text-primary fw-semibold mb-1">
                    <i class="bi bi-bank me-1"></i>{{ __('accounting.module') }} · {{ __('hr.payroll_finance_title') }}
                </div>
                <h1 class="h3 fw-bold mb-1">{{ $run->run_number }}</h1>
                <div class="text-body-secondary small">
                    {{ str_pad($run->period->month, 2, '0', STR_PAD_LEFT) }}/{{ $run->period->year }}
                    · {{ $run->branch?->name ?? __('hr.payroll_all_branches') }}
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('tenant.hr.payroll.show', $run) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-people me-1"></i>{{ __('hr.payroll_view_in_hr') }}
            </a>
            <span class="badge fs-6 bg-primary-subtle text-primary">{{ __('hr.payroll_status_'.$run->status) }}</span>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_total_employees') }}</div>
                    <div class="h5 fw-bold mb-0 mt-1">{{ number_format($run->employee_count) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_gross') }}</div>
                    <div class="h5 fw-bold mb-0 mt-1">{{ \App\Support\PayrollMoney::format($run->total_gross) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_deductions') }}</div>
                    <div class="h5 fw-bold mb-0 mt-1">{{ \App\Support\PayrollMoney::format($run->total_deductions) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_net') }}</div>
                    <div class="h5 fw-bold text-primary mb-0 mt-1">{{ \App\Support\PayrollMoney::format($run->total_net) }}</div>
                    <div class="small text-body-secondary mt-2">{{ __('hr.payroll_simple_original_plan') }}</div>
                    <div class="fw-semibold text-primary">{{ \App\Support\PayrollMoney::format($totalInitiallyPlanned) }} {{ $currency }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_simple_paid') }}</div>
                    <div class="h5 fw-bold text-success mb-0 mt-1">{{ \App\Support\PayrollMoney::format($totalPaid) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_simple_balance') }}</div>
                    <div class="h5 fw-bold {{ $hasOutstanding ? 'text-danger' : 'text-secondary' }} mb-0 mt-1">
                        {{ \App\Support\PayrollMoney::format($totalOutstanding) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 1: FINANCE APPROVAL PANEL (When PENDING_APPROVAL) -->
    @if($run->status === \App\Models\PayrollRun::PENDING_APPROVAL)
        <div class="card border-warning shadow-sm rounded-4 mb-4">
            <div class="card-header bg-warning-subtle py-3 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0 text-dark">
                        <i class="bi bi-shield-check me-1"></i>{{ __('hr.payroll_finance_approval_step') }}
                    </h2>
                    <div class="small text-body-secondary">{{ __('hr.payroll_finance_approval_hint') }}</div>
                </div>
                <span class="badge bg-warning text-dark">{{ __('hr.payroll_status_pending_approval') }}</span>
            </div>
            <div class="card-body">
                @if($canApprove)
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-lg-8">
                            <form method="POST" action="{{ route('tenant.accounting.payroll.approve', $run) }}" class="row g-2 align-items-end" onsubmit="return confirm('{{ __('hr.payroll_confirm_approve') }}')">
                                @csrf
                                <div class="col-12 col-md-5">
                                    <label class="form-label small fw-semibold mb-1">{{ __('hr.payroll_expense_account') }} (Debit)</label>
                                    <select name="expense_account_id" class="form-select form-select-sm" required>
                                        @foreach($expenseAccounts as $account)
                                            <option value="{{ $account->id }}" @selected((int) $run->expense_account_id === (int) $account->id)>
                                                {{ $account->code }} · {{ $account->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold mb-1">{{ __('hr.payroll_approval_note_placeholder') }}</label>
                                    <input type="text" name="comments" maxlength="255" class="form-control form-control-sm" placeholder="{{ __('hr.payroll_approval_note_placeholder') }}">
                                </div>
                                <div class="col-12 col-md-3 d-grid">
                                    <button type="submit" class="btn btn-success btn-sm fw-semibold py-2">
                                        <i class="bi bi-check2-circle me-1"></i>{{ __('hr.payroll_approve') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="col-12 col-lg-4">
                            <form method="POST" action="{{ route('tenant.accounting.payroll.reject', $run) }}" class="d-flex gap-2 align-items-end" onsubmit="return confirm('{{ __('hr.payroll_confirm_reject') }}')">
                                @csrf
                                <div class="flex-grow-1">
                                    <label class="form-label small fw-semibold mb-1 text-danger">{{ __('hr.payroll_reject') }}</label>
                                    <input type="text" name="comments" required maxlength="255" class="form-control form-control-sm" value="{{ __('hr.payroll_rejection_reason') }}">
                                </div>
                                <button type="submit" class="btn btn-outline-danger btn-sm py-2 text-nowrap">
                                    <i class="bi bi-x-circle me-1"></i>{{ __('hr.payroll_reject') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="text-body-secondary small">{{ __('hr.payroll_awaiting_finance_approver') }}</div>
                @endif
            </div>
        </div>
    @endif

    <!-- STEP 2: BULK SALARY DISBURSEMENT PANEL (When APPROVED or PARTIALLY_PAID) -->
    @if(in_array($run->status, [\App\Models\PayrollRun::APPROVED, \App\Models\PayrollRun::PARTIALLY_PAID], true) && $hasOutstanding && $canPay)
        <div class="card border-primary shadow-sm rounded-4 mb-4">
            <div class="card-header bg-primary-subtle py-3 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0 text-primary-emphasis">
                        <i class="bi bi-cash-coin me-1"></i>{{ __('hr.payroll_bulk_disbursement_title') }}
                    </h2>
                    <div class="small text-body-secondary">{{ __('hr.payroll_bulk_disbursement_hint') }}</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="text-primary-emphasis">
                        <div class="small">{{ __('hr.payroll_amount_to_pay_now') }}</div>
                        <div class="h5 fw-bold mb-0">{{ \App\Support\PayrollMoney::format($amountToPayNow) }} {{ $currency }}</div>
                    </div>
                    <span class="badge bg-primary">
                        {{ __('hr.payroll_simple_balance') }}: {{ \App\Support\PayrollMoney::format($totalOutstanding) }} {{ $currency }}
                    </span>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('tenant.accounting.payroll.disburse-all', $run) }}" class="row g-2 align-items-end" onsubmit="return confirm('{{ __('hr.payroll_confirm_bulk_disburse') }}')">
                    @csrf
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold mb-1">{{ __('hr.payroll_payment_date') }}</label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold mb-1">{{ __('hr.payroll_payment_method') }}</label>
                        <select name="payment_method" class="form-select form-select-sm" required>
                            @foreach(\App\Models\PayrollPayment::METHODS as $method)
                                <option value="{{ $method }}">{{ __('hr.payroll_payment_'.$method) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-semibold mb-1">{{ __('hr.payroll_payout_source_account') }}</label>
                        <select name="payment_account_id" class="form-select form-select-sm" required>
                            @foreach($paymentAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} · {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold mb-1">{{ __('hr.payroll_payout_debit_account') }}</label>
                        <select name="debit_account_id" class="form-select form-select-sm" required>
                            @foreach($payoutDebitAccounts as $acc)
                                <option value="{{ $acc->id }}" @selected((int) $run->payroll_payable_account_id === (int) $acc->id)>
                                    {{ $acc->code }} · {{ $acc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-1">
                        <label for="bulk-payment-reference" class="form-label small fw-semibold mb-1">{{ __('hr.payroll_payment_reference') }}</label>
                        <input id="bulk-payment-reference" type="text" name="reference" maxlength="120" value="{{ old('reference') }}" class="form-control form-control-sm" placeholder="{{ __('hr.payroll_reference_auto') }}">
                    </div>
                    <div class="col-6 col-md-2 d-grid">
                        <button type="submit" class="btn btn-success btn-sm fw-semibold py-2">
                            <i class="bi bi-send-check me-1"></i>{{ __('hr.payroll_disburse_all_button') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Employee Disbursement Schedule Table -->
    <div class="card border shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">{{ __('hr.payroll_disbursement_schedule') }}</h2>
            <span class="badge bg-secondary-subtle text-secondary">{{ $run->items->count() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">{{ __('hr.payroll_employee') }}</th>
                        <th class="text-end">{{ __('hr.payroll_net') }}</th>
                        <th class="text-end">{{ __('hr.payroll_simple_original_plan') }} ({{ $currency }})</th>
                        <th class="text-end">{{ __('hr.payroll_simple_paid') }}</th>
                        <th class="text-end">{{ __('hr.payroll_simple_balance') }}</th>
                        <th>{{ __('hr.payroll_status') }}</th>
                        <th class="text-end pe-3">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($run->items as $item)
                        @php
                            $paidSoFar = \App\Support\PayrollMoney::sum($item->payments->pluck('amount')->all());
                            $outstandingNet = \App\Support\PayrollMoney::subtract((string) $item->net_salary, $paidSoFar, allowNegative: true);
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $item->employee->name }}</div>
                                <div class="small text-body-secondary">{{ $item->employee->job_title ?? $item->employee->display_role }} · {{ $item->branch?->name ?? __('hr.no_branch') }}</div>
                            </td>
                            <td class="text-end fw-semibold">{{ \App\Support\PayrollMoney::format($item->net_salary) }}</td>
                            <td class="text-end fw-semibold text-primary">{{ \App\Support\PayrollMoney::format($item->planned_payment_amount ?? $item->net_salary) }}</td>
                            <td class="text-end text-success">{{ \App\Support\PayrollMoney::format($paidSoFar) }}</td>
                            <td class="text-end fw-bold {{ \App\Support\PayrollMoney::compareAmounts($outstandingNet, '0.00') > 0 ? 'text-danger' : 'text-body-secondary' }}">
                                {{ \App\Support\PayrollMoney::format($outstandingNet) }}
                            </td>
                            <td>
                                <span class="badge {{ $item->status === 'paid' ? 'bg-success-subtle text-success' : ($item->status === 'partially_paid' ? 'bg-info-subtle text-info-emphasis' : 'bg-secondary-subtle text-secondary') }}">
                                    {{ __('hr.payroll_status_'.$item->status) }}
                                </span>
                            </td>
                            <td class="text-end pe-3">
                                @if($canViewPayslips && $item->status !== 'blocked')
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.hr.payroll.payslips.show', $item) }}">{{ __('hr.payroll_view_payslip') }}</a>
                                    <a class="btn btn-sm btn-outline-dark" target="_blank" href="{{ route('tenant.hr.payroll.payslips.show', [$item, 'format' => 'pdf']) }}">
                                        <i class="bi bi-file-earmark-pdf"></i> PDF
                                    </a>
                                @endif
                            </td>
                        </tr>
                        <tr class="table-light">
                            <td colspan="7" class="px-3 py-2">
                                @if($canPay && in_array($run->status, [\App\Models\PayrollRun::APPROVED, \App\Models\PayrollRun::PARTIALLY_PAID], true) && $item->status !== 'paid' && \App\Support\PayrollMoney::compareAmounts($outstandingNet, '0.00') > 0)
                                    <details class="my-2"><summary class="text-primary fw-semibold py-2" style="cursor: pointer">{{ __('hr.payroll_simple_pay_balance') }}</summary>
                                    @include('tenant.hr.payroll.partials.payment-form')
                                    </details>
                                @endif
                                <details class="my-2">
                                    <summary class="text-primary fw-semibold py-2" style="cursor: pointer">{{ __('hr.payroll_simple_details') }}</summary>
                                    <dl class="row mb-0">
                                        <dt class="col-sm-4">{{ __('hr.payroll_gross') }}</dt><dd class="col-sm-8">{{ \App\Support\PayrollMoney::format($item->gross_salary) }}</dd>
                                        <dt class="col-sm-4">{{ __('hr.payroll_deductions') }}</dt><dd class="col-sm-8">{{ \App\Support\PayrollMoney::format($item->total_deductions) }}</dd>
                                    </dl>
                                </details>
                                @include('tenant.hr.payroll.partials.payment-history')
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-5">{{ __('hr.payroll_no_eligible_employees') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Accounting Journals & Approval Audit History -->
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-3">
                    <h2 class="h6 fw-bold mb-0">{{ __('hr.payroll_accounting_entries') }}</h2>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($accountingEntries as $entry)
                        <div class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <a href="{{ route('tenant.accounting.journals.show', $entry) }}" class="fw-semibold text-decoration-none">{{ $entry->entry_number }}</a>
                                <div class="small text-body-secondary">{{ $entry->entry_date->format('Y-m-d') }} · {{ $entry->description }}</div>
                            </div>
                            <span class="badge bg-secondary-subtle text-secondary">{{ $entry->status }}</span>
                        </div>
                    @empty
                        <div class="list-group-item text-body-secondary small py-3">—</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-3">
                    <h2 class="h6 fw-bold mb-0">{{ __('hr.payroll_approval_history') }}</h2>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($run->approvals as $approval)
                        <div class="list-group-item px-3 py-2">
                            <div class="fw-semibold small">{{ __('hr.payroll_'.$approval->action) }} · {{ $approval->actor->name }}</div>
                            <div class="small text-body-secondary">{{ $approval->acted_at->format('Y-m-d H:i') }}@if($approval->comments) · {{ $approval->comments }}@endif</div>
                        </div>
                    @empty
                        <div class="list-group-item text-body-secondary small py-3">—</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
