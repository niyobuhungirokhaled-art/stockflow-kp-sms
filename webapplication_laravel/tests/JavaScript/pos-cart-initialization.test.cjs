const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function initialize(view, scannerMode, stock = 3, cardData = {}) {
    const template = fs.readFileSync(path.join(__dirname, '../../resources/views', view), 'utf8');
    const source = [...template.matchAll(/<script>([\s\S]*?)<\/script>/g)].at(-1)[1]
        .replace(/\{\{[\s\S]*?\}\}/g, 'TZS')
        .replace(/@json\(__\('[^']+'\)\)/g, '"Already in cart"');
    const handlers = new Map();
    const appended = new Map();
    const alerts = [];
    const warnings = [];
    const document = {};
    const card = { data: { id: 7, type: 'product', name: 'Perfume', price: 0, stock,
        sku: 'SKU-7', image: '', decimal: 0, unit: 'pc', 'unit-id': 11, ...cardData } };
    let scannerOptions;
    function collection(selector, element) {
        let content = '';
        let value = 0;
        let proxy;
        proxy = new Proxy({}, {
            get(_, key) {
                if (key === '0' && selector === '.product-grid') {
                    return { querySelectorAll: () => [], querySelector: () => null, insertBefore() {} };
                }
                if (key === 'length') return selector === '.pos-card:visible' ? 1 : 0;
                if (key === 'ready') return callback => { callback(); return proxy; };
                if (key === 'on') return (event, ...args) => {
                    const delegatedSelector = args.length > 1 ? args[0] : '';
                    handlers.set(`${selector}:${event}:${delegatedSelector}`, args.at(-1)); return proxy;
                };
                if (key === 'data') return name => element?.data?.[name];
                if (key === 'get') return () => [];
                if (key === 'each') return () => proxy;
                if (key === 'is' || key === 'hasClass') return () => false;
                if (key === 'find') return child => collection(`${selector} ${child}`);
                if (key === 'val') return (...args) => { if (!args.length) return value; value = args[0]; return proxy; };
                if (key === 'text') return (...args) => { if (!args.length) return content; content = String(args[0]); return proxy; };
                if (key === 'html') return () => content;
                if (key === 'append') return html => {
                    appended.set(selector, (appended.get(selector) || '') + html); return proxy;
                };
                if (key === 'trigger') return event => {
                    if (event === 'click' && selector === '.pos-card') {
                        const handler = handlers.get('document:click:.pos-card') || handlers.get('.pos-card:click:');
                        handler.call(card, { preventDefault() {}, stopPropagation() {} });
                    }
                    return proxy;
                };
                return () => proxy;
            },
        });
        return proxy;
    }
    const cache = new Map();
    function $(selector) {
        if (selector === card) return collection('.pos-card', card);
        const key = selector === document ? 'document' : selector;
        if (!cache.has(key)) cache.set(key, collection(key));
        return cache.get(key);
    }
    $.fn = {};
    const window = { addEventListener() {} };
    if (scannerMode === 'throw') window.initPosBarcodeScanner = () => { throw new Error('Scanner unavailable'); };
    if (scannerMode === 'ready') window.initPosBarcodeScanner = options => { scannerOptions = options; };
    vm.runInNewContext(source, { $, document, window, navigator: { onLine: true },
        alert: message => alerts.push(message), console: { warn: (...args) => warnings.push(args) } });
    return { click: () => {
        const handler = handlers.get('document:click:.pos-card') || handlers.get('.pos-card:click:');
        handler.call(card, { preventDefault() {}, stopPropagation() {} });
    },
        scan: () => scannerOptions.addProduct(card), appended, alerts, warnings };
}

for (const view of ['tenant/sales/create.blade.php']) {
    test(`${view}: selecting a service adds its selling price to the cart`, () => {
        const pos = initialize(view, 'missing', 99999, {
            type: 'service', name: 'Repair', price: 25000, unit: '', 'unit-id': '', decimal: 1,
        });
        pos.click();
        assert.match(pos.appended.get('#sale-items'), /name="items\[0\]\[service_id\]" value="7"/);
        assert.match(pos.appended.get('#sale-items'), /class="price" value="25000"/);
        assert.match(pos.appended.get('#visual-cart-list'), /Repair/);
        assert.equal(pos.alerts.length, 0);
    });
    for (const scanner of ['missing', 'throw']) {
        test(`${view}: manual cart adds a zero-price product when scanner is ${scanner}`, () => {
            const pos = initialize(view, scanner);
            pos.click();
            assert.match(pos.appended.get('#sale-items'), /product_id/);
            assert.match(pos.appended.get('#visual-cart-list'), /Perfume/);
            assert.equal(pos.alerts.length, 0);
        });
    }
    test(`${view}: available scanner adds through the registered cart handler`, () => {
        const pos = initialize(view, 'ready');
        pos.scan();
        assert.match(pos.appended.get('#visual-cart-list'), /Perfume/);
    });
    test(`${view}: out-of-stock products remain blocked`, () => {
        const pos = initialize(view, 'missing', 0);
        pos.click();
        assert.equal(pos.appended.has('#sale-items'), false);
        assert.equal(pos.alerts.length, 1);
    });
}
