<?php

namespace App\Listeners;

use App\Events\OrderAfterPaymentStatusChangedEvent;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderRefund;
use App\Services\AccountingJournalService;
use App\Services\CashRegistersService;
use App\Services\CustomerService;
use App\Services\OrdersService;

class OrderAfterPaymentStatusChangedEventListener
{
    public function __construct(
        public OrdersService $ordersService,
        public CashRegistersService $cashRegistersService,
        private AccountingJournalService $accountingJournalService,
        private CustomerService $customerService,
    ) {}

    public function handle( OrderAfterPaymentStatusChangedEvent $event ): void
    {
        if (
            in_array( $event->previous, [ null, Order::PAYMENT_HOLD, Order::PAYMENT_UNPAID ], true )
            && in_array( $event->new, [ Order::PAYMENT_PAID, Order::PAYMENT_PARTIALLY, Order::PAYMENT_UNPAID ], true )
        ) {
            $this->ordersService->saveOrderProductHistory( $event->order );
        }

        if ( $event->previous !== Order::PAYMENT_VOID && $event->new === Order::PAYMENT_VOID ) {
            $this->accountingJournalService->postOrderVoid( $event->order );
            $this->ordersService->returnVoidProducts( $event->order );
            $this->reverseCustomerStatsOnVoid( $event->order, $event->previous );
        }
    }

    private function reverseCustomerStatsOnVoid( Order $order, ?string $previousStatus ): void
    {
        $customer = Customer::find( $order->customer_id );

        if ( ! $customer instanceof Customer ) {
            return;
        }

        if ( $previousStatus === Order::PAYMENT_PAID ) {
            $this->customerService->decreasePurchases(
                customer: $customer,
                value: (float) $order->total
            );
        } elseif ( $previousStatus === Order::PAYMENT_PARTIALLY_REFUNDED ) {
            $refundedTotal = (float) OrderRefund::where( 'order_id', $order->id )->sum( 'total' );
            $remainingPurchases = max(
                0.0,
                ns()->currency->define( $order->total )->subtractBy( $refundedTotal )->toFloat()
            );

            if ( $remainingPurchases > 0 ) {
                $this->customerService->decreasePurchases(
                    customer: $customer,
                    value: $remainingPurchases
                );
            }
        }

        $this->customerService->updateCustomerOwedAmount( $customer );
    }
}
