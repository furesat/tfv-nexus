<?php
// Disposable real WordPress only. WP_ROOT=/path php tests/native/run.php
$root=getenv('WP_ROOT');if(!$root||!is_file($root.'/wp-load.php')){fwrite(STDERR,"WP_ROOT required\n");exit(2);}
$_SERVER['HTTP_HOST']='localhost:18992';$_SERVER['REQUEST_URI']='/';$_SERVER['REMOTE_ADDR']='127.0.0.1';$_SERVER['REQUEST_METHOD']='POST';
require $root.'/wp-load.php';
if(!in_array(wp_get_environment_type(),array('local','development','staging'),true)){fwrite(STDERR,"Disposable staging/development only.\n");exit(2);}
delete_transient('tfv_native_mcp_dcr_rl_'.md5($_SERVER['REMOTE_ADDR']));delete_transient('tfv_native_mcp_dcr_rl_global');
foreach(array('token','revoke') as $fixtureLimiter){delete_transient('tfv_native_mcp_'.$fixtureLimiter.'_rl_'.md5($_SERVER['REMOTE_ADDR']));delete_transient('tfv_native_mcp_'.$fixtureLimiter.'_rl_global');}
use TFV\Studio\Native\Policy;
use TFV\Studio\Native\Gateway;
use TFV\Studio\Native\Engine;
use TFV_Native_MCP\OAuth\Authorization_Endpoint;
$checks=array();function ok($condition,$name,$detail=null){global $checks;$checks[]=array('name'=>$name,'passed'=>(bool)$condition);echo ($condition?'PASS ':'FAIL ').$name.($condition?'':' '.json_encode($detail))."\n";}
wp_set_current_user(1);Engine::schema();
$grant=array('enabled'=>true,'mode'=>'owner-autopilot','sites'=>'*','denied_tools'=>array(),'denied_categories'=>array(),'operations'=>array('read','write'));
update_site_option(Policy::OPTION,array(1=>$grant));
require_once ABSPATH . 'wp-admin/includes/plugin.php';
ok(!is_plugin_active('easy-mcp-ai/easy-mcp-ai.php') && !is_plugin_active_for_network('easy-mcp-ai/easy-mcp-ai.php'),'Easy MCP is inactive during native integration');
$legacyBefore=get_option('easy_mcp_ai_disabled_tools',null);
$legacyPolicyBefore=get_option('easy_mcp_ai_tool_policy',null);
update_option('easy_mcp_ai_disabled_tools',array('wp_list_pages','bad name'));
update_option('easy_mcp_ai_tool_policy',array('choices'=>array('wp_delete_page'=>array('enabled'=>false),'wp_create_page'=>array('enabled'=>true))));
$legacyOff=TFV\Studio\Native\Control_Center::legacy_disabled_tools();
ok(in_array('wp_list_pages',$legacyOff,true)&&in_array('wp_delete_page',$legacyOff,true)&&!in_array('wp_create_page',$legacyOff,true)&&!in_array('bad name',$legacyOff,true),'Legacy import reads only valid explicit denials');
if(null===$legacyBefore){delete_option('easy_mcp_ai_disabled_tools');}else{update_option('easy_mcp_ai_disabled_tools',$legacyBefore);}
if(null===$legacyPolicyBefore){delete_option('easy_mcp_ai_tool_policy');}else{update_option('easy_mcp_ai_tool_policy',$legacyPolicyBefore);}
// Explicit test fixture: enabling TFV abilities here does not change the default.
$testAbilities = array_filter(array_keys(wp_get_abilities()), static function($name){ return 0 === strpos($name, 'tfv-'); });
update_option('tfv_native_mcp_enabled_abilities', array_values(array_unique(array_merge((array)get_option('tfv_native_mcp_enabled_abilities',array()),$testAbilities))));

$reg=new TFV_Native_MCP\Tools\Tool_Registry();$reg->auto_discover();Engine::register_tools($reg);(new TFV_Native_MCP\Tools\Dynamic_Tool_Registrar())->register_to($reg);
$resources=new TFV_Native_MCP\Resources\Resource_Registry();$resources->auto_discover();
$tm=new TFV_Native_MCP\Auth\Token_Manager();$token=$tm->create_token('Native integration',1,array('*'));$tid=$token['id'];
$server=new TFV_Native_MCP\MCP\Server($reg,$resources,$tm);$server->set_request_identity('legacy',1);
function rpc($method,$params=array(),$allowed=null){global $server,$tid;return $server->handle_message(array('jsonrpc'=>'2.0','id'=>1,'method'=>$method,'params'=>$params),$tid,$allowed);}
function calltool($name,$args=array(),$allowed=null){return rpc('tools/call',array('name'=>$name,'arguments'=>$args),$allowed);}
function payload($result){$r=$result['result']??array();if(isset($r['structuredContent']))return $r['structuredContent'];foreach($r['content']??array() as $c){if(($c['type']??'')==='text')return json_decode($c['text'],true);}return $r;}
$init=rpc('initialize',array('protocolVersion'=>'2025-03-26','capabilities'=>new stdClass(),'clientInfo'=>array('name'=>'native-qa','version'=>'1')));ok(isset($init['result']),'MCP initialise',$init);
$defs=$reg->get_all_definitions();ok(count($defs)>100,'Full tool catalogue materialises',count($defs));$missing=array();foreach($defs as $def){if(!in_array('site_id',$def['inputSchema']['required']??array(),true))$missing[]=$def['name'];}ok(!$missing,'Every tool schema requires site_id',$missing);
// Every registered Studio Ability must be reachable through the native
// MCP catalogue, not just listed in a PHP settings screen.
$native_names = array_column( $defs, 'name' );
$registered_studio = array_values( array_filter(
    array_keys( wp_get_abilities() ),
    static function ( $name ) {
        return 0 === strpos( $name, 'tfv-studio/' );
    }
) );
$missing_studio = array();
foreach ( $registered_studio as $ability_name ) {
    $tool_name = 'wp_ability_' . str_replace( array( '/', '-' ), '_', $ability_name );
    if ( ! in_array( $tool_name, $native_names, true ) ) {
        $missing_studio[] = $ability_name;
    }
}
ok( ! $missing_studio, 'Every registered Studio Ability is native-MCP discoverable', $missing_studio );
// Prove the key Studio feature providers actually return data via MCP.
$elements_response = calltool( 'wp_ability_tfv_studio_get_design_elements', array(
    'site_id' => 1,
    'source_site' => 'golge',
) );
$elements_data = payload( $elements_response );
ok( empty( $elements_response['error'] ) && ! empty( $elements_data['elements'] ), 'FuresArt native design-element registry is readable over MCP' );

