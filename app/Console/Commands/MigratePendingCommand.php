<?php

namespace App\Console\Commands;

use App\Services\Helper;
use App\Services\UpdateService;
use Illuminate\Console\Command;
use Throwable;

class MigratePendingCommand extends Command
{
    protected $signature = 'zashpos:migrate-pending';

    protected $description = 'Run pending ZashPOS core, create, and update migrations using UpdateService tracking.';

    public function __construct(
        private UpdateService $updateService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if ( ! Helper::installed() ) {
            $this->error( 'ZashPOS is not installed, so pending nested migrations cannot run.' );

            return self::FAILURE;
        }

        try {
            foreach ( [ 'core', 'create', 'update' ] as $directory ) {
                $pending = $this->updateService
                    ->getMigrations( directories: [ $directory ] )
                    ->sort()
                    ->values();

                foreach ( $pending as $file ) {
                    $this->line( sprintf( 'Running %s migration: %s', $directory, $file ) );
                    $this->updateService->executePendingMigrationFromFileName( $file );
                }
            }
        } catch ( Throwable $exception ) {
            $this->error( $exception->getMessage() );

            return self::FAILURE;
        }

        $remaining = $this->updateService->getMigrations()->sort()->values();

        if ( $remaining->isNotEmpty() ) {
            $this->error( 'Pending ZashPOS migrations remain: ' . $remaining->implode( ', ' ) );

            return self::FAILURE;
        }

        $this->info( 'No pending ZashPOS nested migrations remain.' );

        return self::SUCCESS;
    }
}
