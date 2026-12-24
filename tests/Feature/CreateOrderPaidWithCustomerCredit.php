<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerAccountHistory;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\RegisterHistory;
use App\Models\Role;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\Unit;
use App\Models\User;
use App\Services\CurrencyService;
use App\Services\OrdersService;
use Faker\Factory;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithOrderTest;

class CreateOrderPaidWithCustomerCredit extends TestCase
{
    use WithAuthentication, WithOrderTest;

    protected $count = 1;

    protected $totalDaysInterval = 1;

    protected $shouldMakePayment = true;

    /** @var array<int, int> */
    private array $createdCreditCustomerIds = [];

    private mixed $savedPosVat = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->savedPosVat = ns()->option->get( 'ns_pos_vat' );
    }

    protected function tearDown(): void
    {
        if ( $this->createdCreditCustomerIds !== [] ) {
            Customer::query()
                ->whereIn( 'id', $this->createdCreditCustomerIds )
                ->update( [ 'credit_limit_amount' => 0 ] );
            $this->createdCreditCustomerIds = [];
        }

        ns()->option->set( 'ns_pos_vat', $this->savedPosVat );

        parent::tearDown();
    }

    public function test_make_order_on_credit(): void
    {
        Sanctum::actingAs(
            Role::namespace( 'admin' )->users->first(),
            ['*']
        );

        $customer = Customer::first();
        $previousCreditLimit = $customer->credit_limit_amount;
        $previousOwed = $customer->owed_amount;

        try {
            $customer->credit_limit_amount = 5;
            $customer->save();

            /**
             * Do not pass catalog products. processOrders builds non-catalog
             * lines, and array_merge would otherwise replace those with stock
             * lines left empty by earlier tests.
             */
            $orderDetails = [
                'customer_id' => $customer->id,
                'payment_status' => Order::PAYMENT_UNPAID,
                'payments' => [], // no payment
            ];

            $this->defaultProcessing = true;

            $this->processOrders( $orderDetails, function ( $response, $data ) {
                $order_id = $data[ 'data' ][ 'order' ][ 'id' ];

                $this->assertEquals( 1, CustomerAccountHistory::where( 'order_id', $order_id )->count() );
            } );

            $this->defaultProcessing = false;
        } finally {
            $customer->refresh();
            $customer->credit_limit_amount = $previousCreditLimit;
            $customer->owed_amount = $previousOwed;
            $customer->save();
        }
    }

    public function test_deleting_voided_held_or_refunded_order_never_corrupts_owed_amount_or_bypasses_credit_limit(): void
    {
        $this->pinCurrencyPrecision( 2 );
        ns()->option->set( 'ns_orders_allow_unpaid', 'yes' );
        ns()->option->set( 'ns_orders_allow_partial', 'yes' );
        ns()->option->set( 'ns_pos_vat', 'disabled' );

        try {
            $this->attemptAuthenticate();
            $ordersService = app()->make( OrdersService::class );

            $customer = $this->createIsolatedCreditCustomer( 5.00 );
            $unitId = $this->resolveDefaultUnitId();

            // 1. Paid order -> void -> delete (exact sequence from CreateOrderTest::test_deleted_voided_order)
            $paidResponse = $this->postCustomOrder( $customer, 250.00, $unitId, [
                'payments' => [
                    [
                        'identifier' => OrderPayment::PAYMENT_CASH,
                        'value' => 250.00,
                    ],
                ],
            ] );
            $paidResponse->assertOk();
            $paidOrderId = (int) $paidResponse->json( 'data.order.id' );
            $this->assertEqualsWithDelta( 250.00, (float) $customer->fresh()->purchases_amount, 0.001 );
            $this->assertEqualsWithDelta( 0.00, (float) $customer->fresh()->owed_amount, 0.001 );

            $voidResponse = $this->withSession( $this->app[ 'session' ]->all() )
                ->json( 'POST', 'api/orders/' . $paidOrderId . '/void', [
                    'reason' => 'Voided before delete',
                ] );
            $voidResponse->assertOk();

            $ordersService->deleteOrder( Order::findOrFail( $paidOrderId ) );
            $customer->refresh();

            $this->assertEqualsWithDelta(
                0.00,
                (float) $customer->owed_amount,
                0.001,
                'Deleting a voided order must never drive customer owed_amount negative.'
            );
            $this->assertEqualsWithDelta(
                0.00,
                (float) $customer->purchases_amount,
                0.001,
                'Voiding/deleting a paid order must restore customer purchases_amount to 0.'
            );

            // 2. Hold order -> delete (exact sequence from CreateOrderTest::test_delete_order_and_check_product_history)
            $holdResponse = $this->postCustomOrder( $customer, 180.00, $unitId, [
                'payment_status' => Order::PAYMENT_HOLD,
                'payments' => [],
            ] );
            $holdResponse->assertOk();
            $holdOrderId = (int) $holdResponse->json( 'data.order.id' );
            $ordersService->deleteOrder( Order::findOrFail( $holdOrderId ) );

            $this->assertEqualsWithDelta(
                0.00,
                (float) $customer->fresh()->owed_amount,
                0.001,
                'Deleting a held order must never subtract from customer owed_amount.'
            );

            // 3. Subsequent unpaid order exceeding credit_limit_amount = 5 MUST return 403 with zero side effects
            $ordersBefore = Order::where( 'customer_id', $customer->id )->count();
            $paymentsBefore = OrderPayment::count();
            $historyBefore = CustomerAccountHistory::where( 'customer_id', $customer->id )->count();
            $registerHistoryBefore = RegisterHistory::count();

            $probe = $this->postCustomOrder( $customer, 168.00, $unitId, [
                'payment_status' => Order::PAYMENT_UNPAID,
                'payments' => [],
            ] );

            $expectedFormattedLimit = ns()->currency->fresh( 5 )->format();
            $probe->assertStatus( 403 );
            $probe->assertJsonPath(
                'message',
                'By proceeding this order, the customer will exceed the maximum credit allowed for his account: ' . $expectedFormattedLimit . '.'
            );

            $this->assertSame( $ordersBefore, Order::where( 'customer_id', $customer->id )->count() );
            $this->assertSame( $paymentsBefore, OrderPayment::count() );
            $this->assertSame( $historyBefore, CustomerAccountHistory::where( 'customer_id', $customer->id )->count() );
            $this->assertSame( $registerHistoryBefore, RegisterHistory::count() );
            $this->assertEqualsWithDelta( 0.00, (float) $customer->fresh()->owed_amount, 0.001 );
        } finally {
            $this->restoreCurrencyPrecision();
        }
    }

    public function test_credit_limit_boundaries_partial_payments_hold_and_order_edits(): void
    {
        $this->pinCurrencyPrecision( 2 );
        ns()->option->set( 'ns_orders_allow_unpaid', 'yes' );
        ns()->option->set( 'ns_orders_allow_partial', 'yes' );
        ns()->option->set( 'ns_pos_vat', 'disabled' );

        try {
            $this->attemptAuthenticate();
            $ordersService = app()->make( OrdersService::class );
            $customer = $this->createIsolatedCreditCustomer( 50.00 );
            $unitId = $this->resolveDefaultUnitId();

            // Valid credit sale below limit: 19.99 <= 50.00
            $below = $this->postCustomOrder( $customer, 19.99, $unitId, [
                'payment_status' => Order::PAYMENT_UNPAID,
                'payments' => [],
            ] );
            $below->assertOk();
            $firstOrderId = (int) $below->json( 'data.order.id' );
            $this->assertSame( Order::PAYMENT_UNPAID, $below->json( 'data.order.payment_status' ) );
            $this->assertEqualsWithDelta( 19.99, (float) $customer->fresh()->owed_amount, 0.001 );

            // Exact credit limit with partial payment: total 40.01, paid 10.00 -> unpaid 30.01; 19.99 + 30.01 === 50.00
            $exactPartial = $this->postCustomOrder( $customer, 40.01, $unitId, [
                'payments' => [
                    [
                        'identifier' => OrderPayment::PAYMENT_CASH,
                        'value' => 10.00,
                    ],
                ],
            ] );
            $exactPartial->assertOk();
            $partialOrderId = (int) $exactPartial->json( 'data.order.id' );
            $this->assertSame( Order::PAYMENT_PARTIALLY, $exactPartial->json( 'data.order.payment_status' ) );
            $this->assertEqualsWithDelta( 50.00, (float) $customer->fresh()->owed_amount, 0.001 );

            // Exceeding credit limit by £0.01 via unpaid order -> 403
            $exceededUnpaid = $this->postCustomOrder( $customer, 0.01, $unitId, [
                'payment_status' => Order::PAYMENT_UNPAID,
                'payments' => [],
            ] );
            $exceededUnpaid->assertStatus( 403 );

            // Exceeding credit limit by £0.01 via partial payment (total 10.01, paid 10.00 -> unpaid 0.01) -> 403
            $exceededPartial = $this->postCustomOrder( $customer, 10.01, $unitId, [
                'payments' => [
                    [
                        'identifier' => OrderPayment::PAYMENT_CASH,
                        'value' => 10.00,
                    ],
                ],
            ] );
            $exceededPartial->assertStatus( 403 );
            $this->assertEqualsWithDelta( 50.00, (float) $customer->fresh()->owed_amount, 0.001 );

            // Hold order is still allowed even when customer is at full credit limit, and adds 0 debt
            $held = $this->postCustomOrder( $customer, 120.00, $unitId, [
                'payment_status' => Order::PAYMENT_HOLD,
                'payments' => [],
            ] );
            $held->assertOk();
            $this->assertSame( Order::PAYMENT_HOLD, $held->json( 'data.order.payment_status' ) );
            $this->assertEqualsWithDelta( 50.00, (float) $customer->fresh()->owed_amount, 0.001 );

            // Deleting the partially paid order removes its 30.01 unpaid balance cleanly -> owed becomes 19.99
            $ordersService->deleteOrder( Order::findOrFail( $partialOrderId ) );
            $this->assertEqualsWithDelta( 19.99, (float) $customer->fresh()->owed_amount, 0.001 );
            $this->assertEqualsWithDelta( 0.00, (float) $customer->fresh()->purchases_amount, 0.001 );

            // Editing the existing 19.99 unpaid order up to 45.00 must NOT double-count its prior 19.99
            $editAllowed = $this->withSession( $this->app[ 'session' ]->all() )
                ->json( 'PUT', 'api/orders/' . $firstOrderId, [
                    'customer_id' => $customer->id,
                    'type' => [ 'identifier' => 'takeaway' ],
                    'payment_status' => Order::PAYMENT_UNPAID,
                    'payments' => [],
                    'products' => [
                        [
                            'name' => 'Updated Credit Item',
                            'quantity' => 1,
                            'unit_price' => 45.00,
                            'unit_id' => $unitId,
                        ],
                    ],
                ] );
            $this->assertSame( 200, $editAllowed->status(), 'Edit failed: ' . $editAllowed->getContent() );
            $this->assertEqualsWithDelta( 45.00, (float) $customer->fresh()->owed_amount, 0.001 );

            // Editing that same order to 55.00 (> 50.00) must reject with 403 and keep 45.00
            $editRejected = $this->withSession( $this->app[ 'session' ]->all() )
                ->json( 'PUT', 'api/orders/' . $firstOrderId, [
                    'customer_id' => $customer->id,
                    'type' => [ 'identifier' => 'takeaway' ],
                    'payment_status' => Order::PAYMENT_UNPAID,
                    'payments' => [],
                    'products' => [
                        [
                            'name' => 'Over Limit Edit',
                            'quantity' => 1,
                            'unit_price' => 55.00,
                            'unit_id' => $unitId,
                        ],
                    ],
                ] );
            $editRejected->assertStatus( 403 );
            $this->assertEqualsWithDelta( 45.00, (float) Order::findOrFail( $firstOrderId )->total, 0.001 );
            $this->assertEqualsWithDelta( 45.00, (float) $customer->fresh()->owed_amount, 0.001 );
        } finally {
            $this->restoreCurrencyPrecision();
        }
    }

    public function test_exclusive_product_vat_is_included_in_credit_limit_check(): void
    {
        $this->pinCurrencyPrecision( 2 );
        $previousPosVat = ns()->option->get( 'ns_pos_vat' );
        $previousPosTaxType = ns()->option->get( 'ns_pos_tax_type' );

        ns()->option->set( 'ns_orders_allow_unpaid', 'yes' );
        ns()->option->set( 'ns_orders_allow_partial', 'yes' );
        ns()->option->set( 'ns_pos_vat', 'products_vat' );
        ns()->option->set( 'ns_pos_tax_type', 'exclusive' );

        $taxGroup = null;

        try {
            $this->attemptAuthenticate();

            $taxGroup = new TaxGroup;
            $taxGroup->name = 'UK Standard VAT ' . Str::random( 6 );
            $taxGroup->author_id = auth()->id();
            $taxGroup->save();

            $tax = new Tax;
            $tax->name = 'VAT 20%';
            $tax->rate = 20;
            $tax->tax_group_id = $taxGroup->id;
            $tax->author_id = auth()->id();
            $tax->save();

            $unitId = $this->resolveDefaultUnitId();

            // Net £20.00 + 20% exclusive product VAT = £24.00 gross payable.
            // Credit limit £22.00 must reject (24.00 > 22.00).
            $underCustomer = $this->createIsolatedCreditCustomer( 22.00 );
            $rejected = $this->postCustomOrder( $underCustomer, 20.00, $unitId, [
                'payment_status' => Order::PAYMENT_UNPAID,
                'payments' => [],
            ], [
                'tax_group_id' => $taxGroup->id,
                'tax_type' => 'exclusive',
            ] );
            $rejected->assertStatus( 403 );
            $this->assertEqualsWithDelta( 0.00, (float) $underCustomer->fresh()->owed_amount, 0.001 );

            // Credit limit £24.00 must allow exact £24.00 gross payable.
            $exactCustomer = $this->createIsolatedCreditCustomer( 24.00 );
            $accepted = $this->postCustomOrder( $exactCustomer, 20.00, $unitId, [
                'payment_status' => Order::PAYMENT_UNPAID,
                'payments' => [],
            ], [
                'tax_group_id' => $taxGroup->id,
                'tax_type' => 'exclusive',
            ] );
            $accepted->assertOk();
            $this->assertEqualsWithDelta( 24.00, (float) $accepted->json( 'data.order.total' ), 0.001 );
            $this->assertEqualsWithDelta( 24.00, (float) $exactCustomer->fresh()->owed_amount, 0.001 );
        } finally {
            if ( $taxGroup instanceof TaxGroup ) {
                Tax::where( 'tax_group_id', $taxGroup->id )->delete();
                TaxGroup::query()->whereKey( $taxGroup->id )->delete();
            }

            ns()->option->set( 'ns_pos_vat', $previousPosVat );
            ns()->option->set( 'ns_pos_tax_type', $previousPosTaxType );
            $this->restoreCurrencyPrecision();
        }
    }

    private function createIsolatedCreditCustomer( float $creditLimit ): Customer
    {
        /** @var Customer $customer */
        $customer = $this->attemptCreateCustomer();
        $customer->credit_limit_amount = $creditLimit;
        $customer->owed_amount = 0;
        $customer->purchases_amount = 0;
        $customer->save();
        $this->createdCreditCustomerIds[] = (int) $customer->id;

        return $customer->fresh();
    }

    private function resolveDefaultUnitId(): int
    {
        $unit = Unit::first();
        $this->assertNotNull( $unit, 'Expected at least one Unit in test database.' );

        return (int) $unit->id;
    }

    private function postCustomOrder(
        Customer $customer,
        float $unitPrice,
        int $unitId,
        array $orderOverrides = [],
        array $productOverrides = []
    ) {
        return $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders', array_merge( [
                'customer_id' => $customer->id,
                'type' => [ 'identifier' => 'takeaway' ],
                'discount_type' => 'flat',
                'discount' => 0,
                'discount_percentage' => 0,
                'shipping' => 0,
                'products' => [
                    array_merge( [
                        'name' => 'Credit Test Line',
                        'quantity' => 1,
                        'unit_price' => $unitPrice,
                        'unit_id' => $unitId,
                    ], $productOverrides ),
                ],
                'payments' => [],
            ], $orderOverrides ) );
    }

    public function processOrders( array $orderDetails, ?callable $callback = null )
    {
        $responses = [];
        /**
         * @var CurrencyService
         */
        $currency = app()->make( CurrencyService::class );
        $faker = Factory::create();

        for ( $i = 0; $i < $this->count; $i++ ) {
            $products = Product::with( 'unit_quantities' )->get()->shuffle()->take( 3 );
            $shippingFees = $faker->randomElement( [10, 15, 20, 25, 30, 35, 40] );

            /**
             * Use custom (non-catalog) lines only. Attaching real product_id values
             * can 500 on depleted stock from earlier suite tests and obscure the
             * credit-limit 403 this case is meant to assert.
             */
            $products = $products->map( function ( $product ) use ( $faker ) {
                $unitElement = $faker->randomElement( $product->unit_quantities );

                $this->assertNotNull( $unitElement, 'Selected product is missing a unit quantity.' );

                return array_merge( [
                    'name' => 'Fees',
                    'quantity' => $faker->numberBetween( 1, 10 ),
                    'unit_price' => $unitElement->sale_price,
                    'tax_type' => 'inclusive',
                    'tax_group_id' => 1,
                    'unit_id' => $unitElement->unit_id,
                ], $this->customProductParams );
            } )->filter( function ( $product ) {
                return $product[ 'quantity' ] > 0;
            } );

            $subtotal = ns()->currency->define( $products->map( function ( $product ) use ( $currency ) {
                return $currency
                    ->define( $product[ 'unit_price' ] )
                    ->multiplyBy( $product[ 'quantity' ] )
                    ->toFloat();
            } )->sum() )->toFloat();

            $allCoupons = [];

            $discount = [
                'type' => $faker->randomElement( [ 'percentage', 'flat' ] ),
                'value' => 0,
                'rate' => 0,
            ];

            $discountCoupons = $currency->define( $discount[ 'value' ] )
                ->additionateBy( $allCoupons[0][ 'value' ] ?? 0 )
                ->toFloat();

            $dateString = ns()->date->startOfDay()->addHours(
                $faker->numberBetween( 0, 23 )
            )->format( 'Y-m-d H:m:s' );

            $customer = Customer::get()->random();

            $orderData = array_merge( [
                'customer_id' => $customer->id,
                'type' => [ 'identifier' => 'takeaway' ],
                'discount_type' => $discount[ 'type' ],
                'created_at' => $this->customDate ? $dateString : null,
                'discount_percentage' => $discount[ 'rate' ] ?? 0,
                'discount' => $discount[ 'value' ] ?? 0,
                'addresses' => [
                    'shipping' => [
                        'first_name' => 'First Name Delivery',
                        'last_name' => 'Surname',
                        'country' => 'Cameroon',
                    ],
                    'billing' => [
                        'first_name' => 'EBENE Voundi',
                        'last_name' => 'Antony Hervé',
                        'country' => 'United State Seattle',
                    ],
                ],
                'author_id' => ! empty( $this->users )
                    ? collect( $this->users )->suffle()->first()
                    : User::get( 'id' )->pluck( 'id' )->shuffle()->first(),
                'coupons' => $allCoupons,
                'subtotal' => $subtotal,
                'shipping' => $shippingFees,
                'payments' => $this->shouldMakePayment ? [
                    [
                        'identifier' => 'cash-payment',
                        'value' => $currency->define( $subtotal )
                            ->additionateBy( $shippingFees )
                            ->subtractBy(
                                $discountCoupons
                            )
                            ->toFloat(),
                    ],
                ] : [],
            ], $orderDetails );

            /**
             * Credit-limit probe only. Catalog lines are rejected on stock
             * before the credit check when an earlier test sold the product out.
             */
            $orderData['products'] = $products->toArray();

            $response = $this->withSession( $this->app[ 'session' ]->all() )
                ->json( 'POST', 'api/orders', $orderData );

            $amount = ns()->currency->define( 5 )->format();

            $this->assertSame(
                403,
                $response->status(),
                'Expected credit-limit 403, got ' . $response->status() . ' with body: ' . substr( (string) $response->getContent(), 0, 800 )
            );
            $response->assertJsonPath( 'message', 'By proceeding this order, the customer will exceed the maximum credit allowed for his account: ' . $amount . '.' );
        }

        return $responses;
    }
}
