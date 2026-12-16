<?php

namespace App\Http\Middleware;

use App\Exceptions\NotEnoughPermissionException;
use App\Traits\NsMiddlewareArgument;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NsRestrictMiddleware
{
    use NsMiddlewareArgument;

    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle( Request $request, Closure $next, $permission )
    {
        if ( ! Auth::check() ) {
            throw new AuthenticationException( __( 'Unauthenticated.' ) );
        }

        if ( ns()->allowedTo( $permission ) ) {
            return $next( $request );
        }

        $message = sprintf(
            __( 'You don\'t have enough permission ("%s") to perform this action.' ),
            $permission
        );

        throw new NotEnoughPermissionException( $message );
    }
}
