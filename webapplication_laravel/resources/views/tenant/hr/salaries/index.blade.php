@extends('layouts.business')

@section('title', __('hr.salaries'))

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
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="text-primary"><i class="bi bi-cash-stack me-1"></i>{{ __('hr.module') }}</span>
                <span class="badge bg-primary-subtle text-primary">{{ __('hr.enterprise_only') }}</span>
            </div>
            <h1 class="h3 fw-bold mb-1">{{ __('hr.salary_directory') }}</h1>
            <p class="text-body-secondary mb-0">{{ __('hr.salary_description') }}</p>
        </div>
        @if($canManage)
            <a href="{{ route('tenant.hr.salaries.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('hr.add_salary') }}
            </a>
        @endif
    </div>

    <div class="card border shadow-sm rounded-4 overflow-hidden">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('tenant.hr.salaries.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="salary-search" class="form-label small">{{ __('hr.search') }}</label>
                    <input id="salary-search" type="search" name="search" maxlength="150" class="form-control"
                           value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('hr.search') }}">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="salary-branch" class="form-label small">{{ __('messages.branch') }}</label>
                    <select id="salary-branch" name="branch_id" class="form-select">
                        <option value="">{{ __('hr.all_branches') }}</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="salary-status" class="form-label small">{{ __('hr.salary_status') }}</label>
                    <select id="salary-status" name="status" class="form-select">
                        <option value="">{{ __('hr.all_salary_statuses') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('messages.active_status') }}</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('messages.inactive_status') }}</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="salary-frequency" class="form-label small">{{ __('hr.payment_frequency') }}</label>
                    <select id="salary-frequency" name="payment_frequency" class="form-select">
                        <option value="">{{ __('hr.all_frequencies') }}</option>
                        @foreach(['monthly', 'weekly', 'daily'] as $frequency)
                            <option value="{{ $frequency }}" @selected(($filters['payment_frequency'] ?? '') === $frequency)>{{ __('hr.frequency_'.$frequency) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('hr.apply') }}</button>
                    <a href="{{ route('tenant.hr.salaries.index') }}" class="btn btn-outline-secondary">{{ __('hr.reset') }}</a>
                </div>
            </form>
            @if($errors->any())
                <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $errors->first() }}</div>
            @endif
        </div>
        <div class="px-3 py-2 small text-body-secondary">{{ __('hr.salary_directory_count', ['count' => $salaries->total()]) }}</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-3">{{ __('hr.salary_employee') }}</th>
                        <th>{{ __('messages.branch') }}</th>
                        <th class="text-end">{{ __('hr.basic_salary') }}</th>
                        <th class="text-end">{{ __('hr.allowances_total') }}</th>
                        <th class="text-end">{{ __('hr.gross_salary') }}</th>
                        <th class="text-end">{{ __('hr.salary_deductions') }}</th>
                        <th class="text-end">{{ __('hr.net_salary') }}</th>
                        <th>{{ __('hr.payment_frequency') }}</th>
                        <th>{{ __('hr.salary_status') }}</th>
                        <th>{{ __('hr.effective_from') }}</th>
                        <th class="text-end px-3">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salaries as $salary)
                        <tr>
                            <td class="px-3">
                                <div class="fw-semibold">{{ $salary->employee->name }}</div>
                                <div class="small text-body-secondary">{{ $salary->employee->display_role }}</div>
                            </td>
                            <td>{{ $salary->employee->branch?->name ?? __('hr.no_branch') }}</td>
                            <td class="text-end">{{ \App\Models\EmployeeSalary::formatAmount($salary->basic_salary) }}</td>
                            <td class="text-end">{{ \App\Models\EmployeeSalary::formatAmount($salary->allowance_total) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Models\EmployeeSalary::formatAmount($salary->gross_salary) }}</td>
                            <td class="text-end">{{ \App\Models\EmployeeSalary::formatAmount($salary->salary_deductions_total) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Models\EmployeeSalary::formatAmount($salary->net_salary) }}</td>
                            <td>{{ __('hr.frequency_'.$salary->payment_frequency) }}</td>
                            <td>
                                <span class="badge {{ $salary->status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ $salary->status === 'active' ? __('messages.active_status') : __('messages.inactive_status') }}
                                </span>
                            </td>
                            <td>{{ $salary->effective_from->format('Y-m-d') }}</td>
                            <td class="text-end px-3">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tenant.hr.salaries.show', $salary) }}" class="btn btn-sm btn-outline-primary" title="{{ __('hr.salary_details') }}" aria-label="{{ __('hr.salary_details') }}: {{ $salary->employee->name }}">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($canManage && $salary->status === 'active')
                                        <a href="{{ route('tenant.hr.salaries.edit', $salary) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('hr.change_salary') }}" aria-label="{{ __('hr.change_salary') }}: {{ $salary->employee->name }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    @endif
                                    @if($canViewHistory)
                                        <a href="{{ route('tenant.hr.salaries.history', $salary->employee) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('hr.salary_history') }}" aria-label="{{ __('hr.salary_history') }}: {{ $salary->employee->name }}">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <i class="bi bi-cash-stack fs-1 text-body-secondary"></i>
                                <p class="fw-semibold mt-2 mb-1">{{ __('hr.salary_empty') }}</p>
                                <p class="text-body-secondary mb-0">{{ __('hr.salary_empty_hint') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($salaries->hasPages())
            <div class="card-body border-top">{{ $salaries->links() }}</div>
        @endif
    </div>
</div>
@endsection
