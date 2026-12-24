<?php

namespace App\Services;

use Exception;

class EnvEditor
{
    private $env_file_path;

    private $env_file_data;

    public function __construct( $env_file_path )
    {
        $this->env_file_path = $env_file_path;
        $this->env_file_data = $this->read( $this->env_file_path );
    }

    public function read( $filePath )
    {
        $result = [];

        if ( is_file( $filePath ) === false ) {
            return $result;
        }

        $file = fopen( $filePath, 'r' );
        if ( $file ) {
            while ( ( $line = fgets( $file ) ) !== false ) {
                if ( substr( $line, 0, 1 ) === '#' || trim( $line ) === '' ) {
                    continue;
                }
                $parts = explode( '=', $line, 2 );
                $key = trim( $parts[0] );
                $value = isset( $parts[1] ) ? trim( $parts[1] ) : null;
                $result[$key] = $value;
            }
            fclose( $file );
        }

        return $result;
    }

    public function get( $key, $default = null )
    {
        return array_key_exists( $key, $this->env_file_data ) ? $this->env_file_data[$key] : $default;
    }

    public function delete( $key )
    {
        unset( $this->env_file_data[$key] );

        $contents = $this->fileContents();
        $pattern = '/^' . preg_quote( (string) $key, '/' ) . '=.*(?:\r\n|\n|\r)?/m';
        $this->putContents( (string) preg_replace( $pattern, '', $contents, 1 ) );
    }

    public function set( $key, $value, $quoted = true, bool $overwrite = true )
    {
        // Validate key format
        if ( ! preg_match( '/^[a-zA-Z][a-zA-Z0-9_]*$/', $key ) ) {
            throw new Exception( 'Invalid key format' );
        }

        if ( ! $overwrite && $this->hasFilled( $key ) ) {
            return;
        }

        // Sanitize value
        if ( is_numeric( $value ) || is_string( $value ) || $value instanceof \Stringable ) {
            // Remove any newline characters to prevent injection
            $value = str_replace( ["\r", "\n"], '', (string) $value );

            // Escape backslashes and double quotes for .env context
            $value = addslashes( $value );

            // Quote string values based on $quoted parameter
            if ( $quoted && is_string( $value ) && ! is_numeric( $value ) ) {
                $value = '"' . $value . '"';
            }
        } else {
            $value = '""'; // Empty quoted string for safety
        }

        $this->env_file_data[$key] = $value;
        $this->writeKey( (string) $key, (string) $value );
    }

    /**
     * A key is filled when the file already has a non-empty value.
     * Blank entries can still be written. "null" is a real value.
     */
    public function hasFilled( $key ): bool
    {
        if ( ! $this->has( $key ) ) {
            return false;
        }

        $value = $this->get( $key );

        if ( $value === null ) {
            return false;
        }

        return trim( (string) $value, " \t\"'" ) !== '';
    }

    public function has( $key )
    {
        return array_key_exists( $key, $this->env_file_data );
    }

    /**
     * Replace one assignment, or append it. Comments and every other
     * line stay as they are.
     */
    private function writeKey( string $key, string $value ): void
    {
        $contents = $this->fileContents();
        $pattern = '/^' . preg_quote( $key, '/' ) . '=.*$/m';
        $line = $key . '=' . $value;

        if ( preg_match( $pattern, $contents ) ) {
            $contents = (string) preg_replace_callback(
                $pattern,
                static fn (): string => $line,
                $contents,
                1
            );
        } else {
            if ( $contents !== '' && ! str_ends_with( $contents, "\n" ) ) {
                $contents .= "\n";
            }

            $contents .= $line . "\n";
        }

        $this->putContents( $contents );
    }

    private function fileContents(): string
    {
        if ( is_file( $this->env_file_path ) === false ) {
            return '';
        }

        return (string) file_get_contents( $this->env_file_path );
    }

    private function putContents( string $contents ): void
    {
        file_put_contents( $this->env_file_path, $contents );
    }
}
