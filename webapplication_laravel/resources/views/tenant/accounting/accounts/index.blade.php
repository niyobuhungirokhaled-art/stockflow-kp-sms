@extends('layouts.business')
@section('title', __('accounting.chart'))
@include('tenant.accounting.accounts.styles')

@section('content')
<div class="coa-page" id="coa-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow"><span>{{ __('accounting.module') }}</span><span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span></div>
            <h1>{{ __('accounting.chart') }}</h1>
            <p>{{ __('accounting.introduction') }}</p>
        </div>
        @if($canManage && $accounts->isNotEmpty())
            <div class="d-flex flex-wrap gap-2">
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.index') }}" class="coa-button"><i class="bi bi-wallet2" aria-hidden="true"></i>{{ __('accounting.payables_nav') }}</a>@endif
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewMappings(auth()->user()))<a href="{{ route('tenant.accounting.mappings.index') }}" class="coa-button"><i class="bi bi-diagram-2" aria-hidden="true"></i>{{ __('accounting.account_mappings') }}</a>@endif
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewOpeningBalances(auth()->user()))<a href="{{ route('tenant.accounting.opening-balances.index') }}" class="coa-button"><i class="bi bi-sliders2" aria-hidden="true"></i>{{ __('accounting.opening_balances') }}</a>@endif
                <button type="button" class="coa-button" data-bs-toggle="modal" data-bs-target="#expenseCategoriesModal"><i class="bi bi-list-check" aria-hidden="true"></i>{{ __('expense_categories.manage') }}</button>
                <a href="{{ route('tenant.accounting.accounts.create') }}" class="coa-button coa-button-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('accounting.add') }}</a>
            </div>
        @endif
    </header>
    @if($branches->count() > 1)
    <section class="coa-panel p-3 mb-3" aria-label="{{ __('accounting.chart_switch_branch') }}">
        <form method="GET" action="{{ route('tenant.accounting.accounts.index') }}" class="d-flex flex-wrap align-items-end gap-3">
            <div style="min-width: 220px;">
                <label for="coa-branch-switch" class="form-label">{{ __('accounting.chart_switch_branch') }}</label>
                <select id="coa-branch-switch" name="chart_scope" class="form-select">
                    @if($isOwner)
                        <option value="all" @selected($chartScope === 'all')>{{ __('accounting.all_branches') }}</option>
                        @if($sharedAccounts->isNotEmpty())<option value="shared" @selected($sharedOnly)>{{ __('accounting.chart_shared_accounts') }}</option>@endif
                    @endif
                    @foreach($branches as $branch)
                        <option value="branch:{{ $branch->id }}" @selected($chartScope === 'branch:'.$branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="coa-button coa-button-primary"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>{{ __('accounting.chart_switch_branch') }}</button>
            <span class="text-muted small pb-2">{{ __('accounting.chart_showing_branch') }}: <strong>{{ $sharedOnly ? __('accounting.chart_shared_accounts') : ($selectedBranch?->name ?? __('accounting.all_branches')) }}</strong></span>
        </form>
        <p class="small text-muted mt-2 mb-0">{{ __($sharedOnly ? 'accounting.chart_shared_hint' : 'accounting.chart_branch_hint') }}</p>
    </section>
    @endif
    @if($sharedOnly && $accounts->isEmpty() && !$chartIsEmpty)
        <div class="coa-panel p-4">
            <p>{{ __('accounting.chart_no_shared') }}</p>
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageCashBank(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.cash-bank.mapping') }}">{{ __('accounting.simple_mapping_title') }}</a>@endif
        </div>
    @elseif($accounts->isEmpty())
        <div class="coa-panel coa-empty">
            <div class="coa-empty-icon"><i class="bi bi-diagram-3" aria-hidden="true"></i></div>
            <span class="coa-eyebrow">{{ __('accounting.chart') }}</span>
            <h2>{{ __('accounting.empty_title') }}</h2>
            <p>{{ __('accounting.empty_description') }}</p>
            @if($canManage)
                <form action="{{ route('tenant.accounting.accounts.initialize') }}" method="POST">
                    @csrf
                    <button class="coa-button coa-button-primary" type="submit"><i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('accounting.initialize') }}</button>
                </form>
            @endif
        </div>
    @else
        @php
            $typeIcons = ['asset' => 'bi-wallet2', 'liability' => 'bi-credit-card', 'equity' => 'bi-pie-chart', 'income' => 'bi-graph-up-arrow', 'expense' => 'bi-receipt'];
        @endphp
        <div class="coa-categories" aria-label="{{ __('accounting.filter_type') }}">
            @foreach($typeIcons as $type => $icon)
                <button type="button" class="coa-category coa-type-{{ $type }}" data-account-type="{{ $type }}" aria-pressed="false">
                    <span class="coa-category-icon"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                    <span class="coa-category-content"><span class="coa-category-name">{{ __('accounting.'.$type) }}</span><span class="coa-category-count">{{ __('accounting.account_count', ['count' => $accounts->filter(fn ($account) => $account->type->value === $type)->count()]) }}</span></span>
                    <i class="bi bi-arrow-up-right coa-category-arrow" aria-hidden="true"></i>
                </button>
            @endforeach
        </div>
        <section class="coa-panel" aria-labelledby="coa-structure-title">
            <div class="coa-panel-heading">
                <div class="coa-section-title"><span class="coa-section-icon"><i class="bi bi-diagram-3" aria-hidden="true"></i></span><div><h2 id="coa-structure-title">{{ __('accounting.account_structure') }}</h2><p>{{ __('accounting.structure_hint') }}</p></div></div>
                <div class="coa-totals"><span>{{ __('accounting.group_count', ['count' => $accounts->where('is_group', true)->count()]) }}</span><span class="coa-separator" aria-hidden="true"></span><span>{{ __('accounting.posting_count', ['count' => $accounts->where('is_group', false)->count()]) }}</span></div>
            </div>
            <div class="coa-toolbar">
                <label class="coa-search" for="coa-search"><i class="bi bi-search" aria-hidden="true"></i><input id="coa-search" type="search" autocomplete="off" aria-label="{{ __('accounting.search_placeholder') }}" placeholder="{{ __('accounting.search_placeholder') }}"><span class="coa-search-key" aria-hidden="true"><i class="bi bi-funnel"></i></span></label>
                <div class="coa-toolbar-actions">
                    <button type="button" class="coa-button coa-button-filter is-selected" data-account-type="all" aria-pressed="true">{{ __('accounting.all_accounts') }}</button>
                    <span class="coa-toolbar-divider" aria-hidden="true"></span>
                    <button type="button" class="coa-icon-button" id="coa-expand" title="{{ __('accounting.expand_all') }}" aria-label="{{ __('accounting.expand_all') }}"><i class="bi bi-arrows-expand" aria-hidden="true"></i></button>
                    <button type="button" class="coa-icon-button" id="coa-collapse" title="{{ __('accounting.collapse_all') }}" aria-label="{{ __('accounting.collapse_all') }}"><i class="bi bi-arrows-collapse" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="coa-tree-scroll">
                <div class="coa-tree-grid">
                    <div class="coa-columns coa-row"><span>{{ __('accounting.name') }}</span><span>{{ __('accounting.code') }}</span><span>{{ __('accounting.normal_balance') }}</span><span>{{ __('accounting.status') }}</span><span class="coa-action-label">{{ __('accounting.actions') }}</span></div>
                    <div id="coa-tree">
                        @include('tenant.accounting.accounts.tree', ['nodes' => $children->get('root', collect()), 'depth' => 0])
                    </div>
                </div>
            </div>
            <div class="coa-no-results" id="coa-no-results" hidden><i class="bi bi-search" aria-hidden="true"></i><h3>{{ __('accounting.no_results') }}</h3><p>{{ __('accounting.try_search') }}</p></div>
            <footer class="coa-panel-footer"><span id="coa-result-count" role="status" aria-live="polite">{{ __('accounting.account_count', ['count' => $accounts->count()]) }}</span><span><i class="bi bi-info-circle" aria-hidden="true"></i>{{ __('accounting.balance_hint') }}</span></footer>
        </section>
    @endif
