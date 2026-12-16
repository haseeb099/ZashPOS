<?php

namespace App\Classes;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * One password policy for the installer, sign-up, password reset, the users
 * screen, the profile form and the CLI: at least 10 characters with upper and
 * lower case letters, a number and a symbol.
 *
 * The breached-password lookup (haveibeenpwned range API) is added when
 * ZASHPOS_PASSWORD_UNCOMPROMISED is true, which is the default in production.
 * Laravel treats a failed lookup as "not compromised", so an offline store can
 * still set a password.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 10;

    public static function rule(): Password
    {
        $rule = Password::min( self::MIN_LENGTH )
            ->mixedCase()
            ->numbers()
            ->symbols();

        if ( self::checksBreaches() ) {
            $rule = $rule->uncompromised();
        }

        return $rule;
    }

    /**
     * @return array<int, mixed>
     */
    public static function rules( bool $required = true ): array
    {
        return array_values( array_filter( [
            $required ? 'required' : 'nullable',
            'string',
            self::rule(),
        ] ) );
    }

    public static function checksBreaches(): bool
    {
        $configured = config( 'nexopos.password_uncompromised' );

        if ( $configured !== null ) {
            return filter_var( $configured, FILTER_VALIDATE_BOOLEAN );
        }

        return app()->environment( 'production' );
    }

    /**
     * Human readable summary for forms and the CLI.
     */
    public static function description(): string
    {
        return sprintf(
            __( 'At least %s characters, with upper and lower case letters, a number and a symbol.' ),
            self::MIN_LENGTH
        );
    }

    /**
     * Returns the first policy error, or null when the password is accepted.
     */
    public static function firstError( ?string $password, string $attribute = 'password' ): ?string
    {
        $validator = Validator::make( [ $attribute => $password ], [ $attribute => self::rules() ] );

        return $validator->fails() ? $validator->errors()->first( $attribute ) : null;
    }

    /**
     * @throws ValidationException
     */
    public static function validate( ?string $password, string $attribute = 'password' ): void
    {
        Validator::make( [ $attribute => $password ], [ $attribute => self::rules() ] )->validate();
    }

    /**
     * A random password that satisfies the policy, for demo and seeded users.
     */
    public static function generate( int $length = 16 ): string
    {
        $length = max( self::MIN_LENGTH, $length );
        $required = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ'[ random_int( 0, 23 ) ],
            'abcdefghijkmnopqrstuvwxyz'[ random_int( 0, 24 ) ],
            '23456789'[ random_int( 0, 7 ) ],
            '!#%*+-=?@^_'[ random_int( 0, 10 ) ],
        ];

        $chars = str_split( Str::password( $length - count( $required ), true, true, false, false ) );
        $chars = array_merge( $chars, $required );

        for ( $i = count( $chars ) - 1; $i > 0; $i-- ) {
            $j = random_int( 0, $i );
            [ $chars[ $i ], $chars[ $j ] ] = [ $chars[ $j ], $chars[ $i ] ];
        }

        return implode( '', $chars );
    }
}
