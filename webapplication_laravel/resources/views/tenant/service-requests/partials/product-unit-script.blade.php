function materialUnitPicker(productSelect, unitSelect, quantityInput, costInput, priceInput, hint, selectedUnitId, changed, snapshot = null) {
    function updateHint() {
        const product = availableProducts.find(p => String(p.id) === String(productSelect.value));
        const option = unitSelect.options[unitSelect.selectedIndex];
        const factor = Number(option?.dataset.factor) || 1;
        const base = product?.units?.[0]?.name || '';
        hint.textContent = product ? `${(Math.round(Number(quantityInput.value || 0) * factor * 1000) / 1000).toLocaleString(undefined, {maximumFractionDigits: 3})} ${base}` : '';
    }
    function selectUnit(resetPrice) {
        const product = availableProducts.find(p => String(p.id) === String(productSelect.value));
        const option = unitSelect.options[unitSelect.selectedIndex];
        quantityInput.step = product?.allows_decimal ? '0.001' : '1';
        quantityInput.min = product?.allows_decimal ? '0.001' : '1';
        if (resetPrice) {
            priceInput.value = option?.dataset.price ?? '';
            if (costInput) costInput.value = option?.dataset.cost ?? '0';
        }
        updateHint();
        changed();
    }
    function refresh(resetPrice = true, unitId = null) {
        const product = availableProducts.find(p => String(p.id) === String(productSelect.value));
        const units = (product?.units || []).map(unit => ({...unit}));
        if (snapshot?.material_id && Number(snapshot.conversion_factor) > 0 && String(snapshot.product_id) === String(product?.id)) {
            const savedUnit = {id: snapshot.unit_id, name: snapshot.unit_name,
                factor: Number(snapshot.conversion_factor), cost: Number(snapshot.unit_cost), price: Number(snapshot.unit_price)};
            const index = units.findIndex(unit => String(unit.id) === String(savedUnit.id));
            if (index >= 0) units[index] = savedUnit;
            else units.push(savedUnit);
        }
        unitSelect.innerHTML = units.map(unit =>
            `<option value="${unit.id ?? ''}" data-factor="${unit.factor}" data-cost="${unit.cost}" ${unit.price === null ? '' : `data-price="${unit.price}"`}>${escapeHtml(unit.name)}${unit.factor !== 1 ? ` (1 = ${unit.factor} ${escapeHtml(product.units[0].name)})` : ''}</option>`
        ).join('');
        const chosen = Array.from(unitSelect.options).find(option => String(option.value) === String(unitId));
        if (chosen) unitSelect.value = chosen.value;
        selectUnit(resetPrice);
    }
    unitSelect.addEventListener('change', () => selectUnit(true));
    quantityInput.addEventListener('input', updateHint);
    refresh(false, selectedUnitId);
    return refresh;
}
