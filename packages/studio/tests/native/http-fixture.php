<?php
// Private short-lived fixture for real HTTP transport on disposable WordPress.
$_SERVER['HTTP_HOST']='localhost:18992';$_SERVER['REQUEST_URI']='/';
require getenv('WP_ROOT').'/wp-load.php';
if(!in_array(wp_get_environment_type(),array('local','development','staging'),true)){exit(2);}
wp_set_current_user(1);
$network=get_network();$site=wpmu_create_blog($network->domain,'/native-http-'.strtolower(wp_generate_password(8,false)).'/','HTTP isolation',1,array('public'=>0),$network->id);
if(is_wp_error($site)){throw new Exception('HTTP fixture site creation failed');}
$manager=new TFV_Native_MCP\Auth\Token_Manager();$token=$manager->create_token('Disposable HTTP validation',1,array('*'));
if(is_wp_error($token)){throw new Exception('HTTP fixture token creation failed');}
$file=getenv('TFV_HTTP_FIXTURE')?:'/tmp/native-http-fixture.json';
file_put_contents($file,wp_json_encode(array('base'=>home_url(),'token'=>$token['raw_token'],'site_id'=>(int)$site)));
chmod($file,0600);
