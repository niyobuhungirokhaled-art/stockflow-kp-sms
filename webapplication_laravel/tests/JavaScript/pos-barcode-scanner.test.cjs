const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../public/js/pos-barcode-scanner.js'), 'utf8');

function setup(products = [{ barcode: '00123456789012345678', sku: 'SKU-1' }]) {
    const listeners = {};
    const added = [];
    const alerts = [];
    const filters = [];
    let now = 1000;
    let modalOpen = false;
    const neutral = { closest: () => null };
    const editable = { closest: () => ({}) };
    const search = {
        value: '',
        focus() { listeners.focusin?.(); },
        select() { this.selected = true; }
    };
    const cards = products.map(product => ({
        getAttribute: name => product[name.replace('data-', '')] ?? null
    }));
    const document = {
        getElementById: () => search,
        querySelectorAll: () => cards,
        querySelector: () => modalOpen ? {} : null,
        addEventListener: (name, callback) => { listeners[name] = callback; }
    };
    const window = { alert: message => alerts.push(message) };
    vm.runInNewContext(source, { document, window, Date: { now: () => now } });
    window.initPosBarcodeScanner({
        addProduct: card => added.push(card),
        filterProducts: query => filters.push(query)
    });
    function key(key, target = neutral, delay = 10, extra = {}) {
        now += delay;
        const event = {
            key, target,
            preventDefault() { this.prevented = true; },
            stopImmediatePropagation() { this.stopped = true; },
            ...extra
        };
        listeners.keydown(event);
        return event;
    }
    function scan(code, suffix = 'Enter', target = neutral) {
        for (const character of code) key(character, target);
        return key(suffix, target);
    }
    return { search, neutral, editable, cards, added, alerts, filters, key, scan,
        openModal: () => { modalOpen = true; } };
}

test('external scan preserves leading zeroes and long codes, consumes Enter, and allows repeated scans', () => {
    const fixture = setup();
    const event = fixture.scan('00123456789012345678');
    assert.equal(event.prevented, true);
    assert.equal(event.stopped, true);
    fixture.search.value = '00123456789012345678';
    fixture.scan('00123456789012345678', 'Enter', fixture.search);
    assert.deepEqual(fixture.added, [fixture.cards[0], fixture.cards[0]]);
    assert.equal(fixture.search.value, '');
    assert.deepEqual(fixture.filters, ['', '']);
});

test('Tab suffix adds an exact SKU match while the search field is focused', () => {
    const fixture = setup();
    fixture.search.value = 'sku-1';
    assert.equal(fixture.key('Tab', fixture.search).prevented, true);
    assert.equal(fixture.added.length, 1);
});

test('barcode matches take priority over another product SKU', () => {
    const fixture = setup([{ barcode: '123', sku: 'first' }, { barcode: '456', sku: '123' }]);
    fixture.scan('123');
    assert.equal(fixture.added[0], fixture.cards[0]);
});

test('unknown and partial codes do not add a product', () => {
    const fixture = setup();
    fixture.scan('001234');
    assert.equal(fixture.added.length, 0);
    assert.equal(fixture.alerts.length, 1);
    assert.equal(fixture.search.selected, true);
});

test('duplicate barcodes are reported instead of choosing a product', () => {
    const fixture = setup([{ barcode: '123' }, { barcode: '123' }]);
    fixture.scan('123');
    assert.equal(fixture.added.length, 0);
    assert.match(fixture.alerts[0], /More than one product/);
});

test('ordinary typing outside search and standalone Enter or Tab do not change the cart', () => {
    const fixture = setup();
    for (const character of '00123456789012345678') fixture.key(character, fixture.neutral, 160);
    assert.equal(fixture.key('Enter').prevented, undefined);
    assert.equal(fixture.key('Tab').prevented, undefined);
    assert.equal(fixture.added.length, 0);
    assert.equal(fixture.alerts.length, 0);
});

test('quantity/customer/payment inputs and open dialogs do not trigger scans', () => {
    const fixture = setup();
    assert.equal(fixture.scan('00123456789012345678', 'Enter', fixture.editable).prevented, undefined);
    fixture.openModal();
    fixture.search.value = '00123456789012345678';
    assert.equal(fixture.scan('00123456789012345678', 'Enter', fixture.search).prevented, undefined);
    assert.equal(fixture.added.length, 0);
});

test('service cards are excluded and keyboard shortcuts reset partial scans', () => {
    const fixture = setup([{ barcode: '123', type: 'service' }]);
    fixture.scan('123');
    assert.equal(fixture.added.length, 0);
    const second = setup([{ barcode: '123456' }]);
    second.scan('123', 'F9');
    second.scan('456');
    assert.equal(second.added.length, 0);
});
