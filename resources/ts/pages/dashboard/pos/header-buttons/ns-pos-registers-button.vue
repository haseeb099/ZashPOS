<template>
    <div class="ns-button default">
        <button @click="openRegisterOptions()" class="rounded shadow flex-shrink-0 h-12 flex items-center px-2 py-1 text-sm">
            <i class="mr-1 text-xl las la-cash-register"></i>
            <span>{{ name }}</span>
        </button>
    </div>
</template>
<script>
import nsPosCashRegistersPopupVue from '~/popups/ns-pos-cash-registers-popup.vue';
import nsPosCashRegistersOptionsPopupVue from '~/popups/ns-pos-cash-registers-options-popup.vue';
import { nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';

export default {
    data() {
        return {
            order: null,
            name: '',
            selectedRegister: null,
            orderSubscriber: null,
            settingsSubscriber: null,
        }
    },
    watch: {
    },
    methods: {
        __,

        chooseRegister() {
            return new Promise( ( resolve, reject ) => {
                Popup.show( nsPosCashRegistersPopupVue, { resolve, reject }, {
                    closeOnOverlayClick: false,
                } );
            } );
        },
        async openRegisterOptions() {
            if ( POS.get( 'register' ) === undefined ) {
                try {
                    const response = await this.chooseRegister();
                    POS.set( 'register', response.data.register );
                    this.setRegister( response.data.register );
                } catch ( error ) {
                    if ( error && Object.keys( error ).length > 0 ) {
                        nsSnackBar.error( error.message );
                    }
                }

                return;
            }

            try {
                const response  =   await new Promise( ( resolve, reject ) => {
                    Popup.show( nsPosCashRegistersOptionsPopupVue, { resolve, reject })
                });

                if ( response.button === 'close_register' ) {
                    delete this.settings.register;
                    POS.settings.next( this.settings );
                    if ( response?.data?.z_report_url ) {
                        await this.waitForCloseSummary();
                    }
                    await POS.reset();
                } 
            } catch( error ) {
                if ( Object.keys( error ).length > 0 ) {
                    nsSnackBar.error( error.message );
                }
            }
        },
        registerInitialQueue() {
            if ( POS.registerQueueRegistered ) {
                return;
            }

            POS.registerQueueRegistered = true;

            POS.initialQueue.push( () => new Promise( async ( resolve, reject ) => {
                try {
                    const response  =   await new Promise( ( resolve, reject ) => {
                        const register = POS.get( 'register' );

                        if ( register === undefined ) {
                            return this.chooseRegister().then( resolve, reject );
                        }

                        resolve({ data: { register } });
                    });

                    /**
                     * we define here the register that will be used
                     * throughout the orders send to the server
                     */
                    POS.set( 'register', response.data.register ); 
                    this.setRegister( response.data.register );

                    resolve( response );
                } catch( exception ) {
                    if ( exception === false ) {
                        return reject({
                            status: 'error',
                            message: __( 'You must choose a register before proceeding.' )
                        });
                    }
                    reject( exception );
                }
            }));
        },
        waitForCloseSummary() {
            return new Promise( ( resolve ) => {
                const started = Date.now();
                const tick = () => {
                    const summary = document.querySelector( '#alert-popup' );

                    if ( summary ) {
                        setTimeout( tick, 50 );

                        return;
                    }

                    if ( Date.now() - started < 400 ) {
                        setTimeout( tick, 30 );

                        return;
                    }

                    resolve();
                };

                tick();
            } );
        },
        setButtonName() {
            if ( this.settings.register === undefined ) {
                return this.name   =   __( 'Cash Register' );
            }

            this.name   =   __( `Cash Register : {register}` ).replace( '{register}', this.settings.register.name );
        },
        setRegister( register ) {
            if ( register !== undefined ) {
                /**
                 * This will update the register ID once we've
                 * successfully loaded the opened cash register
                 */
                const order             =   POS.order.getValue();
                order.register_id       =   register.id; 
                POS.order.next( order );
            }
        }
    },
    unmounted() {
        this.orderSubscriber.unsubscribe();
        this.settingsSubscriber.unsubscribe();
    },
    mounted() {
        this.registerInitialQueue();

        this.orderSubscriber    =   POS.order.subscribe( order => {
            this.order  =   order;
        });

        this.settingsSubscriber     =   POS.settings.subscribe( settings => {
            this.settings           =   settings;

            this.setRegister( this.settings.register );   

            this.setButtonName();
        });
    }
}
</script>