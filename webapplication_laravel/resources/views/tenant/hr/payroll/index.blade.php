@extends('layouts.business')

@section('title', __(($isSummaryReport ?? false) ? 'hr.payroll_report' : 'hr.payroll_dashboard'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('hr.close_alert') }}"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="alert alert-info" role="status">{{ __('hr.payroll_calculation_scope_notice') }}</div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="text-primary"><i class="bi bi-wallet2 me-1"></i>{{ __('hr.module') }}</span>
                <span class="badge bg-primary-subtle text-primary">{{ __('hr.enterprise_only') }}</span>
            </div>
            <h1 class="h3 fw-bold mb-1">{{ __(($isSummaryReport ?? false) ? 'hr.payroll_report' : 'hr.payroll_dashboard') }}</h1>
            <p class="text-body-secondary mb-0">{{ __('hr.payroll_description') }}</p>
        </div>
        @if($canCreate)
            <a href="{{ route('tenant.hr.payroll.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('hr.payroll_create_run') }}
            </a>
        @endif
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            [__('hr.payroll_total_gross'), $summary->gross, 'bi-cash-stack', 'primary'],
            [__('hr.payroll_total_net'), $summary->net, 'bi-wallet2', 'success'],
            [__('hr.payroll_total_deductions'), $summary->deductions, 'bi-dash-circle', 'warning'],
            [__('hr.payroll_total_employees'), number_format((int) $summary->employees), 'bi-people', 'info'],
            [__('hr.payroll_pending_approvals'), number_format($pendingApprovals), 'bi-hourglass-split', 'danger'],
        ] as [$label, $value, $icon, $color])
            <div class="col-12 col-sm-6 col-xl">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="rounded-circle bg-{{ $color }}-subtle text-{{ $color }} p-3"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="small text-body-secondary">{{ $label }}</div>
                            <div class="fw-bold fs-5">{{ $icon === 'bi-people' || $icon === 'bi-hourglass-split' ? $value : \App\Support\PayrollMoney::format($value) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border shadow-sm rounded-4 overflow-hidden">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route(($isSummaryReport ?? false) ? 'tenant.hr.payroll.summary' : 'tenant.hr.payroll.index') }}" class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="payroll-year">{{ __('hr.payroll_filter_year') }}</label>
                    <input id="payroll-year" type="number" name="year" min="2000" max="2100" class="form-control" value="{{ $filters['year'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small" for="payroll-month">{{ __('hr.payroll_filter_month') }}</label>
                    <select id="payroll-month" name="month" class="form-select">
                        <option value="">{{ __('hr.payroll_all_months') }}</option>
                        @for($month = 1; $month <= 12; $month++)
                            <option value="{{ $month }}" @selected((int) ($filters['month'] ?? 0) === $month)>{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small" for="payroll-branch">{{ __('messages.branch') }}</label>
                    <select id="payroll-branch" name="branch_id" class="form-select">
                        <option value="">{{ __('hr.all_branches') }}</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small" for="payroll-status">{{ __('hr.payroll_status') }}</label>
                    <select id="payroll-status" name="status" class="form-select">
                        <option value="">{{ __('hr.payroll_all_statuses') }}</option>
                        @foreach(['draft', 'calculated', 'pending_approval', 'approved', 'partially_paid', 'paid', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('hr.payroll_status_'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">{{ __('hr.apply') }}</button>
                    <a class="btn btn-outline-secondary" href="{{ route(($isSummaryReport ?? false) ? 'tenant.hr.payroll.summary' : 'tenant.hr.payroll.index') }}">{{ __('hr.reset') }}</a>
                </div>
            </form>
        </div>
        <div class="px-3 py-2 small text-body-secondary">{{ __('hr.payroll_history') }}</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-3">{{ __('hr.payroll_run_number') }}</th>
                        <th>{{ __('hr.payroll_period') }}</th>
                        <th>{{ __('messages.branch') }}</th>
                        <th class="text-end">{{ __('hr.payroll_total_employees') }}</th>
                        <th class="text-end">{{ __('hr.payroll_gross') }}</th>
                        <th class="text-end">{{ __('hr.payroll_net') }}</th>
                        <th>{{ __('hr.payroll_status') }}</th>
                        <th class="text-end px-3">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($runs as $run)
                        <tr>
                            <td class="px-3 fw-semibold">{{ $run->run_number }}</td>
                            <td>{{ str_pad($run->period->month, 2, '0', STR_PAD_LEFT) }}/{{ $run->period->year }}</td>
                            <td>{{ $run->branch?->name ?? __('hr.payroll_all_branches') }}</td>
                            <td class="text-end">
                                @if($run->status === \App\Models\PayrollRun::DRAFT)
                                    <span class="text-body-secondary" title="{{ __('hr.payroll_not_calculated') }}">—</span>
                                @else
                                    {{ number_format($run->employee_count) }}
                                @endif
                            </td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($run->total_gross) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Support\PayrollMoney::format($run->total_net) }}</td>
                            <td><span class="badge bg-secondary-subtle text-secondary">{{ __('hr.payroll_status_'.$run->status) }}</span></td>
                            <td class="text-end px-3">
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.hr.payroll.show', $run) }}">{{ __('messages.view') }}</a>
                                    @if($canCalculate && in_array($run->status, [\App\Models\PayrollRun::DRAFT, \App\Models\PayrollRun::CALCULATED], true))
                                         <form method="POST" action="{{ route('tenant.hr.payroll.calculate', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_calculate') }}')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-calculator me-1"></i>{{ __('hr.payroll_calculate') }}</button>
                                        </form>
                                    @endif
                                    @if($canDelete)
                                        <form method="POST" action="{{ route('tenant.hr.payroll.destroy', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_delete') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>{{ __('hr.payroll_delete') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-body-secondary py-5">{{ __('hr.payroll_no_runs') }}</td></tr>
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
