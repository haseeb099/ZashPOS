<?php

use App\Events\BeforeStartWebRouteEvent;
use App\Http\Controllers\DevController;
use App\Http\Controllers\SetupController;
use App\Http\Middleware\EnsureSetupTokenMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

$domain = pathinfo( env( 'APP_URL' ) );

/**
 * If something has to happen
 * before the web routes are saved
 * this will be performmed here.
 */
BeforeStartWebRouteEvent::dispatch();

/**
 * By default, wildcard is disabled
 * on the system. In order to enable it, the user
 * will have to follow these instructions https://my.nexopos.com/en/documentation/wildcards
 */
if ( env( 'NS_WILDCARD_ENABLED' ) ) {
    /**
     * The defined route should only be applicable
     * to the main domain.
     */
    $domainString = ( $domain[ 'filename' ] ?: 'localhost' ) . ( isset( $domain[ 'extension' ] ) ? '.' . $domain[ 'extension' ] : '' );

    Route::domain( $domainString )->group( function () {
        include dirname( __FILE__ ) . DIRECTORY_SEPARATOR . 'web-base.php';
    } );
} else {
    include dirname( __FILE__ ) . DIRECTORY_SEPARATOR . 'web-base.php';
}

if ( env( 'APP_DEBUG' ) ) {
    /**
     * This is made to redirect to
     * vue server. For some reason we're unable to
     * configure that correctly on vite.config.js
     */
    Route::get( '__vite_ping', function () {
        $filePath = base_path( 'public/hot' );

        if ( file_exists( $filePath ) ) {
            return redirect( file_get_contents( $filePath ) . '/__vite_ping' );
        }
    } );

    /**
     * For local Vue 3 components development
     * those routes are registered.
     */
    Route::get( '__dev__', [ DevController::class, 'index' ] );

    include dirname( __FILE__ ) . '/debug.php';
}

/**
 * Load-balancer / uptime probe. Unauthenticated, no session required.
 */
Route::get( '/up', function () {
    return response( 'OK', 200 )->header( 'Content-Type', 'text/plain' );
} );

Route::get( '/up/ready', function () {
    try {
        DB::connection()->getPdo();

        return response( 'OK', 200 )->header( 'Content-Type', 'text/plain' );
    } catch ( Throwable $exception ) {
        return response( 'UNAVAILABLE', 503 )->header( 'Content-Type', 'text/plain' );
    }
} );

Route::get( 'wizard', [ SetupController::class, 'wizard' ] )
    ->middleware( EnsureSetupTokenMiddleware::class )
    ->name( 'ns.wizard' );
