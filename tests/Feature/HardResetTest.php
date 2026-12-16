<?php

namespace Tests\Feature;

use App\Classes\Schema as NsSchema;
use App\Models\Customer;
use App\Models\Option;
use App\Models\PaymentType;
use App\Models\Role;
use App\Services\SetupService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HardResetTest extends TestCase
{
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_hard_reset_system()
    {
        Schema::create( 'hard_reset_probe', function ( Blueprint $table ): void {
            $table->id();
        } );

        Artisan::call( 'ns:reset --mode=hard' );

        $response = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/setup/configuration', [
                'ns_store_name' => env( 'NS_RESET_APPNAME', 'NexoPOS' ),
                'admin_email' => env( 'NS_RESET_MAIL', 'contact@nexopos.com' ),
                'admin_username' => env( 'NS_RESET_USERNAME', 'admin' ),
                'password' => env( 'NS_RESET_PASSWORD', 'Reset-Admin-2026!' ),
                'confirm_password' => env( 'NS_RESET_PASSWORD', 'Reset-Admin-2026!' ),
            ] );

        $response->assertStatus( 200 );
        $this->assertFalse( Schema::hasTable( 'hard_reset_probe' ) );

        // Base payment types must include cash, bank, account, and standalone PDQ.
        $identifiers = PaymentType::query()->pluck( 'identifier' )->all();
        foreach ( ['cash-payment', 'bank-payment', 'account-payment', 'card-standalone-pdq'] as $identifier ) {
            $this->assertContains( $identifier, $identifiers );
        }
        $this->assertGreaterThanOrEqual( 4, count( $identifiers ) );

        $firstPayment = PaymentType::query()->active()->orderBy( 'priority', 'asc' )->orderBy( 'id', 'asc' )->first();
        $this->assertSame( 'cash-payment', $firstPayment?->identifier );
        $this->assertTrue(
            (int) $firstPayment?->priority < (int) PaymentType::query()->where( 'identifier', 'card-standalone-pdq' )->value( 'priority' )
        );

        $this->assertTrue( NsSchema::hasColumn( 'nexopos_orders_payments', 'reference' ) );

        $cashier = Role::namespace( Role::STORECASHIER );
        $this->assertNotNull( $cashier );
        $this->assertTrue( $cashier->permissions()->where( 'namespace', 'nexopos.use.registers' )->exists() );
        $this->assertTrue( $cashier->permissions()->where( 'namespace', 'nexopos.read.orders' )->exists() );

        $admin = Role::namespace( Role::ADMIN );
        $this->assertNotNull( $admin );

        foreach ( [
            'nexopos.cart.product-discount',
            'nexopos.cart.product-price',
            'nexopos.cart.product-wholesale-price',
            'nexopos.cart.product-delete',
            'nexopos.cart.settings',
            'nexopos.cart.taxes',
            'nexopos.cart.comments',
            'nexopos.cart.order-type',
            'nexopos.cart.coupons',
            'nexopos.cart.products',
            'nexopos.cart.void',
            'nexopos.cart.discount',
            'nexopos.cart.hold',
        ] as $permission ) {
            $this->assertTrue(
                $admin->permissions()->where( 'namespace', $permission )->exists(),
                $permission
            );
        }

        $this->assertSame( 'NexoPOS', Option::query()->where( 'key', 'ns_store_name' )->value( 'value' ) );
        $this->assertSame( '$', Option::query()->where( 'key', 'ns_currency_symbol' )->value( 'value' ) );
        $this->assertSame( 'USD', Option::query()->where( 'key', 'ns_currency_iso' )->value( 'value' ) );
        $this->assertSame( 'before', Option::query()->where( 'key', 'ns_currency_position' )->value( 'value' ) );
        $this->assertSame( ',', Option::query()->where( 'key', 'ns_currency_thousand_separator' )->value( 'value' ) );
        $this->assertSame( '.', Option::query()->where( 'key', 'ns_currency_decimal_separator' )->value( 'value' ) );
        $this->assertSame( 'products_vat', Option::query()->where( 'key', 'ns_pos_vat' )->value( 'value' ) );
        $this->assertSame( 'exclusive', Option::query()->where( 'key', 'ns_pos_tax_type' )->value( 'value' ) );
        $this->assertSame( 'net_prices', Option::query()->where( 'key', 'ns_pos_prefered_price' )->value( 'value' ) );
        $this->assertSame( 'yes', Option::query()->where( 'key', 'ns_orders_allow_unpaid' )->value( 'value' ) );
        $this->assertSame( 'yes', Option::query()->where( 'key', 'ns_orders_allow_partial' )->value( 'value' ) );

        $walkIn = Customer::query()->where( 'email', SetupService::WALK_IN_EMAIL )->first();
        $this->assertNotNull( $walkIn );
        $this->assertSame( 'Walk-in', $walkIn->first_name );
        $this->assertSame( (string) $walkIn->id, (string) Option::query()->where( 'key', 'ns_customers_default' )->value( 'value' ) );

        return $this->assertTrue( true );
    }
}
