<?php
// phpcs:disable
use TFV\Studio\Abilities as A;
use TFV\Studio\Audit_Log;
use TFV\Studio\Design_System;

$has_api = function_exists( 'wp_get_ability' );
T::ok( true, $has_api ? 'Abilities API available' : 'Abilities API not available – testing the internal runner only' );

/** Runs an ability through the Abilities API when available (permission + schema + execute). */
function tfv_run( $name, $input = array() ) {
	if ( function_exists( 'wp_get_ability' ) ) {
		$ability = wp_get_ability( 'tfv-studio/' . $name );
		if ( ! $ability ) {
			return new WP_Error( 'missing', 'ability not registered' );
		}
		return $input ? $ability->execute( $input ) : $ability->execute();
	}
	$can = A::can( $name, $input );
	if ( true !== $can ) {
		return is_wp_error( $can ) ? $can : new WP_Error( 'forbidden', 'forbidden' );
	}
	return A::run( $name, $input );
}

if ( $has_api ) {
	foreach ( array_keys( A::definitions() ) as $name ) {
		T::ok( wp_has_ability( 'tfv-studio/' . $name ), "ability tfv-studio/$name is registered" );
	}
}

// --- Permissions ---------------------------------------------------------------
wp_set_current_user( 0 );
T::error( tfv_run( 'get-site-context' ), 'anonymous users cannot read the site context' );
T::error( tfv_run( 'apply-design-preset', array( 'preset' => 'modern-minimal' ) ), 'anonymous users cannot change the design' );
T::user( 'subscriber' );
T::error( tfv_run( 'create-page', array( 'title' => 'Nope' ) ), 'subscribers cannot create pages' );
T::user( 'editor' );
T::error( tfv_run( 'apply-design-preset', array( 'preset' => 'modern-minimal' ) ), 'editors cannot change the site design (edit_theme_options)' );
$ctx = tfv_run( 'get-site-context' );
T::ok( ! is_wp_error( $ctx ) && isset( $ctx['design']['active_preset'] ), 'editors can read the site context' );

// --- Create a premium hotel homepage ------------------------------------------
$page = tfv_run( 'create-page', array( 'title' => 'KI Hotel Startseite', 'template' => 'hotel-home', 'status' => 'publish', 'hero' => array( 'heading' => 'Willkommen im <em>Alpenhof</em>' ) ) );
T::ok( ! is_wp_error( $page ), 'create-page (hotel-home) succeeds' . ( is_wp_error( $page ) ? ': ' . $page->get_error_message() : '' ) );
$pid = $page['post_id'];
T::same( 'draft', get_post_status( $pid ), 'pages with inherited hotel template examples require review before publication' );
T::ok( ! empty( $page['publish_blocked'] ) && ! empty( $page['sample_content_warnings'] ), 'editors receive precise inherited-template review warnings' );
T::contains( 'Alpenhof', get_post_field( 'post_content', $pid ), 'hero overrides are merged into the template' );
T::contains( 'Alpenhof', apply_filters( 'the_content', get_post_field( 'post_content', $pid ) ), 'created page renders the new heading' );
T::user( 'author' );
T::error( tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'heading' => 'Hack' ) ) ), 'authors cannot edit pages of other users' );
T::admin();

T::error( tfv_run( 'create-page', array( 'title' => 'X', 'template' => 'nope' ) ), 'unknown page template is rejected' );
T::error( tfv_run( 'create-page', array( 'title' => 'X', 'sections' => array( 'hero-cinematic', 'nope' ) ) ), 'unknown pattern slug is rejected' );
$landing = tfv_run( 'create-page', array( 'title' => 'KI Dubrovnik', 'template' => 'destination-landing' ) );
T::same( 'draft', get_post_status( $landing['post_id'] ), 'pages are drafts by default' );

// --- Change the hero background image -----------------------------------------
require_once ABSPATH . 'wp-admin/includes/image.php';
$upload = wp_upload_bits( 'tfv-test.jpg', null, file_get_contents( TFV_STUDIO_DIR . 'assets/demo/inselbucht.jpg' ) );
$att    = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Test', 'post_status' => 'inherit' ), $upload['file'] );
wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $upload['file'] ) );
update_post_meta( $att, '_wp_attachment_image_alt', 'Bucht' );

