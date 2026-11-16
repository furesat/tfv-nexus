<?php
// phpcs:disable -- Integration test for the AI convenience tools: get-page, status, one-call cutover, auto translations, navigation, settings, media, design tools on any site, error hints.
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Links;
use TFV\Studio\Network\Operations;

$defs = Abilities::definitions();
foreach ( array( 'get-page', 'list-navigation', 'get-cutover-status' ) as $ability ) {
	T::ok( ! empty( $defs[ $ability ]['readonly'] ), "$ability is read-only" );
}
foreach ( array( 'cutover-language', 'link-translations-auto', 'manage-navigation', 'update-site-settings', 'upload-media' ) as $ability ) {
	T::ok( isset( $defs[ $ability ] ) && in_array( 'confirmation', $defs[ $ability ]['schema']['required'], true ), "$ability is a confirmed write ability" );
}
if ( ! is_multisite() ) {
	echo "  (multisite part skipped)\n";
	return;
}
foreach ( array( '/en/', '/fr/' ) as $path ) {
	if ( get_sites( array( 'path' => $path, 'count' => true ) ) ) {
		echo "  (skipped: $path already exists on this dev network)\n";
		return;
	}
}

$ai = static function ( $action, $payload ) {
	$preview = Abilities::run( 'get-sync-preview', array( 'action' => $action, 'payload' => $payload ) );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	return Abilities::run( $action, array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
};
$msg = static function ( $result ) {
	return is_wp_error( $result ) ? ': ' . $result->get_error_message() : '';
};

$writes_before = get_site_option( Operations::WRITE_OPTION, false );
$links_before  = Links::groups();
update_site_option( Operations::WRITE_OPTION, true );
$source = get_main_site_id();
$en     = wpmu_create_blog( get_network()->domain, '/en/', 'EN', get_current_user_id() );
$fr     = wpmu_create_blog( get_network()->domain, '/fr/', 'FR', get_current_user_id() );
$made   = array();
$cleanup = static function () use ( &$made, $source, $en, $fr, $writes_before, $links_before ) {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	update_site_option( Operations::WRITE_OPTION, $writes_before );
	update_site_option( Links::OPTION, $links_before );
	Core::on_site( $source, static function () use ( $made ) {
		foreach ( $made as $id ) {
			wp_delete_post( $id, true );
		}
	} );
	require_once ABSPATH . 'wp-admin/includes/ms.php';
	wpmu_delete_blog( $en, true );
	wpmu_delete_blog( $fr, true );
};
register_shutdown_function( $cleanup );

// Source sections /cct-en/ and /cct-fr/ with the same German slugs, plus a PDF.
$pdf_id = Core::on_site( $source, static function () use ( &$made ) {
	$bits = wp_upload_bits( 'tfv-brochure.pdf', null, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n" );
	$id   = wp_insert_attachment( array( 'post_mime_type' => 'application/pdf', 'post_title' => 'Brochure', 'post_status' => 'inherit' ), $bits['file'] );
	$made[] = $id;
	return $id;
} );
$roots = array();
foreach ( array( 'en', 'fr' ) as $code ) {
	$roots[ $code ] = Core::on_site( $source, static function () use ( $code, $pdf_id, &$made ) {
		$root = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'cct-' . $code, 'post_title' => strtoupper( $code ) ) );
		$made[] = $root;
		$made[] = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $root, 'post_name' => 'reisen', 'post_title' => 'Tours', 'post_content' => '<!-- wp:paragraph --><p><a href="' . wp_get_attachment_url( $pdf_id ) . '">Brochure</a></p><!-- /wp:paragraph -->' ) ) );
		$made[] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $root, 'post_name' => 'kontakt', 'post_title' => 'Contact' ) );
		return $root;
	} );
}

// Status before anything: next step is the cutover.
$status = Abilities::run( 'get-cutover-status', array() );
T::ok( is_array( $status ) && false !== strpos( $status['languages']['en']['next_step'], 'cutover-language' ), 'Status tells the AI to run cutover-language first' );
T::same( 0, $status['languages']['de']['site_id'], 'Missing DE site is reported' );

