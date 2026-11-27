@extends('layouts.business')
@section('title', __('inventory_reconciliation.title'))
@include('tenant.accounting.statements.styles')

@section('content')
@php($currency = business_setting('currency', 'TZS'))
<div class="coa-page">
    <header class="coa-header">
        <div>
            <h1>{{ __('inventory_reconciliation.title') }}</h1>
            <p>{{ __('inventory_reconciliation.intro') }}</p>
        </div>
        <a class="coa-button" href="{{ route('tenant.accounting.statements.index', ['branch_id' => $branchId, 'to_date' => $plan['date'] ?? now()->toDateString()]) }}">{{ __('inventory_reconciliation.back') }}</a>
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <section class="coa-panel p-3 mb-3">
        <form method="GET" action="{{ route('tenant.accounting.statements.inventory-reconciliation.index') }}" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="inventory-branch">{{ __('accounting.branch') }}</label>
                <select id="inventory-branch" name="branch_id" class="form-select" required>
                    @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4"><button class="coa-button" type="submit" @disabled($branches->isEmpty())>{{ __('inventory_reconciliation.preview') }}</button></div>
        </form>
    </section>
    @if($plan)
        <p>{{ __('inventory_reconciliation.date') }}: <strong>{{ $plan['date'] }}</strong> · {{ $plan['branch'] }}</p>
        <div class="fy-stats mb-3">
            @foreach(['stock_value' => 'inventory_value', 'ledger_value' => 'ledger_value', 'difference' => 'difference'] as $label => $key)
                <div class="coa-panel fy-stat"><span>{{ __('inventory_reconciliation.'.$label) }}</span><strong>{{ number_format($plan[$key], 2) }} {{ $currency }}</strong></div>
            @endforeach
        </div>
        <section class="coa-panel p-3">
            <p>{{ __('inventory_reconciliation.scope') }}</p>
            @if($plan['difference'] == 0)
                <div class="alert alert-success mb-0">{{ __('inventory_reconciliation.aligned') }}</div>
            @else
                <p>{{ __('inventory_reconciliation.counterpart') }}</p>
                @if(! $plan['period_open'])<div class="alert alert-warning">{{ __('inventory_reconciliation.closed') }}</div>@endif
                <form method="POST" action="{{ route('tenant.accounting.statements.inventory-reconciliation.store') }}">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                    <input type="hidden" name="expected_hash" value="{{ $plan['hash'] }}">
                    <label class="form-label" for="inventory-reason">{{ __('inventory_reconciliation.reason') }}</label>
                    <textarea id="inventory-reason" name="reason" class="form-control mb-3" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                    <button type="submit" class="coa-button coa-button-primary" @disabled(! $plan['period_open'])>{{ __('inventory_reconciliation.apply') }}</button>
                </form>
            @endif
        </section>
    @else
        <div class="alert alert-info">{{ __('inventory_reconciliation.empty') }}</div>
    @endif
</div>
@endsection
