const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const context = { module: { exports: {} } };
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/receivable-create-validation.js'), 'utf8'), context);
// Convert cross-context objects for strict comparisons.
const errorsFor = (...args) => JSON.parse(JSON.stringify(context.module.exports.errorsFor(...args)));
const today = '2026-11-17';
const base = { debtor_name: 'Asha', amount: '1000.50', entry_date: '2026-11-01', branch_id: '10' };

test('all extra details and documents may be omitted', () => {
    assert.deepEqual(errorsFor(base, today), {});
    assert.equal(errorsFor({ ...base, debtor_name: '   ' }, today).debtor_name, 'required');
    assert.equal(errorsFor({ ...base, branch_id: '' }, today).branch_id, 'required');
});

test('money accepts cents and rejects zero, negative, imprecise and excessive amounts', () => {
    for (const amount of ['0', '-1', '10.001', '10000000000', 'abc', '1e3']) {
        assert.equal(errorsFor({ ...base, amount }, today).amount, 'positive_amount');
    }
    assert.deepEqual(errorsFor({ ...base, amount: '.50', historical_paid_amount: '0' }, today), {});
});

test('historical balance uses integer cents and clears its error after correction', () => {
    const values = { ...base, original_amount: '1500.75', historical_paid_amount: '500.25' };
    assert.deepEqual(errorsFor(values, today), {});
    assert.equal(errorsFor({ ...values, historical_paid_amount: '500.26' }, today).historical_paid_amount, 'history_mismatch');
    assert.equal(errorsFor({ ...base, original_amount: '1000' }, today).original_amount, 'original_below_balance');
    assert.deepEqual(errorsFor({ ...base, amount: '0.20', original_amount: '0.30', historical_paid_amount: '0.10' }, today), {});
});

test('dates follow entry date and reject impossible dates', () => {
    assert.equal(errorsFor({ ...base, entry_date: '2026-11-18' }, today).entry_date, 'future_date');
    assert.equal(errorsFor({ ...base, due_date: '2026-10-31' }, today).due_date, 'due_before_entry');
    assert.equal(errorsFor({ ...base, contract_date: '2026-11-02' }, today).contract_date, 'contract_after_entry');
    assert.equal(errorsFor({ ...base, contract_date: '2026-02-30' }, today).contract_date, 'invalid_date');
    assert.deepEqual(errorsFor({ ...base, contract_date: base.entry_date, due_date: '2027-01-01' }, today), {});
});

test('changing entry date rechecks dependent date rules', () => {
    const values = { ...base, due_date: '2026-11-02', contract_date: '2026-10-31' };
    assert.deepEqual(errorsFor(values, today), {});
    assert.equal(errorsFor({ ...values, entry_date: '2026-11-03' }, today).due_date, 'due_before_entry');
    assert.equal(errorsFor({ ...values, entry_date: '2026-10-30' }, today).contract_date, 'contract_after_entry');
});

test('file selection checks count, types and separate PDF/image limits', () => {
    const pdf = { name: 'contract.PDF', type: 'application/pdf', size: 2 * 1024 * 1024 };
    const image = { name: 'scan.jpg', type: 'image/jpeg', size: 5 * 1024 * 1024 };
    assert.deepEqual(errorsFor(base, today, [pdf, image]), {});
    for (const [files, expected] of [
        [Array(6).fill(pdf), 'file_count'],
        [[{ ...pdf, size: pdf.size + 1 }], 'pdf_size'],
        [[{ ...image, size: image.size + 1 }], 'image_size'],
        [[{ ...pdf, name: 'script.html' }], 'file_type'],
        [[{ ...pdf, type: 'text/html' }], 'file_type'],
    ]) assert.equal(errorsFor(base, today, files)['attachments[]'], expected);
});

test('text limits handle pasted text including Unicode', () => {
    assert.equal(errorsFor({ ...base, note: 'x'.repeat(601) }, today).note, 'too_long');
    assert.equal(errorsFor({ ...base, debtor_name: '😀'.repeat(150) }, today).debtor_name, undefined);
    assert.equal(errorsFor({ ...base, debtor_name: '😀'.repeat(151) }, today).debtor_name, 'too_long');
});

const plan = {
    ...base, contract_date: '2026-12-01',
    'payment_schedule[0][label]': 'Deposit', 'payment_schedule[0][amount]': '500.25', 'payment_schedule[0][due_date]': '2026-12-01',
    'payment_schedule[1][label]': 'Final', 'payment_schedule[1][amount]': '500.25', 'payment_schedule[1][due_date]': '2027-01-01',
};
test('future contracts are allowed with an installment schedule and rejected without one', () => {
    assert.deepEqual(errorsFor(plan, today), {});
    assert.equal(errorsFor({ ...base, contract_date: plan.contract_date }, today).contract_date, 'contract_after_entry');
});
test('live installment totals must match the debt exactly', () => {
    assert.equal(errorsFor({ ...plan, 'payment_schedule[1][amount]': '500.24' }, today)['payment_schedule[0][amount]'], 'schedule_total_mismatch');
    assert.equal(errorsFor({ ...plan, 'payment_schedule[1][amount]': '' }, today)['payment_schedule[1][amount]'], 'required');
    assert.equal(errorsFor({ ...plan, 'payment_schedule[1][amount]': '-1' }, today)['payment_schedule[1][amount]'], 'positive_amount');
});
test('stage dates cannot precede contract or earlier stages', () => {
    assert.equal(errorsFor({ ...plan, 'payment_schedule[0][due_date]': '2026-11-30' }, today)['payment_schedule[0][due_date]'], 'schedule_date_order');
    assert.equal(errorsFor({ ...plan, 'payment_schedule[0][due_date]': '2027-02-01' }, today)['payment_schedule[1][due_date]'], 'schedule_date_order');
});

const { formatMoney, unformat } = context.module.exports;
test('money formatter groups thousands, preserves cents and does not round invalid precision', () => {
    assert.equal(formatMoney('1000000'), '1,000,000');
    assert.equal(formatMoney('1000000.5', true), '1,000,000.50');
    assert.equal(formatMoney('1,234.50'), '1,234.50');
    assert.equal(formatMoney('0', true), '0.00');
    assert.equal(formatMoney('', true), '');
    assert.equal(formatMoney('1234.'), '1,234.');
    assert.equal(formatMoney('1234.567', true), '1,234.567');
    assert.equal(unformat('1,234,567.89'), '1234567.89');
});
test('grouped amounts keep historical balances and installment validation correct', () => {
    assert.deepEqual(errorsFor({ ...base, amount: '1,000.50', original_amount: '1,500.75', historical_paid_amount: '500.25' }, today), {});
    assert.deepEqual(errorsFor({ ...plan, amount: '1,000.50' }, today), {});
    assert.equal(errorsFor({ ...base, amount: '1,000.501' }, today).amount, 'positive_amount');
});
