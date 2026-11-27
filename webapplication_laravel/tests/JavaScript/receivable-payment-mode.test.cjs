const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('accounting selector switches account requirements, history inputs and date/amount bounds', () => {
    let change;
    const mode = { value: '1', addEventListener: (_, callback) => { change = callback; } };
    const date = { removeAttribute(name) { delete this[name]; } };
    const amount = {};
    const account = {};
    const collector = { value: 'Former cashier' };
    const accountingGroup = { hidden: false, querySelectorAll: () => [account] };
    const historyGroup = { hidden: true, querySelectorAll: () => [collector] };
    const fields = { affects_accounting: mode, paid_on: date, amount, receiving_account_id: account };
    const form = {
        closest: () => null,
        dataset: { entryDate: '2026-11-01', today: '2026-11-17', outstanding: '600.25' },
        elements: { namedItem: name => fields[name] },
        querySelectorAll: selector => selector === '[data-accounting-fields]' ? [accountingGroup] : [historyGroup],
    };
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/receivable-payment-mode.js'), 'utf8'), {
        document: { getElementById: () => form, querySelectorAll: () => [] },
    });
    assert.equal(account.required, true);
    assert.equal(account.disabled, false);
    assert.equal(collector.disabled, true);
    assert.equal(date.min, '2026-11-01');
    assert.equal(date.max, '2026-11-17');
    assert.equal(amount.max, '600.25');
    mode.value = '0';
    change();
    assert.equal(account.required, false);
    assert.equal(account.disabled, true);
    assert.equal(accountingGroup.hidden, true);
    assert.equal(historyGroup.hidden, false);
    assert.equal(collector.disabled, false);
    assert.equal(collector.value, 'Former cashier');
    assert.equal(date.min, undefined);
    assert.equal(date.max, '2026-11-01');
    assert.equal(amount.max, '9999999999.99');
    mode.value = '1';
    change();
    assert.equal(account.required, true);
    assert.equal(date.min, '2026-11-01');
    assert.equal(collector.disabled, true);
});
