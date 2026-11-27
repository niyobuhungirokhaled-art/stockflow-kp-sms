@extends('layouts.business')
@section('title', !empty($isBankStatement) ? __('accounting.bank_statement') : __('accounting.general_ledger'))
@include('tenant.accounting.years.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $isBankStatement = $isBankStatement ?? false;
    $reportRoute = $isBankStatement ? 'tenant.accounting.ledger.bank-statement' : 'tenant.accounting.ledger.index';
    $exportUrl = $isBankStatement
        ? route($reportRoute, array_merge(request()->all(), ['export' => 1]))
        : route('tenant.accounting.ledger.excel', request()->all());
@endphp
<div class="coa-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">
                <span>{{ __('accounting.module') }}</span>
                <span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span>
            </div>
            <h1>{{ $isBankStatement ? __('accounting.bank_statement') : __('accounting.general_ledger') }}</h1>
            <p>{{ $isBankStatement ? __('accounting.bank_statement_intro') : __('accounting.ledger_intro') }}</p>
        </div>
        <div class="fy-actions">
            @if($selectedAccount)
                <a class="coa-button text-success border-success-subtle" href="{{ $exportUrl }}">
                    <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>{{ __('messages.export_excel') ?? 'Export Excel' }}
                </a>
            @endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewStatements(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.statements.trial-balance') }}">
                <i class="bi bi-sliders2-vertical" aria-hidden="true"></i>{{ __('accounting.trial_balance') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.journals.index') }}">
                <i class="bi bi-journal-bookmark" aria-hidden="true"></i>{{ __('accounting.journals') }}
            </a>@endif
        </div>
    </header>

    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="coa-panel fy-section">
        <form method="GET" action="{{ route($reportRoute) }}" class="p-3">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small mb-1 fw-bold">
                        {{ __('accounting.name') }}
                        <i class="bi bi-info-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('accounting.ledger_account_tip') }}"></i>
                    </label>
                    @php
                        $groupedAccounts = $accounts->groupBy(fn ($a) => $a->type instanceof \BackedEnum ? $a->type->value : (string) $a->type);
                        $typeOrder = ['asset', 'liability', 'equity', 'income', 'expense'];
                    @endphp
                    <select name="account_id" class="form-select fw-semibold" onchange="this.form.submit()">
                        @foreach($typeOrder as $typeKey)
                            @if(isset($groupedAccounts[$typeKey]) && $groupedAccounts[$typeKey]->isNotEmpty())
                                <optgroup label="{{ __('accounting.type_group_' . $typeKey) }}">
                                    @foreach($groupedAccounts[$typeKey] as $acc)
                                        <option value="{{ $acc->id }}" @selected($selectedAccount && (int) $selectedAccount->id === (int) $acc->id)>
                                            {{ $acc->code }} — {{ $acc->name }} ({{ strtoupper($acc->normal_balance) }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">{{ __('accounting.period') }}</label>
                    <select name="period_id" class="form-select" onchange="this.form.submit()">
                        <option value="">—</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $periodId === (int) $p->id)>
                                {{ $p->fiscalYear?->name }} · P{{ $p->period_number }} ({{ $p->starts_on->format('M Y') }})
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
                    <select name="branch_id" class="form-select" onchange="this.form.submit()">
                        @if(auth()->user()->isBusinessOwner() || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="">{{ __('accounting.all_branches') }}</option>@endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center pt-2 gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="include_reversed" name="include_reversed" value="1" @checked($includeReversed) onchange="this.form.submit()">
                            <label class="form-check-label small" for="include_reversed">{{ __('accounting.include_reversed') }}</label>
                        </div>
                        <div class="d-inline-flex align-items-center gap-1">
                            <button type="button" class="btn btn-outline-secondary py-0 px-2 rounded-pill sf-quick-date" style="font-size: 0.72rem;" data-from="{{ now()->toDateString() }}" data-to="{{ now()->toDateString() }}">{{ __('accounting.quick_today') }}</button>
                            <button type="button" class="btn btn-outline-secondary py-0 px-2 rounded-pill sf-quick-date" style="font-size: 0.72rem;" data-from="{{ now()->startOfMonth()->toDateString() }}" data-to="{{ now()->endOfMonth()->toDateString() }}">{{ __('accounting.quick_this_month') }}</button>
                            <button type="button" class="btn btn-outline-secondary py-0 px-2 rounded-pill sf-quick-date" style="font-size: 0.72rem;" data-from="{{ now()->startOfYear()->toDateString() }}" data-to="{{ now()->endOfYear()->toDateString() }}">{{ __('accounting.quick_this_year') }}</button>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if($selectedAccount)
                            <a class="coa-button text-success border-success-subtle" href="{{ $exportUrl }}">
                                <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>{{ __('messages.export_excel') ?? 'Export Excel' }}
                            </a>
                        @endif
                        <button type="submit" class="coa-button coa-button-primary">
                            <i class="bi bi-funnel" aria-hidden="true"></i>Filter
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </section>

    @if($selectedAccount)
        <div class="fy-stats">
            <div class="coa-panel fy-stat">
                <span class="fy-muted d-flex align-items-center gap-1">
                    {{ __('accounting.opening_balance') }} ({{ strtoupper($selectedAccount->normal_balance) }})
                    <i class="bi bi-question-circle" data-bs-toggle="tooltip" title="{{ __('accounting.opening_balance_tooltip') }}"></i>
                </span>
                <strong>{{ number_format((float) $openingBalance, 2) }} {{ $currency }}</strong>
            </div>
            <div class="coa-panel fy-stat">
                <span class="fy-muted d-flex align-items-center gap-1">
                    {{ __('accounting.total_debit') }} / {{ __('accounting.total_credit') }}
                    <i class="bi bi-question-circle" data-bs-toggle="tooltip" title="{{ __('accounting.debit_credit_tooltip') }}"></i>
                </span>
                <strong>{{ number_format((float) $periodDebit, 2) }} / {{ number_format((float) $periodCredit, 2) }}</strong>
            </div>
            <div class="coa-panel fy-stat">
                <span class="fy-muted d-flex align-items-center gap-1">
                    {{ __('accounting.closing_balance') }} ({{ strtoupper($selectedAccount->normal_balance) }})
                    <i class="bi bi-question-circle" data-bs-toggle="tooltip" title="{{ __('accounting.closing_balance_tooltip') }}"></i>
                </span>
                <strong>{{ number_format((float) $closingBalance, 2) }} {{ $currency }}</strong>
            </div>
        </div>

        <section class="coa-panel">
            @if($rows->isEmpty())
                <div class="coa-empty">
                    <div class="coa-empty-icon"><i class="bi bi-book" aria-hidden="true"></i></div>
                    <h2>{{ $selectedAccount->code }} — {{ $selectedAccount->name }}</h2>
                    <p>{{ __('accounting.no_ledger_movements') }}</p>
                </div>
            @else
                <div class="fy-table-scroll">
                    <table class="fy-table">
                        <thead>
                            <tr>
                                <th>{{ __('accounting.entry_date') }}</th>
                                <th>{{ __('accounting.entry_number') }}</th>
                                <th>{{ __('accounting.branch') }}</th>
                                <th>{{ __('accounting.description') }}</th>
                                <th class="text-end">{{ __('accounting.debit') }} ({{ $currency }})</th>
                                <th class="text-end">{{ __('accounting.credit') }} ({{ $currency }})</th>
                                <th class="text-end">
                                    {{ __('accounting.running_balance') }} ({{ $currency }})
                                    <i class="bi bi-info-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('accounting.running_balance_tooltip') }}"></i>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="fy-current">
                                <td colspan="6"><strong>{{ __('accounting.opening_balance') }}</strong></td>
                                <td class="text-end fw-bold">{{ number_format((float) $openingBalance, 2) }}</td>
                            </tr>
                            @foreach($rows as $row)
                                <tr>
                                    <td class="fy-date-range">{{ \Illuminate\Support\Carbon::parse($row->entry_date)->format('d M Y') }}</td>
                                    <td>
                                        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a href="{{ route('tenant.accounting.journals.show', $row->journal_entry_id) }}">{{ $row->entry_number }}</a>@endif
                                        @if($row->reference)
                                            <div class="fy-muted">{{ $row->reference }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $row->branch_name ?? __('accounting.all_branches') }}</td>
                                    <td>
                                        {{ $row->description }}
                                        @if(in_array($row->journal_entry_id, $deletableEntryIds ?? [], true))
                                            <div class="mt-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="document.getElementById('delete-ledger-{{ $row->id }}').showModal()">{{ __('accounting.ledger_delete_transaction') }}</button></div>
                                            <dialog id="delete-ledger-{{ $row->id }}" class="fy-dialog">
                                                <h2>{{ __('accounting.ledger_delete_transaction') }} — {{ $row->entry_number }}</h2>
                                                <p>{{ __('accounting.ledger_delete_hint') }}</p>
                                                <form method="POST" action="{{ route('tenant.accounting.ledger.transactions.destroy', $row->journal_entry_id) }}">
                                                    @csrf @method('DELETE')
                                                    <label class="form-label" for="delete-ledger-reason-{{ $row->id }}">{{ __('accounting.reason') }} *</label>
                                                    <textarea id="delete-ledger-reason-{{ $row->id }}" name="reason" class="form-control mb-3" maxlength="1000" required></textarea>
                                                    <div class="fy-actions">
                                                        <button type="button" class="coa-button" onclick="this.closest('dialog').close()">{{ __('accounting.cancel') }}</button>
                                                        <button type="submit" class="coa-button coa-button-danger">{{ __('accounting.ledger_delete_transaction') }}</button>
                                                    </div>
                                                </form>
                                            </dialog>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $row->debit > 0 ? number_format((float) $row->debit, 2) : '—' }}</td>
                                    <td class="text-end">{{ $row->credit > 0 ? number_format((float) $row->credit, 2) : '—' }}</td>
                                    <td class="text-end fw-bold">{{ number_format((float) $row->running_balance, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">{{ __('accounting.closing_balance') }}</th>
                                <th class="text-end">{{ number_format((float) $periodDebit, 2) }}</th>
                                <th class="text-end">{{ number_format((float) $periodCredit, 2) }}</th>
                                <th class="text-end">{{ number_format((float) $closingBalance, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>
    @elseif($isBankStatement)
        <div class="coa-panel coa-empty">{{ __('accounting.no_bank_statement_account') }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
    }

    document.querySelectorAll('.sf-quick-date').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form');
            form.querySelector('input[name="from_date"]').value = btn.dataset.from;
            form.querySelector('input[name="to_date"]').value = btn.dataset.to;
            const periodSelect = form.querySelector('select[name="period_id"]');
            if (periodSelect) periodSelect.value = '';
            form.submit();
        });
    });
});
</script>
@endpush

