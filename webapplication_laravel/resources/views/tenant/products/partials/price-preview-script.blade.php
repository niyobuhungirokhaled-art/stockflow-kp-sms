function updatePreview() {
    const buyInput = document.getElementById('buy_price');
    const sellInput = document.getElementById('sell_price');
    if (!buyInput || !sellInput) return;

    const factor = Number(document.getElementById('purchase_unit_factor')?.value);
    const mapped = !!document.getElementById('purchase_unit_id')?.value && factor > 0;
    const readPrice = input => input?.value?.trim() ? Number(input.value) : NaN;
    const baseBuy = readPrice(buyInput);
    const buy = mapped ? baseBuy * factor : baseBuy;
    const sell = readPrice(mapped ? document.getElementById('purchase_unit_sell_price_override') : sellInput);
    const profit = sell - buy;
    const valid = Number.isFinite(buy) && Number.isFinite(sell);
    const money = new Intl.NumberFormat(@json(app()->getLocale()), {
        minimumFractionDigits: 2, maximumFractionDigits: 2,
    });
    const currency = @json(business_setting('currency', 'TZS'));
    const setText = (id, text) => {
        const element = document.getElementById(id);
        if (element) element.textContent = text;
    };
    const unitOption = document.getElementById('main_unit_id')?.selectedOptions[0];
    const unit = unitOption?.dataset.unitName || '';
    const profitLabel = @json(__('product_units.package_profit'));
    setText('profit_unit_label', unit ? profitLabel.replace(':purchase', unit) : @json(__('messages.profit_per_unit')));
    setText('profit_preview', valid ? `${currency} ${money.format(profit)}` : '—');
    setText('margin_preview', valid && sell > 0 ? `${(profit / sell * 100).toFixed(1)}%` : '—');
    setText('markup_preview', valid && buy > 0 ? `${(profit / buy * 100).toFixed(1)}%` : '—');

    const stockInput = document.getElementById('initial_stock');
    const quantityUnit = stockInput?.closest('form')?.querySelector('[data-quantity-unit="initial_stock"]');
    // Read the selected quantity unit directly so changes cannot use a stale cached quantity.
    const stockFactor = mapped && quantityUnit?.value === 'purchase' ? factor : 1;
    const stock = readPrice(stockInput) * stockFactor;
    const stockValue = baseBuy * stock;
    setText('stock_value_preview', Number.isFinite(stockValue) ? `${currency} ${money.format(stockValue)}` : '—');
}
