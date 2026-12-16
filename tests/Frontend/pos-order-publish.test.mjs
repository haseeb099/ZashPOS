import assert from 'node:assert/strict';
import test from 'node:test';
import { effect, reactive } from '@vue/reactivity';

import { publishOrder } from '../../resources/ts/libraries/pos-order-publish.js';

test('publishing an order gives subscribers a new object and payments array', () => {
    const payment = { value: 1, identifier: 'cash-payment' };
    const order = {
        tendered: 1,
        total: 160.88,
        payments: [payment],
        customer: { id: 4 },
    };

    const published = publishOrder(order);

    assert.notEqual(published, order);
    assert.notEqual(published.payments, order.payments);
    assert.equal(published.payments[0], payment);
    assert.equal(published.tendered, 1);
    assert.equal(published.total, 160.88);
    assert.equal(published.customer, order.customer);
    assert.equal(publishOrder(null), null);
});

test('assigning the same order does not refresh the payment popup, a published copy does', () => {
    const state = reactive({ order: null });
    const seen = [];

    effect(() => {
        const order = state.order;
        seen.push(order
            ? { tendered: order.tendered, count: order.payments.length }
            : null);
    });

    const order = { tendered: 0, total: 160.88, payments: [] };
    state.order = order;
    order.payments.push({ value: 1 });
    order.tendered = 1;
    state.order = order;

    assert.deepEqual(seen.at(-1), { tendered: 0, count: 0 });

    state.order = publishOrder(order);

    assert.deepEqual(seen.at(-1), { tendered: 1, count: 1 });
});
