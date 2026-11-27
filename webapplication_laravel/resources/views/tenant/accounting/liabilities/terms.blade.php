<div class="col-12"><hr><h3 class="fs-6">{{ __('accounting.loan_terms') }}</h3></div>
<div class="col-12">
    <label for="loan-fixed-interest" class="form-label">{{ __('accounting.loan_fixed_interest_amount') }} ({{ business_setting('currency', 'TZS') }})</label>
    <input id="loan-fixed-interest" type="number" name="fixed_interest_amount" min="0" max="999999999999.99" step="0.01" value="{{ old('fixed_interest_amount', $loan->fixed_interest_amount ?? '') }}" class="form-control" aria-describedby="loan-fixed-interest-hint">
    <div id="loan-fixed-interest-hint" class="form-text">{{ __('accounting.loan_fixed_interest_hint') }}</div>
</div>
<div class="col-md-4">
    <label for="loan-rate" class="form-label">{{ __('accounting.loan_rate') }} (%)</label>
    <input id="loan-rate" type="number" name="interest_rate" min="0" max="1000" step="0.0001" value="{{ old('interest_rate', $loan->interest_rate ?? 0) }}" class="form-control" required>
</div>
<div class="col-md-4">
    <label for="loan-rate-period" class="form-label">{{ __('accounting.loan_rate_period') }}</label>
    <select id="loan-rate-period" name="rate_period" class="form-select">
        @foreach(['year', 'month'] as $value)<option value="{{ $value }}" @selected(old('rate_period', $loan->rate_period ?? 'year') === $value)>{{ __('accounting.loan_'.$value) }}</option>@endforeach
    </select>
</div>
<div class="col-md-4">
    <label for="loan-method" class="form-label">{{ __('accounting.loan_interest_method') }}</label>
    <select id="loan-method" name="interest_method" class="form-select">
        @foreach(['flat', 'reducing'] as $value)<option value="{{ $value }}" @selected(old('interest_method', $loan->interest_method ?? 'flat') === $value)>{{ __('accounting.loan_'.$value) }}</option>@endforeach
    </select>
</div>
<div class="col-md-3">
    <label for="loan-term" class="form-label">{{ __('accounting.loan_term') }}</label>
    <input id="loan-term" type="number" name="term_length" min="1" max="360" step="1" value="{{ old('term_length', $loan->term_months ?? 12) }}" class="form-control" required>
</div>
<div class="col-md-3">
    <label for="loan-unit" class="form-label">{{ __('accounting.loan_term_unit') }}</label>
    <select id="loan-unit" name="term_unit" class="form-select">
        @foreach(['months', 'years'] as $value)<option value="{{ $value }}" @selected(old('term_unit', 'months') === $value)>{{ __('accounting.loan_'.$value) }}</option>@endforeach
    </select>
</div>
<div class="col-md-3">
    <label for="loan-frequency" class="form-label">{{ __('accounting.loan_frequency') }}</label>
    <select id="loan-frequency" name="frequency" class="form-select">
        @foreach(['monthly', 'weekly', 'end'] as $value)<option value="{{ $value }}" @selected(old('frequency', $loan->frequency ?? 'monthly') === $value)>{{ __('accounting.loan_'.$value) }}</option>@endforeach
    </select>
</div>
<div class="col-md-3">
    <label for="loan-first-due" class="form-label">{{ __('accounting.loan_first_due') }}</label>
    <input id="loan-first-due" type="date" name="first_due_on" value="{{ old('first_due_on', isset($loan) ? $loan->first_due_on->toDateString() : '') }}" class="form-control">
</div>
<div class="col-12">
    <label for="loan-maturity-preview" class="form-label">{{ __('accounting.loan_deadline') }}</label>
    <input id="loan-maturity-preview" type="date" class="form-control" readonly>
</div>
<div class="col-md-4">
    <label for="loan-penalty-type" class="form-label">{{ __('accounting.loan_penalty_type') }}</label>
    <select id="loan-penalty-type" name="penalty_type" class="form-select">
        @foreach(['none', 'fixed', 'percent'] as $value)<option value="{{ $value }}" @selected(old('penalty_type', $loan->penalty_type ?? 'none') === $value)>{{ __('accounting.loan_'.$value) }}</option>@endforeach
    </select>
</div>
<div class="col-md-4">
    <label for="loan-penalty-value" class="form-label">{{ __('accounting.loan_penalty_value') }}</label>
    <input id="loan-penalty-value" type="number" name="penalty_value" min="0" step="0.0001" value="{{ old('penalty_value', $loan->penalty_value ?? 0) }}" class="form-control">
</div>
<div class="col-md-4">
    <label for="loan-grace" class="form-label">{{ __('accounting.loan_grace') }}</label>
    <input id="loan-grace" type="number" name="grace_days" min="0" max="365" step="1" value="{{ old('grace_days', $loan->grace_days ?? 0) }}" class="form-control">
</div>
@foreach(['interest', 'penalty'] as $part)
<div class="col-md-6">
    <label for="loan-{{ $part }}-account" class="form-label">{{ __('accounting.loan_'.$part.'_account') }}</label>
    <select id="loan-{{ $part }}-account" name="{{ $part }}_account_id" class="form-select" required>
        @foreach($expenseAccounts as $account)
            <option value="{{ $account->id }}" @selected((int) old($part.'_account_id', isset($loan) ? $loan->{$part.'_account_id'} : $expenseAccounts->firstWhere('code', '5280')?->id) === $account->id)>{{ $account->code }} — {{ $account->name }}</option>
        @endforeach
    </select>
</div>
@endforeach
<div class="col-12"><div class="alert alert-info small mb-0">{{ __('accounting.loan_calculation_hint') }}<br>{{ __('accounting.loan_penalty_hint') }}<br>{{ __('accounting.loan_accounting_hint') }}</div></div>
