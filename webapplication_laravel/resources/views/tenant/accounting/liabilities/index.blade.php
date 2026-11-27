@extends('layouts.business')
@section('title', __('accounting.liabilities_title'))
@include('tenant.accounting.liabilities.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $totalLiabilitiesBalance = (float) $balances->sum('balance');
    $totalPrincipalRemaining = collect($loanSummaries)->sum(fn ($summary) => (float) ($summary['principalRemaining'] ?? 0));
    $totalOverdue = collect($loanSummaries)->sum(fn ($summary) => (float) ($summary['overdueAmount'] ?? 0));
    $section = request('section', request()->has('page') && !request()->has('loans_page') ? 'history' : 'loans');
    $section = in_array($section, ['loans', 'accounts', 'history'], true) ? $section : 'loans';
    $scopeName = $branches->firstWhere('id', $branchId)?->name ?? __('accounting.all_branches');
    $access = app(\App\Services\Tenant\Accounting\AccountingAccess::class);
    $canViewLedger = $access->canViewLedger(auth()->user());
    $canViewJournals = $access->canViewJournals(auth()->user());
@endphp
<div class="liabilities-page">
    <header class="liabilities-header">
        <div>
            <div class="liabilities-eyebrow"><i class="bi bi-bank" aria-hidden="true"></i> {{ __('accounting.module') }}</div>
            <h1>{{ __('accounting.liabilities_title') }}</h1>
            <p>{{ __('accounting.liabilities_workspace_intro') }}</p>
        </div>
        @if($canManage)
            <a class="btn btn-primary liabilities-new" href="{{ route('tenant.accounting.liabilities.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('accounting.record_loan') }}</a>
        @endif
    </header>

    @if(session('success'))<div class="alert alert-success" role="status"><i class="bi bi-check-circle me-2" aria-hidden="true"></i>{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="liabilities-panel liabilities-filter" aria-label="{{ __('accounting.loan_filter') }}">
        <form method="GET" action="{{ route('tenant.accounting.liabilities.index') }}">
            <input type="hidden" name="section" value="{{ $section }}">
            <div><label for="liability-branch">{{ __('accounting.branch') }}</label>
                <select id="liability-branch" name="branch_id" class="form-select">
                    @if(auth()->user()->isBusinessOwner() || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="">{{ __('accounting.all_branches') }}</option>@endif
                    @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
                </select>
            </div>
            <div><label for="liability-as-of">{{ __('accounting.as_of_date') }}</label><input id="liability-as-of" name="as_of_date" type="date" value="{{ $asOfDate }}" class="form-control"></div>
            <div class="liabilities-filter-actions">
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>{{ __('accounting.loan_filter') }}</button>
                @if(request()->filled('as_of_date') || request()->filled('branch_id'))<a class="btn btn-outline-secondary" href="{{ route('tenant.accounting.liabilities.index', ['section' => $section]) }}">{{ __('hr.reset') }}</a>@endif
            </div>
        </form>
    </section>

    <div class="liabilities-metrics">
        @foreach([
            ['label' => __('accounting.liabilities_kpi_total'), 'amount' => $totalLiabilitiesBalance, 'icon' => 'bi-building', 'tone' => 'neutral', 'note' => $scopeName],
            ['label' => __('accounting.loan_principal_remaining'), 'amount' => $totalPrincipalRemaining, 'icon' => 'bi-wallet2', 'tone' => 'primary', 'note' => __('accounting.liabilities_current_page')],
            ['label' => __('accounting.liabilities_kpi_overdue'), 'amount' => $totalOverdue, 'icon' => 'bi-clock-history', 'tone' => $totalOverdue > 0 ? 'danger' : 'success', 'note' => __('accounting.liabilities_current_page')],
        ] as $metric)
            <section class="liabilities-panel liabilities-metric liabilities-tone-{{ $metric['tone'] }}">
                <div class="liabilities-metric-heading"><span>{{ $metric['label'] }}</span><i class="bi {{ $metric['icon'] }}" aria-hidden="true"></i></div>
                <div class="liabilities-metric-value">{{ number_format($metric['amount'], 2) }} <span>{{ $currency }}</span></div>
                <div class="liabilities-metric-note">{{ $metric['note'] }}</div>
            </section>
        @endforeach
    </div>

    <section class="liabilities-panel liabilities-register">
        <nav class="liabilities-tabs" aria-label="{{ __('accounting.liabilities_title') }}">
            @foreach([
                'loans' => [__('accounting.liabilities_tab_loans'), $loans->total(), 'bi-bank'],
                'accounts' => [__('accounting.liabilities_tab_accounts'), $balances->count(), 'bi-journal-text'],
                'history' => [__('accounting.liability_transactions'), $entries->total(), 'bi-clock-history'],
            ] as $tab => [$label, $count, $icon])
                <a class="liabilities-tab {{ $section === $tab ? 'is-active' : '' }}" href="{{ route('tenant.accounting.liabilities.index', ['section' => $tab, 'as_of_date' => $asOfDate, 'branch_id' => $branchId]) }}" @if($section === $tab) aria-current="page" @endif><i class="bi {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span><small>{{ $count }}</small></a>
            @endforeach
        </nav>

        <div class="liabilities-section-heading">
            <div><h2>{{ __('accounting.'.['loans' => 'loan_register', 'accounts' => 'liabilities_tab_accounts', 'history' => 'liability_transactions'][$section]) }}</h2><p>{{ __('accounting.liabilities_view_date', ['date' => \Carbon\CarbonImmutable::parse($asOfDate)->format('d M Y')]) }} · {{ $scopeName }}</p></div>
            <span class="liabilities-currency">{{ $currency }}</span>
        </div>

        @if($section === 'loans')
            @if($loans->isEmpty())
                <div class="liabilities-empty"><i class="bi bi-bank" aria-hidden="true"></i><h3>{{ __('accounting.loan_register_empty') }}</h3><p>{{ __('accounting.liabilities_empty_hint') }}</p>@if($canManage)<a class="btn btn-primary" href="{{ route('tenant.accounting.liabilities.create') }}">{{ __('accounting.record_loan') }}</a>@endif</div>
            @else
                <div class="liabilities-table-scroll"><table class="table liabilities-table align-middle mb-0">
                    <thead><tr><th>{{ __('accounting.loan_lender') }}</th><th class="text-end">{{ __('accounting.loan_principal_remaining') }}</th><th>{{ __('accounting.liabilities_next_payment') }}</th><th class="text-end">{{ __('accounting.loan_overdue') }}</th><th>{{ __('accounting.status') }}</th><th class="text-end">{{ __('accounting.actions') }}</th></tr></thead>
                    <tbody>@foreach($loans as $loan)
                        @php
                            $summary = $loanSummaries[$loan->id];
                            $remaining = (float) $summary['principalRemaining'];
                            $isPaid = (float) $summary['totalRemaining'] <= 0.005;
                            $isOverdue = (float) $summary['overdueAmount'] > 0.005;
                            $next = $summary['rows']->firstWhere('remaining', '>', 0);
                            $progress = (float) $loan->principal > 0 ? max(0, min(100, (int) round((1 - $remaining / (float) $loan->principal) * 100))) : 0;
                            $loanUrl = route('tenant.accounting.liabilities.show', ['loan' => $loan, 'as_of_date' => $asOfDate]);
                        @endphp
                        <tr>
                            <td><a class="liabilities-lender" href="{{ $loanUrl }}">{{ $loan->lender }}</a><div class="liabilities-meta">{{ $branches->firstWhere('id', $loan->branch_id)?->name ?? __('accounting.loan_scope_company') }}@if($loan->reference) · {{ $loan->reference }}@endif</div><div class="liabilities-meta">@if($loan->fixed_interest_amount !== null){{ __('accounting.loan_fixed_interest_summary', ['amount' => number_format((float) $loan->fixed_interest_amount, 2), 'currency' => $currency]) }}@else{{ $loan->interest_rate }}%@endif · {{ __('accounting.loan_'.$loan->frequency) }}</div></td>
                            <td class="text-end"><strong class="liabilities-money">{{ number_format($remaining, 2) }}</strong><div class="liabilities-progress" role="progressbar" aria-label="{{ __('accounting.loan_repayment_progress') }}" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $progress }}%"></span></div><div class="liabilities-meta">{{ __('accounting.liabilities_percent_repaid', ['percent' => $progress]) }}</div></td>
                            <td>@if($next)<span class="{{ $isOverdue ? 'text-danger fw-semibold' : '' }}">{{ $next->installment->due_on->format('d M Y') }}</span><div class="liabilities-meta">{{ number_format($next->remaining / 100, 2) }} {{ $currency }}</div>@else<span class="text-body-secondary">—</span>@endif</td>
                            <td class="text-end"><span class="liabilities-money {{ $isOverdue ? 'text-danger' : 'text-body-secondary' }}">{{ number_format($summary['overdueAmount'], 2) }}</span></td>
                            <td><span class="liabilities-status liabilities-tone-{{ $isPaid ? 'success' : ($isOverdue ? 'danger' : 'primary') }}"><span aria-hidden="true"></span>{{ __('accounting.'.($isPaid ? 'loan_paid' : ($isOverdue ? 'loan_overdue' : 'loan_upcoming'))) }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2 align-items-center">
                                    <a class="btn btn-sm {{ $canManage && !$isPaid ? 'btn-primary' : 'btn-outline-secondary' }} text-nowrap" href="{{ $loanUrl }}">{{ $canManage && !$isPaid ? __('accounting.liabilities_view_pay') : __('accounting.liabilities_view_details') }}<i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                                    @if($canManage && $loan->payments->isEmpty())
                                        <a class="btn btn-sm btn-outline-secondary text-nowrap" href="{{ route('tenant.accounting.liabilities.edit', $loan) }}"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>{{ __('accounting.loan_amend') }}</a>
                                        <button type="button" class="btn btn-sm btn-outline-danger text-nowrap" data-bs-toggle="modal" data-bs-target="#deleteLoan-{{ $loan->id }}">{{ __('accounting.loan_delete') }}</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
                @if($canManage)
                    @foreach($loans as $loan)
                        @if($loan->payments->isEmpty())
                            <div class="modal fade" id="deleteLoan-{{ $loan->id }}" tabindex="-1" aria-labelledby="deleteLoanLabel-{{ $loan->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                                    <form method="POST" action="{{ route('tenant.accounting.liabilities.destroy', $loan) }}">
                                        @csrf @method('DELETE')
                                        <div class="modal-header"><h2 class="modal-title fs-5" id="deleteLoanLabel-{{ $loan->id }}">{{ __('accounting.loan_delete') }}: {{ $loan->lender }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('accounting.cancel') }}"></button></div>
                                        <div class="modal-body"><p>{{ __('accounting.loan_cancel_confirm') }}</p><label for="deleteLoanReason-{{ $loan->id }}" class="form-label">{{ __('accounting.loan_correction_reason') }} *</label><input id="deleteLoanReason-{{ $loan->id }}" name="reason" class="form-control" maxlength="1000" required></div>
                                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button><button type="submit" class="btn btn-danger">{{ __('accounting.loan_delete') }}</button></div>
                                    </form>
                                </div></div>
                            </div>
                        @endif
                    @endforeach
                @endif
                <div class="liabilities-table-footer"><span>{{ __('accounting.liabilities_showing_loans', ['from' => $loans->firstItem(), 'to' => $loans->lastItem(), 'total' => $loans->total()]) }}</span>@if($loans->hasPages()){{ $loans->appends(['section' => 'loans'])->links() }}@endif</div>
            @endif
        @elseif($section === 'accounts')
            <div class="liabilities-table-scroll"><table class="table liabilities-table align-middle mb-0">
                <thead><tr><th>{{ __('accounting.code') }}</th><th>{{ __('accounting.loan_liability_account') }}</th><th class="text-end">{{ __('accounting.liability_balance') }} ({{ $currency }})</th>@if($canViewLedger)<th class="text-end">{{ __('accounting.actions') }}</th>@endif</tr></thead>
                <tbody>@forelse($balances as $row)<tr><td><span class="liabilities-account-code">{{ $row->account->code }}</span></td><td class="fw-semibold">{{ $row->account->name }}</td><td class="text-end liabilities-money">{{ number_format($row->balance, 2) }}</td>@if($canViewLedger)<td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.accounting.ledger.index', ['account_id' => $row->account->id, 'branch_id' => $branchId, 'to_date' => $asOfDate]) }}">{{ __('accounting.general_ledger') }}</a></td>@endif</tr>
                @empty<tr><td colspan="{{ $canViewLedger ? 4 : 3 }}" class="liabilities-empty-cell">{{ __('accounting.no_liabilities') }}</td></tr>@endforelse</tbody>
                @if($balances->isNotEmpty())<tfoot><tr><th colspan="2">{{ __('accounting.total_liabilities') }}</th><th class="text-end">{{ number_format($totalLiabilitiesBalance, 2) }} {{ $currency }}</th>@if($canViewLedger)<th></th>@endif</tr></tfoot>@endif
            </table></div>
        @else
            <div class="liabilities-table-scroll"><table class="table liabilities-table align-middle mb-0">
                <thead><tr><th>{{ __('accounting.entry_date') }}</th><th>{{ __('accounting.entry_number') }}</th><th>{{ __('accounting.description') }}</th><th>{{ __('accounting.branch') }}</th><th class="text-end">{{ __('accounting.liability_movement') }} ({{ $currency }})</th></tr></thead>
                <tbody>@forelse($entries as $entry)
                    @php($movement = $entry->lines->filter(fn ($line) => ($line->account?->type instanceof \BackedEnum ? $line->account->type->value : (string) $line->account?->type) === 'liability')->sum(fn ($line) => (float) $line->credit - (float) $line->debit))
                    <tr><td class="text-nowrap">{{ $entry->entry_date->format('d M Y') }}</td><td>@if($canViewJournals)<a class="liabilities-lender" href="{{ route('tenant.accounting.journals.show', $entry) }}">{{ $entry->entry_number }}</a>@else{{ $entry->entry_number }}@endif</td><td>{{ $entry->description }}</td><td>{{ $entry->branch?->name ?? __('accounting.all_branches') }}</td><td class="text-end liabilities-money {{ $movement > 0 ? 'text-primary' : 'text-success' }}">{{ $movement > 0 ? '+' : '' }}{{ number_format($movement, 2) }}</td></tr>
                @empty<tr><td colspan="5" class="liabilities-empty-cell">{{ __('accounting.no_journals') }}</td></tr>@endforelse</tbody>
            </table></div>
            @if($entries->hasPages())<div class="liabilities-table-footer justify-content-end">{{ $entries->appends(['section' => 'history'])->links() }}</div>@endif
        @endif
    </section>
</div>
@endsection
