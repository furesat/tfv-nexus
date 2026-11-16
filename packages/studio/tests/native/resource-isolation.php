<?php
// Resources must not be an alternate path around tool scopes or network policy.
use TFV\Studio\Native\Policy;
$resourceSite=rpc('resources/read',array('uri'=>'wp://posts/recent','site_id'=>$sid),array('wp_list_posts'));
ok(isset($resourceSite['error']),'Resources reject another site instead of silently reading main site');
$resourceDenied=rpc('resources/read',array('uri'=>'wp://posts/recent'),array('wp_list_pages'));
ok(isset($resourceDenied['error']),'Resource read cannot bypass OAuth tool scope');
$resourceAllowed=rpc('resources/read',array('uri'=>'wp://posts/recent'),array('wp_list_posts'));
ok(!empty($resourceAllowed['result']['contents']),'Resource read works with matching post scope');
$resourceList=rpc('resources/list',array(),array('wp_list_pages'));
ok(!in_array('wp://posts/recent',array_column($resourceList['result']['resources']??array(),'uri'),true),'Resource catalogue excludes ungranted content scopes');
$resourcePolicy=get_site_option(Policy::OPTION);$savedResourcePolicy=$resourcePolicy;
$resourcePolicy[1]['site_rules'][1]=array('denied_tools'=>array('wp_list_posts'));
update_site_option(Policy::OPTION,$resourcePolicy);
$resourceOff=rpc('resources/read',array('uri'=>'wp://posts/recent'),array('wp_list_posts'));
ok(isset($resourceOff['error']),'Per-site disabled tool also disables equivalent resource');
update_site_option(Policy::OPTION,$savedResourcePolicy);
wp_set_current_user($uid);$resourceForeign=rpc('resources/read',array('uri'=>'wp://posts/recent'),array('wp_list_posts'));wp_set_current_user(1);
ok(isset($resourceForeign['error']),'Delegated subsite admin cannot read main-site resources');
