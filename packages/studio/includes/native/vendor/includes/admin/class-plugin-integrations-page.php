<?php
namespace TFV_Native_MCP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Plugin_Integrations_Page {

    public static function persist( array $enabled_groups, array $disabled_plugin_tools ) {
        \update_option( 'tfv_native_mcp_enabled_plugin_groups', $enabled_groups );
        \TFV_Native_MCP\Config::update( 'tfv_native_mcp_disabled_plugin_tools', $disabled_plugin_tools );

        $all_plugin_tool_names = Plugin_Integration_Registry::get_all_tool_names();
        $global_disabled       = (array) \TFV_Native_MCP\Config::get( 'tfv_native_mcp_disabled_tools', array() );
        $non_plugin            = array_values( array_diff( $global_disabled, $all_plugin_tool_names ) );
        \TFV_Native_MCP\Config::update( 'tfv_native_mcp_disabled_tools',
            \TFV_Native_MCP\Admin\External_Data_Admin::merge_disabled_tool_buckets(
                array_merge( $non_plugin, $disabled_plugin_tools )
            )
        );
    }
}
