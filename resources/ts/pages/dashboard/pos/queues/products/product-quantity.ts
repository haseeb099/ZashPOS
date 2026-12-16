import { Popup } from '~/libraries/popup';
import { __ } from '~/libraries/lang';
import nsPosQuantityPopup from '~/popups/ns-pos-quantity-popup.vue';
import { nsSnackBar } from '~/bootstrap';

declare const POS;

export class ProductQuantityPromise {
    constructor( 
        protected product 
    ) {}

    run( data ) {
        return new Promise( ( resolve, reject ) => {
            const product   =   this.product;
            const options   =   POS.options.getValue();

            /**
             * that will only bypass quantity selection when we're 
             * processing the addQueue. Otherwhise it will open the POPUP.
             */
            /**
             * Ask for a quantity only when "Show Quantity" is on, or when a
             * product sold in decimal quantities (weighed items) needs one.
             * Otherwise a tile click or scan adds one unit.
             */
            const original = typeof product.$original === 'function' ? product.$original() : {};
            const needsQuantity = !! original?.scale_plu && ! POS.processingAddQueue;
            const promptForQuantity = ! product.skipQuantityPrompt && ( options.ns_pos_show_quantity === true || needsQuantity );

            if ( promptForQuantity ) {
                Popup.show( nsPosQuantityPopup, { resolve, reject, product, data });
            } else {
                const quantity = this.product.quantity || 1;

                /**
                 * The stock should be handled differently
                 * according to whether the stock management
                 * is enabled or not.
                 */
                if ( product.$original().stock_management === 'enabled' && product.$original().type === 'materialized' ) {

                    /**
                     * If the stock management is enabled,
                     * we'll pull updated stock from the server.
                     * When a product is added product.id has the real product id
                     * when a product is already on the cart product.id is not set but
                     * product.product_id is defined
                     */
                    const holdQuantity  =   POS.getStockUsage( product.$original().id, data.unit_quantity_id ) - ( product.quantity || 0 );

                    /**
                     * This checks if there is enough
                     * quantity for product that has stock 
                     * management enabled
                     */
                    if ( 
                        quantity > (
                            parseFloat( data.$quantities().quantity ) -
                            /**
                             * We'll make sure to ignore the product quantity 
                             * already added to the cart by substracting the 
                             * provided quantity.
                             */
                            ( holdQuantity )
                        )
                    ) {
                        nsSnackBar.error( __( 'Unable to add the product, there is not enough stock. Remaining %s' ).replace( '%s', ( data.$quantities().quantity - holdQuantity ).toString() ) );
                        return reject( false );
                    }
                }

                resolve({ quantity });
            }            
        });
    }
}