// Hints on refusals.
$bad = Abilities::run( 'get-sync-preview', array( 'action' => 'cutover-language', 'payload' => array( 'language' => 'en', 'target_site_id' => $source, 'source_root_page_id' => $roots['en'] ) ) );
$data = is_wp_error( $bad ) ? $bad->get_error_data() : array();
T::ok( ! empty( $data['next_action'] ), 'Refusals carry a next_action hint' );

// One-call cutover for EN and FR.
foreach ( array( 'en' => $en, 'fr' => $fr ) as $code => $site ) {
	$done = $ai( 'cutover-language', array( 'language' => $code, 'target_site_id' => $site, 'source_root_page_id' => $roots[ $code ] ) );
	T::ok( is_array( $done ) && $done['completed'], "$code: cutover-language completes in one call" . $msg( $done ) . ( is_array( $done ) && ! $done['completed'] ? ' ' . wp_json_encode( $done['steps'] ) : '' ) );
	$live = Core::on_site( $site, static function () use ( $pdf_id ) {
		$page = get_page_by_path( 'reisen', OBJECT, 'page' );
		$up   = wp_get_upload_dir();
		return array(
			'status' => $page ? $page->post_status : '',
			'lang'   => get_option( 'tfv_nm_language' ),
			'pdf'    => $page && false !== strpos( $page->post_content, $up['baseurl'] ) && false !== strpos( $page->post_content, '.pdf' ),
		);
	} );
	T::same( 'publish', $live['status'], "$code: section pages are live" );
	T::same( $code, $live['lang'], "$code: site prepared with its language" );
	T::ok( $live['pdf'], "$code: PDF copied to the language site's media library" );
}
$groups = Links::groups();
T::ok( isset( $groups['auto-reisen']['en'], $groups['auto-reisen']['fr'], $groups['auto-home'], $groups['auto-kontakt'] ), 'Translation groups created automatically' );
$status = Abilities::run( 'get-cutover-status', array() );
T::ok( 'publish' === $status['languages']['en']['migration']['mode'] && $status['languages']['en']['translation_groups'] >= 3, 'Status shows migration and translation links' );
T::ok( false !== strpos( $status['languages']['en']['next_step'], 'verify-site' ) || false !== strpos( $status['languages']['en']['next_step'], 'sync-site-layout' ), 'Status names the next step: ' . $status['languages']['en']['next_step'] );

// get-page on a subsite.
$reisen = Core::on_site( $en, static function () { return get_page_by_path( 'reisen', OBJECT, 'page' )->ID; } );
$page   = Abilities::run( 'get-page', array( 'site_id' => $en, 'post_id' => $reisen ) );
T::ok( is_array( $page ) && 'reisen' === $page['slug'] && false !== strpos( $page['content'], 'Brochure' ) && 'core/paragraph' === $page['outline'][0]['block'], 'get-page reads content and outline on a subsite' );
T::ok( isset( $page['translations']['fr'] ), 'get-page shows the translation group' );

// manage-page SEO meta.
$seo = $ai( 'manage-page', array( 'site_id' => $en, 'operation' => 'update', 'post_id' => $reisen, 'meta' => array( '_yoast_wpseo_metadesc' => 'Classic car tours' ) ) );
T::same( 'Classic car tours', Core::on_site( $en, static function () use ( $reisen ) { return get_post_meta( $reisen, '_yoast_wpseo_metadesc', true ); } ), 'SEO description set on a subsite page' . $msg( $seo ) );
$ai( 'rollback-operation', array( 'backup_id' => $seo['backup_id'] ) );
T::same( '', Core::on_site( $en, static function () use ( $reisen ) { return get_post_meta( $reisen, '_yoast_wpseo_metadesc', true ); } ), 'SEO change rolls back' );
T::error( $ai( 'manage-page', array( 'site_id' => $en, 'operation' => 'update', 'post_id' => $reisen, 'meta' => array( 'secret_key' => 'x' ) ) ), 'Unknown meta keys refused' );

