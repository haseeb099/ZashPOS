<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnsureRuntimeTablesCommand extends Command
{
    protected $signature = 'zashpos:ensure-runtime-tables';

    protected $description = 'Create sessions, cache, and cache_locks tables when they are missing.';

    public function handle(): int
    {
        if ( ! Schema::hasTable( 'sessions' ) ) {
            Schema::create( 'sessions', function ( Blueprint $table ) {
                $table->string( 'id' )->primary();
                $table->foreignId( 'user_id' )->nullable()->index();
                $table->string( 'ip_address', 45 )->nullable();
                $table->text( 'user_agent' )->nullable();
                $table->longText( 'payload' );
                $table->integer( 'last_activity' )->index();
            } );
        }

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

        $this->info( 'Runtime tables are ready.' );

        return self::SUCCESS;
    }
}
