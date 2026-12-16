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

    public function test_create_register()
    {
        $this->attemptAuthenticate();

        return $this->attemptCreateRegisterTransactions();
    }

    #[Depends( 'test_create_register' )]
    public function test_update_register( Register $register )
    {
        $this->attemptAuthenticate();
        $this->attemptUpdateRegister( $register );

        return $register;
    }

    #[Depends( 'test_update_register' )]
    public function test_delete_register( Register $register )
    {
        $this->attemptAuthenticate();
        $this->attemptDeleteRegister( $register );

        return $register;
    }

    public function test_open_register()
    {
        $this->attemptAuthenticate();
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
