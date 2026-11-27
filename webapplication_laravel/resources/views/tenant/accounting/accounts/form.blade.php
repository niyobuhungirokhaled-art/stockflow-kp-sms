@extends('layouts.business')
@section('title', __($account->exists ? 'accounting.edit' : 'accounting.add'))
@include('tenant.accounting.accounts.styles')

@section('content')
<div class="coa-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow"><span>{{ __('accounting.module') }}</span><span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span></div>
            <h1>{{ __($account->exists ? 'accounting.edit' : 'accounting.add') }}</h1>
            <p>{{ __('accounting.form_intro') }}</p>
        </div>
        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canView(auth()->user()))<a href="{{ route('tenant.accounting.accounts.index') }}" class="coa-button"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('accounting.back') }}</a>@endif
    </header>
    <div class="coa-form-layout">
        <section class="coa-panel" aria-labelledby="coa-form-title">
            <div class="coa-form-heading"><h2 id="coa-form-title">{{ __('accounting.account_details') }}</h2><p>{{ __('accounting.required_hint') }}</p></div>
            <form method="POST" action="{{ $account->exists ? route('tenant.accounting.accounts.update', $account) : route('tenant.accounting.accounts.store') }}">
                @csrf
                @if($account->exists) @method('PUT') @endif
                <div class="coa-form-fields">
                    @if($errors->any())
                        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="account-code" class="form-label">{{ __('accounting.code') }} *</label>
                            <input id="account-code" name="code" class="form-control" value="{{ old('code', $account->code) }}" maxlength="20" required>
                        </div>
                        <div class="col-md-6">
                            <label for="account-name" class="form-label">{{ __('accounting.name') }} *</label>
                            <input id="account-name" name="name" class="form-control" value="{{ old('name', $account->name) }}" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label for="account-parent" class="form-label">{{ __('accounting.parent') }} *</label>
                            @if($account->is_system)
                                <input id="account-parent" class="form-control" value="{{ __('accounting.'.$account->type->value) }}" readonly>
                                <div class="form-text">{{ __('accounting.root_hint') }}</div>
                            @else
                                <select id="account-parent" name="parent_id" class="form-select" required>
                                    <option value="">{{ __('accounting.select_parent') }}</option>
                                    @foreach($parents as $parent)
                                        <option value="{{ $parent->id }}" @selected(old('parent_id', $account->parent_id) == $parent->id)>
                                            {{ $parent->code }} — {{ $parent->name }} ({{ __('accounting.'.$parent->type->value) }}){{ !$parent->is_active ? ' — '.__('accounting.inactive') : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">{{ __('accounting.type_hint') }}</div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label for="account-balance" class="form-label">{{ __('accounting.normal_balance') }}</label>
                            <select id="account-balance" name="normal_balance" class="form-select" @disabled($account->is_system)>
                                <option value="">{{ __('accounting.default_balance') }}</option>
                                <option value="debit" @selected(old('normal_balance', $account->normal_balance) === 'debit')>{{ __('accounting.debit') }}</option>
                                <option value="credit" @selected(old('normal_balance', $account->normal_balance) === 'credit')>{{ __('accounting.credit') }}</option>
                            </select>
                            <div class="form-text">{{ __('accounting.contra_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="account-kind" class="form-label">{{ __('accounting.kind') }}</label>
                            <select id="account-kind" name="is_group" class="form-select" @disabled($account->is_system)>
                                <option value="0" @selected((string)old('is_group', (int)$account->is_group) === '0')>{{ __('accounting.posting') }}</option>
                                <option value="1" @selected((string)old('is_group', (int)$account->is_group) === '1')>{{ __('accounting.group') }}</option>
                            </select>
                            @if($account->is_system)<input type="hidden" name="is_group" value="1">@endif
                            <div class="form-text">{{ __('accounting.account_children_hint') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="account-status" class="form-label">{{ __('accounting.status') }}</label>
                            <select id="account-status" name="is_active" class="form-select" @disabled($account->is_system)>
                                <option value="1" @selected((string)old('is_active', (int)$account->is_active) === '1')>{{ __('accounting.active') }}</option>
                                <option value="0" @selected((string)old('is_active', (int)$account->is_active) === '0')>{{ __('accounting.inactive') }}</option>
                            </select>
                            @if($account->is_system)<input type="hidden" name="is_active" value="1">@endif
                        </div>
                        @if(!$account->is_system)
                            <div class="col-md-6">
                                <label for="account-opening-balance" class="form-label">{{ __('accounting.opening_balance') }} ({{ business_setting('currency', 'TZS') }})</label>
                                <input id="account-opening-balance" type="number" step="0.01" min="0" name="opening_balance" class="form-control" value="{{ old('opening_balance', ($openingBalance ?? 0) > 0 ? $openingBalance : '') }}" placeholder="0.00">
                                <div class="form-text">{{ __('accounting.account_opening_balance_hint') }}</div>
                            </div>
                            <div class="col-md-6">
                                <label for="account-opening-date" class="form-label">{{ __('accounting.opening_balance_date') }}</label>
                                <input id="account-opening-date" type="date" name="opening_balance_date" class="form-control" value="{{ old('opening_balance_date', $openingBalanceDate ?? now()->startOfYear()->toDateString()) }}">
                            </div>
                        @endif
                        <div class="col-12">
                            <label for="account-description" class="form-label">{{ __('accounting.description') }}</label>
                            <textarea id="account-description" name="description" class="form-control" rows="3" maxlength="2000">{{ old('description', $account->description) }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="coa-form-footer">
                    @if($canDelete ?? false)
                        <button type="submit" form="coa-delete-form" class="coa-button coa-button-danger" style="margin-right: auto"><i class="bi bi-trash" aria-hidden="true"></i>{{ __('accounting.delete_account') }}</button>
                    @endif
                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canView(auth()->user()))<a href="{{ route('tenant.accounting.accounts.index') }}" class="coa-button">{{ __('accounting.cancel') }}</a>@endif
                    <button type="submit" class="coa-button coa-button-primary"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('accounting.save') }}</button>
                </div>
            </form>
            @if($canDelete ?? false)
                <form id="coa-delete-form" method="POST" action="{{ route('tenant.accounting.accounts.destroy', $account) }}">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </section>
        <aside class="coa-panel coa-guide">
            <h2 class="coa-guide-heading"><i class="bi bi-lightbulb" aria-hidden="true"></i>{{ __('accounting.quick_guide') }}</h2>
            <div class="coa-guide-section"><h3><i class="bi bi-folder2 me-1" aria-hidden="true"></i>{{ __('accounting.group_short') }}</h3><p>{{ __('accounting.group_description') }}</p></div>
            <div class="coa-guide-section"><h3><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>{{ __('accounting.posting') }}</h3><p>{{ __('accounting.posting_description') }}</p></div>
            <div class="coa-guide-section"><h3>{{ __('accounting.normal_balance') }}</h3><p>{{ __('accounting.contra_hint') }}</p></div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('coa-delete-form')?.addEventListener('submit', event => {
    if (!window.confirm(@json(__('accounting.delete_confirm')))) event.preventDefault();
});
</script>
@endpush
