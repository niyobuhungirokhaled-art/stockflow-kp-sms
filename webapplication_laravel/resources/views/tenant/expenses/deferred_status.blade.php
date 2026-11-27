@if($expense->expense_type !== 'stock')
<div class="small my-1">
    <span class="badge {{ $expense->is_overdue ? 'bg-danger' : ($expense->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark') }}">{{ __('deferred_expense.'.$expense->payment_status) }}</span>
    @if($expense->pay_later)
        @if($expense->is_overdue)<span class="badge bg-danger">{{ __('deferred_expense.overdue') }}</span>@endif
        <span class="d-block">{{ __('deferred_expense.paid_amount') }}: {{ number_format($expense->paid_amount, 2) }} · {{ __('deferred_expense.balance') }}: {{ number_format($expense->balance, 2) }}</span>
        <span class="d-block">{{ __('deferred_expense.due_date') }}: {{ $expense->due_date?->format('d M Y') }} @if($expense->payee) · {{ $expense->payee }} @endif</span>
    @endif
</div>
@endif
