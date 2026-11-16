<?php
// Real device REST and browser consent handlers in the disposable native runner.
use TFV_Native_MCP\OAuth\Device_Authorization;
use TFV_Native_MCP\OAuth\Device_Verification;
delete_transient('tfv_native_mcp_device_rl_'.md5($_SERVER['REMOTE_ADDR']));
delete_transient('tfv_native_mcp_device_rl_global');
$deviceRequest=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/oauth/device');
$deviceRequest->set_body_params(array('client_id'=>$client['client_id'],'scope'=>'mcp:posts:read','resource'=>rest_url('tfv-nexus-mcp/v1/mcp')));
$deviceResponse=rest_do_request($deviceRequest);$device=$deviceResponse->get_data();
ok($deviceResponse->get_status()===200&&!empty($device['user_code'])&&!empty($device['device_code']),'OAuth device authorization issues user and device codes');
if(!empty($device['device_code'])){
 $poll=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/oauth/token');
 $poll->set_body_params(array('grant_type'=>Device_Authorization::GRANT_TYPE,'client_id'=>$client['client_id'],'device_code'=>$device['device_code']));
 $pending=rest_do_request($poll);$pendingData=$pending->get_data();
 ok(($pendingData['error']??'')==='authorization_pending','OAuth device cannot mint tokens before consent');
 $fast=rest_do_request($poll);$fastData=$fast->get_data();
 ok(($fastData['error']??'')==='slow_down','OAuth device enforces polling interval');
 $normalized=Device_Authorization::normalize_user_code($device['user_code']);
 $verify=new Device_Verification();$decision=new WP_REST_Request('POST');
 $decision->set_body_params(array('device_action'=>'decide','user_code'=>$device['user_code'],'consent_action'=>'approve','access_level'=>'custom','scopes'=>array('mcp:posts:read')));
 $noNonce=$verify->handle_post($decision);
 ok(is_wp_error($noNonce),'OAuth device approval refuses missing browser nonce');
 $decision->set_body_params(array_merge($decision->get_body_params(),array('_wpnonce'=>wp_create_nonce('tfv_native_mcp_oauth_device_decide_'.$normalized))));
 $approved=$verify->handle_post($decision);$row=Device_Authorization::find_by_device_code($device['device_code']);
 ok($approved instanceof WP_REST_Response&&$row->status===Device_Authorization::STATUS_APPROVED,'OAuth device browser handler records scoped consent');
 // Advance the disposable polling fixture without sleeping or changing production policy.
 $wpdb->update(Device_Authorization::table(),array('last_polled_at'=>gmdate('Y-m-d H:i:s',time()-10)),array('id'=>$row->id));
 $redeemed=rest_do_request($poll);$deviceTokens=$redeemed->get_data();
 ok($redeemed->get_status()===200&&!empty($deviceTokens['access_token'])&&$deviceTokens['scope']==='mcp:posts:read','OAuth device redeems only its approved scopes');
 $again=rest_do_request($poll);$againData=$again->get_data();
 ok(($againData['error']??'')==='invalid_grant','OAuth device code is consumed once');
 if(!empty($deviceTokens['access_token'])){
  $deviceBearer=new WP_REST_Request('POST');$deviceBearer->set_header('authorization','Bearer '.$deviceTokens['access_token']);
  $deviceIdentity=$validator->authenticate($deviceBearer);
  ok(!is_wp_error($deviceIdentity)&&in_array('wp_list_pages',$deviceIdentity['allowed_tools'],true)&&!in_array('wp_create_page',$deviceIdentity['allowed_tools'],true),'OAuth device token cannot write with read-only consent');
 }
}