</div>
@if($canManage)
    @include('tenant.accounting.accounts.expense_categories')
@endif
@endsection

@push('scripts')
<script>
(() => {
    const page = document.getElementById('coa-page');
    const tree = document.getElementById('coa-tree');
    if (!page || !tree) return;
    const search = document.getElementById('coa-search');
    const groups = [...tree.querySelectorAll('details')];
    const items = [...tree.querySelectorAll('[data-account-item]')];
    const buttons = [...page.querySelectorAll('[data-account-type]')];
    let selectedType = 'all';
    let previousTerm = '';
    let savedOpen = groups.map(group => group.open);
    const countTemplate = @json(__('accounting.account_count', ['count' => '__COUNT__']));

    function filter() {
        const term = search.value.trim().toLocaleLowerCase();
        if (term && !previousTerm) savedOpen = groups.map(group => group.open);
        if (!term && previousTerm) groups.forEach((group, index) => group.open = savedOpen[index]);
        function visit(item, parentMatches = false) {
            const typeMatches = selectedType === 'all' || item.dataset.type === selectedType;
            const selfMatches = parentMatches || (term !== '' && item.dataset.search.toLocaleLowerCase().includes(term));
            const group = item.querySelector(':scope > details');
            const childList = group?.querySelector(':scope > ul');
            let childMatches = false;
            if (childList) [...childList.children].forEach(child => { if (visit(child, selfMatches)) childMatches = true; });
            const visible = typeMatches && (!term || selfMatches || childMatches);
            item.hidden = !visible;
            if (term && visible && group) group.open = true;
            return visible;
        }
        [...tree.querySelector(':scope > ul').children].forEach(item => visit(item));
        const count = items.filter(item => !item.hidden).length;
        document.getElementById('coa-no-results').hidden = count !== 0;
        document.getElementById('coa-result-count').textContent = countTemplate.replace('__COUNT__', String(count));
        buttons.forEach(button => {
            const selected = button.dataset.accountType === selectedType;
            button.classList.toggle('is-selected', selected);
            button.setAttribute('aria-pressed', String(selected));
        });
        previousTerm = term;
    }
    search.addEventListener('input', filter);
    buttons.forEach(button => button.addEventListener('click', () => {
        selectedType = button.dataset.accountType === selectedType ? 'all' : button.dataset.accountType;
        filter();
    }));
    document.getElementById('coa-expand').addEventListener('click', () => groups.forEach(group => group.open = true));
    document.getElementById('coa-collapse').addEventListener('click', () => groups.forEach(group => group.open = false));
})();
</script>
@endpush
