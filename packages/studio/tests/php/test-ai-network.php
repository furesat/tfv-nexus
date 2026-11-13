<?php
// phpcs:disable -- Integration test: the AI runs a full language cutover through the network abilities only (publish, layout, page management, rollback).
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Layout_Sync;
use TFV\Studio\Network\Operations;

$defs = Abilities::definitions();
foreach ( array( 'sync-site-layout', 'manage-page' ) as $ability ) {
	T::ok( isset( $defs[ $ability ] ) && in_array( 'preview_token', $defs[ $ability ]['schema']['required'], true ), "$ability is a confirmed write ability" );
}
if ( ! is_multisite() ) {
	echo "  (multisite part skipped)\n";
	return;
}

$ai = static function ( $action, $payload ) {
	$preview = Abilities::run( 'get-sync-preview', array( 'action' => $action, 'payload' => $payload ) );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	return Abilities::run( $action, array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
};

$writes_before = get_site_option( Operations::WRITE_OPTION, false );
update_site_option( Operations::WRITE_OPTION, true );
$source = get_main_site_id();
if ( get_sites( array( 'path' => '/en/', 'count' => true ) ) ) {
	echo "  (skipped: a /en/ site already exists on this dev network)\n";
	update_site_option( Operations::WRITE_OPTION, $writes_before );
	return;
}
$target = wpmu_create_blog( get_network()->domain, '/en/', 'CCT EN', get_current_user_id() );
$made   = array();
$layout_ids = array();
$tfv_cleanup = static function () use ( &$made, &$layout_ids, $source, $target, $writes_before ) {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	update_site_option( Operations::WRITE_OPTION, $writes_before );
	Core::on_site( $source, static function () use ( $made, $layout_ids ) {
		foreach ( array_merge( $made, array_values( array_filter( $layout_ids ) ) ) as $id ) {
			wp_delete_post( $id, true );
		}
	} );
	require_once ABSPATH . 'wp-admin/includes/ms.php';
	wpmu_delete_blog( $target, true );
};
register_shutdown_function( $tfv_cleanup );

// Source section: /cct-en/ with reisen/istrien-classic and kontakt.
$ids = Core::on_site( $source, static function () use ( &$made ) {
	$root    = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'cct-en', 'post_title' => 'EN' ) );
	$reisen  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $root, 'post_name' => 'reisen', 'post_title' => 'Tours' ) );
	$tour    = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $reisen, 'post_name' => 'istrien-classic', 'post_title' => 'Istria', 'post_content' => '<!-- wp:paragraph --><p><a href="' . home_url( '/cct-en/kontakt/' ) . '">Contact</a></p><!-- /wp:paragraph -->' ) ) );
	$kontakt = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $root, 'post_name' => 'kontakt', 'post_title' => 'Contact' ) );
	array_push( $made, $root, $reisen, $tour, $kontakt );
	return compact( 'root', 'reisen', 'tour', 'kontakt' );
} );

// 1. migrate-section publish: AI copies and publishes the whole tree.
$migrated = $ai( 'migrate-section', array( 'source_site_id' => $source, 'source_root_page_id' => $ids['root'], 'target_site_id' => $target, 'mode' => 'publish', 'overwrite_policy' => 'skip' ) );
T::ok( is_array( $migrated ) && ! empty( $migrated['published'] ), 'AI publishes a migrated section' . ( is_wp_error( $migrated ) ? ': ' . $migrated->get_error_message() : ( is_array( $migrated ) ? ' ' . wp_json_encode( $migrated['publish_blocked'] ) : '' ) ) );
$live = Core::on_site( $target, static function () {
	$tour = get_page_by_path( 'reisen/istrien-classic', OBJECT, 'page' );
	return array(
		'tour'    => $tour ? $tour->post_status : '',
		'kontakt' => get_post_status( get_page_by_path( 'kontakt', OBJECT, 'page' ) ),
		'front'   => get_post_status( (int) get_option( 'page_on_front' ) ),
		'link'    => $tour ? substr_count( $tour->post_content, home_url( '/kontakt/' ) ) : 0,
	);
} );
T::same( 'publish', $live['tour'], 'Nested tour page is live on the language site' );
T::same( 'publish', $live['kontakt'], 'Contact page is live' );
T::same( 'publish', $live['front'], 'Language front page is live' );
T::ok( $live['link'] > 0, 'Internal link points to the language site' );
$again = $ai( 'migrate-section', array( 'source_site_id' => $source, 'source_root_page_id' => $ids['root'], 'target_site_id' => $target, 'mode' => 'publish', 'overwrite_policy' => 'skip' ) );
T::ok( is_array( $again ) && ! empty( $again['published'] ) && $again['pages'][0]['target_page_id'] === $migrated['pages'][0]['target_page_id'], 'Re-running a published migration updates the same live pages' );

