<?php
/** Included by native/run.php, disposable multisite only. No live external HTTP. */
use TFV\Studio\Native\Clone_Local;
$cloneFixturePng=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf5sAAAAASUVORK5CYII=',true);
$cloneFixtureRequests=array();
$cloneFixtureTransport=static function($url,$hosts,$limit,$deadline)use($cloneFixturePng,&$cloneFixtureRequests){
 $cloneFixtureRequests[]=$url;
 $items=array(
  'https://source.example.com/'=>array('text/html','<!doctype html><html><head><title>Fixture &amp; source</title><link rel="stylesheet" href="/style.css"><style>p{color:red}</style></head><body onload="bad()"><header><h1>Authorized source</h1></header><main><p>Editable source paragraph.</p><ol><li>One</li><li>Two</li></ol><img src="/photo.png" onerror="bad()" alt="Fixture image"><img src="/evil.svg"><a href="/about">About</a><a href="https://outside.example.com/">Outside</a><a href="http://127.0.0.1/">Private</a><a href="javascript:bad()">Bad</a><script>window.bad=true</script><iframe src="https://outside.example.com/"></iframe><form action="/submit"><input name="secret"></form><svg><script>alert(1)</script></svg></main></body></html>'),
  'https://source.example.com/about'=>array('text/html','<html><head><title>About</title></head><body><h2>Second page</h2><p>Migration content.</p><a href="/">Home</a></body></html>'),
  'https://source.example.com/style.css'=>array('text/css','body{background:url(https://outside.example.com/tracker)}'),
  'https://source.example.com/photo.png'=>array('image/png',$cloneFixturePng),
  'https://source.example.com/evil.svg'=>array('image/svg+xml','<svg><script>alert(1)</script></svg>'),
 );
 if(!isset($items[$url])||strlen($items[$url][1])>$limit||!in_array('source.example.com',$hosts,true))throw new RuntimeException('Unexpected fixture request.');
 return array('status'=>200,'url'=>$url,'type'=>$items[$url][0],'body'=>$items[$url][1]);
};
switch_to_blog($sid);
try {
 $cloneActor=(int)get_current_user_id();
 $cloneResult=Clone_Local::capture(array('site_id'=>(int)$sid,'actor_id'=>$cloneActor,'url'=>'https://source.example.com/','authorized'=>true,'max_pages'=>2),$cloneFixtureTransport);
 $cloneStored=get_option(Clone_Local::SLOT_PREFIX.'0',null);
} finally {restore_current_blog();}
$cloneId=$cloneResult['job_id']??'';
ok(($cloneResult['backend']??'')==='native-php'&&count($cloneResult['pages']??array())===2&&($cloneResult['asset_count']??0)===2&&($cloneResult['fidelity_verified']??null)===false,'Native PHP captures two fixture pages, CSS and raster image',$cloneResult);
ok(count($cloneFixtureRequests)===5&&!in_array('https://outside.example.com/',$cloneFixtureRequests,true)&&!in_array('http://127.0.0.1/',$cloneFixtureRequests,true),'Capture does not request private or unapproved hosts',$cloneFixtureRequests);
ok(is_array($cloneStored)&&$cloneStored['actor_id']===$cloneActor&&$cloneStored['site_id']===$sid&&get_option(Clone_Local::SLOT_PREFIX.'0',null)===null,'Archive stored only in selected site private option');
$cloneZip=base64_decode($cloneStored['archive_b64']??'',true);
$cloneTemp=tempnam(sys_get_temp_dir(),'tfv-zip-fixture-');
file_put_contents($cloneTemp,$cloneZip);
$cloneArchive=new ZipArchive();
$cloneOpened=$cloneArchive->open($cloneTemp)===true;
ok($cloneOpened,'Native PHP ZIP opens using independent ZipArchive');
if($cloneOpened){
 $cloneManifest=json_decode($cloneArchive->getFromName('manifest.json'),true);
 $cloneFirst=$cloneArchive->getFromName($cloneManifest['pages'][0]['path']);
 $cloneSecond=basename($cloneManifest['pages'][1]['path']);
 $cloneImage=array_values(array_filter($cloneManifest['assets'],static function($a){return $a['kind']==='image';}))[0];
 ok(strpos($cloneFirst,'Editable source paragraph.')!==false&&strpos($cloneFirst,'href="'.$cloneSecond.'"')!==false&&strpos($cloneFirst,'src="../'.$cloneImage['path'].'"')!==false,'Snapshot contains sanitized structural HTML, local link and verified image');
 ok(stripos($cloneFirst,'<script')===false&&stripos($cloneFirst,'<iframe')===false&&stripos($cloneFirst,'<form')===false&&stripos($cloneFirst,'onload=')===false&&stripos($cloneFirst,'onerror=')===false&&stripos($cloneFirst,'javascript:')===false&&stripos($cloneFirst,'outside.example.com')===false&&stripos($cloneFirst,'127.0.0.1')===false,'Active elements, event handlers and external references are absent');
 ok($cloneArchive->getFromName($cloneImage['path'])===$cloneFixturePng,'Raster bytes retained exactly');
 $cloneCss=array_values(array_filter($cloneManifest['assets'],static function($a){return $a['kind']==='css';}))[0];
 ok(substr($cloneCss['path'],-8)==='.css.txt'&&strpos($cloneArchive->getFromName($cloneCss['path']),'tracker')!==false&&strpos($cloneFirst,'stylesheet')===false,'CSS captured as inert evidence, not executed');
 $cloneArchive->close();
}
unlink($cloneTemp);
$cloneRead=payload(calltool('clone_get_report',array('site_id'=>$sid,'job_id'=>$cloneId)));
ok(($cloneRead['job_id']??'')===$cloneId&&($cloneRead['backend']??'')==='native-php','MCP report reads native private job',$cloneRead);
$cloneVerify=payload(calltool('clone_verify_archive',array('site_id'=>$sid,'job_id'=>$cloneId)));
ok(($cloneVerify['valid']??false)===true&&($cloneVerify['sha256']??'')===$cloneStored['archive_sha256'],'MCP archive verifies exact stored bytes',$cloneVerify);
$clonePage=payload(calltool('clone_inspect_page',array('site_id'=>$sid,'job_id'=>$cloneId,'page_index'=>0,'limit'=>25)));
ok(($clonePage['total_items']??0)>=4&&in_array('heading',array_column($clonePage['items']??array(),'kind'),true)&&in_array('paragraph',array_column($clonePage['items']??array(),'kind'),true),'MCP page inspection exposes semantic items',$clonePage);
$clonePreview=payload(calltool('clone_preview_gutenberg',array('site_id'=>$sid,'job_id'=>$cloneId,'page_index'=>0)));
ok(strpos($clonePreview['raw_content']??'','wp:heading')!==false&&strpos($clonePreview['raw_content']??'','Editable source paragraph.')!==false&&strpos($clonePreview['raw_content']??'','wp:list-item')!==false&&($clonePreview['published']??null)===false&&!empty($clonePreview['missing_assets']),'MCP Gutenberg preview is editable, excludes unmapped images and does not publish',$clonePreview);
foreach(array(
 array('clone_get_report',array('site_id'=>1,'job_id'=>$cloneId),null,'Different site cannot read job'),
 array('clone_get_report',array('site_id'=>$sid,'job_id'=>$cloneId),array('wp_list_pages'),'Unrelated scope cannot read job'),
 array('clone_capture_site',array('site_id'=>$sid,'url'=>'https://source.example.com/','authorized'=>false),null,'Capture refuses absent authorization'),
 array('clone_capture_site',array('site_id'=>$sid,'url'=>'https://127.0.0.1/','authorized'=>true),null,'Native fallback rejects loopback before network'),
 array('clone_inspect_page',array('site_id'=>$sid,'job_id'=>$cloneId,'page_index'=>39),null,'Page index checked'),
 array('clone_verify_archive',array('site_id'=>$sid,'job_id'=>'../../secret'),null,'Invalid job path rejected'),
) as $cloneBad){
 $cloneBadResult=calltool($cloneBad[0],$cloneBad[1],$cloneBad[2]);
 ok(isset($cloneBadResult['error'])||!empty($cloneBadResult['result']['isError']),$cloneBad[3],$cloneBadResult);
}
switch_to_blog($sid);
try {
 $cloneWrongActor=false;
 try{Clone_Local::dispatch('report',array('site_id'=>(int)$sid,'actor_id'=>$cloneActor+1,'job_id'=>$cloneId));}catch(RuntimeException $e){$cloneWrongActor=true;}
 ok($cloneWrongActor,'Explicit actor binding refuses mismatched actor');
 $cloneCorrupt=$cloneStored;$cloneCorrupt['archive_b64']=base64_encode('changed');
 update_option(Clone_Local::SLOT_PREFIX.'0',$cloneCorrupt,false);
}finally{restore_current_blog();}
$cloneBadHash=payload(calltool('clone_verify_archive',array('site_id'=>$sid,'job_id'=>$cloneId)));
ok(($cloneBadHash['valid']??null)===false,'Archive corruption detected',$cloneBadHash);
switch_to_blog($sid);
delete_option(Clone_Local::SLOT_PREFIX.'0');
restore_current_blog();
