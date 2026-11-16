<?php
namespace TFV_Native_MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Deactivator {
    public static function deactivate() {
        global $wpdb;
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_tfv_native_mcp_session_%', '_transient_timeout_tfv_native_mcp_session_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional direct DB call for transient cleanup on deactivation.
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_tfv_native_mcp_rate_%', '_transient_timeout_tfv_native_mcp_rate_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional direct DB call for transient cleanup on deactivation.
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", '_transient_tfv_native_mcp_new_token_%', '_transient_timeout_tfv_native_mcp_new_token_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Intentional direct DB call for transient cleanup on deactivation.
        \wp_clear_scheduled_hook( 'tfv_native_mcp_cleanup_audit_log' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_cleanup_oauth' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_cleanup_new_token_meta' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_cleanup_change_log' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_cleanup_tasks' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_cleanup_approvals' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_skills_sync' );
        \wp_clear_scheduled_hook( 'tfv_native_mcp_oauth_cimd_probe' );
        \TFV_Native_MCP\Tasks\Task_Scheduler::clear_all();
        \flush_rewrite_rules();
    }
}
