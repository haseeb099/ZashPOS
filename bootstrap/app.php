<?php

/**
 * Local tooling only (D-018). Production entry points stay free of prefer-app-modules.
 * Set ZASHPOS_PREFER_LOCAL_APP=1 (scripts/local-artisan.ps1, .env.e2e) when vendor/ is a junction.
 */
if ( ( getenv( 'ZASHPOS_PREFER_LOCAL_APP' ) ?: ( $_SERVER['ZASHPOS_PREFER_LOCAL_APP'] ?? '' ) ) === '1' ) {
    require __DIR__ . '/prefer-app-modules.php';
}

use App\Classes\ModuleRouting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure( basePath: dirname( __DIR__ ) )
    ->withRouting(
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        using: function () {
            Route::middleware( 'api' )
                ->prefix( 'api' )
                ->group( base_path( 'routes/api.php' ) );

            Route::middleware( 'web' )
                ->group( base_path( 'routes/web.php' ) );

            ModuleRouting::register();
        },
    )
    ->withSchedule( function ( Schedule $schedule ) {
        include_once __DIR__ . '/modules-schedule.php';
    } )
    ->withMiddleware( function ( Middleware $middleware ) {
        // include, not include_once: Laravel resolves the HTTP kernel more
        // than once, and a skipped include leaves the default guest redirect
        // (route('login')) in place of this application's middleware.
        include __DIR__ . '/middleware.php';
    } )
    ->withExceptions( function ( Exceptions $exceptions ) {
        // include, not include_once: each test builds a new handler, and a
        // skipped include drops the API 401 renderer after the first request.
        include __DIR__ . '/exceptions.php';
    } )->create();