$studio_capabilities = calltool( 'wp_ability_tfv_studio_get_design_capabilities', array(
    'site_id' => 1,
    'block' => 'tfv/hero',
) );
$capabilities_data = payload( $studio_capabilities );
ok( empty( $studio_capabilities['error'] ) && ! empty( $capabilities_data['blocks']['tfv/hero'] ), 'Nexus MCP returns registered Studio block attributes' );

ok( in_array( 'wp_ability_tfv_studio_preview_design', $native_names, true ), 'Read-only compiler preview is a native MCP tool' );
ok( in_array( 'wp_ability_tfv_studio_compile_design', $native_names, true ), 'Draft-only compiler is a native MCP tool' );

// The preview must work over the real MCP transport without changing posts.
$compiler_document = array(
    'schema' => \TFV\Studio\Design_Compiler::SCHEMA,
    'nodes'  => array(
        array( 'type' => 'heading', 'text' => 'Native MCP compiler check' ),
        array( 'type' => 'paragraph', 'text' => 'Editable WordPress text' ),
    ),
);
$preview = calltool( 'wp_ability_tfv_studio_preview_design', array(
    'site_id' => 1,
    'document' => $compiler_document,
) );
$preview_data = payload( $preview );
ok( empty( $preview['error'] ) && ! empty( $preview_data['ready_for_draft'] ) && false !== strpos( (string) ( $preview_data['markup'] ?? '' ), 'wp:heading' ), 'Native MCP executes read-only compiler preview', $preview_data );

// Source features without native equivalents must never be silently imported.
$compiler_bad_document = $compiler_document;
$compiler_bad_document['dependencies'] = array( 'javascript' => array( '/unmapped.js' ) );
$blocked_preview = calltool( 'wp_ability_tfv_studio_preview_design', array(
    'site_id'  => 1,
    'document' => $compiler_bad_document,
) );
$blocked_data = payload( $blocked_preview );
ok( empty( $blocked_data['ready_for_draft'] ) && ! empty( $blocked_data['report']['blockers'] ), 'Nexus preview fails closed on external JavaScript' );
$status=calltool('tfv_network_status',array('site_id'=>1));ok(!isset($status['error'])&&is_array(get_site_option('tfv_nexus_native_probe')),'Authenticated native status records cutover probe');
$list=calltool('tfv_network_sites',array('site_id'=>1));ok(!isset($list['error']),'List authorised network sites',$list);
$autoload=calltool('performance_analyze_autoload',array('site_id'=>1));$autoloadData=payload($autoload);
ok(($autoloadData['site_id']??0)===1&&($autoloadData['option_count']??0)>0&&isset($autoloadData['bytes'])&&!isset($autoloadData['options']),'Autoload diagnostics returns aggregate counts without option values',$autoload);
$permissions=calltool('security_audit_permissions',array('site_id'=>1));$permissionsData=payload($permissions);
ok(($permissionsData['site_id']??0)===1&&!empty($permissionsData['roles'])&&!empty($permissionsData['scope']),'Permission audit reports role grants and its limitations',$permissions);
$manifest=array('schema'=>'tfv.project-manifest.v1','pages'=>array(array('path'=>'/hotel/','title'=>'Hotel')));
$validated=payload(calltool('project_validate_manifest',array('site_id'=>1,'manifest'=>$manifest)));
ok(!empty($validated['valid'])&&$validated['pages']===1,'Project manifest validates a well-formed page');
$manifest['pages'][]=array('path'=>'/hotel/','title'=>'Duplicate');$manifest['pages'][]=array('path'=>'/../secret/','title'=>'Unsafe');
$invalidManifest=payload(calltool('project_validate_manifest',array('site_id'=>1,'manifest'=>$manifest)));
ok(empty($invalidManifest['valid'])&&count($invalidManifest['errors']??array())>=2,'Project manifest rejects duplicate and traversal paths');
$serp=payload(calltool('seo_serp_preview',array('site_id'=>1,'title'=>'<b>Österreich</b>','description'=>str_repeat('a',161))));
ok(($serp['title']??'')==='Österreich'&&($serp['title_characters']??0)===10&&!empty($serp['description_over_160']),'SERP preview strips markup and counts Unicode characters',$serp);
$missing=calltool('wp_list_pages',array());ok(isset($missing['error']),'Missing site_id rejected',$missing);
$bad=calltool('wp_list_pages',array('site_id'=>'1'));ok(isset($bad['error']),'String site_id rejected');
$unauth=$server->handle_message(array('jsonrpc'=>'2.0','id'=>2,'method'=>'tools/call','params'=>array('name'=>'tfv_network_sites','arguments'=>array('site_id'=>1))),null);ok(isset($unauth['error']),'Unauthenticated call rejected');
$slug='native-qa-'.strtolower(wp_generate_password(6,false));$created=calltool('tfv_network_create_site',array('site_id'=>1,'slug'=>$slug,'title'=>'Native isolation QA'));$data=payload($created);$sid=(int)($data['site_id']??0);ok($sid>1,'Real network site created through MCP',$created);
if(!$sid){file_put_contents(getenv('TFV_NATIVE_REPORT')?:'/tmp/native-report.json',json_encode($checks));exit(1);}
ok(Policy::site_allowed($sid),'New site automatically inherits owner policy');
// Local analysis batch: real Native MCP discovery/authorization.
$analysisNames=array_keys(\TFV\Studio\Native\Local_Analysis::catalogue());
ok(count($analysisNames)===100,'All 100 local analysis operations are declared');
foreach($analysisNames as $analysisName){
    $analysisTool=$reg->get_tool($analysisName);
    ok($analysisTool instanceof \TFV\Studio\Native\Local_Analysis_Tool && $analysisTool->is_read_only_call(array()),'Registered read-only operation: '.$analysisName);
    ok(\TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($analysisName)==='mcp:settings:read','Scoped local operation: '.$analysisName);
}
$analysisInput=array('site_id'=>$sid,'color'=>'#ffffff');
$analysisResult=payload(calltool('colorqa_calculate_relative_luminance',$analysisInput));
ok(($analysisResult['site_id']??0)===$sid&&abs(($analysisResult['result']['luminance']??0)-1)<1e-10,'Local analysis executes under target blog through MCP',$analysisResult);
$analysisDenied=calltool('colorqa_calculate_relative_luminance',$analysisInput,array('wp_list_pages'));
ok(isset($analysisDenied['error'])||!empty($analysisDenied['result']['isError']),'Local analysis rejects unrelated scope');
$analysisInvalid=calltool('colorqa_calculate_relative_luminance',array('site_id'=>$sid,'color'=>'invalid'));
ok(isset($analysisInvalid['error'])||!empty($analysisInvalid['result']['isError']),'Local analysis rejects invalid input');
$analysisNoSite=calltool('colorqa_calculate_relative_luminance',array('color'=>'#ffffff'));
ok(isset($analysisNoSite['error'])||!empty($analysisNoSite['result']['isError']),'Local analysis rejects missing site_id');
foreach(\TFV\Studio\Native\Clone_Tool::OPERATIONS as $cloneName=>$cloneDescription){
    $cloneTool=$reg->get_tool($cloneName);
    ok($cloneTool instanceof \TFV\Studio\Native\Clone_Tool && $cloneTool->is_disabled_by_default(),'Clone operation registered with safe default: '.$cloneName);
    $expectedScope=$cloneName==='clone_capture_site'?'mcp:settings:write':'mcp:settings:read';
    ok(\TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($cloneName)===$expectedScope,'Clone OAuth scope: '.$cloneName);
}

