@extends('layouts.business')
@section('title', __('accounting.add_journal'))
@include('tenant.accounting.years.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $receivableMessages = collect(['loading', 'branch_required', 'no_accounts', 'no_due', 'load_failed', 'description', 'ready'])
        ->mapWithKeys(fn ($key) => [$key => __('accounting.receivable_'.$key)]);
    $oldLines = old('lines', [
        ['account_id' => '', 'description' => '', 'debit' => '', 'credit' => ''],
        ['account_id' => '', 'description' => '', 'debit' => '', 'credit' => ''],
    ]);
@endphp
<div class="coa-page" id="journal-create-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">
                <span>{{ __('accounting.module') }}</span>
                <span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span>
            </div>
            <h1>{{ __('accounting.add_journal') }}</h1>
            <p>{{ __('accounting.journals_intro') }}</p>
        </div>
        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.index') }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('accounting.back_journals') }}
        </a>@endif
    </header>

    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($openPeriods->isEmpty())
        <div class="fy-notice">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
            {{ __('accounting.no_period_for_date') }}
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCalendar(auth()->user()))<a href="{{ route('tenant.accounting.years.index') }}" class="ms-2 fw-bold">{{ __('accounting.financial_years') }} →</a>@endif
        </div>
    @endif

    @if($postingAccounts->isEmpty())
        <div class="fy-notice">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            {{ __('accounting.empty_description') }}
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canView(auth()->user()))<a href="{{ route('tenant.accounting.accounts.index') }}" class="ms-2 fw-bold">{{ __('accounting.chart') }} →</a>@endif
        </div>
    @endif

    <form action="{{ route('tenant.accounting.journals.store') }}" method="POST" id="journal-entry-form"
        data-receivable-url="{{ route('tenant.accounting.journals.receivable-payment') }}"
        data-receivable-ids="{{ json_encode($receivableAccountIds) }}">
        @csrf
        <input type="hidden" name="receivable_payment" id="receivable-payment-mode" value="{{ old('receivable_payment', 0) }}">
        <input type="hidden" name="receivable_account_id" id="receivable-account-id" value="{{ old('receivable_account_id') }}" disabled>
        <input type="hidden" name="receipt_token" value="{{ old('receipt_token', (string) \Illuminate\Support\Str::uuid()) }}">
        <div class="coa-panel fy-section">
            <div class="coa-form-heading">
                <h2>{{ __('accounting.journals') }}</h2>
                <p>{{ __('accounting.period_status_hint') }}</p>
            </div>
            <div class="coa-form-fields">
                <div class="row g-3">
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="entry_date">{{ __('accounting.entry_date') }} *</label>
                        <input type="date" id="entry_date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="entry_type">{{ __('accounting.entry_type') }} *</label>
                        <select id="entry_type" name="entry_type" class="form-select" required>
                            <option value="manual" @selected(old('entry_type', 'manual') === 'manual')>{{ __('accounting.type_manual') }}</option>
                            <option value="opening_balance" @selected(old('entry_type') === 'opening_balance')>{{ __('accounting.type_opening_balance') }}</option>
                            <option value="adjusting" @selected(old('entry_type') === 'adjusting')>{{ __('accounting.type_adjusting') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="branch_id">{{ __('accounting.branch') }}</label>
                        <select id="branch_id" name="branch_id" class="form-select">
                            @if(auth()->user()->isBusinessOwner())<option value="">{{ __('accounting.all_branches') }}</option>@endif
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) old('branch_id', request('branch_id', session('branch_id', auth()->user()->branch_id))) === (int) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="reference">{{ __('accounting.reference') }}</label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference') }}" class="form-control" maxlength="120" placeholder="e.g. CAP-01 / LOAN-01">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">{{ __('accounting.description') }} *</label>
                        <input type="text" id="description" name="description" value="{{ old('description') }}" class="form-control" maxlength="1000" placeholder="e.g. Initial owner capital injection into main bank account" required>
                    </div>
                </div>
            </div>
        </div>

        <section class="coa-panel fy-section" id="receivable-payment-panel" hidden aria-labelledby="receivable-payment-title">
            <div class="coa-form-heading">
                <h2 id="receivable-payment-title">{{ __('accounting.receivable_receive') }}</h2>
                <p>{{ __('accounting.receivable_help') }}</p>
            </div>
            <div class="coa-form-fields">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <div class="text-muted small mb-2">{{ __('accounting.receivable_due') }}</div>
                        <strong class="fs-4" id="receivable-outstanding">—</strong> {{ $currency }}
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="receipt-amount" class="form-label">{{ __('accounting.receivable_amount') }} ({{ $currency }})</label>
                        <input id="receipt-amount" name="receipt_amount" type="number" step="0.01" min="0.01" value="{{ old('receipt_amount') }}" class="form-control" disabled>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="receiving-account-id" class="form-label">{{ __('accounting.receivable_received_into') }}</label>
                        <select id="receiving-account-id" name="receiving_account_id" class="form-select" data-old-value="{{ old('receiving_account_id') }}" disabled>
                            <option value="">{{ __('accounting.select_account') }}</option>
                        </select>
                    </div>
                </div>
                <p class="small mt-3 mb-2" id="receivable-payment-status" role="status" aria-live="polite"></p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" id="prepare-receivable-payment" class="coa-button coa-button-primary" disabled>{{ __('accounting.receivable_prepare') }}</button>
                    <button type="button" id="cancel-receivable-payment" class="coa-button" hidden>{{ __('accounting.receivable_manual') }}</button>
                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageCashBank(auth()->user()))
                        <a class="coa-button" href="{{ route('tenant.accounting.cash-bank.index') }}">{{ __('accounting.cash_bank') }}</a>
                    @endif
                </div>
            </div>
        </section>

        <section class="coa-panel">
            <div class="coa-panel-heading">
                <div class="coa-section-title">
                    <span class="coa-section-icon"><i class="bi bi-list-Columns-reverse" aria-hidden="true"></i></span>
                    <div>
                        <h2>{{ __('accounting.lines') }}</h2>
                        <p>{{ __('accounting.unbalanced_entry') }}</p>
                    </div>
                </div>
                <button type="button" class="coa-button" id="add-journal-line">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('accounting.add_line') }}
                </button>
            </div>

            <div class="fy-table-scroll">
                <table class="fy-table" id="journal-lines-table">
                    <thead>
                        <tr>
                            <th style="width: 34%;">{{ __('accounting.name') }} *</th>
                            <th style="width: 30%;">{{ __('accounting.line_description') }}</th>
                            <th style="width: 16%;" class="text-end">{{ __('accounting.debit') }} ({{ $currency }})</th>
                            <th style="width: 16%;" class="text-end">{{ __('accounting.credit') }} ({{ $currency }})</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="journal-lines-body">
                        @foreach($oldLines as $idx => $line)
                            <tr class="journal-line-row">
                                <td>
                                    <select name="lines[{{ $idx }}][account_id]" class="form-select" required>
                                        <option value="">{{ __('accounting.select_account') }}</option>
                                        @foreach($postingAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected((int) ($line['account_id'] ?? 0) === (int) $acc->id)>
                                                {{ $acc->code }} — {{ $acc->name }} ({{ __('accounting.'.$acc->type->value) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="lines[{{ $idx }}][description]" value="{{ $line['description'] ?? '' }}" class="form-control" maxlength="255" placeholder="{{ __('accounting.line_description') }}">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="lines[{{ $idx }}][debit]" value="{{ $line['debit'] ?? '' }}" class="form-control text-end js-line-debit" placeholder="0.00">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="lines[{{ $idx }}][credit]" value="{{ $line['credit'] ?? '' }}" class="form-control text-end js-line-credit" placeholder="0.00">
                                </td>
                                <td class="text-end">
                                    <button type="button" class="coa-icon-button js-remove-line" title="{{ __('accounting.remove_line') }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-end">{{ __('accounting.total_debit') }} / {{ __('accounting.total_credit') }}</th>
                            <th class="text-end" id="js-total-debit">0.00</th>
                            <th class="text-end" id="js-total-credit">0.00</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="coa-form-footer justify-content-between align-items-center flex-wrap">
                <div>
                    <span id="js-balance-badge" class="fy-status fy-status-closed">
                        {{ __('accounting.difference') }}: <strong id="js-balance-diff">0.00</strong>
                    </span>
                </div>
                <div class="fy-actions">
                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.index') }}">{{ __('accounting.cancel') }}</a>@endif
                    <button type="submit" class="coa-button coa-button-primary" id="js-submit-journal">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('accounting.post_journal') }}
                    </button>
                </div>
            </div>
        </section>
    </form>
</div>

<template id="journal-line-template">
    <tr class="journal-line-row">
        <td>
            <select name="lines[__INDEX__][account_id]" class="form-select" required>
                <option value="">{{ __('accounting.select_account') }}</option>
                @foreach($postingAccounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} ({{ __('accounting.'.$acc->type->value) }})</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="text" name="lines[__INDEX__][description]" class="form-control" maxlength="255" placeholder="{{ __('accounting.line_description') }}">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="lines[__INDEX__][debit]" class="form-control text-end js-line-debit" placeholder="0.00">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="lines[__INDEX__][credit]" class="form-control text-end js-line-credit" placeholder="0.00">
        </td>
        <td class="text-end">
            <button type="button" class="coa-icon-button js-remove-line" title="{{ __('accounting.remove_line') }}">
                <i class="bi bi-trash" aria-hidden="true"></i>
            </button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(() => {
    const body = document.getElementById('journal-lines-body');
    const template = document.getElementById('journal-line-template');
    const addBtn = document.getElementById('add-journal-line');
    const totalDebitEl = document.getElementById('js-total-debit');
    const totalCreditEl = document.getElementById('js-total-credit');
    const badgeEl = document.getElementById('js-balance-badge');
    const submitBtn = document.getElementById('js-submit-journal');
    if (!body || !template) return;

    let nextIndex = body.querySelectorAll('.journal-line-row').length;

    function recalc() {
        let debit = 0;
        let credit = 0;
        body.querySelectorAll('.journal-line-row').forEach(row => {
            debit += parseFloat(row.querySelector('.js-line-debit')?.value || '0') || 0;
            credit += parseFloat(row.querySelector('.js-line-credit')?.value || '0') || 0;
        });
        const diff = Math.abs(debit - credit);
        const balanced = debit > 0 && diff <= 0.005;
        totalDebitEl.textContent = debit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        totalCreditEl.textContent = credit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        badgeEl.className = 'fy-status ' + (balanced ? 'fy-status-open' : 'fy-status-closed');
        badgeEl.textContent = balanced
            ? @json(__('accounting.balanced')) + ' (' + debit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ')'
            : @json(__('accounting.difference')) + ': ' + diff.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        submitBtn.disabled = !balanced;
    }

    body.addEventListener('input', (e) => {
        const row = e.target.closest('.journal-line-row');
        if (!row) return;
        if (e.target.classList.contains('js-line-debit') && parseFloat(e.target.value) > 0) {
            const creditInput = row.querySelector('.js-line-credit');
            if (creditInput) creditInput.value = '';
        } else if (e.target.classList.contains('js-line-credit') && parseFloat(e.target.value) > 0) {
            const debitInput = row.querySelector('.js-line-debit');
            if (debitInput) debitInput.value = '';
        }
        recalc();
    });

    body.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-remove-line');
        if (!btn) return;
        if (body.querySelectorAll('.journal-line-row').length <= 2) return;
        btn.closest('.journal-line-row').remove();
        recalc();
    });

    addBtn?.addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        body.insertAdjacentHTML('beforeend', html);
        recalc();
    });

    recalc();
})();
</script>
<script type="application/json" id="receivable-payment-messages">@json($receivableMessages)</script>
<script src="{{ asset('js/accounting-receivable-payment.js') }}" defer></script>
@endpush

