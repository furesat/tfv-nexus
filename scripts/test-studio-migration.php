<?php
// WP_ROOT must contain a copied real 0.23.4 plugin + legacy Easy MCP 2.4.1.
// TFV_TEST_PACKAGE points to the new Studio ZIP; never run against live WordPress.
$_SERVER['HTTP_HOST']='localhost:18992';$_SERVER['REQUEST_URI']='/';
$root=getenv('WP_ROOT');require $root.'/wp-load.php';
if(!in_array(wp_get_environment_type(),array('local','development','staging'),true)||is_link(WP_PLUGIN_DIR.'/tfv-dynamic-studio')||TFV_STUDIO_VERSION!=='0.23.4'){fwrite(STDERR,'Copied disposable 0.23.4 required.');exit(2);}
require_once ABSPATH.'wp-admin/includes/plugin.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
require __DIR__.'/native-migration-snapshot.php';
wp_set_current_user(1);update_site_option('tfv_nexus_native_enabled',false);
ob_start();$activation=activate_plugin('easy-mcp-ai/easy-mcp-ai.php','',true);ob_end_clean();
if(is_wp_error($activation)){throw new Exception('Legacy activation failed');}
Easy_MCP_AI\Activator::activate(false,false);Easy_MCP_AI\OAuth\OAuth_Schema::maybe_upgrade();
$api=(new Easy_MCP_AI\Auth\Token_Manager())->create_token('Disposable migration QA',1,array('*'));
$manager=new Easy_MCP_AI\OAuth\OAuth_Token_Manager();$oauth=$manager->mint_access_token('migration-disposable',1,rest_url('easy-mcp-ai/v1/mcp'),'mcp:posts:read');
if(is_wp_error($api)||!$oauth){throw new Exception('Legacy authentication fixtures failed');}
$manager->validate_access_token($oauth['access_token']);
global $wpdb;$table=$wpdb->prefix.'easy_mcp_ai_oauth_access_tokens';$row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$oauth['token_id']),ARRAY_A);
$file=dirname($root).'/migration-private-'.bin2hex(random_bytes(8)).'.json';
file_put_contents($file,wp_json_encode(array('api_token'=>$api['raw_token'],'oauth_token'=>$oauth['access_token'],'oauth_id'=>$oauth['token_id'],'oauth_row_hash'=>hash('sha256',wp_json_encode($row)),'content_hashes'=>tfv_migration_snapshot())));chmod($file,0600);
putenv('TFV_MIGRATION_FIXTURE='.$file);
try{
    ob_start();$upgrader=new Plugin_Upgrader(new Automatic_Upgrader_Skin());$installed=$upgrader->install(getenv('TFV_TEST_PACKAGE'),array('overwrite_package'=>true));ob_end_clean();
    if(is_wp_error($installed)||!$installed){throw new Exception('WordPress core ZIP replacement failed');}
    $lines=array();$exit=0;exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/probe-studio-migration.php').' 2>/dev/null',$lines,$exit);
    $checks=json_decode(implode("\n",$lines),true);if($exit||!is_array($checks)){throw new Exception('Fresh migration probe failed');}
    $report=array('baseline'=>'Studio 0.23.4 rebuilt from verified main 5fe9be4f94e353f23badf5f109acbfd4ad3b7421','php'=>PHP_VERSION,'wordpress'=>get_bloginfo('version'),'checks'=>$checks,'passed'=>count(array_filter($checks)),'failed'=>count($checks)-count(array_filter($checks)),'package_sha256'=>hash_file('sha256',getenv('TFV_TEST_PACKAGE')),'transport'=>'Core Plugin_Upgrader; SQLite disposable Multisite; separate PHP bootstrap');
    foreach($checks as $name=>$ok){echo ($ok?'PASS ':'FAIL ').$name."\n";}
    file_put_contents(getenv('TFV_MIGRATION_REPORT')?:'/tmp/native-migration-report.json',json_encode($report,JSON_PRETTY_PRINT));
}finally{unlink($file);}
exit($report['failed']?1:0);
