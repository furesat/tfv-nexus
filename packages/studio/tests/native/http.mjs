// Actual HTTP discovery, bearer authentication and selected-site content isolation.
import fs from 'node:fs';
const fixture=JSON.parse(fs.readFileSync(process.env.TFV_HTTP_FIXTURE||'/tmp/native-http-fixture.json','utf8'));
const endpoint=fixture.base+'/wp-json/tfv-nexus-mcp/v1/mcp';
const checks=[];
function check(ok,name){checks.push({name,passed:!!ok});console.log(`${ok?'PASS':'FAIL'} ${name}`);}
let id=0;
async function rpc(method,params={},token=fixture.token){
 const response=await fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json, text/event-stream',Authorization:`Bearer ${token}`},body:JSON.stringify({jsonrpc:'2.0',id:++id,method,params})});
 const text=await response.text();const event=text.split('\n').find(line=>line.startsWith('data:'));
 const body=text.trim().startsWith('{')?JSON.parse(text):event?JSON.parse(event.slice(5)):{};
 return {response,body};
}
function data(body){if(body.result?.structuredContent)return body.result.structuredContent;try{return JSON.parse(body.result?.content?.find(x=>x.type==='text')?.text||'{}');}catch{return {};}}
const discovery=await fetch(fixture.base+'/wp-json/tfv-nexus-mcp/v1/discovery/oauth-protected-resource');
const metadata=await discovery.json();check(discovery.ok&&metadata.resource===endpoint&&metadata.authorization_servers?.[0]===endpoint,'HTTP OAuth resource discovery identifies an independent native issuer');
const legacyDiscovery=await fetch(fixture.base+'/.well-known/oauth-protected-resource');
const legacyMetadata=await legacyDiscovery.json();check(legacyDiscovery.ok&&legacyMetadata.resource===fixture.base+'/wp-json/easy-mcp-ai/v1/mcp','Parallel legacy root OAuth discovery remains unchanged');
const canonical=await fetch(fixture.base+'/.well-known/oauth-protected-resource/wp-json/tfv-nexus-mcp/v1/mcp');
const canonicalMetadata=await canonical.json();check(canonical.ok&&canonicalMetadata.authorization_servers?.[0]===endpoint,'Native canonical discovery cannot select the legacy OAuth issuer');
const invalid=await rpc('initialize',{},'invalid');check(invalid.response.status===401,'HTTP invalid bearer is rejected');
const init=await rpc('initialize',{protocolVersion:'2025-03-26',capabilities:{},clientInfo:{name:'native-http-qa',version:'1'}});check(init.response.ok&&!!init.body.result,'HTTP MCP initialise authenticates');
const catalogue=await rpc('tools/list');const tools=catalogue.body.result?.tools||[];
check(tools.some(t=>t.name==='tfv_network_sites'),'HTTP MCP discovers network tools');
check(tools.length>100&&tools.every(t=>t.inputSchema.required?.includes('site_id')),'HTTP catalogue requires site selection');
const missing=await rpc('tools/call',{name:'wp_list_pages',arguments:{}});check(!!missing.body.error||!!missing.body.result?.isError,'HTTP calls cannot omit site_id');
const title='HTTP isolated '+crypto.randomUUID();
const created=await rpc('tools/call',{name:'wp_create_page',arguments:{site_id:fixture.site_id,title,content:'<!-- wp:paragraph --><p>HTTP QA</p><!-- /wp:paragraph -->',status:'draft'}});
const page=data(created.body);check(!!page.id,'HTTP MCP creates selected-site draft');
const selected=await rpc('tools/call',{name:'wp_list_pages',arguments:{site_id:fixture.site_id,search:title,status:'draft'}});
check(JSON.stringify(data(selected.body)).includes(title),'HTTP selected site returns its own content');
const root=await rpc('tools/call',{name:'wp_list_pages',arguments:{site_id:1,search:title,status:'draft'}});
check(!JSON.stringify(data(root.body)).includes(title),'HTTP main site remains isolated from selected-site content');
const report={checks,passed:checks.filter(x=>x.passed).length,failed:checks.filter(x=>!x.passed).length,transport:'Real HTTP to disposable WordPress MySQL Multisite'};
fs.writeFileSync('/tmp/native-http-report.json',JSON.stringify(report,null,2));
if(report.failed)process.exitCode=1;