$r = tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'imageId' => $att ) ) );
T::ok( ! is_wp_error( $r ), 'update-block sets the hero image' );
T::contains( 'tfv-test', apply_filters( 'the_content', get_post_field( 'post_content', $pid ) ), 'hero renders the Media Library image' );
T::contains( '"imageUrl":"http', get_post_field( 'post_content', $pid ), 'image URL is filled in for the editor preview' );
T::error( tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'imageId' => $pid ) ) ), 'non-image IDs are rejected' );
T::error( tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'nonsense' => 1 ) ) ), 'unknown attributes are rejected' );
T::error( tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'height' => 'gigantic' ) ) ), 'invalid enum values are rejected' );
T::error( tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'overlayOpacity' => 'dark' ) ) ), 'wrong types are rejected' );
T::error( tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => '0.0', 'attributes' => array( 'x' => 1 ) ) ), 'non-existing paths are rejected' );
T::error( tfv_run( 'update-block', array( 'post_id' => 99999999, 'block' => 'tfv/hero', 'attributes' => array( 'heading' => 'x' ) ) ), 'unknown posts are rejected' );

T::user( 'editor' );
if ( ! current_user_can( 'unfiltered_html' ) ) {
	tfv_run( 'update-block', array( 'post_id' => $pid, 'block' => 'tfv/hero', 'attributes' => array( 'text' => 'Sicher <script>alert(1)</script><strong>fett</strong>' ) ) );
	T::lacks( '<script', get_post_field( 'post_content', $pid ), 'markup from users without unfiltered_html is sanitized on save' );
}
T::admin();
T::lacks( '<script', apply_filters( 'the_content', '<!-- wp:tfv/hero {"text":"a<script>alert(1)</script>"} /-->' ), 'output is always sanitized on render' );

// --- Add three tour cards ------------------------------------------------------
$before = substr_count( get_post_field( 'post_content', $pid ), 'wp:tfv/card ' );
$r      = tfv_run( 'add-cards', array( 'post_id' => $pid, 'cards' => array(
	array( 'title' => 'Küstentour', 'text' => 'Entlang der Adria', 'features' => array( '7 Tage' ) ),
	array( 'title' => 'Inseltour', 'imageId' => $att ),
	array( 'title' => 'Bergtour', 'buttonText' => 'Details', 'buttonUrl' => '/bergtour' ),
) ) );
T::ok( ! is_wp_error( $r ), 'add-cards succeeds' . ( is_wp_error( $r ) ? ': ' . $r->get_error_message() : '' ) );
T::same( $before + 3, substr_count( get_post_field( 'post_content', $pid ), 'wp:tfv/card ' ), 'three cards were added' );
T::contains( 'Bergtour', apply_filters( 'the_content', get_post_field( 'post_content', $pid ) ), 'new cards are rendered' );
T::error( tfv_run( 'add-cards', array( 'post_id' => $pid, 'cards' => array( array( 'title' => 'X', 'hack' => 1 ) ) ) ), 'cards with unknown fields are rejected' );

$fresh = tfv_run( 'create-page', array( 'title' => 'KI Leer' ) );
$r     = tfv_run( 'add-cards', array( 'post_id' => $fresh['post_id'], 'cards' => array( array( 'title' => 'Solo' ) ), 'settings' => array( 'layout' => 'carousel' ) ) );
T::contains( 'wp:tfv/cards {"align":"wide","layout":"carousel"}', get_post_field( 'post_content', $fresh['post_id'] ), 'add-cards creates a cards block when none exists' );

// --- Connect a listing to the Tours collection ---------------------------------
$r = tfv_run( 'connect-collection', array( 'post_id' => $fresh['post_id'], 'block' => 'tfv/cards', 'collection' => 'tfv_tour', 'count' => 4 ) );
T::ok( ! is_wp_error( $r ), 'connect-collection succeeds' );
T::contains( '"source":"collection","collection":"tfv_tour","count":4', get_post_field( 'post_content', $fresh['post_id'] ), 'listing is connected to the Tours collection' );
T::error( tfv_run( 'connect-collection', array( 'post_id' => $fresh['post_id'], 'collection' => 'wp_users' ) ), 'unknown collections are rejected' );

// --- Create a responsive image gallery -----------------------------------------
$r = tfv_run( 'create-gallery', array( 'post_id' => $fresh['post_id'], 'image_ids' => array( $att ), 'layout' => 'masonry', 'columns' => 4 ) );
T::ok( ! is_wp_error( $r ), 'create-gallery succeeds' );
T::contains( 'tfv-gallery--masonry', apply_filters( 'the_content', get_post_field( 'post_content', $fresh['post_id'] ) ), 'gallery is rendered with the requested layout' );
T::error( tfv_run( 'create-gallery', array( 'post_id' => $fresh['post_id'], 'image_ids' => array( 99999999 ) ) ), 'gallery with unknown image IDs is rejected' );

