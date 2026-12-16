<template>
    <div class="h-full w-full py-2">
        <div class="px-2 pb-2" v-if="order">
            <div class="grid grid-cols-2 gap-2">
                <div id="details" class="h-16 flex justify-between items-center border elevation-surface info text-xl md:text-3xl p-2">
                    <span>{{ __( 'Total' ) }} : </span>
                    <span>{{ nsCurrency( order.total ) }}</span>
                </div>
                <div id="discount" @click="toggleDiscount()" class="cursor-pointer h-16 flex justify-between items-center border elevation-surface error text-xl md:text-3xl p-2">
                    <span>{{ __( 'Discount' ) }} : </span>
                    <span>{{ nsCurrency( order.discount ) }}</span>
                </div>
                <div id="paid" class="h-16 flex justify-between items-center border elevation-surface success text-xl md:text-3xl p-2">
                    <span>{{ __( 'Paid' ) }} : </span>
                    <span>{{ nsCurrency( order.tendered ) }}</span>
                </div>
                <div id="change" class="h-16 flex justify-between items-center border elevation-surface warning text-xl md:text-3xl p-2">
                    <span>{{ __( 'Change' ) }} : </span>
                    <span>{{ nsCurrency( order.change > 0 ? order.change : 0 ) }}</span>
                </div>
                <div id="change" class="col-span-2 h-16 flex justify-between items-center elevation-surface border text-xl md:text-3xl p-2">
                    <span>{{ __( 'Screen' ) }} : </span>
                    <span>{{ nsCurrency( decimalKeypadNumber( backValue ) ) }}</span>
                </div>
            </div>
        </div>
        <div class="px-2 pb-2">
            <div class="-mx-2 flex flex-wrap">
                <div class="pl-2 pr-1 flex-auto">
                    <div id="numpad" class="flex flex-col gap-2">
                        <div class="grid grid-cols-3 gap-2">
                            <div
                                @click="inputValue( key )"
                                :key="index"
                                v-for="(key,index) of keys"
                                :data-cash-key="key.identifier"
                                class="ns-numpad-key text-2xl border h-16 flex items-center justify-center cursor-pointer">
                                <span v-if="key.value !== undefined">{{ key.value }}</span>
                                <i v-if="key.icon" class="las" :class="key.icon"></i>
                            </div>
                        </div>
                        <div
                            @click="makeFullPayment()"
                            data-cash-key="full"
                            class="hover:bg-green-500 bg-success-secondary border-success-tertiary text-2xl text-white border h-16 flex items-center justify-center cursor-pointer">
                            {{ __( 'Full Payment' ) }}</div>
                    </div>
                </div>
                <div class="w-1/2 md:w-72 pr-2 pl-1">
                    <div class="grid grid-flow-row grid-rows-1 gap-2">
                        <div
                            v-for="(amount, index) of amountShortcuts" :key="index"
                            @click="increaseBy({ value : amount })"
                            class="ns-numpad-key text-2xl border h-16 flex items-center justify-center cursor-pointer">
                            <span>{{ nsCurrency( amount ) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import { Popup } from '~/libraries/popup';
import nsPosDiscountPopupVue from '~/popups/ns-pos-discount-popup.vue';
import nsPosConfirmPopupVue from '~/popups/ns-pos-confirm-popup.vue';
import { __ } from '~/libraries/lang';
import { nsSnackBar } from '~/bootstrap';
import { nsCurrency } from '~/filters/currency';
import { applyDecimalKey, decimalKeypadNumber } from '~/libraries/decimal-keypad';

export default {
    name: 'sample-payment',
    props: [ 'label', 'identifier' ],
    data() {
        return {
            backValue: '0',
            order: null,
            settings: {},
            settingsSubscription: null,
            cursor: parseInt( ns.currency.ns_currency_precision ),
            orderSubscription: null,
            allSelected: true,
            keys: [
                ...([7,8,9].map( key => ({ identifier: key, value: key }))),
                ...([4,5,6].map( key => ({ identifier: key, value: key }))),
                ...([1,2,3].map( key => ({ identifier: key, value: key }))),
                ...[{ identifier: 'dot', value: '.' },{ identifier: 0, value: 0 },{ identifier: 'backspace', icon : 'la-backspace' }, { identifier: 'next', icon: 'la-share' }],
            ]
        }
    },
    computed: {
        amountShortcuts() {
            if ( nsShortcuts.ns_pos_amount_shortcut !== null ) {
                return nsShortcuts.ns_pos_amount_shortcut.split( '|' );
            }
            return [];
        }
    },
    mounted() {
        this.orderSubscription  =   POS.order.subscribe( order => {
            this.order  =   order;
        });

        this.settingsSubscription   =   POS.settings.subscribe( settings => {
            this.settings   =   settings;
        })

        /**
         * will bind keyboard event listening
         */
        const numbers   =   ( new Array(10) ).fill('').map( ( v,i ) => i );

        nsHotPress
            .create( 'numpad-keys' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( numbers, ( event, value ) => { this.inputValue({ value: value }); })

        nsHotPress
            .create( 'numpad-backspace' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'backspace', () => this.inputValue({ identifier: 'backspace' }))

        nsHotPress
            .create( 'numpad-save' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'enter', () => {
                /**
                 * if the actual amount on the screen is "0",
                 * and the key "enter" is pressed (we assume twice), we'll 
                 * emit the event "submit" to speed up the process.
                 */
                if ( this.backValue === '' ) {
                    this.$emit( 'submit' );
                    this.backValue  =   0;
                } else {
                    this.inputValue({ identifier: 'next' });
                }
            })
    },
    beforeDestroy() {
        nsHotPress.destroy( 'numpad-keys' );
        nsHotPress.destroy( 'numpad-backspace' );
        nsHotPress.destroy( 'numpad-save' );
    },
    unmounted() {
        this.orderSubscription.unsubscribe();
    },
    methods: {
        __,
        nsCurrency,
        decimalKeypadNumber,
        toggleDiscount() {
            if ( this.settings.cart_discount !== undefined && this.settings.cart_discount === true ) {
                Popup.show( nsPosDiscountPopupVue, {
                    reference : this.order,
                    type : 'cart',
                    onSubmit : ( response ) => {
                        POS.updateCart( this.order, response );
                    }
                });
            } else {
                return nsSnackBar.error( __( `You're not allowed to add a discount on the cart.` ) );
            }
        },
        amountDue( order ) {
            return Math.max( 0, Number( order?.total || 0 ) - Number( order?.tendered || 0 ) );
        },
        makeFullPayment() {
            const order = POS.order.getValue();
            const due = this.amountDue( order );

            if ( due <= 0 ) {
                this.backValue = '0';
                this.allSelected = true;
                this.$emit( 'submit' );

                return;
            }

            Popup.show( nsPosConfirmPopupVue, {
                title: __( 'Confirm Full Payment' ),
                message: __( 'Pay the remaining {amount} with {paymentType}. The amount on the screen is replaced by what is still due.' )
                    .replace( '{paymentType}', this.label )
                    .replace( '{amount}', nsCurrency( due ) ),
                onAction: ( action ) => {
                    if ( action ) {
                        const fresh = POS.order.getValue();
                        const balance = this.amountDue( fresh );

                        if ( balance > 0 ) {
                            POS.addPayment({
                                value: balance,
                                identifier: this.identifier,
                                selected: false,
                                label: this.label,
                                readonly: false,
                            });
                        }

                        this.$emit( 'submit' );
                        this.backValue = '0';
                        this.allSelected = true;
                    }
                }
            })
        },
        increaseBy( key ) {
            const next = decimalKeypadNumber( String( this.backValue ) ) + ( parseFloat( key.value ) || 0 );
            this.backValue = String( next );
            this.allSelected = false;
        },

        inputValue( key ) {
            if ( key.identifier === 'next' ) {
                const amount = decimalKeypadNumber( String( this.backValue ) );

                if ( amount <= 0 ) {
                    return nsSnackBar.error( __( 'Please provide a valid amount.' ) );
                }

                /**
                 * Record only the typed tender. Full Payment is the control that
                 * pays the remaining balance.
                 */
                POS.addPayment({
                    value: amount,
                    identifier: this.identifier,
                    selected: false,
                    label: this.label,
                    readonly: false,
                });
                this.backValue = '0';
                this.allSelected = true;
                return;
            }

            const result = applyDecimalKey( String( this.backValue ?? '0' ), key, this.allSelected );
            this.backValue = result.value;
            this.allSelected = result.allSelected;
        }
    }
}
</script>