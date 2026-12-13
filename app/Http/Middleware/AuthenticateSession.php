<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession as Middleware;

/**
 * Session authentication that tolerates guards without remember-me support.
 * Sanctum's request guard is the default after actingAs(), and calling
 * viaRemember() on it is a 500 on otherwise valid dashboard requests.
 */
class AuthenticateSession extends Middleware
{
    /**
     * @param  Request $request
     * @return mixed
     */
    public function handle( $request, Closure $next )
    {
        if ( ! method_exists( $this->auth->guard(), 'viaRemember' ) ) {
            return $next( $request );
        }

        return parent::handle( $request, $next );
    }
}