// --- Add an animated testimonials section --------------------------------------
$r = tfv_run( 'insert-section', array( 'post_id' => $fresh['post_id'], 'block' => 'tfv/testimonials', 'attributes' => array( 'tfvAnimation' => array( 'entrance' => 'slide-up', 'stagger' => 120 ) ), 'inner_blocks' => array( array( 'attributes' => array( 'quote' => 'Testzitat aus dem automatischen Test', 'name' => 'Testperson' ) ) ) ) );
T::ok( ! is_wp_error( $r ), 'insert-section with a block and children succeeds' . ( is_wp_error( $r ) ? ': ' . $r->get_error_message() : '' ) );
$html = apply_filters( 'the_content', get_post_field( 'post_content', $fresh['post_id'] ) );
T::contains( 'Testzitat', $html, 'testimonial is rendered' );
T::contains( 'data-tfv-stagger="120"', $html, 'testimonials section is animated' );
T::error( tfv_run( 'insert-section', array( 'post_id' => $fresh['post_id'], 'block' => 'tfv/testimonials', 'inner_blocks' => array( array( 'block' => 'tfv/card' ) ) ) ), 'wrong child blocks are rejected' );
T::error( tfv_run( 'insert-section', array( 'post_id' => $fresh['post_id'], 'block' => 'core/html', 'attributes' => array() ) ), 'non-TFV blocks cannot be inserted' );
$r = tfv_run( 'insert-section', array( 'post_id' => $fresh['post_id'], 'pattern' => 'faq-accordion', 'position' => 'start' ) );
$outline = tfv_run( 'get-page-outline', array( 'post_id' => $fresh['post_id'] ) );
T::same( 'core/group', $outline['outline'][0]['block'], 'pattern is inserted at the requested position' );

// Draft patterns return exact review warnings; a published page must never inherit them silently.
T::ok( ! is_wp_error( $r ) && ! empty( $r['review_required'] ) && ! empty( $r['sample_content_warnings'] ) && ! empty( $r['warning_paths_relative'] ), 'draft insertion reports sample media and copy with relative block paths' );
$published = tfv_run( 'create-page', array( 'title' => 'Live guard fixture', 'status' => 'publish' ) );
T::same( 'publish', get_post_status( $published['post_id'] ), 'clean page may publish' );
$published_before = get_post_field( 'post_content', $published['post_id'] );
$blocked_pattern = tfv_run( 'insert-section', array( 'post_id' => $published['post_id'], 'pattern' => 'hero-cinematic' ) );
T::code( 'tfv_sample_pattern_live', $blocked_pattern, 'published page rejects sample-filled pattern' );
T::same( 409, is_wp_error( $blocked_pattern ) ? $blocked_pattern->get_error_data()['status'] : 0, 'live-pattern guard reports HTTP 409' );
T::same( $published_before, get_post_field( 'post_content', $published['post_id'] ), 'blocked pattern leaves published content byte-for-byte unchanged' );
$custom_live = tfv_run( 'insert-section', array( 'post_id' => $published['post_id'], 'block' => 'tfv/hero', 'attributes' => array( 'heading' => 'Verified copy', 'text' => 'Confirmed independent copy.' ) ) );
T::ok( ! is_wp_error( $custom_live ) && 'publish' === get_post_status( $published['post_id'] ), 'published page still accepts brand-specific editable blocks' );


// --- Remove ----------------------------------------------------------------------
$count = count( array_filter( $outline['outline'], static function ( $e ) { return false === strpos( $e['path'], '.' ); } ) );
$r     = tfv_run( 'remove-block', array( 'post_id' => $fresh['post_id'], 'block' => '0' ) );
$after = tfv_run( 'get-page-outline', array( 'post_id' => $fresh['post_id'] ) );
T::same( $count - 1, count( array_filter( $after['outline'], static function ( $e ) { return false === strpos( $e['path'], '.' ); } ) ), 'remove-block removes one top-level block' );
T::ok( count( wp_get_post_revisions( $fresh['post_id'] ) ) >= 2, 'changes are stored as revisions (undo in the editor)' );

// Content written by abilities round-trips through the block parser unchanged.
$content = get_post_field( 'post_content', $pid );
T::same( $content, TFV\Studio\Page_Builder::serialize( TFV\Studio\Page_Builder::parse( $content ) ), 'page content round-trips losslessly' );

// --- Design --------------------------------------------------------------------
$original = Design_System::state();
$r        = tfv_run( 'apply-design-preset', array( 'preset' => 'alpine-luxury' ) );
T::same( 'alpine-luxury', Design_System::state()['preset'], 'apply-design-preset switches to Alpine Luxury' );
$r = tfv_run( 'update-design-tokens', array( 'tokens' => array( 'primary' => '#0a3d62', 'evil' => 'x' ) ) );
T::same( '#0a3d62', Design_System::tokens()['primary'], 'update-design-tokens changes the brand color' );
T::same( array( 'evil' ), $r['ignored'], 'unknown tokens are reported as ignored' );
T::error( tfv_run( 'apply-design-preset', array( 'preset' => 'neon' ) ), 'unknown presets are rejected' );
tfv_run( 'rollback-design' );
tfv_run( 'rollback-design' );
T::same( $original['preset'], Design_System::state()['preset'], 'rollback-design restores the earlier design' );

