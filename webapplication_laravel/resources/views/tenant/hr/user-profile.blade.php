@extends('layouts.business')
@section('title', $member->name . ' · ' . __('hr.user_profile'))
@section('content')
@php($money = fn ($value) => \App\Models\EmployeeSalary::formatAmount($value))
<div class="container-fluid py-3 py-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('tenant.hr.users.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i>{{ __('hr.users') }}</a>
            <h1 class="h3 fw-bold mt-2 mb-1">{{ $member->name }}</h1>
            <p class="text-body-secondary mb-0">{{ __('hr.user_profile') }} · {{ $member->display_role }}</p>
        </div>
        @if($member->isStaff())<a href="{{ route('tenant.staff.edit', $member) }}" class="btn btn-outline-primary"><i class="bi bi-pencil-square me-1"></i>{{ __('hr.edit_user') }}</a>@endif
    </div>
    <div class="card shadow-sm rounded-4 mb-4"><div class="card-body">
        <h2 class="h5 mb-3">{{ __('hr.personal_information') }}</h2>
        <dl class="row mb-0">
            @foreach([
                __('hr.profile_email') => $member->email,
                __('hr.profile_phone') => $member->phone,
                __('messages.role') => $member->display_role,
                __('hr.profile_job_title') => $member->job_title,
                __('messages.branch') => $member->branch?->name ?? __('hr.no_branch'),
                __('messages.status') => $member->status === 'active' ? __('messages.active_status') : __('messages.inactive_status'),
                __('hr.profile_joining_date') => $member->joining_date?->format('d/m/Y'),
                __('hr.profile_termination_date') => $member->termination_date?->format('d/m/Y'),
                __('hr.profile_created_at') => $member->created_at?->format('d/m/Y'),
            ] as $label => $value)
                <dt class="col-sm-4 col-lg-2 small text-body-secondary mb-1">{{ $label }}</dt><dd class="col-sm-8 col-lg-4 text-break">{{ $value ?: '—' }}</dd>
            @endforeach
        </dl>
    </div></div>
    @if($canViewSales)
        <section id="sales-contribution" class="card shadow-sm rounded-4 mb-4"><div class="card-body">
            <h2 class="h5 mb-1">{{ __('hr.profile_sales_contribution') }}</h2>
            @if($canOpenSales)
                <a class="btn btn-outline-primary my-2" href="{{ route('tenant.sales.index', array_filter([
                    'created_by' => $member->id, 'branch_id' => '',
                    'date_range' => !empty($salesFilters['sales_from']) || !empty($salesFilters['sales_to']) ? 'custom' : null,
                    'start_date' => $salesFilters['sales_from'] ?? null, 'end_date' => $salesFilters['sales_to'] ?? null,
                ], fn ($value) => $value !== null)) }}"><i class="bi bi-box-arrow-up-right me-1"></i>{{ __('hr.profile_view_all_sales') }}</a>
            @endif
            <p class="small text-body-secondary">{{ __('hr.profile_sales_hint') }}</p>
            <form method="GET" action="{{ route('tenant.hr.users.show', $member) }}#sales-contribution" class="row g-2 align-items-end mb-4">
                <div class="col-12 col-sm-4 col-lg-3"><label for="sales-from" class="form-label small">{{ __('hr.profile_sales_from') }}</label><input type="date" id="sales-from" name="sales_from" class="form-control" value="{{ $salesFilters['sales_from'] ?? '' }}"></div>
                <div class="col-12 col-sm-4 col-lg-3"><label for="sales-to" class="form-label small">{{ __('hr.profile_sales_to') }}</label><input type="date" id="sales-to" name="sales_to" class="form-control" value="{{ $salesFilters['sales_to'] ?? '' }}"></div>
                <div class="col-12 col-sm-4 col-lg-6 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">{{ __('hr.apply') }}</button><a class="btn btn-outline-secondary" href="{{ route('tenant.hr.users.show', $member) }}#sales-contribution">{{ __('hr.reset') }}</a></div>
            </form>
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg"><div class="small text-body-secondary">{{ __('hr.profile_sales_count') }}</div><div class="h5 fw-bold">{{ number_format($salesSummary->transactions) }}</div></div>
                @foreach(['total' => 'profile_sales_total', 'paid' => 'profile_sales_paid', 'due' => 'profile_sales_due'] as $field => $label)
                    <div class="col-6 col-lg"><div class="small text-body-secondary">{{ __('hr.'.$label) }}</div><div class="h5 fw-bold">{{ $money($salesSummary->$field) }}</div></div>
                @endforeach
                <div class="col-6 col-lg"><div class="small text-body-secondary">{{ __('hr.profile_sales_share') }}</div><div class="h5 fw-bold text-primary">{{ number_format($salesSummary->share, 2) }}%</div></div>
            </div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>{{ __('hr.profile_sale_number') }}</th><th>{{ __('hr.profile_sale_date') }}</th><th>{{ __('hr.profile_sales_customer') }}</th><th>{{ __('messages.branch') }}</th><th class="text-end">{{ __('hr.profile_sales_total') }}</th><th class="text-end">{{ __('hr.profile_sales_paid') }}</th><th class="text-end">{{ __('hr.profile_sales_due') }}</th></tr></thead><tbody>
                @forelse($salesHistory as $sale)
                    <tr><td>@if($canOpenSales)<a href="{{ route('tenant.sales.show', $sale) }}">{{ $sale->sale_no }}</a>@else{{ $sale->sale_no }}@endif</td><td>{{ $sale->sale_date->format('d/m/Y') }}</td><td>{{ $sale->customer?->name ?? '—' }}</td><td>{{ $sale->branch?->name ?? __('hr.no_branch') }}</td><td class="text-end">{{ $money($sale->total) }}</td><td class="text-end">{{ $money($sale->paid_amount) }}</td><td class="text-end">{{ $money($sale->due_amount) }}</td></tr>
                @empty<tr><td colspan="7" class="text-center text-body-secondary py-4">{{ __('hr.profile_sales_empty') }}</td></tr>@endforelse
            </tbody></table></div>
            {{ $salesHistory->fragment('sales-contribution')->links() }}
        </div></section>
    @endif
    @if($canViewSalaries)
        <div class="card shadow-sm rounded-4 mb-4"><div class="card-body">
            <h2 class="h5 mb-3">{{ __('hr.current_salary') }}</h2>
            @if($currentSalary)
                <div class="row g-3 mb-3">
                    @foreach(['basic_salary' => 'basic_salary', 'allowance_total' => 'allowances_total', 'salary_deductions_total' => 'salary_deductions', 'gross_salary' => 'gross_salary', 'net_salary' => 'net_salary'] as $field => $label)
                        <div class="col-6 col-lg"><div class="small text-body-secondary">{{ __('hr.'.$label) }}</div><div class="fw-bold">{{ $money($currentSalary->$field) }}</div></div>
                    @endforeach
                </div>
                <p class="small text-body-secondary">{{ __('hr.payment_frequency') }}: {{ __('hr.frequency_'.$currentSalary->payment_frequency) }} · {{ __('hr.effective_from') }}: {{ $currentSalary->effective_from->format('d/m/Y') }} · {{ __('hr.effective_to') }}: {{ $currentSalary->effective_to?->format('d/m/Y') ?? '—' }}</p>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.hr.salaries.show', $currentSalary) }}">{{ __('hr.profile_salary_details') }}</a>
                <div class="table-responsive mt-3"><table class="table table-sm mb-0"><thead><tr><th>{{ __('hr.salary_type_name') }}</th><th>{{ __('hr.salary_type_category') }}</th><th class="text-end">{{ __('hr.profile_amount') }}</th></tr></thead><tbody>
                    @foreach(['house_allowance', 'transport_allowance', 'other_allowance'] as $field)
                        <tr><td>{{ __('hr.'.$field) }}</td><td>{{ __('hr.salary_type_addition') }}</td><td class="text-end">{{ $money($currentSalary->$field) }}</td></tr>
                    @endforeach
                    @foreach($currentSalary->salaryItems as $component)
                        <tr><td>{{ $component->type_name }}</td><td>{{ __('hr.salary_type_'.$component->type_kind) }}</td><td class="text-end">{{ $money($component->amount) }}</td></tr>
                    @endforeach
                </tbody></table></div>
            @else<p class="text-body-secondary mb-0">{{ __('hr.profile_no_current_salary') }}</p>@endif
        </div></div>
        @if($canViewHistory)
            <div class="card shadow-sm rounded-4 mb-4"><div class="card-body">
                <h2 class="h5 mb-3">{{ __('hr.salary_history') }}</h2>
                <div class="table-responsive"><table class="table align-middle"><thead><tr>
                    <th>{{ __('hr.effective_from') }}</th><th>{{ __('hr.effective_to') }}</th><th>{{ __('hr.payment_frequency') }}</th><th class="text-end">{{ __('hr.gross_salary') }}</th><th class="text-end">{{ __('hr.salary_deductions') }}</th><th class="text-end">{{ __('hr.net_salary') }}</th><th>{{ __('messages.status') }}</th>
                </tr></thead><tbody>
                    @forelse($salaryHistory as $salary)
                        <tr><td><a href="{{ route('tenant.hr.salaries.show', $salary) }}">{{ $salary->effective_from->format('d/m/Y') }}</a></td><td>{{ $salary->effective_to?->format('d/m/Y') ?? '—' }}</td><td>{{ __('hr.frequency_'.$salary->payment_frequency) }}</td><td class="text-end">{{ $money($salary->gross_salary) }}</td><td class="text-end">{{ $money($salary->salary_deductions_total) }}</td><td class="text-end">{{ $money($salary->net_salary) }}</td><td>{{ $salary->status === 'active' ? __('messages.active_status') : __('messages.inactive_status') }}</td></tr>
                    @empty<tr><td colspan="7" class="text-center text-body-secondary py-4">{{ __('hr.profile_no_salary_history') }}</td></tr>@endforelse
                </tbody></table></div>
                {{ $salaryHistory->links() }}
            </div></div>
        @endif
    @endif
    @if($canViewPayroll)
        <div class="card shadow-sm rounded-4 mb-4"><div class="card-body">
            <h2 class="h5 mb-1">{{ __('hr.payroll_history') }}</h2>
            <p class="small text-body-secondary">{{ __('hr.profile_payroll_summary_hint') }}</p>
            <div class="row g-3 mb-4">
                @foreach(['gross' => 'payroll_total_gross', 'deductions' => 'salary_deductions', 'net' => 'net_salary', 'paid' => 'payroll_paid_amount', 'outstanding' => 'payroll_outstanding'] as $field => $label)
                    <div class="col-6 col-lg"><div class="small text-body-secondary">{{ __('hr.'.$label) }}</div><div class="fw-bold">{{ $money($payrollSummary[$field]) }}</div></div>
                @endforeach
            </div>
            @forelse($payrollItems as $item)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div><a class="fw-semibold" href="{{ route('tenant.hr.payroll.show', $item->run) }}">{{ $item->run->run_number }}</a><div class="small text-body-secondary">{{ $item->run->period->start_date->format('d/m/Y') }} – {{ $item->run->period->end_date->format('d/m/Y') }}</div></div>
                        <div><span class="badge bg-secondary-subtle text-secondary">{{ __('hr.payroll_status_'.$item->run->status) }}</span>
                            @if($canViewPayslips && $item->status !== 'blocked' && in_array($item->run->status, ['approved', 'partially_paid', 'paid'], true))<a class="btn btn-sm btn-outline-primary ms-2" href="{{ route('tenant.hr.payroll.payslips.show', $item) }}">{{ __('hr.payroll_view_payslip') }}</a>@endif
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        @foreach(['basic_salary' => 'basic_salary', 'total_allowances' => 'allowances_total', 'gross_salary' => 'gross_salary', 'total_deductions' => 'salary_deductions', 'net_salary' => 'net_salary', 'employer_contributions' => 'payroll_employer_contributions'] as $field => $label)
                            <div class="col-6 col-lg-2"><div class="small text-body-secondary">{{ __('hr.'.$label) }}</div><div>{{ $money($item->$field) }}</div></div>
                        @endforeach
                    </div>
                    <details><summary class="text-primary">{{ __('hr.profile_components_payments') }}</summary>
                        <ul class="small mt-2">@foreach($item->components as $component)<li>{{ $component->name }}: {{ $money($component->amount) }}</li>@endforeach</ul>
                        <h3 class="h6 mt-3">{{ __('hr.profile_payment_history') }}</h3>
                        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>{{ __('hr.payroll_payment_date') }}</th><th>{{ __('hr.payroll_payment_method') }}</th><th>{{ __('hr.loan_payment_account') }}</th><th>{{ __('hr.loan_reference') }}</th><th class="text-end">{{ __('hr.profile_amount') }}</th></tr></thead><tbody>
                            @forelse($item->payments as $payment)<tr><td>{{ $payment->payment_date->format('d/m/Y') }}</td><td>{{ __('hr.payroll_payment_'.$payment->payment_method) }}</td><td>{{ $payment->paymentAccount?->code }} {{ $payment->paymentAccount?->name ?? '—' }}</td><td>{{ $payment->reference ?: '—' }}</td><td class="text-end">{{ $money($payment->amount) }}</td></tr>
                            @empty<tr><td colspan="5" class="text-body-secondary">{{ __('hr.profile_no_payments') }}</td></tr>@endforelse
                        </tbody></table></div>
                    </details>
                </div>
            @empty<p class="text-body-secondary">{{ __('hr.profile_no_payroll') }}</p>@endforelse
            {{ $payrollItems->links() }}
        </div></div>
    @endif
    @if($canViewLoans)
        <div class="card shadow-sm rounded-4 mb-4"><div class="card-body">
            <h2 class="h5 mb-3">{{ __('hr.employee_loans') }}</h2>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>{{ __('hr.loan_kind') }}</th><th>{{ __('messages.status') }}</th><th>{{ __('hr.loan_start') }}</th><th class="text-end">{{ __('hr.loan_principal') }}</th><th class="text-end">{{ __('hr.loan_installment') }}</th><th class="text-end">{{ __('hr.loan_balance') }}</th></tr></thead><tbody>
                @forelse($loans as $loan)<tr><td><a href="{{ route('tenant.hr.loans.show', $loan) }}">#{{ $loan->id }} · {{ __('hr.loan_kind_'.$loan->kind) }}</a></td><td>{{ __('hr.loan_status_'.$loan->status) }}</td><td>{{ $loan->start_date?->format('d/m/Y') ?? '—' }}</td><td class="text-end">{{ $money($loan->principal_amount) }}</td><td class="text-end">{{ $money($loan->monthly_installment) }}</td><td class="text-end">{{ $money($loan->remaining_balance) }}</td></tr>
                @empty<tr><td colspan="6" class="text-center text-body-secondary py-4">{{ __('hr.loan_empty') }}</td></tr>@endforelse
            </tbody></table></div>
            {{ $loans->links() }}
        </div></div>
    @endif
    @if(! $canViewSalaries || ! $canViewPayroll || ! $canViewLoans)<p class="small text-body-secondary">{{ __('hr.profile_access_hint') }}</p>@endif
</div>
@endsection
