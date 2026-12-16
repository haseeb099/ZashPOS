<?php

namespace App\Http\Middleware;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * API and MCP clients get a 401 even without an Accept: application/json
     * header. Those routes often have no session, and touching the session
     * there raises "Session store not set on request".
     *
     * @param  Request     $request
     * @return string|null
     */
    protected function redirectTo( $request )
    {
        if ( $this->shouldRespondWithJson( $request ) ) {
            return null;
        }

        $path = '/' . ltrim( $request->path(), '/' );
        $isDocument = str_contains( (string) $request->header( 'Accept' ), 'text/html' );
        $isDashboardPage = $path === '/dashboard' || str_starts_with( $path, '/dashboard/' );

        if ( $request->hasSession() && $isDocument && $isDashboardPage ) {
            $request->session()->put( 'redirect', $request->fullUrl() );
        }

        return ns()->route( 'ns.login' );
    }

    /**
     * Unauthenticated API and MCP calls are clients, not browser pages.
     */
    protected function unauthenticated( $request, array $guards ): never
    {
        if ( $this->shouldRespondWithJson( $request ) ) {
            throw new AuthenticationException(
                'Unauthenticated.',
                $guards,
                null,
            );
        }

        parent::unauthenticated( $request, $guards );
    }

    private function shouldRespondWithJson( Request $request ): bool
    {
        return $request->expectsJson()
            || $request->is( 'api/*' )
            || $request->is( 'mcp/*' )
            || ! $request->hasSession();
    }
}
