import assert from 'node:assert/strict';
import test from 'node:test';
import { crudBlankDateCell, crudCellLink, crudCellText } from '../../resources/ts/libraries/crud-cell.js';

test( 'a link cell exposes its label and href', () => {
    const cell = {
        type: 'link',
        label: '261213-001',
        href: '/dashboard/orders/receipt/1',
    };

    assert.equal( crudCellText( cell ), '261213-001' );
    assert.deepEqual( crudCellLink( cell ), {
        label: '261213-001',
        href: '/dashboard/orders/receipt/1',
        target: '_self',
    } );
} );

test( 'a JSON-encoded link cell is not shown as raw text', () => {
    const encoded = JSON.stringify( {
        type: 'link',
        label: '261213-001',
        href: '/dashboard/pos?order=9',
        target: '_self',
    } );

    assert.equal( crudCellText( encoded ), '261213-001' );
    assert.equal( crudCellLink( encoded ).href, '/dashboard/pos?order=9' );
} );

test( 'empty coupon dates are a dash, not Undefined', () => {
    assert.equal( crudBlankDateCell( 'valid_hours_start', null ), true );
    assert.equal( crudBlankDateCell( 'valid_hours_end', '' ), true );
    assert.equal( crudBlankDateCell( 'valid_hours_start', '2026-01-01 00:00:00' ), false );
    assert.equal( crudBlankDateCell( 'name', null ), false );
} );

test( 'plain codes stay plain text', () => {
    assert.equal( crudCellText( '261213-001' ), '261213-001' );
    assert.equal( crudCellLink( '261213-001' ), null );
} );
