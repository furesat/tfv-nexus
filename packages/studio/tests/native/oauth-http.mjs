// Browser consent + real HTTP PKCE exchange, scoped MCP call, refresh and revoke.
import {randomBytes,createHash} from 'node:crypto';
import fs from 'node:fs';
export async function validateOAuth(page,base,namespace='tfv-nexus-mcp'){
 const checks=[];const check=(ok,name)=>{checks.push({name,passed:!!ok});console.log(`${ok?'PASS':'FAIL'} ${name}`);if(!ok)throw Error(name);};
 const resource=base+'/wp-json/'+namespace+'/v1/mcp';
 const challengeResponse=await page.request.post(resource,{headers:{Accept:'application/json'},data:{jsonrpc:'2.0',id:1,method:'initialize',params:{}}});
 const pointer=/resource_metadata="([^"]+)"/.exec(challengeResponse.headers()['www-authenticate']||'')?.[1];
 check(challengeResponse.status()===401&&!!pointer,'HTTP OAuth challenge advertises resource discovery for '+namespace);
 const protectedResponse=await page.request.get(pointer);const protectedMetadata=await protectedResponse.json();
 const issuer=new URL(protectedMetadata.authorization_servers[0]);
 const discovery=await page.request.get(issuer.origin+'/.well-known/oauth-authorization-server'+issuer.pathname.replace(/\/$/,''));
 const metadata=await discovery.json();check(discovery.ok()&&!!metadata.authorization_endpoint,'HTTP OAuth issuer discovery');
 const callback=base+'/native-oauth-callback';
 const registration=await page.request.post(metadata.registration_endpoint,{data:{client_name:'Disposable browser PKCE QA',redirect_uris:[callback],token_endpoint_auth_method:'none',grant_types:['authorization_code','refresh_token'],response_types:['code']}});
 const client=await registration.json();check(registration.status()===201&&!!client.client_id,'HTTP OAuth dynamic client registration');
 const verifier=randomBytes(48).toString('base64url');const challenge=createHash('sha256').update(verifier).digest('base64url');
 const state=randomBytes(24).toString('hex');
 const authorize=new URL(metadata.authorization_endpoint);authorize.search=new URLSearchParams({response_type:'code',client_id:client.client_id,redirect_uri:callback,code_challenge:challenge,code_challenge_method:'S256',scope:'mcp:posts:read',state,resource}).toString();
 await page.goto(authorize.toString(),{waitUntil:'domcontentloaded'});
 await page.locator('button[name="consent_action"][value="approve"]').waitFor();
 check(await page.locator('input[name="scope_sig"]').count()===1,'HTTP OAuth browser renders signed scoped consent');
 await Promise.all([page.waitForURL(callback+'**',{waitUntil:'domcontentloaded'}),page.locator('button[name="consent_action"][value="approve"]').click()]);
 const result=new URL(page.url());check(result.searchParams.get('state')===state&&!!result.searchParams.get('code'),'HTTP OAuth browser approval returns bound authorization code');
 const exchanged=await page.request.post(metadata.token_endpoint,{form:{grant_type:'authorization_code',client_id:client.client_id,redirect_uri:callback,code:result.searchParams.get('code'),code_verifier:verifier,resource}});
 const tokens=await exchanged.json();check(exchanged.ok()&&!!tokens.access_token,'HTTP OAuth PKCE exchange succeeds');
 async function mcp(token,method,params){return page.request.post(resource,{headers:{Authorization:`Bearer ${token}`,Accept:'application/json'},data:{jsonrpc:'2.0',id:1,method,params}});}
 const init=await mcp(tokens.access_token,'initialize',{protocolVersion:'2025-03-26',capabilities:{},clientInfo:{name:'browser-oauth-qa',version:'1'}});
 check(init.ok()&&!!(await init.json()).result,'HTTP OAuth token authenticates MCP');
 const denied=await mcp(tokens.access_token,'tools/call',{name:'wp_create_page',arguments:{site_id:1,title:'Must be refused',status:'draft'}});const refusal=await denied.json();
 check(!!refusal.error||!!refusal.result?.isError,'HTTP OAuth read scope cannot create content');
 if(namespace==='easy-mcp-ai'){
  fs.writeFileSync('/tmp/native-legacy-oauth-http-report.json',JSON.stringify({checks,passed:checks.length,failed:0,transport:'Legacy OAuth remains active alongside native OAuth; legacy refresh/revoke not modified'},null,2));
  return {token:tokens.access_token,resource};
 }
 const refreshed=await page.request.post(metadata.token_endpoint,{form:{grant_type:'refresh_token',client_id:client.client_id,refresh_token:tokens.refresh_token,resource}});const rotated=await refreshed.json();
 check(refreshed.ok()&&!!rotated.access_token&&rotated.refresh_token!==tokens.refresh_token&&rotated.scope===tokens.scope,'HTTP OAuth rotates tokens without widening scope');
 const stale=await mcp(tokens.access_token,'initialize',{});check(stale.status()===401,'HTTP OAuth old access token stops working after rotation');
 const revoked=await page.request.post(metadata.revocation_endpoint||base+'/wp-json/tfv-nexus-mcp/v1/oauth/revoke',{form:{client_id:client.client_id,token:rotated.access_token,token_type_hint:'access_token'}});
 const after=await mcp(rotated.access_token,'initialize',{});check(revoked.ok()&&after.status()===401,'HTTP OAuth revocation stops MCP access');
 fs.writeFileSync('/tmp/native-'+namespace+'-oauth-http-report.json',JSON.stringify({checks,passed:checks.length,failed:0,transport:'Real HTTP and browser consent on disposable WordPress'},null,2));
}
