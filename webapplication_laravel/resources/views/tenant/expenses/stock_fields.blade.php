<div class="mb-4">
    <label for="expense-type" class="form-label fw-bold">{{ __('messages.expense_type') }}</label>
    <select id="expense-type" name="expense_type" class="form-select" required>
        <option value="payment" @selected(old('expense_type', $expense->expense_type ?? 'payment') === 'payment')>{{ __('messages.expense_payment') }}</option>
        <option value="stock" @selected(old('expense_type', $expense->expense_type ?? 'payment') === 'stock')>{{ __('messages.expense_from_stock') }}</option>
    </select>
    @error('expense_type') <div class="text-danger small">{{ $message }}</div> @enderror
</div>
<div id="stock-expense-fields" class="mb-4" hidden>
    <p class="alert alert-info">{{ __('messages.expense_stock_hint') }}</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="expense-product" class="form-label fw-bold">{{ __('messages.expense_stock_product') }}</label>
            <select id="expense-product" name="product_id" class="form-select" disabled>
                <option value="">—</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" data-unit="{{ $product->unit?->short_name }}" data-stocks="{{ $product->stocks->pluck('quantity', 'branch_id')->toJson() }}" @selected(old('product_id', $expense->product_id ?? null) == $product->id)>{{ $product->name }} @if($product->sku) ({{ $product->sku }}) @endif</option>
                @endforeach
            </select>
            <div id="expense-stock-available" class="form-text" aria-live="polite"></div>
            @error('product_id') <div class="text-danger small">{{ $message }}</div> @enderror
            @error('stock') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="expense-quantity" class="form-label fw-bold">{{ __('messages.expense_stock_quantity') }}</label>
            <input id="expense-quantity" type="number" name="quantity" min="0.001" step="0.001" value="{{ old('quantity', $expense->quantity ?? '') }}" class="form-control" disabled>
            @error('quantity') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    </div>
    <div class="form-text">{{ __('messages.expense_stock_cost') }}</div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const type = document.getElementById('expense-type');
    const fields = document.getElementById('stock-expense-fields');
    const amount = document.querySelector('[name="amount"]');
    const payment = document.getElementById('expensePaymentAccount');
    const product = document.getElementById('expense-product');
    const branch = document.querySelector('[name="branch_id"]');
    const available = document.getElementById('expense-stock-available');
    const productSelect = window.jQuery && window.jQuery.fn.select2
        ? window.jQuery(product).select2({ theme: 'bootstrap-5', width: '100%', minimumResultsForSearch: 0 })
        : null;
    function update() {
        const stock = type.value === 'stock';
        fields.hidden = !stock;
        fields.querySelectorAll('input,select').forEach(input => { input.disabled = !stock; input.required = stock; });
        amount.disabled = stock;
        amount.required = !stock;
        amount.closest('.col-md-6').hidden = stock;
        if (payment) {
            payment.disabled = stock;
            payment.required = !stock;
            payment.closest('.col-md-6').hidden = stock;
        }
        const option = product.selectedOptions[0];
        const stocks = JSON.parse(option?.dataset.stocks || '{}');
        available.textContent = product.value ? @json(__('messages.expense_stock_available')) + ': ' + Number(stocks[branch?.value] || 0).toLocaleString() + ' ' + (option.dataset.unit || '') : '';
    }
    type.addEventListener('change', update);
    if (productSelect) {
        productSelect.on('change', update);
    } else {
        product.addEventListener('change', update);
    }
    branch?.addEventListener('change', update);
    update();
});
</script>
@endpush
