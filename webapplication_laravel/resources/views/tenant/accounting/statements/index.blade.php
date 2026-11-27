@extends('layouts.business')
@section('title', __('accounting.financial_statements'))
@include('tenant.accounting.statements.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<div class="coa-page" id="statements-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">
                <span>{{ __('accounting.module') }}</span>
                <span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span>
            </div>
            <h1>{{ __('accounting.financial_statements') }}</h1>
            <p>{{ __('accounting.statements_intro') }}</p>
        </div>
        <div class="fy-actions">
            @if(auth()->user()->isBusinessOwner() && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReconcileCashBank(auth()->user()))
                <a class="coa-button" href="{{ route('tenant.accounting.cash-bank.initial-balance.index', $branchId ? ['branch_id' => $branchId] : []) }}">{{ __('initial_cash.title') }}</a>
            @endif
            @if(auth()->user()->isBusinessOwner() && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageJournals(auth()->user()))
                <a class="coa-button" href="{{ route('tenant.accounting.statements.inventory-reconciliation.index', $branchId ? ['branch_id' => $branchId] : []) }}">
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i>{{ __('inventory_reconciliation.title') }}
                </a>
            @endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.statements.trial-balance', request()->query()) }}">
                <i class="bi bi-sliders2-vertical" aria-hidden="true"></i>{{ __('accounting.trial_balance') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button" target="_blank" href="{{ route('tenant.accounting.statements.pdf', request()->query() + ['print' => 1]) }}">
                <i class="bi bi-printer" aria-hidden="true"></i>{{ __('accounting.print_statement') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.statements.pdf', request()->query() + ['download' => 1]) }}">
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>{{ __('accounting.download_receipt_pdf') }}
            </a>@endif
        </div>
    </header>

    <section class="coa-panel fy-section">
        <form method="GET" action="{{ route('tenant.accounting.statements.index') }}" class="p-3">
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
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">{{ __('accounting.starts_on') }}</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">{{ __('accounting.ends_on') }}</label>
                    <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">{{ __('accounting.branch') }}</label>
                    <select name="branch_id" class="form-select">
                        @if(auth()->user()->isBusinessOwner() || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="">{{ __('accounting.all_branches') }}</option>@endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <button type="submit" class="coa-button coa-button-primary w-100">
                        <i class="bi bi-funnel" aria-hidden="true"></i>Filter
                    </button>
                </div>
            </div>
            <div class="statement-options">
                <input type="hidden" name="include_zero_balances" value="0">
                <label for="statement-show-zero">
                    <input id="statement-show-zero" type="checkbox" name="include_zero_balances" value="1" @checked($includeZeroBalances)>
                    {{ __('accounting.show_zero_balance_accounts') }}
                </label>
            </div>
        </form>
    </section>

    <div class="fy-stats">
        <div class="coa-panel fy-stat">
            <span class="fy-muted">{{ __('accounting.gross_profit') }}</span>
            <strong class="{{ $grossProfit < 0 ? 'statement-negative' : 'statement-positive' }}">{{ number_format((float) $grossProfit, 2) }} {{ $currency }}</strong>
        </div>
        <div class="coa-panel fy-stat">
            <span class="fy-muted">{{ __('accounting.net_profit_loss') }}</span>
            <strong class="{{ $netProfit < 0 ? 'statement-negative' : 'statement-positive' }}">{{ number_format((float) $netProfit, 2) }} {{ $currency }}</strong>
        </div>
        <div class="coa-panel fy-stat">
            <span class="fy-muted">{{ __('accounting.total_assets') }} = {{ __('accounting.total_liabilities_and_equity') }}</span>
            <strong>{{ number_format((float) $totalAssets, 2) }} {{ $currency }}</strong>
            <span class="fy-status {{ $isBalanceSheetBalanced ? 'fy-status-open' : 'fy-status-closed' }} mt-1">
                {{ $isBalanceSheetBalanced ? __('accounting.in_balance') : __('accounting.out_of_balance') }}
            </span>
        </div>
    </div>

    <div class="row g-3">
        <!-- 1. Audited Income Statement (Profit & Loss) -->
        <div class="col-12 col-xl-6">
            <section class="coa-panel h-100">
                <div class="coa-panel-heading border-bottom" style="border-color: var(--coa-line) !important;">
                    <div class="coa-section-title">
                        <span class="coa-section-icon"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                        <div>
                            <h2>{{ __('accounting.income_statement') }}</h2>
                            <p>{{ $fromDate }} — {{ $toDate }}</p>
                        </div>
                    </div>
                </div>
                <div class="fy-table-scroll">
                    <table class="fy-table">
                        <tbody>
                            <tr class="statement-group statement-income">
                                <td colspan="2"><strong><span class="statement-dot" aria-hidden="true"></span>{{ __('accounting.operating_revenue') }}</strong></td>
                            </tr>
                            @forelse($incomeRows as $row)
                                @include('tenant.accounting.statements.account_row', ['row' => $row, 'accountType' => 'income'])
                            @empty
                                <tr><td colspan="2" class="fy-muted">—</td></tr>
                            @endforelse
                            <tr>
                                <td><strong>{{ __('messages.total') }} {{ __('accounting.operating_revenue') }}</strong></td>
                                <td class="text-end fw-bold">{{ number_format((float) $totalIncome, 2) }}</td>
                            </tr>

                            <tr class="statement-group statement-expense">
                                <td colspan="2"><strong><span class="statement-dot" aria-hidden="true"></span>{{ __('accounting.cost_of_sales') }}</strong></td>
                            </tr>
                            @forelse($cogsRows as $row)
                                @include('tenant.accounting.statements.account_row', ['row' => $row, 'accountType' => 'expense'])
                            @empty
                                <tr><td colspan="2" class="fy-muted">—</td></tr>
                            @endforelse
                            <tr>
                                <td><strong>{{ __('accounting.gross_profit') }}</strong></td>
                                <td class="text-end fw-bold">{{ number_format((float) $grossProfit, 2) }}</td>
                            </tr>

                            <tr class="statement-group statement-expense">
                                <td colspan="2"><strong><span class="statement-dot" aria-hidden="true"></span>{{ __('accounting.operating_expenses') }}</strong></td>
                            </tr>
                            @forelse($operatingExpenseRows as $row)
                                @include('tenant.accounting.statements.account_row', ['row' => $row, 'accountType' => 'expense'])
                            @empty
                                <tr><td colspan="2" class="fy-muted">—</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>{{ __('accounting.net_profit_loss') }} ({{ $currency }})</th>
                                <th class="text-end">{{ number_format((float) $netProfit, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        <!-- 2. Balance Sheet (Statement of Financial Position) -->
        <div class="col-12 col-xl-6">
            <section class="coa-panel h-100">
                <div class="coa-panel-heading border-bottom" style="border-color: var(--coa-line) !important;">
                    <div class="coa-section-title">
                        <span class="coa-section-icon"><i class="bi bi-bank" aria-hidden="true"></i></span>
                        <div>
                            <h2>{{ __('accounting.balance_sheet') }}</h2>
                            <p>{{ __('accounting.as_of_date') }}: {{ $toDate }}</p>
                        </div>
                    </div>
                </div>
                <div class="fy-table-scroll">
                    <table class="fy-table">
                        <tbody>
                            <tr class="statement-group statement-asset">
                                <td colspan="2"><strong><span class="statement-dot" aria-hidden="true"></span>{{ __('accounting.asset') }}</strong></td>
                            </tr>
                            @forelse($assetRows->reject(fn ($row) => $row->account->code === '1190') as $row)
                                @include('tenant.accounting.statements.account_row', ['row' => $row, 'accountType' => 'asset'])
                            @empty
                                <tr><td colspan="2" class="fy-muted">—</td></tr>
                            @endforelse
                            <tr>
                                <td><strong>{{ __('accounting.total_assets') }}</strong></td>
                                <td class="text-end fw-bold">{{ number_format((float) $totalAssets, 2) }}</td>
                            </tr>

                            <tr class="statement-group statement-liability">
                                <td colspan="2"><strong><span class="statement-dot" aria-hidden="true"></span>{{ __('accounting.liability') }}</strong></td>
                            </tr>
                            @forelse($liabilityRows as $row)
                                @include('tenant.accounting.statements.account_row', ['row' => $row, 'accountType' => 'liability'])
                            @empty
                                <tr><td colspan="2" class="fy-muted">—</td></tr>
                            @endforelse
                            <tr>
                                <td><strong>{{ __('accounting.total_liabilities') }}</strong></td>
                                <td class="text-end fw-bold">{{ number_format((float) $totalLiabilities, 2) }}</td>
                            </tr>

                            <tr class="statement-group statement-equity">
                                <td colspan="2"><strong><span class="statement-dot" aria-hidden="true"></span>{{ __('accounting.equity') }}</strong></td>
                            </tr>
                            @foreach($equityRows as $row)
                                @include('tenant.accounting.statements.account_row', ['row' => $row, 'accountType' => 'equity'])
                            @endforeach
                            <tr>
                                <td>{{ __('accounting.current_earnings') }}</td>
                                <td class="text-end">{{ number_format((float) $cumulativeNetIncome, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>{{ __('accounting.total_equity') }}</strong></td>
                                <td class="text-end fw-bold">{{ number_format((float) $totalEquity, 2) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>{{ __('accounting.total_liabilities_and_equity') }} ({{ $currency }})</th>
                                <th class="text-end">{{ number_format((float) $totalLiabilitiesAndEquity, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @include('tenant.accounting.statements.inventory_adjustment_note')
            </section>
        </div>
    </div>

    @if(!empty($consolidationBreakdown) && count($consolidationBreakdown['rows']) > 0)
        <div class="mt-4">
            <section class="coa-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom p-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1 d-flex align-items-center gap-2">
                            <i class="bi bi-diagram-3 text-primary"></i>
                            {{ __('accounting.consolidation_breakdown_title') }}
                        </h2>
                        <p class="text-muted small mb-0">{{ __('accounting.consolidation_breakdown_subtitle') }}</p>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-semibold">
                        {{ __('accounting.all_branches') }}
                    </span>
                </div>

                @if(!empty($consolidationBreakdown['has_negative_company_scope']))
                    <div class="p-3 pb-0">
                        <div class="alert alert-warning border-0 d-flex align-items-start gap-2 mb-0 rounded-3">
                            <i class="bi bi-info-circle-fill fs-5 mt-1 text-warning flex-shrink-0"></i>
                            <div class="small">
                                {{ __('accounting.consolidation_negative_company_warning', ['amount' => number_format((float) $consolidationBreakdown['negative_company_amount'], 2) . ' ' . $currency]) }}
                            </div>
                        </div>
                    </div>
                @endif

                <div class="p-3">
                    <div class="table-responsive">
                        <table class="fy-table table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">{{ __('accounting.account') }}</th>
                                    @foreach($consolidationBreakdown['branches'] as $b)
                                        <th class="text-end">{{ $b->name }}</th>
                                    @endforeach
                                    <th class="text-end text-warning-emphasis bg-warning-subtle bg-opacity-10">{{ __('accounting.consolidation_company_scope') }}</th>
                                    <th class="text-end pe-3 bg-light fw-bold">{{ __('accounting.consolidation_consolidated_total') }} ({{ $currency }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($consolidationBreakdown['rows'] as $row)
                                    @continue($row['account']->code === '1190')
                                    <tr>
                                        <td class="ps-3">
                                            <strong>{{ $row['account']->code }}</strong> — {{ $row['account']->name }}
                                            @if($row['is_clearing'])
                                                <span class="badge bg-secondary-subtle text-secondary small ms-1">{{ __('accounting.consolidation_eliminations') }}</span>
                                            @endif
                                        </td>
                                        @foreach($consolidationBreakdown['branches'] as $b)
                                            <td class="text-end">
                                                {{ number_format((float) ($row['branches'][$b->id] ?? 0), 2) }}
                                            </td>
                                        @endforeach
                                        <td class="text-end text-warning-emphasis {{ ($row['company_scope'] ?? 0) < 0 ? 'text-danger fw-semibold' : '' }}">
                                            {{ number_format((float) ($row['company_scope'] ?? 0), 2) }}
                                        </td>
                                        <td class="text-end pe-3 fw-bold bg-light">
                                            {{ number_format((float) $row['total'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    @endif
</div>
@endsection

