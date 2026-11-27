@extends('layouts.business')
@section('title', __('accounting.opening_balances'))
@include('tenant.accounting.opening_balances.styles')

@section('content')
@php($currency = business_setting('currency', 'TZS'))
<div class="coa-page" id="ob-page">
    <header class="coa-header">
        <div>
            <h1>{{ __('accounting.opening_balances') }}</h1>
            <p>{{ __('accounting.opening_balances_intro') }}</p>
        </div>
        <div class="fy-actions">
            @if($existingEntry)@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.show', $existingEntry) }}"><i class="bi bi-journal-check" aria-hidden="true"></i>{{ $existingEntry->entry_number }}</a>@endif@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canView(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.accounts.index') }}"><i class="bi bi-diagram-3" aria-hidden="true"></i>{{ __('accounting.chart') }}</a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.index') }}"><i class="bi bi-journal-bookmark" aria-hidden="true"></i>{{ __('accounting.journals') }}</a>@endif
        </div>
    </header>
    @if($errors->any())
        <div class="alert alert-danger mb-3" role="alert"><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if($accounts->isEmpty())
        <div class="coa-panel coa-empty">
            <div class="coa-empty-icon"><i class="bi bi-sliders2" aria-hidden="true"></i></div>
            <h2>{{ __('accounting.empty_title') }}</h2><p>{{ __('accounting.opening_balances_empty_hint') }}</p>
            @if($canManage)@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewOpeningBalances(auth()->user()))<a href="{{ route('tenant.accounting.opening-balances.index', ['initialize_accounts' => 1] + ($selectedBranchId ? ['branch_id' => $selectedBranchId] : ['scope' => 'company'])) }}" class="coa-button coa-button-primary"><i class="bi bi-lightning-charge" aria-hidden="true"></i>{{ __('accounting.initialize_and_setup_opening') }}</a>@endif@endif
        </div>
    @else
        <form method="POST" action="{{ route('tenant.accounting.opening-balances.store') }}" id="ob-form">
            @csrf
            <section class="coa-panel ob-section" aria-labelledby="ob-details-title">
                <div class="ob-heading"><h2 id="ob-details-title">{{ __('accounting.ob_setup_title') }}</h2></div>
                <div class="ob-scope-fields">
                    <div><label class="form-label" for="ob-entry-date">{{ __('accounting.opening_balance_date') }} *</label><input id="ob-entry-date" type="date" name="entry_date" class="form-control" value="{{ old('entry_date', $defaultDate) }}" required @disabled(!$canManage)></div>
                    <div>
                        <label class="form-label" for="ob-branch-id">{{ __('accounting.branch') }}</label>
                        <select id="ob-branch-id" name="branch_id" class="form-select" onchange="window.location.href='{{ route('tenant.accounting.opening-balances.index') }}' + (this.value ? '?branch_id=' + this.value : '?scope=company')">
                            @if(auth()->user()->isBusinessOwner())<option value="" @selected($selectedBranchId === null)>{{ __('accounting.ob_consolidated') }}</option>@endif
                            @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected($selectedBranchId === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="ob-description-field"><label class="form-label" for="ob-description">{{ __('accounting.description') }}</label><input id="ob-description" type="text" name="description" class="form-control" maxlength="500" value="{{ old('description', $existingEntry?->description) }}" placeholder="{{ __('accounting.opening_balance_note_placeholder') }}" @disabled(!$canManage)></div>
                </div>
            </section>

            <details class="coa-panel ob-section ob-suggestions">
                <summary>{{ __('accounting.suggested_balances_title') }}</summary>
                <div class="ob-suggestion-intro">
                    <p>{{ __('accounting.suggested_balances_hint') }}</p>
                    @if($canManage)<button type="button" class="coa-button" id="ob-fill-suggested">{{ __('accounting.fill_suggested_balances') }}</button>@endif
                </div>
                <div class="ob-suggestion-grid">
                    @foreach([
                        ['key' => 'inventory_value', 'label' => 'suggested_inventory', 'icon' => 'bi-box-seam'],
                        ['key' => 'receivables_due', 'label' => 'suggested_receivables', 'icon' => 'bi-people'],
                        ['key' => 'payables_due', 'label' => 'suggested_payables', 'icon' => 'bi-truck'],
                    ] as $suggestion)
                        <div class="ob-suggestion"><div class="ob-suggestion-label"><i class="bi {{ $suggestion['icon'] }}" aria-hidden="true"></i><span>{{ __('accounting.'.$suggestion['label']) }}</span></div><div class="ob-suggestion-value">{{ number_format($suggestions[$suggestion['key']], 2) }} <span class="ob-currency">{{ $currency }}</span></div></div>
                    @endforeach
                </div>
            </details>

            <div class="ob-ledger-grid">
                @include('tenant.accounting.opening_balances.account_table', ['tableAccounts' => $assetAccounts, 'groupType' => 'asset', 'hint' => __('accounting.ob_assets_help')])
                @include('tenant.accounting.opening_balances.account_table', ['tableAccounts' => $liabilityAccounts, 'groupType' => 'liability', 'hint' => __('accounting.ob_liabilities_help')])
                @include('tenant.accounting.opening_balances.account_table', ['tableAccounts' => $equityAccounts, 'groupType' => 'equity', 'hint' => __('accounting.ob_auto_capital_explain')])
            </div>

            <div class="coa-panel ob-summary" aria-label="{{ __('accounting.ob_summary') }}" aria-live="polite" aria-atomic="true">
                <div><span>{{ __('accounting.total_debit') }}</span><strong id="ob-total-assets">0.00 {{ $currency }}</strong></div>
                <div><span>{{ __('accounting.total_credit') }}</span><strong id="ob-total-liabilities">0.00 {{ $currency }}</strong></div>
                <div><span>{{ __('accounting.owner_capital_auto') }}</span><strong id="ob-auto-equity">0.00 {{ $currency }}</strong></div>
            </div>

            @if($canManage)
                <footer class="ob-actionbar">
                    <div class="ob-action-buttons"><button type="submit" class="coa-button coa-button-primary"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('accounting.save_opening_balances') }}</button>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a href="{{ route('tenant.accounting.journals.index') }}" class="coa-button">{{ __('accounting.cancel') }}</a>@endif</div>
                    <span class="ob-action-note"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('accounting.ob_auto_capital_explain') }}</span>
                </footer>
            @endif
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const inputs = [...document.querySelectorAll('.ob-input')];
    if (!inputs.length) return;

    const currency = @json($currency);
    const totalAssetsEl = document.getElementById('ob-total-assets');
    const totalLiabEl = document.getElementById('ob-total-liabilities');
    const autoEquityEl = document.getElementById('ob-auto-equity');
    const capitalDisplay = document.getElementById('ob-capital-display');
    const fillBtn = document.getElementById('ob-fill-suggested');

    function formatNum(num) {
        return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalculate() {
        let totalDebit = 0;
        let totalCredit = 0;

        inputs.forEach(input => {
            const val = Math.max(0, parseFloat(input.value.replace(/,/g, '') || '0') || 0);
            if (val <= 0) return;
            if (input.dataset.side === 'debit') {
                totalDebit += val;
            } else {
                totalCredit += val;
            }
        });

        const netCapital = totalDebit - totalCredit;

        if (totalAssetsEl) totalAssetsEl.textContent = formatNum(totalDebit) + ' ' + currency;
        if (totalLiabEl) totalLiabEl.textContent = formatNum(totalCredit) + ' ' + currency;
        if (autoEquityEl) autoEquityEl.textContent = formatNum(netCapital) + ' ' + currency;
        if (capitalDisplay) capitalDisplay.value = formatNum(netCapital);
    }

    function formatInput(input, padDecimals = false) {
        const raw = input.value.replace(/,/g, '');
        // Leave invalid values visible so native form validation can flag them.
        if (!raw || !/^\d*(\.\d{0,2})?$/.test(raw) || raw === '.') return;

        const caret = input.selectionStart ?? input.value.length;
        const significantBeforeCaret = input.value.slice(0, caret).replace(/,/g, '').length;
        const [whole, decimal] = raw.split('.');
        const grouped = (whole || '0').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        input.value = grouped + (padDecimals
            ? '.' + (decimal || '').padEnd(2, '0')
            : decimal !== undefined ? '.' + decimal : '');

        if (document.activeElement === input && !padDecimals) {
            let position = 0;
            let significant = 0;
            while (position < input.value.length && significant < significantBeforeCaret) {
                if (input.value[position] !== ',') significant++;
                position++;
            }
            input.setSelectionRange(position, position);
        }
    }

    inputs.forEach(input => {
        formatInput(input, true);
        input.addEventListener('input', () => {
            formatInput(input);
            recalculate();
        });
        input.addEventListener('blur', () => formatInput(input, true));
    });

    // Keep formatted amounts on screen and send plain numeric values to Laravel.
    document.getElementById('ob-form')?.addEventListener('formdata', event => {
        inputs.forEach(input => {
            if (!input.disabled) event.formData.set(input.name, input.value.replace(/,/g, ''));
        });
    });

    fillBtn?.addEventListener('click', () => {
        inputs.forEach(input => {
            const suggested = parseFloat(input.dataset.suggested || '0') || 0;
            if (suggested > 0) {
                input.value = formatNum(suggested);
            }
        });
        recalculate();
    });

    recalculate();
})();
</script>
@endpush

