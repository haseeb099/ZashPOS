<?php

namespace App\Console\Commands;

use App\Events\AfterMigrationExecutedEvent;
use App\Exceptions\NotFoundException;
use App\Services\ModulesService;
use Illuminate\Console\Command;
use Throwable;

class ModulesMigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'modules:migrate {moduleNamespace}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perform a module migration for a specific module.';

    /**
     * @var ModulesService
     */
    protected $modulesService;

    public function __construct(
        ModulesService $modulesService
    ) {
        parent::__construct();

        $this->modulesService = $modulesService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $module = $this->modulesService->get( $this->argument( 'moduleNamespace' ) );

        if ( empty( $module ) ) {
            throw new NotFoundException(
                sprintf(
                    __( 'Unable to find a module having the identifier "%s".' ),
                    $this->argument( 'moduleNamespace' )
                )
            );
        }

        $migratedFiles = $this->modulesService->getModuleAlreadyMigratedFiles( $module );
        $unmigratedFiles = $this->modulesService->getModuleUnmigratedFiles( $module, $migratedFiles );

        if ( count( $unmigratedFiles ) === 0 ) {
            $this->info( sprintf(
                __( 'There is no migrations to perform for the module "%s"' ),
                $module[ 'name' ]
            ) );

            return self::SUCCESS;
        }

        try {
            foreach ( $unmigratedFiles as $file ) {
                $response = $this->modulesService->runMigration( $module[ 'namespace' ], $file );
                AfterMigrationExecutedEvent::dispatch( $module, $response, $file );

                if ( ( $response[ 'status' ] ?? '' ) !== 'success' ) {
                    $this->error( $response[ 'message' ] ?? sprintf(
                        __( 'The module migration failed for "%s".' ),
                        $module[ 'name' ]
                    ) );

                    return self::FAILURE;
                }
            }
        } catch ( Throwable $exception ) {
            $this->error( $exception->getMessage() );

            return self::FAILURE;
        }

        $remaining = $this->modulesService->getModuleUnmigratedFiles(
            $module,
            $this->modulesService->getModuleAlreadyMigratedFiles( $module )
        );

        if ( count( $remaining ) > 0 ) {
            $this->error( sprintf(
                __( 'The module "%s" still has pending migrations.' ),
                $module[ 'name' ]
            ) );

            return self::FAILURE;
        }

        $this->info( sprintf(
            __( 'The module migration has successfully been performed for the module "%s"' ),
            $module[ 'name' ]
        ) );

        return self::SUCCESS;
    }
}
