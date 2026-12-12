<?php
/** Build portable Gutenberg content in a disposable Studio installation. */
use TFV\Studio\Creative_Compiler;
use TFV\Studio\Markup as M;
use TFV\Studio\Editability;
if ( PHP_SAPI !== 'cli' || getenv('TFV_LAB') !== 'disposable' || !getenv('WP_ROOT') ) exit(2);
$_SERVER['HTTP_HOST'] = getenv('WP_HOST');
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require getenv('WP_ROOT').'/wp-load.php';
if ( is_multisite() || !in_array(wp_get_environment_type(), ['local','development','staging'],true) ||
 !in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost','127.0.0.1'],true) ) exit(3);
wp_set_current_user(1);
$doc = json_decode(stream_get_contents(STDIN), true, 32, JSON_THROW_ON_ERROR);
$media = [];
$drafts = [];
$alts = [
 'oldtimer-cabrio'=>'A red roadster passes a pair of cypresses in the evening sun',
 'bergpass'=>'A mountain road winding between green hills',
 'weinberge'=>'Vines curving around a small farmhouse',
 'altstadt-hafen'=>'Fishing boats below a harbour town',
];
try {
 foreach ($alts as $slug=>$alt) {
  $u=wp_upload_bits($slug.'.jpg',null,file_get_contents(TFV_STUDIO_DIR.'assets/demo/'.$slug.'.jpg'));
  if($u['error'])throw new Exception($u['error']);
  $media[$slug]=wp_insert_attachment(['post_title'=>$slug,'post_mime_type'=>'image/jpeg','post_status'=>'inherit'],$u['file']);
 }
 foreach ($doc['content'] as &$region) {
  $node=&$region['document']['nodes'][0];
  if ($node['type']==='image') {
   $node['media_id']=$media['oldtimer-cabrio'];
   $node['alt']=$alts['oldtimer-cabrio'];
  }
 }
 unset($region,$node);
 $result=Creative_Compiler::compile($doc);
 if(is_wp_error($result)||!$result['ready_for_guarded_draft_preview'])throw new Exception(is_wp_error($result)?$result->get_error_message():'blocked');
 $stops = [
  ['01','bergpass','Over the pass','84 km','Start early, while the mist is still lifting. The Vršič switchbacks climb through the larches before the road opens onto a long green valley.','Leave time for a coffee at the summit and a walk to the lookout.'],
  ['02','weinberge','Into the vines','112 km','Follow the road into Brda past stone farmhouses. Leave the car in the village square and take the short footpath between the vines.','Pick up bread and cheese at the market before lunch under the plane trees.'],
  ['03','altstadt-hafen','Down to the harbour','76 km','The first glimpse of blue comes between two cypresses. Park outside Piran and follow the sound of the boats into the harbour.','Set aside the last hour for a walk along the quay at sunset.'],
 ];
 $home=$result['markup'];
 $road=M::group(M::paragraph('272 km / 3 days','folio').M::heading('The roadbook',1).M::paragraph('One pass, a quiet valley and a finish by the sea. Open each stop for a detour on foot.'),['class'=>'intro']);
 $summary='';
 foreach($stops as $stop){
  [$number,$slug,$name,$km,$body,$extra]=$stop;
  $summary.=M::group(M::paragraph('Day '.$number,'folio').M::heading($name,3).M::paragraph($km),['class'=>'line']);
  $road.=M::group(M::image(wp_get_attachment_url($media[$slug]),$alts[$slug],$media[$slug],'').
    M::group(M::paragraph('Day '.$number.' / '.$km,'folio').M::heading($name,2).M::paragraph($body).M::details('Off the road',$extra),['class'=>'notes']),
    ['class'=>'leg','tag'=>'section']);
 }
 $home.=M::group(M::heading('Three days on the road',2).$summary.M::buttons([['text'=>'Prepare for the drive','url'=>'#plan']]),['class'=>'summary','tag'=>'section']);
 $road.=M::group(M::buttons([['text'=>'Prepare for the drive','url'=>'#plan']]),['class'=>'next']);
 $plan=M::group(M::paragraph('Before you leave','folio').M::heading('Pack for the drive',1).M::paragraph('Tick off your kit as you go. This browser can remember what you packed.'),['class'=>'intro']);
 $plan.=M::group(M::heading('Your checklist',2).M::bullets(['Paper roadbook and pencil','A warm layer for the pass','Walking shoes for the village','Water and a picnic blanket','A camera for the harbour']).
 M::paragraph('Sample itinerary for a fictional tour. No booking or payment is required.','notice').M::buttons([['text'=>'Return to the route','url'=>'#details']]),['class'=>'kit']);
 $pages=['Start'=>$home,'Route'=>$road,'Plan'=>$plan];
 foreach($pages as $title=>$content){
  $post=wp_insert_post(wp_slash(['post_type'=>'page','post_status'=>'draft','post_title'=>$title,'post_content'=>$content]),true);
  if(is_wp_error($post))throw new Exception($post->get_error_message());
  $drafts[]=$post;
  $audit=Editability::audit(['post_id'=>$post]);
  if($audit['score']!==100)throw new Exception(wp_json_encode($audit['findings']));
  if(get_post_field('post_content',$post,'raw')!==$content)throw new Exception('Draft changed');
  foreach($media as $slug=>$id){
   $content=str_replace([wp_get_attachment_url($id),'wp-image-'.$id.'"','"id":'.$id.','],['@@'.$slug.'@@','wp-image-@@'.$slug.'-id@@"','"id":@@'.$slug.'-id@@,'],$content);
  }
  $pages[$title]=$content;
 }
 // Scope names are presentation-only. Normalize to avoid fixture ID churn between databases.
 $normalized=str_replace($result['scope_class'],'tfv-atelier-'.substr(hash('sha256',str_replace($result['scope_class'],'scope',$pages['Start'].$result['scoped_css'])),0,20),wp_json_encode(['css'=>$result['scoped_css'],'pages'=>$pages,'alts'=>$alts],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
 echo $normalized;
} finally {
 foreach($drafts as $id)wp_delete_post($id,true);
 foreach($media as $id)wp_delete_attachment($id,true);
}
