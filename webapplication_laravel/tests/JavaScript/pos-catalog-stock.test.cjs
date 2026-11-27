const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const template = fs.readFileSync(path.join(__dirname,
    '../../resources/views/tenant/sales/create.blade.php'), 'utf8');
const source = template.slice(template.indexOf('        function syncCatalogStock('),
    template.indexOf('        function updateCatalog()'));

function entry(id, stock, type = 'product') {
    function classes() {
        const values = new Set();
        return {
            values,
            add(...names) { names.forEach(name => values.add(name)); },
            remove(...names) { names.forEach(name => values.delete(name)); },
            toggle(name, on) { if (on) values.add(name); else values.delete(name); },
        };
    }
    return { id, type, stock, inStock: stock > 0,
        el: { classList: classes() },
        stockBadgeEl: { textContent: '', classList: classes() }, zoomEl: {} };
}

function setup(entries) {
    let updates = 0;
    const context = { catalogIndex: entries, updateCatalog() { updates++; },
        $(el) { return { data(key, value) { el[key] = value; } }; } };
    vm.createContext(context);
    vm.runInContext(source, context);
    return { sync: quantities => context.syncCatalogStock(new Map(quantities)),
        updates: () => updates };
}

test('cart reservations decrease stock and restore it on reduction, removal and clear', () => {
    const product = entry('7', 10);
    const pos = setup([product]);
    pos.sync([['product:7', 4]]);
    assert.equal(product.stockBadgeEl.textContent, '6 IN STOCK');
    pos.sync([['product:7', 10]]);
    assert.equal(product.stockBadgeEl.textContent, 'OUT OF STOCK');
    assert.equal(product.inStock, false);
    assert.equal(product.el.classList.values.has('out-of-stock'), true);
    assert.equal(product.zoomEl.stock, 'OUT OF STOCK');
    pos.sync([['product:7', 8]]);
    assert.equal(product.stockBadgeEl.textContent, '2 LEFT');
    assert.equal(product.inStock, true);
    assert.equal(product.el.classList.values.has('out-of-stock'), false);
    pos.sync([]);
    assert.equal(product.stockBadgeEl.textContent, '10 IN STOCK');
    assert.equal(product.stock, 10, 'validation must retain the original stock');
    assert.equal(pos.updates(), 4, 'availability filters refresh with each cart change');
});

test('base-unit reservations support alternate units and decimal quantities', () => {
    const product = entry('7', 30.125);
    const pos = setup([product]);
    pos.sync([['product:7', 2 * 12]]);
    assert.equal(product.stockBadgeEl.textContent, '6.125 IN STOCK');
    pos.sync([['product:7', 30.124]]);
    assert.equal(product.stockBadgeEl.textContent, '0.001 LEFT');
});

test('services keep unlimited availability, including products sold as services', () => {
    const service = entry('7', 99999, 'service');
    const serviceProduct = entry('8', 99999);
    const pos = setup([service, serviceProduct]);
    pos.sync([['service:7', 3], ['product:8', 4]]);
    assert.equal(service.stockBadgeEl.textContent, '');
    assert.equal(serviceProduct.stockBadgeEl.textContent, '');
    assert.equal(service.inStock, true);
    assert.equal(serviceProduct.inStock, true);
});
