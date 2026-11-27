@extends('layouts.business')
@section('title', __('accounting.simple_mapping_title'))
@include('tenant.accounting.cash_bank.styles')
@section('content')
<div class="coa-page">
    <header class="coa-header">
        <div><div class="coa-eyebrow">{{ __('accounting.cash_bank') }}</div><h1>{{ __('accounting.simple_mapping_title') }}</h1><p>{{ __('accounting.simple_mapping_intro') }}</p></div>
        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.index') }}" class="coa-button">{{ __('accounting.simple_mapping_back_payments') }}</a>@endif
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <div class="row g-4">
        <div class="col-lg-5">
            <section class="coa-panel p-4 h-100">
                <h2 class="h5 fw-bold">{{ __('accounting.simple_mapping_cash') }}</h2>
                <p class="text-muted small">{{ __('accounting.simple_mapping_cash_hint') }}</p>
                @forelse($branches as $branch)
                    <div class="d-flex justify-content-between align-items-center gap-3 border-top py-3">
                        <span class="fw-semibold">{{ $branch->name }}</span>
                        @if($cashAccounts->has($branch->id))
                            <span class="badge bg-success-subtle text-success">{{ __('accounting.simple_mapping_ready') }}</span>
                        @else
                            <form method="POST" action="{{ route('tenant.accounting.cash-bank.mapping.cash') }}">
                                @csrf
                                <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                <button type="submit" class="coa-button">{{ __('accounting.simple_mapping_enable_cash') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">{{ __('accounting.simple_mapping_need_branch') }}</p>
                @endforelse
            </section>
        </div>
        <div class="col-lg-7">
            <section class="coa-panel p-4">
                <h2 class="h5 fw-bold">{{ __('accounting.simple_mapping_bank') }}</h2>
                <p class="text-muted small">{{ __('accounting.simple_mapping_bank_hint') }}</p>
                @if($accounts->isEmpty())
                    <p>{{ __('accounting.simple_mapping_no_bank') }}</p>
                    <a href="{{ route('tenant.accounting.cash-bank.create') }}" class="coa-button">{{ __('accounting.cash_bank_register') }}</a>
                @else
                    <form method="POST" action="{{ route('tenant.accounting.cash-bank.mapping.save') }}" id="simple-mapping-form">
                        @csrf
                        <label for="simple-account" class="form-label">{{ __('accounting.account') }} *</label>
                        <select id="simple-account" name="account_id" class="form-select mb-3" required>
                            <option value="">{{ __('accounting.funding_choose') }}</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" data-owner="{{ $account->funding_owner_branch_id }}" data-branches="{{ implode(',', $account->allowed_branch_ids) }}" data-configured="{{ $account->sharing_configured ? '1' : '0' }}" @selected((int) old('account_id') === (int) $account->id)>{{ $account->funding_display_name }} · {{ __('accounting.cash_bank_type_'.$account->payment_channel) }}</option>
                            @endforeach
                        </select>
                        <label for="simple-owner" class="form-label">{{ __('accounting.sharing_funds_owner') }}</label>
                        <select id="simple-owner" name="owner_branch_id" class="form-select mb-3">
                            <option value="">{{ __('accounting.sharing_company') }}</option>
                            @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) old('owner_branch_id') === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
                        </select>
                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">{{ __('accounting.simple_mapping_branches') }} *</legend>
                            @foreach($branches as $branch)
                                <div class="form-check mb-2">
                                    <input id="simple-branch-{{ $branch->id }}" type="checkbox" name="allowed_branch_ids[]" value="{{ $branch->id }}" class="form-check-input" @checked(in_array((int) $branch->id, array_map('intval', old('allowed_branch_ids', [])), true))>
                                    <label for="simple-branch-{{ $branch->id }}" class="form-check-label">{{ $branch->name }}</label>
                                </div>
                            @endforeach
                        </fieldset>
                        <button type="submit" class="coa-button coa-button-primary">{{ __('accounting.simple_mapping_save') }}</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('simple-mapping-form');
    if (!form) return;
    const account = document.getElementById('simple-account');
    const owner = document.getElementById('simple-owner');
    const branches = Array.from(form.querySelectorAll('input[name="allowed_branch_ids[]"]'));
    function includeOwner() {
        branches.forEach(branch => { if (owner.value && branch.value === owner.value) branch.checked = true; });
    }
    account.addEventListener('change', function () {
        const selected = account.selectedOptions[0];
        owner.value = selected?.dataset.owner || '';
        const ids = (selected?.dataset.branches || '').split(',');
        branches.forEach(branch => {
            branch.checked = ids.includes(branch.value) || (account.value && selected.dataset.configured !== '1' && branches.length === 1);
        });
        includeOwner();
    });
    owner.addEventListener('change', includeOwner);
    branches.forEach(branch => branch.addEventListener('change', includeOwner));
});
</script>
@endpush
