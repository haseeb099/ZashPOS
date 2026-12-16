import assert from 'node:assert/strict';
import test from 'node:test';
import { applyDecimalKey, decimalKeypadNumber } from '../../resources/ts/libraries/decimal-keypad.js';

test('typing 5 is five, not five cents', () => {
    const result = applyDecimalKey('0', { value: 5 }, true);

    assert.equal(result.value, '5');
    assert.equal(decimalKeypadNumber(result.value), 5);
});

test('typing 100 stays one hundred', () => {
    let state = applyDecimalKey('0', { value: 1 }, true);
    state = applyDecimalKey(state.value, { value: 0 }, state.allSelected);
    state = applyDecimalKey(state.value, { value: 0 }, state.allSelected);

    assert.equal(state.value, '100');
    assert.equal(decimalKeypadNumber(state.value), 100);
});

test('a decimal point builds 5.5 for a percentage', () => {
    let state = applyDecimalKey('0', { value: 5 }, true);
    state = applyDecimalKey(state.value, { identifier: 'dot', value: '.' }, state.allSelected);
    state = applyDecimalKey(state.value, { value: 5 }, state.allSelected);

    assert.equal(state.value, '5.5');
    assert.equal(decimalKeypadNumber(state.value), 5.5);
});

test('backspace and a second decimal point stay predictable', () => {
    let state = applyDecimalKey('12.3', { identifier: 'backspace' }, false);
    assert.equal(state.value, '12.');

    state = applyDecimalKey(state.value, { identifier: 'dot', value: '.' }, false);
    assert.equal(state.value, '12.');

    state = applyDecimalKey('8', { identifier: 'next' }, false);
    assert.equal(state.submit, true);
    assert.equal(decimalKeypadNumber(state.value), 8);
});
