@if(!empty($expenseReminders) && ($expenseReminders['overdue'] || $expenseReminders['due_soon']))
<div class="alert alert-warning d-flex flex-wrap gap-3">
    <strong>{{ __('deferred_expense.outstanding') }}</strong>
    <span>{{ __('deferred_expense.overdue') }}: {{ $expenseReminders['overdue'] }}</span>
    <span>{{ __('deferred_expense.due_soon') }}: {{ $expenseReminders['due_soon'] }}</span>
    <a href="{{ route('tenant.expenses.index', ['payment_status' => 'outstanding']) }}">{{ __('messages.view_details') }}</a>
</div>
@endif
