@if($expenseAccounting)
<div id="deferred-expense-fields" class="mb-4">
    <label for="expense-pay-later" class="form-label fw-bold">{{ __('deferred_expense.title') }}</label>
    <select id="expense-pay-later" name="pay_later" class="form-select">
        <option value="0">{{ __('deferred_expense.pay_now') }}</option>
        <option value="1" @selected(old('pay_later') == 1)>{{ __('deferred_expense.pay_later') }}</option>
    </select>
    <div id="deferred-expense-dates" class="row g-3 mt-1" hidden>
        <div class="col-md-6"><label class="form-label">{{ __('deferred_expense.due_date') }}</label><input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}"></div>
        <div class="col-md-6"><label class="form-label">{{ __('deferred_expense.payee') }}</label><input name="payee" maxlength="255" class="form-control" value="{{ old('payee') }}"></div>
        <p class="small text-muted">{{ __('deferred_expense.hint') }}</p>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const later = document.getElementById('expense-pay-later');
    const type = document.getElementById('expense-type');
    const prepaid = document.querySelector('[name="is_prepaid"][type="checkbox"]');
    const payment = document.getElementById('expensePaymentAccount');
    function updateDeferred() {
        const available = type?.value !== 'stock' && !prepaid?.checked;
        later.disabled = !available;
        document.getElementById('deferred-expense-fields').hidden = !available;
        const deferred = available && later.value === '1';
        const fields = document.getElementById('deferred-expense-dates');
        fields.hidden = !deferred;
        fields.querySelectorAll('input').forEach(input => { input.disabled = !deferred; input.required = deferred && input.name === 'due_date'; });
        if (payment) {
            const stock = type?.value === 'stock';
            payment.disabled = deferred || stock;
            payment.required = !deferred && !stock;
            payment.closest('.col-md-6').hidden = deferred || stock;
        }
    }
    later.addEventListener('change', updateDeferred);
    type?.addEventListener('change', updateDeferred);
    prepaid?.addEventListener('change', updateDeferred);
    document.querySelector('[name="product_id"]')?.addEventListener('change', updateDeferred);
    document.querySelector('[name="branch_id"]')?.addEventListener('change', updateDeferred);
    updateDeferred();
});
</script>
@endpush
@endif
