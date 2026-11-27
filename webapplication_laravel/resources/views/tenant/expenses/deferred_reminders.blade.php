@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="alert alert-info d-flex flex-wrap gap-4">
    <span>{{ __('deferred_expense.outstanding') }}: <strong>{{ number_format($reminders['balance'] ?? 0, 2) }} {{ business_setting('currency', 'TZS') }}</strong></span>
    <a href="{{ route('tenant.expenses.index', array_merge(request()->except('page'), ['payment_status' => 'overdue'])) }}">{{ __('deferred_expense.overdue') }}: {{ $reminders['overdue'] ?? 0 }}</a>
    <span>{{ __('deferred_expense.due_soon') }}: {{ $reminders['due_soon'] ?? 0 }}</span>
</div>
<form method="GET" action="{{ route('tenant.expenses.index') }}" class="mb-3 d-flex gap-2">
    @foreach(request()->except(['page', 'payment_status']) as $key => $value)
        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <select name="payment_status" class="form-select w-auto" aria-label="{{ __('deferred_expense.title') }}">
        <option value="">{{ __('deferred_expense.all') }}</option>
        @foreach(['outstanding', 'pending', 'partially_paid', 'paid', 'overdue', 'due_soon'] as $status)<option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ __('deferred_expense.'.$status) }}</option>@endforeach
    </select>
    <button class="btn btn-primary">{{ __('messages.apply_filter') }}</button>
</form>
