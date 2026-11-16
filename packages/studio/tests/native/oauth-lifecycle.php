<?php
// Included by the disposable native runner after real PKCE consent/exchange.
$refresh=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/oauth/token');
$refresh->set_body_params(array('grant_type'=>'refresh_token','client_id'=>$client['client_id'],'refresh_token'=>$tokens['refresh_token'],'resource'=>'https://other.example.test/mcp'));
$wrongResource=rest_do_request($refresh);
ok($wrongResource->get_status()===400,'OAuth refresh rejects another resource');
$refresh->set_body_params(array('grant_type'=>'refresh_token','client_id'=>$client['client_id'],'refresh_token'=>$tokens['refresh_token'],'resource'=>$params['resource'],'scope'=>'mcp'));
$rotation=rest_do_request($refresh);$rotated=$rotation->get_data();
ok($rotation->get_status()===200&&!empty($rotated['refresh_token'])&&$rotated['refresh_token']!==$tokens['refresh_token'],'OAuth refresh rotates the token pair');
ok(isset($rotated['scope'])&&$rotated['scope']===$tokens['scope'],'OAuth refresh cannot expand the consent scope');
$oldIdentity=$validator->authenticate($req);
ok(is_wp_error($oldIdentity),'OAuth rotation invalidates the previous access token');
if(!empty($rotated['access_token'])){
 $rotatedRequest=new WP_REST_Request('POST');$rotatedRequest->set_header('authorization','Bearer '.$rotated['access_token']);
 $rotatedIdentity=$validator->authenticate($rotatedRequest);
 ok(!is_wp_error($rotatedIdentity)&&!in_array('wp_install_plugin',$rotatedIdentity['allowed_tools'],true),'Rotated OAuth token retains restricted tools');
 $revoke=new WP_REST_Request('POST','/tfv-nexus-mcp/v1/oauth/revoke');$revoke->set_body_params(array('client_id'=>$client['client_id'],'token'=>$rotated['access_token'],'token_type_hint'=>'access_token'));
 $revoked=rest_do_request($revoke);
 ok($revoked->get_status()===200&&is_wp_error($validator->authenticate($rotatedRequest)),'OAuth revocation makes access token unusable');
 $refresh->set_body_params(array('grant_type'=>'refresh_token','client_id'=>$client['client_id'],'refresh_token'=>$rotated['refresh_token'],'resource'=>$params['resource']));
 $afterRevoke=rest_do_request($refresh);
 ok($afterRevoke->get_status()>=400,'Revoked OAuth token pair cannot refresh');
}
