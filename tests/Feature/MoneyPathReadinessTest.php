<?php

namespace Tests\Feature;

use App\Crud\RegisterHistoryCrud;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderProductRefund;
use App\Models\Product;
use App\Models\Register;
use App\Models\RegisterHistory;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Services\CashRegistersService;
use App\Services\CrudEntry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithOrderTest;

class MoneyPathReadinessTest extends TestCase
{
    use WithAuthentication, WithOrderTest;

    protected function setUp(): void
    {
        parent::setUp();

        ns()->option->set( 'ns_currency_precision', 2 );
        ns()->option->set( 'ns_currency_iso', 'USD' );
        ns()->option->set( 'ns_currency_symbol', '$' );
        ns()->option->set( 'ns_currency_prefered', 'iso' );
        ns()->option->set( 'ns_currency_position', 'before' );
        ns()->option->set( 'ns_currency_decimal_separator', ',' );
        ns()->option->set( 'ns_currency_thousand_separator', '.' );
        ns()->option->set( 'ns_pos_vat', 'disabled' );
        $this->attemptAuthenticate();
    }

    protected function tearDown(): void
    {
        ns()->option->set( 'ns_pos_registers_enabled', 'no' );
        ns()->option->set( 'ns_pos_vat', 'disabled' );

        parent::tearDown();
    }

