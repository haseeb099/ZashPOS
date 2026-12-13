<?php

namespace Tests\Feature;

use App\Http\Middleware\NsRestrictMiddleware;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Provider;
use App\Models\User;
use App\Models\UserAttribute;
use App\Services\SetupService;
use Database\Seeders\FirstCustomerDemoSeeder;
use Database\Seeders\FirstExampleProviderSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InstallReadinessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sqlite_setup_does_not_require_mysql_credentials(): void
    {
        $this->assertNull( SetupService::missingDatabaseEnvironmentMessage(
            connection: 'sqlite',
            database: 'database/database.sqlite',
            host: null,
            username: null,
            password: null,
        ) );

        $this->assertNotNull( SetupService::missingDatabaseEnvironmentMessage(
            connection: 'sqlite',
            database: null,
            host: null,
            username: null,
            password: null,
        ) );

        $this->assertNotNull( SetupService::missingDatabaseEnvironmentMessage(
            connection: 'mysql',
            database: 'zashpos',
            host: null,
            username: 'root',
            password: '',
        ) );

        $this->assertNull( SetupService::missingDatabaseEnvironmentMessage(
            connection: 'mysql',
            database: 'zashpos',
            host: '127.0.0.1',
            username: 'root',
            password: '',
        ) );
    }

    public function test_installed_wizard_redirects_guests_to_sign_in(): void
    {
        $response = $this->get( '/wizard' );

        $response->assertRedirect();
        $this->assertStringContainsString( 'sign-in', (string) $response->headers->get( 'Location' ) );
    }

    public function test_unauthenticated_api_without_json_accept_is_unauthorized(): void
    {
        $this->get( '/api/products' )->assertUnauthorized();
    }

    public function test_unauthenticated_mcp_post_is_unauthorized(): void
    {
        $this->post( '/mcp/pos', [] )->assertUnauthorized();
    }

    public function test_guest_restricted_page_redirects_to_sign_in(): void
    {
        Route::middleware( [
            'web',
            NsRestrictMiddleware::arguments( 'nexopos.read.dashboard' ),
        ] )->get( '/__zashpos-test/restricted', function () {
            return 'ok';
        } );

        $response = $this->get( '/__zashpos-test/restricted' );

        $response->assertRedirect();
        $this->assertStringContainsString( 'sign-in', (string) $response->headers->get( 'Location' ) );
    }

    public function test_new_users_and_customers_receive_an_attribute_row(): void
    {
        $user = new User;
        $user->username = 'attr-' . uniqid();
        $user->email = $user->username . '@example.test';
        $user->password = 'secret';
        $user->active = true;
        $user->save();

        $this->assertTrue( UserAttribute::query()->where( 'user_id', $user->id )->exists() );

        $attribute = $user->attribute()->first();
        $attribute?->delete();

        $dashboard = $this->actingAs( $user )->get( '/dashboard' );
        $this->assertNotSame( 500, $dashboard->status() );

        $customer = new Customer;
        $customer->username = 'cust-' . uniqid();
        $customer->email = $customer->username . '@example.test';
        $customer->password = 'secret';
        $customer->first_name = 'Pat';
        $customer->active = false;
        $customer->save();

        $this->assertTrue( UserAttribute::query()->where( 'user_id', $customer->id )->exists() );
    }

    public function test_demo_seeder_and_provider_seeder_create_sellable_records(): void
    {
        $this->seed( FirstCustomerDemoSeeder::class );
        $this->seed( FirstExampleProviderSeeder::class );

        $this->assertTrue( Product::query()->where( 'sku', 'QA-1001' )->exists() );
        $this->assertTrue( Provider::query()->where( 'email', 'john@nexopos.com' )->where( 'first_name', 'John' )->exists() );
    }
}
