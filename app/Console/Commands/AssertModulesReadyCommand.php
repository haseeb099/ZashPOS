<?php

namespace App\Console\Commands;

use App\Services\Helper;
use App\Services\ModulesService;
use App\Services\UpdateService;
use Illuminate\Console\Command;

class AssertModulesReadyCommand extends Command
{
    protected $signature = 'zashpos:assert-modules-ready {modules*}';

    protected $description = 'Fail unless ZashPOS is installed, nested migrations are current, and the named modules are enabled with no pending migrations.';

    public function __construct(
        private ModulesService $modulesService,
        private UpdateService $updateService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if ( ! Helper::installed() ) {
            $this->error( 'ZashPOS is not installed.' );

            return self::FAILURE;
        }

        $pendingCore = $this->updateService->getMigrations()->sort()->values();

        if ( $pendingCore->isNotEmpty() ) {
            $this->error( 'Pending ZashPOS migrations remain: ' . $pendingCore->implode( ', ' ) );

            return self::FAILURE;
        }

        foreach ( $this->argument( 'modules' ) as $identifier ) {
            $module = $this->modulesService->get( $identifier );

            if ( empty( $module ) ) {
                $this->error( sprintf( 'Module "%s" is not present on disk.', $identifier ) );

                return self::FAILURE;
            }

            if ( ! ( $module[ 'enabled' ] || ( $module[ 'autoloaded' ] ?? false ) ) ) {
                $this->error( sprintf( 'Module "%s" is not enabled.', $identifier ) );

                return self::FAILURE;
            }

            $unmigrated = $this->modulesService->getMigrations( $module[ 'namespace' ] );

            if ( count( $unmigrated ) > 0 ) {
                $this->error( sprintf(
                    'Module "%s" still has pending migrations: %s',
                    $identifier,
                    implode( ', ', $unmigrated )
                ) );

                return self::FAILURE;
            }

            $publicPath = public_path( 'modules' . DIRECTORY_SEPARATOR . strtolower( $module[ 'namespace' ] ) );

            if ( ! file_exists( $publicPath ) ) {
                $this->error( sprintf( 'Public assets for module "%s" are not linked.', $identifier ) );

                return self::FAILURE;
            }

            $this->info( sprintf( 'Module "%s" is enabled and fully migrated.', $identifier ) );
        }

        return self::SUCCESS;
    }
}
