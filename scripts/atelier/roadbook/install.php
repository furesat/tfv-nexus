<?php
// Playground-only installation routine, embedded in a disposable blueprint.
require_once '/wordpress/wp-load.php';
wp_set_current_user(1);
update_option('blog_public','0');
update_option('blogname','Corsa 68');
update_option('blogdescription','A road trip in three days');
update_option('permalink_structure','');
$data=json_decode(file_get_contents(get_stylesheet_directory().'/content.json'),true,32,JSON_THROW_ON_ERROR);
$replace=[];
foreach($data['alts'] as $slug=>$alt){
 $upload=wp_upload_bits($slug.'.jpg',null,file_get_contents(get_stylesheet_directory().'/'.$slug.'.jpg'));
 if($upload['error'])throw new Exception($upload['error']);
 $id=wp_insert_attachment(['post_title'=>$slug,'post_mime_type'=>'image/jpeg','post_status'=>'inherit'],$upload['file'],0,true);
 if(is_wp_error($id))throw new Exception($id->get_error_message());
 update_post_meta($id,'_wp_attachment_image_alt',$alt);
 $replace['@@'.$slug.'@@']=wp_get_attachment_url($id);
 $replace['@@'.$slug.'-id@@']=(string)$id;
}
$ids=[];
foreach(array_keys($data['pages']) as $n=>$title){
 $id=wp_insert_post(['post_type'=>'page','post_title'=>$title,'post_status'=>'publish','menu_order'=>$n+1],true);
 if(is_wp_error($id))throw new Exception($id->get_error_message());
 $ids[$title]=$id;
}
update_option('show_on_front','page');
update_option('page_on_front',$ids['Start']);
$replace['href="#details"']='href="'.esc_url(get_permalink($ids['Route'])).'"';
$replace['href="#plan"']='href="'.esc_url(get_permalink($ids['Plan'])).'"';
foreach($data['pages'] as $title=>$markup){
 $id=wp_update_post(wp_slash(['ID'=>$ids[$title],'post_content'=>strtr($markup,$replace)]),true);
 if(is_wp_error($id))throw new Exception($id->get_error_message());
}
$items='';
foreach($ids as $title=>$id){
 $items.='<!-- wp:navigation-link '.serialize_block_attributes(['label'=>$title,'type'=>'page','id'=>$id,'url'=>get_permalink($id),'kind'=>'post-type']).' /-->';
}
$menu=wp_insert_post(wp_slash(['post_type'=>'wp_navigation','post_title'=>'Roadbook','post_status'=>'publish','post_content'=>$items]),true);
if(is_wp_error($menu))throw new Exception($menu->get_error_message());
$header='<!-- wp:site-title {"level":0} /--><!-- wp:navigation {"ref":'.$menu.',"overlayMenu":"never"} /-->';
file_put_contents(get_stylesheet_directory().'/parts/header.html',$header);
flush_rewrite_rules(false);
