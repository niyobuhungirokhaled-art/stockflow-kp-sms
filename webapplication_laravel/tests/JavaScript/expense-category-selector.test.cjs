const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('category selection suggests its account while preserving initial and custom account choices', () => {
    let change;
    const category = { dataset: {}, value: 'Fuel', selectedOptions: [{ dataset: { accountId: '24' } }], addEventListener: (_, handler) => { change = handler; } };
    const custom = {};
    const name = {};
    const account = { value: '99', options: [{ value: '23' }, { value: '24' }, { value: '99' }], dispatchEvent: () => {} };
    const elements = { 'expense-category': category, 'custom-expense-category': custom, 'custom-category-name': name, expenseAccount: account };
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/expense-category-selector.js'), 'utf8'), {
        document: { getElementById: id => elements[id] }, Event: class {},
    });
    assert.equal(account.value, '99');
    assert.equal(custom.hidden, true);
    change();
    assert.equal(account.value, '24');
    category.value = 'Electricity';
    category.selectedOptions = [{ dataset: { accountId: '23' } }];
    change();
    assert.equal(account.value, '23');
    category.value = '__custom__';
    category.selectedOptions = [{ dataset: {} }];
    change();
    assert.equal(custom.hidden, false);
    assert.equal(name.required, true);
    assert.equal(name.disabled, false);
    assert.equal(account.value, '23');
    category.value = 'Fuel';
    category.selectedOptions = [{ dataset: { accountId: 'missing' } }];
    change();
    assert.equal(account.value, '23');
});
