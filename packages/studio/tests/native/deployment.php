<?php
// Real WordPress Plugin_Upgrader on a disposable copied plugin, never the source symlink.
$_SERVER['HTTP_HOST']='localhost:18992';$_SERVER['REQUEST_URI']='/';$_SERVER['REMOTE_ADDR']='127.0.0.1';
$root=getenv('WP_ROOT');require $root.'/wp-load.php';if(!in_array(wp_get_environment_type(),array('local','development','staging'),true)){exit(2);}wp_set_current_user(1);
use TFV\Studio\Network\Plugin_Installer as Installer;
$package=getenv('TFV_TEST_PACKAGE');if(!$package||is_link(WP_PLUGIN_DIR.'/tfv-dynamic-studio')){throw new Exception('Disposable copied plugin and package required.');}
$candidateVersion=getenv('TFV_TEST_VERSION')?:'0.24.0-rc3';
$results=array();function checkdeploy($ok,$name,$detail=null){global $results;$results[]=array('name'=>$name,'passed'=>(bool)$ok);echo ($ok?'PASS ':'FAIL ').$name.($ok?'':' '.json_encode($detail))."\n";}
function manifest(){ $out=array();$base=WP_PLUGIN_DIR.'/tfv-dynamic-studio/';foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS)) as $f){if($f->isFile())$out[substr($f->getPathname(),strlen($base))]=hash_file('sha256',$f->getPathname());}ksort($out);return $out; }
$original=manifest();$healthFail=true;$servePackage=$package;

if(!defined('TFV_NEXUS_CI_AUTO_DEPLOY'))define('TFV_NEXUS_CI_AUTO_DEPLOY',true);
if(!defined('TFV_NEXUS_CI_SIGNING_KEY'))define('TFV_NEXUS_CI_SIGNING_KEY',str_repeat('a',48));
$ciPreview=array('expected_version'=>$candidateVersion,'sha256'=>hash_file('sha256',$package));
$ciConfirm=array('preview_token'=>str_repeat('b',48));
$previousUri=$_SERVER['REQUEST_URI'];$previousMethod=$_SERVER['REQUEST_METHOD']??null;
$_SERVER['REQUEST_METHOD']='POST';$_SERVER['REQUEST_URI']='/wp-json/tfv-nexus-deploy/v1/install-plugin';
$_SERVER['HTTP_X_TFV_DEPLOY_TIMESTAMP']=(string)time();
$ciMessage=implode("\n",array('tfv-nexus-ci-release-v1',$_SERVER['HTTP_X_TFV_DEPLOY_TIMESTAMP'],$ciPreview['expected_version'],$ciPreview['sha256'],$ciConfirm['preview_token']));
$_SERVER['HTTP_X_TFV_DEPLOY_SIGNATURE']=hash_hmac('sha256',$ciMessage,TFV_NEXUS_CI_SIGNING_KEY);
$ciMethod=new ReflectionMethod(Installer::class,'trusted_ci_release');$ciMethod->setAccessible(true);
checkdeploy($ciMethod->invoke(null,$ciPreview,$ciConfirm),'Explicitly opted-in signed release accepted');
$wrong=$ciPreview;$wrong['sha256']=str_repeat('c',64);
checkdeploy(!$ciMethod->invoke(null,$wrong,$ciConfirm),'Signature cannot authorize another ZIP hash');
$_SERVER['REQUEST_URI']='/wp-json/tfv-nexus-mcp/v1/mcp';
checkdeploy(!$ciMethod->invoke(null,$ciPreview,$ciConfirm),'MCP route cannot reuse release approval');
$_SERVER['REQUEST_URI']='/wp-json/tfv-nexus-deploy/v1/install-plugin';
$_SERVER['HTTP_X_TFV_DEPLOY_TIMESTAMP']=(string)(time()-301);
checkdeploy(!$ciMethod->invoke(null,$ciPreview,$ciConfirm),'Expired release signature refused');
$_SERVER['REQUEST_URI']=$previousUri;
if(null===$previousMethod){unset($_SERVER['REQUEST_METHOD']);}else{$_SERVER['REQUEST_METHOD']=$previousMethod;}
unset($_SERVER['HTTP_X_TFV_DEPLOY_TIMESTAMP'],$_SERVER['HTTP_X_TFV_DEPLOY_SIGNATURE']);

