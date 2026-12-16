<?php

namespace App\Http\Middleware;

use App\Exceptions\NotEnoughPermissionException;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NsRestrictAnyMiddleware
{
    public function handle( Request $request, Closure $next, string ...$permissions ): mixed
    {
        if ( ! Auth::check() ) {
            throw new AuthenticationException( __( 'Unauthenticated.' ) );
        }

        if ( ns()->allowedTo( $permissions ) ) {
            return $next( $request );
        }

        throw new NotEnoughPermissionException(
            sprintf( __( 'You don\'t have any of the required permissions ("%s") to perform this action.' ), implode( ', ', $permissions ) )
        );
    }
}
