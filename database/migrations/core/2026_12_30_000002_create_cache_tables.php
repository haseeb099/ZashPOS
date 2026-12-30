<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Determine whether the migration
     * should execute when we're accessing
     * a multistore instance.
     */
    public function runOnMultiStore()
    {
        return false;
    }

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if ( ! Schema::hasTable( 'cache' ) ) {
            Schema::create( 'cache', function ( Blueprint $table ) {
                $table->string( 'key' )->primary();
                $table->mediumText( 'value' );
                $table->integer( 'expiration' );
            } );
        }

        if ( ! Schema::hasTable( 'cache_locks' ) ) {
            Schema::create( 'cache_locks', function ( Blueprint $table ) {
                $table->string( 'key' )->primary();
                $table->string( 'owner' );
                $table->integer( 'expiration' );
            } );
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists( 'cache_locks' );
        Schema::dropIfExists( 'cache' );
    }
};
