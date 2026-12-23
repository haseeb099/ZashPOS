<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderProductRefund;
use App\Models\OrderRefund;
use App\Models\Product;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithOrderTest;

class OrderRefundTest extends TestCase
{
    use WithAuthentication, WithOrderTest;

    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_refund()
    {
        $this->attemptAuthenticate();

        $this->attemptRefundOrder(
            productQuantity: 5,
            refundQuantity: 5,
            paymentStatus: Order::PAYMENT_REFUNDED,
            message: 'The order wasn\'t marked as refunded after a refund.'
        );

        $this->attemptRefundOrder(
            productQuantity: 5,
            refundQuantity: 1,
            paymentStatus: Order::PAYMENT_PARTIALLY_REFUNDED,
            message: 'The order wasn\'t marked as partially refunded after a refund.'
        );
    }

    public function test_refund_rejects_negative_unit_price()
    {
        $this->attemptAuthenticate();

        $product = Product::notGrouped()->with( 'unit_quantities' )->firstOrFail();
        $unitQuantity = $product->unit_quantities->first();

        $response = $this->json( 'POST', 'api/orders', [
            'customer_id' => $this->attemptCreateCustomer()->id,
            'type' => [ 'identifier' => 'takeaway' ],
            'payment_status' => Order::PAYMENT_UNPAID,
            'shipping' => 0,
            'discount' => 0,
            'discount_percentage' => 0,
            'products' => [
                [
                    'product_id' => $product->id,
                    'unit_quantity_id' => $unitQuantity->id,
                    'quantity' => 1,
                    'unit_price' => $unitQuantity->sale_price,
                ],
            ],
        ] );

        $response->assertJsonPath( 'status', 'success' );

        $order = $response->json( 'data.order' );
        $orderProduct = $order[ 'products' ][ 0 ];

        $refundCount = OrderRefund::where( 'order_id', $order[ 'id' ] )->count();

        $response = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders/' . $order[ 'id' ] . '/refund', [
                'payment' => [
                    'identifier' => 'account-payment',
                ],
                'refund_shipping' => false,
                'products' => [
                    [
                        'id' => $orderProduct[ 'id' ],
                        'quantity' => 1,
                        'unit_price' => -1,
                        'condition' => OrderProductRefund::CONDITION_DAMAGED,
                    ],
                ],
            ] );

        $response->assertForbidden()->assertJsonPath( 'status', 'error' );
        $this->assertSame(
            $refundCount,
            OrderRefund::where( 'order_id', $order[ 'id' ] )->count(),
            'A refund was persisted even though the unit price was negative.'
        );
    }

    public function test_legacy_partially_refunded_order_refunds_remaining_units_with_exact_payout_and_change(): void
    {
        $this->attemptAuthenticate();

        $customer = $this->attemptCreateCustomer();
        $product = Product::notGrouped()->with( 'unit_quantities' )->firstOrFail();
        $unitQuantity = $product->unit_quantities->firstOrFail();
        $unitPrice = 10.0;
        $orderGross = 30.0;

        $createResponse = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders', [
                'customer_id' => $customer->id,
                'type' => [ 'identifier' => 'takeaway' ],
                'shipping' => 0,
                'discount' => 0,
                'discount_percentage' => 0,
                'products' => [
                    [
                        'product_id' => $product->id,
                        'unit_quantity_id' => $unitQuantity->id,
                        'quantity' => 3,
                        'unit_price' => $unitPrice,
                    ],
                ],
                'payments' => [
                    [
                        'identifier' => 'cash-payment',
                        'value' => $orderGross,
                    ],
                ],
            ] );

        $createResponse->assertOk()->assertJsonPath( 'status', 'success' );
        $orderId = (int) $createResponse->json( 'data.order.id' );
        $orderModel = Order::with( 'products' )->findOrFail( $orderId );
        $orderProduct = $orderModel->products->firstOrFail();

        // Simulate a pre-PR-41 partial refund of 1 unit (£10):
        // line quantity was reduced from 3 -> 2, order total from 30 -> 20, refunded_quantity = 0.
        $orderProduct->quantity = 2;
        $orderProduct->refunded_quantity = 0;
        $orderProduct->total_price = 20.0;
        $orderProduct->total_price_gross = 20.0;
        $orderProduct->total_price_net = 20.0;
        $orderProduct->tax_value = 0.0;
        $orderProduct->save();

        $orderModel->subtotal = 20.0;
        $orderModel->total = 20.0;
        $orderModel->tax_value = 0.0;
        $orderModel->tendered = 30.0;
        $orderModel->change = 0.0;
        $orderModel->payment_status = Order::PAYMENT_PARTIALLY_REFUNDED;
        $orderModel->save();

        $legacyRefund = new OrderRefund;
        $legacyRefund->order_id = $orderModel->id;
        $legacyRefund->author_id = $orderModel->author_id;
        $legacyRefund->payment_method = 'cash-payment';
        $legacyRefund->shipping = 0;
        $legacyRefund->tax_value = 0;
        $legacyRefund->total = 10.0;
        $legacyRefund->save();

        $legacyProductRefund = new OrderProductRefund;
        $legacyProductRefund->order_id = $orderModel->id;
        $legacyProductRefund->order_refund_id = $legacyRefund->id;
        $legacyProductRefund->order_product_id = $orderProduct->id;
        $legacyProductRefund->product_id = $orderProduct->product_id;
        $legacyProductRefund->unit_id = $orderProduct->unit_id;
        $legacyProductRefund->condition = OrderProductRefund::CONDITION_UNSPOILED;
        $legacyProductRefund->quantity = 1;
        $legacyProductRefund->unit_price = 10.0;
        $legacyProductRefund->tax_value = 0;
        $legacyProductRefund->total_price = 10.0;
        $legacyProductRefund->author_id = $orderModel->author_id;
        $legacyProductRefund->description = 'Pre-PR-41 historical refund';
        $legacyProductRefund->save();

        // Second refund (post-upgrade): 1 unit -> must pay 10.00 (not 0.00) and keep change = 0.00.
        $secondRefundResponse = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders/' . $orderModel->id . '/refund', [
                'payment' => [ 'identifier' => 'cash-payment' ],
                'refund_shipping' => false,
                'products' => [
                    [
                        'id' => $orderProduct->id,
                        'quantity' => 1,
                        'unit_price' => 10.0,
                        'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                    ],
                ],
            ] );

        $secondRefundResponse->assertOk()->assertJsonPath( 'status', 'success' );
        $this->assertEqualsWithDelta( 10.0, (float) $secondRefundResponse->json( 'data.orderRefund.total' ), 0.01 );

        $orderAfterSecond = Order::findOrFail( $orderModel->id );
        $this->assertSame( Order::PAYMENT_PARTIALLY_REFUNDED, $orderAfterSecond->payment_status );
        $this->assertEqualsWithDelta( 0.0, (float) $orderAfterSecond->change, 0.01 );

        // Third refund (post-upgrade): final 1 unit -> must pay 10.00, mark order refunded, and reject any further refund.
        $thirdRefundResponse = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'POST', 'api/orders/' . $orderModel->id . '/refund', [
                'payment' => [ 'identifier' => 'cash-payment' ],
                'refund_shipping' => false,
                'products' => [
                    [
                        'id' => $orderProduct->id,
                        'quantity' => 1,
                        'unit_price' => 10.0,
                        'condition' => OrderProductRefund::CONDITION_UNSPOILED,
                    ],
                ],
            ] );

        $thirdRefundResponse->assertOk()->assertJsonPath( 'status', 'success' );
        $this->assertEqualsWithDelta( 10.0, (float) $thirdRefundResponse->json( 'data.orderRefund.total' ), 0.01 );

        $orderAfterThird = Order::findOrFail( $orderModel->id );
        $this->assertSame( Order::PAYMENT_REFUNDED, $orderAfterThird->payment_status );
        $this->assertEqualsWithDelta( 0.0, (float) $orderAfterThird->change, 0.01 );
        $this->assertEqualsWithDelta( 30.0, (float) OrderRefund::where( 'order_id', $orderModel->id )->sum( 'total' ), 0.01 );
    }
}
