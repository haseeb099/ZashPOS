<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderRefund;
use App\Services\CustomerService;
use App\Traits\NsSerialize;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class UncountDeletedOrderForCustomerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, NsSerialize, Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct( public object $order )
    {
        $this->prepareSerialization();
    }

    /**
     * Execute the job.
     */
    public function handle( CustomerService $customerService ): void
    {
        $customerId = $this->order->customer_id ?? null;

        if ( empty( $customerId ) ) {
            return;
        }

        $customer = Customer::find( $customerId );

        if ( ! $customer instanceof Customer ) {
            return;
        }

        $paymentStatus = $this->order->payment_status ?? null;

        if ( $paymentStatus === Order::PAYMENT_PAID ) {
            $customerService->decreasePurchases(
                customer: $customer,
                value: (float) ( $this->order->total ?? 0 )
            );
        } elseif ( $paymentStatus === Order::PAYMENT_PARTIALLY_REFUNDED ) {
            $refundedTotal = isset( $this->order->id )
                ? (float) OrderRefund::where( 'order_id', $this->order->id )->sum( 'total' )
                : 0.0;
            $remainingPurchases = max(
                0.0,
                ns()->currency->define( $this->order->total ?? 0 )->subtractBy( $refundedTotal )->toFloat()
            );

            if ( $remainingPurchases > 0 ) {
                $customerService->decreasePurchases(
                    customer: $customer,
                    value: $remainingPurchases
                );
            }
        }

        $customerService->updateCustomerOwedAmount( $customer );
    }
}