// 2. sync-site-layout: menu, header and Global Styles in one step.
$styles_before = Core::on_site( $source, static function () {
	$posts = get_posts( array( 'post_type' => 'wp_global_styles', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => get_stylesheet() ) ) ) );
	return $posts;
} );
$layout_ids = Core::on_site( $source, static function () use ( $ids, $styles_before ) {
	$tour_url = get_permalink( $ids['tour'] );
	$nav      = wp_insert_post( wp_slash( array(
		'post_type'    => 'wp_navigation',
		'post_status'  => 'publish',
		'post_title'   => 'TFV test menu',
		'post_content' => '<!-- wp:navigation-link {"label":"Home","url":"' . home_url( '/' ) . '","kind":"custom"} /-->'
			. '<!-- wp:navigation-link {"label":"Istria","type":"page","id":' . $ids['tour'] . ',"url":"' . $tour_url . '","kind":"post-type"} /-->'
			. '<!-- wp:navigation-link {"label":"Contact","url":"' . home_url( '/cct-en/kontakt/' ) . '","kind":"custom"} /-->'
			. '<!-- wp:navigation-link {"label":"EN","url":"' . home_url( '/en/' ) . '","kind":"custom"} /-->',
	) ) );
	$part     = wp_insert_post( wp_slash( array(
		'post_type'    => 'wp_template_part',
		'post_status'  => 'publish',
		'post_name'    => 'tfv-test-header',
		'post_title'   => 'TFV test header',
		'post_content' => '<!-- wp:navigation {"ref":' . $nav . '} /--><!-- wp:paragraph --><p><a href="' . $tour_url . '">Istria</a></p><!-- /wp:paragraph -->',
	) ) );
	wp_set_object_terms( $part, get_stylesheet(), 'wp_theme' );
	wp_set_object_terms( $part, 'header', 'wp_template_part_area' );
	$styles = 0;
	if ( ! $styles_before ) {
		$styles = wp_insert_post( wp_slash( array( 'post_type' => 'wp_global_styles', 'post_status' => 'publish', 'post_name' => 'wp-global-styles-' . rawurlencode( get_stylesheet() ), 'post_title' => 'Custom Styles', 'post_content' => '{"version":3,"isGlobalStylesUserThemeJSON":true,"styles":{"color":{"background":"#fdf6ec"}}}' ) ) );
		wp_set_object_terms( $styles, get_stylesheet(), 'wp_theme' );
	}
	return compact( 'nav', 'part', 'styles' );
} );
$layout = $ai( 'sync-site-layout', array( 'source_site_id' => $source, 'target_site_id' => $target ) );
T::ok( is_array( $layout ) && isset( $layout['results'] ), 'AI runs the whole-site layout sync' . ( is_wp_error( $layout ) ? ': ' . $layout->get_error_message() : '' ) );
$rows = array();
foreach ( is_array( $layout ) ? $layout['results'] : array() as $row ) {
	$rows[ $row['resource'] ] = $row;
}
T::ok( ! empty( $rows['navigation TFV test menu']['ok'] ), 'Menu copied' . ( isset( $rows['navigation TFV test menu']['error'] ) ? ': ' . $rows['navigation TFV test menu']['error'] : '' ) );
T::ok( ! empty( $rows['template-part tfv-test-header']['ok'] ), 'Customized header copied after its menu' . ( isset( $rows['template-part tfv-test-header']['error'] ) ? ': ' . $rows['template-part tfv-test-header']['error'] : '' ) );
T::ok( ! empty( $rows['global-styles Global Styles']['ok'] ), 'Global Styles copied' . ( isset( $rows['global-styles Global Styles']['error'] ) ? ': ' . $rows['global-styles Global Styles']['error'] : '' ) );
$copied = Core::on_site( $target, static function () use ( $rows ) {
	$nav  = isset( $rows['navigation TFV test menu']['target_post_id'] ) ? get_post( $rows['navigation TFV test menu']['target_post_id'] ) : null;
	$part = isset( $rows['template-part tfv-test-header']['target_post_id'] ) ? get_post( $rows['template-part tfv-test-header']['target_post_id'] ) : null;
	return array(
		'nav'      => $nav ? $nav->post_content : '',
		'part'     => $part ? $part->post_content : '',
		'nav_id'   => $nav ? $nav->ID : 0,
		'tour_url' => get_permalink( get_page_by_path( 'reisen/istrien-classic', OBJECT, 'page' ) ),
		'kontakt'  => get_permalink( get_page_by_path( 'kontakt', OBJECT, 'page' ) ),
	);
} );
T::ok( false !== strpos( $copied['nav'], '"url":"' . $copied['tour_url'] . '"' ), 'Menu page link points to the target tour page' );
T::ok( false !== strpos( $copied['nav'], $copied['kontakt'] ), 'Custom menu link to the old section is remapped' );
T::ok( false === strpos( $copied['nav'], '/cct-en/' ) && false === strpos( $copied['part'], '/cct-en/' ), 'No old-section links remain in the layout' );
T::ok( false !== strpos( $copied['nav'], '"url":"' . get_home_url( $target, '/' ) . '"' ), 'Links to other language sites are left untouched' );
T::ok( false !== strpos( $copied['part'], '"ref":' . $copied['nav_id'] ) && false !== strpos( $copied['part'], $copied['tour_url'] ), 'Header uses the copied menu and target links' );
$again = $ai( 'sync-site-layout', array( 'source_site_id' => $source, 'target_site_id' => $target, 'include' => array( 'navigation' ) ) );
$same  = array();
foreach ( is_array( $again ) ? $again['results'] : array() as $row ) {
	$same[ $row['resource'] ] = $row;
}
T::ok( ! empty( $same['navigation TFV test menu']['unchanged'] ), 'Re-running the layout sync is idempotent' );
$undo = $ai( 'rollback-operation', array( 'backup_id' => $layout['backup_id'] ) );
T::ok( is_array( $undo ) && ! is_wp_error( $undo ), 'Whole layout sync rolls back' . ( is_wp_error( $undo ) ? ': ' . $undo->get_error_message() : '' ) );
T::ok( ! Core::on_site( $target, static function () use ( $copied ) { return get_post( $copied['nav_id'] ); } ), 'Copied menu removed by rollback' );

