@extends('layouts.business')

@section('title', __('hr.payroll_payslip'))

@section('content')
@php
    $paid = \App\Support\PayrollMoney::sum($item->payments->pluck('amount')->all());
    $outstanding = \App\Support\PayrollMoney::subtract($item->net_salary, $paid);
@endphp
<div class="container-fluid py-3 py-md-4 px-3 px-md-4">
    <div class="alert alert-info d-print-none" role="status">{{ __('hr.payroll_calculation_scope_notice') }}</div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
        <a href="{{ route('tenant.hr.payroll.show', $item->run) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>{{ __('messages.back') }}
        </a>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tenant.hr.payroll.payslips.show', [$item, 'format' => 'pdf']) }}" target="_blank" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-pdf me-1"></i>{{ __('hr.payroll_open_pdf') }}
            </a>
            <a href="{{ route('tenant.hr.payroll.payslips.show', [$item, 'format' => 'pdf', 'download' => 1]) }}" class="btn btn-primary">
                <i class="bi bi-download me-1"></i>{{ __('hr.payroll_download_pdf') }}
            </a>
        </div>
    </div>

    <article class="card border shadow-sm rounded-4 w-100">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-4 mb-4">
                <div>
                    <div class="small text-primary fw-semibold mb-1">{{ __('hr.module') }}</div>
                    <h1 class="h3 fw-bold mb-1">{{ __('hr.payroll_payslip') }}</h1>
                    <div class="text-body-secondary">
                        {{ $business?->name ?? config('app.name') }} · {{ $item->run->run_number }}
                    </div>
                </div>
                <div class="text-md-end">
                    <div class="fw-semibold fs-6">{{ $item->run->period->start_date->format('Y-m-d') }} – {{ $item->run->period->end_date->format('Y-m-d') }}</div>
                    <div class="small text-body-secondary">{{ __('hr.payroll_period_dates') }}</div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                        <div class="small text-body-secondary">{{ __('hr.payroll_employee') }}</div>
                        <div class="fw-semibold mt-1">{{ $item->employee->name }}</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                        <div class="small text-body-secondary">{{ __('hr.payroll_job_title') }}</div>
                        <div class="fw-semibold mt-1">{{ $item->employee->job_title ?? $item->employee->display_role }}</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                        <div class="small text-body-secondary">{{ __('messages.branch') }}</div>
                        <div class="fw-semibold mt-1">{{ $item->branch?->name ?? __('hr.no_branch') }}</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="p-3 rounded-3 border bg-body-tertiary h-100">
                        <div class="small text-body-secondary">{{ __('hr.payroll_status') }}</div>
                        <div class="fw-semibold mt-1">{{ __('hr.payroll_status_'.$item->status) }}</div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle w-100 mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('hr.payroll_components') }}</th>
                            <th>{{ __('hr.payroll_component_type') }}</th>
                            <th class="text-end">{{ __('hr.payroll_total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($item->components as $component)
                            <tr>
                                <td>{{ $component->name }}</td>
                                <td>{{ __('hr.payroll_component_'.$component->type) }}</td>
                                <td class="text-end">{{ \App\Support\PayrollMoney::format($component->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr><th colspan="2">{{ __('hr.payroll_basic_salary') }}</th><th class="text-end">{{ \App\Support\PayrollMoney::format($item->basic_salary) }}</th></tr>
                        <tr><th colspan="2">{{ __('hr.payroll_allowances') }}</th><th class="text-end">{{ \App\Support\PayrollMoney::format($item->total_allowances) }}</th></tr>
                        <tr><th colspan="2">{{ __('hr.payroll_gross') }}</th><th class="text-end">{{ \App\Support\PayrollMoney::format($item->gross_salary) }}</th></tr>
                        <tr><th colspan="2">{{ __('hr.payroll_deductions') }}</th><th class="text-end">−{{ \App\Support\PayrollMoney::format($item->total_deductions) }}</th></tr>
                        <tr class="table-success"><th colspan="2" class="fs-5">{{ __('hr.payroll_net') }}</th><th class="text-end fs-5">{{ \App\Support\PayrollMoney::format($item->net_salary) }}</th></tr>
                        <tr><th colspan="2">{{ __('hr.payroll_employer_contributions') }}</th><th class="text-end">{{ \App\Support\PayrollMoney::format($item->employer_contributions) }}</th></tr>
                    </tfoot>
                </table>
            </div>

            <div class="border-top pt-3 mt-4">
                <h2 class="h6 fw-bold">{{ __('hr.payroll_payment_summary') }}</h2>
                <div class="d-flex justify-content-between small">
                    <span>{{ __('hr.payroll_paid_amount') }}</span>
                    <span>{{ \App\Support\PayrollMoney::format($paid) }}</span>
                </div>
                <div class="d-flex justify-content-between fw-semibold mt-2">
                    <span>{{ __('hr.payroll_outstanding') }}</span>
                    <span>{{ \App\Support\PayrollMoney::format($outstanding) }}</span>
                </div>
            </div>
        </div>
    </article>
</div>
@endsection
