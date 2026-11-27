const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('POS scanner resolves any identifier of one device and retains leading zeros', () => {
    const handlers = {};
    const added = [];
    const alerts = [];
    const search = {value: '', focus() {}, select() {}};
    const identifiers = ['000012345678901', 'SN-001', 'ASSET-01'];
    const card = {getAttribute(name) {
        return {'data-type': 'product', 'data-barcode': 'BARCODE-01', 'data-sku': 'SKU-01',
            'data-device-identifiers': JSON.stringify([{id: 15, identifiers}])}[name];
    }};
    const document = {
        getElementById: () => search, querySelector: () => null, querySelectorAll: () => [card],
        addEventListener: (name, fn) => { handlers[name] = fn; },
    };
    const window = {alert: message => alerts.push(message)};
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/pos-barcode-scanner.js'), 'utf8'), {window, document});
    window.initPosBarcodeScanner({addProduct: (card, device) => added.push({card, device}), filterProducts() {}});
    for (const code of [...identifiers, 'BARCODE-01']) {
        search.value = code;
        handlers.keydown({key: 'Enter', target: search, preventDefault() {}, stopImmediatePropagation() {}});
    }
    assert.equal(alerts.length, 0);
    assert.equal(added.length, 4);
    for (let index = 0; index < 3; index++) {
        assert.equal(added[index].card, card);
        assert.equal(added[index].device.id, 15);
        assert.equal(added[index].device.scannedIdentifier, identifiers[index]);
    }
    assert.equal(added[3].device, undefined, 'Product barcodes retain the ordinary cart flow');
});
