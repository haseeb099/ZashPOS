import { Subject } from "rxjs";
import { shallowRef } from "vue";

declare const document;
declare const nsState;
declare const nsHotPress;

export class Popup {
    private config  =   {
        primarySelector     :   undefined,
        popupClass  :   'shadow-lg h-half w-1/2 bg-white',
    }; 

    private container       =   document.createElement( 'div' );
    private popupBody       =   document.createElement( 'div' );
    private parentWrapper: HTMLDivElement | HTMLBodyElement;

    constructor( config: {
        primarySelector?: string,
        popupClass?: string,
        closeOnOverlayClick?: boolean,
    } = {} ) {
        this.config             =   Object.assign( this.config, config );
        
        if ( 
            this.config.primarySelector === undefined &&
            document.querySelectorAll( '.is-popup' ).length > 0
        ) {
            const items             =   document.querySelectorAll( '.is-popup' ).length;
            this.parentWrapper      =   <HTMLDivElement>(document.querySelectorAll( '.is-popup' )[ items - 1 ]);
        } else {
            this.parentWrapper      =   <HTMLDivElement>document.querySelector( 'body' ).querySelectorAll( 'div' )[0];
        }
    }

    static show( component, params = {}, config = {}) {
        const popup     =   new Popup( config );
        return popup.open( component, params, config );
    }

    private hash() {
        let text    = "";
        let possible = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";

        for (let i = 0; i < 10; i++) {
            text += possible.charAt(Math.floor(Math.random() * possible.length));
        }            

        return text.toLocaleLowerCase();
    }

    open( component, params = {}, config = {} ) {
        this.popupBody       =   document.createElement( 'div' );

        if ( typeof component === 'function' ) {
            try {
                component = (async() => (await component()).default)();
            } catch( exception ) {
                /**
                 * it has failed, maybe it's an inline-component.
                 * In that situation, we don't need to resolve the default.
                 */
            }
        } else if ( typeof component.__asyncLoader === 'function' ) {
            throw new Error( 'Async components are not supported.' );
        } 

        const body                          =   document.querySelector( 'body' ).querySelectorAll( 'div' )[0];
        if ( body instanceof HTMLElement ) {
            body.style.filter               =   'grayscale(1) blur(1px)';
        }
        
        let popups              =   [];
        const currentState      =   <{ popups: {}[]}>nsState.state.getValue();

        if ( currentState.popups !== undefined ) {
            popups  =   currentState.popups;
        }
        
        /**
         * We'll add the new popups
         * to the popups stack.
         */
        let props   =   {};
        
        if ( ! component.props ) {
            component.props     =   [];
        }

        // components.props must be an array
        if ( component.props !== undefined && Array.isArray( component.props ) ) {
            props     =   Object.keys( params ).filter( param => component.props.includes( param ) ).reduce( ( props, param ) => {
                props[ param ]  =   params[ param ];
                return props;
            }, {});
        } else if ( component.props !== undefined && typeof component.props === 'object' ) {
            props     =   Object.keys( params ).filter( param => Object.keys( component.props ).includes( param ) ).reduce( ( props, param ) => {
                props[ param ]  =   params[ param ];
                return props;
            }, {});
        } 
        
        const popup     =   {
            hash: `popup-${this.hash()}-${this.hash()}`,
            component: shallowRef( component ),
            close: ( callback = null ) => this.close( popup, callback ),
            props,
            params,
            config,
        };

        popups.push( popup );

        nsState.setState({ popups });

        return popup;
    }

    close( popup, callback = null ) {
        const state = nsState.state.getValue() || {};
        const current = Array.isArray( state.popups ) ? state.popups : [];
        const popups = current.filter( ( item ) => item && item.hash !== popup.hash );

        nsState.setState({ popups });
        this.releasePageFilters( popups.length === 0 );

        const container = popup?.hash ? document.querySelector( `#${popup.hash}` ) : null;

        if ( container instanceof HTMLElement ) {
            container.style.pointerEvents = 'none';
            container.setAttribute( 'focused', 'false' );
            container.classList.remove( 'is-popup' );
        }

        nsHotPress.destroy( `popup-esc-${popup.hash}` );

        if ( typeof callback === 'function' ) {
            callback( popup );
        }
    }

    /**
     * A failed close used to leave the grayscale blur and a full-screen
     * overlay in place, which made the POS ignore every click until reload.
     */
    releasePageFilters( clearRoot ) {
        document.querySelectorAll( '.is-popup' ).forEach( ( node ) => {
            if ( node instanceof HTMLElement ) {
                node.style.filter = '';
            }
        } );

        if ( ! clearRoot ) {
            return;
        }

        const root = document.body?.querySelector( 'div' );

        if ( root instanceof HTMLElement ) {
            root.style.filter = '';
        }
    }
}