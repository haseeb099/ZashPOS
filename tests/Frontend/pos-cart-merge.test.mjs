import assert from 'node:assert/strict';
import test from 'node:test';

import { findMergeableCartIndex, shouldMergeCartLine } from '../../resources/ts/libraries/pos-cart-merge.js';
import { allowsUnpaidOrders, defaultCustomerId, hasSelectedCustomer } from '../../resources/ts/libraries/pos-order-guards.js';
import { popupLayerStyle } from '../../resources/ts/libraries/popup-layer.js';

test('barcode and grid adds merge even when the merge setting is off', () => {
    assert.equal(shouldMergeCartLine(false, true), true);
    assert.equal(shouldMergeCartLine(true, false), true);
    assert.equal(shouldMergeCartLine(false, false), false);
});

test('identical product and unit lines merge and different units stay separate', () => {
    const products = [
        { product_id: 4, tax_group_id: 1, unit_id: 2, unit_quantity_id: 9, quantity: 1 },
        { product_id: 4, tax_group_id: 1, unit_id: 3, unit_quantity_id: 10, quantity: 1 },
    ];
    const same = { product_id: 4, tax_group_id: 1, unit_id: 2, unit_quantity_id: 9, quantity: 1 };
    const otherUnit = { product_id: 4, tax_group_id: 1, unit_id: 3, unit_quantity_id: 11, quantity: 1 };

    assert.equal(findMergeableCartIndex(products, same), 0);
    assert.equal(findMergeableCartIndex(products, otherUnit), -1);
    assert.equal(findMergeableCartIndex(products, same, () => false), -1);
});

test('walk-in fallback is only for an empty customer, not invalid payment rules', () => {
    assert.equal(hasSelectedCustomer(undefined), false);
    assert.equal(hasSelectedCustomer({}), false);
    assert.equal(hasSelectedCustomer({ id: 4, group: null }), true);
    assert.equal(hasSelectedCustomer({ id: 4, group: { minimal_credit_payment: '' } }), true);
    assert.equal(hasSelectedCustomer({ id: 4, group: { minimal_credit_payment: 'abc' } }), true);
});

test('walk-in customer id ignores the unset settings value', () => {
    assert.equal(defaultCustomerId('no'), null);
    assert.equal(defaultCustomerId(false), null);
    assert.equal(defaultCustomerId(0), null);
    assert.equal(defaultCustomerId('12'), 12);
});

test('unpaid orders are blocked only when the setting is off', () => {
    assert.equal(allowsUnpaidOrders('yes'), true);
    assert.equal(allowsUnpaidOrders(undefined), true);
    assert.equal(allowsUnpaidOrders('no'), false);
    assert.equal(allowsUnpaidOrders(false), false);
});

test('a dialog opened after the register picker receives the clicks', () => {
    const popups = [
        { config: { interactivePriority: 100 } },
        { config: {} },
    ];
    const register = popupLayerStyle(popups[0], 0, popups);
    const later = popupLayerStyle(popups[1], 1, popups);

    assert.ok(later.zIndex > register.zIndex);
    assert.equal(register.pointerEvents, 'none');
    assert.equal(later.pointerEvents, 'auto');
});

test('ordinary popups leave clicks on the latest dialog', () => {
    const popups = [{ config: {} }, { config: {} }];

    assert.equal(popupLayerStyle(popups[0], 0, popups).pointerEvents, 'none');
    assert.equal(popupLayerStyle(popups[1], 1, popups).pointerEvents, 'auto');
});
