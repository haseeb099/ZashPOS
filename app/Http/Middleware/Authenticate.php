<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  Request     $request
     * @return string|null
     */
    protected function redirectTo( $request )
    {
        if ( ! $request->expectsJson() ) {
            $path = '/' . ltrim( $request->path(), '/' );
            $isDocument = str_contains( (string) $request->header( 'Accept' ), 'text/html' );
            $isDashboardPage = $path === '/dashboard' || str_starts_with( $path, '/dashboard/' );

            if ( $isDocument && $isDashboardPage ) {
                $request->session()->put( 'redirect', $request->fullUrl() );
            }

            return ns()->route( 'ns.login' );
        }
    }
}
