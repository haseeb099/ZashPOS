import { Order } from "~/interfaces/order";
import { Popup } from "~/libraries/popup";
import { Queue } from "~/contracts/queue";
import { hasSelectedCustomer } from "~/libraries/pos-order-guards";
import { default as nsCustomerSelectionPopup }  from '~/popups/ns-pos-customer-select-popup.vue';

declare const POS;

export class CustomerQueue implements Queue {
    constructor( private order: Order ) {};

    run() {
        return new Promise<any>( ( resolve, reject ) => {
            const current = typeof POS !== 'undefined' && typeof POS.order?.getValue === 'function'
                ? POS.order.getValue()
                : this.order;

            /**
             * A chosen customer keeps their own payment rules.
             * Missing or invalid rules must fail closed, not be replaced by the walk-in customer.
             */
            if ( hasSelectedCustomer( current?.customer ) ) {
                return resolve( true );
            }

            const ensure = typeof POS !== 'undefined' && typeof POS.ensureDefaultCustomer === 'function'
                ? POS.ensureDefaultCustomer.bind( POS )
                : null;

            if ( ! ensure ) {
                return Popup.show( nsCustomerSelectionPopup, { resolve, reject });
            }

            ensure().then( () => resolve( true ), () => {
                Popup.show( nsCustomerSelectionPopup, { resolve, reject });
            } );
        });
    }
}