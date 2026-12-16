<?php

namespace App\Services;

use App\Events\CashRegisterHistoryAfterAllDeletedEvent;
use App\Exceptions\NotAllowedException;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderRefund;
use App\Models\PaymentType;
use App\Models\Register;
use App\Models\RegisterHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashRegistersService
{
    public function openRegister( Register $register, $amount, $description )
    {
        if ( $register->status !== Register::STATUS_CLOSED ) {
            throw new NotAllowedException(
                sprintf(
                    __( 'Unable to open "%s", as it\'s not closed.' ),
                    $register->name
                )
            );
        }

        $register->status = Register::STATUS_OPENED;
        $register->used_by = Auth::id();
        $register->save();

        $registerHistory = new RegisterHistory;
        $registerHistory->register_id = $register->id;
        $registerHistory->action = RegisterHistory::ACTION_OPENING;
        $registerHistory->author_id = Auth::id();
        $registerHistory->description = $description;
        $registerHistory->balance_before = $register->balance;
        $registerHistory->value = $amount;
        $registerHistory->balance_after = ns()->currency->define( $register->balance )->additionateBy( $amount )->toFloat();
        $registerHistory->save();

        return [
            'status' => 'success',
            'message' => __( 'The register has been successfully opened' ),
            'data' => [
                'register' => $register,
                'history' => $registerHistory,
            ],
        ];
    }

    public function closeRegister( Register $register, $amount, $description )
    {
        $this->ensureRegisterOwner( $register );

        if ( $register->status !== Register::STATUS_OPENED ) {
            throw new NotAllowedException(
                sprintf(
                    __( 'Unable to open "%s" *, as it\'s not opened.' ),
                    $register->name
                )
            );
        }

        if ( ns()->currency->getRaw( $register->balance ) === ns()->currency->getRaw( $amount ) ) {
            $diffType = 'unchanged';
        } else {
            $diffType = ns()->currency->getRaw( $register->balance ) < ns()->currency->getRaw( $amount ) ? 'positive' : 'negative';
        }

        $registerHistory = new RegisterHistory;
        $registerHistory->register_id = $register->id;
        $registerHistory->action = RegisterHistory::ACTION_CLOSING;
        $registerHistory->transaction_type = $diffType;
        $registerHistory->balance_after = ns()->currency->define( $register->balance )->subtractBy( $amount )->toFloat();
        $registerHistory->value = ns()->currency->define( $amount )->toFloat();
        $registerHistory->balance_before = $register->balance;
        $registerHistory->author_id = Auth::id();
        $registerHistory->description = $description;
        $registerHistory->save();

        $expected = ns()->currency->define( $register->balance )->toFloat();
        $counted = ns()->currency->define( $amount )->toFloat();
        $difference = ns()->currency->define( $counted )->subtractBy( $expected )->toFloat();

        $register->status = Register::STATUS_CLOSED;
        $register->used_by = null;
        $register->balance = 0;
        $register->save();

        return [
            'status' => 'success',
            'message' => __( 'The register has been successfully closed' ),
            'data' => [
                'register' => $register,
                'history' => $registerHistory,
                'expected' => $expected,
                'counted' => $counted,
                'difference' => $difference,
                'z_report_url' => ns()->url( '/dashboard/cash-registers/z-report/' . $register->id ),
            ],
        ];
    }

    public function cashIng( Register $register, float $amount, ?string $description ): array
    {
        $this->ensureRegisterOwner( $register );

        if ( $register->status !== Register::STATUS_OPENED ) {
            throw new NotAllowedException(
                sprintf(
                    __( 'Unable to cashing on "%s" *, as it\'s not opened.' ),
                    $register->name
                )
            );
        }

        if ( $amount <= 0 ) {
            throw new NotAllowedException( __( 'The provided amount is not allowed. The amount should be greater than "0". ' ) );
        }

        $registerHistory = new RegisterHistory;
        $registerHistory->register_id = $register->id;
        $registerHistory->action = RegisterHistory::ACTION_CASHING;
        $registerHistory->author_id = Auth::id();
        $registerHistory->description = $description;
        $registerHistory->balance_before = $register->balance;
        $registerHistory->value = ns()->currency->define( $amount )->toFloat();
        $registerHistory->balance_after = ns()->currency->define( $register->balance )->additionateBy( $amount )->toFloat();
        $registerHistory->save();

        return [
            'status' => 'success',
            'message' => __( 'The cash has successfully been stored' ),
            'data' => [
                'register' => $register,
                'history' => $registerHistory,
            ],
        ];
    }

    public function saveOrderPayment( OrderPayment $orderPayment )
    {
        $register = Register::find( $orderPayment->order->register_id );

        if ( ! $register instanceof Register ) {
            return [
                'status' => 'info',
                'message' => __( 'We can\'t attach a payment to a register as it\'s reference is not provided.' ),
            ];
        }

        $cashRegisterHistory = RegisterHistory::where( 'payment_id', $orderPayment->id )->first();

        /**
         * if the cash register history doesn't exists
         * then we'll create it for the payment.
         */
        if ( ! $cashRegisterHistory instanceof RegisterHistory ) {
            $isCash = $this->isCashPaymentIdentifier( $orderPayment->identifier );
            $amount = ns()->currency->define( $orderPayment->value )->rounded();
            $cashRegisterHistory = new RegisterHistory;
            $cashRegisterHistory->register_id = $orderPayment->order->register_id;
            $cashRegisterHistory->payment_id = $orderPayment->id;
            $cashRegisterHistory->payment_type_id = $orderPayment->type->id;
            $cashRegisterHistory->order_id = $orderPayment->order_id;
            $cashRegisterHistory->action = RegisterHistory::ACTION_ORDER_PAYMENT;
            $cashRegisterHistory->author_id = $orderPayment->order->author_id;
            $cashRegisterHistory->description = $orderPayment->payment_label;
            $cashRegisterHistory->balance_before = ns()->currency->define( $register->balance )->rounded();
            $cashRegisterHistory->value = $amount;
            $cashRegisterHistory->balance_after = $isCash
                ? ns()->currency->define( $register->balance )->additionateBy( $amount )->rounded()
                : ns()->currency->define( $register->balance )->rounded();
            $cashRegisterHistory->save();

            return [
                'status' => 'success',
                'message' => __( 'The cash register history has been successfully updated' ),
                'data' => [
                    'register' => $register,
                    'history' => $cashRegisterHistory,
                ],
            ];
        }

        return [
            'status' => 'success',
            'message' => __( 'The cash register history has already been recorded' ),
            'data' => [
                'register' => $register,
                'history' => $cashRegisterHistory,
            ],
        ];
    }

    public function deleteRegisterHistoryUsingOrder( $order )
    {
        $deletedRecord = RegisterHistory::where( 'order_id', $order->id )->delete();

        /**
         * The order that is being deleted might have not been created
         * within a cash register. Therefore, there is no need to dispatch CashRegisterHistoryAfterAllDeletedEvent as
         * the delete transaction failed above.
         */
        if ( $deletedRecord ) {
            CashRegisterHistoryAfterAllDeletedEvent::dispatch( Register::find( $order->register_id ) );
        }

        return [
            'status' => 'success',
            'message' => __( 'The register history has been successfully deleted' ),
            'data' => [
                'order' => $order,
            ],
        ];
    }

    public function cashOut( Register $register, float $amount, ?string $description ): array
    {
        $this->ensureRegisterOwner( $register );

        if ( $register->status !== Register::STATUS_OPENED ) {
            throw new NotAllowedException(
                sprintf(
                    __( 'Unable to cashout on "%s", as it\'s not opened.' ),
                    $register->name
                )
            );
        }

        if ( $register->balance - $amount < 0 ) {
            throw new NotAllowedException(
                sprintf(
                    __( 'Not enough fund to cash out.' ),
                    $register->name
                )
            );
        }

        if ( $amount <= 0 ) {
            throw new NotAllowedException( __( 'The provided amount is not allowed. The amount should be greater than "0". ' ) );
        }

        $registerHistory = new RegisterHistory;
        $registerHistory->register_id = $register->id;
        $registerHistory->action = RegisterHistory::ACTION_CASHOUT;
        $registerHistory->author_id = Auth::id();
        $registerHistory->description = $description;
        $registerHistory->balance_before = ns()->currency->define( $register->balance )->toFloat();
        $registerHistory->value = ns()->currency->define( $amount )->toFloat();
        $registerHistory->balance_after = ns()->currency->define( $register->balance )->subtractBy( $amount )->toFloat();
        $registerHistory->save();

        return [
            'status' => 'success',
            'message' => __( 'The cash has successfully been disbursed.' ),
            'data' => [
                'register' => $register,
                'history' => $registerHistory,
            ],
        ];
    }

    private function ensureRegisterOwner( Register $register ): void
    {
        if ( Auth::id() === null || $register->used_by === null || (string) $register->used_by !== (string) Auth::id() ) {
            throw new NotAllowedException( __( 'Only the cashier who opened this register can perform this action.' ) );
        }
    }

    /**
     * Will update the cash register balance using the
     * register history model.
     */
    public function updateRegisterBalance( RegisterHistory $registerHistory )
    {
        $register = Register::find( $registerHistory->register_id );

        if ( ! $register instanceof Register || $register->status !== Register::STATUS_OPENED ) {
            return;
        }

        if ( ! $this->movesDrawer( $registerHistory ) ) {
            return;
        }

        if ( in_array( $registerHistory->action, RegisterHistory::IN_ACTIONS ) ) {
            $register->balance += $registerHistory->value;
        } elseif ( in_array( $registerHistory->action, RegisterHistory::OUT_ACTIONS ) ) {
            $register->balance -= $registerHistory->value;
        }

        $register->save();
    }

    /**
     * Only cash payments, cash change and cash refunds move the drawer.
     * Card and bank rows stay on the history for the audit trail.
     */
    private function movesDrawer( RegisterHistory $history ): bool
    {
        if ( $history->action !== RegisterHistory::ACTION_ORDER_PAYMENT ) {
            return true;
        }

        $cashTypeId = PaymentType::query()->where( 'identifier', OrderPayment::PAYMENT_CASH )->value( 'id' );

        return $cashTypeId && (int) $history->payment_type_id === (int) $cashTypeId;
    }

    private function isCashPaymentIdentifier( ?string $identifier ): bool
    {
        return $identifier === OrderPayment::PAYMENT_CASH;
    }

    /**
     * This will refresh the cash register
     * using all the in actions and out actions
     * that has been created after the last opening action.
     */
    public function refreshCashRegister( Register $cashRegister )
    {
        /**
         * if the cash register is closed then we'll
         * skip the process.
         */
        if ( $cashRegister->status === Register::STATUS_CLOSED ) {
            return [
                'status' => 'failed',
                'message' => __( 'Unable to refresh a cash register if it\'s not opened.' ),
            ];
        }

        /**
         * We need to pull the last opening action
         * as it's using the creation date we'll pull total in and out actions
         */
        $lastOpeningAction = RegisterHistory::where( 'register_id', $cashRegister->id )
            ->where( 'action', RegisterHistory::ACTION_OPENING )
            ->orderBy( 'id', 'desc' )
            ->first();

        $sessionHistories = RegisterHistory::where( 'created_at', '>=', $lastOpeningAction->created_at )
            ->where( 'register_id', $cashRegister->id )
            ->get()
            ->filter( fn( RegisterHistory $history ) => $this->movesDrawer( $history ) );

        $totalInActions = $sessionHistories->whereIn( 'action', RegisterHistory::IN_ACTIONS )->sum( 'value' );
        $totalOutActions = $sessionHistories->whereIn( 'action', RegisterHistory::OUT_ACTIONS )->sum( 'value' );

        $cashRegister->balance = ns()->currency->define( $totalInActions )->subtractBy( $totalOutActions )->toFloat();

        $cashRegister->save();

        return [
            'status' => 'success',
            'message' => __( 'The register has been successfully refreshed.' ),
        ];
    }

    /**
     * @todo For now we'll change the order change as cash
     * we'll late add support for two more change methods
     *
     * @return void
     */
    public function saveOrderChange( Order $order )
    {
        // Change is the cash handed back at checkout. Refunds and a closed drawer must not create one.
        if ( $order->payment_status == Order::PAYMENT_PAID && $order->change > 0 && ! $order->refunds()->exists() ) {
            $register = Register::find( $order->register_id );

            if ( $register instanceof Register && $register->status === Register::STATUS_OPENED ) {
                $registerHistory = RegisterHistory::where( 'order_id', $order->id )
                    ->where( 'action', RegisterHistory::ACTION_ORDER_CHANGE )
                    ->firstOrNew();

                $registerHistory->payment_type_id = ns()->option->get( 'ns_pos_registers_default_change_payment_type' );
                $registerHistory->register_id = $register->id;
                $registerHistory->order_id = $order->id;
                $registerHistory->action = RegisterHistory::ACTION_ORDER_CHANGE;
                $registerHistory->author_id = $order->author_id;
                $registerHistory->description = __( 'Change on cash' );
                $registerHistory->balance_before = $register->balance;
                $registerHistory->value = ns()->currency->define( $order->change )->toFloat();
                $registerHistory->balance_after = ns()->currency->define( $register->balance )->subtractBy( $order->change )->toFloat();
                $registerHistory->save();
            }
        }
    }

    /**
     * returns human readable labels
     * for all register actions.
     *
     * @todo we should add a custom action label besed
     * on the order payment type.
     */
    public function getActionLabel( string $label, ?string $paymentTypeLabel = null ): string
    {
        switch ( $label ) {
            case RegisterHistory::ACTION_CASHING:
                return __( 'Cash In' );
                break;
            case RegisterHistory::ACTION_CASHOUT:
                return __( 'Cash Out' );
                break;
            case RegisterHistory::ACTION_ORDER_CHANGE:
                return __( 'Change On Cash' );
                break;
            case RegisterHistory::ACTION_ACCOUNT_CHANGE:
                return __( 'Change On Customer Account' );
                break;
            case RegisterHistory::ACTION_CLOSING:
                return __( 'Closing' );
                break;
            case RegisterHistory::ACTION_OPENING:
                return __( 'Opening' );
                break;
            case RegisterHistory::ACTION_REFUND:
                return $paymentTypeLabel
                    ? sprintf( __( 'Refund — %s' ), $paymentTypeLabel )
                    : __( 'Refund' );
                break;
            case RegisterHistory::ACTION_ORDER_PAYMENT:
                return $paymentTypeLabel ?: __( 'Cash Payment' );
                break;
            default:
                return $label;
                break;
        }
    }

    /**
     * Cash refunds leave an open drawer. A closed register is never written to.
     * If the sale's register is closed, the cashier's currently open register is used.
     * With no open register the refund still completes and is not posted to a drawer,
     * so a back-office refund does not invent a shortage on a closed session.
     */
    public function saveCashRefund( Order $order, OrderRefund $refund ): void
    {
        if ( $refund->payment_method !== OrderPayment::PAYMENT_CASH || (float) $refund->total <= 0 ) {
            return;
        }

        if ( ns()->option->get( 'ns_pos_registers_enabled', 'no' ) !== 'yes' ) {
            return;
        }

        $register = Register::find( $order->register_id );

        if ( ! $register instanceof Register || $register->status !== Register::STATUS_OPENED ) {
            $register = Register::opened()->usedBy( Auth::id() )->first();
        }

        if ( ! $register instanceof Register || $register->status !== Register::STATUS_OPENED ) {
            return;
        }

        $alreadyRecorded = RegisterHistory::where( 'order_id', $order->id )
            ->where( 'action', RegisterHistory::ACTION_REFUND )
            ->where( 'description', 'refund:' . $refund->id )
            ->exists();

        if ( $alreadyRecorded ) {
            return;
        }

        $amount = ns()->currency->define( $refund->total )->rounded();
        $history = new RegisterHistory;
        $history->register_id = $register->id;
        $history->order_id = $order->id;
        $history->action = RegisterHistory::ACTION_REFUND;
        $history->author_id = Auth::id() ?: $order->author_id;
        $history->payment_type_id = PaymentType::query()->where( 'identifier', OrderPayment::PAYMENT_CASH )->value( 'id' ) ?? 0;
        $history->description = 'refund:' . $refund->id;
        $history->balance_before = ns()->currency->define( $register->balance )->rounded();
        $history->value = $amount;
        $history->balance_after = ns()->currency->define( $register->balance )->subtractBy( $amount )->rounded();
        $history->save();
    }

    /**
     * Returns the register status for human
     */
    public function getRegisterStatusLabel( string $label ): string
    {
        switch ( $label ) {
            case Register::STATUS_CLOSED:
                return __( 'Closed' );
                break;
            case Register::STATUS_DISABLED:
                return __( 'Disabled' );
                break;
            case Register::STATUS_INUSE:
                return __( 'In Use' );
                break;
            case Register::STATUS_OPENED:
                return __( 'Opened' );
                break;
            default:
                return $label;
                break;
        }
    }

    /**
     * Update the register with various details.
     */
    public function getRegisterDetails( Register $register ): Register
    {
        $register->status_label = $this->getRegisterStatusLabel( $register->status );
        $register->opening_balance = 0;
        $register->total_sale_amount = 0;
        $register->total_refund_amount = 0;

        if ( $register->status === Register::STATUS_OPENED ) {
            $history = $register->history()
                ->where( 'action', RegisterHistory::ACTION_OPENING )
                ->orderBy( 'id', 'desc' )->first();

            $register->opening_balance = $history->value;

            $sessionOrders = Order::query()
                ->reportable()
                ->where( 'register_id', $register->id )
                ->where( 'created_at', '>=', $history->created_at );

            /**
             * Sales is the sold total of paid, partial, and refunded orders.
             * A refund does not reduce an order total; it is listed in Refunds.
             */
            $register->total_sale_amount = (float) ( clone $sessionOrders )->sum( 'total' );
            $register->total_refund_amount = (float) OrderRefund::query()
                ->whereIn( 'order_id', ( clone $sessionOrders )->select( 'id' ) )
                ->sum( 'total' );
        }

        return $register;
    }

    private function diffInTime( $start, $end )
    {
        $startTime = Carbon::parse( $start );
        $endTime = Carbon::parse( $end );

        // Calculate the difference in total minutes
        $totalMinutes = $endTime->diffInMinutes( $startTime );

        // Calculate hours and minutes
        $hours = intdiv( $totalMinutes, 60 );
        $minutes = $totalMinutes % 60;

        // Format the result
        $formattedTime = sprintf( '%d:%02d', $hours, $minutes );

        return $formattedTime;
    }

    public function getZReport( Register $register )
    {
        $opening = RegisterHistory::where( 'register_id', $register->id )
            ->where( 'action', RegisterHistory::ACTION_OPENING )
            ->orderBy( 'id', 'desc' )
            ->first();

        if ( ! $opening instanceof RegisterHistory ) {
            $user = Auth::user();

            return (object) [
                'register' => $register,
                'opening' => null,
                'closing' => null,
                'user' => $user,
                'openedOn' => __( 'Never opened' ),
                'closedOn' => __( 'No session' ),
                'sessionDuration' => '0:00',
                'openingBalance' => ns()->currency->define( 0 ),
                'closingBalance' => ns()->currency->define( 0 ),
                'difference' => 0,
                'totalGrossSales' => ns()->currency->define( 0 ),
                'totalDiscounts' => ns()->currency->define( 0 ),
                'totalShippings' => ns()->currency->define( 0 ),
                'totalTaxes' => ns()->currency->define( 0 ),
                'totalSales' => ns()->currency->define( 0 ),
                'categories' => [],
                'cashier' => __( 'N/A' ),
                'histories' => collect(),
                'orders' => collect(),
                'payments' => collect(),
                'cashOnHand' => 0,
                'products' => [],
                'emptySession' => true,
            ];
        }

        $closing = RegisterHistory::where( 'register_id', $register->id )
            ->where( 'action', RegisterHistory::ACTION_CLOSING )
            ->where( 'id', '>', $opening->id )
            ->orderBy( 'id', 'desc' )
            ->first();

        $histories = RegisterHistory::where( 'register_id', $register->id )
            ->where( 'created_at', '>=', $opening->created_at )
            ->orderBy( 'id', 'desc' )
            ->get();

        $sessionEnds = $closing?->created_at ?? now()->toDateTimeString();

        $orders = Order::reportable()
            ->with( 'products' )
            ->where( 'register_id', $register->id )
            ->whereBetween( 'created_at', [ $opening->created_at, $sessionEnds ] )
            ->get();

        $paymentsTable = ( new OrderPayment )->getTable();
        $typesTable = ( new PaymentType )->getTable();
        $prefixedPayments = DB::getTablePrefix() . $paymentsTable;

        $payments = OrderPayment::query()
            ->whereIn( $paymentsTable . '.order_id', $orders->pluck( 'id' ) )
            ->join( $typesTable, $typesTable . '.identifier', '=', $paymentsTable . '.identifier' )
            ->select(
                $typesTable . '.identifier as payment_identifier',
                DB::raw( 'SUM(' . $prefixedPayments . '.value) as total_amount' ),
                $typesTable . '.label'
            )
            ->groupBy( $typesTable . '.identifier', $typesTable . '.label' )
            ->get();

        $totalCashPayment = OrderPayment::whereIn( 'order_id', $orders->pluck( 'id' ) )
            ->where( 'identifier', OrderPayment::PAYMENT_CASH )
            ->sum( 'value' );

        $totalCashRefunds = RegisterHistory::where( 'register_id', $register->id )
            ->where( 'action', RegisterHistory::ACTION_REFUND )
            ->where( 'created_at', '>=', $opening->created_at )
            ->where( 'created_at', '<=', $sessionEnds )
            ->sum( 'value' );

        $totalChange = $orders->sum( fn( $order ) => max( 0, (float) $order->change ) );
        $cashOnHand = ns()->currency->define( $opening->value )
            ->additionateBy( $totalCashPayment )
            ->subtractBy( $totalChange )
            ->subtractBy( $totalCashRefunds )
            ->toFloat();

        $openedOn = ns()->date->getFormatted( $opening->created_at );
        $closedOn = $closing ? ns()->date->getFormatted( $closing->created_at ) : __( 'Session Ongoing' );

        $openingBalance = ns()->currency->define( $opening->value );
        $closingBalance = ns()->currency->define( $closing?->value ?? 0 );

        $rawTotalSales = $orders->sum( 'total' );
        $rawTotalShippings = $orders->sum( 'shipping' );
        $rawTotalDiscounts = $orders->sum( 'discount' );
        $rawTotalGrossSales = $orders->sum( 'subtotal' );
        $rawTotalTaxes = $orders->sum( 'tax_value' );

        $totalDiscounts = ns()->currency->define( $rawTotalDiscounts );
        $totalSales = ns()->currency->define( $rawTotalSales );
        $totalGrossSales = ns()->currency->define( $rawTotalGrossSales );
        $totalShippings = ns()->currency->define( $rawTotalShippings );
        $totalTaxes = ns()->currency->define( $rawTotalTaxes );

        /**
         * Orders keep their sold total after a refund, so refunds are listed
         * on their own and the net figure is sales minus refunds.
         */
        $rawTotalRefunds = (float) OrderRefund::query()
            ->whereIn( 'order_id', $orders->pluck( 'id' ) )
            ->sum( 'total' );
        $totalRefunds = ns()->currency->define( $rawTotalRefunds );
        $netSales = ns()->currency->define( $rawTotalSales )->subtractBy( $rawTotalRefunds );

        $sessionDuration = $this->diffInTime(
            $closing?->created_at ?? now()->toDateTimeString(),
            $opening->created_at,
        );

        $difference = ns()->currency->define( $closing?->value ?? 0 )
            ->subtractBy(
                ns()->currency
                    ->define( $opening->value )
                    ->additionateBy( $rawTotalSales )
                    ->additionateBy( $rawTotalShippings )
                    ->subtractBy( $rawTotalDiscounts )
                    ->toFloat()
            )
            ->toFloat();

        $categories = [];
        $products = [];

        $orders->each( function ( $order ) use ( &$categories, &$products ) {
            return $order->products->each( function ( $item ) use ( &$categories, &$products ) {
                $categoryId = $item->product->category->id;

                if ( ! isset( $categories[ $categoryId ] ) ) {
                    $categories[ $categoryId ] = [
                        'name' => $item->product->category->name,
                        'quantity' => 0,
                        'total_price' => 0,
                    ];
                }

                $categories[ $categoryId ][ 'quantity' ] += $item->quantity;
                $categories[ $categoryId ][ 'total_price' ] += (float) $item->total_price;

                $productId = $item->product->id;

                if ( ! isset( $products[$productId] ) ) {
                    $products[$productId] = [
                        'name' => $item->product->name,
                        'total_price' => 0,
                        'quantity' => 0,
                        'tax_value' => 0,
                        'discount' => 0,
                    ];
                }

                $products[$productId]['total_price'] += $item->total_price;
                $products[$productId]['quantity'] += $item->quantity;
                $products[$productId]['tax_value'] += $item->tax_value;
                $products[$productId]['discount'] += $item->discount;
            } );
        } );

        $user = User::find( $opening->author_id );
        $cashier = $user->first_name . ' ' . $user->last_name . '(' . $user->username . ')';
        $emptySession = false;

        return (object) compact(
            'register',
            'opening',
            'closing',
            'openedOn',
            'closedOn',
            'histories',
            'orders',
            'openingBalance',
            'closingBalance',
            'difference',
            'totalGrossSales',
            'totalDiscounts',
            'totalShippings',
            'totalTaxes',
            'totalSales',
            'totalRefunds',
            'netSales',
            'categories',
            'cashier',
            'sessionDuration',
            'payments',
            'cashOnHand',
            'products',
            'user',
            'emptySession'
        );
    }
}
