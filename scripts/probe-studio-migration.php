<?php
// Fresh process after replacing a real 0.23.4 installation. Private fixture only.
$_SERVER['HTTP_HOST']='localhost:18992';$_SERVER['REQUEST_URI']='/';
require getenv('WP_ROOT').'/wp-load.php';
if(!in_array(wp_get_environment_type(),array('local','development','staging'),true)){exit(2);}
require_once ABSPATH.'wp-admin/includes/plugin.php';
require __DIR__.'/native-migration-snapshot.php';
$f=json_decode(file_get_contents(getenv('TFV_MIGRATION_FIXTURE')),true);
global $wpdb;$table=$wpdb->prefix.'easy_mcp_ai_oauth_access_tokens';
$row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$f['oauth_id']),ARRAY_A);
$checks=array(
    'Fresh bootstrap reports 0.24.0-rc1'=>TFV_STUDIO_VERSION==='0.24.0-rc1',
    'Studio remains network active'=>is_plugin_active_for_network('tfv-dynamic-studio/tfv-dynamic-studio.php'),
    'Legacy Easy MCP remains network active'=>is_plugin_active_for_network('easy-mcp-ai/easy-mcp-ai.php'),
    'Native engine remains disabled until owner opt-in'=>!TFV\Studio\Native\Engine::enabled(),
    'Legacy OAuth database row is unchanged'=>hash('sha256',wp_json_encode($row))===$f['oauth_row_hash'],
    'Legacy API key remains valid'=>(new Easy_MCP_AI\Auth\Token_Manager())->validate_token($f['api_token'])!==false,
    'Legacy OAuth access token remains cryptographically valid'=>(new Easy_MCP_AI\OAuth\OAuth_Token_Manager())->validate_access_token($f['oauth_token'])!==false,
    'Existing network content and theme settings remain unchanged'=>tfv_migration_snapshot()===$f['content_hashes'],
);
echo wp_json_encode($checks);
