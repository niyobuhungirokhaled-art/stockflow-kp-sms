@extends('layouts.business')

@section('title', __('hr.payroll_create_run'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('tenant.hr.payroll.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
        <div>
            <div class="small text-primary mb-1">{{ __('hr.module') }}</div>
            <h1 class="h3 fw-bold mb-0">{{ __('hr.payroll_create_run') }}</h1>
        </div>
    </div>
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if($periods->where('status', 'open')->isEmpty())
        <div class="alert alert-info">{{ __('hr.payroll_no_periods') }}</div>
    @endif
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="card border shadow-sm rounded-4">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h2 class="h5 mb-0">{{ __('hr.payroll_create_run') }}</h2>
                </div>
                <div class="card-body px-4">
                    <form method="GET" action="{{ route('tenant.hr.payroll.create') }}" class="mb-4">
                        <label class="form-label" for="preview-branch">{{ __('hr.payroll_branch_scope') }}</label>
                        <select id="preview-branch" name="branch_id" class="form-select" onchange="this.form.submit()">
                            @if($canRunAllBranches)
                                <option value="">{{ __('hr.payroll_all_branches') }}</option>
                            @endif
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </form>
                    <div class="alert alert-primary d-flex align-items-center gap-2">
                        <i class="bi bi-people fs-5"></i>
                        <span>{{ __('hr.payroll_eligible_employees') }}: <strong>{{ number_format($eligibleEmployeeCount) }}</strong></span>
                    </div>
                    <form method="POST" action="{{ route('tenant.hr.payroll.store') }}">
                        @csrf
                        <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
                        <div class="mb-3">
                            <label class="form-label" for="payroll-period">{{ __('hr.payroll_period') }}</label>
                            <select required id="payroll-period" name="payroll_period_id" class="form-select">
                                <option value="">—</option>
                                @foreach($periods->where('status', 'open') as $period)
                                    <option value="{{ $period->id }}" @selected((string) old('payroll_period_id') === (string) $period->id)>
                                        {{ str_pad($period->month, 2, '0', STR_PAD_LEFT) }}/{{ $period->year }}
                                        ({{ $period->start_date->format('Y-m-d') }} – {{ $period->end_date->format('Y-m-d') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="payroll-expense-account">{{ __('hr.payroll_expense_account') }}</label>
                            <select required id="payroll-expense-account" name="expense_account_id" class="form-select">
                                <option value="">—</option>
                                @foreach($expenseAccounts as $account)
                                    <option value="{{ $account->id }}" @selected((string) old('expense_account_id') === (string) $account->id)>
                                        {{ $account->code }} · {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if($expenseAccounts->isEmpty())
                                <div class="form-text text-danger">{{ __('hr.payroll_no_expense_accounts') }}</div>
                            @else
                                <div class="form-text">{{ __('hr.payroll_expense_account_hint') }}</div>
                            @endif
                            <div class="form-text">
                                {{ __('hr.payroll_liability_accounts_help') }}
                                <a href="{{ route('tenant.accounting.mappings.index') }}">{{ __('hr.payroll_open_account_mappings') }}</a>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="payroll-description">{{ __('hr.payroll_description_field') }}</label>
                            <input id="payroll-description" name="description" maxlength="255" class="form-control" value="{{ old('description') }}">
                        </div>
                        <button class="btn btn-primary" type="submit" @disabled($periods->where('status', 'open')->isEmpty() || $expenseAccounts->isEmpty())>
                            <i class="bi bi-plus-lg me-1"></i>{{ __('hr.payroll_create_run_button') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="card border shadow-sm rounded-4">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h2 class="h5 mb-0">{{ __('hr.payroll_create_period') }}</h2>
                </div>
                <div class="card-body px-4">
                    <form method="POST" action="{{ route('tenant.hr.payroll.periods.store') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label" for="period-year">{{ __('hr.payroll_year') }}</label>
                                <input required id="period-year" type="number" name="year" min="2000" max="2100" class="form-control" value="{{ old('year', now()->year) }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="period-month">{{ __('hr.payroll_month') }}</label>
                                <select required id="period-month" name="month" class="form-select">
                                    @for($month = 1; $month <= 12; $month++)
                                        <option value="{{ $month }}" @selected((int) old('month', now()->month) === $month)>{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <button class="btn btn-outline-primary mt-3" type="submit">{{ __('hr.payroll_create_period_button') }}</button>
                    </form>
                </div>
            </div>
            <div class="card border shadow-sm rounded-4 mt-4">
                <div class="card-header bg-white border-0 pt-4 px-4">
                        <h2 class="h5 mb-0">{{ __('hr.payroll_period') }}</h2>
                </div>
                <div class="list-group list-group-flush">
                        @forelse($periods as $period)
                            <div class="list-group-item d-flex justify-content-between align-items-center gap-3 px-4 py-3">
                                <div>
                                    <div class="fw-semibold">{{ str_pad($period->month, 2, '0', STR_PAD_LEFT) }}/{{ $period->year }}</div>
                                    <div class="small text-body-secondary">{{ $period->start_date->format('Y-m-d') }} – {{ $period->end_date->format('Y-m-d') }}</div>
                                </div>
                                @if($period->status === 'open')
                                    <form method="POST" action="{{ route('tenant.hr.payroll.periods.close', $period) }}" onsubmit="return confirm('{{ __('hr.payroll_period_close_confirm') }}')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">{{ __('hr.payroll_period_close') }}</button>
                                    </form>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">{{ __('hr.payroll_period_closed') }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="text-body-secondary p-4">{{ __('hr.payroll_no_periods') }}</div>
                        @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