require __DIR__ . '/clone-local-integration.php';
require __DIR__ . '/clone-project-integration.php';

$diagnostics = array('performance_analyze_database','performance_analyze_plugins','performance_audit_cache','seo_audit_site');
foreach ($diagnostics as $name) {
    $tool=$reg->get_tool($name);
    ok($tool && $tool->get_annotations()['readOnlyHint'] && $tool->get_required_capability()==='manage_options','Read-only diagnostic registered: '.$name);
    ok(TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($name)==='mcp:settings:read','Diagnostic OAuth scope: '.$name);
    $response=calltool($name,array('site_id'=>$sid));
    $result=payload($response);
    ok(($result['site_id']??0)===$sid&&!empty($result['scope']),'Diagnostic uses selected blog: '.$name,$response);
    $denied=calltool($name,array('site_id'=>$sid),array('wp_list_pages'));
    ok(isset($denied['error'])||!empty($denied['result']['isError']),'Diagnostic refuses unrelated token scope: '.$name);
}
$db=payload(calltool('performance_analyze_database',array('site_id'=>$sid)));
ok(in_array('posts',array_column($db['tables']??array(),'table'),true)&&!in_array('users',array_column($db['tables']??array(),'table'),true)&&in_array(true,array_column($db['tables']??array(),'available'),true),'Database metadata includes site tables and excludes shared users',$db);
$plugins=payload(calltool('performance_analyze_plugins',array('site_id'=>$sid)));
ok(in_array('tfv-dynamic-studio/tfv-dynamic-studio.php',array_column($plugins['plugins']??array(),'plugin'),true),'Plugin inventory includes network-active Studio',$plugins);
$cache=payload(calltool('performance_audit_cache',array('site_id'=>$sid)));
ok(false===($cache['behavior_tested']??null)&&is_bool($cache['external_object_cache']??null),'Cache report distinguishes configuration from measurement',$cache);
$badAudit=calltool('seo_audit_site',array('site_id'=>$sid,'limit'=>101));
ok(isset($badAudit['error'])||!empty($badAudit['result']['isError']),'SEO audit rejects out-of-range limit',$badAudit);

switch_to_blog($sid);
update_option('WPLANG','de_DE');
$standaloneFixture=wp_insert_post(array('post_type'=>'page','post_title'=>'Standalone audit fixture','post_status'=>'publish','post_content'=>'<!-- wp:paragraph --><p>Standalone page.</p><!-- /wp:paragraph -->'));
$seoTitle='Duplicate SEO fixture '.wp_generate_password(8,false);
$seoOne=wp_insert_post(array('post_type'=>'page','post_title'=>$seoTitle,'post_status'=>'publish','post_content'=>'Text'));
$seoTwo=wp_insert_post(array('post_type'=>'page','post_title'=>$seoTitle,'post_status'=>'publish','post_content'=>''));
$seoPrivate=wp_insert_post(array('post_type'=>'page','post_title'=>$seoTitle,'post_status'=>'private','post_content'=>''));
restore_current_blog();
$seo=payload(calltool('seo_audit_site',array('site_id'=>$sid,'limit'=>100)));
$seoFindings=$seo['findings']??array();
ok(in_array($seoTwo,array_column($seoFindings,'post_id'),true)&&in_array('duplicate_title_in_sample',array_column($seoFindings,'issue'),true)&&in_array('empty_stored_content',array_column($seoFindings,'issue'),true)&&!in_array($seoPrivate,array_column($seoFindings,'post_id'),true),'SEO detects duplicate titles and empty stored content without private page leakage',$seo);
$publishedInventory=\TFV\Studio\Network\Section_Verification::published_page_inventory($sid,1);
ok(is_array($publishedInventory)&&$publishedInventory['total']>=1&&$publishedInventory['page']===1&&!empty($publishedInventory['pages']),'Standalone network site has bounded published-page inventory',$publishedInventory);
$siteContext=payload(calltool('wp_ability_tfv_studio_get_site_context',array('site_id'=>$sid)));
ok(($siteContext['language']??'')==='de_DE','Native Studio context reports the target blog locale',$siteContext['language']??null);
$siteDelivery=payload(calltool('wp_ability_tfv_studio_get_delivery_report',array('site_id'=>$sid,'limit'=>5)));
ok(($siteDelivery['site']['language']??'')==='de_DE','Delivery guide uses target blog locale',$siteDelivery['site']['language']??null);

