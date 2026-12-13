<?php

namespace Tests\Feature;

use App\Crud\OrderCrud;
use App\Models\Order;
use App\Services\CrudEntry;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;

class OrderListRefundActionTest extends TestCase
{
    use WithAuthentication;

    public function test_paid_orders_list_a_refund_action_and_a_code_link(): void
    {
        $this->attemptAuthenticate();

        $crud = new OrderCrud;
        $entry = new CrudEntry( [
            'id' => 1,
            'code' => '261213-001',
            'payment_status' => Order::PAYMENT_PAID,
        ] );
        $entry->__raw = (object) [
            'code' => '261213-001',
            'payment_status' => Order::PAYMENT_PAID,
        ];

        $crud->setActions( $entry );
        $row = $entry->toArray();

        $this->assertSame( '261213-001', $row['code']['label'] );
        $this->assertSame( 'link', $row['code']['type'] );
        $this->assertArrayHasKey( 'ns.order-refund', $row['$actions'] );
        $this->assertSame( 'POPUP', $row['$actions']['ns.order-refund']['type'] );
    }

    public function test_hold_orders_do_not_list_a_refund_action(): void
    {
        $this->attemptAuthenticate();

        $crud = new OrderCrud;
        $entry = new CrudEntry( [
            'id' => 2,
            'code' => '261213-002',
            'payment_status' => Order::PAYMENT_HOLD,
        ] );
        $entry->__raw = (object) [
            'code' => '261213-002',
            'payment_status' => Order::PAYMENT_HOLD,
        ];

        $crud->setActions( $entry );
        $row = $entry->toArray();

        $this->assertArrayNotHasKey( 'ns.order-refund', $row['$actions'] ?? [] );
    }
}
