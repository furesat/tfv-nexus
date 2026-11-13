<?php
// phpcs:disable -- Integration test: AI guide, editability audit, payload aliases, big-page reads, template repair.
use TFV\Studio\Abilities as Studio;

$guide = Studio::run( 'get-ai-guide', array() );
T::ok( is_array( $guide ) && false !== strpos( $guide['guide'], 'Rules for sites the customer can edit' ), 'Full AI guide returned' );
$rules = Studio::run( 'get-ai-guide', array( 'topic' => 'rules' ) );
T::ok( 0 === strpos( $rules['guide'], '## 3.' ) && false === strpos( $rules['guide'], '## 4.' ), 'Guide topic returns one section' );
$net = Studio::run( 'get-ai-guide', array( 'topic' => 'network' ) );
T::ok( 0 === strpos( $net['guide'], '### 2.2' ), 'Network section returned' );

// Editability audit on a deliberately bad page.
$bad = wp_insert_post( wp_slash( array(
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_title'   => 'Audit me',
	'post_content' => '<!-- wp:html --><div style="color:red">Hard</div><!-- /wp:html --><!-- wp:image --><figure class="wp-block-image"><img src="https://example.com/a.jpg"/></figure><!-- /wp:image --><!-- wp:group {"className":"zz-brand"} --><div class="wp-block-group zz-brand"></div><!-- /wp:group --><!-- wp:acme/slider /-->',
) ) );
$css_before = wp_get_custom_css();
wp_update_custom_css_post( '.zz-brand{color:#111!important}.tfv-hero__heading{font-size:80px!important}' );
$audit = Studio::run( 'audit-editability', array( 'post_id' => $bad ) );
$issues = is_array( $audit ) ? wp_json_encode( $audit['findings'] ) : '';
T::ok( is_array( $audit ) && $audit['counts']['high'] >= 3 && $audit['score'] < 80, 'Audit flags a page that the customer cannot edit (score ' . ( is_array( $audit ) ? $audit['score'] : '?' ) . ')' );
T::ok( false !== strpos( $issues, 'Custom HTML' ), 'Custom HTML block found' );
T::ok( false !== strpos( $issues, 'acme\/slider' ), 'Block of an inactive plugin found' );
T::ok( false !== strpos( $issues, 'TFV\/core block classes' ), 'CSS overriding block settings found' );
T::ok( false !== strpos( $issues, 'zz-brand' ), 'Block styled only by a CSS class found' );
T::ok( false !== strpos( $issues, 'linked by URL only' ) && false !== strpos( $issues, 'alt text' ), 'Image without media ID and alt found' );
$good = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Clean', 'post_content' => '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->' ) ) );
wp_update_custom_css_post( '' );
$clean = Studio::run( 'audit-editability', array( 'post_id' => $good ) );
T::same( 0, is_array( $clean ) ? $clean['counts']['high'] : -1, 'Clean block page passes' );
wp_update_custom_css_post( $css_before );
wp_delete_post( $bad, true );
wp_delete_post( $good, true );

if ( ! is_multisite() ) {
	echo "  (multisite part skipped)\n";
	return;
}
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;

$writes_before = get_site_option( Operations::WRITE_OPTION, false );
update_site_option( Operations::WRITE_OPTION, true );
$blog = wpmu_create_blog( get_network()->domain, '/tfv-guide-' . wp_rand( 1000, 9999 ) . '/', 'Guide', get_current_user_id() );
register_shutdown_function( static function () use ( $blog, $writes_before ) {
	update_site_option( Operations::WRITE_OPTION, $writes_before );
	require_once ABSPATH . 'wp-admin/includes/ms.php';
	if ( get_site( $blog ) ) {
		wpmu_delete_blog( $blog, true );
	}
} );

// REST-style wrappers and aliases ChatGPT used.
$sites = Abilities::run( 'list-sites', array( 'input' => array( 'page' => 1, 'per_page' => 5 ) ) );
T::ok( is_array( $sites ) && ! is_wp_error( $sites ), '"input" wrapper accepted' );
$page_id = Core::on_site( $blog, static function () {
	return wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Alias', 'post_name' => 'alias', 'post_content' => str_repeat( '<!-- wp:paragraph --><p>' . str_repeat( 'x', 990 ) . '</p><!-- /wp:paragraph -->', 70 ) ) );
} );
$flat = Abilities::run( 'get-sync-preview', array( 'action' => 'publish-page', 'site_id' => $blog, 'page_id' => $page_id ) );
T::ok( is_array( $flat ) && ! empty( $flat['preview_token'] ), 'Flat preview payload and page_id alias accepted' . ( is_wp_error( $flat ) ? ': ' . $flat->get_error_message() : '' ) );
$header = Abilities::run( 'get-sync-preview', array( 'action' => 'sync-layout', 'payload' => array( 'source_site_id' => get_main_site_id(), 'target_site_id' => $blog, 'kind' => 'header' ) ) );
T::ok( ! is_wp_error( $header ) || 'tfv_nm_invalid' !== $header->get_error_code(), 'kind "header" is understood' . ( is_wp_error( $header ) ? ' (' . $header->get_error_message() . ')' : '' ) );
$links = Abilities::run( 'get-sync-preview', array( 'action' => 'link-translations', 'payload' => array( 'group_key' => 'x', 'mappings' => array( array( 'site_id' => 1, 'page_id' => 1 ) ) ) ) );
T::ok( ! is_wp_error( $links ) || false === strpos( $links->get_error_message(), 'group key' ), 'link-translations aliases reach real validation' . ( is_wp_error( $links ) ? ' (' . $links->get_error_message() . ')' : '' ) );
$err  = Abilities::run( 'get-sync-preview', array( 'action' => 'publish-page', 'payload' => array( 'site_id' => $blog ) ) );
$data = is_wp_error( $err ) ? $err->get_error_data() : array();
T::ok( ! empty( $data['next_action'] ), 'Invalid payload error carries next_action' );