$siteAbility=calltool('wp_ability_tfv_network_get_site',array('site_id'=>$sid));ok(!isset($siteAbility['error'])&&empty($siteAbility['result']['isError']),'Site-bound WordPress Ability receives declared site_id',$siteAbility);
switch_to_blog($sid);ok(TFV\Studio\Native\Engine::enabled()&&TFV\Studio\MCP\Bridge::available(),'Subsites report the shared native connection without a local server');restore_current_blog();
$marker='Native isolated page '.wp_generate_password(8,false);
$origin=get_current_blog_id();
$page=calltool('wp_create_page',array('site_id'=>$sid,'title'=>$marker,'content'=>'<!-- wp:paragraph --><p>Only in selected site.</p><!-- /wp:paragraph -->','status'=>'draft'));$p=payload($page);$postid=(int)($p['id']??0);ok($postid>0,'Create Gutenberg page on selected site',$page);ok(get_current_blog_id()===$origin,'Site restored after write');
// Deliberately conflicting legacy subsite preferences must not shadow the network policy.
$networkOptionFixtures = array(
    'tfv_native_mcp_disabled_tools' => array( 'wp_list_pages' ),
    'tfv_native_mcp_enabled_tools' => array( 'wp_delete_page' ),
    'tfv_native_mcp_allowed_tool_patterns' => array( 'wp_delete_page' ),
    'tfv_native_mcp_enabled_plugin_groups' => array( 'redirection' ),
    'tfv_native_mcp_disabled_plugin_tools' => array( 'wp_redirection_list' ),
    'tfv_native_mcp_approval_always' => array( 'wp_delete_page' ),
);
foreach ( $networkOptionFixtures as $option => $conflict ) {
    $central = get_option( $option, array() );
    switch_to_blog( $sid );
    update_option( $option, $conflict );
    ok( get_option( $option, array() ) === $central, 'Network tool setting inherited on existing subsite: ' . $option );
    restore_current_blog();
}
$policyBefore=get_option(TFV_Native_MCP\Tools\Tool_Policy::OPTION,null);
TFV_Native_MCP\Tools\Tool_Policy::synchronize(array('wp_list_pages'=>'read','wp_delete_page'=>'destructive','wp_update_custom_css'=>'destructive','wp_replace_in_post'=>'write','wp_ability_tfv_studio_get_status'=>'read'));
$saved=TFV_Native_MCP\Tools\Tool_Policy::save(array('wp_list_pages'=>array('enabled'=>false),'wp_ability_tfv_studio_get_status'=>array('enabled'=>false)));
switch_to_blog($sid);
ok(false===TFV_Native_MCP\Tools\Tool_Policy::enabled_choice('wp_list_pages'),'Network policy denial visible after switch_to_blog');
restore_current_blog();
$centralOff=calltool('wp_list_pages',array('site_id'=>$sid));
ok(true===$saved && isset($centralOff['error']),'Central registry disables tool on a different site for the owner',$centralOff);
$abilityOff=calltool('wp_ability_tfv_studio_get_status',array('site_id'=>$sid));
ok(isset($abilityOff['error']),'Central registry disables an ability on a different site for the owner',$abilityOff);
$offInventory=TFV_Native_MCP\Tools\Switched_Off_Inventory::all($reg);
ok(in_array('wp_ability_tfv_studio_get_status',array_column($offInventory,'name'),true),'Disabled ability appears in the effective tool inventory');
TFV_Native_MCP\Tools\Tool_Policy::save(array('wp_list_pages'=>array('enabled'=>true),'wp_delete_page'=>array('enabled'=>true,'requireApproval'=>true),'wp_update_custom_css'=>array('enabled'=>true,'requireApproval'=>true),'wp_replace_in_post'=>array('enabled'=>true,'requireApproval'=>true)));
switch_to_blog($sid);
ok(true===TFV_Native_MCP\Tools\Tool_Policy::enabled_choice('wp_list_pages'),'Network enable overrides old subsite preference');
ok(true===TFV_Native_MCP\Tools\Tool_Policy::approval_choice('wp_delete_page'),'Central approval choice inherited after blog switch');
restore_current_blog();
$readPage=payload(calltool('wp_get_page',array('site_id'=>$sid,'page_id'=>$postid)));
ok(($readPage['id']??0)===$postid&&strpos($readPage['raw_content']??'','Only in selected site.')!==false&&!isset($readPage['content']),'Page read has nonempty raw markup without MCP envelope key',$readPage);
$readPostFixture=calltool('wp_create_post',array('site_id'=>$sid,'title'=>'Native read contract fixture','content'=>'<!-- wp:paragraph --><p>Post raw contract.</p><!-- /wp:paragraph -->','status'=>'draft'));
$readPostId=(int)(payload($readPostFixture)['id']??0);
$readPost=payload(calltool('wp_get_post',array('site_id'=>$sid,'post_id'=>$readPostId)));
ok($readPostId>0&&($readPost['id']??0)===$readPostId&&strpos($readPost['raw_content']??'','Post raw contract.')!==false&&!isset($readPost['content']),'Post read returns raw content without envelope collision',$readPost);
$settings=payload(calltool('wp_get_site_settings',array('site_id'=>$sid)));
switch_to_blog($sid);$expectedSiteUrl=site_url();restore_current_blog();
ok(($settings['url']??null)===$expectedSiteUrl,'Multisite site-settings URL is populated for selected blog',$settings);
switch_to_blog($sid);$guardBefore=get_option(TFV\Studio\Guard\Editability_Guard::LOG_OPTION,array());TFV\Studio\Guard\Editability_Guard::after_tool_call('wp_create_category',array(),array('status'=>'success','result'=>array('id'=>$postid)));$guardAfter=get_option(TFV\Studio\Guard\Editability_Guard::LOG_OPTION,array());restore_current_blog();
ok($guardBefore===$guardAfter,'Taxonomy ID collision cannot produce false content audit entry');
$skillByName=calltool('wp_get_skill',array('site_id'=>$sid,'name'=>'site-health-review'));
ok(!isset($skillByName['error'])&&empty($skillByName['result']['isError'])&&strpos($skillByName['result']['content'][0]['text']??'','SKILL.md: site-health-review')!==false,'Native-only mirror retains verified bundled skill',$skillByName);
$skillAlias=calltool('wp_get_skill',array('site_id'=>$sid,'name'=>'wordpress/site-health-review'));
ok(!isset($skillAlias['error'])&&empty($skillAlias['result']['isError'])&&strpos($skillAlias['result']['content'][0]['text']??'','SKILL.md: site-health-review')!==false,'Advertised skill path resolves to served skill',$skillAlias);
$templateList=payload(calltool('wp_list_templates',array('site_id'=>$sid,'per_page'=>10)));
$templates=$templateList['templates']??array();
if(!empty($templates[0]['id'])){$templateDetail=payload(calltool('wp_get_template',array('site_id'=>$sid,'template_id'=>$templates[0]['id'])));ok(($templateDetail['id']??null)===$templates[0]['id']&&is_string($templateDetail['raw_content']??null)&&!isset($templateDetail['content']),'Template detail has raw markup outside the MCP envelope',$templateDetail);}
$patternList=payload(calltool('wp_list_patterns',array('site_id'=>$sid,'per_page'=>3)));
$patterns=$patternList['patterns']??array();
if(!empty($patterns[0]['slug'])){$patternDetail=payload(calltool('wp_list_patterns',array('site_id'=>$sid,'slug'=>$patterns[0]['slug'])));ok(($patternDetail['slug']??null)===$patterns[0]['slug']&&is_string($patternDetail['raw_content']??null)&&!isset($patternDetail['content']),'Pattern detail preserves raw markup',$patternDetail);}
$onAgain=calltool('wp_list_pages',array('site_id'=>$sid));
ok(!isset($onAgain['error'])&&empty($onAgain['result']['isError']),'Network re-enable restores real subsite call',$onAgain);
// Real owner writes must not be paused by inherited legacy approval choices.
ok(TFV_Native_MCP\Approvals\Approval_Gate::owner_direct(),'Explicit Network Owner Autopilot selects direct native execution');
$deleteFixture=calltool('wp_create_page',array('site_id'=>$sid,'title'=>'Disposable direct trash fixture','content'=>'','status'=>'draft'));
$deleteId=(int)(payload($deleteFixture)['id']??0);
ok($deleteId>0&&$deleteId!==$postid,'Create separate disposable page for direct delete',$deleteFixture);
$directDelete=$deleteId>0&&$deleteId!==$postid?calltool('wp_delete_page',array('site_id'=>$sid,'page_id'=>$deleteId,'force'=>false)):array();
switch_to_blog($sid);$trashed=$deleteId?get_post($deleteId):null;restore_current_blog();
ok($trashed&&$trashed->post_status==='trash'&&!isset($directDelete['result']['_meta']['tfv-nexus-mcp/approval'])&&!empty(payload($directDelete)['deleted']),'Owner delete executes directly despite legacy requireApproval',$directDelete);
$mainCss=wp_get_custom_css();
$strictCss=calltool('wp_update_custom_css',array('site_id'=>$sid,'css'=>'.qa-strict { color: red; }','mode'=>'replace'));
ok((isset($strictCss['error'])||!empty($strictCss['result']['isError']))&&!isset($strictCss['result']['_meta']['tfv-nexus-mcp/approval']),'Strict editability refuses CSS without asking for manual approval',$strictCss);
switch_to_blog($sid);$oldDesignPriority=get_option(TFV\Studio\Design_Priority::OPTION,null);$designChoice=TFV\Studio\Design_Priority::save(array('design_priority'=>'design-first','confirmation'=>'SET DESIGN PRIORITY design-first'));restore_current_blog();
ok(!is_wp_error($designChoice),'Disposable site explicitly selects design-first');
$cssFixture=str_repeat("/* disposable Nexus CSS regression */\n",1000).".tfv-native-qa-owner-direct { color: #123456; }";
$directCss=calltool('wp_update_custom_css',array('site_id'=>$sid,'css'=>$cssFixture,'mode'=>'replace'));
switch_to_blog($sid);$savedCss=wp_get_custom_css();restore_current_blog();
ok(!isset($directCss['error'])&&empty($directCss['result']['isError'])&&!isset($directCss['result']['_meta']['tfv-nexus-mcp/approval'])&&$savedCss===$cssFixture&&wp_get_custom_css()===$mainCss,'Owner large CSS replacement executes directly and preserves main-site isolation',$directCss);
$invalidCss=calltool('wp_update_custom_css',array('site_id'=>$sid,'css'=>'</style><script>qa</script>','mode'=>'replace'));
switch_to_blog($sid);$cssAfterInvalid=wp_get_custom_css();restore_current_blog();
ok((isset($invalidCss['error'])||!empty($invalidCss['result']['isError']))&&$cssAfterInvalid===$savedCss,'Direct mode still refuses unsafe CSS without changing storage',$invalidCss);
$deniedCss=calltool('wp_update_custom_css',array('site_id'=>$sid,'css'=>'.qa-denied { color: red; }','mode'=>'replace'),array('wp_list_pages'));
switch_to_blog($sid);$cssAfterDenied=wp_get_custom_css();restore_current_blog();
ok((isset($deniedCss['error'])||!empty($deniedCss['result']['isError']))&&$cssAfterDenied===$savedCss,'Direct mode does not expand read-only credential scopes',$deniedCss);
switch_to_blog($sid);if(null===$oldDesignPriority){delete_option(TFV\Studio\Design_Priority::OPTION);}else{update_option(TFV\Studio\Design_Priority::OPTION,$oldDesignPriority);}restore_current_blog();
$directReplace=calltool('wp_replace_in_post',array('site_id'=>$sid,'id'=>$postid,'field'=>'post_content','search'=>'Only in selected site.','replace'=>'Only in selected site. Updated.','expected_count'=>1));
switch_to_blog($sid);$replaced=get_post($postid);restore_current_blog();
ok(!isset($directReplace['error'])&&empty($directReplace['result']['isError'])&&!isset($directReplace['result']['_meta']['tfv-nexus-mcp/approval'])&&$replaced&&strpos($replaced->post_content,'Only in selected site. Updated.')!==false,'Owner content replacement runs without another approval',$directReplace);
if(null===$policyBefore){delete_option(TFV_Native_MCP\Tools\Tool_Policy::OPTION);}else{update_option(TFV_Native_MCP\Tools\Tool_Policy::OPTION,$policyBefore);}
$onInventory=TFV_Native_MCP\Tools\Switched_Off_Inventory::all($reg);
ok(!in_array('wp_ability_tfv_studio_get_status',array_column($onInventory,'name'),true),'Enabled ability is not falsely reported disabled');
switch_to_blog($sid);$local=get_post($postid);restore_current_blog();ok($local&&$local->post_title===$marker,'Selected site holds the page');switch_to_blog($sid);$editability=TFV\Studio\Editability::audit(array('post_id'=>$postid));restore_current_blog();ok(is_array($editability)&&$editability['score']===100,'Native Gutenberg fixture preserves editability score 100',$editability);$main=get_post($postid);ok(!$main||$main->post_title!==$marker,'Main site was not written');
global $wpdb;$mainAudit=$wpdb->get_blog_prefix(1).'tfv_native_mcp_audit_log';$siteAudit=$wpdb->get_blog_prefix($sid).'tfv_native_mcp_audit_log';
$foreign=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $mainAudit WHERE arguments LIKE %s",'%'.$wpdb->esc_like($marker).'%'));
$localAudit=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $siteAudit WHERE arguments LIKE %s",'%'.$wpdb->esc_like($marker).'%'));
ok($foreign===0&&$localAudit>0,'Content-bearing audit records remain isolated in the selected site');
$modern=$server->handle_modern_message(array('jsonrpc'=>'2.0','id'=>900,'method'=>'tasks/get','params'=>array('taskId'=>'other-site')), $tid);ok(isset($modern['error']),'Unverified async task interface is held closed');
$scoped=calltool('wp_create_page',array('site_id'=>$sid,'title'=>'Forbidden scope','content'=>'','status'=>'draft'),array('wp_list_pages'));ok(isset($scoped['error']),'Read token cannot write despite Owner Autopilot',$scoped);
$badSite=calltool('wp_list_pages',array('site_id'=>999999));ok(isset($badSite['error']),'Unknown site rejected');
$exception=Gateway::run(1,array('name'=>'wp_list_pages','arguments'=>array('site_id'=>$sid)),$reg->get_tool('wp_list_pages'),function()use($sid){switch_to_blog(1);throw new Exception('fixture');});ok(isset($exception['error'])&&get_current_blog_id()===$origin,'Exception and nested switch restore original site');
$nested=Gateway::run(1,array('name'=>'wp_list_pages','arguments'=>array('site_id'=>$sid)),$reg->get_tool('wp_list_pages'),function()use($reg){return Gateway::run(1,array('name'=>'wp_list_pages','arguments'=>array('site_id'=>1)),$reg->get_tool('wp_list_pages'),function(){throw new Exception('must never run');});});ok(isset($nested['error'])&&get_current_blog_id()===1,'Nested cross-site call rejected');
$overRestored=false;Gateway::run(1,array('name'=>'wp_list_pages','arguments'=>array('site_id'=>$sid)),$reg->get_tool('wp_list_pages'),function()use($reg,$sid,&$overRestored){Gateway::run(2,array('name'=>'wp_list_pages','arguments'=>array('site_id'=>$sid)),$reg->get_tool('wp_list_pages'),function(){restore_current_blog();restore_current_blog();return array('result'=>array());});$overRestored=get_current_blog_id()===$sid;return array('result'=>array());});ok($overRestored&&get_current_blog_id()===1,'Misbehaving nested handler cannot corrupt caller blog context');
$uid=wp_insert_user(array('user_login'=>'native_delegate_'.strtolower(wp_generate_password(6,false)),'user_pass'=>wp_generate_password(32),'user_email'=>wp_generate_password(8,false).'@example.test'));add_user_to_blog($sid,$uid,'administrator');$grants=array(1=>$grant,$uid=>array_merge($grant,array('mode'=>'delegated','sites'=>array($sid))));update_site_option(Policy::OPTION,$grants);wp_set_current_user($uid);
ok(!Policy::site_allowed(1)&&Policy::site_allowed($sid),'Ordinary admin only sees member/granted sites');$delegated=Policy::authorize(1,'wp_list_pages',array(),$reg->get_tool('wp_list_pages'));ok(is_wp_error($delegated),'Ordinary admin cannot access main site');$network=Policy::authorize($sid,'tfv_network_create_site',array('slug'=>'no','title'=>'No'),$reg->get_tool('tfv_network_create_site'));ok(is_wp_error($network),'Ordinary admin cannot create network site');wp_set_current_user(1);
wp_set_current_user($uid);$sensitiveDiagnostic=calltool('security_audit_permissions',array('site_id'=>$sid));wp_set_current_user(1);ok(isset($sensitiveDiagnostic['error'])||!empty($sensitiveDiagnostic['result']['isError']),'Delegated site admin cannot bypass central settings-tool restrictions');
$grants[1]['denied_tools']=array('wp_list_pages');update_site_option(Policy::OPTION,$grants);$off=calltool('wp_list_pages',array('site_id'=>$sid));ok(isset($off['error']),'Central tool off switch enforced');$grants[1]=$grant;update_site_option(Policy::OPTION,$grants);
$rest=calltool('wp_rest_write',array('site_id'=>1,'route'=>'/tfv-nexus-deploy/v1/install-plugin','body'=>array()));ok(isset($rest['error']),'Generic REST cannot bypass deployment gate');
$critical=Policy::authorize($sid,'wp_delete_page',array('id'=>$postid),$reg->get_tool('wp_delete_page'));ok(true===$critical,'Owner delegation authorizes the operation within existing scope');
ok(TFV\Studio\Native\Deploy_Lock::acquire(),'Atomic deployment lock acquired');ok(!TFV\Studio\Native\Deploy_Lock::acquire(),'Concurrent deployment lock refused');TFV\Studio\Native\Deploy_Lock::release();
$discovery=rest_do_request(new WP_REST_Request('GET','/tfv-nexus-mcp/v1/discovery/oauth-protected-resource'));ok($discovery->get_status()===200,'Real REST OAuth discovery',$discovery->get_data());
$inventory=calltool('tfv_network_tool_inventory',array('site_id'=>$sid,'limit'=>10));$inventoryData=payload($inventory);
ok(($inventoryData['total']??0)>100&&count($inventoryData['tools']??array())===10,'Network Owner can page through the native tool inventory',$inventory);
wp_set_current_user($uid);$inventoryDenied=calltool('tfv_network_tool_inventory',array('site_id'=>$sid));wp_set_current_user(1);
ok(isset($inventoryDenied['error'])||!empty($inventoryDenied['result']['isError']),'Delegated user cannot inspect the network registry');
$register=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/oauth/register');$register->set_header('content-type','application/json');$register->set_body(wp_json_encode(array('client_name'=>'Native integration QA','redirect_uris'=>array('http://127.0.0.1:54321/callback'),'token_endpoint_auth_method'=>'none','grant_types'=>array('authorization_code','refresh_token','urn:ietf:params:oauth:grant-type:device_code'),'response_types'=>array('code'))));$response=rest_do_request($register);$client=$response->get_data();ok($response->get_status()===201&&!empty($client['client_id']),'OAuth dynamic client registration',$client);
if(!empty($client['client_id'])){
 $verifier=str_repeat('a',64);$challenge=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
 $scope='mcp:network:read mcp:posts:read mcp:posts:write';
 $params=array('response_type'=>'code','client_id'=>$client['client_id'],'redirect_uri'=>'http://127.0.0.1:54321/callback','code_challenge'=>$challenge,'code_challenge_method'=>'S256','scope'=>$scope,'state'=>'fixture-state','resource'=>rest_url('tfv-nexus-mcp/v1/mcp'));
 $auth=new Authorization_Endpoint();$get=new WP_REST_Request('GET');$get->set_query_params($params);$screen=$auth->handle_get($get);ok($screen instanceof WP_REST_Response&&$screen->get_status()===200,'OAuth consent renders',$screen instanceof WP_REST_Response?$screen->get_data():$screen);
 $post=new WP_REST_Request('POST');$post->set_body_params(array_merge($params,array('_wpnonce'=>wp_create_nonce(Authorization_Endpoint::consent_nonce_action($client['client_id'],'site')),'scope_sig'=>Authorization_Endpoint::sign_scope($client['client_id'],$scope),'consent_action'=>'approve','access_level'=>'custom','scopes'=>explode(' ',$scope))));$accepted=$auth->handle_post($post);$headers=$accepted instanceof WP_REST_Response?$accepted->get_headers():array();parse_str(parse_url($headers['Location']??'',PHP_URL_QUERY)??'',$q);ok(!empty($q['code'])&&($q['state']??'')==='fixture-state','OAuth exact scoped consent issues authorization code',$accepted instanceof WP_REST_Response?$accepted->get_data():$accepted);
 if(!empty($q['code'])){
  $exchange=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/oauth/token');$exchange->set_body_params(array('grant_type'=>'authorization_code','client_id'=>$client['client_id'],'redirect_uri'=>$params['redirect_uri'],'code'=>$q['code'],'code_verifier'=>$verifier,'resource'=>$params['resource']));$issued=rest_do_request($exchange);$tokens=$issued->get_data();ok(!empty($tokens['access_token']),'OAuth PKCE code exchange',$tokens);
  if(!empty($tokens['access_token'])){
   $validator=new TFV_Native_MCP\OAuth\OAuth_Token_Validator(new TFV_Native_MCP\OAuth\OAuth_Token_Manager());$req=new WP_REST_Request('POST');$req->set_header('authorization','Bearer '.$tokens['access_token']);$identity=$validator->authenticate($req);ok(!is_wp_error($identity)&&in_array('wp_list_pages',$identity['allowed_tools'],true),'OAuth scope validates');
   require __DIR__.'/oauth-lifecycle.php';
   $replay=rest_do_request($exchange);ok($replay->get_status()>=400,'OAuth authorization code cannot be replayed');
  }
 }
}
if(!empty($client['client_id'])){require __DIR__.'/oauth-device.php';}
// Actual REST transport, using a real stored token and its scope checks.
$transport=new TFV_Native_MCP\MCP\Transport($server,$tm);
$request=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/mcp');$request->set_header('content-type','application/json');$request->set_header('accept','application/json');$request->set_header('authorization','Bearer '.$token['raw_token']);$request->set_body(wp_json_encode(array('jsonrpc'=>'2.0','id'=>111,'method'=>'initialize','params'=>array('protocolVersion'=>'2025-03-26','capabilities'=>new stdClass(),'clientInfo'=>array('name'=>'native-wire-qa','version'=>'1')))));
$wire=$transport->handle_post($request);ok($wire instanceof WP_REST_Response&&$wire->get_status()===200,'Real REST transport authenticates stored native token',$wire instanceof WP_REST_Response?$wire->get_data():$wire);
$badRequest=clone $request;$badRequest->set_header('authorization','Bearer invalid');$wireBad=$transport->handle_post($badRequest);ok($wireBad instanceof WP_REST_Response&&$wireBad->get_status()===401,'Real REST transport rejects invalid bearer');wp_set_current_user(1);$server->set_request_identity('legacy',1);
// A nonmember of main can discover tools usable on their authorised subsite.
wp_set_current_user($uid);$server->set_request_identity('legacy',$uid);$visible=TFV_Native_MCP\MCP\Server::available_tools($reg);ok(in_array('wp_create_page',array_column($visible,'name'),true),'Delegated subsite admin discovers tools without main-site membership');wp_set_current_user(1);$server->set_request_identity('legacy',1);
$perSite=get_site_option(Policy::OPTION);$perSite[1]['site_rules']=array($sid=>array('operations'=>array('read'),'denied_tools'=>array(),'denied_categories'=>array()));update_site_option(Policy::OPTION,$perSite);
$siteWrite=calltool('wp_create_page',array('site_id'=>$sid,'title'=>'Denied by site policy','status'=>'draft'));ok(isset($siteWrite['error']),'Per-site read policy overrides global Owner Autopilot writes');
$siteRead=calltool('wp_list_pages',array('site_id'=>$sid));ok(!isset($siteRead['error'])&&empty($siteRead['result']['isError']),'Per-site read policy still permits reads');
$perSite[1]=$grant;update_site_option(Policy::OPTION,$perSite);
wp_set_current_user($uid);ok(TFV_Native_MCP\Auth\Connect_Policy::current_user_can_connect('oauth'),'Enrolled subsite admin can authorise central OAuth without root membership');wp_set_current_user(1);
// Delegation and deny lists remain authoritative independently of approval.
$approvalArgs=array('id'=>$postid);
$approved=Policy::authorize($sid,'wp_delete_page',$approvalArgs,$reg->get_tool('wp_delete_page'));
ok(true===$approved,'Delegation permits an otherwise authorised destructive operation');
$restricted=get_site_option(Policy::OPTION);
$restricted[1]['denied_tools']=array('wp_delete_page');
update_site_option(Policy::OPTION,$restricted);
$blocked=Policy::authorize($sid,'wp_delete_page',$approvalArgs,$reg->get_tool('wp_delete_page'));
ok(is_wp_error($blocked)&&$blocked->get_error_code()==='tfv_native_policy_denied','Explicit tool deny still protects high-impact operations');
$restricted[1]=$grant;
update_site_option(Policy::OPTION,$restricted);
// Both direct bytes and two-step binary uploads stay in the selected site.
$bytes=file_get_contents(TFV_STUDIO_DIR.'assets/demo/inselbucht.jpg');
$uploaded=calltool('wp_upload_media',array('site_id'=>$sid,'filename'=>'native-qa.jpg','content_base64'=>base64_encode($bytes),'title'=>'Native upload QA','alt_text'=>'Disposable landscape'));$image=payload($uploaded);ok(!empty($image['id']),'Real media upload creates attachment in selected site',$uploaded);
$link=calltool('wp_upload_media',array('site_id'=>$sid,'filename'=>'native-binary.jpg','size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes)));$linkData=payload($link);ok(!empty($linkData['upload_id'])&&!empty($linkData['upload_url']),'Binary upload link uses central endpoint',$link);
if(!empty($linkData['upload_id'])){
 parse_str(parse_url($linkData['upload_url'],PHP_URL_QUERY)??'',$uploadQuery);$receiver=new TFV_Native_MCP\Media_Upload\Upload_Route();$received=$receiver->receive($linkData['upload_id'],$uploadQuery['key']??'', $bytes,'image/jpeg');ok($received[0]===200,'Central binary receiver verifies and stores exact bytes',$received);
 $wrongSite=calltool('wp_upload_media',array('site_id'=>1,'filename'=>'native-binary.jpg','upload_id'=>$linkData['upload_id']));ok(isset($wrongSite['error'])||!empty($wrongSite['result']['isError']),'Upload session cannot be finalised on another site');
 $finished=calltool('wp_upload_media',array('site_id'=>$sid,'filename'=>'native-binary.jpg','upload_id'=>$linkData['upload_id']));$finalImage=payload($finished);ok(!empty($finalImage['id']),'Binary upload finalises on original selected site',$finished);
}
$ability=calltool('wp_ability_tfv_studio_get_status',array('site_id'=>$sid));$abilityData=payload($ability);ok(!empty($abilityData['studio']),'Studio WordPress Ability executes through native MCP',$ability);
$themeList=calltool('wp_list_themes',array('site_id'=>$sid));ok(!isset($themeList['error'])&&empty($themeList['result']['isError']),'Native theme catalogue executes',$themeList);
$pluginList=calltool('wp_list_plugins',array('site_id'=>$sid));ok(!isset($pluginList['error'])&&empty($pluginList['result']['isError']),'Native plugin catalogue executes',$pluginList);
$restContent=calltool('wp_rest_read',array('site_id'=>$sid,'route'=>'/wp/v2/pages'));ok(!isset($restContent['error'])&&empty($restContent['result']['isError']),'Allowlisted REST content read executes on selected site',$restContent);
$cliPolicyBefore=get_option(TFV_Native_MCP\Tools\Tool_Policy::OPTION,null);
TFV_Native_MCP\Tools\Tool_Policy::synchronize(array('wp_cli_run'=>'unrestricted'));
TFV_Native_MCP\Tools\Tool_Policy::save(array('wp_cli_run'=>array('enabled'=>false)));
$cli=calltool('wp_cli_run',array('site_id'=>$sid,'command'=>'post list --post_type=page --format=json'));ok(isset($cli['error'])||!empty($cli['result']['isError']),'Explicit network policy keeps WP-CLI off even for the owner',$cli);
if(null===$cliPolicyBefore){delete_option(TFV_Native_MCP\Tools\Tool_Policy::OPTION);}else{update_option(TFV_Native_MCP\Tools\Tool_Policy::OPTION,$cliPolicyBefore);}
$cliBad=calltool('wp_cli_run',array('site_id'=>$sid,'command'=>'eval "echo 1;"'));$cliPayload=payload($cliBad);ok(isset($cliBad['error'])||!empty($cliBad['result']['isError'])||!empty($cliPayload['exit_code']),'Arbitrary CLI eval is rejected',$cliBad);
// Independent legacy and native namespaces can coexist without sharing tokens.
if(is_file(WP_PLUGIN_DIR.'/easy-mcp-ai/easy-mcp-ai.php')){
 require_once WP_PLUGIN_DIR.'/easy-mcp-ai/easy-mcp-ai.php';Easy_MCP_AI\Activator::activate(false,false);
 $legacyTm=new Easy_MCP_AI\Auth\Token_Manager();$legacyToken=$legacyTm->create_token('Disposable legacy',1,array('*'));
 ok(!is_wp_error($legacyToken)&&false===$tm->validate_token($legacyToken['raw_token']),'Native refuses legacy token rather than widening old OAuth grants');
 ok(!is_wp_error($legacyToken)&&false!==$legacyTm->validate_token($legacyToken['raw_token']),'Legacy token remains valid during parallel validation');
 ok(class_exists('Easy_MCP_AI\MCP\Server')&&class_exists('TFV_Native_MCP\MCP\Server'),'Legacy and native classes coexist without namespace collision');
}

$log=Policy::calls($sid);ok(count($log)>0,'Central audit includes target site operations');
require __DIR__.'/resource-isolation.php';
$_GET['actor']=$uid;$_GET['audit_site']=$sid;ob_start();TFV\Studio\Native\Control_Center::render();$control=ob_get_clean();unset($_GET['actor'],$_GET['audit_site']);
ok(strpos($control,'readonly value="'.$uid.'"')!==false&&strpos($control,'name="sites" value="'.$sid.'"')!==false,'Control Center loads the selected actor existing delegation');
ok(strpos($control,'name="audit_site"')!==false&&preg_match('/value="'.$sid.'"\s+selected=/',$control),'Control Center retains selected site audit filter');
$report=array('php'=>PHP_VERSION,'wordpress'=>get_bloginfo('version'),'multisite'=>is_multisite(),'checks'=>$checks,'passed'=>count(array_filter($checks,function($c){return $c['passed'];})),'failed'=>count(array_filter($checks,function($c){return !$c['passed'];})),'limitations'=>array('In-process REST dispatch: no HTTP listener in sandbox',defined('DB_ENGINE')&&DB_ENGINE==='sqlite'?'SQLite adapter':'MySQL/MariaDB driver','Optional external providers not credential-tested'));
file_put_contents(getenv('TFV_NATIVE_REPORT')?:'/tmp/native-report.json',json_encode($report,JSON_PRETTY_PRINT));echo json_encode(array_intersect_key($report,array_flip(array('php','wordpress','passed','failed'))))."\n";exit($report['failed']?1:0);
