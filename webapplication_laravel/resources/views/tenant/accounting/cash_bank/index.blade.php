@extends('layouts.business')
@section('title', __('accounting.cash_bank'))
@include('tenant.accounting.cash_bank.styles')
@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $icons = ['cash' => 'bi-cash-stack', 'bank' => 'bi-bank', 'mobile' => 'bi-phone'];
    $transferAccounts = $transferAccounts ?? $rows;
    $offsetAccounts = $offsetAccounts ?? collect();
    $recentMovements = $recentMovements ?? collect();
    $canViewJournals = $canViewJournals ?? $canManage;
    $priorityOffsets = $offsetAccounts->filter(fn ($a) => in_array($a->code, ['5280', '3100', '4110'], true));
    $otherOffsets = $offsetAccounts->reject(fn ($a) => in_array($a->code, ['5280', '3100', '4110'], true));
@endphp
<div class="coa-page cb-simple-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">{{ __('accounting.module') }}</div>
            <h1>{{ __('accounting.cash_bank') }}</h1>
            <p>{{ __('accounting.cb_simple_intro') }}</p>
        </div>
        @if($canManage)
            <div class="cb-header-actions">
                @if($isOwner && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReconcileCashBank(auth()->user()))
                    <a class="coa-button" href="{{ route('tenant.accounting.cash-bank.initial-balance.index', $branchId ? ['branch_id' => $branchId] : []) }}">{{ __('initial_cash.title') }}</a>
                @endif
                @if($isOwner)@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageCashBank(auth()->user()))<a href="{{ route('tenant.accounting.cash-bank.mapping') }}" class="coa-button coa-button-primary"><i class="bi bi-diagram-3" aria-hidden="true"></i>{{ __('accounting.cb_simple_setup') }}</a>@endif@endif
                @if($transferAccounts->count() >= 2)
                    <button type="button" class="coa-button" data-bs-toggle="modal" data-bs-target="#cbTransferModal"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>{{ __('accounting.cash_bank_transfer_btn') }}</button>
                @endif
            </div>
        @endif
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <div class="cb-summary">
        <div class="coa-panel cb-stat cb-stat-total"><div class="cb-stat-label">{{ __('accounting.cash_bank_total') }}<i class="bi bi-wallet2" aria-hidden="true"></i></div><strong class="{{ $totalPosition < 0 ? 'cb-negative' : '' }}">{{ number_format($totalPosition, 2) }}</strong><small>{{ $currency }} · {{ __('accounting.cash_bank_book_balance') }}</small></div>
        @foreach($icons as $type => $icon)
            <div class="coa-panel cb-stat"><div class="cb-stat-label">{{ __('accounting.cash_bank_type_'.$type) }}<i class="bi {{ $icon }}" aria-hidden="true"></i></div><strong class="{{ $totals[$type] < 0 ? 'cb-negative' : '' }}">{{ number_format($totals[$type], 2) }}</strong><small>{{ $currency }}</small></div>
        @endforeach
    </div>

    <details class="coa-panel cb-disclosure mb-3" id="cb-filters-panel" @if($branchId || $selectedType || $companyOnly || request()->filled('as_of_date')) open @endif>
        <summary><span><i class="bi bi-funnel" aria-hidden="true"></i> {{ __('accounting.cb_simple_filters') }}</span><span class="cb-disclosure-meta">{{ $asOfDate }} <i class="bi bi-chevron-down" aria-hidden="true"></i></span></summary>
        <form method="GET" class="cb-filters" action="{{ route('tenant.accounting.cash-bank.index') }}">
            <div><label for="cb-date" class="form-label">{{ __('accounting.as_of_date') }}</label><input id="cb-date" type="date" name="as_of_date" value="{{ $asOfDate }}" class="form-control" required></div>
            @if($branches->count() > 1)
                <div><label for="cb-branch" class="form-label">{{ __('accounting.branch') }}</label><select id="cb-branch" name="branch_id" class="form-select">@if($isOwner || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="">{{ __('accounting.all_branches') }}</option>@endif@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            @elseif($branchId)
                <input type="hidden" name="branch_id" value="{{ $branchId }}">
            @endif
            <div><label for="cb-type" class="form-label">{{ __('accounting.cash_bank_type') }}</label><select id="cb-type" name="type" class="form-select"><option value="">{{ __('accounting.cash_bank_all_types') }}</option>@foreach($icons as $type => $icon)<option value="{{ $type }}" @selected($selectedType === $type)>{{ __('accounting.cash_bank_type_'.$type) }}</option>@endforeach</select></div>
            @if($isOwner)<div><label for="cb-scope" class="form-label">{{ __('accounting.cash_bank_scope') }}</label><select id="cb-scope" name="scope" class="form-select"><option value="all">{{ __('accounting.cash_bank_scope_all') }}</option><option value="company" @selected($companyOnly)>{{ __('accounting.cash_bank_company_unallocated') }}</option></select></div>@endif
            <div class="cb-filter-actions"><button type="submit" class="coa-button coa-button-primary">{{ __('accounting.journal_filter') }}</button>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCashBank(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.cash-bank.index') }}">{{ __('accounting.journal_reset') }}</a>@endif</div>
        </form>
    </details>

    @if($isOwner && $canManage && !$rows->contains(fn ($row) => $row->metadata?->sharing_configured))
        <div class="cb-setup-prompt">
            <i class="bi bi-diagram-3 fs-4" aria-hidden="true"></i>
            <div><strong>{{ __('accounting.cb_simple_start') }}</strong><p>{{ __('accounting.cb_simple_start_hint') }}</p></div>
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageCashBank(auth()->user()))<a href="{{ route('tenant.accounting.cash-bank.mapping') }}" class="coa-button coa-button-primary">{{ __('accounting.cb_simple_setup') }}</a>@endif
        </div>
    @endif

    <section class="coa-panel fy-section" aria-labelledby="cb-your-accounts">
        <div class="coa-panel-heading cb-title">
            <div><h2 id="cb-your-accounts">{{ __('accounting.cb_simple_accounts') }}</h2><p>{{ __('accounting.cb_simple_accounts_hint') }}</p></div>
            @if($canManage)<a href="{{ route('tenant.accounting.cash-bank.create') }}" class="coa-button"><i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('accounting.cb_simple_add') }}</a>@endif
        </div>
        <div class="cb-account-list">
            @forelse($rows as $row)
                @php
                    $accountActive = $row->account->is_active && (!$row->metadata || $row->metadata->is_active);
                    $canEditRow = $canManage && ($isOwner || $row->metadata?->branch_id);
                    $editUrl = $row->metadata ? route('tenant.accounting.cash-bank.edit', $row->metadata) : route('tenant.accounting.cash-bank.create', ['account_id' => $row->account->id]);
                @endphp
                <article class="cb-simple-account">
                    <div class="cb-account-main">
                        <div class="cb-account"><span class="cb-icon"><i class="bi {{ $icons[$row->type] }}" aria-hidden="true"></i></span><div><strong>{{ $row->name }}</strong><div class="cb-subtext">{{ __('accounting.cash_bank_type_'.$row->type) }} @if(!$accountActive) · {{ __('accounting.cash_bank_inactive') }} @endif</div></div></div>
                        <div class="cb-account-access">
                            @if($isOwner && $row->metadata?->sharing_configured)
                                <span class="cb-access-label">{{ $row->metadata->allowedBranches->count() > 1 ? __('accounting.cb_simple_shared') : __('accounting.branch') }}</span>
                                <div>{{ $row->metadata->allowedBranches->pluck('name')->implode(', ') }}</div>
                            @elseif($isOwner && $canEditRow)
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageCashBank(auth()->user()))<a href="{{ in_array($row->type, ['bank', 'mobile'], true) ? route('tenant.accounting.cash-bank.mapping') : $editUrl }}" class="cb-setup-link"><i class="bi bi-gear me-1" aria-hidden="true"></i>{{ __('accounting.cb_simple_setup_needed') }}</a>@endif
                            @else
                                <span class="cb-access-label">{{ __('accounting.cash_bank_responsibility') }}</span>
                                <div>{{ $row->metadata?->branch?->name ?? __('accounting.cash_bank_shared') }}</div>
                            @endif
                        </div>
                        <div class="cb-account-amount"><span>{{ __('accounting.cash_bank_book_balance') }}</span><strong class="{{ $row->balance < 0 ? 'cb-negative' : '' }}">{{ number_format($row->balance, 2) }} <small>{{ $currency }}</small></strong></div>
                        @if($canTransfer && $accountActive && $transferAccounts->count() >= 2)
                            <button type="button" class="coa-button js-cb-open-transfer" data-bs-toggle="modal" data-bs-target="#cbTransferModal" data-from-id="{{ $row->account->id }}"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>{{ __('accounting.cb_simple_transfer') }}</button>
                        @endif
                    </div>
                    <details class="cb-account-details">
                        <summary>{{ __('accounting.cb_simple_more') }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <div class="cb-account-expanded">
                            <div class="cb-subtext">
                                <span>{{ $row->account->code }} · {{ $row->account->name }}</span>
                                @if($row->metadata?->institution)<span>{{ $row->metadata->institution }} {{ $row->metadata->maskedNumber() }}</span>@endif
                                @if($isOwner && $row->metadata?->sharing_configured)<span>{{ __('accounting.sharing_funds_owner') }}: {{ $row->metadata->ownerBranch?->name ?? __('accounting.sharing_company') }}</span>@endif
                            </div>
                            <div class="cb-header-actions">
                                @if($canReconcile && $accountActive)
                                    <button type="button" class="coa-button js-cb-open-reconcile" data-bs-toggle="modal" data-bs-target="#cbReconcileModal" data-account-id="{{ $row->account->id }}" data-book-balance="{{ number_format((float) $row->balance, 2, '.', '') }}"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('accounting.cb_simple_check_balance') }}</button>
                                @endif
                                @if($canViewLedger && !$companyOnly)@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLedger(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.ledger.index', ['account_id' => $row->account->id, 'to_date' => $asOfDate, 'branch_id' => $branchId]) }}">{{ __('accounting.general_ledger') }}</a>@endif@endif
                                @if($canEditRow)<a class="coa-button" href="{{ $editUrl }}">{{ $row->metadata ? __('accounting.edit') : __('accounting.cash_bank_link') }}</a>@endif
                            </div>
                        </div>
                    </details>
                </article>
            @empty
                <p class="text-center p-4 text-muted mb-0">{{ __('accounting.cash_bank_empty') }}</p>
            @endforelse
        </div>
        <div class="cb-list-total"><span>{{ __('accounting.cash_bank_total') }}</span><strong>{{ number_format($totalPosition, 2) }} {{ $currency }}</strong></div>
    </section>

    <details class="cb-balance-help mb-3"><summary><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('accounting.cb_simple_balance_help') }}</summary><p>{{ __('accounting.cash_bank_book_hint') }}</p></details>
    <details class="coa-panel cb-disclosure mb-3" id="cb-branch-breakdown">
        <summary><span><i class="bi bi-buildings" aria-hidden="true"></i> {{ __('accounting.cash_bank_branch_position') }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
        <p class="cb-details-hint">{{ __('accounting.cash_bank_branch_hint') }}</p>
        <div class="fy-table-scroll"><table class="fy-table"><thead><tr><th>{{ __('accounting.branch') }}</th>@foreach($icons as $type => $icon)<th class="cb-number">{{ __('accounting.cash_bank_type_'.$type) }}</th>@endforeach<th class="cb-number">{{ __('accounting.cash_bank_total') }} ({{ $currency }})</th></tr></thead><tbody>
        @forelse($branchRows as $branch)<tr><td>{{ $branch->name }}</td>@foreach($icons as $type => $icon)<td class="cb-number">{{ number_format($branch->values[$type], 2) }}</td>@endforeach<td class="cb-number fw-semibold">{{ number_format($branch->total, 2) }}</td></tr>@empty<tr><td colspan="5" class="text-center py-4 fy-muted">{{ __('accounting.no_ledger_movements') }}</td></tr>@endforelse
        </tbody><tfoot><tr><th>{{ __('accounting.cash_bank_total') }}</th>@foreach($icons as $type => $icon)<th class="cb-number">{{ number_format($totals[$type], 2) }}</th>@endforeach<th class="cb-number">{{ number_format($totalPosition, 2) }}</th></tr></tfoot></table></div>
    </details>
    <section class="coa-panel mb-3" aria-labelledby="cb-transfer-history">
        <div class="coa-panel-heading cb-title"><h2 id="cb-transfer-history">{{ __('accounting.cash_bank_transfer_history') }}</h2></div>
        <div class="fy-table-scroll"><table class="fy-table">
            <thead><tr><th>{{ __('accounting.date') }}</th><th>{{ __('accounting.entry_number') }}</th><th>{{ __('accounting.cash_bank_transfer_from') }}</th><th>{{ __('accounting.cash_bank_transfer_to') }}</th><th>{{ __('accounting.branch') }}</th><th class="cb-number">{{ __('accounting.amount') }} ({{ $currency }})</th></tr></thead>
            <tbody>
            @forelse($transfers as $transfer)
                <tr>
                    <td>{{ $transfer->entry_date?->format('Y-m-d') }}</td>
                    <td>
                        @if($canViewJournals)<a href="{{ route('tenant.accounting.journals.show', $transfer) }}">{{ $transfer->entry_number }}</a>@else{{ $transfer->entry_number }}@endif
                        @if($transfer->reference)<div class="cb-subtext">{{ $transfer->reference }}</div>@endif
                        @if($transfer->description)<div class="cb-subtext">{{ $transfer->description }}</div>@endif
                    </td>
                    <td>@foreach($transfer->lines->where('credit', '>', 0) as $line)<div>{{ $line->account?->name }}</div>@endforeach</td>
                    <td>@foreach($transfer->lines->where('debit', '>', 0) as $line)<div>{{ $line->account?->name }}</div>@endforeach</td>
                    <td>{{ $transfer->branch?->name ?? __('accounting.cash_bank_company_unallocated') }}</td>
                    <td class="cb-number fw-semibold">{{ number_format((float) $transfer->total_debit, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-4 fy-muted">{{ __('accounting.cash_bank_no_transfers') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3">{{ $transfers->links() }}</div>
    </section>
    <details class="coa-panel cb-disclosure" id="cb-recent-activity">
        <summary><span><i class="bi bi-clock-history" aria-hidden="true"></i> {{ __('accounting.cb_simple_recent') }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
        <div class="fy-table-scroll"><table class="fy-table"><thead><tr><th>{{ __('accounting.date') }}</th><th>{{ __('accounting.entry_number') }}</th><th>{{ __('accounting.description') }}</th><th>{{ __('accounting.branch') }}</th><th class="cb-number">{{ __('accounting.amount') }} ({{ $currency }})</th><th>{{ __('accounting.actions') }}</th></tr></thead><tbody>
        @forelse($recentMovements as $movement)
            <tr>
                <td>{{ $movement->entry_date?->format('Y-m-d') }}</td>
                <td><strong>{{ $movement->entry_number }}</strong>@if($movement->reference)<div class="cb-subtext">{{ $movement->reference }}</div>@endif</td>
                <td>
                    <div>{{ $movement->description }}</div>
                    <div class="cb-subtext">
                        @foreach($movement->lines as $line)
                            <span class="me-2">{{ $line->account?->code }} {{ $line->account?->name }}: {{ $line->debit > 0 ? 'Dr '.number_format((float) $line->debit, 2) : 'Cr '.number_format((float) $line->credit, 2) }}</span>
                        @endforeach
                    </div>
                </td>
                <td>{{ $movement->branch?->name ?? __('accounting.cash_bank_company_unallocated') }}</td>
                <td class="cb-number fw-semibold">{{ number_format((float) $movement->total_debit, 2) }}</td>
                <td><div class="fy-actions">
                    @if($canViewJournals)
                        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.show', $movement) }}">{{ __('accounting.view_journal') }}</a>@endif
                        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" target="_blank" href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => $movement, 'print' => 1]) }}"><i class="bi bi-printer" aria-hidden="true"></i>{{ __('accounting.print_receipt') }}</a>@endif
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center py-4 fy-muted">{{ __('accounting.cash_bank_no_recent_movements') }}</td></tr>
        @endforelse
        </tbody></table></div>
    </details>
</div>

@if(($canTransfer || $canReconcile) && $transferAccounts->isNotEmpty())
@if($canTransfer)
<div class="modal fade" id="cbTransferModal" tabindex="-1" aria-labelledby="cbTransferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('tenant.accounting.cash-bank.transfer') }}">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="cbTransferModalLabel"><i class="bi bi-arrow-left-right me-2 text-primary"></i>{{ __('accounting.cash_bank_transfer_title') }}</h5>
                        <p class="text-muted small mb-0">{{ __('accounting.cash_bank_transfer_subtitle') }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="cb-transfer-from" class="form-label fw-semibold">{{ __('accounting.cash_bank_transfer_from') }} *</label>
                            <select id="cb-transfer-from" name="from_account_id" class="form-select" required>
                                @foreach($transferAccounts as $accRow)
                                    <option value="{{ $accRow->account->id }}">
                                        {{ $accRow->account->code }} — {{ $accRow->name }} ({{ number_format((float) $accRow->balance, 2) }} {{ $currency }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="cb-transfer-to" class="form-label fw-semibold">{{ __('accounting.cash_bank_transfer_to') }} *</label>
                            <select id="cb-transfer-to" name="to_account_id" class="form-select" required>
                                @foreach($transferAccounts as $idx => $accRow)
                                    <option value="{{ $accRow->account->id }}" @selected($idx === 1)>
                                        {{ $accRow->account->code }} — {{ $accRow->name }} ({{ number_format((float) $accRow->balance, 2) }} {{ $currency }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="cb-transfer-amount" class="form-label fw-semibold">{{ __('accounting.cash_bank_transfer_amount') }} ({{ $currency }}) *</label>
                            <input id="cb-transfer-amount" type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label for="cb-transfer-date" class="form-label fw-semibold">{{ __('accounting.cash_bank_transfer_date') }} *</label>
                            <input id="cb-transfer-date" type="date" name="transfer_date" value="{{ $asOfDate }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label for="cb-transfer-branch" class="form-label fw-semibold">{{ __('accounting.branch') }} @if(!$isOwner)*@endif</label>
                            <select id="cb-transfer-branch" name="branch_id" class="form-select" @required(!$isOwner)>
                                @if($isOwner)<option value="">{{ __('accounting.cash_bank_shared') }}</option>@endif
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((int) ($branchId ?: auth()->user()->branch_id) === (int) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="cb-transfer-ref" class="form-label">{{ __('accounting.cash_bank_transfer_reference') }}</label>
                            <input id="cb-transfer-ref" type="text" name="reference" class="form-control" maxlength="120" placeholder="DEP-001 / Bank Slip">
                        </div>
                        <div class="col-md-7">
                            <label for="cb-transfer-desc" class="form-label">{{ __('accounting.cash_bank_transfer_note') }}</label>
                            <input id="cb-transfer-desc" type="text" name="description" class="form-control" maxlength="500" placeholder="{{ __('accounting.optional') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="coa-button" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button>
                    <button type="submit" class="coa-button coa-button-primary"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('accounting.cash_bank_transfer_submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endif
@if($canReconcile)
<div class="modal fade" id="cbReconcileModal" tabindex="-1" aria-labelledby="cbReconcileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('tenant.accounting.cash-bank.reconcile') }}">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold" id="cbReconcileModalLabel"><i class="bi bi-check2-circle me-2 text-primary"></i>{{ __('accounting.cash_bank_reconcile_title') }}</h5>
                        <p class="text-muted small mb-0">{{ __('accounting.cash_bank_reconcile_subtitle') }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="cb-reconcile-account" class="form-label fw-semibold">{{ __('accounting.cash_bank_reconcile_account') }} *</label>
                            <select id="cb-reconcile-account" name="account_id" class="form-select" required>
                                @foreach($transferAccounts as $accRow)
                                    <option value="{{ $accRow->account->id }}" data-book="{{ number_format((float) $accRow->balance, 2, '.', '') }}">
                                        {{ $accRow->account->code }} — {{ $accRow->name }} ({{ number_format((float) $accRow->balance, 2) }} {{ $currency }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="cb-reconcile-date" class="form-label fw-semibold">{{ __('accounting.cash_bank_reconcile_date') }} *</label>
                            <input id="cb-reconcile-date" type="date" name="reconcile_date" value="{{ $asOfDate }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted">{{ __('accounting.cash_bank_reconcile_book') }} ({{ $currency }})</label>
                            <input id="cb-reconcile-book-display" type="text" class="form-control bg-light fw-semibold" readonly value="{{ number_format((float) ($transferAccounts->first()->balance ?? 0), 2) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="cb-reconcile-actual" class="form-label fw-semibold">{{ __('accounting.cash_bank_reconcile_actual') }} ({{ $currency }}) *</label>
                            <input id="cb-reconcile-actual" type="number" step="0.01" name="actual_balance" class="form-control fw-semibold" required value="{{ number_format((float) ($transferAccounts->first()->balance ?? 0), 2, '.', '') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted">{{ __('accounting.cash_bank_reconcile_variance') }}</label>
                            <div class="cb-variance-box">
                                <span class="small text-muted">{{ $currency }}</span>
                                <strong id="cb-reconcile-variance-display">0.00</strong>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <label for="cb-reconcile-offset" class="form-label fw-semibold">{{ __('accounting.cash_bank_reconcile_offset') }} *</label>
                            <select id="cb-reconcile-offset" name="offset_account_id" class="form-select" required>
                                @if($priorityOffsets->isNotEmpty())
                                    <optgroup label="★ {{ __('accounting.payables_priority_mapped_group') }}">
                                        @foreach($priorityOffsets as $offset)
                                            <option value="{{ $offset->id }}" @selected($offset->code === '5280')>{{ $offset->code }} — {{ $offset->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                <optgroup label="{{ __('accounting.payables_other_accounts_group') }}">
                                    @foreach($otherOffsets as $offset)
                                        <option value="{{ $offset->id }}">{{ $offset->code }} — {{ $offset->name }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                            <div class="cb-form-hint">{{ __('accounting.cash_bank_reconcile_offset_hint') }}</div>
                        </div>
                        <div class="col-md-4">
                            <label for="cb-reconcile-branch" class="form-label fw-semibold">{{ __('accounting.branch') }} @if(!$isOwner)*@endif</label>
                            <select id="cb-reconcile-branch" name="branch_id" class="form-select" @required(!$isOwner)>
                                @if($isOwner)<option value="">{{ __('accounting.cash_bank_shared') }}</option>@endif
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((int) ($branchId ?: auth()->user()->branch_id) === (int) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="cb-reconcile-ref" class="form-label">{{ __('accounting.cash_bank_transfer_reference') }}</label>
                            <input id="cb-reconcile-ref" type="text" name="reference" class="form-control" maxlength="120" placeholder="RECON-{{ now()->format('Ymd') }}">
                        </div>
                        <div class="col-md-7">
                            <label for="cb-reconcile-desc" class="form-label">{{ __('accounting.description') }}</label>
                            <input id="cb-reconcile-desc" type="text" name="description" class="form-control" maxlength="500" placeholder="{{ __('accounting.optional') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="coa-button" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button>
                    <button type="submit" class="coa-button coa-button-primary"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('accounting.cash_bank_reconcile_submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endif
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fromSelect = document.getElementById('cb-transfer-from');
    const toSelect = document.getElementById('cb-transfer-to');

    document.querySelectorAll('.js-cb-open-transfer').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const fromId = btn.getAttribute('data-from-id');
            if (fromSelect && fromId) {
                fromSelect.value = fromId;
                if (toSelect && toSelect.value === fromId) {
                    const alt = Array.from(toSelect.options).find(opt => opt.value !== fromId);
                    if (alt) toSelect.value = alt.value;
                }
            }
        });
    });

    const recSelect = document.getElementById('cb-reconcile-account');
    const recBook = document.getElementById('cb-reconcile-book-display');
    const recActual = document.getElementById('cb-reconcile-actual');
    const recVar = document.getElementById('cb-reconcile-variance-display');

    function updateVariance() {
        if (!recSelect || !recActual || !recVar) return;
        const opt = recSelect.options[recSelect.selectedIndex];
        const book = parseFloat(opt ? opt.getAttribute('data-book') : '0') || 0;
        const actual = parseFloat(recActual.value) || 0;
        const diff = actual - book;
        if (recBook) {
            recBook.value = book.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        const sign = diff > 0.004 ? '+' : '';
        recVar.textContent = sign + diff.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        recVar.classList.toggle('cb-negative', diff < -0.004);
    }

    if (recSelect) {
        recSelect.addEventListener('change', function () {
            const opt = recSelect.options[recSelect.selectedIndex];
            if (opt && recActual) {
                recActual.value = opt.getAttribute('data-book') || '0.00';
            }
            updateVariance();
        });
    }
    if (recActual) {
        recActual.addEventListener('input', updateVariance);
    }

    document.querySelectorAll('.js-cb-open-reconcile').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const accId = btn.getAttribute('data-account-id');
            const book = btn.getAttribute('data-book-balance') || '0.00';
            if (recSelect && accId) {
                recSelect.value = accId;
            }
            if (recActual) {
                recActual.value = book;
            }
            updateVariance();
        });
    });
});
</script>
@endpush
@endif
@endsection
