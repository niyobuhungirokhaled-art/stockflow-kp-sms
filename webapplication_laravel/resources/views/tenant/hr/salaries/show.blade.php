@extends('layouts.business')

@section('title', __('hr.salary_details'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('hr.close_alert') }}"></button>
        </div>
    @endif
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('tenant.hr.salaries.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>{{ __('hr.salary_directory') }}</a>
            <h1 class="h3 fw-bold mt-2 mb-1">{{ __('hr.salary_details') }}</h1>
            <p class="text-body-secondary mb-0">{{ $salary->employee->name }} · {{ $salary->employee->display_role }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($canViewHistory)
                <a href="{{ route('tenant.hr.salaries.history', $salary->employee) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i>{{ __('hr.salary_history') }}
                </a>
            @endif
            @if($canManage && $salary->status === 'active')
                <a href="{{ route('tenant.hr.salaries.edit', $salary) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square me-1"></i>{{ __('hr.change_salary') }}
                </a>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <h2 class="h5 fw-bold mb-4">{{ __('hr.salary_breakdown') }}</h2>
                    <div class="d-flex justify-content-between border-bottom py-3"><span>{{ __('hr.basic_salary') }}</span><strong>{{ \App\Models\EmployeeSalary::formatAmount($salary->basic_salary) }}</strong></div>
                    <div class="d-flex justify-content-between border-bottom py-3"><span>{{ __('hr.house_allowance') }}</span><strong>{{ \App\Models\EmployeeSalary::formatAmount($salary->house_allowance) }}</strong></div>
                    <div class="d-flex justify-content-between border-bottom py-3"><span>{{ __('hr.transport_allowance') }}</span><strong>{{ \App\Models\EmployeeSalary::formatAmount($salary->transport_allowance) }}</strong></div>
                    <div class="d-flex justify-content-between border-bottom py-3"><span>{{ __('hr.other_allowance') }}</span><strong>{{ \App\Models\EmployeeSalary::formatAmount($salary->other_allowance) }}</strong></div>
                    @foreach($salary->salaryItems->where('type_kind', 'addition') as $item)
                        <div class="d-flex justify-content-between border-bottom py-3">
                            <span>{{ $item->type_name }} <span class="badge text-bg-success">{{ __('hr.salary_type_addition') }}</span></span>
                            <strong>{{ \App\Models\EmployeeSalary::formatAmount($item->amount) }}</strong>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between align-items-center pt-4">
                        <span class="fw-bold">{{ __('hr.gross_salary') }}</span><strong class="fs-3 text-primary">{{ \App\Models\EmployeeSalary::formatAmount($salary->gross_salary) }}</strong>
                    </div>
                    @foreach($salary->salaryItems->where('type_kind', 'deduction') as $item)
                        <div class="d-flex justify-content-between border-bottom py-3">
                            <span>{{ $item->type_name }} <span class="badge text-bg-warning">{{ __('hr.salary_type_deduction') }}</span></span>
                            <strong>{{ \App\Models\EmployeeSalary::formatAmount($item->amount) }}</strong>
                        </div>
                    @endforeach
                    <div class="d-flex justify-content-between border-top mt-2 pt-3">
                        <span>{{ __('hr.salary_deductions') }}</span><strong>{{ \App\Models\EmployeeSalary::formatAmount($salary->salary_deductions_total) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-3">
                        <span class="fw-bold">{{ __('hr.net_salary') }}</span><strong class="fs-3 text-success">{{ \App\Models\EmployeeSalary::formatAmount($salary->net_salary) }}</strong>
                    </div>
                    <p class="small text-body-secondary mt-2 mb-0">{{ __('hr.gross_salary_formula') }}</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-body p-3 p-md-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('hr.salary_employee') }}</h2>
                    <div class="fw-semibold">{{ $salary->employee->name }}</div>
                    <div class="text-body-secondary">{{ $salary->employee->display_role }}</div>
                    <div class="text-body-secondary mt-1">{{ $salary->employee->email }}</div>
                    <div class="small text-body-secondary mt-1">{{ $salary->employee->branch?->name ?? __('hr.no_branch') }}</div>
                    <hr>
                    <dl class="row mb-0">
                        <dt class="col-6">{{ __('hr.payment_frequency') }}</dt>
                        <dd class="col-6 text-end">{{ __('hr.frequency_'.$salary->payment_frequency) }}</dd>
                        <dt class="col-6">{{ __('hr.effective_from') }}</dt>
                        <dd class="col-6 text-end">{{ $salary->effective_from->format('Y-m-d') }}</dd>
                        <dt class="col-6">{{ __('hr.effective_to') }}</dt>
                        <dd class="col-6 text-end">{{ $salary->effective_to?->format('Y-m-d') ?? __('hr.no_end_date') }}</dd>
                        <dt class="col-6">{{ __('hr.salary_status') }}</dt>
                        <dd class="col-6 text-end">{{ $salary->status === 'active' ? __('messages.active_status') : __('messages.inactive_status') }}</dd>
                        <dt class="col-6">{{ __('hr.created_by') }}</dt>
                        <dd class="col-6 text-end">{{ $salary->creator?->name ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
