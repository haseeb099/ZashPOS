<?php

namespace Tests\Feature;

use App\Classes\Cache;
use App\Http\Middleware\NsRestrictMiddleware;
use App\Models\Customer;
use App\Models\Option;
use App\Models\PaymentType;
use App\Models\Product;
use App\Models\Provider;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAttribute;
use App\Services\EnvEditor;
use App\Services\Helper;
use App\Services\SetupService;
use App\Services\UsersService;
use Database\Seeders\FirstCustomerDemoSeeder;
use Database\Seeders\FirstExampleProviderSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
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

    public function test_cash_is_the_first_payment_type_when_card_is_created_first(): void
    {
        $author = User::query()->first();
        $this->assertNotNull( $author );

        $card = PaymentType::query()->where( 'identifier', 'card-standalone-pdq' )->first();

        if ( ! $card instanceof PaymentType ) {
            $card = new PaymentType;
            $card->identifier = 'card-standalone-pdq';
            $card->label = 'Card – standalone PDQ';
            $card->active = true;
            $card->readonly = true;
            $card->author_id = $author->id;
        }

        $card->priority = 0;
        $card->save();

        app( SetupService::class )->createDefaultPayment( $author );

        $card->refresh();
        $this->assertSame( 10, (int) $card->priority );
        $this->assertSame(
            'cash-payment',
            PaymentType::query()->active()->orderBy( 'priority', 'asc' )->orderBy( 'id', 'asc' )->value( 'identifier' )
        );

        $card->priority = 4;
        $card->save();

        app( SetupService::class )->createDefaultPayment( $author );

        $card->refresh();
        $this->assertSame( 4, (int) $card->priority );
        $this->assertSame(
            'cash-payment',
            PaymentType::query()->active()->orderBy( 'priority', 'asc' )->orderBy( 'id', 'asc' )->value( 'identifier' )
        );
    }

    public function test_env_editor_keeps_comments_and_existing_values(): void
    {
        $path = storage_path( 'framework/testing-env-' . uniqid() . '.env' );
        file_put_contents( $path, "APP_NAME=\"ZashPOS\"\n# keep this comment\nSESSION_COOKIE=nexopos_session\nSESSION_DOMAIN=null\n" );

        try {
            $editor = new EnvEditor( $path );
            $editor->set( 'APP_URL', 'http://127.0.0.1:8000', overwrite: false );
            $editor->set( 'SESSION_COOKIE', 'nexopos_abcde', overwrite: false );
            $editor->set( 'NEW_FLAG', 'yes' );

            $contents = (string) file_get_contents( $path );

            $this->assertStringContainsString( '# keep this comment', $contents );
            $this->assertStringContainsString( 'APP_NAME="ZashPOS"', $contents );
            $this->assertStringContainsString( 'SESSION_COOKIE=nexopos_session', $contents );
            $this->assertStringContainsString( 'SESSION_DOMAIN=null', $contents );
            $this->assertStringContainsString( 'APP_URL="http://127.0.0.1:8000"', $contents );
            $this->assertStringContainsString( 'NEW_FLAG="yes"', $contents );
            $this->assertStringNotContainsString( 'nexopos_abcde', $contents );
        } finally {
            if ( is_file( $path ) ) {
                unlink( $path );
            }
        }
    }

    public function test_console_ignores_a_stale_installed_flag(): void
    {
        $this->assertTrue( app()->runningInConsole() );

        Cache::set( 'ns-core-installed', false, 60 );

        $this->assertTrue( Helper::installed() );
        $this->assertFalse( Cache::has( 'ns-core-installed' ) );
    }

    public function test_set_user_defaults_the_registration_role(): void
    {
        $previous = ns()->option->get( 'ns_registration_role' );

        Option::query()->where( 'key', 'ns_registration_role' )->delete();
        ns()->option->rebuild();

        try {
            $username = 'reg-' . uniqid();
            $response = app( UsersService::class )->setUser( [
                'username' => $username,
                'email' => $username . '@example.test',
                'password' => 'Secret-Password-42!',
            ] );

            $this->assertSame( 'success', $response['status'] );

            $expected = Role::namespace( Role::USER )?->id ?? Role::namespace( Role::STORECUSTOMER )?->id;
            $this->assertNotNull( $expected );
            $this->assertSame( $expected, (int) ns()->option->get( 'ns_registration_role' ) );
            $this->assertTrue(
                User::query()->where( 'username', $username )->first()?->roles->contains( 'id', $expected ) ?? false
            );
        } finally {
            if ( $previous ) {
                ns()->option->set( 'ns_registration_role', $previous );
            }
        }
    }

    public function test_demo_seeder_and_provider_seeder_create_sellable_records(): void
    {
        ns()->option->set( 'ns_store_address', '' );
        ns()->option->set( 'ns_store_phone', '' );
        config( [ 'nexopos.demo_password' => 'Demo-Cashier-2026!' ] );

        $this->seed( FirstCustomerDemoSeeder::class );
        $this->seed( FirstCustomerDemoSeeder::class );
        $this->seed( FirstExampleProviderSeeder::class );

        $this->assertTrue( Product::query()->where( 'sku', 'QA-1001' )->exists() );
        $this->assertTrue( Provider::query()->where( 'email', 'john@nexopos.com' )->where( 'first_name', 'John' )->exists() );

        $cashier = User::query()->where( 'username', 'cashier' )->first();
        $this->assertNotNull( $cashier );
        $this->assertTrue( (bool) $cashier->active );
        $this->assertNull( $cashier->activation_token );
        $this->assertTrue( Hash::check( 'Demo-Cashier-2026!', $cashier->password ) );
        $this->assertTrue( $cashier->roles()->where( 'namespace', Role::STORECASHIER )->exists() );

        $jane = Customer::withoutGlobalScopes()->where( 'email', 'jane@zashpos.test' )->first();
        $walkIn = Customer::query()->where( 'email', SetupService::WALK_IN_EMAIL )->first();
        $this->assertNotNull( $jane );
        $this->assertSame( 'Jane', $jane->first_name );
        $this->assertNotNull( $walkIn );
        $this->assertSame( 'Walk-in', $walkIn->first_name );
        $this->assertSame( 'Customer', $walkIn->last_name );
        $this->assertNotSame( (string) $jane->id, (string) $walkIn->id );
        $this->assertSame( (string) $walkIn->id, (string) ns()->option->get( 'ns_customers_default' ) );
        $this->assertSame( FirstCustomerDemoSeeder::STORE_ADDRESS, ns()->option->get( 'ns_store_address' ) );
        $this->assertSame( FirstCustomerDemoSeeder::STORE_PHONE, ns()->option->get( 'ns_store_phone' ) );
        $this->assertSame( 'no', ns()->option->get( 'ns_pos_action_permission_enabled' ) );
    }

    public function test_blank_unpaid_and_partial_order_flags_default_to_yes(): void
    {
        Option::query()->whereIn( 'key', [ 'ns_orders_allow_unpaid', 'ns_orders_allow_partial' ] )->delete();
        ns()->option->rebuild();

        $migration = require base_path( 'database/migrations/update/2026_12_13_053400_seed_unpaid_and_partial_order_defaults.php' );
        $migration->up();

        $this->assertSame( 'yes', ns()->option->get( 'ns_orders_allow_unpaid' ) );
        $this->assertSame( 'yes', ns()->option->get( 'ns_orders_allow_partial' ) );

        ns()->option->set( 'ns_orders_allow_partial', 'no' );
        $migration->up();

        $this->assertSame( 'no', ns()->option->get( 'ns_orders_allow_partial' ) );
        $this->assertSame( 'yes', ns()->option->get( 'ns_orders_allow_unpaid' ) );
    }
}
