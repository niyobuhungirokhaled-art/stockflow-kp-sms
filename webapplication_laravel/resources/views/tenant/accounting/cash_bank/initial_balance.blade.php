@extends('layouts.business')
@section('title', __('initial_cash.title'))
@include('tenant.accounting.statements.styles')
@section('content')
<div class="coa-page">
    <header class="coa-header"><div><h1>{{ __('initial_cash.title') }}</h1><p>{{ __('initial_cash.intro') }}</p></div>
        <a class="coa-button" href="{{ route('tenant.accounting.cash-bank.index', ['branch_id' => $branchId]) }}">{{ __('accounting.cash_bank') }}</a>
    </header>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="coa-panel p-3 mb-3">
        <form method="GET" action="{{ route('tenant.accounting.cash-bank.initial-balance.index') }}" class="d-flex gap-2 align-items-end">
            <div><label class="form-label" for="cash-initial-branch">{{ __('accounting.branch') }}</label><select class="form-select" id="cash-initial-branch" name="branch_id" required>
                @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
            </select></div><button class="coa-button" @disabled($branches->isEmpty())>{{ __('initial_cash.preview') }}</button>
        </form>
    </section>
    @if($plan)
        <section class="coa-panel p-3">
            <p>{{ $plan['account']->code }} — {{ $plan['account']->name }} · {{ __('initial_cash.date') }}: {{ $plan['date'] }}</p>
            <p>{{ __('initial_cash.ledger') }}: <strong>{{ number_format($plan['balance'], 2) }} {{ business_setting('currency', 'TZS') }}</strong></p>
            @if($plan['initialized'])
                <div class="alert alert-info">{{ __('initial_cash.completed') }}</div>
                <p>{{ __('initial_cash.actual') }} ({{ $plan['initialized']->entry_date }}): <strong>{{ number_format($plan['initialized']->actual_balance, 2) }}</strong></p>
            @else
                <p>{{ __('initial_cash.hint') }}</p>
                <form method="POST" action="{{ route('tenant.accounting.cash-bank.initial-balance.store') }}">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                    <input type="hidden" name="expected_hash" value="{{ $plan['hash'] }}">
                    <label class="form-label" for="initial-cash-actual">{{ __('initial_cash.actual') }}</label>
                    <input class="form-control mb-3" type="number" id="initial-cash-actual" name="actual_balance" min="0" max="999999999999.99" step="0.01" value="{{ old('actual_balance') }}" required data-ledger="{{ $plan['balance'] }}">
                    <p>{{ __('initial_cash.difference') }}: <strong id="initial-cash-difference" aria-live="polite">—</strong></p>
                    <label class="form-label" for="initial-cash-reason">{{ __('initial_cash.reason') }}</label>
                    <textarea class="form-control mb-3" id="initial-cash-reason" name="reason" maxlength="500" required>{{ old('reason') }}</textarea>
                    <button class="coa-button coa-button-primary" type="submit">{{ __('initial_cash.save') }}</button>
                </form>
                <script>
                    (() => {
                        const input = document.getElementById('initial-cash-actual');
                        const output = document.getElementById('initial-cash-difference');
                        const refresh = () => {
                            output.textContent = input.value === '' ? '—' : new Intl.NumberFormat(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(Number(input.value) - Number(input.dataset.ledger));
                        };
                        input.addEventListener('input', refresh);
                        refresh();
                    })();
                </script>
            @endif
        </section>
    @else
        <p>{{ __('initial_cash.empty') }}</p>
    @endif
</div>
@endsection
