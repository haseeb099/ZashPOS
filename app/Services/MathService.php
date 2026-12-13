<?php

namespace App\Services;

use Brick\Math\BigNumber;

class MathService
{
    /**
     * brick/math deprecates float arguments on PHP 8.4. Normalize them to a
     * decimal string before constructing the number.
     */
    public function set( mixed $value ): BigNumber
    {
        if ( is_float( $value ) ) {
            $value = rtrim( rtrim( sprintf( '%.14F', $value ), '0' ), '.' );

            if ( $value === '' || $value === '-' ) {
                $value = '0';
            }
        }

        return BigNumber::of( $value );
    }
}
