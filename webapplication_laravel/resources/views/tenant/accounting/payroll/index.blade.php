@extends('layouts.business')
@section('title', __('hr.payroll_finance_title'))

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<div class="container-fluid py-3 py-md-4">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="small text-primary fw-semibold mb-1">
                <i class="bi bi-bank me-1"></i>{{ __('accounting.module') }}
            </div>
            <h1 class="h3 fw-bold mb-1">{{ __('hr.payroll_finance_title') }}</h1>
            <p class="text-body-secondary small mb-0">{{ __('hr.payroll_finance_subtitle') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
        @if($canDownloadPayslips)
            <a href="{{ route('tenant.accounting.payroll.download-zip', $filters) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-file-earmark-zip me-1"></i>{{ __('hr.payroll_download_zip') }}
            </a>
        @endif
        <a href="{{ route('tenant.hr.payroll.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-people me-1"></i>{{ __('hr.payroll_dashboard') }} (HR)
        </a>
        </div>
    </div>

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

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_pending_approvals') }}</div>
                    <div class="h4 fw-bold {{ $pendingApprovalCount > 0 ? 'text-warning' : '' }} mb-0 mt-1">
                        {{ $pendingApprovalCount }}
                    </div>
                    <div class="small text-body-secondary mt-1">
                        {{ \App\Support\PayrollMoney::format($pendingApprovalGross) }} {{ $currency }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_ready_for_disbursement') }}</div>
                    <div class="h4 fw-bold text-primary mb-0 mt-1">
                        {{ $readyToPayCount }}
                    </div>
                    <div class="small text-body-secondary mt-1">{{ __('hr.payroll_runs_awaiting_payout') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_outstanding_net_payable') }}</div>
                    <div class="h4 fw-bold text-danger mb-0 mt-1">
                        {{ \App\Support\PayrollMoney::format($outstandingPayable) }}
                        <small class="fs-6 fw-normal text-body-secondary">{{ $currency }}</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.payroll_total_disbursed') }}</div>
                    <div class="h4 fw-bold text-success mb-0 mt-1">
                        {{ \App\Support\PayrollMoney::format($totalDisbursed) }}
                        <small class="fs-6 fw-normal text-body-secondary">{{ $currency }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border shadow-sm rounded-3 mb-4">
        <div class="card-body py-2 px-3">
            <form method="GET" action="{{ route('tenant.accounting.payroll.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.payroll_year') }}</label>
                    <input type="number" name="year" min="2000" max="2100" value="{{ $filters['year'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ now()->year }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.payroll_month') }}</label>
                    <select name="month" class="form-select form-select-sm">
                        <option value="">{{ __('hr.payroll_all_months') }}</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected((int) ($filters['month'] ?? 0) === $m)>{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('messages.branch') }}</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">{{ __('hr.payroll_all_branches') }}</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) ($filters['branch_id'] ?? 0) === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.payroll_status') }}</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('hr.all_statuses') }}</option>
                        @foreach([
                            \App\Models\PayrollRun::PENDING_APPROVAL,
                            \App\Models\PayrollRun::APPROVED,
                            \App\Models\PayrollRun::PARTIALLY_PAID,
                            \App\Models\PayrollRun::PAID,
                            \App\Models\PayrollRun::CALCULATED,
                        ] as $st)
                            <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ __('hr.payroll_status_'.$st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary btn-sm flex-grow-1" type="submit">
                        <i class="bi bi-funnel me-1"></i>{{ __('hr.apply') }}
                    </button>
                    @if(!empty($filters['year']) || !empty($filters['month']) || !empty($filters['branch_id']) || !empty($filters['status']))
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('tenant.accounting.payroll.index') }}">{{ __('hr.reset') }}</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Payroll Approvals & Disbursement Queue -->
    <div class="card border shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-white py-3 px-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">{{ __('hr.payroll_finance_queue') }}</h2>
            <span class="badge bg-secondary-subtle text-secondary">{{ $runs->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">{{ __('hr.payroll_run_number') }}</th>
                        <th>{{ __('hr.payroll_period') }}</th>
                        <th>{{ __('messages.branch') }}</th>
                        <th class="text-end">{{ __('hr.payroll_total_employees') }}</th>
                        <th class="text-end">{{ __('hr.payroll_gross') }}</th>
                        <th class="text-end">{{ __('hr.payroll_net') }}</th>
                        <th class="text-end">{{ __('hr.payroll_total_disbursed') }}</th>
                        <th class="text-end">{{ __('hr.payroll_outstanding_net_payable') }}</th>
                        <th>{{ __('hr.payroll_status') }}</th>
                        <th class="text-end pe-3">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($runs as $run)
                        @php
                            $paidAmount = \App\Support\PayrollMoney::sum(
                                $run->items->flatMap(fn ($i) => $i->payments)->pluck('amount')->map(fn ($a) => (string) $a)->all()
                            );
                            $remainingAmount = \App\Support\PayrollMoney::subtract((string) $run->total_net, $paidAmount, allowNegative: true);
                        @endphp
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $run->run_number }}</td>
                            <td>{{ str_pad($run->period->month, 2, '0', STR_PAD_LEFT) }}/{{ $run->period->year }}</td>
                            <td>{{ $run->branch?->name ?? __('hr.payroll_all_branches') }}</td>
                            <td class="text-end">{{ number_format($run->employee_count) }}</td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($run->total_gross) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Support\PayrollMoney::format($run->total_net) }}</td>
                            <td class="text-end text-success">{{ \App\Support\PayrollMoney::format($paidAmount) }}</td>
                            <td class="text-end fw-bold {{ \App\Support\PayrollMoney::compareAmounts($remainingAmount, '0.00') > 0 ? 'text-danger' : 'text-body-secondary' }}">
                                {{ \App\Support\PayrollMoney::format($remainingAmount) }}
                            </td>
                            <td>
                                @php
                                    $badgeClass = match ($run->status) {
                                        \App\Models\PayrollRun::PENDING_APPROVAL => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                        \App\Models\PayrollRun::APPROVED => 'bg-primary-subtle text-primary',
                                        \App\Models\PayrollRun::PARTIALLY_PAID => 'bg-info-subtle text-info-emphasis',
                                        \App\Models\PayrollRun::PAID => 'bg-success-subtle text-success',
                                        default => 'bg-secondary-subtle text-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ __('hr.payroll_status_'.$run->status) }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('tenant.accounting.payroll.show', $run) }}" class="btn btn-sm {{ $run->status === \App\Models\PayrollRun::PENDING_APPROVAL ? 'btn-warning' : (in_array($run->status, [\App\Models\PayrollRun::APPROVED, \App\Models\PayrollRun::PARTIALLY_PAID], true) ? 'btn-primary' : 'btn-outline-secondary') }}">
                                    @if($run->status === \App\Models\PayrollRun::PENDING_APPROVAL)
                                        <i class="bi bi-check2-circle me-1"></i>{{ __('hr.payroll_review_approve') }}
                                    @elseif(in_array($run->status, [\App\Models\PayrollRun::APPROVED, \App\Models\PayrollRun::PARTIALLY_PAID], true))
                                        <i class="bi bi-cash-coin me-1"></i>{{ __('hr.payroll_disburse_salaries') }}
                                    @else
                                        {{ __('messages.view') }}
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-body-secondary py-5">{{ __('hr.payroll_no_runs') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($runs->hasPages())
            <div class="card-footer bg-white">{{ $runs->links() }}</div>
        @endif
    </div>
</div>
@endsection
