<?php

namespace TFV_Native_MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Schema_Guard {

    const WAIT_OPTIONS = array(
        'tfv_native_mcp_db_version'            => 'tfv_native_mcp_schema_retry_core',
        'tfv_native_mcp_oauth_db_version'      => 'tfv_native_mcp_schema_retry_oauth',
        'tfv_native_mcp_change_log_db_version' => 'tfv_native_mcp_schema_retry_change_log',
        'tfv_native_mcp_tasks_db_version'      => 'tfv_native_mcp_schema_retry_tasks',
        'tfv_native_mcp_approvals_db_version'  => 'tfv_native_mcp_schema_retry_approvals',
    );

    const RETRY_AFTER = 900;

    public static function table_found( $found, string $table ): bool {
        return is_string( $found ) && '' !== $found && 0 === strcasecmp( $found, $table );
    }

    public static function may_retry( string $option, string $version ): bool {
        $wait = self::wait( $option );
        if ( null === $wait || $wait['version'] !== $version || $wait['plugin'] !== self::plugin_version() ) {
            return true;
        }
        $left = $wait['until'] - time();
        return $left <= 0 || $left > self::RETRY_AFTER;
    }

    public static function settle( string $option, string $version, bool $finished ): void {
        if ( ! isset( self::WAIT_OPTIONS[ $option ] ) ) {
            return;
        }
        $name = self::WAIT_OPTIONS[ $option ];
        if ( ! $finished ) {
            \update_option(
                $name,
                array(
                    'version' => $version,
                    'plugin'  => self::plugin_version(),
                    'until'   => time() + self::RETRY_AFTER,
                ),
                false
            );
            return;
        }
        \delete_option( $name );
    }

    public static function reset(): void {
        foreach ( self::WAIT_OPTIONS as $name ) {
            \delete_option( $name );
        }
    }

    private static function wait( string $option ): ?array {
        if ( ! isset( self::WAIT_OPTIONS[ $option ] ) ) {
            return null;
        }
        $stored = \get_option( self::WAIT_OPTIONS[ $option ], null );
        if ( ! is_array( $stored ) || ! isset( $stored['version'], $stored['plugin'], $stored['until'] ) || ! is_int( $stored['until'] ) ) {
            return null;
        }
        return array(
            'version' => $stored['version'],
            'plugin'  => $stored['plugin'],
            'until'   => $stored['until'],
        );
    }

    private static function plugin_version(): string {
        return defined( 'TFV_NATIVE_MCP_VERSION' ) ? (string) TFV_NATIVE_MCP_VERSION : '';
    }
}
