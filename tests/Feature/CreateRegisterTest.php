<?php

namespace Tests\Feature;

use App\Models\Register;
use App\Models\User;
use PHPUnit\Framework\Attributes\Depends;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithCashRegisterTest;

class CreateRegisterTest extends TestCase
{
    use WithAuthentication, WithCashRegisterTest;

    /**
     * Register cash in, cash out, and close must use the cashier who opened it.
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

    public function test_create_register()
    {
        $this->authenticateRegisterUser();

        return $this->attemptCreateRegisterTransactions();
    }

    #[Depends( 'test_create_register' )]
    public function test_update_register( Register $register )
    {
        $this->authenticateRegisterUser();
        $this->attemptUpdateRegister( $register );

        return $register;
    }

    #[Depends( 'test_update_register' )]
    public function test_delete_register( Register $register )
    {
        $this->authenticateRegisterUser();
        $this->attemptDeleteRegister( $register );

        return $register;
    }

    public function test_open_register()
    {
        $this->authenticateRegisterUser();
        $register = $this->attemptCreateRegister();
        $this->attemptOpenRegister( $register );

        return $register;
    }

    #[Depends( 'test_open_register' )]
    public function test_cash_in_register( Register $register )
    {
        $this->authenticateAsRegisterOwner( $register );
        $this->attemptCashInRegister( $register );

        return $register;
    }

    #[Depends( 'test_cash_in_register' )]
    public function test_cash_out_register( $register )
    {
        $this->authenticateAsRegisterOwner( $register );
        $this->attemptCashOutRegister( $register );

        return $register;
    }

    #[Depends( 'test_cash_out_register' )]
    public function test_close_register( $register )
    {
        $this->authenticateAsRegisterOwner( $register );
        $this->attemptCloseRegister( $register );
    }

    /**
     * Opening, cashing, and closing must be the same cashier.
     * A fresh random administrator is rejected with 403.
     */
    private function authenticateAsRegisterOwner( Register $register ): void
    {
        $register->refresh();
        $owner = User::query()->find( $register->used_by );

        $this->assertInstanceOf( User::class, $owner );
        $this->attemptAuthenticate( $owner );
    }
}
