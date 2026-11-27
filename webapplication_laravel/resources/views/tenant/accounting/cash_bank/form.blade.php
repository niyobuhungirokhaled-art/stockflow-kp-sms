@extends('layouts.business')
@section('title', __('accounting.cash_bank_register'))
@include('tenant.accounting.cash_bank.styles')
@section('content')
<div class="coa-page cb-form">
    <header class="coa-header"><div><div class="coa-eyebrow">{{ __('accounting.module') }}</div><h1>{{ $record->exists ? __('accounting.cash_bank_edit') : __('accounting.cash_bank_register') }}</h1><p>{{ __('accounting.cash_bank_form_intro') }}</p></div>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCashBank(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.cash-bank.index') }}">{{ __('accounting.cancel') }}</a>@endif</header>
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" class="coa-panel" action="{{ $record->exists ? route('tenant.accounting.cash-bank.update', $record) : route('tenant.accounting.cash-bank.store') }}">
        @csrf
        @if($record->exists)@method('PUT')@endif
        <div class="cb-form-grid">
            <div><label for="cb-name" class="form-label">{{ __('accounting.name') }} *</label><input id="cb-name" name="name" class="form-control" value="{{ old('name', $record->name) }}" maxlength="150" required></div>
            <div><label for="cb-account-type" class="form-label">{{ __('accounting.cash_bank_type') }} *</label><select id="cb-account-type" name="type" class="form-select" required @disabled($record->exists)>@foreach(['cash','bank','mobile'] as $type)<option value="{{ $type }}" @selected(($record->exists ? $record->type : old('type', $record->type)) === $type)>{{ __('accounting.cash_bank_type_'.$type) }}</option>@endforeach</select>@if($record->exists)<input type="hidden" name="type" value="{{ $record->type }}"><div class="cb-form-hint">{{ __('accounting.sharing_type_immutable') }}</div>@endif</div>
            <div class="cb-form-full"><label for="cb-gl" class="form-label">{{ __('accounting.cash_bank_gl') }} *</label><select id="cb-gl" name="account_id" class="form-select" required @disabled($record->exists)><option value="">{{ __('accounting.select_account') }}</option>@foreach($accounts as $account)<option value="{{ $account->id }}" @selected((int) old('account_id', $record->account_id) === (int) $account->id)>{{ $account->code }} — {{ $account->name }}</option>@endforeach</select>@if($record->exists)<input type="hidden" name="account_id" value="{{ $record->account_id }}">@endif<div class="cb-form-hint">{{ __('accounting.cash_bank_gl_hint') }}</div></div>
            <div><label for="cb-owner-branch" class="form-label">{{ __('accounting.cash_bank_responsibility') }}</label><select id="cb-owner-branch" name="branch_id" class="form-select" @required(!$isOwner)>@if($isOwner)<option value="">{{ __('accounting.cash_bank_shared') }}</option>@endif @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) old('branch_id', $record->branch_id) === (int) $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div><label for="cb-status" class="form-label">{{ __('accounting.status') }}</label><select id="cb-status" name="is_active" class="form-select"><option value="1" @selected((bool) old('is_active', $record->is_active))>{{ __('accounting.active') }}</option><option value="0" @selected(!(bool) old('is_active', $record->is_active))>{{ __('accounting.cash_bank_inactive') }}</option></select></div>
            <div><label for="cb-institution" class="form-label">{{ __('accounting.cash_bank_institution') }}</label><input id="cb-institution" name="institution" value="{{ old('institution', $record->institution) }}" class="form-control" maxlength="150"></div>
            <div><label for="cb-number" class="form-label">{{ __('accounting.cash_bank_number') }}</label><input id="cb-number" name="account_number" value="{{ old('account_number', $record->account_number) }}" class="form-control" maxlength="100" autocomplete="off"></div>
            @if($isOwner)
                <input type="hidden" name="sharing_configured" value="1">
                <div class="cb-form-full border-top pt-3">
                    <h2 class="h6 fw-bold">{{ __('accounting.sharing_title') }}</h2>
                    <p class="small text-muted">{{ __('accounting.sharing_hint') }}</p>
                    <label for="cb-funds-owner" class="form-label">{{ __('accounting.sharing_funds_owner') }}</label>
                    <select id="cb-funds-owner" name="owner_branch_id" class="form-select">
                        <option value="">{{ __('accounting.sharing_company') }}</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) old('owner_branch_id', $record->owner_branch_id) === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    <p id="cb-cash-owner-help" class="small text-muted mt-2 mb-0" hidden>{{ __('accounting.sharing_cash_form_hint') }}</p>
                </div>
                <fieldset class="cb-form-full">
                    <legend class="form-label fs-6">{{ __('accounting.sharing_allowed_branches') }} *</legend>
                    @php
                        $selectedAccess = array_map('intval', old('allowed_branch_ids', $record->sharing_configured ? $record->allowedBranches->pluck('id')->all() : []));
                    @endphp
                    <div class="row g-2">
                        @foreach($branches as $branch)
                            <div class="col-sm-6"><div class="form-check">
                                <input id="cb-access-{{ $branch->id }}" class="form-check-input" type="checkbox" name="allowed_branch_ids[]" value="{{ $branch->id }}" @checked(in_array((int) $branch->id, $selectedAccess, true))>
                                <label class="form-check-label" for="cb-access-{{ $branch->id }}">{{ $branch->name }}</label>
                            </div></div>
                        @endforeach
                    </div>
                    <p class="small text-muted mt-2 mb-0">{{ __('accounting.sharing_access_hint') }}</p>
                </fieldset>
            @endif
            <div class="cb-form-full cb-form-hint">{{ __('accounting.cash_bank_registration_hint') }}</div>
        </div>
        <div class="cb-form-footer"><button type="submit" class="coa-button coa-button-primary">{{ __('accounting.cash_bank_save') }}</button>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCashBank(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.cash-bank.index') }}">{{ __('accounting.cancel') }}</a>@endif</div>
    </form>
</div>
@endsection

@if($isOwner)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const type = document.getElementById('cb-account-type');
    const owner = document.getElementById('cb-funds-owner');
    const branches = Array.from(document.querySelectorAll('input[name="allowed_branch_ids[]"]'));
    const company = owner.querySelector('option[value=""]');

    function updateBranchAccess() {
        const cash = type.value === 'cash';
        owner.required = cash;
        company.disabled = cash;
        company.textContent = cash ? @json(__('accounting.sharing_cash_select_owner')) : @json(__('accounting.sharing_company'));
        document.getElementById('cb-cash-owner-help').hidden = !cash;
        branches.forEach(function (branch) {
            const ownsFunds = owner.value !== '' && branch.value === owner.value;
            branch.disabled = cash && !ownsFunds;
            if (cash) branch.checked = ownsFunds;
            else if (ownsFunds) branch.checked = true;
        });
    }

    type.addEventListener('change', updateBranchAccess);
    owner.addEventListener('change', updateBranchAccess);
    branches.forEach(branch => branch.addEventListener('change', updateBranchAccess));
    updateBranchAccess();
});
</script>
@endpush
@endif
