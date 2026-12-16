<?php

/**
 * if the debugging is truthy, we'll
 * then use the default behavior.
 */

use App\Services\Helper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * API and MCP clients must receive 401 even when APP_DEBUG is on and the
 * request has no Accept: application/json header. A redirect needs a session
 * those routes do not start.
 */
$exceptions->shouldRenderJsonWhen( function ( Request $request ) {
    return $request->is( 'api/*' ) || $request->is( 'mcp/*' ) || $request->expectsJson() || ! $request->hasSession();
} );

$exceptions->render( function ( AuthenticationException $exception, Request $request ) {
    if ( $request->is( 'api/*' ) || $request->is( 'mcp/*' ) || $request->expectsJson() || ! $request->hasSession() ) {
        return response()->json( [
            'message' => $exception->getMessage() ?: __( 'Unauthenticated.' ),
        ], 401 );
    }

    return redirect()->guest( ns()->route( 'ns.login' ) );
} );

/**
 * If the App Debug is enabled, we should
 * let the app handle the exceptions itself.
 */
if ( env( 'APP_DEBUG' ) ) {
    return;
}

/**
 * @var Exceptions $exceptions
 */
/**
 * A list of the inputs that are never flashed for validation exceptions.
 */
$exceptions->dontFlash( [
    'password',
    'password_confirmation',
    'password_confirm',
] );

$exceptions->render( function ( NotFoundHttpException $exception, Request $request ) {
    $title = __( 'Page Not Found' );
    $back = Helper::getValidPreviousUrl( $request );
    $message = $exception->getMessage() ?: __( 'The page you are looking for could not be found.' );

    if ( $request->expectsJson() ) {
        return response()->json( [ 'message' => $message ], 404 );
    } else {
        return response()->view( 'pages.errors.not-found-exception', compact( 'message', 'title', 'back' ), 404 );
    }
} );

$exceptions->render( function ( Exception $exception, Request $request ) {
    /**
     * Preserve intentional HTTP statuses (403 AccessDenied, 429 throttle, …).
     * The previous catch-all forced 500 for every Exception when APP_DEBUG=false,
     * which broke private-channel denial and API rate-limit responses under
     * production-like staging (APP_ENV=production, APP_DEBUG=false).
     */
    if ( $exception instanceof HttpExceptionInterface ) {
        return null;
    }

    $title = __( 'An Error Occurred' );
    $back = Helper::getValidPreviousUrl( $request );
    $message = $exception->getMessage() ?: sprintf( __( 'Class: %s' ), get_class( $exception ) );
    $exploded = explode( '(View', $message );
    $message = $exploded[0] ?? $message;

    if ( $request->expectsJson() ) {
        return response()->json( [
            'status' => 'error',
            'message' => $message,
            'previous' => $back,
        ], 500 );
    } else {
        return response()->view( 'pages.errors.exception', compact( 'message', 'title', 'back' ), 500 );
    }
} );
