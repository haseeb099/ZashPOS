<?php

/**
 * A refund keeps the sold line and the order total. The returned quantity is
 * tracked here instead of being subtracted from the line. Older refunds already
 * reduced the line quantity, so existing rows start at zero.
 **/

use App\Classes\Schema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up()
    {
        if ( Schema::hasTable( 'nexopos_orders_products' ) && ! Schema::hasColumn( 'nexopos_orders_products', 'refunded_quantity' ) ) {
            Schema::table( 'nexopos_orders_products', function ( Blueprint $table ) {
                $table->float( 'refunded_quantity', 18, 5 )->default( 0 )->after( 'quantity' );
            } );
        }
    }

    public function down()
    {
        if ( Schema::hasTable( 'nexopos_orders_products' ) && Schema::hasColumn( 'nexopos_orders_products', 'refunded_quantity' ) ) {
            Schema::table( 'nexopos_orders_products', function ( Blueprint $table ) {
                $table->dropColumn( 'refunded_quantity' );
            } );
        }
    }
};
