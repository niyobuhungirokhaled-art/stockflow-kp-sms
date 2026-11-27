@extends('layouts.business')

@section('title', $run->run_number)

@section('content')
@php
    $hasPayments = $run->items->contains(fn ($i) => $i->payments->isNotEmpty());
    $canEditRun = ($canDelete || $canCalculate)
        && in_array($run->status, [
            \App\Models\PayrollRun::DRAFT,
            \App\Models\PayrollRun::CALCULATED,
            \App\Models\PayrollRun::PENDING_APPROVAL,
            \App\Models\PayrollRun::CANCELLED,
        ], true)
        && ! $hasPayments;
    $canPlanPayment = $canEditRun && in_array($run->status, [\App\Models\PayrollRun::DRAFT, \App\Models\PayrollRun::CALCULATED], true);
    $isDraftPreview = $run->status === \App\Models\PayrollRun::DRAFT && $run->items->contains(fn ($item) => ! $item->exists);
    $showActionsColumn = ! $isDraftPreview && ($canViewPayslips || $canEditRun);
@endphp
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
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('tenant.hr.payroll.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="{{ __('hr.payroll_dashboard') }}"><i class="bi bi-arrow-left"></i></a>
            <div>
                <div class="small text-primary mb-1">{{ __('hr.payroll_dashboard') }}</div>
                <h1 class="h3 fw-bold mb-1">{{ $run->run_number }}</h1>
                <div class="text-body-secondary">
                    {{ str_pad($run->period->month, 2, '0', STR_PAD_LEFT) }}/{{ $run->period->year }}
                    · {{ $run->branch?->name ?? __('hr.payroll_all_branches') }}
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge fs-6 bg-secondary-subtle text-secondary">{{ __('hr.payroll_status_'.$run->status) }}</span>
            @if($canEditRun || $canDelete || !empty($canManagePermissions))
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('hr.payroll_more_options') }}</button>
                <div class="dropdown-menu dropdown-menu-end shadow-sm">
            @if(!empty($canManagePermissions))
                <button class="dropdown-item" type="button" data-bs-toggle="collapse" data-bs-target="#payroll-permissions-panel" aria-expanded="false" aria-controls="payroll-permissions-panel">
                    <i class="bi bi-shield-check me-1"></i>{{ __('hr.payroll_manage_permissions') }}
                </button>
            @endif
            @if($canEditRun)
                <button class="dropdown-item" type="button" data-bs-toggle="collapse" data-bs-target="#edit-payroll-run" aria-expanded="false" aria-controls="edit-payroll-run">
                    <i class="bi bi-pencil-square me-1"></i>{{ __('hr.payroll_edit_run') }}
                </button>
            @endif
            @if($canDelete)
                <form method="POST" action="{{ route('tenant.hr.payroll.destroy', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_delete') }}')">
                    @csrf
                    @method('DELETE')
                    <button class="dropdown-item text-danger" type="submit"><i class="bi bi-trash me-1"></i>{{ __('hr.payroll_delete') }}</button>
                </form>
            @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    @if(!empty($canManagePermissions))
        <div class="collapse mb-4" id="payroll-permissions-panel">
            <div class="card border shadow-sm rounded-4">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1"><i class="bi bi-shield-check text-success me-1"></i>{{ __('hr.payroll_manage_permissions') }}</h2>
                        <div class="small text-body-secondary">{{ __('hr.payroll_manage_permissions_hint') }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('tenant.hr.payroll.permissions.update') }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="px-3">{{ __('hr.payroll_employee') }}</th>
                                    <th>{{ __('hr.payroll_job_title') }}</th>
                                    <th>{{ __('messages.branch') }}</th>
                                    <th class="text-center"><span class="badge bg-success-subtle text-success">{{ __('hr.payroll_perm_approve') }}</span></th>
                                    <th class="text-center">{{ __('hr.payroll_perm_create') }}</th>
                                    <th class="text-center">{{ __('hr.payroll_perm_calculate') }}</th>
                                    <th class="text-center">{{ __('hr.payroll_perm_pay') }}</th>
                                    <th class="text-center">{{ __('hr.payroll_perm_view') }}</th>
                                    <th class="text-center pe-3">{{ __('hr.payroll_perm_payslips') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($staffMembers ?? [] as $staffMember)
                                    @php
                                        $staffPermNames = $staffMember->permissions->pluck('name')->all();
                                    @endphp
                                    <tr>
                                        <td class="px-3 fw-semibold">{{ $staffMember->name }}</td>
                                        <td>{{ $staffMember->job_title ?? $staffMember->display_role }}</td>
                                        <td>{{ $staffMember->branch?->name ?? __('hr.no_branch') }}</td>
                                        @foreach(['approve_payroll', 'create_payroll', 'calculate_payroll', 'manage_payroll_payments', 'view_payroll', 'view_payslips'] as $permName)
                                            <td class="text-center {{ $loop->last ? 'pe-3' : '' }}">
                                                <input class="form-check-input" type="checkbox"
                                                    name="staff_permissions[{{ $staffMember->id }}][]"
                                                    value="{{ $permName }}"
                                                    @checked(in_array($permName, $staffPermNames, true))>
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-body-secondary py-3">{{ __('hr.payroll_no_eligible_employees') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end p-3">
                        <button type="submit" class="btn btn-sm btn-success">
                            <i class="bi bi-check2-circle me-1"></i>{{ __('hr.payroll_save_permissions') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($canEditRun)
        <div class="collapse mb-4" id="edit-payroll-run">
            <div class="card border shadow-sm rounded-4">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">{{ __('hr.payroll_edit_run') }}</h2>
                    <form method="POST" action="{{ route('tenant.hr.payroll.update', $run) }}" class="row g-3 align-items-end">
                        @csrf
                        @method('PUT')
                        <div class="col-12 col-md-4">
                            <label class="form-label small mb-1" for="edit-run-description">{{ __('hr.payroll_run_description') }}</label>
                            <input id="edit-run-description" type="text" name="description" maxlength="255" class="form-control form-control-sm" value="{{ old('description', $run->description) }}">
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label small mb-1" for="edit-run-branch">{{ __('messages.branch') }}</label>
                            <select id="edit-run-branch" name="branch_id" class="form-select form-select-sm">
                                @if($isOwner)
                                    <option value="">{{ __('hr.payroll_all_branches') }}</option>
                                @endif
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((int) $run->branch_id === (int) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label small mb-1" for="edit-run-account">{{ __('hr.payroll_expense_account') }}</label>
                            <select id="edit-run-account" name="expense_account_id" class="form-select form-select-sm">
                                @foreach($expenseAccounts as $account)
                                    <option value="{{ $account->id }}" @selected((int) $run->expense_account_id === (int) $account->id)>
                                        {{ $account->code }} · {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if(in_array($run->status, [\App\Models\PayrollRun::CANCELLED, \App\Models\PayrollRun::PENDING_APPROVAL], true))
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="reopen" value="1" id="edit-run-reopen" checked>
                                    <label class="form-check-label small" for="edit-run-reopen">
                                        {{ __('hr.payroll_reopen_run') }}
                                    </label>
                                </div>
                            </div>
                        @endif
                        <div class="col-12 col-md-2">
                            <button class="btn btn-sm btn-primary w-100" type="submit">
                                <i class="bi bi-check2-circle me-1"></i>{{ __('hr.payroll_update_run') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if($run->description)
        <p class="text-body-secondary small mb-3">{{ $run->description }}</p>
    @endif
    <details class="mb-3">
        <summary class="small text-body-secondary">
            {{ __('hr.payroll_settings_help') }}
            @if(! $run->expenseAccount)
                <span class="text-danger ms-2">{{ __('hr.payroll_expense_account_required') }}</span>
            @endif
        </summary>
        <div class="small text-body-secondary my-3">{{ __('hr.payroll_calculation_scope_notice') }}</div>
        @if($isDraftPreview)
            <p class="small text-body-secondary">{{ __('hr.payroll_draft_preview_note') }}</p>
        @endif
    <div class="card border rounded-3 mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h2 class="h6 fw-bold mb-1">{{ __('hr.payroll_expense_account') }}</h2>
                @if($run->expenseAccount)
                    <div>{{ $run->expenseAccount->code }} · {{ $run->expenseAccount->name }}</div>
                @else
                    <div class="text-danger">{{ __('hr.payroll_expense_account_required') }}</div>
                @endif
            </div>
            @if($canEditRun && $accountingEntries->isEmpty())
                <form method="POST" action="{{ route('tenant.hr.payroll.accounting-account.update', $run) }}" class="d-flex flex-wrap align-items-end gap-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="form-label small mb-1" for="run-expense-account">{{ __('hr.payroll_expense_account') }}</label>
                        <select required id="run-expense-account" name="expense_account_id" class="form-select form-select-sm">
                            @foreach($expenseAccounts as $account)
                                <option value="{{ $account->id }}" @selected((int) $run->expense_account_id === (int) $account->id)>
                                    {{ $account->code }} · {{ $account->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" type="submit">{{ __('hr.payroll_save_account') }}</button>
                </form>
            @endif
        </div>
        @if($accountingEntries->isNotEmpty())
            <div class="border-top px-3 py-2">
                <span class="small fw-semibold me-2">{{ __('hr.payroll_accounting_entries') }}</span>
                @foreach($accountingEntries as $entry)
                    <a class="small me-2" href="{{ route('tenant.accounting.journals.show', $entry) }}">{{ $entry->entry_number }}</a>
                    @foreach($entry->lines as $line)
                        <a class="small me-2" href="{{ route('tenant.accounting.ledger.index', ['account_id' => $line->account_id]) }}">
                            {{ __('hr.payroll_general_ledger') }} · {{ $line->account->code }}
                        </a>
                    @endforeach
                @endforeach
            </div>
        @endif
    </div>
    </details>
    @if($calculationErrors)
        <details class="alert alert-warning mb-3">
            <summary class="fw-semibold">{{ __('hr.payroll_review_issues', ['count' => count($calculationErrors)]) }}</summary>
            <ul class="mb-0 mt-2">
                @foreach($calculationErrors as $error)
                    <li>{{ $error['message'] ?? $error }}</li>
                @endforeach
            </ul>
        </details>
    @endif

    @if($isDraftPreview)
        <p class="small text-body-secondary mb-3"><i class="bi bi-info-circle me-1"></i>{{ __('hr.payroll_preview_short') }}</p>
    @endif

    <div class="row g-3 mb-4">
        @foreach([
            [__('hr.payroll_total_employees'), number_format($run->employee_count), false],
            [__('hr.payroll_gross'), $run->total_gross, true],
            [__('hr.payroll_deductions'), $run->total_deductions, true],
            [__('hr.payroll_net'), $run->total_net, true],
        ] as [$label, $amount, $money])
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="small text-body-secondary">{{ $label }}</div>
                        <div class="fs-5 fw-bold mt-1 {{ $label === __('hr.payroll_net') ? 'text-primary' : '' }}">{{ $money ? \App\Support\PayrollMoney::format($amount) : $amount }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
            <h2 class="h5 mb-0">{{ __('hr.payroll_employee_pay') }}</h2>
            <div class="d-flex flex-wrap gap-2">
                @if($canCalculate && in_array($run->status, [\App\Models\PayrollRun::DRAFT, \App\Models\PayrollRun::CALCULATED], true))
                    <form method="POST" action="{{ route('tenant.hr.payroll.calculate', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_calculate') }}')">
                        @csrf
                        <button class="btn btn-sm {{ $run->status === \App\Models\PayrollRun::DRAFT ? 'btn-primary' : 'btn-outline-secondary' }}" type="submit"><i class="bi bi-calculator me-1"></i>{{ __('hr.payroll_calculate') }}</button>
                    </form>
                @endif
                @if($canCalculate && $run->status === \App\Models\PayrollRun::CALCULATED)
                    <form method="POST" action="{{ route('tenant.hr.payroll.submit', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_submit') }}')">
                        @csrf
                        <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-send-check me-1"></i>{{ __('hr.payroll_submit') }}</button>
                    </form>
                @endif
                @if(in_array($run->status, [\App\Models\PayrollRun::PENDING_APPROVAL, \App\Models\PayrollRun::APPROVED, \App\Models\PayrollRun::PARTIALLY_PAID], true))
                    <a href="{{ route('tenant.accounting.payroll.show', $run) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-bank me-1"></i>{{ __($run->status === \App\Models\PayrollRun::PENDING_APPROVAL ? 'hr.payroll_open_in_finance' : 'hr.payroll_record_payment') }}
                    </a>
                @endif
                @if($canCalculate && in_array($run->status, [\App\Models\PayrollRun::DRAFT, \App\Models\PayrollRun::CALCULATED, \App\Models\PayrollRun::PENDING_APPROVAL], true))
                    <form method="POST" action="{{ route('tenant.hr.payroll.cancel', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_cancel') }}')">
                        @csrf
                        <input type="hidden" name="comments" value="{{ __('hr.payroll_cancel_reason') }}">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">{{ __('hr.payroll_cancel') }}</button>
                    </form>
                @endif
                @if(($canApprove || $canDelete) && $run->status === \App\Models\PayrollRun::APPROVED && $run->items->every(fn ($i) => $i->payments->isEmpty()))
                    <form method="POST" action="{{ route('tenant.hr.payroll.reverse-and-replace', $run) }}" onsubmit="return confirm('{{ __('hr.payroll_confirm_reverse_replace') }}')">
                        @csrf
                        <input type="hidden" name="comments" value="{{ __('hr.payroll_reverse_replace_reason') }}">
                        <button class="btn btn-sm btn-outline-warning text-dark" type="submit">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('hr.payroll_reverse_and_replace') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-3">{{ __('hr.payroll_employee') }}</th>
                        <th class="text-end">{{ __('hr.payroll_basic_salary') }}</th>
                        <th class="text-end">{{ __('hr.payroll_allowances') }}</th>
                        <th class="text-end">{{ __('hr.payroll_deductions') }}</th>
                        <th class="text-end">{{ __('hr.payroll_net') }}</th>
                        <th style="min-width: 210px">{{ __('hr.payroll_planned_amount') }}</th>
                        <th class="text-end">{{ __('hr.payroll_paid_amount') }}</th>
                        <th class="text-end">{{ __('hr.payroll_outstanding') }}</th>
                        <th>{{ __('hr.payroll_status') }}</th>
                        @if($showActionsColumn)<th class="text-end pe-3">{{ __('messages.actions') }}</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($run->items as $item)
                        @php
                            $paidSoFar = \App\Support\PayrollMoney::sum($item->payments->pluck('amount')->all());
                            $outstandingNet = \App\Support\PayrollMoney::subtract((string) $item->net_salary, $paidSoFar, allowNegative: true);
                            $canRecordPayment = $item->exists && $canPay
                                && in_array($run->status, [\App\Models\PayrollRun::APPROVED, \App\Models\PayrollRun::PARTIALLY_PAID], true)
                                && $item->status !== 'paid'
                                && \App\Support\PayrollMoney::compareAmounts($outstandingNet, '0.00') > 0;
                        @endphp
                        <tr>
                            <td class="px-3 py-3">
                                <div class="fw-semibold">{{ $item->employee->name }}</div>
                                <div class="small text-body-secondary">{{ $item->employee->job_title ?? $item->employee->display_role }} · {{ $item->branch?->name ?? __('hr.no_branch') }}</div>
                                @if($item->status === 'blocked')
                                    @foreach(collect($calculationErrors)->where('user_id', $item->user_id) as $itemError)
                                        <div class="small text-danger mt-1">{{ $itemError['message'] }}</div>
                                    @endforeach
                                    @if(!empty($canManageSalaries))
                                        <a class="small" href="{{ route('tenant.hr.salaries.create', ['employee_id' => $item->user_id]) }}">{{ __('hr.set_salary') }} <i class="bi bi-arrow-right"></i></a>
                                    @endif
                                @endif
                            </td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($item->basic_salary) }}</td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($item->total_allowances) }}</td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($item->total_deductions) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Support\PayrollMoney::format($item->net_salary) }}</td>
                            <td>
                                @if($canPlanPayment && $item->exists && $item->status !== 'blocked')
                                    <form method="POST" action="{{ route('tenant.hr.payroll.items.payment-plan', [$run, $item]) }}" class="d-flex gap-2">
                                        @csrf
                                        @method('PUT')
                                        <label class="visually-hidden" for="plan-{{ $item->id }}">{{ __('hr.payroll_planned_amount') }} · {{ $item->employee->name }}</label>
                                        <input id="plan-{{ $item->id }}" name="planned_payment_amount" type="number" min="0" max="{{ $item->net_salary }}" step="0.01" value="{{ $item->planned_payment_amount ?? $item->net_salary }}" required class="form-control form-control-sm">
                                        <button class="btn btn-sm btn-outline-primary text-nowrap" type="submit">{{ __('hr.payroll_plan_save') }}</button>
                                    </form>
                                @else
                                    <strong>{{ \App\Support\PayrollMoney::format($item->planned_payment_amount ?? $item->net_salary) }}</strong>
                                @endif
                            </td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($paidSoFar) }}</td>
                            <td class="text-end">{{ \App\Support\PayrollMoney::format($outstandingNet) }}</td>
                            <td>
                                <span class="badge {{ $item->status === 'blocked' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ __('hr.payroll_status_'.$item->status) }}
                                </span>
                            </td>
                            @if($showActionsColumn)
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        @if($canEditRun && $item->payments->isEmpty())
                                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-row-{{ $item->id }}" aria-expanded="false" aria-controls="edit-row-{{ $item->id }}">
                                                <i class="bi bi-pencil-square me-1"></i>{{ __('hr.payroll_edit_item') }}
                                            </button>
                                            <form method="POST" action="{{ route('tenant.hr.payroll.items.destroy', [$run, $item]) }}" class="d-inline" onsubmit="return confirm('{{ __('hr.payroll_confirm_delete_item') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit" title="{{ __('hr.payroll_delete_item') }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($canViewPayslips && $item->status !== 'blocked')
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.hr.payroll.payslips.show', $item) }}">{{ __('hr.payroll_view_payslip') }}</a>
                                            <a class="btn btn-sm btn-outline-dark" target="_blank" href="{{ route('tenant.hr.payroll.payslips.show', [$item, 'format' => 'pdf']) }}" title="{{ __('hr.payroll_open_pdf') }}"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                        @if(($item->exists && $canEditRun && $item->payments->isEmpty()) || $item->payments->isNotEmpty() || $canRecordPayment)
                        <tr class="table-light {{ $item->payments->isEmpty() && ! $canRecordPayment ? 'collapse' : '' }}" id="edit-row-{{ $item->id }}">
                            <td colspan="{{ $showActionsColumn ? 10 : 9 }}" class="px-3 py-2">
                                @if($item->exists && $canEditRun && $item->payments->isEmpty())
                                    <div class="my-2" id="edit-item-{{ $item->id }}">
                                        <div class="bg-white border rounded-3 p-3">
                                            <form method="POST" action="{{ route('tenant.hr.payroll.items.update', [$run, $item]) }}" class="row g-2 align-items-end">
                                                @csrf
                                                @method('PUT')
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small mb-1" for="basic-{{ $item->id }}">{{ __('hr.payroll_basic_salary') }}</label>
                                                    <input required id="basic-{{ $item->id }}" type="number" step="0.01" min="0" name="basic_salary" value="{{ $item->basic_salary }}" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small mb-1" for="allowances-{{ $item->id }}">{{ __('hr.payroll_allowances') }}</label>
                                                    <input id="allowances-{{ $item->id }}" type="number" step="0.01" min="0" name="total_allowances" value="{{ $item->total_allowances }}" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small mb-1" for="deductions-{{ $item->id }}">{{ __('hr.payroll_deductions') }}</label>
                                                    <input id="deductions-{{ $item->id }}" type="number" step="0.01" min="0" name="total_deductions" value="{{ $item->total_deductions }}" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small mb-1" for="employer-{{ $item->id }}">{{ __('hr.payroll_employer_contributions') }}</label>
                                                    <input id="employer-{{ $item->id }}" type="number" step="0.01" min="0" name="employer_contributions" value="{{ $item->employer_contributions }}" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-12 col-md-2">
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input" type="checkbox" name="sync_employee_salary" value="1" id="sync-salary-{{ $item->id }}" checked>
                                                        <label class="form-check-label small" for="sync-salary-{{ $item->id }}">
                                                            {{ __('hr.payroll_sync_employee_salary') }}
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-2 d-flex gap-1">
                                                    <button class="btn btn-sm btn-primary w-100" type="submit">
                                                        <i class="bi bi-check2-circle me-1"></i>{{ __('hr.payroll_update_item') }}
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                                @if($canRecordPayment)
                                    @include('tenant.hr.payroll.partials.payment-form')
                                @endif
                                @include('tenant.hr.payroll.partials.payment-history')
                            </td>
                        </tr>
                        @endif
                    @empty
                        <tr><td colspan="{{ $showActionsColumn ? 10 : 9 }}" class="text-center text-body-secondary py-5">{{ __('hr.payroll_no_eligible_employees') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($run->approvals->isNotEmpty())
    <details class="card border rounded-4">
        <summary class="p-3 fw-semibold">{{ __('hr.payroll_approval_history') }}</summary>
        <div class="list-group list-group-flush">
            @forelse($run->approvals as $approval)
                <div class="list-group-item px-3 py-3">
                    <div class="fw-semibold">{{ __('hr.payroll_'.$approval->action) }} · {{ $approval->actor->name }}</div>
                    <div class="small text-body-secondary">{{ $approval->acted_at->format('Y-m-d H:i') }}@if($approval->comments) · {{ $approval->comments }}@endif</div>
                </div>
            @empty
                <div class="list-group-item text-body-secondary">{{ __('hr.payroll_approval_history') }}: —</div>
            @endforelse
        </div>
    </details>
    @endif
</div>
@endsection