// Big page: outline only, then one block / offset.
$big = Abilities::run( 'get-page', array( 'site_id' => $blog, 'post_id' => $page_id ) );
T::ok( is_array( $big ) && ! empty( $big['content_truncated'] ) && '' === $big['content'] && 70 === count( $big['outline'] ), 'Page over 60 KB returns the outline only' );
$one = Abilities::run( 'get-page', array( 'site_id' => $blog, 'post_id' => $page_id, 'block' => '3' ) );
T::ok( is_array( $one ) && 0 === strpos( $one['content'], '<!-- wp:paragraph -->' ) && strlen( $one['content'] ) < 1100, 'One block read by path' );
$chunk = Abilities::run( 'get-page', array( 'site_id' => $blog, 'post_id' => $page_id, 'offset' => 0, 'length' => 30000 ) );
T::ok( is_array( $chunk ) && 30000 === strlen( $chunk['content'] ) && 30000 === $chunk['next_offset'], 'Content paged with offset/length' );

// A stale page template no longer blocks publishing.
Core::on_site( $blog, static function () use ( $page_id ) {
	update_post_meta( $page_id, '_wp_page_template', 'cct-missing-template' );
} );
$preview = Abilities::run( 'get-sync-preview', array( 'action' => 'publish-page', 'payload' => array( 'site_id' => $blog, 'post_id' => $page_id ) ) );
$pub     = Abilities::run( 'publish-page', array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
T::ok( is_array( $pub ) && 'publish' === $pub['status'] && ! empty( $pub['warnings'] ), 'Page with a missing template is published with a warning' . ( is_wp_error( $pub ) ? ': ' . $pub->get_error_message() : '' ) );
$already = Abilities::run( 'get-sync-preview', array( 'action' => 'publish-page', 'payload' => array( 'site_id' => $blog, 'post_id' => $page_id ) ) );
$data    = is_wp_error( $already ) ? $already->get_error_data() : array();
T::ok( isset( $data['next_action'] ) && false !== strpos( $data['next_action'], 'manage-page' ), 'Already-live page points to manage-page' );

// Templates and media inside layout are copied.
$tpl = Core::on_site( get_main_site_id(), static function () {
	$png  = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Xn8AAAAASUVORK5CYII=' );
	$bits = wp_upload_bits( 'tpl-bg.png', null, $png );
	$att  = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'bg', 'post_status' => 'inherit' ), $bits['file'] );
	$id   = wp_insert_post( wp_slash( array( 'post_type' => 'wp_template', 'post_status' => 'publish', 'post_name' => 'tfv-test-landing', 'post_title' => 'TFV test landing', 'post_content' => '<!-- wp:cover {"url":"' . $bits['url'] . '"} --><div class="wp-block-cover"><img class="wp-block-cover__image-background" src="' . $bits['url'] . '"/></div><!-- /wp:cover --><!-- wp:post-content /-->' ) ) );
	wp_set_object_terms( $id, get_stylesheet(), 'wp_theme' );
	return array( 'id' => $id, 'att' => $att, 'url' => $bits['url'] );
} );
$copy = $preview = Abilities::run( 'get-sync-preview', array( 'action' => 'sync-layout', 'payload' => array( 'source_site_id' => get_main_site_id(), 'target_site_id' => $blog, 'kind' => 'template', 'slug' => 'tfv-test-landing' ) ) );
$done = is_array( $preview ) ? Abilities::run( 'sync-layout', array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) ) : $preview;
T::ok( is_array( $done ) && $done['target_post_id'] > 0, 'Site Editor template copied with its image' . ( is_wp_error( $done ) ? ': ' . $done->get_error_message() : '' ) );
$copied = Core::on_site( $blog, static function () use ( $done ) {
	$p = get_post( is_array( $done ) ? $done['target_post_id'] : 0 );
	$u = wp_get_upload_dir();
	return $p ? array( 'content' => $p->post_content, 'base' => $u['baseurl'], 'valid' => \TFV\Studio\Network\Core::page_template_valid( 'tfv-test-landing' ) ) : array( 'content' => '', 'base' => 'x', 'valid' => false );
} );
T::ok( false !== strpos( $copied['content'], $copied['base'] ) && false === strpos( $copied['content'], $tpl['url'] ), 'Image URL rewritten to the target media library' );
T::ok( $copied['valid'], 'Copied template can be assigned to pages on the target' );
Core::on_site( get_main_site_id(), static function () use ( $tpl ) {
	wp_delete_post( $tpl['id'], true );
	wp_delete_attachment( $tpl['att'], true );
} );
