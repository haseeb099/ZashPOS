<?php

namespace App\Services;

use App\Events\UserAfterActivationSuccessfulEvent;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PaymentType;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAttribute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SetupService
{
    public const WALK_IN_EMAIL = 'walkin@zashpos.test';

    public Options $options;

    /**
     * Attempt database and save db informations
     *
     * @return void
     */
    public function saveDatabaseSettings( Request $request )
    {
        $databaseDriver = $request->input( 'database_driver' ) ?: 'mysql';
        $sqliteDatabasePath = database_path( 'database.sqlite' );

        if ( $databaseDriver === 'sqlite' && ! is_file( $sqliteDatabasePath ) ) {
            if ( ! is_dir( dirname( $sqliteDatabasePath ) ) ) {
                mkdir( dirname( $sqliteDatabasePath ), 0755, true );
            }

            file_put_contents( $sqliteDatabasePath, '' );
        }

        config( [ 'database.connections.test' => [
            'driver' => $databaseDriver,
            'host' => $request->input( 'hostname' ),
            'port' => $request->input( 'database_port' ) ?: env( 'DB_PORT', '3306' ),
            'database' => $databaseDriver === 'sqlite' ? $sqliteDatabasePath : $request->input( 'database_name' ),
            'username' => $request->input( 'username' ),
            'password' => $request->input( 'password' ),
            'unix_socket' => env( 'DB_SOCKET', '' ),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => $request->input( 'database_prefix' ) ?? '',
            'strict' => true,
            'engine' => null,
            'options' => [
                \PDO::ATTR_TIMEOUT => 3,
            ],
        ]] );

        try {
            DB::connection( 'test' )->getPdo();
        } catch ( \Exception $e ) {
            switch ( $e->getCode() ) {
                case 2002:
                    $message = [
                        'name' => 'hostname',
                        'message' => __( 'Unable to reach the host' ),
                        'status' => 'error',
                    ];
                    break;
                case 1045:
                    $message = [
                        'name' => 'username',
                        'message' => __( 'Unable to connect to the database using the credentials provided.' ),
                        'status' => 'error',
                    ];
                    break;
                case 1049:
                    $message = [
                        'name' => 'database_name',
                        'message' => __( 'Unable to select the database.' ),
                        'status' => 'error',
                    ];
                    break;
                case 1044:
                    $message = [
                        'name' => 'username',
                        'message' => __( 'Access denied for this user.' ),
                        'status' => 'error',
                    ];
                    break;
                case 1698:
                    $message = [
                        'name' => 'username',
                        'message' => __( 'Incorrect Authentication Plugin Provided.' ),
                        'status' => 'error',
                    ];
                    break;
                default:
                    $message = [
                        'name' => 'hostname',
                        'message' => $e->getMessage(),
                        'status' => 'error',
                    ];
                    break;
            }

            return response()->json( $message, 403 );
        }

        DB::purge( 'test' );

        if ( $databaseDriver === 'sqlite' ) {
            file_put_contents( $sqliteDatabasePath, '' );
        }

        $this->updateAppUrl();
        $this->updateAppDBConfiguration( $request->post() );

        /**
         * Link the resource storage
         */
        Artisan::call( 'storage:link', [ '--force' => true ] );

        return [
            'status' => 'success',
            'message' => __( 'The connexion with the database was successful' ),
        ];
    }

    public function updateAppURL()
    {
        $domain = parse_url( url()->to( '/' ) );

        ns()->envEditor->set( 'APP_URL', url()->to( '/' ), overwrite: false );
        ns()->envEditor->set( 'SESSION_DOMAIN', $domain[ 'host' ], overwrite: false );
        ns()->envEditor->set( 'SANCTUM_STATEFUL_DOMAINS', $domain[ 'host' ] . ( isset( $domain[ 'port' ] ) ? ':' . $domain[ 'port' ] : '' ), overwrite: false );

        ns()->envEditor->set( 'REVERB_APP_ID', 'app-key-' . Str::random( 10 ), overwrite: false );
        ns()->envEditor->set( 'REVERB_APP_KEY', 'app-key-' . Str::random( 10 ), overwrite: false );
        ns()->envEditor->set( 'REVERB_APP_SECRET', (string) Str::uuid(), overwrite: false );
    }

    public function updateAppDBConfiguration( $data )
    {
        $sqlitePath = str_replace( '\\', '/', database_path( 'database.sqlite' ) );
        ns()->envEditor->set( 'DB_CONNECTION', $data[ 'database_driver' ] );

        if ( $data[ 'database_driver' ] === 'sqlite' ) {
            ns()->envEditor->set(
                key: 'DB_DATABASE',
                value: $sqlitePath,
                quoted: true
            );
            ns()->envEditor->set( 'DB_PREFIX', $data[ 'database_prefix' ] ?? '' );
        } elseif ( in_array( $data[ 'database_driver' ], [ 'mysql', 'mariadb' ], true ) ) {
            ns()->envEditor->set( 'DB_HOST', $data[ 'hostname' ] );
            ns()->envEditor->set(
                key: 'DB_DATABASE',
                value: $data[ 'database_name' ] ?: $sqlitePath,
                quoted: true
            );
            ns()->envEditor->set( 'DB_USERNAME', $data[ 'username' ] );
            ns()->envEditor->set( 'DB_PASSWORD', $data[ 'password' ] ?? '' );
            ns()->envEditor->set( 'DB_PREFIX', $data[ 'database_prefix' ] ?? '' );
            ns()->envEditor->set( 'DB_PORT', $data[ 'database_port' ] ?: 3306 );
        }
    }

    /**
     * Run migration
     *
     * @param Http Request
     * @return void
     */
    public function runMigration( $fields )
    {
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 300 );
        }

        /**
         * We assume so far the application is installed
         * then we can launch option service
         */
        $configuredLanguage = $fields[ 'language' ] ?? 'en';

        App::setLocale( $configuredLanguage );

        /**
         * We're running this simple migration call to ensure
         * default tables are created. Those table are located at the
         * root of the database folder.
         */
        Artisan::call( 'migrate', [
            '--force' => true,
        ] );

        /**
         * ZashPOS uses Sanctum, we're making sure to publish the package.
         */
        /**
         * Publish Sanctum files only when they are missing. --force rewrites
         * the tracked config and migration with the package stub and fails Pint.
         */
        Artisan::call( 'vendor:publish', [
            '--provider' => 'Laravel\Sanctum\SanctumServiceProvider',
        ] );

        Artisan::call( 'ns:translate', [
            '--symlink' => true,
        ] );

        /**
         * Core and create migrations build the schema, roles and permissions.
         */
        ns()->update
            ->getMigrations(
                directories: [ 'core', 'create' ],
                ignoreMigrations: true
            )
            ->sort()
            ->values()
            ->each( function ( $file ) {
                ns()->update->executeMigrationFromFileName( $file );
            } );

        /**
         * Update migrations that provision accounting need an author.
         * Create the administrator before they run.
         */
        $userID = rand( 1, 99 );
        $user = new User;
        $user->id = $userID;
        $user->username = $fields[ 'admin_username' ];
        $user->password = Hash::make( $fields[ 'password' ] );
        $user->email = $fields[ 'admin_email' ];
        $user->author_id = $userID;
        $user->active = true; // first user active by default;
        $user->save();
        $user->assignRole( 'admin' );

        /**
         * The user model creates an attribute row on save. Keep the
         * requested language on that row instead of inserting a second one.
         */
        app( UsersService::class )->createAttribute( $user );

        $attribute = $user->attribute()->first();

        if ( $attribute instanceof UserAttribute ) {
            $attribute->language = $fields[ 'language' ] ?? 'en';
            $attribute->save();
        }

        /**
         * Run update migrations for real. Marking them executed without
         * running them left fresh installs missing columns and permissions
         * that an upgraded database already has (register use, payment
         * reference, cart permissions).
         */
        ns()->update
            ->getMigrations(
                directories: [ 'update' ],
                ignoreMigrations: true
            )
            ->sort()
            ->values()
            ->each( function ( $file ) {
                ns()->update->executeMigrationFromFileName( $file );
            } );

        /**
         * clear all cache
         */
        Artisan::call( 'cache:clear' );

        /**
         * From this moment, new permissions has been created.
         * However Laravel gates aren't aware of them. We'll fix this here.
         */
        ns()->registerGatePermissions();

        UserAfterActivationSuccessfulEvent::dispatch( $user );

        $this->createDefaultPayment( $user );
        $this->createDefaultAccounting();

        $this->options = app()->make( Options::class );
        $this->options->setDefault();
        $this->options->set( 'ns_store_language', $configuredLanguage );
        $this->options->set( 'ns_media_library_layout', 'modern' );

        $storeName = $fields[ 'ns_store_name' ] ?? $fields[ 'store_name' ] ?? null;

        if ( is_string( $storeName ) && $storeName !== '' ) {
            $this->options->set( 'ns_store_name', $storeName );
        }

        $walkIn = $this->ensureWalkInCustomer( $user );

        if ( in_array( $this->options->get( 'ns_customers_default' ), [ null, false, '', 'no' ], true ) ) {
            $this->options->set( 'ns_customers_default', $walkIn->id );
        }

        if ( in_array( $this->options->get( 'ns_customers_default_group' ), [ null, false, '', 'no' ], true ) ) {
            $this->options->set( 'ns_customers_default_group', $walkIn->group_id );
        }

        return [
            'status' => 'success',
            'message' => __( 'ZashPOS has been successfully installed.' ),
        ];
    }

    /**
     * The POS attributes a sale to ns_customers_default when nobody
     * picks a customer. A fresh install needs a nameless walk-in record
     * for that, separate from any sample customer.
     */
    public function ensureWalkInCustomer( User $author ): Customer
    {
        $group = CustomerGroup::query()->where( 'name', 'Walk-in' )->first() ?? new CustomerGroup;
        $group->name = 'Walk-in';
        $group->description = $group->description ?: 'Customers who are not registered.';
        $group->author_id = $group->author_id ?: $author->id;
        $group->save();

        $customer = Customer::withoutGlobalScopes()->where( 'email', self::WALK_IN_EMAIL )->first()
            ?? Customer::withoutGlobalScopes()->where( 'username', 'walkin' )->first()
            ?? new Customer;

        $customer->username = $customer->username ?: 'walkin';
        $customer->first_name = 'Walk-in';
        $customer->last_name = 'Customer';
        $customer->email = self::WALK_IN_EMAIL;
        $customer->password = $customer->password ?: Hash::make( Str::random( 32 ) );
        $customer->active = true;
        $customer->group_id = $group->id;
        $customer->author_id = $customer->author_id ?: $author->id;
        $customer->save();

        $user = User::query()->find( $customer->id );

        if ( $user instanceof User ) {
            $user->assignRole( Role::STORECUSTOMER );
        }

        return $customer->fresh() ?? $customer;
    }

    public function createDefaultAccounting()
    {
        /**
         * @var TransactionService $service
         */
        $service = app()->make( TransactionService::class );
        $service->createDefaultAccounts();
    }

    public function createDefaultPayment( $user )
    {
        /**
         * let's create default payment
         * for the system
         */
        $cashPaymentType = new PaymentType;
        $cashPaymentType->label = __( 'Cash' );
        $cashPaymentType->identifier = 'cash-payment';
        $cashPaymentType->priority = 0;
        $cashPaymentType->readonly = true;
        $cashPaymentType->author_id = $user->id;
        $cashPaymentType->save();

        $bankPaymentType = new PaymentType;
        $bankPaymentType->label = __( 'Bank Payment' );
        $bankPaymentType->identifier = 'bank-payment';
        $bankPaymentType->priority = 1;
        $bankPaymentType->readonly = true;
        $bankPaymentType->author_id = $user->id;
        $bankPaymentType->save();

        $customerAccountType = new PaymentType;
        $customerAccountType->label = __( 'Customer Account' );
        $customerAccountType->identifier = 'account-payment';
        $customerAccountType->priority = 2;
        $customerAccountType->readonly = true;
        $customerAccountType->author_id = $user->id;
        $customerAccountType->save();

        $cardStandalone = PaymentType::query()->where( 'identifier', 'card-standalone-pdq' )->first();

        if ( ! $cardStandalone instanceof PaymentType ) {
            $cardStandalone = new PaymentType;
            $cardStandalone->label = __( 'Card – standalone PDQ' );
            $cardStandalone->identifier = 'card-standalone-pdq';
            $cardStandalone->active = true;
            $cardStandalone->readonly = true;
            $cardStandalone->author_id = $user->id;
            $cardStandalone->priority = 10;
            $cardStandalone->save();
        } elseif ( (int) $cardStandalone->priority === 0 ) {
            /**
             * The update migration inserts this row before cash exists.
             * Priority 0 would sort it first. Leave a priority a store
             * already chose (anything other than the default 0) alone.
             */
            $cardStandalone->priority = 10;
            $cardStandalone->save();
        }
    }

    /**
     * SQLite only needs the database file. MySQL still needs host, name,
     * username and password (an empty password is allowed).
     */
    public static function missingDatabaseEnvironmentMessage(
        ?string $connection,
        ?string $database,
        ?string $host,
        ?string $username,
        ?string $password,
    ): ?string {
        if ( $connection === 'sqlite' ) {
            if ( $database === null || $database === '' ) {
                return __( 'SQLite requires DB_DATABASE to be set to the database file path.' );
            }

            return null;
        }

        if ( $host === null || $database === null || $username === null || $password === null ) {
            return __( 'One or more database environment variables are missing.' );
        }

        return null;
    }

    public function testDBConnexion()
    {
        try {
            $DB = DB::connection( env( 'DB_CONNECTION', 'mysql' ) )->getPdo();

            return [
                'status' => 'success',
                'message' => __( 'Database connection was successful.' ),
            ];
        } catch ( \Exception $e ) {
            switch ( $e->getCode() ) {
                case 2002:
                    $message = [
                        'name' => 'hostname',
                        'message' => __( 'Unable to reach the host' ),
                        'status' => 'error',
                    ];
                    break;
                case 1045:
                    $message = [
                        'name' => 'username',
                        'message' => __( 'Unable to connect to the database using the credentials provided.' ),
                        'status' => 'error',
                    ];
                    break;
                case 1049:
                    $message = [
                        'name' => 'database_name',
                        'message' => __( 'Unable to select the database.' ),
                        'status' => 'error',
                    ];
                    break;
                case 1044:
                    $message = [
                        'name' => 'username',
                        'message' => __( 'Access denied for this user.' ),
                        'status' => 'error',
                    ];
                    break;
                case 1698:
                    $message = [
                        'name' => 'username',
                        'message' => __( 'Incorrect Authentication Plugin Provided.' ),
                        'status' => 'error',
                    ];
                    break;
                default:
                    $message = [
                        'name' => 'hostname',
                        'message' => $e->getMessage(),
                        'status' => 'error',
                    ];
                    break;
            }

            return response()->json( $message, 403 );
        }
    }
}
