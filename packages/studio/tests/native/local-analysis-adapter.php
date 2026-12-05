<?php
/** Standalone adapter contract test; actual WordPress integration is separate. */
define( 'ABSPATH', __DIR__ . '/' );
$native = __DIR__ . '/../../includes/native/';
require $native . 'vendor/includes/tools/class-base-tool.php';
require $native . 'vendor/includes/class-config.php';
require $native . 'vendor/includes/privileged/class-privileged-groups.php';
require $native . 'vendor/includes/oauth/class-scope-map.php';
require $native . 'class-gateway.php';
require $native . 'class-network-tool.php';
require $native . 'class-local-analysis.php';
require $native . 'class-local-analysis-tool.php';
require $native . 'class-clone-tool.php';
require $native . 'class-clone-project-tool.php';
require $native . 'class-engine.php';
if ( is_file( $native . 'class-site-diagnostic-tool.php' ) ) { require $native . 'class-site-diagnostic-tool.php'; }
function get_option( $key, $default = false ) { return $default; }
function current_user_can( $cap ) { return $GLOBALS['fixture_owner']; }
function is_multisite() { return true; }
function is_super_admin( $uid ) { return $GLOBALS['fixture_owner']; }
function get_current_user_id() { return 1; }
function get_current_blog_id() { return 22; }
function wp_json_encode( $v ) { return json_encode( $v ); }
$GLOBALS['fixture_owner'] = true;
$registry = new class {
    public $tools = array();
    public function register( $tool ) { $name=$tool->get_name(); if (isset($this->tools[$name])) throw new RuntimeException('Duplicate name: '.$name); $this->tools[$name]=$tool; }
};
\TFV\Studio\Native\Engine::register_tools($registry);
$specs=\TFV\Studio\Native\Local_Analysis::catalogue();
if(count($specs)!==100)throw new RuntimeException('Expected exactly 100 tools.');
$checks=0;
foreach(\TFV\Studio\Native\Clone_Tool::OPERATIONS as $cloneName=>$description){if(!isset($registry->tools[$cloneName])||!$registry->tools[$cloneName] instanceof \TFV\Studio\Native\Clone_Tool)throw new RuntimeException('Missing registered clone tool: '.$cloneName);$checks++;}
foreach(\TFV\Studio\Native\Clone_Project_Tool::OPERATIONS as $name=>$description){
    $tool=$registry->tools[$name]??null;
    $read=in_array($name,array('clone_project_status','clone_project_verify'),true);
    if(!$tool instanceof \TFV\Studio\Native\Clone_Project_Tool)throw new RuntimeException('Missing registered project adapter: '.$name);
    if($tool->is_read_only_call(array())!==$read||!$tool->is_disabled_by_default())throw new RuntimeException('Incorrect project policy: '.$name);
    if(\TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($name)!==($read?'mcp:settings:read':'mcp:settings:write'))throw new RuntimeException('Incorrect project scope: '.$name);
    $checks+=3;
}
foreach($specs as $name=>$spec){
    $tool=$registry->tools[$name]??null;
    if(!$tool instanceof \TFV\Studio\Native\Local_Analysis_Tool)throw new RuntimeException('Missing registered adapter: '.$name);
    $def=$tool->get_definition();
    if(!in_array('site_id',$def['inputSchema']['required'],true)||$def['inputSchema']['properties']['site_id']['type']!=='integer')throw new RuntimeException('Missing target site schema: '.$name);
    if(!$tool->is_read_only_call(array())||$tool->get_required_capability()!=='manage_options'||$tool->get_category()!=='settings')throw new RuntimeException('Incorrect capability: '.$name);
    if(\TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($name)!=='mcp:settings:read')throw new RuntimeException('Incorrect scope: '.$name);
    if($tool->get_redacted_arguments()!==array_keys($spec['fields']))throw new RuntimeException('Incorrect redaction: '.$name);
    $GLOBALS['fixture_owner']=false;
    try{$tool->execute(array());throw new LogicException('Unauthorized call succeeded: '.$name);}catch(RuntimeException $e){if($e instanceof LogicException)throw $e;}
    $GLOBALS['fixture_owner']=true;
    $checks+=6;
}
$result=$registry->tools['colorqa_calculate_relative_luminance']->execute(array('color'=>'#ffffff'));
if($result['site_id']!==22||abs($result['result']['luminance']-1)>1e-10)throw new RuntimeException('Adapter call failed.');
$checks++;
echo json_encode(array('tools'=>count($specs),'adapter_checks'=>$checks,'failed'=>0))."\n";
