<?php
/** Standalone clone client contract test; no actual source request or live WordPress. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'TFV_NEXUS_CLONE_WORKER_URL', 'http://127.0.0.1:8793' );
define( 'TFV_NEXUS_CLONE_WORKER_TOKEN', str_repeat( 'x', 48 ) );
$native = __DIR__ . '/../../includes/native/';
require $native . 'vendor/includes/tools/class-base-tool.php';
require $native . 'vendor/includes/class-config.php';
require $native . 'vendor/includes/privileged/class-privileged-groups.php';
require $native . 'vendor/includes/oauth/class-scope-map.php';
require $native . 'class-gateway.php';
require $native . 'class-clone-tool.php';
function get_option($k,$d=false){return $d;}
function current_user_can($cap){return $GLOBALS['owner'];}
function is_multisite(){return true;}
function is_super_admin($uid){return $GLOBALS['owner'];}
function get_current_user_id(){return 7;}
function get_current_blog_id(){return 22;}
function wp_parse_url($u){return parse_url($u);}
function wp_json_encode($v){return json_encode($v);}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function esc_attr($s){return esc_html($s);}
function esc_url($s){return esc_html($s);}
function wp_attachment_is_image($id){return $id===17;}
function wp_get_attachment_url($id){return 'https://target.example.com/wp-content/uploads/photo.jpg';}
function is_wp_error($v){return false;}
function wp_remote_retrieve_response_code($v){return $v['code'];}
function wp_remote_retrieve_body($v){return json_encode($v['body']);}
function wp_remote_post($url,$options){
    $GLOBALS['requests'][]=array($url,$options);
    $body=json_decode($options['body'],true);
    if(str_ends_with($url,'/capture'))return array('code'=>200,'body'=>array('job_id'=>str_repeat('a',32),'fidelity_verified'=>false,'pages'=>array()));
    if(str_ends_with($url,'/verify'))return array('code'=>200,'body'=>array('job_id'=>$body['job_id'],'valid'=>true));
    if(str_ends_with($url,'/report'))return array('code'=>200,'body'=>array('job_id'=>$body['job_id'],'fidelity_verified'=>false));
    return array('code'=>200,'body'=>array('job_id'=>$body['job_id'],'page_index'=>$body['page_index'],'offset'=>0,'total_items'=>4,'items'=>array(
      array('kind'=>'heading','level'=>2,'text'=>'<script>alert(1)</script>'),
      array('kind'=>'paragraph','text'=>'Plain text'),
      array('kind'=>'list','ordered'=>true,'items'=>array('One','Two')),
      array('kind'=>'image','asset_path'=>'assets/'.str_repeat('b',32).'.jpg','alt'=>'" onerror="bad'),
    )));
}
$GLOBALS['owner']=true;$GLOBALS['requests']=array();
$checks=0;
function ok($v,$name){global $checks;if(!$v)throw new RuntimeException($name);$checks++;}
function refuses($f){try{$f();return false;}catch(InvalidArgumentException|RuntimeException $e){return true;}}
foreach(\TFV\Studio\Native\Clone_Tool::OPERATIONS as $name=>$desc){
 $tool=new \TFV\Studio\Native\Clone_Tool($name);$def=$tool->get_definition();
 ok(in_array('site_id',$def['inputSchema']['required'],true),'site_id required');
 ok($tool->get_required_capability()==='manage_options'&&$tool->get_category()==='settings','owner scope');
 ok($tool->is_disabled_by_default(),'disabled until configured/approved');
 ok($tool->is_read_only_call(array())===($name!=='clone_capture_site'),'effect classification');
 ok(\TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($name)===($name==='clone_capture_site'?'mcp:settings:write':'mcp:settings:read'),'OAuth scope');
 $GLOBALS['owner']=false;ok(refuses(fn()=>$tool->execute(array())),'nonowner refused');$GLOBALS['owner']=true;
}
$capture=new \TFV\Studio\Native\Clone_Tool('clone_capture_site');
ok($capture->get_approval_policy(array())==='always','capture approval');
ok(refuses(fn()=>$capture->execute(array('url'=>'https://demo.example.com','authorized'=>false))),'authorization required');
ok(refuses(fn()=>$capture->execute(array('url'=>'https://user:pass@demo.example.com','authorized'=>true))),'credentials refused');
ok(refuses(fn()=>$capture->execute(array('url'=>'https://demo.example.com','authorized'=>true,'max_pages'=>41))),'page limit');
$result=$capture->execute(array('url'=>'https://demo.example.com/','authorized'=>true));
ok(strlen($result['job_id'])===32&&$result['fidelity_verified']===false,'report returned');
[$url,$opts]=end($GLOBALS['requests']);$body=json_decode($opts['body'],true);
ok($url==='http://127.0.0.1:8793/v1/capture'&&$opts['redirection']===0&&$opts['sslverify']===true,'fixed worker endpoint');
ok($body['site_id']===22&&$body['actor_id']===7,'site/actor passed by gateway context');
$preview=new \TFV\Studio\Native\Clone_Tool('clone_preview_gutenberg');$input=array('job_id'=>str_repeat('a',32),'page_index'=>0);
ok(refuses(fn()=>$preview->execute(array('job_id'=>'../../etc/passwd','page_index'=>0))),'invalid job');
$unmapped=$preview->execute($input);ok(count($unmapped['missing_assets'])===1&&!str_contains($unmapped['raw_content'],'wp:image'),'missing image not linked to external source');
$mapped=$preview->execute($input+array('asset_map'=>array('assets/'.str_repeat('b',32).'.jpg'=>17)));
ok(str_contains($mapped['raw_content'],'wp:heading')&&str_contains($mapped['raw_content'],'wp:list-item')&&str_contains($mapped['raw_content'],'wp:image'),'core blocks');
ok(!str_contains($mapped['raw_content'],'<script>')&&str_contains($mapped['raw_content'],'&lt;script&gt;'),'unsafe text escaped');
ok(!str_contains($mapped['raw_content'],'alt="" onerror=')&&str_contains($mapped['raw_content'],'&quot; onerror=&quot;'),'image alt escaped');
ok($mapped['site_id']===22&&$mapped['published']===false,'preview does not publish');
foreach(array('clone_get_report','clone_verify_archive','clone_inspect_page') as $name){$tool=new \TFV\Studio\Native\Clone_Tool($name);$args=array('job_id'=>str_repeat('a',32));if($name==='clone_inspect_page')$args['page_index']=0;ok($tool->execute($args)['job_id']===$args['job_id'],'worker operation '.$name);}
echo json_encode(array('tools'=>5,'adapter_checks'=>$checks,'failed'=>0))."\n";
