<?php

namespace Tests\Feature;

use App\Models\OrderPayment;
use App\Models\User;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithOrderTest;

class CreateOrderOnRegister extends TestCase
{
    use WithAuthentication, WithOrderTest;

    /**
     * Opening, closing, and paying on a register must use the cashier who opened it.
     */
    private static ?int $registerUserId = null;

    private function authenticateRegisterUser(): void
    {
        $user = static::$registerUserId ? User::find( static::$registerUserId ) : null;

        if ( ! $user instanceof User ) {
            $user = $this->attemptGetAnyUserFromRole( 'admin' );
            static::$registerUserId = $user->id;
        }

        $this->attemptAuthenticate( $user );
    }

    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_create_order_on_register()
    {
        $this->authenticateRegisterUser();
        $this->attemptCreateOrderOnRegister( [
            'payments' => function ( $details ) {
                return [
                    [
                        'value' => $details[ 'subtotal' ] * 2,
                        'identifier' => OrderPayment::PAYMENT_CASH,
                    ],
                ];
            },
        ] );
    }

    public function test_update_order_on_register()
    {
        $this->authenticateRegisterUser();
        $this->attemptUpdateOrderOnRegister();
    }
}
