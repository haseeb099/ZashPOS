import assert from 'node:assert/strict';
import test from 'node:test';

import { cartTotals, lineTax, roundMoney } from '../../resources/ts/libraries/money.js';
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
