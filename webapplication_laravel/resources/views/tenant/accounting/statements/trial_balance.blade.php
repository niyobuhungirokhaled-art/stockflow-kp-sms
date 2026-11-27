@extends('layouts.business')
@section('title', __('accounting.trial_balance'))
@include('tenant.accounting.years.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<div class="coa-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">
                <span>{{ __('accounting.module') }}</span>
                <span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span>
            </div>
            <h1>{{ __('accounting.trial_balance') }}</h1>
            <p>{{ __('accounting.trial_balance_intro') }}</p>
        </div>
        <div class="fy-actions">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.statements.index', request()->query()) }}">
                <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>{{ __('accounting.financial_statements') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button" target="_blank" href="{{ route('tenant.accounting.statements.trial-balance.pdf', request()->query() + ['print' => 1]) }}">
                <i class="bi bi-printer" aria-hidden="true"></i>{{ __('accounting.print_statement') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.statements.trial-balance.pdf', request()->query() + ['download' => 1]) }}">
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>{{ __('accounting.download_receipt_pdf') }}
            </a>@endif
        </div>
    </header>

    <section class="coa-panel fy-section">
        <form method="GET" action="{{ route('tenant.accounting.statements.trial-balance') }}" class="p-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small mb-1">{{ __('accounting.period') }}</label>
                    <select name="period_id" class="form-select">
                        <option value="">—</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $periodId === (int) $p->id)>
                                {{ $p->fiscalYear?->name }} · P{{ $p->period_number }} ({{ $p->starts_on->format('d M Y') }} – {{ $p->ends_on->format('d M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">{{ __('accounting.as_of_date') }}</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1">{{ __('accounting.branch') }}</label>
                    <select name="branch_id" class="form-select">
                        @if(auth()->user()->isBusinessOwner() || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="">{{ __('accounting.all_branches') }}</option>@endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="coa-button coa-button-primary w-100">
                        <i class="bi bi-funnel" aria-hidden="true"></i>Filter
                    </button>
                </div>
            </div>
        </form>
    </section>

    <div class="fy-stats">
        <div class="coa-panel fy-stat">
            <span class="fy-muted">{{ __('accounting.total_debit') }}</span>
            <strong>{{ number_format((float) $totalDebit, 2) }} {{ $currency }}</strong>
        </div>
        <div class="coa-panel fy-stat">
            <span class="fy-muted">{{ __('accounting.total_credit') }}</span>
            <strong>{{ number_format((float) $totalCredit, 2) }} {{ $currency }}</strong>
        </div>
        <div class="coa-panel fy-stat">
            <span class="fy-muted">{{ __('accounting.status') }}</span>
            <strong>
                <span class="fy-status {{ $isBalanced ? 'fy-status-open' : 'fy-status-closed' }}">
                    <i class="bi {{ $isBalanced ? 'bi-check2-circle' : 'bi-exclamation-triangle' }}" aria-hidden="true"></i>
                    {{ $isBalanced ? __('accounting.in_balance') : __('accounting.out_of_balance') }}
                </span>
            </strong>
        </div>
    </div>

    <section class="coa-panel">
        <div class="fy-table-scroll">
            <table class="fy-table">
                <thead>
                    <tr>
                        <th>{{ __('accounting.code') }}</th>
                        <th>{{ __('accounting.name') }}</th>
                        <th>{{ __('accounting.classification') }}</th>
                        <th class="text-end">{{ __('accounting.debit') }} ({{ $currency }})</th>
                        <th class="text-end">{{ __('accounting.credit') }} ({{ $currency }})</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="coa-account-code">{{ $row->account->code }}</td>
                            <td>
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLedger(auth()->user()))<a href="{{ route('tenant.accounting.ledger.index', ['account_id' => $row->account->id, 'to_date' => $asOfDate, 'branch_id' => $branchId]) }}">
                                    {{ $row->account->name }}
                                </a>@endif
                            </td>
                            <td>{{ __('accounting.'.$row->account->type->value) }}</td>
                            <td class="text-end fw-semibold">{{ $row->debit > 0 ? number_format((float) $row->debit, 2) : '—' }}</td>
                            <td class="text-end fw-semibold">{{ $row->credit > 0 ? number_format((float) $row->credit, 2) : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 fy-muted">{{ __('accounting.no_ledger_movements') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">{{ __('messages.total') }}</th>
                        <th class="text-end">{{ number_format((float) $totalDebit, 2) }}</th>
                        <th class="text-end">{{ number_format((float) $totalCredit, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
@endsection

