<?php

namespace App\Console\Commands;

use App\Services\Helper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SetupStateCommand extends Command
{
    protected $signature = 'zashpos:setup-state';

    protected $description = 'Print installed, empty, or partial so the setup job can fail closed on a half-finished install.';

    public function handle(): int
    {
        if ( Helper::installed() ) {
            $this->line( 'installed' );

            return self::SUCCESS;
        }

        $runtimeTables = [ 'sessions', 'cache', 'cache_locks', 'sqlite_sequence' ];
        $tables = collect( Schema::getTableListing() )
            ->map( function ( string $table ): string {
                if ( str_contains( $table, '.' ) ) {
                    return substr( $table, strrpos( $table, '.' ) + 1 );
                }

                return $table;
            } )
            ->reject( fn ( string $table ): bool => in_array( $table, $runtimeTables, true ) )
            ->values();

        $this->line( $tables->isEmpty() ? 'empty' : 'partial' );

        return self::SUCCESS;
    }
}
