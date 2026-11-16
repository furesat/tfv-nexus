<?php
// Disposable migration QA helper. Does not export content, only SHA-256 digests.
function tfv_migration_snapshot() {
    global $wpdb;
    $out=array();
    foreach(get_sites(array('network_id'=>get_current_network_id(),'number'=>0)) as $site){
        $id=(int)$site->blog_id;$table=$wpdb->get_blog_prefix($id).'posts';
        $posts=$wpdb->get_results("SELECT ID,post_title,post_content,post_status,post_type,post_parent FROM $table ORDER BY ID",ARRAY_A);
        $settings=array();foreach(array('template','stylesheet','sidebars_widgets','show_on_front','page_on_front','page_for_posts') as $name){$settings[$name]=get_blog_option($id,$name);}
        $settings['theme_mods']=get_blog_option($id,'theme_mods_'.get_blog_option($id,'stylesheet'));
        $out[$id]=hash('sha256',wp_json_encode(array($posts,$settings)));
    }
    return $out;
}
