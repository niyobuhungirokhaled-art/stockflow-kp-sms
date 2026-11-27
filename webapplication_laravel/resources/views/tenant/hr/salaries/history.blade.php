@extends('layouts.business')

@section('title', __('hr.salary_history'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('tenant.hr.salaries.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>{{ __('hr.salary_directory') }}</a>
            <h1 class="h3 fw-bold mt-2 mb-1">{{ __('hr.salary_history') }}</h1>
            <p class="text-body-secondary mb-0">{{ $employee->name }} · {{ $employee->display_role }}</p>
        </div>
    </div>
    <div class="card border shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-3">{{ __('hr.effective_from') }}</th>
                        <th>{{ __('hr.effective_to') }}</th>
                        <th>{{ __('hr.basic_salary') }}</th>
                        <th>{{ __('hr.allowances_total') }}</th>
                        <th>{{ __('hr.gross_salary') }}</th>
                        <th>{{ __('hr.salary_deductions') }}</th>
                        <th>{{ __('hr.net_salary') }}</th>
                        <th>{{ __('hr.payment_frequency') }}</th>
                        <th>{{ __('hr.salary_status') }}</th>
                        <th>{{ __('hr.created_by') }}</th>
                        <th class="text-end px-3">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salaries as $salary)
                        <tr>
                            <td class="px-3">{{ $salary->effective_from->format('Y-m-d') }}</td>
                            <td>{{ $salary->effective_to?->format('Y-m-d') ?? __('hr.no_end_date') }}</td>
                            <td>{{ $salary->basic_salary }}</td>
                            <td>{{ $salary->allowance_total }}</td>
                            <td class="fw-semibold">{{ $salary->gross_salary }}</td>
                            <td>{{ $salary->salary_deductions_total }}</td>
                            <td class="fw-semibold">{{ $salary->net_salary }}</td>
                            <td>{{ __('hr.frequency_'.$salary->payment_frequency) }}</td>
                            <td>{{ $salary->status === 'active' ? __('messages.active_status') : __('messages.inactive_status') }}</td>
                            <td>{{ $salary->creator?->name ?? '—' }}</td>
                            <td class="text-end px-3">
                                <a href="{{ route('tenant.hr.salaries.show', $salary) }}" class="btn btn-sm btn-outline-primary" aria-label="{{ __('hr.salary_details') }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center py-5">{{ __('hr.salary_no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($salaries->hasPages())<div class="card-body border-top">{{ $salaries->links() }}</div>@endif
    </div>
</div>
@endsection
