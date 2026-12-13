<?php

use App\Models\Option;
use App\Services\Options;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Unpaid orders must be allowed for dine-in (send to kitchen).
     * Partial is yes as well: the POS treats a submit with no payment as a
     * partial order and rejects it when ns_orders_allow_partial is "no".
     * Existing explicit yes/no values are left alone.
     *
     * @var array<string, string>
     */
    private const DEFAULTS = [
        'ns_orders_allow_unpaid' => 'yes',
        'ns_orders_allow_partial' => 'yes',
    ];

    public function up(): void
    {
        $options = app( Options::class );

        foreach ( self::DEFAULTS as $key => $value ) {
            $current = Option::query()->where( 'key', $key )->whereNull( 'user_id' )->first();

            if ( ! $current instanceof Option || $current->value === null || $current->value === '' ) {
                $options->set( $key, $value );
            }
        }
    }

    public function down(): void
    {
        // Leave a chosen unpaid/partial setting in place.
    }
};
