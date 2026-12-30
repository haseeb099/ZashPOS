<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureSetupTokenMiddleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class NorthflankReviewFixesTest extends TestCase
{
    public function test_nginx_executes_only_the_front_controller(): void
    {
        $config = file_get_contents( base_path( 'docker/nginx/default.conf' ) );
        $this->assertIsString( $config );
        $this->assertStringContainsString( 'location = /index.php', $config );
        $this->assertStringContainsString( 'fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;', $config );
        $this->assertStringContainsString( 'location ~* \.(?:php[0-9]?|phtml|phar)$', $config );
        $this->assertStringNotContainsString( 'location ~ \.php$', $config );
        $this->assertStringNotContainsString( '$fastcgi_script_name', $config );
    }

    public function test_setup_job_fails_closed_and_uses_nested_migrations(): void
    {
        $setup = file_get_contents( base_path( 'docker/setup.sh' ) );
        $this->assertIsString( $setup );
        $this->assertStringNotContainsString( '|| true', $setup );
        $this->assertStringContainsString( 'zashpos:migrate-pending', $setup );
        $this->assertStringContainsString( 'zashpos:assert-modules-ready ZashDine ZashPay', $setup );
        $this->assertStringContainsString( 'Partial ZashPOS schema detected', $setup );
        $this->assertDoesNotMatchRegularExpression( '/php artisan migrate --force --no-interaction\s*\n\s*php artisan modules:migrate ZashDine --no-interaction \|\| true/', $setup );
    }

    public function test_module_enable_and_migrate_commands_return_failure_on_error(): void
    {
        $enable = file_get_contents( app_path( 'Console/Commands/ModuleEnableCommand.php' ) );
        $migrate = file_get_contents( app_path( 'Console/Commands/ModulesMigrateCommand.php' ) );
        $this->assertIsString( $enable );
        $this->assertIsString( $migrate );
        $this->assertStringContainsString( 'return self::FAILURE;', $enable );
        $this->assertStringContainsString( 'return self::FAILURE;', $migrate );
    }

    public function test_production_installer_requires_setup_token_when_empty(): void
    {
        config( [ 'nexopos.setup_token' => '' ] );
        $this->app[ 'env' ] = 'production';

        $middleware = new EnsureSetupTokenMiddleware;
        $request = Request::create( '/do-setup', 'GET' );

        try {
            $middleware->handle( $request, fn () => response( 'ok' ) );
            $this->fail( 'Production installer access should be refused when the setup token is empty.' );
        } catch ( HttpException $exception ) {
            $this->assertSame( 403, $exception->getStatusCode() );
        }
    }

    public function test_local_installer_stays_open_when_setup_token_is_empty(): void
    {
        config( [ 'nexopos.setup_token' => '' ] );
        $this->app[ 'env' ] = 'local';

        $middleware = new EnsureSetupTokenMiddleware;
        $request = Request::create( '/do-setup', 'GET' );
        $response = $middleware->handle( $request, fn () => response( 'ok' ) );

        $this->assertSame( 200, $response->getStatusCode() );
        $this->assertSame( 'ok', $response->getContent() );
    }

    public function test_missing_module_enable_returns_a_failure_exit_code(): void
    {
        $this->artisan( 'modules:enable', [ 'identifier' => 'DefinitelyMissingModule' ] )
            ->assertFailed();
    }

    public function test_setup_state_reports_installed_on_the_test_database(): void
    {
        $this->skipUnlessInstalledTestDatabase();

        $this->artisan( 'zashpos:setup-state' )
            ->expectsOutput( 'installed' )
            ->assertSuccessful();
    }

    public function test_pending_nested_migrations_are_current_on_the_test_database(): void
    {
        $this->skipUnlessInstalledTestDatabase();

        $this->artisan( 'zashpos:migrate-pending' )
            ->assertSuccessful();
    }

    private function skipUnlessInstalledTestDatabase(): void
    {
        $database = base_path( 'tests/database.sqlite' );

        if ( ! is_file( $database ) || filesize( $database ) < 1024 ) {
            $this->markTestSkipped( 'The installed SQLite test database is not available.' );
        }
    }
}
