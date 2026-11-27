@foreach($purchases as $purchase)
    @if(!$purchase->has_sold_items && $purchase->payments->contains(fn ($payment) => (float) $payment->amount > 0 && !$payment->reversal))
    <div class="modal fade" id="reversePurchasePayments-{{ $purchase->id }}" tabindex="-1" aria-labelledby="reversePurchasePaymentsLabel-{{ $purchase->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="reversePurchasePaymentsLabel-{{ $purchase->id }}">{{ __('accounting.purchase_reverse_payment') }} — {{ $purchase->purchase_no }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('accounting.cancel') }}"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">{{ __('accounting.purchase_reverse_payment_hint') }}</p>
                @foreach($purchase->payments as $payment)
                    @if((float) $payment->amount > 0 && !$payment->reversal)
                    <form class="border rounded p-3 mb-3" method="POST" action="{{ route('tenant.accounting.payables.payments.reverse', [$purchase, $payment]) }}">
                        @csrf
                        <p class="fw-bold">#{{ $payment->id }} · {{ $payment->paid_at->format('d M Y') }} · {{ $payment->method }} · {{ number_format($payment->amount, 2) }} {{ $currency }}</p>
                        <label class="form-label" for="reverse-date-{{ $payment->id }}">{{ __('accounting.entry_date') }}</label>
                        <input id="reverse-date-{{ $payment->id }}" class="form-control mb-2" name="reversal_date" type="date" min="{{ $payment->paid_at->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                        <label class="form-label" for="reverse-reason-{{ $payment->id }}">{{ __('accounting.reason') }}</label>
                        <textarea id="reverse-reason-{{ $payment->id }}" class="form-control mb-3" name="reason" maxlength="1000" required></textarea>
                        <button class="btn btn-outline-danger" type="submit">{{ __('accounting.purchase_reverse_payment') }} · {{ number_format($payment->amount, 2) }}</button>
                    </form>
                    @endif
                @endforeach
            </div>
        </div></div>
    </div>
    @endif
@endforeach