// Navigation editing.
$menu = $ai( 'manage-navigation', array( 'site_id' => $en, 'operation' => 'create', 'title' => 'Main' ) );
T::ok( is_array( $menu ) && $menu['navigation_id'] > 0, 'Menu created on a subsite' . $msg( $menu ) );
$nav = $menu['navigation_id'];
$ai( 'manage-navigation', array( 'site_id' => $en, 'operation' => 'add-link', 'navigation_id' => $nav, 'label' => 'Tours', 'page_id' => $reisen ) );
$ai( 'manage-navigation', array( 'site_id' => $en, 'operation' => 'add-link', 'navigation_id' => $nav, 'label' => 'Blog', 'url' => 'https://example.com/blog/' ) );
$moved = $ai( 'manage-navigation', array( 'site_id' => $en, 'operation' => 'move-link', 'navigation_id' => $nav, 'index' => 1, 'to' => 0 ) );
$list  = Abilities::run( 'list-navigation', array( 'site_id' => $en ) );
$links = array();
foreach ( $list['menus'] as $m ) {
	if ( $m['id'] === $nav ) {
		$links = $m['links'];
	}
}
T::ok( 2 === count( $links ) && 'Blog' === $links[0]['label'] && 'Tours' === $links[1]['label'] && false !== strpos( $links[1]['url'], '/en/reisen/' ), 'Links added, page link resolved and reordered' );
$ai( 'rollback-operation', array( 'backup_id' => $moved['backup_id'] ) );
$list = Abilities::run( 'list-navigation', array( 'site_id' => $en ) );
foreach ( $list['menus'] as $m ) {
	if ( $m['id'] === $nav ) {
		$links = $m['links'];
	}
}
T::same( 'Tours', $links[0]['label'], 'Menu change rolls back' );
$removed = $ai( 'manage-navigation', array( 'site_id' => $en, 'operation' => 'remove-link', 'navigation_id' => $nav, 'index' => 0 ) );
T::ok( is_array( $removed ) && 1 === $removed['links'], 'Link removed' );
T::error( $ai( 'manage-navigation', array( 'site_id' => $en, 'operation' => 'remove-link', 'navigation_id' => $nav, 'index' => 9 ) ), 'Out-of-range link index refused' );

// Site settings.
$name_before = Core::on_site( $fr, static function () { return get_option( 'blogname' ); } );
$set = $ai( 'update-site-settings', array( 'site_id' => $fr, 'settings' => array( 'blogname' => 'Croatia Classic Tours FR', 'blogdescription' => 'Voyages' ) ) );
T::same( 'Croatia Classic Tours FR', Core::on_site( $fr, static function () { return get_option( 'blogname' ); } ), 'Site title changed on a subsite' . $msg( $set ) );
$ai( 'rollback-operation', array( 'backup_id' => $set['backup_id'] ) );
T::same( $name_before, Core::on_site( $fr, static function () { return get_option( 'blogname' ); } ), 'Settings roll back' );
T::error( $ai( 'update-site-settings', array( 'site_id' => $fr, 'settings' => array( 'siteurl' => 'http://evil.test' ) ) ), 'Settings outside the allowlist refused' );

// Media upload from base64.
$png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Xn8AAAAASUVORK5CYII=';
$up  = $ai( 'upload-media', array( 'site_id' => $fr, 'data' => $png, 'filename' => 'logo.png', 'alt' => 'Logo' ) );
T::ok( is_array( $up ) && $up['attachment_id'] > 0 && 'image/png' === $up['mime'] && false !== strpos( $up['url'], '/sites/' ), 'Image uploaded to a subsite' . $msg( $up ) );
$feat = $ai( 'manage-page', array( 'site_id' => $fr, 'operation' => 'update', 'post_id' => Core::on_site( $fr, static function () { return get_page_by_path( 'reisen', OBJECT, 'page' )->ID; } ), 'featured_image' => $up['attachment_id'] ) );
T::ok( is_array( $feat ), 'Uploaded image set as featured image' . $msg( $feat ) );
T::error( $ai( 'upload-media', array( 'site_id' => $fr, 'data' => base64_encode( '<?php echo 1;' ), 'filename' => 'x.php' ) ), 'Executable uploads refused' );
$ai( 'rollback-operation', array( 'backup_id' => $feat['backup_id'] ) );
$ai( 'rollback-operation', array( 'backup_id' => $up['backup_id'] ) );
T::ok( ! Core::on_site( $fr, static function () use ( $up ) { return get_post( $up['attachment_id'] ); } ), 'Upload rolls back' );

