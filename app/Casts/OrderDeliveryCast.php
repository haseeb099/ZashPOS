<?php

namespace App\Casts;

use App\Services\OrdersService;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class OrderDeliveryCast implements CastsAttributes
{
    /**
     * Cast the given value.
     *
     * @param  Model $model
     * @param  mixed $value
     * @return mixed
     */
    public function get( $model, string $key, $value, array $attributes )
    {
        $type = $attributes['type'] ?? ( is_object( $model ) ? ( $model->type ?? null ) : null );

        if ( $type === 'dine-in' ) {
            return __( 'N/A' );
        }

        /** @var OrdersService $orderService */
        $orderService = app()->make( OrdersService::class );

        return $orderService->getDeliveryStatus( $value );
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  Model $model
     * @param  mixed $value
     * @return mixed
     */
    public function set( $model, string $key, $value, array $attributes )
    {
        return $value;
    }
}