// 3. manage-page: any page, any site.
$created = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'create', 'title' => 'AI page', 'content' => '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->', 'status' => 'draft' ) );
T::ok( is_array( $created ) && $created['post_id'] > 0 && 'draft' === $created['status'], 'AI creates a page on a subsite' . ( is_wp_error( $created ) ? ': ' . $created->get_error_message() : '' ) );
$updated = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'update', 'post_id' => $created['post_id'], 'title' => 'AI page 2' ) );
T::ok( is_array( $updated ) && 'AI page 2' === Core::on_site( $target, static function () use ( $created ) { return get_the_title( $created['post_id'] ); } ), 'AI edits a subsite page' );
$published = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'publish', 'post_id' => $created['post_id'] ) );
T::same( 'publish', is_array( $published ) ? $published['status'] : '', 'AI publishes a subsite page' );
$front_before = Core::on_site( $target, static function () { return (int) get_option( 'page_on_front' ); } );
$front        = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'set-front', 'post_id' => $created['post_id'] ) );
T::same( $created['post_id'], Core::on_site( $target, static function () { return (int) get_option( 'page_on_front' ); } ), 'AI sets the front page' );
T::error( $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'trash', 'post_id' => $created['post_id'] ) ), 'The current front page cannot be trashed' );
$ai( 'rollback-operation', array( 'backup_id' => $front['backup_id'] ) );
T::same( $front_before, Core::on_site( $target, static function () { return (int) get_option( 'page_on_front' ); } ), 'Front page change rolls back' );
$trashed = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'trash', 'post_id' => $created['post_id'] ) );
T::same( 'trash', is_array( $trashed ) ? $trashed['status'] : '', 'AI trashes a page' );
$ai( 'rollback-operation', array( 'backup_id' => $trashed['backup_id'] ) );
T::same( 'publish', Core::on_site( $target, static function () use ( $created ) { return get_post_status( $created['post_id'] ); } ), 'Trash rolls back to the live page' );
T::error( $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'update', 'post_id' => 999999, 'title' => 'x' ) ), 'Unknown page rejected' );

