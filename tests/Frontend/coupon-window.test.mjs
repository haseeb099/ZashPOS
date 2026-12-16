import assert from 'node:assert/strict';
import test from 'node:test';

import { couponCanBeUsed } from '../../resources/ts/libraries/coupon-window.js';

test('empty hour fields do not restrict the coupon', () => {
    const result = couponCanBeUsed({
        valid_hours_start: null,
        valid_hours_end: '',
    }, new Date(2026, 0, 1, 15, 0, 0));

    assert.equal(result.ok, true);
});

test('a coupon is usable inside its daily window and rejected outside it', () => {
    const coupon = {
        valid_hours_start: '2020-01-01 09:00:00',
        valid_hours_end: '2020-01-01 17:00:00',
    };

    assert.equal(couponCanBeUsed(coupon, new Date(2026, 0, 1, 12, 0, 0)).ok, true);
    assert.equal(couponCanBeUsed(coupon, new Date(2026, 0, 1, 20, 0, 0)).reason, 'hours');
});

test('an overnight window allows late evening and early morning', () => {
    const coupon = {
        valid_hours_start: '2020-01-01 22:00:00',
        valid_hours_end: '2020-01-01 02:00:00',
    };

    assert.equal(couponCanBeUsed(coupon, new Date(2026, 0, 1, 23, 30, 0)).ok, true);
    assert.equal(couponCanBeUsed(coupon, new Date(2026, 0, 1, 1, 0, 0)).ok, true);
    assert.equal(couponCanBeUsed(coupon, new Date(2026, 0, 1, 12, 0, 0)).ok, false);
});
