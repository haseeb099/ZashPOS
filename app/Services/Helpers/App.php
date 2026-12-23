<?php

namespace App\Services\Helpers;

use App\Classes\Cache;
use App\Classes\Hook;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait App
{
    /**
     * Connection signatures that failed to connect during the current HTTP request.
     *
     * @var array<string, bool>
     */
    private static array $unreachableConnections = [];

    /**
     * Is installed
     *
     * @return bool
     */
    public static function installed()
    {
        /**
         * The flag is cached for 60 seconds. Console commands and the
         * installer must see a database that was just created or emptied,
         * including ns:setup, ns:demo and the e2e artisan steps.
         */
        if ( self::bypassesInstalledCache() ) {
            Cache::forget( 'ns-core-installed' );

            return (bool) self::checkDatabaseExistence();
        }

        if ( ! Cache::has( 'ns-core-installed' ) ) {
            Cache::set( 'ns-core-installed', (bool) self::checkDatabaseExistence(), 60 );
        }

        return (bool) Cache::get( 'ns-core-installed' );
    }

    /**
     * Artisan always re-reads the database. Setup pages do too, so a
     * cached "installed" flag cannot block a wiped database.
     */
    private static function bypassesInstalledCache(): bool
    {
        if ( app()->runningInConsole() ) {
            return true;
        }

        if ( ! app()->bound( 'request' ) ) {
            return false;
        }

        return request()->is( 'do-setup', 'do-setup/*', 'api/setup', 'api/setup/*' );
    }

    private static function checkDatabaseExistence()
    {
        $defaultConnection = (string) config( 'database.default' );
        $connectionConfig = config( "database.connections.{$defaultConnection}", [] );
        $connectionSignature = md5( json_encode( [ $defaultConnection, $connectionConfig ] ) ?: $defaultConnection );

        if ( ! app()->runningInConsole() && isset( self::$unreachableConnections[ $connectionSignature ] ) ) {
            return false;
        }

        try {
            if ( DB::connection()->getPdo() ) {
                unset( self::$unreachableConnections[ $connectionSignature ] );

                return Schema::hasTable( 'nexopos_options' );
            }
        } catch ( Exception $e ) {
            if ( ! app()->runningInConsole() ) {
                self::$unreachableConnections[ $connectionSignature ] = true;
            }

            return false;
        }
    }

    public static function pageTitle( $string )
    {
        $storeName = ns()->option->get( 'ns_store_name' ) ?: 'ZashPOS';

        return sprintf(
            Hook::filter( 'ns-page-title', __( '%s — %s' ) ),
            $string,
            $storeName
        );
    }

    public static function tableHasIndex( $tableName, $indexName )
    {
        $driver = DB::getDriverName();
        $tableName = self::getPrefixedTableName( $tableName );

        switch ( $driver ) {
            case 'mysql':
            case 'mariadb':
                return self::hasIndexMySQL( $tableName, $indexName );

            case 'sqlite':
                return self::hasIndexSQLite( $tableName, $indexName );

            case 'pgsql':
                return self::hasIndexPostgres( $tableName, $indexName );

            default:
                throw new Exception( "Unsupported database driver: {$driver}" );
        }
    }

    public static function hasIndexMySQL( string $tableName, string $indexName )
    {
        $result = DB::select( "
            SHOW INDEX FROM {$tableName} WHERE Key_name = ?
        ", [$indexName] );

        return ! empty( $result );
    }

    public static function hasIndexSQLite( string $tableName, string $indexName )
    {
        $result = DB::select( "
            SELECT name
            FROM sqlite_master
            WHERE type = 'index'
            AND tbl_name = ?
            AND name = ?
        ", [$tableName, $indexName] );

        return ! empty( $result );
    }

    public static function hasIndexPostgres( string $tableName, string $indexName )
    {
        $result = DB::select( '
            SELECT COUNT(*)
            FROM pg_indexes
            WHERE tablename = ?
            AND indexname = ?
        ', [$tableName, $indexName] );

        return $result[0]->count > 0;
    }

    public static function getPrefixedTableName( string $tableName )
    {
        $prefix = DB::getTablePrefix();

        return $prefix . $tableName;
    }

    /**
     * Checks if the "back" query parameter
     * has a valid URL otherwise uses the
     * previous URL stored on the session.
     */
    public static function getValidPreviousUrl( Request $request ): string
    {
        if ( $request->has( 'back' ) ) {
            $backUrl = $request->query( 'back' );
            $parsedUrl = parse_url( $backUrl );
            $host = $parsedUrl['host'];

            if ( filter_var( $backUrl, FILTER_VALIDATE_URL ) && $host === parse_url( env( 'APP_URL' ), PHP_URL_HOST ) ) {
                return urldecode( $backUrl );
            }
        }

        return url()->previous();
    }

    /**
     * Swap arguments in a string
     *
     * @param  string $string
     * @param  array  $arguments
     * @return string
     */
    public function swapArguments( $string, $arguments = [] )
    {
        // we'll replace any template argument by it's value
        // the template looks like {argument}

        foreach ( $arguments as $key => $value ) {
            $string = str_replace( '{' . $key . '}', $value, $string );
        }

        return $string;
    }
}
