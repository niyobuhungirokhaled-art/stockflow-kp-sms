<h6>{{ __('deferred_expense.history') }}</h6>
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>{{ __('deferred_expense.payment_date') }}</th><th>{{ __('messages.amount') }}</th><th>{{ __('accounting.expense_payment_account') }}</th><th>{{ __('deferred_expense.reference') }}</th></tr></thead><tbody>
@foreach($expense->payments as $payment)
<tr><td>{{ $payment->payment_date->format('d M Y') }}</td><td>{{ number_format($payment->amount, 2) }}</td><td>{{ $payment->paymentAccount?->name }}</td><td>{{ $payment->reference }}</td></tr>
@endforeach
</tbody></table></div>
