<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSetupTokenMiddleware
{
    /**
     * Require ZASHPOS_SETUP_TOKEN on installer routes. Production refuses
     * installer access when the token is empty so the installer is never public.
     *
     * @param Closure(Request): Response $next
     */
    public function handle( Request $request, Closure $next ): Response
    {
        $expected = (string) config( 'nexopos.setup_token', '' );

        if ( $expected === '' ) {
            if ( app()->isProduction() ) {
                abort( 403, 'Installer access requires ZASHPOS_SETUP_TOKEN in production.' );
            }

            return $next( $request );
        }

        $provided = (string) ( $request->header( 'X-ZashPOS-Setup-Token' ) ?: $request->query( 'setup_token', '' ) );

        if ( $provided !== '' && hash_equals( $expected, $provided ) ) {
            if ( $request->hasSession() ) {
                $request->session()->put( 'zashpos_setup_token_ok', true );
            }

            return $next( $request );
        }

        if ( $request->hasSession() && $request->session()->get( 'zashpos_setup_token_ok' ) === true ) {
            return $next( $request );
        }

        abort( 403, 'Installer access requires a valid setup token.' );
    }
}
