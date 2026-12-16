<?php

namespace Tests\Feature;

use App\Classes\PasswordPolicy;
use App\Http\Requests\ApplicationConfigRequest;
use App\Http\Requests\PostNewPasswordRequest;
use App\Http\Requests\SignUpRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    public function test_weak_passwords_are_rejected_and_strong_ones_accepted(): void
    {
        foreach ( [ '123456', 'Password1', 'password123!', 'PASSWORD123!', 'Short1!a' ] as $weak ) {
            $this->assertNotNull( PasswordPolicy::firstError( $weak ), $weak . ' should be rejected' );
        }

        $this->assertNull( PasswordPolicy::firstError( 'Zash-Pilot-2026!' ) );
    }

    public function test_generated_passwords_meet_the_policy(): void
    {
        for ( $i = 0; $i < 20; $i++ ) {
            $this->assertNull( PasswordPolicy::firstError( PasswordPolicy::generate() ) );
        }
    }

    public function test_installer_sign_up_and_reset_requests_use_the_policy(): void
    {
        foreach ( [ ApplicationConfigRequest::class, SignUpRequest::class, PostNewPasswordRequest::class ] as $request ) {
            $rules = ( new $request )->rules();
            $weak = Validator::make( [ 'password' => '123456' ], [ 'password' => $rules[ 'password' ] ] );
            $strong = Validator::make( [ 'password' => 'Zash-Pilot-2026!' ], [ 'password' => $rules[ 'password' ] ] );

            $this->assertTrue( $weak->fails(), $request );
            $this->assertFalse( $strong->fails(), $request );
        }
    }

    public function test_validate_throws_for_a_weak_password(): void
    {
        $this->expectException( ValidationException::class );
        PasswordPolicy::validate( 'abc' );
    }

    public function test_breach_check_is_off_outside_production_unless_configured(): void
    {
        config( [ 'nexopos.password_uncompromised' => null ] );
        $this->assertFalse( PasswordPolicy::checksBreaches() );

        config( [ 'nexopos.password_uncompromised' => 'true' ] );
        $this->assertTrue( PasswordPolicy::checksBreaches() );

        config( [ 'nexopos.password_uncompromised' => null ] );
    }
}