// Design tools on any site.
$studio = \TFV\Studio\Abilities::run( 'create-page', array( 'site_id' => $fr, 'title' => 'Studio FR', 'status' => 'draft' ) );
T::ok( is_array( $studio ) && $fr === $studio['site_id'] && 'Studio FR' === Core::on_site( $fr, static function () use ( $studio ) { return get_the_title( $studio['post_id'] ); } ), 'tfv-studio/create-page runs on a subsite' . $msg( $studio ) );
T::same( get_main_site_id(), get_current_blog_id(), 'Site context restored after a studio call' );
$ctx = \TFV\Studio\Abilities::run( 'get-site-context', array( 'site_id' => $fr ) );
T::ok( is_array( $ctx ) && $fr === $ctx['site_id'], 'tfv-studio/get-site-context reads a subsite' . $msg( $ctx ) );
T::error( \TFV\Studio\Abilities::run( 'get-site-context', array( 'site_id' => 999999 ) ), 'Unknown site refused by studio tools' );

// Pattern-generated content must never silently publish unrelated sample images and CTA links.
$review = \TFV\Studio\Abilities::run(
	'create-page',
	array(
		'site_id'  => $fr,
		'title'    => 'Template Review Fixture',
		'status'   => 'publish',
		'sections' => array( 'hero-cinematic', 'gallery-carousel', 'cta-dark' ),
		'hero'     => array(
			'heading' => 'Brand-specific heading',
			'text'    => 'A real brand description.',
		),
	)
);
T::ok( is_array( $review ) && ! empty( $review['review_required'] ) && ! empty( $review['publish_blocked'] ), 'Unreviewed pattern blocked' . ( is_wp_error( $review ) ? ': ' . $review->get_error_message() : '' ) );
T::same( 'draft', is_array( $review ) ? Core::on_site( $fr, static function () use ( $review ) { return get_post_status( $review['post_id'] ); } ) : '', 'Generated unreviewed page remains a draft' );
T::ok( is_array( $review ) && count( $review['sample_content_warnings'] ) > 3, 'Inherited pattern content is reported' );
$types = array_unique( wp_list_pluck( is_array( $review ) ? $review['sample_content_warnings'] : array(), 'type' ) );
T::ok( in_array( 'sample_media', $types, true ) && in_array( 'sample_link', $types, true ) && in_array( 'sample_text', $types, true ), 'Media, CTA links and copy all have actionable findings' );
$review_content = \TFV\Studio\Abilities::run( 'create-page', array( 'site_id' => $fr, 'title' => 'Blank Review Fixture', 'status' => 'publish' ) );
T::ok( is_array( $review_content ) && empty( $review_content['review_required'] ) && 'publish' === Core::on_site( $fr, static function () use ( $review_content ) { return get_post_status( $review_content['post_id'] ); } ), 'No template content does not require sample review' );

$inserted_hero = \TFV\Studio\Abilities::run(
	'create-page',
	array(
		'site_id'  => $fr,
		'title'    => 'Inserted Hero Template Fixture',
		'status'   => 'publish',
		'sections' => array( 'gallery-carousel' ),
		'hero'     => array( 'heading' => 'Brand-specific heading', 'text' => 'Brand-specific paragraph.' ),
	)
);
$inserted_types = wp_list_pluck( $inserted_hero['sample_content_warnings'], 'type' );
T::ok( ! empty( $inserted_hero['publish_blocked'] ) && in_array( 'sample_media', $inserted_types, true ), 'Inserted brand-specific hero does not hide gallery sample media' );

// Whole cutover rolls back.
$cutover = $ai( 'cutover-language', array( 'language' => 'en', 'target_site_id' => $en, 'source_root_page_id' => $roots['en'] ) );
T::ok( is_array( $cutover ) && $cutover['completed'], 'Re-running cutover-language is safe' . $msg( $cutover ) );

$cleanup();
