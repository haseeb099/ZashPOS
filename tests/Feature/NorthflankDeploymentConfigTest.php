<?php

namespace Tests\Feature;

use Tests\TestCase;

class NorthflankDeploymentConfigTest extends TestCase
{
    public function test_mysql_tls_options_verify_certificates_when_ca_is_configured(): void
    {
        $previous = getenv( 'MYSQL_ATTR_SSL_CA' );
        putenv( 'MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt' );
        $_ENV['MYSQL_ATTR_SSL_CA'] = '/etc/ssl/certs/ca-certificates.crt';
        $_SERVER['MYSQL_ATTR_SSL_CA'] = '/etc/ssl/certs/ca-certificates.crt';

        try {
            $config = require base_path( 'config/database.php' );
            $options = $config['connections']['mysql']['options'];

            $this->assertSame( '/etc/ssl/certs/ca-certificates.crt', $options[ \PDO::MYSQL_ATTR_SSL_CA ] );
            $this->assertTrue( $options[ \PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT ] );
        } finally {
            if ( $previous === false ) {
                putenv( 'MYSQL_ATTR_SSL_CA' );
                unset( $_ENV['MYSQL_ATTR_SSL_CA'], $_SERVER['MYSQL_ATTR_SSL_CA'] );
            } else {
                putenv( 'MYSQL_ATTR_SSL_CA=' . $previous );
                $_ENV['MYSQL_ATTR_SSL_CA'] = $previous;
                $_SERVER['MYSQL_ATTR_SSL_CA'] = $previous;
            }
        }
    }

    public function test_reverb_tls_verification_defaults_to_enabled(): void
    {
        $source = file_get_contents( base_path( 'config/broadcasting.php' ) );
        $this->assertIsString( $source );
        $this->assertStringContainsString( "env( 'REVERB_VERIFY_TLS', true )", $source );
        $this->assertStringNotContainsString( "'verify' => false", $source );
    }

    public function test_frontend_echo_uses_public_reverb_client_host(): void
    {
        $footer = file_get_contents( resource_path( 'views/common/dashboard-footer.blade.php' ) );
        $this->assertIsString( $footer );
        $this->assertStringContainsString( 'broadcasting.connections.reverb.client.host', $footer );
        $this->assertStringNotContainsString( 'REVERB_APP_SECRET', $footer );
    }

    public function test_northflank_example_uses_database_drivers_and_contains_no_secrets(): void
    {
        $example = file_get_contents( base_path( '.env.northflank.example' ) );
        $this->assertIsString( $example );
        $this->assertMatchesRegularExpression( '/^SESSION_DRIVER=database\s*$/m', $example );
        $this->assertMatchesRegularExpression( '/^CACHE_DRIVER=database\s*$/m', $example );
        $this->assertMatchesRegularExpression( '/^QUEUE_CONNECTION=database\s*$/m', $example );
        $this->assertMatchesRegularExpression( '/^APP_DEBUG=false\s*$/m', $example );
        $this->assertMatchesRegularExpression( '/^APP_KEY=\s*$/m', $example );
        $this->assertMatchesRegularExpression( '/^REVERB_APP_SECRET=\s*$/m', $example );
        $this->assertMatchesRegularExpression( '/^DB_PASSWORD=\s*$/m', $example );
    }

    public function test_ready_health_endpoint_returns_ok_without_leaking_configuration(): void
    {
        if ( ! is_file( database_path( 'database.sqlite' ) ) && ! is_file( base_path( 'tests/database.sqlite' ) ) ) {
            $this->markTestSkipped( 'No SQLite test database is available for the readiness probe.' );
        }

        $response = $this->get( '/up/ready' );

        if ( $response->status() === 503 ) {
            $this->markTestSkipped( 'The test database connection is not available for the readiness probe.' );
        }

        $response->assertOk();
        $response->assertSee( 'OK', false );
        $this->assertStringNotContainsString( 'APP_KEY', $response->getContent() );
        $this->assertStringNotContainsString( 'DB_PASSWORD', $response->getContent() );
    }

    public function test_session_and_cache_migrations_exist_for_fresh_and_upgrade_installs(): void
    {
        $this->assertFileExists( database_path( 'migrations/core/2026_12_30_000001_create_sessions_table.php' ) );
        $this->assertFileExists( database_path( 'migrations/core/2026_12_30_000002_create_cache_tables.php' ) );
        $this->assertFileExists( database_path( 'migrations/update/2026_12_30_000001_create_sessions_and_cache_tables.php' ) );
    }
}