$probe=dirname($root).'/runtime-probe.php';file_put_contents($probe,'<?php $_SERVER["HTTP_HOST"]="localhost:18992";$_SERVER["REQUEST_URI"]="/";require '.var_export($root.'/wp-load.php',true).';require_once ABSPATH."wp-admin/includes/plugin.php";echo json_encode(array("version"=>TFV_STUDIO_VERSION,"network_active"=>is_plugin_active_for_network("tfv-dynamic-studio/tfv-dynamic-studio.php")));');
add_filter('pre_http_request',function($pre,$args,$url)use(&$servePackage,&$healthFail,$probe){
 if(strpos($url,'tfv-nexus-deploy/v1/health')!==false){
  if($healthFail)return new WP_Error('fixture_failure','Disposable health failure injection.');
  $out=array();$code=0;exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($probe).' 2>/dev/null',$out,$code);
  return array('headers'=>array(),'body'=>implode("\n",$out),'response'=>array('code'=>$code?503:200,'message'=>'Disposable subprocess health'),'cookies'=>array());
 }
 if(strpos($url,'https://files.oaiusercontent.com/transfer/studio.zip')===0){if(!empty($args['stream'])&&!empty($args['filename']))copy($servePackage,$args['filename']);return array('headers'=>array(),'body'=>'','response'=>array('code'=>200,'message'=>'Signed client file fixture'),'cookies'=>array());}
 if(strpos($url,'https://localhost/wp-content/uploads/native-package.zip')===0){if(!empty($args['stream'])&&!empty($args['filename']))copy($servePackage,$args['filename']);return array('headers'=>array(),'body'=>'','response'=>array('code'=>200,'message'=>'Fixture package'),'cookies'=>array());}
 return $pre;
},10,3);
$input=array('url'=>'https://localhost/wp-content/uploads/native-package.zip','sha256'=>hash_file('sha256',$package),'expected_version'=>$candidateVersion);
$bad=$input;$bad['sha256']=str_repeat('0',64);$denied=Installer::preview($bad);checkdeploy(is_wp_error($denied),'SHA-256 mismatch refused before installation');
$bad=$input;$bad['url']='http://localhost/unsafe.zip';checkdeploy(is_wp_error(Installer::preview($bad)),'Insecure package URL refused');
$bad=$input;$bad['expected_version']='0.0.0';checkdeploy(is_wp_error(Installer::preview($bad)),'Non-increasing version refused');
$badZip=dirname($root).'/malicious-package.zip';copy($package,$badZip);$zip=new ZipArchive();$zip->open($badZip);$zip->addFromString('tfv-dynamic-studio/../escape.php','<?php echo 1;');$zip->close();$servePackage=$badZip;$bad=$input;$bad['sha256']=hash_file('sha256',$badZip);checkdeploy(is_wp_error(Installer::preview($bad)),'ZIP path traversal refused');$servePackage=$package;unlink($badZip);
$stalePreview=Installer::preview($input);
if(!is_wp_error($stalePreview)){
 $changed=WP_PLUGIN_DIR.'/tfv-dynamic-studio/.stale-fixture';file_put_contents($changed,'out of band mutation');
 $stale=Installer::install(array('preview_token'=>$stalePreview['preview_token'],'confirmation'=>$stalePreview['confirmation'],'force'=>true));checkdeploy(is_wp_error($stale)&&$stale->get_error_code()==='tfv_deploy_stale_tree','Same-version file mutation invalidates preview');unlink($changed);
}
$remoteInput=array('download_url'=>'https://files.oaiusercontent.com/transfer/studio.zip?sig=disposable-fixture','sha256'=>$input['sha256'],'expected_version'=>$candidateVersion);
$remoteBad=$remoteInput;$remoteBad['download_url']='https://files.oaiusercontent.com.evil.test/transfer/studio.zip';checkdeploy(is_wp_error(TFV\Studio\Native\Package_Stager::stage_from_url($remoteBad)),'Lookalike file-handoff host rejected');
$remoteBad=$remoteInput;$remoteBad['download_url']='http://files.oaiusercontent.com/transfer/studio.zip';checkdeploy(is_wp_error(TFV\Studio\Native\Package_Stager::stage_from_url($remoteBad)),'Plain HTTP file-handoff rejected');
$remoteBad=$remoteInput;$remoteBad['sha256']=str_repeat('0',64);$remoteFailed=TFV\Studio\Native\Package_Stager::stage_from_url($remoteBad);checkdeploy(is_wp_error($remoteFailed)&&$remoteFailed->get_error_code()==='tfv_stage_source_hash','Signed file-handoff checksum mismatch rejected');
$remotePreview=TFV\Studio\Native\Package_Stager::stage_from_url($remoteInput);
checkdeploy(!is_wp_error($remotePreview)&&!empty($remotePreview['ready'])&&$remotePreview['zip_sha256']===$input['sha256'],'Native MCP signed HTTPS file transfer creates guarded preview',is_wp_error($remotePreview)?$remotePreview->get_error_message():$remotePreview);
checkdeploy(manifest()===$original,'Remote signed transfer leaves installed files untouched');
$artifactPath=dirname($root).'/tfv-actions-artifact.zip';
$artifactZip=new ZipArchive();
if(true!==$artifactZip->open($artifactPath,ZipArchive::CREATE|ZipArchive::OVERWRITE))throw new Exception('Cannot create disposable nested Actions artifact');
$artifactZip->addFile($package,'tfv-dynamic-studio.zip');
$artifactZip->addFromString('tfv-dynamic-studio.zip.sha256',$input['sha256']."  tfv-dynamic-studio.zip\n");
$artifactZip->close();
$servePackage=$artifactPath;
$nestedInput=$remoteInput;$nestedInput['archive_member']='tfv-dynamic-studio.zip';
$nested=TFV\Studio\Native\Package_Stager::stage_from_url($nestedInput);
checkdeploy(!is_wp_error($nested)&&!empty($nested['ready'])&&$nested['zip_sha256']===$input['sha256'],'Nested GitHub Actions artifact extracts exact checksum-pinned Studio ZIP',is_wp_error($nested)?$nested->get_error_message():$nested);
$nestedBad=$nestedInput;$nestedBad['sha256']=str_repeat('f',64);
checkdeploy(is_wp_error(TFV\Studio\Native\Package_Stager::stage_from_url($nestedBad)),'Wrong inner ZIP checksum rejected');
$nestedBad=$nestedInput;$nestedBad['archive_member']='../../escape.zip';
checkdeploy(is_wp_error(TFV\Studio\Native\Package_Stager::stage_from_url($nestedBad)),'Unapproved ZIP member name rejected');
checkdeploy(manifest()===$original,'Nested artifact staging leaves installed code unchanged');
$servePackage=$package;unlink($artifactPath);
$ticket=TFV\Studio\Native\Package_Stager::issue(array('sha256'=>$input['sha256'],'expected_version'=>$input['expected_version']));checkdeploy(!is_wp_error($ticket)&&!empty($ticket['upload_url']),'Private package upload ticket issued without a public release URL');
if(!is_wp_error($ticket)){
 parse_str(parse_url($ticket['upload_url'],PHP_URL_QUERY)??'',$uploadQuery);preg_match('#/upload/([a-f0-9]{32})#',parse_url($ticket['upload_url'],PHP_URL_PATH),$uploadMatch);
 $transfer=new WP_REST_Request('POST');$transfer->set_url_params(array('id'=>$uploadMatch[1]));$transfer->set_query_params(array('key'=>$uploadQuery['key']));$transfer->set_body(file_get_contents($package));
 $staged=TFV\Studio\Native\Package_Stager::receive($transfer);checkdeploy(!is_wp_error($staged)&&!empty($staged['ready']),'Raw ZIP ingress returns SHA-verified preview with no installation',is_wp_error($staged)?$staged->get_error_message():$staged);
 checkdeploy(manifest()===$original,'Package staging does not mutate installed code');checkdeploy(is_wp_error(TFV\Studio\Native\Package_Stager::receive($transfer)),'Private package upload ticket is one use');
}
$preview=Installer::preview($input);checkdeploy(!is_wp_error($preview)&&!empty($preview['ready']),'Pinned real ZIP previewed',is_wp_error($preview)?$preview->get_error_message():$preview);
if(!is_wp_error($preview)){
 $install=array('preview_token'=>$preview['preview_token'],'confirmation'=>$preview['confirmation'],'force'=>true);
 $failed=Installer::install($install);checkdeploy(is_wp_error($failed)&&strpos($failed->get_error_message(),'Rollback completed')!==false,'Failed runtime health triggers verified rollback',is_wp_error($failed)?$failed->get_error_message():$failed);
 checkdeploy(manifest()===$original,'Rollback restores every original file byte for byte');
 checkdeploy(is_plugin_active_for_network(Installer::TARGET),'Rollback preserves network activation');
 checkdeploy(is_wp_error(Installer::install($install)),'Consumed deployment confirmation cannot be replayed');
}
$healthFail=false;$preview=Installer::preview($input);checkdeploy(!is_wp_error($preview),'Fresh preview after rollback');
if(!is_wp_error($preview)){
 $installed=Installer::install(array('preview_token'=>$preview['preview_token'],'confirmation'=>$preview['confirmation'],'force'=>true));checkdeploy(!is_wp_error($installed)&&!empty($installed['installed']),'Real ZIP installation and fresh-process bootstrap pass',is_wp_error($installed)?$installed->get_error_message():$installed);
 checkdeploy(!is_wp_error($installed)&&$installed['version']===$candidateVersion,'Installed header matches approved version');
 checkdeploy(is_plugin_active_for_network(Installer::TARGET),'Successful update remains network active');
}
$report=array('php'=>PHP_VERSION,'wordpress'=>get_bloginfo('version'),'checks'=>$results,'passed'=>count(array_filter($results,function($r){return $r['passed'];})),'failed'=>count(array_filter($results,function($r){return !$r['passed'];})),'transport'=>'HTTPS package/health transport intercepted locally; real WP filesystem, ZIP extraction, Plugin_Upgrader and separate PHP bootstrap');file_put_contents(getenv('TFV_DEPLOY_REPORT')?:'/tmp/native-deploy-report.json',json_encode($report,JSON_PRETTY_PRINT));echo json_encode(array('passed'=>$report['passed'],'failed'=>$report['failed']))."\n";exit($report['failed']?1:0);
