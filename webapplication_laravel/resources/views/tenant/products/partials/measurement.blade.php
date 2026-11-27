@php
    $savedStockUnit = old('unit_id', $product->unit_id ?? '');
    $savedPackageUnit = old('purchase_unit_id', $product->purchase_unit_id ?? '');
    $isMapped = filled($savedPackageUnit) && (string) $savedPackageUnit !== (string) $savedStockUnit;
    $mainUnitValue = $isMapped ? $savedPackageUnit : $savedStockUnit;
    $smallUnitValue = $isMapped ? $savedStockUnit : '';
    $hasPackageUnit = $isMapped
        || $errors->hasAny(['purchase_unit_id', 'purchase_unit_factor', 'purchase_unit_sell_price']);
@endphp
<input type="hidden" name="unit_id" id="unit_id" value="{{ $savedStockUnit }}">
<input type="hidden" name="purchase_unit_id" id="purchase_unit_id" value="{{ $isMapped ? $savedPackageUnit : '' }}">
<div class="col-12 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <label for="main_unit_id" id="main_unit_label" class="form-label mb-0">{{ __('messages.unit') }} <span class="text-danger">*</span></label>
        @if(!isset($product))
            <button type="button" class="btn btn-link p-0 text-decoration-none small fw-semibold" data-bs-toggle="modal" data-bs-target="#createUnitModal">
                <i class="bi bi-plus-circle"></i> Add Unit
            </button>
        @endif
    </div>
    <select id="main_unit_id" class="form-select select2 @error('unit_id') is-invalid @enderror @error('purchase_unit_id') is-invalid @enderror" required>
        <option value="">{{ __('messages.select_unit') }}</option>
        @foreach($units as $measurementUnit)
            <option value="{{ $measurementUnit->id }}" data-unit-name="{{ $measurementUnit->name }}" @selected((string) $mainUnitValue === (string) $measurementUnit->id)>{{ $measurementUnit->name }} ({{ $measurementUnit->short_name }})</option>
        @endforeach
    </select>
    @error('unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    @error('purchase_unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12 mb-3" id="decimal_quantity_settings">
    <input type="hidden" name="allows_decimal" value="0">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="allows_decimal" id="allows_decimal" value="1" @checked(old('allows_decimal', $product->allows_decimal ?? false))>
        <label class="form-check-label" for="allows_decimal">{{ __('product_units.allow_decimal') }}</label>
    </div>
    <div class="form-text">{{ __('product_units.decimal_help') }}</div>
    @error('allows_decimal')<div class="text-danger small">{{ $message }}</div>@enderror
</div>
<div class="col-12 mb-3">
    <details class="product-unit-settings border rounded-3 p-3 bg-light" id="advanced_unit_settings" @if($hasPackageUnit) open @endif>
        <summary class="fw-semibold">
            {{ __('product_units.title') }}
            <span class="text-muted fw-normal small" data-advanced-toggle-text>— {{ $hasPackageUnit ? __('product_units.hide') : __('product_units.show') }}</span>
        </summary>
        <p class="small text-muted mt-2 mb-3">{{ __('product_units.packing_description') }}</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="small_unit_id" id="small_unit_label" class="form-label">{{ __('product_units.small_unit') }}</label>
                <select id="small_unit_id" class="form-select">
                    <option value="">{{ __('product_units.no_package') }}</option>
                    @foreach($units as $measurementUnit)
                        <option value="{{ $measurementUnit->id }}" data-unit-name="{{ $measurementUnit->name }}" @selected((string) $smallUnitValue === (string) $measurementUnit->id)>{{ $measurementUnit->name }} ({{ $measurementUnit->short_name }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6" id="unit_conversion_settings">
                <label for="purchase_unit_factor" id="purchase_unit_factor_label" class="form-label">{{ __('product_units.factor') }}</label>
                <input type="number" id="purchase_unit_factor" name="purchase_unit_factor" aria-describedby="purchase_unit_factor_help" class="form-control @error('purchase_unit_factor') is-invalid @enderror" min="0.000001" step="0.000001" value="{{ old('purchase_unit_factor', $product->purchase_unit_factor ?? 1) }}">
                <div class="form-text" id="purchase_unit_factor_help" aria-live="polite">{{ __('product_units.choose_units') }}</div>
                @error('purchase_unit_factor')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12" id="small_unit_price_settings">
                <label for="small_unit_sell_price" id="small_unit_sell_price_label" class="form-label">{{ __('product_units.base_sell_price_dynamic', ['stock' => __('product_units.small_unit')]) }}</label>
                <input type="number" id="small_unit_sell_price" class="form-control" min="0" step="0.01" placeholder="0.00">
            </div>
            <div class="col-12">
                <label for="purchase_unit_sell_price" id="purchase_unit_sell_price_label" class="form-label">{{ __('product_units.sell_price') }}</label>
                <input type="hidden" id="purchase_unit_sell_price_override" name="purchase_unit_sell_price" value="{{ old('purchase_unit_sell_price', $product->purchase_unit_sell_price ?? '') }}">
                <input type="number" id="purchase_unit_sell_price" aria-describedby="purchase_unit_sell_price_help" class="form-control @error('purchase_unit_sell_price') is-invalid @enderror" min="0" step="0.01" value="{{ old('purchase_unit_sell_price', $product->purchase_unit_sell_price ?? '') }}" placeholder="{{ __('product_units.optional') }}">
                <div class="form-text" id="purchase_unit_sell_price_help">{{ __('product_units.package_price_help') }}</div>
                @error('purchase_unit_sell_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

        </div>
        <div class="border-top mt-3 pt-3" id="package_summary" aria-live="polite" hidden>
            <div id="package_cost"></div>
            <div class="fw-bold" id="package_profit"></div>
        </div>
    </details>
</div>

@push('scripts')
<script>
    (() => {
        function initializeUnitLabels() {
            const factorInput = document.getElementById('purchase_unit_factor');
            const mainSelect = document.getElementById('main_unit_id');
            const smallSelect = document.getElementById('small_unit_id');
            const stockHidden = document.getElementById('unit_id');
            const purchaseHidden = document.getElementById('purchase_unit_id');
            if (!factorInput || !mainSelect || !smallSelect || !stockHidden || !purchaseHidden) return;
            // Top unit = big unit. When a small unit is mapped, it becomes the stock unit.
            const mapped = () => !!smallSelect.value && !!mainSelect.value && smallSelect.value !== mainSelect.value;
            const stockSelect = {
                get value() { return mapped() ? smallSelect.value : mainSelect.value; },
                get selectedOptions() { return (mapped() ? smallSelect : mainSelect).selectedOptions; },
            };
            const purchaseSelect = {
                get value() { return mapped() ? mainSelect.value : ''; },
                get selectedOptions() { return mainSelect.selectedOptions; },
            };
            const sellPriceInput = factorInput.closest('form').querySelector('#sell_price');
            const buyPriceInput = factorInput.closest('form').querySelector('#buy_price');
            const packagePriceInput = document.getElementById('purchase_unit_sell_price');
            const packagePriceOverride = document.getElementById('purchase_unit_sell_price_override');
            const smallPriceInput = document.getElementById('small_unit_sell_price');
            smallPriceInput.addEventListener('input', () => {
                if (!sellPriceInput) return;
                sellPriceInput.value = smallPriceInput.value;
                sellPriceInput.dispatchEvent(new Event('input', { bubbles: true }));
            });
            // Roller price field moved to the pricing section.
            const packagePriceCol = packagePriceInput.closest('.col-12');
            if (packagePriceCol) packagePriceCol.hidden = true;

            // Big-unit price fields shown in "3. Product prices" when a small unit is mapped.
            const makeBigPriceCol = (realInput, key) => {
                const realCol = realInput?.closest('.col-md-6');
                if (!realCol) return null;
                const col = document.createElement('div');
                col.className = 'col-md-6 mb-3';
                col.hidden = true;
                col.innerHTML = `<label class="form-label" for="big_${key}_price"><span data-big-label></span> <span class="text-danger">*</span></label>
                    <input type="number" id="big_${key}_price" class="form-control" min="0" step="0.01" placeholder="0.00">
                    <div class="form-text" data-big-info aria-live="polite"></div>`;
                realCol.parentNode.insertBefore(col, realCol);
                return { col, realCol, input: col.querySelector('input'), label: col.querySelector('[data-big-label]'), info: col.querySelector('[data-big-info]') };
            };
            const bigBuy = makeBigPriceCol(buyPriceInput, 'buy');
            const bigSell = makeBigPriceCol(sellPriceInput, 'sell');
            const currentFactor = () => Number(factorInput.value);
            bigBuy?.input.addEventListener('input', () => {
                const f = currentFactor();
                const v = bigBuy.input.value === '' ? NaN : Number(bigBuy.input.value);
                buyPriceInput.value = Number.isFinite(v) && f > 0 ? (v / f).toFixed(2) : '';
                buyPriceInput.dispatchEvent(new Event('input', { bubbles: true }));
            });
            bigSell?.input.addEventListener('input', () => {
                // Independent price: does not change the small-unit selling price.
                packagePriceOverride.value = bigSell.input.value;
                packagePriceInput.value = bigSell.input.value;
                updateUnitLabels();
            });

            @php($unitLabels = array_replace(Lang::get('product_units', [], 'en'), __('product_units')))
            const labels = @json($unitLabels);
            const formatter = new Intl.NumberFormat(@json(app()->getLocale()), { maximumFractionDigits: 6 });
            const moneyFormatter = new Intl.NumberFormat(@json(app()->getLocale()), { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const currency = @json(business_setting('currency', 'TZS'));
            const quantitySelectors = [...factorInput.closest('form').querySelectorAll('[data-quantity-unit]')];
            const unitName = select => {
                if (!select.value) return '';
                const option = select.selectedOptions[0];
                return (option?.dataset.unitName || option?.textContent?.replace(/\s*\([^()]*\)\s*$/, '') || '').trim().replace(/\s+/g, ' ');
            };
            const renderLabel = (template, values) => template.replace(/:stock|:purchase|:factor/g, key => values[key.slice(1)]);

            let previousStockUnit = null;
            function updateUnitLabels() {
                stockHidden.value = stockSelect.value;
                purchaseHidden.value = purchaseSelect.value;
                const stock = unitName(stockSelect);
                const purchase = unitName(purchaseSelect) || stock;
                const decimalCheckbox = document.getElementById('allows_decimal');
                const measured = /\b(kg|g|gram|grams|kilogram|kilograms|kilo|l|lt|ltr|litre|litres|liter|liters|lita|ml|m|metre|metres|meter|meters|metter|mita|cm|mm)\b/i.test(stock);
                if (previousStockUnit !== null && previousStockUnit !== stockSelect.value && measured
                    && !document.getElementById('track_serials')?.checked) {
                    decimalCheckbox.checked = true;
                }
                previousStockUnit = stockSelect.value;
                const factor = purchaseSelect.value ? Number(factorInput.value) : 1;
                const values = { stock, purchase, factor: formatter.format(factor) };

                document.getElementById('purchase_unit_factor_label').textContent = stock && purchase
                    ? renderLabel(labels.factor_dynamic, values) : labels.factor;
                document.getElementById('purchase_unit_factor_help').textContent = stock && purchase && Number.isFinite(factor) && factor > 0
                    ? renderLabel(labels.factor_help_dynamic, values) : labels.choose_units;
                document.getElementById('main_unit_label').firstChild.textContent = `${purchaseSelect.value ? labels.large_unit : @json(__('messages.unit'))} `;
                document.getElementById('unit_conversion_settings').hidden = !purchaseSelect.value;
                document.getElementById('small_unit_price_settings').hidden = !purchaseSelect.value;
                document.getElementById('small_unit_sell_price_label').textContent = renderLabel(labels.base_sell_price_dynamic, values);
                if (sellPriceInput && document.activeElement !== smallPriceInput) smallPriceInput.value = sellPriceInput.value;
                factorInput.disabled = !purchaseSelect.value;
                factorInput.required = !!purchaseSelect.value;
                document.getElementById('purchase_unit_sell_price_label').textContent = purchase
                    ? renderLabel(labels.sell_price_dynamic, values) : labels.sell_price;

                packagePriceInput.disabled = !purchaseSelect.value;
                if (!purchaseSelect.value) {
                    packagePriceOverride.value = '';
                }
                // Big-unit selling price is set independently (no ratio link).
                packagePriceInput.value = purchaseSelect.value ? packagePriceOverride.value : '';

                const isMapped = !!purchaseSelect.value && factor > 0;
                [[bigBuy, 'buy'], [bigSell, 'sell']].forEach(([big, kind]) => {
                    if (!big) return;
                    big.col.hidden = !isMapped;
                    big.realCol.hidden = isMapped;
                    big.input.required = isMapped;
                    if (!isMapped) return;
                    big.label.textContent = renderLabel(kind === 'buy' ? labels.buy_price_dynamic : labels.base_sell_price_dynamic, { ...values, stock: purchase });
                    const smallValue = kind === 'buy' ? buyPriceInput.value : sellPriceInput.value;
                    if (document.activeElement !== big.input) {
                        const bigValue = kind === 'sell' ? packagePriceInput.value : (smallValue === '' ? '' : (Number(smallValue) * factor).toFixed(2));
                        big.input.value = bigValue;
                    }
                    big.info.textContent = kind === 'buy' && smallValue !== '' && Number.isFinite(Number(smallValue))
                        ? `= ${currency} ${moneyFormatter.format(Number(smallValue))} / ${stock}` : '';
                });

                factorInput.closest('form').querySelectorAll('[data-base-price-label]').forEach(label => {
                    if (stock) label.textContent = renderLabel(label.dataset.basePriceLabel === 'buy' ? labels.buy_price_dynamic : labels.base_sell_price_dynamic, values);
                });
                factorInput.closest('form').querySelectorAll('[data-stock-price-unit]').forEach(label => {
                    label.textContent = stock ? `(${currency} / ${stock})` : '';
                });
                [[buyPriceInput, 'buy_price_unit_info'], [sellPriceInput, 'sell_price_unit_info']].forEach(([input, infoId]) => {
                    const info = document.getElementById(infoId);
                    if (!input || !info) return;
                    info.textContent = stock ? renderLabel(labels.price_unit_help, values) : labels.choose_units;
                    const price = input.value === '' ? NaN : Number(input.value);
                    if (!stock || !Number.isFinite(price) || price < 0) return;
                    info.textContent = `${currency} ${moneyFormatter.format(price)} / ${stock}`;
                    if (purchaseSelect.value && purchaseSelect.value !== stockSelect.value && Number.isFinite(factor) && factor > 0) {
                        const packagePrice = input === sellPriceInput ? (packagePriceOverride.value === '' ? NaN : Number(packagePriceOverride.value)) : price * factor;
                        if (Number.isFinite(packagePrice) && packagePrice >= 0) {
                            info.textContent += ` · ${currency} ${moneyFormatter.format(packagePrice)} / ${purchase}`;
                        }
                    }
                });

                quantitySelectors.forEach(select => {
                    const field = select.dataset.quantityUnit;
                    const input = factorInput.closest('form').querySelector(`[name="${field}"]`);
                    const equivalent = factorInput.closest('form').querySelector(`[data-quantity-equivalent="${field}"]`);
                    select.options[0].textContent = stock || labels.base_unit;
                    select.options[1].textContent = purchaseSelect.value ? purchase : labels.purchase_unit;
                    select.options[1].disabled = !purchaseSelect.value;
                    // Keep a rejected package choice visible so it can be corrected.
                    const multiplier = select.value === 'purchase' ? (purchaseSelect.value ? factor : NaN) : 1;
                    const quantity = Number(input.value) * multiplier;
                    input.dataset.baseQuantity = quantity;
                    input.step = document.getElementById('allows_decimal').checked ? '0.001' : '1';
                    equivalent.textContent = input.value !== '' && Number.isFinite(quantity) && stock
                        ? renderLabel(labels.stored_as, { ...values, factor: formatter.format(quantity) }) : '';
                });
                const cost = Number(buyPriceInput?.value) * factor;
                const revenue = Number(packagePriceInput.value);
                const validSummary = purchaseSelect.value && buyPriceInput?.value !== '' && packagePriceInput.value !== '' && Number.isFinite(cost) && Number.isFinite(revenue) && factor > 0;
                document.getElementById('package_summary').hidden = !validSummary;
                document.getElementById('package_cost').textContent = `${renderLabel(labels.package_cost, values)}: ${currency} ${moneyFormatter.format(cost)}`;
                document.getElementById('package_profit').textContent = `${renderLabel(labels.package_profit, values)}: ${currency} ${moneyFormatter.format(revenue - cost)}`;
                if (typeof updatePreview === 'function') updatePreview();
            }

            // Select2 emits jQuery change events when its selected unit changes.
            if (window.jQuery) {
                window.jQuery(mainSelect).on('change', updateUnitLabels);
                window.jQuery(smallSelect).on('change', updateUnitLabels);
            } else {
                mainSelect.addEventListener('change', updateUnitLabels);
                smallSelect.addEventListener('change', updateUnitLabels);
            }
            quantitySelectors.forEach(select => {
                select.addEventListener('change', updateUnitLabels);
                factorInput.closest('form').querySelector(`[name="${select.dataset.quantityUnit}"]`)?.addEventListener('input', updateUnitLabels);
            });
            document.getElementById('allows_decimal').addEventListener('change', updateUnitLabels);
            factorInput.addEventListener('input', updateUnitLabels);
            sellPriceInput?.addEventListener('input', updateUnitLabels);
            buyPriceInput?.addEventListener('input', updateUnitLabels);
            packagePriceInput.addEventListener('input', function() {
                packagePriceOverride.value = this.value;
                updateUnitLabels();
            });
            packagePriceInput.addEventListener('blur', updateUnitLabels);
            const advanced = document.getElementById('advanced_unit_settings');
            advanced?.addEventListener('toggle', () => {
                advanced.querySelector('[data-advanced-toggle-text]').textContent = `— ${advanced.open ? labels.hide : labels.show}`;
            });
            updateUnitLabels();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeUnitLabels);
        } else {
            initializeUnitLabels();
        }
    })();
</script>
@endpush
