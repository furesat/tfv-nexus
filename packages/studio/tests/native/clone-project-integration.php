<?php
/** Disposable real WordPress project lifecycle, interruption and site isolation tests. */
use TFV\Studio\Native\Clone_Project;
use TFV\Studio\Native\Clone_Project_Tool;
use TFV\Studio\Native\Clone_Local;

foreach (Clone_Project_Tool::OPERATIONS as $projectName=>$projectDescription) {
 $projectTool=$reg->get_tool($projectName);
 $projectRead=in_array($projectName,array('clone_project_status','clone_project_verify'),true);
 ok($projectTool instanceof Clone_Project_Tool && $projectTool->is_disabled_by_default() && $projectTool->is_read_only_call(array())===$projectRead,'Project tool contract: '.$projectName);
 ok(\TFV_Native_MCP\OAuth\Scope_Map::scope_for_tool($projectName)===($projectRead?'mcp:settings:read':'mcp:settings:write'),'Project OAuth scope: '.$projectName);
}
$projectPng=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf5sAAAAASUVORK5CYII=',true);
$projectRequests=array();
$projectTransport=static function($url,$hosts,$limit,$deadline)use($projectPng,&$projectRequests){
 $projectRequests[]=$url;
 $path=parse_url($url,PHP_URL_PATH);
 if($path==='/photo.png')return array('status'=>200,'url'=>$url,'type'=>'image/png','body'=>$projectPng);
 if(!preg_match('#^/(?:p[1-5]/)?$#D',$path))throw new RuntimeException('Unexpected fixture request.');
 $n=$path==='/'?1:(int)substr($path,2,1);
 $next=$n<5?'<a href="/p'.($n+1).'/">Next</a>':'<a href="/">Home</a>';
 $html='<html><head><title>Project '.$n.'</title></head><body><main><h1>Page '.$n.'</h1><p>Editable project content '.$n.'</p><img src="/photo.png" alt="Photo">'.$next.'<a href="https://outside.example.com/">Outside</a><script>window.bad=true</script></main></body></html>';
 return array('status'=>200,'url'=>$url,'type'=>'text/html','body'=>$html);
};
$projectStartArgs=array('site_id'=>$sid,'url'=>'https://project.example.com/','authorized'=>true,'max_pages'=>500);
$projectRoot=calltool('clone_project_start',array('site_id'=>1)+$projectStartArgs);
ok(isset($projectRoot['error'])||!empty($projectRoot['result']['isError']),'Main site cannot be clone destination');
switch_to_blog($sid);
$projectOldPublic=get_option('blog_public');
update_option('blog_public','0');
restore_current_blog();
$projectUnauthorized=calltool('clone_project_start',array('authorized'=>false)+$projectStartArgs);
ok(isset($projectUnauthorized['error'])||!empty($projectUnauthorized['result']['isError']),'Explicit project authorization required');
$projectForeignSeed=calltool('clone_project_start',$projectStartArgs+array('seed_urls'=>array('https://outside.example.com/')));
ok(isset($projectForeignSeed['error'])||!empty($projectForeignSeed['result']['isError']),'Explicit unapproved seed refused');
$project=payload(calltool('clone_project_start',$projectStartArgs));
$projectId=$project['project_id']??'';
ok(strlen($projectId)===32&&($project['counts']['queued']??0)===1&&($project['max_pages']??0)===500,'MCP starts durable 500-page queue',$project);
$projectRecovered=payload(calltool('clone_project_status',array('site_id'=>$sid)));
ok(($projectRecovered['project_id']??'')===$projectId,'Owner can recover current project ID without remembering it',$projectRecovered);
$projectSeed=payload(calltool('clone_project_enqueue',array('site_id'=>$sid,'project_id'=>$projectId,'seed_urls'=>array('https://project.example.com/'))));
ok(($projectSeed['discovered']??0)===1,'Enqueue deduplicates already queued source',$projectSeed);
$projectDup=calltool('clone_project_start',$projectStartArgs);
ok(isset($projectDup['error'])||!empty($projectDup['result']['isError']),'Second active project refused without deleting first');
$projectDenied=calltool('clone_project_status',array('site_id'=>$sid,'project_id'=>$projectId),array('wp_list_pages'));
ok(isset($projectDenied['error'])||!empty($projectDenied['result']['isError']),'Project status denies unrelated OAuth scope');
$projectForeign=calltool('clone_project_status',array('site_id'=>1,'project_id'=>$projectId));
ok(isset($projectForeign['error'])||!empty($projectForeign['result']['isError']),'Project checkpoint isolated by destination site');
switch_to_blog($sid);
try {
 // Exhaust all three legacy slots; project capture must remain independent.
 for($j=0;$j<Clone_Local::SLOTS;$j++)update_option(Clone_Local::SLOT_PREFIX.$j,array('created'=>time(),'fixture'=>true),false);
 $projectCapture=Clone_Project::execute('step',array('project_id'=>$projectId),$projectTransport);
 ok(($projectCapture['counts']['captured']??0)===1&&($projectCapture['counts']['queued']??0)===1,'Project capture checkpoints next link with all legacy snapshot slots occupied',$projectCapture);
 $projectAfterCapture=get_option(Clone_Project::OPTION);
 // A transfer can succeed while the checkpoint is lost. Replaying the same
 // checkpoint must find the original attachment, then the original page.
 restore_current_blog();
 $projectAssetStep=payload(calltool('clone_project_step',array('site_id'=>$sid,'project_id'=>$projectId)));
 switch_to_blog($sid);
 $projectAfterAsset=get_option(Clone_Project::OPTION);
 $projectMediaIds=array_values($projectAfterAsset['active']['map']??array());
 ok(count($projectMediaIds)===1&&wp_attachment_is_image($projectMediaIds[0]),'Verified captured PNG imported through WordPress media API',$projectAssetStep);
 update_option(Clone_Project::OPTION,$projectAfterCapture,false);
 Clone_Project::execute('step',array('project_id'=>$projectId));
 $projectAssetReplay=get_option(Clone_Project::OPTION);
 ok(array_values($projectAssetReplay['active']['map']??array())===$projectMediaIds,'Interrupted asset checkpoint reuses original attachment');
 $projectBeforeDraft=get_option(Clone_Project::OPTION);
 restore_current_blog();
 $projectFirst=payload(calltool('clone_project_step',array('site_id'=>$sid,'project_id'=>$projectId)));
 switch_to_blog($sid);
 $projectAfterDraft=get_option(Clone_Project::OPTION);
 $projectFirstRows=array_values($projectAfterDraft['rows']);
 $projectFirstId=(int)($projectFirstRows[0]['post_id']??0);
 ok($projectFirstId>0&&get_post_status($projectFirstId)==='draft'&&strpos(get_post($projectFirstId)->post_content,'wp:image')!==false,'Draft transfer contains editable blocks and mapped image',$projectFirst);
 update_option(Clone_Project::OPTION,$projectBeforeDraft,false);
 Clone_Project::execute('step',array('project_id'=>$projectId));
 $projectDraftReplay=get_option(Clone_Project::OPTION);
 ok((int)(array_values($projectDraftReplay['rows'])[0]['post_id']??0)===$projectFirstId,'Interrupted draft checkpoint reuses same page ID');
 for($i=0;$i<18;$i++){
  $projectStep=Clone_Project::execute('step',array('project_id'=>$projectId),$projectTransport);
  if(!empty($projectStep['queue_drained']))break;
 }
 $projectEnd=get_option(Clone_Project::OPTION);
 $projectIds=array_values(array_unique(array_filter(array_column($projectEnd['rows'],'post_id'))));
 ok(count($projectIds)===5&&($projectStep['counts']['verified']??0)===5&&!empty($projectStep['queue_drained']),'Five pages captured and transferred beyond the three snapshot limit',$projectStep);
 ok(count(array_filter($projectRequests,static function($u){return strpos($u,'outside.example.com')!==false;}))===0,'No unapproved host requested');
 ok($projectEnd['active']===null,'Large active ZIP released after verified transfer');
 $projectRaw=wp_json_encode($projectEnd);
 ok(strpos($projectRaw,'archive_b64')===false,'Completed checkpoint retains hashes but not unbounded ZIP data');
 $projectVerify=Clone_Project::execute('verify',array('project_id'=>$projectId,'limit'=>25));
 ok(count($projectVerify['checks'])===5&&!in_array(false,array_column($projectVerify['checks'],'draft_valid'),true),'All five draft hashes reverified',$projectVerify);
 wp_update_post(array('ID'=>$projectFirstId,'post_content'=>'Human changed draft'));
 $projectTampered=Clone_Project::execute('verify',array('project_id'=>$projectId,'limit'=>25));
 ok(in_array(false,array_column($projectTampered['checks'],'draft_valid'),true),'Manual draft changes detected without overwriting');
 $projectIdle=Clone_Project::execute('step',array('project_id'=>$projectId),$projectTransport);
 ok(!empty($projectIdle['queue_drained'])&&get_post($projectFirstId)->post_content==='Human changed draft','Completed project step never rewrites edited drafts');
 for($j=0;$j<Clone_Local::SLOTS;$j++)delete_option(Clone_Local::SLOT_PREFIX.$j);
}finally{restore_current_blog();}
$projectMcpStatus=payload(calltool('clone_project_status',array('site_id'=>$sid,'project_id'=>$projectId,'limit'=>25)));
ok(($projectMcpStatus['counts']['verified']??0)===5&&!empty($projectMcpStatus['queue_drained']),'MCP checkpoint survives across gateway calls',$projectMcpStatus);
$projectMcpVerify=payload(calltool('clone_project_verify',array('site_id'=>$sid,'project_id'=>$projectId)));
ok(count($projectMcpVerify['checks']??array())===5,'MCP reverify operation works',$projectMcpVerify);
$projectNoClose=calltool('clone_project_close',array('site_id'=>$sid,'project_id'=>$projectId,'confirm'=>false));
ok(isset($projectNoClose['error'])||!empty($projectNoClose['result']['isError']),'Explicit close confirmation required');
$projectClosed=payload(calltool('clone_project_close',array('site_id'=>$sid,'project_id'=>$projectId,'confirm'=>true)));
ok(!empty($projectClosed['closed'])&&!empty($projectClosed['drafts_retained']),'Close drops queue without deleting imported objects',$projectClosed);
switch_to_blog($sid);
try{
 ok(get_post($projectFirstId)!==null&&get_option(Clone_Project::OPTION,false)===false,'Close retains draft and removes checkpoint');
 foreach($projectIds as $id)wp_delete_post($id,true);
 foreach($projectMediaIds as $id)wp_delete_attachment($id,true);
 // A single discovery fixture can fill the durable 500-URL frontier without
 // issuing 500 requests or creating any posts.
 $projectLarge=Clone_Project::execute('start',array('url'=>'https://project.example.com/','authorized'=>true,'max_pages'=>500));
 $projectLargeId=$projectLarge['project_id'];
 $projectLargeFixture=static function($url,$hosts,$limit,$deadline){
  $html='<html><head><title>Large frontier</title></head><body><h1>Root</h1>';
  for($n=1;$n<=501;$n++)$html.='<a href="/leaf-'.$n.'/">Leaf</a>';
  $html.='</body></html>';
  return array('status'=>200,'url'=>$url,'type'=>'text/html','body'=>$html);
 };
 $projectLargeStep=Clone_Project::execute('step',array('project_id'=>$projectLargeId),$projectLargeFixture);
 ok(($projectLargeStep['discovered']??0)===500&&($projectLargeStep['counts']['queued']??0)===499&&!empty($projectLargeStep['frontier_truncated']),'500-address frontier is durable and excess discovery is explicitly reported',$projectLargeStep);
 Clone_Project::execute('close',array('project_id'=>$projectLargeId,'confirm'=>true));
 $projectFail=Clone_Project::execute('start',array('url'=>'https://project.example.com/','authorized'=>true,'max_pages'=>1));
 $projectFailId=$projectFail['project_id'];
 $projectBadTransport=static function(){throw new RuntimeException('fixture unavailable');};
 for($n=0;$n<3;$n++)$projectFailed=Clone_Project::execute('step',array('project_id'=>$projectFailId,'max_units'=>5),$projectBadTransport);
 ok(($projectFailed['counts']['failed']??0)===1&&!empty($projectFailed['queue_drained']),'Failed page is retained after three bounded capture attempts',$projectFailed);
 $projectReset=Clone_Project::execute('retry',array('project_id'=>$projectFailId,'page_key'=>$projectFailed['rows'][0]['page_key']));
 ok(($projectReset['counts']['queued']??0)===1&&($projectReset['rows'][0]['attempts']??-1)===0,'Failed page explicitly requeued without restarting project',$projectReset);
 update_option('blog_public','1');
 $projectPublicDenied=false;
 try{Clone_Project::execute('step',array('project_id'=>$projectFailId),$projectTransport);}catch(RuntimeException $e){$projectPublicDenied=true;}
 ok($projectPublicDenied,'Project stops before writing if destination becomes indexable');
 update_option('blog_public','0');
 Clone_Project::execute('close',array('project_id'=>$projectFailId,'confirm'=>true));
 update_option('blog_public',$projectOldPublic);
}finally{restore_current_blog();}
