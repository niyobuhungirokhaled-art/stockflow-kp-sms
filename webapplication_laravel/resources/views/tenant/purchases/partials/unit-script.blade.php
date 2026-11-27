        function updatePurchasePreview(row) {
            const product = row.querySelector('.product-select').selectedOptions[0];
            const unit = row.querySelector('.purchase-unit').selectedOptions[0];
            if (!product || !unit) return;
            const quantity = Number(row.querySelector('.quantity').value) || 0;
            const baseQuantity = Math.round(quantity * Number(unit.dataset.factor || 1) * 1000) / 1000;
            row.querySelector('.purchase-stock-preview').textContent = `${baseQuantity} ${product.dataset.baseUnit || ''} into stock`;
        }
        function updatePurchaseUnit(row, resetPrice = true) {
            const product = row.querySelector('.product-select').selectedOptions[0];
            const unit = row.querySelector('.purchase-unit').selectedOptions[0];
            if (!product || !unit) return;
            const factor = Number(unit.dataset.factor || 1);
            const decimal = product.dataset.decimal === '1' || factor !== 1;
            const quantity = row.querySelector('.quantity');
            quantity.step = decimal ? '0.001' : '1';
            quantity.min = decimal ? '0.001' : '1';
            if (resetPrice) row.querySelector('.unit-cost').value = Number((Number(product.dataset.price || 0) * factor).toFixed(6));
            row.querySelector('.purchase-cost-unit').textContent = `Cost per ${unit.textContent}`;
            calculateRowTotal(row);
        }
        function configurePurchaseUnits(row, preferredUnitId = null, enteredCost = null) {
            const product = row.querySelector('.product-select').selectedOptions[0];
            const select = row.querySelector('.purchase-unit');
            select.replaceChildren();
            const serialWrapper = row.querySelector('.purchase-serial-wrapper');
            if (serialWrapper) serialWrapper.hidden = product?.dataset.trackSerials !== '1';
            if (!product || !product.value) return;
            const base = new Option(product.dataset.baseUnit || 'Stock unit', product.dataset.baseUnitId || '');
            base.dataset.factor = '1';
            select.add(base);
            if (product.dataset.purchaseUnitId && product.dataset.purchaseUnitId !== product.dataset.baseUnitId) {
                const purchase = new Option(product.dataset.purchaseUnit, product.dataset.purchaseUnitId);
                purchase.dataset.factor = product.dataset.factor;
                select.add(purchase);
            }
            select.value = preferredUnitId === null ? (product.dataset.purchaseUnitId || base.value) : String(preferredUnitId);
            if (select.selectedIndex < 0) select.selectedIndex = 0;
            updatePurchaseUnit(row);
            if (enteredCost !== null && enteredCost !== '') {
                row.querySelector('.unit-cost').value = enteredCost;
                calculateRowTotal(row);
            }
            const selling = row.querySelector('.selling-price-wrapper');
            selling.style.display = 'block';
            row.querySelector('.selling-price-val').textContent = `${Number(product.dataset.sellPrice || 0).toLocaleString()} / ${product.dataset.baseUnit || 'unit'}`;
        }
        $(itemsBody).on('change', '.product-select', function() { configurePurchaseUnits(this.closest('tr')); });
        $(itemsBody).on('change', '.purchase-unit', function() { updatePurchaseUnit(this.closest('tr')); });
