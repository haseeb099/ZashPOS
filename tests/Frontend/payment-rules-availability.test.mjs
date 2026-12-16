import assert from 'node:assert/strict';
import test from 'node:test';

import { shouldShowPaymentRulesUnavailable } from '../../resources/ts/libraries/payment-rules-availability.js';

test( 'a fully covered order with a customer and missing rules shows the warning', () => {
    const order = {
        customer: { id: 1 },
        tendered: 10,
        total: 10,
    };

    assert.equal( shouldShowPaymentRulesUnavailable( order, false ), true );
} );

test( 'a fully covered order with valid rules does not show the warning', () => {
    const order = {
        customer: { id: 1, group: { minimal_credit_payment: 0 } },
        tendered: 10,
        total: 8,
    };

    assert.equal( shouldShowPaymentRulesUnavailable( order, true ), false );
} );

test( 'the empty cart after a successful payment does not show the warning', () => {
    const resetOrder = {
        customer: undefined,
        tendered: 0,
        total: 0,
    };

    assert.equal( shouldShowPaymentRulesUnavailable( resetOrder, false ), false );
    assert.equal( shouldShowPaymentRulesUnavailable( null, false ), false );
} );

test( 'a partially paid order does not use the full-payment warning', () => {
    const order = {
        customer: { id: 4 },
        tendered: 2,
        total: 10,
    };

    assert.equal( shouldShowPaymentRulesUnavailable( order, false ), false );
} );