    public function test_full_refund_is_capped_and_receipts_render(): void
    {
        $customer = $this->attemptCreateCustomer();
        $product = $this->stockedProduct();
        $coupon = $this->makeCoupon( 'flat_discount', 2 );

        $order = $this->placeOrder( $customer, [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 3.74,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
            ],
        ], [
            'coupons' => [ $this->couponPayload( $coupon, 2 ) ],
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_BANK,
                    'value' => 1.74,
                ],
            ],
        ] );

        $this->assertEquals( 1.74, (float) $order[ 'total' ] );
        $this->assertSame( Order::PAYMENT_PAID, $order[ 'payment_status' ] );

        $purchasesAfterSale = (float) $customer->fresh()->purchases_amount;

        $refunded = $this->refundOrder( $order, OrderPayment::PAYMENT_BANK );

        $fresh = Order::with( 'refunds' )->find( $order[ 'id' ] );

        $this->assertEquals( 1.74, (float) $refunded[ 'data' ][ 'orderRefund' ][ 'total' ] );
        // The sold total stays on the order; the refund is recorded on its own.
        $this->assertEquals( 1.74, (float) $fresh->total );
        $this->assertEquals( 1.74, (float) $fresh->refunds->sum( 'total' ) );
        $this->assertSame( Order::PAYMENT_REFUNDED, $fresh->payment_status );
        $this->assertGreaterThanOrEqual( 0, (float) $customer->fresh()->purchases_amount );
        $this->assertEquals(
            $purchasesAfterSale - 1.74,
            round( (float) $customer->fresh()->purchases_amount, 2 )
        );

        $receipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $fresh->id );
        $receipt->assertOk();
        $receipt->assertSee( $fresh->code );
        $receipt->assertSee( __( 'Refunded' ) );
        $receipt->assertSee( __( 'Customer' ) );
        $receipt->assertSee( __( 'Cashier' ) );
        $receipt->assertSee( trim( (string) ns()->currency->define( $fresh->tendered ) ) );

        $refundId = $fresh->refunds->first()->id;
        $refundReceipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/refund-receipt/' . $refundId );
        $refundReceipt->assertOk();
        $refundReceipt->assertSee( trim( (string) ns()->currency->define( 1.74 ) ) );
    }

    public function test_partial_refund_keeps_a_rounded_non_negative_total(): void
    {
        $customer = $this->attemptCreateCustomer();
        $cola = $this->stockedProduct();
        $other = $this->stockedProduct( $cola->id );
        $coupon = $this->makeCoupon( 'percentage_discount', 10 );

        $order = $this->placeOrder( $customer, [
            [
                'product_id' => $cola->id,
                'quantity' => 1,
                'unit_price' => 1.65,
                'unit_quantity_id' => $cola->unit_quantities->first()->id,
            ],
            [
                'product_id' => $other->id,
                'quantity' => 1,
                'unit_price' => 14.65,
                'unit_quantity_id' => $other->unit_quantities->first()->id,
            ],
        ], [
            'discount_type' => 'percentage',
            'discount_percentage' => 5,
            'coupons' => [ $this->couponPayload( $coupon, 1.63 ) ],
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 20,
                ],
            ],
        ] );

        $this->assertEquals( 13.85, (float) $order[ 'total' ] );
        $this->assertEquals( 6.15, (float) $order[ 'change' ] );
        $this->assertEquals( 0.82, (float) $order[ 'discount' ] );

        $colaLine = collect( $order[ 'products' ] )->firstWhere( 'product_id', $cola->id );

        $refunded = $this->refundOrder( $order, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $colaLine[ 'id' ],
                'quantity' => 1,
                'unit_price' => 1.65,
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Cola returned',
            ],
        ] );

        $fresh = Order::find( $order[ 'id' ] );
        $payout = (float) $refunded[ 'data' ][ 'orderRefund' ][ 'total' ];

        $this->assertLessThanOrEqual( 13.85, $payout );
        $this->assertGreaterThan( 0, $payout );
        $this->assertLessThan( 1.65, $payout );
        $this->assertSame( Order::PAYMENT_PARTIALLY_REFUNDED, $fresh->payment_status );
        $this->assertGreaterThan( 0, (float) $fresh->total );
        $this->assertEquals( round( (float) $fresh->total, 2 ), (float) $fresh->total );
        $this->assertNotEquals( 12.2875, (float) $fresh->total );
        $this->assertGreaterThanOrEqual( 0, (float) $customer->fresh()->purchases_amount );
    }

    public function test_only_cash_moves_the_drawer_and_z_report_renders(): void
    {
        ns()->option->set( 'ns_pos_registers_enabled', 'yes' );

        $closed = $this->openRegister( 'Never Opened Register' );
        $closed->status = Register::STATUS_CLOSED;
        $closed->used_by = null;
        $closed->save();
        RegisterHistory::where( 'register_id', $closed->id )->delete();

        $unopened = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/cash-registers/z-report/' . $closed->id );
        $unopened->assertOk();
        $unopened->assertSee( __( 'This register has not been opened yet, so there is no Z-report session to print.' ) );

        $register = $this->openRegister( 'Money Path Register' );
        $openingBalance = (float) $register->fresh()->balance;

        $customer = $this->attemptCreateCustomer();
        $product = $this->stockedProduct();

        $bankOrder = $this->placeOrder( $customer, [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 1.74,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
            ],
        ], [
            'register_id' => $register->id,
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_BANK,
                    'value' => 1.74,
                ],
            ],
        ] );

        $register->refresh();
        $this->assertEquals( $openingBalance, (float) $register->balance );

        $history = RegisterHistory::where( 'order_id', $bankOrder[ 'id' ] )
            ->where( 'action', RegisterHistory::ACTION_ORDER_PAYMENT )
            ->first();
        $this->assertNotNull( $history );
        $this->assertEquals( 1.74, (float) $history->value );
        $this->assertEquals( (float) $history->balance_before, (float) $history->balance_after );

        $crud = app( RegisterHistoryCrud::class );
        $entry = new CrudEntry( [
            'id' => $history->id,
            'action' => RegisterHistory::ACTION_ORDER_PAYMENT,
            'payment_type_id' => $history->payment_type_id,
            'balance_after' => 0,
            'transaction_type' => 'unchanged',
            'created_at' => now()->toDateTimeString(),
            'value' => 1.74,
            'balance_before' => $openingBalance,
        ] );
        $labeled = $crud->setActions( $entry );
        $this->assertNotSame( __( 'Cash Payment' ), (string) $labeled->action );
        $this->assertStringContainsString( 'Bank', (string) $labeled->action );

        $cashOrder = $this->placeOrder( $customer, [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 5,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
            ],
        ], [
            'register_id' => $register->id,
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 5,
                ],
            ],
        ] );

        $register->refresh();
        $this->assertEquals( $openingBalance + 5, (float) $register->balance );

        $openedReport = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/cash-registers/z-report/' . $register->id );
        $openedReport->assertOk();
        $openedReport->assertSee( $register->name );
        $productTotal = ns()->currency->define(
            collect( app( CashRegistersService::class )->getZReport( $register )->products )->sum( 'total_price' )
        )->rounded();
        $this->assertGreaterThan( 0, $productTotal );
        $openedReport->assertSee( (string) $productTotal );

        $this->refundOrder( $cashOrder, OrderPayment::PAYMENT_CASH );
        $register->refresh();
        $this->assertEquals( $openingBalance, (float) $register->balance );
        $this->assertTrue(
            RegisterHistory::where( 'register_id', $register->id )
                ->where( 'action', RegisterHistory::ACTION_REFUND )
                ->exists()
        );
        $this->assertFalse(
            RegisterHistory::where( 'order_id', $cashOrder[ 'id' ] )
                ->where( 'action', RegisterHistory::ACTION_ORDER_CHANGE )
                ->exists()
        );

        $registers = app( CashRegistersService::class );
        Register::opened()->usedBy( auth()->id() )->get()->each( function ( Register $open ) use ( $registers ) {
            $registers->closeRegister( $open, (float) $open->balance, 'close' );
        } );

        $another = $this->placeOrder( $customer, [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 2,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
            ],
        ], [
            'register_id' => $register->id,
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 2,
                ],
            ],
        ] );

        $response = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders/' . $another[ 'id' ] . '/refund', [
                'payment' => [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                ],
                'products' => collect( $another[ 'products' ] )->map( fn( $line ) => [
                    'id' => $line[ 'id' ],
                    'quantity' => $line[ 'quantity' ],
                    'unit_price' => $line[ 'unit_price' ],
                    'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                    'description' => 'Closed drawer',
                ] )->values()->all(),
            ] );

        $response->assertOk();
        $this->assertSame( Order::PAYMENT_REFUNDED, Order::find( $another[ 'id' ] )->payment_status );
        $this->assertFalse(
            RegisterHistory::where( 'order_id', $another[ 'id' ] )
                ->where( 'action', RegisterHistory::ACTION_REFUND )
                ->exists()
        );
    }

    public function test_product_tax_is_computed_on_the_server_and_reports_include_it(): void
    {
        $group = new TaxGroup;
        $group->name = 'Standard VAT ' . uniqid();
        $group->author_id = auth()->id();
        $group->save();

        $tax = new Tax;
        $tax->name = 'VAT 10';
        $tax->rate = 10;
        $tax->tax_group_id = $group->id;
        $tax->author_id = auth()->id();
        $tax->save();

        $product = $this->stockedProduct();
        $product->tax_group_id = $group->id;
        $product->tax_type = 'exclusive';
        $product->save();

        ns()->option->set( 'ns_pos_vat', '' );
        ns()->option->set( 'ns_pos_tax_type', '' );

        $customer = $this->attemptCreateCustomer();
        $order = $this->placeOrder( $customer, [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 1.50,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
                'price_gross' => 1.50,
                'price_net' => 1.50,
                'tax_value' => 0,
            ],
        ], [
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 1.65,
                ],
            ],
        ] );

        $line = $order[ 'products' ][0];
        $this->assertEquals( 0.15, (float) $line[ 'tax_value' ] );
        $this->assertEquals( 1.65, (float) $line[ 'price_gross' ] );
        $this->assertEquals( 1.50, (float) $line[ 'price_net' ] );
        $this->assertEquals( 1.65, (float) $order[ 'total' ] );
        $this->assertSame( Order::PAYMENT_PAID, $order[ 'payment_status' ] );

        $receipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $order[ 'id' ] );
        $receipt->assertOk();
        $receipt->assertSee( trim( (string) ns()->currency->define( 0.15 ) ) );

        $partial = $this->placeOrder( $customer, [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 4,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
                'tax_group_id' => null,
                'tax_type' => 'disabled',
            ],
        ], [
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 1,
                ],
            ],
        ] );

        $product->tax_group_id = null;
        $product->tax_type = 'disabled';
        $product->save();

        $start = now()->startOfDay()->toDateTimeString();
        $end = now()->endOfDay()->toDateTimeString();

        $sales = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/reports/sale-report', [
                'startDate' => $start,
                'endDate' => $end,
                'type' => 'products_report',
            ] );
        $sales->assertOk();
        $productIds = collect( $sales->json( 'result' ) )->pluck( 'product_id' )->map( fn( $id ) => (int) $id );
        $this->assertTrue( $productIds->contains( (int) $product->id ) );

        $sold = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/reports/sold-stock-report', [
                'startDate' => $start,
                'endDate' => $end,
            ] );
        $sold->assertOk();
        $this->assertTrue(
            collect( $sold->json() )->pluck( 'name' )->contains( $product->name )
        );

        $profit = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/reports/profit-report', [
                'startDate' => $start,
                'endDate' => $end,
            ] );
        $profit->assertOk();
        $profitLine = collect( $profit->json() )->first( fn( $row ) => (int) ( $row[ 'product_id' ] ?? 0 ) === (int) $product->id );
        $this->assertNotNull( $profitLine );
        $this->assertGreaterThan( 0, (float) $profitLine[ 'total_price' ] );

        $payments = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/reports/payment-types', [
                'startDate' => $start,
                'endDate' => $end,
            ] );
        $payments->assertOk();
        $cash = collect( $payments->json( 'summary' ) )->firstWhere( 'label', 'Cash' )
            ?? collect( $payments->json( 'summary' ) )->first( fn( $row ) => str_contains( strtolower( (string) $row[ 'label' ] ), 'cash' ) );
        $this->assertNotNull( $cash );
        $this->assertGreaterThan( 0, (float) $cash[ 'total' ] );

        $annual = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/reports/annual-report', [
                'year' => (int) now()->year,
            ] );
        $annual->assertOk();
        $month = (int) now()->month;
        $this->assertGreaterThan( 0, (float) $annual->json( $month . '.month_paid_orders' ) );

        $this->assertSame( Order::PAYMENT_PARTIALLY, $partial[ 'payment_status' ] );

        Artisan::call( 'schedule:list' );
        $this->assertStringContainsString( 'zashpos-annual-report', Artisan::output() );
    }

    public function test_product_tax_discount_refund_and_receipt_agree(): void
    {
        ns()->option->set( 'ns_pos_vat', 'products_vat' );
        ns()->option->set( 'ns_pos_tax_type', 'exclusive' );
        ns()->option->set( 'ns_pos_registers_enabled', 'yes' );
        ns()->option->set( 'ns_store_address', '12 Market Street' );
        ns()->option->set( 'ns_store_phone', '020 7946 0991' );
        ns()->option->set( 'ns_invoice_display_tax_breakdown', 'no' );

        $group = new TaxGroup;
        $group->name = 'Cart VAT ' . uniqid();
        $group->author_id = auth()->id();
        $group->save();

        $tax = new Tax;
        $tax->name = 'VAT 10';
        $tax->rate = 10;
        $tax->tax_group_id = $group->id;
        $tax->author_id = auth()->id();
        $tax->save();

        $cola = $this->stockedProduct();
        $soap = $this->stockedProduct( $cola->id );

        foreach ( [ $cola, $soap ] as $product ) {
            $product->tax_group_id = $group->id;
            $product->tax_type = 'exclusive';
            $product->save();
        }

        $register = $this->openRegister( 'Cart Agreement' );
        $customer = $this->attemptCreateCustomer();
        $order = $this->placeOrder( $customer, [
            [
                'product_id' => $cola->id,
                'quantity' => 2,
                'unit_price' => 1.50,
                'unit_quantity_id' => $cola->unit_quantities->first()->id,
                'tax_group_id' => $group->id,
                'tax_type' => 'exclusive',
                'tax_value' => 0,
                'price_net' => 0,
                'price_gross' => 0,
            ],
            [
                'product_id' => $soap->id,
                'quantity' => 1,
                'unit_price' => 3.74,
                'unit_quantity_id' => $soap->unit_quantities->first()->id,
                'tax_group_id' => $group->id,
                'tax_type' => 'exclusive',
                'tax_value' => 0,
                'price_net' => 0,
                'price_gross' => 0,
            ],
        ], [
            'discount_type' => 'percentage',
            'discount_percentage' => 5,
            'register_id' => $register->id,
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 20,
                ],
            ],
        ] );

        $this->assertEquals( 0.67, (float) $order[ 'tax_value' ] );
        $this->assertEquals( 0.34, (float) $order[ 'discount' ] );
        $this->assertEquals( 7.07, (float) $order[ 'total' ] );
        $this->assertEquals( 12.93, (float) $order[ 'change' ] );

        $receipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $order[ 'id' ] );
        $receipt->assertOk();
        $receipt->assertSee( '12 Market Street' );
        $receipt->assertSee( __( 'Product Taxes' ) );
        $receipt->assertDontSee( __( 'Unassigned Tax Group' ) );

        $colaLine = collect( $order[ 'products' ] )->firstWhere( 'product_id', $cola->id );
        $before = (float) $order[ 'total' ];
        $refunded = $this->refundOrder( $order, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $colaLine[ 'id' ],
                'quantity' => 1,
                'unit_price' => 1.50,
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Cola returned',
            ],
        ] );

        $payout = (float) $refunded[ 'data' ][ 'orderRefund' ][ 'total' ];
        $fresh = Order::find( $order[ 'id' ] );

        $this->assertEquals( 1.57, $payout );
        $this->assertEquals( round( $before, 2 ), round( (float) $fresh->total, 2 ) );
        $this->assertSame( Order::PAYMENT_PARTIALLY_REFUNDED, $fresh->payment_status );

        $drawer = RegisterHistory::where( 'register_id', $register->id )
            ->where( 'action', RegisterHistory::ACTION_REFUND )
            ->first();
        $this->assertNotNull( $drawer );
        $this->assertEquals( 1.57, (float) $drawer->value );

        $refundReceipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/refund-receipt/' . $refunded[ 'data' ][ 'orderRefund' ][ 'id' ] );
        $refundReceipt->assertOk();
        $refundReceipt->assertSee( $order[ 'code' ] );
        $refundReceipt->assertSee( $customer->first_name );
        $refundReceipt->assertSee( __( 'Unspoiled' ) );
        $refundReceipt->assertSee( '12 Market Street' );
        $cashierName = trim( auth()->user()->first_name . ' ' . auth()->user()->last_name );
        $refundReceipt->assertSee( $cashierName !== '' ? $cashierName : auth()->user()->username );
        $refundReceipt->assertSee( '020 7946 0991' );
    }

    public function test_partial_refund_receipts_match_the_remaining_tax_and_the_payout(): void
    {
        ns()->option->set( 'ns_pos_vat', 'products_vat' );
        ns()->option->set( 'ns_pos_tax_type', 'exclusive' );
        ns()->option->set( 'ns_invoice_display_tax_breakdown', 'no' );

        $group = new TaxGroup;
        $group->name = 'Receipt VAT ' . uniqid();
        $group->author_id = auth()->id();
        $group->save();

        $tax = new Tax;
        $tax->name = 'VAT 10';
        $tax->rate = 10;
        $tax->tax_group_id = $group->id;
        $tax->author_id = auth()->id();
        $tax->save();

        $cola = $this->stockedProduct();
        $soap = $this->stockedProduct( $cola->id );

        foreach ( [ $cola, $soap ] as $product ) {
            $product->tax_group_id = $group->id;
            $product->tax_type = 'exclusive';
            $product->save();
        }

        $coupon = $this->makeCoupon( 'percentage_discount', 10 );
        $customer = $this->attemptCreateCustomer();
        $line = function ( Product $product, float $price, float $quantity ) use ( $group ) {
            return [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $price,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
                'tax_group_id' => $group->id,
                'tax_type' => 'exclusive',
                'tax_value' => 0,
            ];
        };

        $order = $this->placeOrder( $customer, [
            $line( $cola, 1.50, 2 ),
            $line( $soap, 3.74, 1 ),
        ], [
            'discount_type' => 'percentage',
            'discount_percentage' => 5,
            'coupons' => [ $this->couponPayload( $coupon, 0.67 ) ],
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 20,
                ],
            ],
        ] );

        $this->assertEquals( 6.40, (float) $order[ 'total' ] );
        $this->assertEquals( 0.67, (float) $order[ 'tax_value' ] );

        $colaLine = collect( $order[ 'products' ] )->firstWhere( 'product_id', $cola->id );
        $refunded = $this->refundOrder( $order, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $colaLine[ 'id' ],
                'quantity' => 1,
                'unit_price' => 1.50,
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Cola returned',
            ],
        ] );

        $fresh = Order::with( 'products' )->find( $order[ 'id' ] );
        $this->assertEquals( 1.42, (float) $refunded[ 'data' ][ 'orderRefund' ][ 'total' ] );

        // The original sale is unchanged: total, tax and the Cola x2 line.
        $this->assertEquals( 6.40, (float) $fresh->total );
        $this->assertEquals( 0.67, (float) $fresh->tax_value );
        $this->assertEquals( 0.67, (float) $fresh->products_tax_value );
        $this->assertSame( Order::PAYMENT_PARTIALLY_REFUNDED, $fresh->payment_status );
        $freshCola = $fresh->products->firstWhere( 'id', $colaLine[ 'id' ] );
        $this->assertEquals( 2.0, (float) $freshCola->quantity );
        $this->assertEquals( 1.0, (float) $freshCola->refunded_quantity );

        $receipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $order[ 'id' ] );
        $receipt->assertOk();
        $receipt->assertSee( __( 'Product Taxes' ) );
        $receipt->assertSee( trim( (string) ns()->currency->define( 0.67 ) ) );
        $receipt->assertDontSee( __( 'Unassigned Tax Group' ) );
        $receipt->assertDontSee( '(x0)' );

        $refundReceipt = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/refund-receipt/' . $refunded[ 'data' ][ 'orderRefund' ][ 'id' ] );
        $refundReceipt->assertOk();
        $refundReceipt->assertSee( trim( (string) ns()->currency->define( 1.50 ) ) );
        $refundReceipt->assertSee( trim( (string) ns()->currency->define( 0.23 ) ) );
        $refundReceipt->assertSee( trim( (string) ns()->currency->define( 0.15 ) ) );
        $refundReceipt->assertSee( trim( (string) ns()->currency->define( 1.42 ) ) );

        // The second Cola rounds the same way as the first (no 1.42 / 1.43 drift).
        $secondCola = $this->refundOrder( $order, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $colaLine[ 'id' ],
                'quantity' => 1,
                'unit_price' => 1.50,
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Second cola returned',
            ],
        ] );
        $this->assertEquals( 1.42, (float) $secondCola[ 'data' ][ 'orderRefund' ][ 'total' ] );

        // Nothing more of the Cola line can be refunded.
        $tooMany = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders/' . $order[ 'id' ] . '/refund', [
                'payment' => [ 'identifier' => OrderPayment::PAYMENT_CASH ],
                'total' => $order[ 'total' ],
                'products' => [ [
                    'id' => $colaLine[ 'id' ],
                    'quantity' => 1,
                    'unit_price' => 1.50,
                    'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                    'description' => 'Too many',
                ] ],
            ] );
        $this->assertFalse( $tooMany->isSuccessful() );
        $this->assertStringContainsString( 'exceeds the remaining refundable quantity', (string) $tooMany->getContent() );

        // Returning the last line pays what is left, so refunds equal the sale.
        $soapLine = collect( $order[ 'products' ] )->firstWhere( 'product_id', $soap->id );
        $lastRefund = $this->refundOrder( $order, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $soapLine[ 'id' ],
                'quantity' => 1,
                'unit_price' => 3.74,
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Soap returned',
            ],
        ] );
        $this->assertEquals( 3.56, (float) $lastRefund[ 'data' ][ 'orderRefund' ][ 'total' ] );

        $done = Order::with( 'refunds' )->find( $order[ 'id' ] );
        $this->assertEquals( 6.40, (float) $done->total );
        $this->assertEquals( 6.40, round( (float) $done->refunds->sum( 'total' ), 2 ) );
        $this->assertSame( Order::PAYMENT_REFUNDED, $done->payment_status );

        $single = $this->placeOrder( $customer, [
            $line( $cola, 1.50, 1 ),
            $line( $soap, 3.74, 1 ),
        ], [
            'payments' => [
                [
                    'identifier' => OrderPayment::PAYMENT_CASH,
                    'value' => 20,
                ],
            ],
        ] );
        $singleCola = collect( $single[ 'products' ] )->firstWhere( 'product_id', $cola->id );
        $this->refundOrder( $single, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $singleCola[ 'id' ],
                'quantity' => 1,
                'unit_price' => 1.50,
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Whole cola',
            ],
        ] );

        $hidden = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $single[ 'id' ] );
        $hidden->assertOk();
        $hidden->assertDontSee( $cola->name . ' (x0)' );
        $hidden->assertDontSee( '(x0)' );
        $hidden->assertSee( $soap->name );
    }

    public function test_register_sales_include_partial_refunds_and_closing_reports_the_count(): void
    {
        ns()->option->set( 'ns_pos_registers_enabled', 'yes' );
        ns()->option->set( 'ns_store_address', 'ONLY-WHEN-SET' );

        $register = $this->openRegister( 'Sales Summary' );
        $customer = $this->attemptCreateCustomer();
        $first = $this->stockedProduct();
        $second = $this->stockedProduct( $first->id );
        $unit = fn ( Product $product ) => $product->unit_quantities->first()->id;

        $kept = $this->placeOrder( $customer, [
            [
                'product_id' => $first->id,
                'quantity' => 1,
                'unit_price' => 5,
                'unit_quantity_id' => $unit( $first ),
            ],
        ], [
            'register_id' => $register->id,
            'payments' => [
                [ 'identifier' => OrderPayment::PAYMENT_CASH, 'value' => 5 ],
            ],
        ] );

        $split = $this->placeOrder( $customer, [
            [
                'product_id' => $first->id,
                'quantity' => 1,
                'unit_price' => 2,
                'unit_quantity_id' => $unit( $first ),
            ],
            [
                'product_id' => $second->id,
                'quantity' => 1,
                'unit_price' => 4,
                'unit_quantity_id' => $unit( $second ),
            ],
        ], [
            'register_id' => $register->id,
            'payments' => [
                [ 'identifier' => OrderPayment::PAYMENT_CASH, 'value' => 6 ],
            ],
        ] );

        $refundedLine = collect( $split[ 'products' ] )->firstWhere( 'unit_price', 2 ) ?? $split[ 'products' ][0];
        $this->refundOrder( $split, OrderPayment::PAYMENT_CASH, [
            [
                'id' => $refundedLine[ 'id' ],
                'quantity' => 1,
                'unit_price' => $refundedLine[ 'unit_price' ],
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Partial',
            ],
        ] );

        $remaining = (float) Order::find( $split[ 'id' ] )->total;
        $details = app( CashRegistersService::class )->getRegisterDetails( $register->fresh() );

        $this->assertEquals( (float) $kept[ 'total' ] + $remaining, (float) $details->total_sale_amount );
        $this->assertGreaterThan( (float) $kept[ 'total' ], (float) $details->total_sale_amount );
        $this->assertGreaterThan( 0, (float) $details->total_refund_amount );

        $withAddress = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $kept[ 'id' ] );
        $withAddress->assertSee( 'ONLY-WHEN-SET' );

        ns()->option->set( 'ns_store_address', '' );
        ns()->option->set( 'ns_store_city', '' );
        $withoutAddress = $this->withSession( $this->app[ 'session' ]->all() )
            ->get( 'dashboard/orders/receipt/' . $kept[ 'id' ] );
        $withoutAddress->assertDontSee( 'ONLY-WHEN-SET' );
        $withoutAddress->assertSee( (string) ns()->option->get( 'ns_store_name' ) );

        $balance = (float) $register->fresh()->balance;
        $closed = app( CashRegistersService::class )->closeRegister( $register->fresh(), $balance, 'counted' );

        $this->assertEquals( $balance, (float) $closed[ 'data' ][ 'expected' ] );
        $this->assertEquals( $balance, (float) $closed[ 'data' ][ 'counted' ] );
        $this->assertEquals( 0.0, (float) $closed[ 'data' ][ 'difference' ] );
        $this->assertStringContainsString( '/dashboard/cash-registers/z-report/' . $register->id, $closed[ 'data' ][ 'z_report_url' ] );
    }

    /**
     * @param  array<int, array<string, mixed>> $lines
     * @param  array<string, mixed>             $extra
     * @return array<string, mixed>
     */
    private function placeOrder( Customer $customer, array $lines, array $extra = [] ): array
    {
        $response = $this->postOrder( $customer, $lines, $extra );

        $response->assertOk();
        $response->assertJsonPath( 'status', 'success' );

        return $response->json( 'data.order' );
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     * @param array<string, mixed>             $extra
     */
    private function postOrder( Customer $customer, array $lines, array $extra = [] ): TestResponse
    {
        $subtotal = collect( $lines )->sum( fn( array $line ) => (float) $line[ 'unit_price' ] * (float) $line[ 'quantity' ] );

        return $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders', array_merge( [
                'customer_id' => $customer->id,
                'type' => [ 'identifier' => 'takeaway' ],
                'discount_type' => 'flat',
                'discount_percentage' => 0,
                'discount' => 0,
                'subtotal' => $subtotal,
                'shipping' => 0,
                'addresses' => [
                    'shipping' => [
                        'first_name' => 'First',
                        'last_name' => 'Customer',
                        'country' => 'US',
                    ],
                    'billing' => [
                        'first_name' => 'First',
                        'last_name' => 'Customer',
                        'country' => 'US',
                    ],
                ],
                'products' => $lines,
            ], $extra ) );
    }

    public function test_tampered_order_tax_fields_are_validation_errors(): void
    {
        $customer = $this->attemptCreateCustomer();
        $product = $this->stockedProduct();
        $line = [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 1.50,
                'unit_quantity_id' => $product->unit_quantities->first()->id,
            ],
        ];

        $disabled = $this->postOrder( $customer, $line, [
            'tax_type' => 'disabled',
        ] );
        $disabled->assertUnprocessable();
        $disabled->assertJsonValidationErrors( [ 'tax_type' ] );

        $missingGroup = $this->postOrder( $customer, $line, [
            'tax_group_id' => 0,
        ] );
        $missingGroup->assertUnprocessable();
        $missingGroup->assertJsonValidationErrors( [ 'tax_group_id' ] );

        $both = $this->postOrder( $customer, $line, [
            'tax_type' => 'disabled',
            'tax_group_id' => 0,
        ] );
        $both->assertUnprocessable();
        $both->assertJsonValidationErrors( [ 'tax_type', 'tax_group_id' ] );
    }

    /**
     * @param  array<int, array<string, mixed>>|null $lines
     * @return array<string, mixed>
     */
    private function refundOrder( array $order, string $identifier, ?array $lines = null ): array
    {
        $products = $lines ?? collect( $order[ 'products' ] )->map( function ( array $line ) {
            return [
                'id' => $line[ 'id' ],
                'quantity' => $line[ 'quantity' ],
                'unit_price' => $line[ 'unit_price' ],
                'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                'description' => 'Returned',
            ];
        } )->values()->all();

        $response = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders/' . $order[ 'id' ] . '/refund', [
                'payment' => [
                    'identifier' => $identifier,
                ],
                'total' => $order[ 'total' ],
                'products' => $products,
            ] );

        $response->assertOk();

        return $response->json();
    }

    private function stockedProduct( ?int $exceptId = null ): Product
    {
        $query = Product::withStockEnabled()
            ->notGrouped()
            ->whereRelation( 'unit_quantities', 'quantity', '>=', 0 )
            ->with( 'unit_quantities' );

        if ( $exceptId ) {
            $query->where( 'id', '!=', $exceptId );
        }

        $product = $query->first();
        $this->assertInstanceOf( Product::class, $product );

        $product->unit_quantities->each( function ( $quantity ) {
            $quantity->quantity = 1000;
            $quantity->save();
        } );

        return $product->fresh( 'unit_quantities' );
    }

    private function makeCoupon( string $type, float $value ): Coupon
    {
        $coupon = new Coupon;
        $coupon->name = 'Money path ' . $type . ' ' . uniqid();
        $coupon->code = 'MP' . strtoupper( substr( uniqid(), -8 ) );
        $coupon->type = $type;
        $coupon->discount_value = $value;
        $coupon->author_id = auth()->id();
        $coupon->save();

        return $coupon;
    }

    /**
     * @return array<string, mixed>
     */
    private function couponPayload( Coupon $coupon, float $value ): array
    {
        return [
            'coupon_id' => $coupon->id,
            'name' => $coupon->name,
            'type' => $coupon->type,
            'discount_type' => $coupon->type,
            'discount_value' => $coupon->discount_value,
            'value' => $value,
            'code' => $coupon->code,
            'limit_usage' => 0,
            'minimum_cart_value' => 0,
            'maximum_cart_value' => 0,
        ];
    }

    private function openRegister( string $name ): Register
    {
        $response = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/crud/ns.cash-registers', [
                'name' => $name . ' ' . uniqid(),
                'general' => [
                    'status' => Register::STATUS_CLOSED,
                ],
            ] );

        $response->assertOk();

        $register = Register::query()->orderBy( 'id', 'desc' )->first();
        $this->assertInstanceOf( Register::class, $register );

        $opened = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/cash-registers/open/' . $register->id, [
                'amount' => 100,
            ] );
        $opened->assertOk();

        return $register->fresh();
    }
}
