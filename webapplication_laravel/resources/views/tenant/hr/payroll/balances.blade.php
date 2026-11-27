@extends('layouts.business')
@section('title', __('hr.payroll_balances_title'))
@section('content')
<div class="container-fluid py-4">
    <h1 class="h3 fw-bold">{{ __('hr.payroll_balances_title') }}</h1>
    <p class="text-body-secondary">{{ __('hr.payroll_balances_hint') }}</p>
    @if(!empty($filters['payroll_run_id']))
        <a class="btn btn-outline-secondary mb-3" href="{{ route('tenant.hr.payroll.balances', \Illuminate\Support\Arr::except($filters, ['payroll_run_id'])) }}">{{ __('hr.payroll_balances_back') }}</a>
    @endif
    <form method="GET" class="card card-body mb-3">
        @if(!empty($filters['payroll_run_id']))<input type="hidden" name="payroll_run_id" value="{{ $filters['payroll_run_id'] }}">@endif
        <div class="row g-3 align-items-end">
            <div class="col-md-3"><label for="search" class="form-label">{{ __('hr.payroll_balances_search') }}</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control"></div>
            <div class="col-md-3"><label for="branch" class="form-label">{{ __('messages.branch') }}</label><select id="branch" name="branch_id" class="form-select"><option value="">{{ __('hr.payroll_balances_all') }}</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label for="year" class="form-label">{{ __('hr.payroll_balances_year') }}</label><input id="year" name="year" type="number" min="2000" max="2100" value="{{ $filters['year'] ?? '' }}" class="form-control"></div>
            <div class="col-md-2"><label for="month" class="form-label">{{ __('hr.payroll_balances_month') }}</label><input id="month" name="month" type="number" min="1" max="12" value="{{ $filters['month'] ?? '' }}" class="form-control"></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">{{ __('hr.payroll_balances_filter') }}</button><a class="btn btn-outline-secondary" href="{{ route('tenant.hr.payroll.balances') }}">{{ __('hr.payroll_balances_reset') }}</a></div>
        </div>
    </form>
    <div class="row g-3 mb-3">
        <div class="col-md-6"><div class="card card-body"><span>{{ __('hr.payroll_balances_employees') }}</span><strong class="fs-3">{{ $summary->employees ?? 0 }}</strong></div></div>
        <div class="col-md-6"><div class="card card-body"><span>{{ __('hr.payroll_outstanding') }}</span><strong class="fs-3 text-danger">{{ \App\Support\PayrollMoney::format($summary->balance ?? '0') }}</strong></div></div>
    </div>
    @if(empty($filters['payroll_run_id']))
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead class="table-light"><tr>
            <th scope="col">#</th><th>{{ __('hr.payroll_balances_month') }}</th><th>Payroll</th>
            <th class="text-end">{{ __('hr.payroll_balances_employees') }}</th>
            <th class="text-end">{{ __('hr.payroll_outstanding') }}</th><th>{{ __('hr.payroll_balances_view') }}</th>
        </tr></thead>
        <tbody>@forelse($payrolls as $payroll)<tr>
            <td>{{ $payrolls->firstItem() + $loop->index }}</td>
            <td>{{ \Carbon\Carbon::createFromDate($payroll->year, $payroll->month, 1)->locale(app()->getLocale())->translatedFormat('F Y') }}</td>
            <td>{{ $payroll->run_number }}</td>
            <td class="text-end">{{ $payroll->employees }}</td>
            <td class="text-end text-danger fw-bold">{{ \App\Support\PayrollMoney::format($payroll->balance) }}</td>
            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('tenant.hr.payroll.balances', array_merge($filters, ['payroll_run_id' => $payroll->payroll_run_id])) }}">{{ __('hr.payroll_balances_view') }}</a></td>
        </tr>@empty<tr><td colspan="6" class="text-center py-5">{{ __('hr.payroll_balances_empty') }}</td></tr>@endforelse</tbody>
    </table></div><div class="card-body">{{ $payrolls->links() }}</div></div>
    @else
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
        <thead class="table-light"><tr>
            <th scope="col">#</th><th>{{ __('hr.payroll_employee') }}</th><th>{{ __('messages.branch') }}</th><th>{{ __('hr.payroll_balances_month') }}</th>
            <th class="text-end">{{ __('hr.payroll_net') }}</th><th class="text-end">{{ __('hr.payroll_paid_amount') }}</th><th class="text-end">{{ __('hr.payroll_outstanding') }}</th><th>{{ __('hr.payroll_balances_last') }}</th><th></th>
        </tr></thead>
        <tbody>@forelse($rows as $row)<tr>
            <td>{{ $rows->firstItem() + $loop->index }}</td>
            <td class="fw-semibold">{{ $row->name }}</td><td>{{ $row->branch_name ?? __('hr.no_branch') }}</td><td>{{ str_pad($row->month, 2, '0', STR_PAD_LEFT) }}/{{ $row->year }}<div class="small text-body-secondary">{{ $row->run_number }}</div></td>
            <td class="text-end">{{ \App\Support\PayrollMoney::format($row->net_salary) }}</td><td class="text-end">{{ \App\Support\PayrollMoney::format($row->paid_amount) }}</td><td class="text-end text-danger fw-bold">{{ \App\Support\PayrollMoney::format($row->balance) }}</td><td>{{ $row->last_payment_date }}</td>
            <td><a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('tenant.hr.payroll.show', $row->payroll_run_id) }}">{{ __('hr.payroll_balances_open') }}</a></td>
        </tr>@empty<tr><td colspan="9" class="text-center py-5">{{ __('hr.payroll_balances_empty') }}</td></tr>@endforelse</tbody>
    </table></div><div class="card-body">{{ $rows->links() }}</div></div>
    @endif
</div>
@endsection