// Posts, templates and template parts: edit, trash and roll back.
$layout = Core::on_site( $target, static function () {
	$part = wp_insert_post( array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'post_name' => 'tfv-test-part', 'post_title' => 'Test part', 'post_content' => '<!-- wp:paragraph --><p>Old</p><!-- /wp:paragraph -->' ) );
	$post = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Hello test', 'post_content' => 'Classic' ) );
	return array( 'part' => $part, 'post' => $post );
} );
$part_read = Abilities::run( 'get-page', array( 'site_id' => $target, 'post_id' => $layout['part'] ) );
T::ok( is_array( $part_read ) && false !== strpos( wp_json_encode( $part_read ), 'Old' ), 'get-page reads a template part' );
$part_edit = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'update', 'post_id' => $layout['part'], 'content' => '<!-- wp:paragraph --><p>New</p><!-- /wp:paragraph -->' ) );
T::ok( is_array( $part_edit ) && false !== strpos( Core::on_site( $target, static function () use ( $layout ) { return get_post_field( 'post_content', $layout['part'] ); } ), 'New' ), 'AI edits a template part on a subsite' );
$ai( 'rollback-operation', array( 'backup_id' => $part_edit['backup_id'] ) );
T::ok( false !== strpos( Core::on_site( $target, static function () use ( $layout ) { return get_post_field( 'post_content', $layout['part'] ); } ), 'Old' ), 'Template part edit rolls back' );
T::error( $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'update', 'post_id' => $layout['part'], 'slug' => 'x' ) ), 'Template parts accept title and content only' );
T::error( $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'publish', 'post_id' => $layout['part'] ) ), 'Template parts cannot be published' );
$post_trash = $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'trash', 'post_id' => $layout['post'] ) );
T::same( 'trash', is_array( $post_trash ) ? $post_trash['status'] : '', 'AI trashes a post on a subsite' );
$ai( 'rollback-operation', array( 'backup_id' => $post_trash['backup_id'] ) );
T::same( 'publish', Core::on_site( $target, static function () use ( $layout ) { return get_post_status( $layout['post'] ); } ), 'Post trash rolls back' );
T::error( $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'set-front', 'post_id' => $layout['post'] ) ), 'A post cannot be the front page' );

// Without the AI switch every write is refused.
update_site_option( Operations::WRITE_OPTION, false );
T::error( $ai( 'manage-page', array( 'site_id' => $target, 'operation' => 'create', 'title' => 'Blocked' ) ), 'AI writes refused while AI permissions are off' );


$tfv_cleanup();