// --- Collections ---------------------------------------------------------------
$item = tfv_run( 'save-collection-item', array( 'collection' => 'tfv_tour', 'title' => 'KI Testtour', 'excerpt' => 'Kurz', 'status' => 'publish', 'fields' => array( 'duration' => '3 Tage', 'price' => 'abc', 'features' => array( 'Eins' ) ) ) );
T::ok( ! is_wp_error( $item ), 'save-collection-item creates an entry' . ( is_wp_error( $item ) ? ': ' . $item->get_error_message() : '' ) );
T::same( '', $item['item']['price'], 'invalid prices sent by an assistant are dropped' );
T::same( '3 Tage', $item['item']['facts'][0]['value'], 'fields are stored' );
T::error( tfv_run( 'save-collection-item', array( 'collection' => 'tfv_tour', 'title' => 'X', 'fields' => array( 'wp_capabilities' => 'admin' ) ) ), 'unknown fields are rejected' );
T::error( tfv_run( 'save-collection-item', array( 'collection' => 'page', 'title' => 'X' ) ), 'non-collections are rejected' );
$list = tfv_run( 'list-collection-items', array( 'collection' => 'tfv_tour', 'count' => 48 ) );
T::ok( in_array( 'KI Testtour', wp_list_pluck( $list['items'], 'title' ), true ), 'new entry is listed' );
$upd = tfv_run( 'save-collection-item', array( 'collection' => 'tfv_tour', 'id' => $item['id'], 'fields' => array( 'price' => '990' ) ) );
T::contains( '990', $upd['item']['price'], 'entry can be updated' );
$before_item_title    = get_the_title( $item['id'] );
$before_item_duration = get_post_meta( $item['id'], 'tfv_duration', true );
$invalid_update       = tfv_run( 'save-collection-item', array( 'collection' => 'tfv_tour', 'id' => $item['id'], 'title' => 'Must not write', 'fields' => array( 'duration' => '999 Tage' ), 'image_id' => 99999999 ) );
T::code( 'tfv_invalid_media', $invalid_update, 'collection update rejects an unknown image' );
T::same( $before_item_title, get_the_title( $item['id'] ), 'invalid image leaves existing item title intact' );
T::same( $before_item_duration, get_post_meta( $item['id'], 'tfv_duration', true ), 'invalid image leaves collection metadata intact' );
$drafts_before = (int) wp_count_posts( 'tfv_tour' )->draft;
$invalid_new   = tfv_run( 'save-collection-item', array( 'collection' => 'tfv_tour', 'title' => 'Must not exist', 'image_id' => 99999999 ) );
T::code( 'tfv_invalid_media', $invalid_new, 'new collection entry rejects invalid image before creating anything' );
T::same( $drafts_before, (int) wp_count_posts( 'tfv_tour' )->draft, 'invalid image does not leave a phantom draft entry' );


// --- Read abilities --------------------------------------------------------------
$blocks = tfv_run( 'list-blocks' );
T::ok( isset( $blocks['blocks']['tfv/hero']['attributes']['heading'] ), 'list-blocks documents block attributes' );
$patterns = tfv_run( 'list-patterns', array( 'category' => 'tfv-hero' ) );
T::ok( count( $patterns['patterns'] ) >= 3, 'list-patterns filters by category' );

// --- Audit log -------------------------------------------------------------------
$log = Audit_Log::recent( 100 );
T::ok( in_array( 'tfv-studio/create-page', wp_list_pluck( $log, 'action' ), true ), 'changes are written to the audit log' );
T::ok( ! in_array( 'tfv-studio/get-site-context', wp_list_pluck( $log, 'action' ), true ), 'read-only calls are not logged' );

// --- REST mirror -----------------------------------------------------------------
$request = new WP_REST_Request( 'POST', '/tfv-studio/v1/run/list-design-presets' );
$request->set_header( 'content-type', 'application/json' );
$request->set_body( '{}' );
T::same( 200, rest_do_request( $request )->get_status(), 'REST mirror works for logged-in users' );
wp_set_current_user( 0 );
T::ok( in_array( rest_do_request( $request )->get_status(), array( 401, 403 ), true ), 'REST mirror rejects anonymous requests' );
$request = new WP_REST_Request( 'POST', '/tfv-studio/v1/run/create-page' );
$request->set_header( 'content-type', 'application/json' );
$request->set_body( '{"title":"x","evil":1}' );
T::admin();
T::same( 400, rest_do_request( $request )->get_status(), 'REST mirror validates input against the schema' );

// Cleanup.
foreach ( array( $pid, $landing['post_id'], $fresh['post_id'], $published['post_id'], $item['id'] ) as $id ) {
	wp_delete_post( $id, true );
}
wp_delete_attachment( $att, true );
