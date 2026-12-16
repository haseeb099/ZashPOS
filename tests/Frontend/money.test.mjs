import assert from 'node:assert/strict';
import test from 'node:test';

import { cartTotals, lineTax, resolveLineTax, roundMoney } from '../../resources/ts/libraries/money.js';
import { refundPayout } from '../../resources/ts/libraries/refund-amount.js';

test('exclusive product tax uses the unit price and does not discount the tax', () => {
    const colaTax = lineTax({ unitPrice: 1.5, quantity: 2, rate: 10, taxType: 'exclusive' });
    const soapTax = lineTax({ unitPrice: 3.74, quantity: 1, rate: 10, taxType: 'exclusive' });

    assert.equal(colaTax, 0.3);
    assert.equal(soapTax, 0.37);

    const totals = cartTotals({
        subtotal: 6.74,
        discountType: 'percentage',
        discountRate: 5,
        tax: colaTax + soapTax,
        taxType: 'exclusive',
    });

    assert.equal(totals.discount, 0.34);
    assert.equal(totals.tax, 0.67);
    assert.equal(totals.total, 7.07);
    assert.equal(roundMoney(20 - totals.total), 12.93);
});

test('a percentage coupon is rounded before it is subtracted', () => {
    const coupon = roundMoney((6.74 * 10) / 100);
    const totals = cartTotals({
        subtotal: 6.74,
        discountType: 'percentage',
        discountRate: 5,
        couponValue: coupon,
        tax: 0.67,
        taxType: 'exclusive',
    });

    assert.equal(coupon, 0.67);
    assert.equal(totals.total, 6.4);
});

test('a newly added grid product is taxed from its tax group before any reload', () => {
    const catalogProduct = {
        unit_price: 1.5,
        quantity: 2,
        tax_type: 'exclusive',
        tax_group_id: 4,
        tax_group: { taxes: [{ rate: 10 }] },
    };
    catalogProduct.$original = () => catalogProduct;

    assert.equal(resolveLineTax(catalogProduct), 0.3);
});

test('a barcode line is taxed when the tax group is copied onto the line', () => {
    const scanned = {
        unit_price: 3.74,
        quantity: 1,
        tax_type: 'exclusive',
        tax_group_id: 4,
        tax_group: { taxes: [{ rate: 10 }] },
        $original() {
            return { tax_group_id: 4, tax_type: 'exclusive' };
        },
    };

    assert.equal(resolveLineTax(scanned), 0.37);
});

test('a line falls back to the unit tax when the group object was not copied', () => {
    const line = {
        unit_price: 1.5,
        quantity: 2,
        tax_type: 'exclusive',
        $quantities() {
            return { sale_price_tax: 0.15 };
        },
        $original() {
            return { tax_type: 'exclusive' };
        },
    };

    assert.equal(resolveLineTax(line), 0.3);
});

test('a partial refund payout matches the order total reduction', () => {
    const payout = refundPayout({
        subtotal: 6.74,
        discount: 0.34,
        coupons: 0,
        taxType: 'exclusive',
        lines: [{
            unit_price: 1.5,
            quantity: 1,
            tax_value: 0.3,
            original_quantity: 2,
        }],
        tendered: 20,
        orderTotal: 7.07,
    });

    assert.equal(payout, 1.57);
    assert.equal(roundMoney(7.07 - payout), 5.5);
});

test('separate refunds of every line add up to the sold total', () => {
    const order = {
        subtotal: 6.74,
        discount: 0.34,
        coupons: 0.67,
        taxType: 'exclusive',
        tendered: 20,
        orderTotal: 6.40,
    };
    const cola = { unit_price: 1.5, quantity: 1, tax_value: 0.3, original_quantity: 2 };
    const soap = { unit_price: 3.74, quantity: 1, tax_value: 0.37, original_quantity: 1 };

    const first = refundPayout({ ...order, lines: [cola] });
    const second = refundPayout({ ...order, lines: [cola], alreadyRefunded: first });

    assert.equal(first, 1.42);
    assert.equal(second, 1.42);

    const shareOnly = refundPayout({ ...order, lines: [soap], alreadyRefunded: first + second });
    const last = refundPayout({ ...order, lines: [soap], alreadyRefunded: first + second, returnsEverything: true });

    assert.equal(shareOnly, 3.55);
    assert.equal(last, 3.56);
    assert.equal(roundMoney(first + second + last, 2), 6.40);
});
