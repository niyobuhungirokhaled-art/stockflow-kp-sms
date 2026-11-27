@if(!$expense->reversed_at && (float) $expense->balance > 0 && ($canEditExpense || auth()->user()->isBusinessOwner()))
<div class="modal fade" id="expensePayment-{{ $expense->id }}" tabindex="-1" aria-labelledby="expensePaymentTitle-{{ $expense->id }}" aria-hidden="true">
    <div class="modal-dialog"><form method="POST" action="{{ route('tenant.expenses.payments.store', $expense) }}" class="modal-content">
        @csrf
        <input type="hidden" name="payment_token" value="{{ old('payment_token', (string) \Illuminate\Support\Str::uuid()) }}">
        <div class="modal-header"><h5 class="modal-title" id="expensePaymentTitle-{{ $expense->id }}">{{ __('deferred_expense.record_payment') }}: {{ $expense->title }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.expense_close') }}"></button></div>
        <div class="modal-body">
            <p>{{ __('deferred_expense.balance') }}: {{ number_format($expense->balance, 2) }}</p>
            <label class="form-label">{{ __('messages.amount') }}</label><input name="amount" type="number" min="0.01" max="{{ $expense->balance }}" step="0.01" class="form-control mb-3" required>
            <label class="form-label">{{ __('deferred_expense.payment_date') }}</label><input name="payment_date" type="date" min="{{ $expense->expense_date->toDateString() }}" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" class="form-control mb-3" required>
            <label class="form-label">{{ __('accounting.expense_payment_account') }}</label><select name="payment_account_id" class="form-select mb-3" required>
                <option value="">{{ __('accounting.select_account') }}</option>
                @foreach($deferredPaymentAccounts as $account)
                    @if(in_array((int) $expense->branch_id, $account->allowed_branch_ids, true))<option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>@endif
                @endforeach
            </select>
            <label class="form-label">{{ __('deferred_expense.reference') }}</label><input name="reference" maxlength="255" class="form-control">
        </div>
        <div class="modal-footer"><button class="btn btn-primary">{{ __('deferred_expense.record_payment') }}</button></div>
    </form></div>
</div>
@endif
