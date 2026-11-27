<div class="modal fade" id="expenseDetailsModal-{{ $expense->id }}" tabindex="-1" aria-labelledby="expenseDetailsLabel-{{ $expense->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="expenseDetailsLabel-{{ $expense->id }}">{{ __('messages.expense_details') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.expense_close') }}"></button>
            </div>
            <div class="modal-body p-4">
                <h6 class="fw-bold fs-5 text-break mb-4">{{ $expense->title }}</h6>
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user())) @include('tenant.expenses.deferred_status') @endif
                <dl class="row g-3 mb-4">
                    <div class="col-12 col-sm-6">
                        <dt class="small text-muted">{{ __('messages.date') }}</dt>
                        <dd class="mb-0">{{ $expense->expense_date->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-sm-6">
                        <dt class="small text-muted">{{ __('messages.amount') }}</dt>
                        <dd class="fw-bold text-danger mb-0">{{ number_format($expense->amount, 2) }} {{ business_setting('currency', 'TZS') }}</dd>
                    </div>
                    <div class="col-12 col-sm-6">
                        <dt class="small text-muted">{{ __('messages.category') }}</dt>
                        <dd class="text-break mb-0">{{ $expense->category ?? '—' }}</dd>
                    </div>
                    <div class="col-12 col-sm-6">
                        <dt class="small text-muted">{{ __('messages.branch') }}</dt>
                        <dd class="text-break mb-0">{{ $expense->branch?->name ?? '—' }}</dd>
                    </div>
                    <div class="col-12 col-sm-6">
                        <dt class="small text-muted">{{ __('accounting.expense_payment_account') }}</dt>
                        <dd class="text-break mb-0">
                            @if($expense->expense_type === 'stock')
                                {{ __('expense_payment.stock') }}
                            @elseif($expense->paymentAccount)
                                {{ $expense->paymentAccount->code }} — {{ $expense->paymentAccount->name }}
                            @else
                                {{ __('expense_payment.not_recorded') }}
                            @endif
                        </dd>
                    </div>
                    <div class="col-12">
                        <dt class="small text-muted">{{ __('messages.created_by') }}</dt>
                        <dd class="text-break mb-0">{{ $expense->creator?->name ?? '—' }}</dd>
                    </div>
                </dl>
                @include('tenant.expenses.prepaid_schedule')
                <div class="border rounded-3 bg-light p-3">
                    <h6 class="fw-bold mb-2">{{ __('messages.description') }}</h6>
                    <div style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ filled($expense->note) ? $expense->note : __('messages.expense_no_description') }}</div>
                </div>
                @if($expense->pay_later && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user()))
                    @include('tenant.expenses.deferred_history')
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.expense_close') }}</button>
            </div>
        </div>
    </div>
</div>
