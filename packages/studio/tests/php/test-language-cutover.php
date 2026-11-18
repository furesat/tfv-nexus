<?php
// phpcs:disable -- Integration test for the CCT language-network cutover (ported from tests/phpunit/NetworkLanguageCutoverTest.php so it runs on a real dev Multisite without the WP PHPUnit library).
use TFV\Studio\Network\Root_Language;
use TFV\Studio\Network\Section_Migration;
use TFV\Studio\Network\Operations;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Abilities;

// Accept-Language negotiation (pure function, also runs on single site).
T::same( 'fr', Root_Language::parse_language( 'de;q=0.2,fr-FR;q=0.9,en;q=0.5' ), 'q-values pick the highest weight' );
T::same( 'hr', Root_Language::parse_language( 'sr-Latn-RS,fr;q=0.2' ), 'Serbian Latin maps to Croatian' );
T::same( 'hr', Root_Language::parse_language( 'bs-BA,en;q=0.7' ), 'Bosnian maps to Croatian' );
T::same( 'en', Root_Language::parse_language( 'it-IT,it;q=0.9' ), 'Unsupported languages fall back to English' );
T::same( 'en', Root_Language::parse_language( 'de;q=0, en;q=1' ), 'q=0 excludes a language' );
T::same( 'de', Root_Language::parse_language( 'de;q=0.5,fr;q=0.5' ), 'Ties keep header order' );
T::same( 'en', Root_Language::parse_language( '' ), 'Empty header falls back to English' );

$defs = Abilities::definitions();
T::ok( ! empty( $defs['verify-site']['readonly'] ), 'verify-site is read-only' );
foreach ( array( 'migrate-section', 'prepare-site', 'redirect-section', 'configure-root-redirect' ) as $ability ) {
	T::ok( isset( $defs[ $ability ] ) && in_array( 'preview_token', $defs[ $ability ]['schema']['required'], true ) && in_array( 'confirmation', $defs[ $ability ]['schema']['required'], true ), "$ability requires preview token and confirmation" );
}

if ( ! is_multisite() ) {
	echo "  (multisite part skipped: not a Multisite installation)\n";
	return;
}

T::error( Abilities::run( 'migrate-section', array( 'preview_token' => 'invalid', 'confirmation' => 'CONFIRM MIGRATE-SECTION' ) ), 'Invalid migrate-section token rejected' );

// Root request detection.
$tfv_uri    = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : null;
$tfv_method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach ( array( '/reisen/istrien-classic/', '/wp-admin/', '/wp-json/' ) as $tfv_path ) {
	$_SERVER['REQUEST_URI'] = $tfv_path;
	T::ok( ! Root_Language::is_root_request(), "No language redirect for $tfv_path" );
}
$_SERVER['REQUEST_URI'] = '/';
T::ok( Root_Language::is_root_request(), 'Root path is a redirect candidate' );
$_SERVER['REQUEST_METHOD'] = 'POST';
T::ok( ! Root_Language::is_root_request(), 'POST to the root is never redirected' );
$_SERVER['REQUEST_URI']    = $tfv_uri;
$_SERVER['REQUEST_METHOD'] = $tfv_method;

$source    = get_main_site_id();
$tfv_start = get_current_blog_id();
$tfv_made  = array();

$image_id = Core::on_site( $source, static function () {
	$png  = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Xn8AAAAASUVORK5CYII=', true );
	$bits = wp_upload_bits( 'migration-test.png', null, $png );
	if ( ! empty( $bits['error'] ) ) {
		return 0;
	}
	return wp_insert_attachment( array( 'post_type' => 'attachment', 'post_mime_type' => 'image/png', 'post_title' => 'Migration test', 'post_status' => 'inherit' ), $bits['file'] );
} );
T::ok( $image_id > 0, 'Fixture image created' );

$build = static function ( $code ) use ( $source, $image_id, &$tfv_made ) {
	return Core::on_site( $source, static function () use ( $code, $image_id, &$tfv_made ) {
		$parent = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'cct-' . $code, 'post_title' => strtoupper( $code ) . ' Croatia Classic Tours' ) );
		$reisen = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $parent, 'post_name' => 'reisen', 'post_title' => 'Reisen' ) );
		$tfv_made[] = $parent;
		$tfv_made[] = $reisen;
		foreach ( array( 'istrien-classic', 'kvarner-bucht', 'plitvicer-seen', 'dalmatien-classic', 'zentral-kroatien', 'kroatien-herbsttour' ) as $index => $slug ) {
			$url    = home_url( '/cct-' . $code . '/reisen/istrien-classic/' );
			$markup = '<!-- wp:tfv/hero {"imageId":' . $image_id . ',"buttons":[{"text":"Book","url":"' . $url . '"}]} /-->' . '<!-- wp:paragraph --><p><a href="' . $url . '">Book</a> <a href="/cct-' . $code . '/kontakt/">Kontakt</a></p><!-- /wp:paragraph -->';
			$id     = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $reisen, 'post_name' => $slug, 'post_title' => $slug, 'post_content' => $markup, 'menu_order' => $index ) ) );
			$tfv_made[] = $id;
			if ( 0 === $index ) {
				set_post_thumbnail( $id, $image_id );
			}
		}
		foreach ( array( 'ueber-uns', 'reiseberichte', 'faq', 'kontakt', 'impressum', 'datenschutz' ) as $slug ) {
			$tfv_made[] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $parent, 'post_name' => $slug, 'post_title' => $slug ) );
		}
		return array( 'root' => $parent );
	} );
};

$tfv_blogs = array();
foreach ( array( 'en', 'fr', 'hr' ) as $lang ) {
	$path = '/' . $lang . '/';
	if ( get_sites( array( 'path' => $path, 'count' => true ) ) ) {
		echo "  (skipping $lang: a site with path $path already exists on this dev network)\n";
		continue;
	}
	$target      = wpmu_create_blog( get_network()->domain, $path, 'CCT ' . strtoupper( $lang ), get_current_user_id() );
	$tfv_blogs[] = $target;
	// This freshly created disposable site may receive a default static front
	// page from WordPress/network bootstrap. Clear only its front-page pointer
	// so migration tests an empty target; production collision guards stay strict.
	Core::on_site( $target, static function () {
		update_option( 'page_on_front', 0 );
		update_option( 'show_on_front', 'posts' );
	} );
	$section     = $build( $lang );
	$plan        = Section_Migration::plan( array( 'source_site_id' => $source, 'source_root_page_id' => $section['root'], 'target_site_id' => $target, 'mode' => 'draft', 'overwrite_policy' => 'skip' ) );
	T::ok( is_array( $plan ), "$lang: migration plan created" . ( is_wp_error( $plan ) ? ': ' . $plan->get_error_message() : '' ) );
	if ( ! is_array( $plan ) ) {
		continue;
	}
	T::same( 14, $plan['page_count'], "$lang: plan covers the 14-page section" );
	$first = Section_Migration::migrate( $plan );
	T::ok( is_array( $first ), "$lang: section migrated" . ( is_wp_error( $first ) ? ': ' . $first->get_error_message() : '' ) );
	if ( ! is_array( $first ) ) {
		continue;
	}
	T::same( 14, count( $first['pages'] ), "$lang: 14 pages staged" );
	T::same( array(), $first['unresolved_links'], "$lang: no unresolved links" );
	T::same( array(), $first['missing_media'], "$lang: no missing media" );
	$first_id = $first['pages'][0]['target_page_id'];
	$check    = Core::on_site( $target, static function () use ( $lang, $first_id ) {
		$page = get_page_by_path( 'reisen/istrien-classic', OBJECT, 'page' );
		return array(
			'exists'   => (bool) $page,
			'status'   => $page ? $page->post_status : '',
			'leftover' => $page ? substr_count( $page->post_content, '/cct-' . $lang . '/' ) : -1,
			'newlink'  => $page ? substr_count( $page->post_content, '/' . $lang . '/kontakt/' ) : 0,
			'front'    => (int) get_option( 'page_on_front' ) === $first_id,
			'thumb'    => $page ? (int) get_post_thumbnail_id( $page->ID ) : 0,
		);
	} );
	T::ok( $check['exists'], "$lang: hierarchy kept (reisen/istrien-classic resolves on the target)" );
	T::same( 'draft', $check['status'], "$lang: staged pages are drafts" );
	T::same( 0, $check['leftover'], "$lang: no /cct-$lang/ links remain" );
	T::ok( $check['newlink'] > 0, "$lang: relative links rewritten to the new path" );
	T::ok( $check['front'], "$lang: section root mapped to the target front page" );
	T::ok( $check['thumb'] > 0, "$lang: featured image remapped to a target attachment" );
	$again = Section_Migration::migrate( $plan );
	T::ok( is_array( $again ) && 14 === count( $again['pages'] ) && $first_id === $again['pages'][0]['target_page_id'], "$lang: re-run is idempotent" );
	$backups = Operations::backups();
	T::ok( true === Section_Migration::restore( $target, $backups[ $again['backup_id'] ]['state'] ) && true === Section_Migration::restore( $target, $backups[ $first['backup_id'] ]['state'] ), "$lang: rollback restores the target" );
	$after = Core::on_site( $target, static function () {
		return get_page_by_path( 'reisen/istrien-classic', OBJECT, 'page' );
	} );
	T::ok( ! $after || 'trash' === $after->post_status, "$lang: rolled-back pages are gone from the target" );
	T::same( $tfv_start, get_current_blog_id(), "$lang: site context restored" );
}

// Cleanup.
Core::on_site( $source, static function () use ( $tfv_made, $image_id ) {
	foreach ( $tfv_made as $id ) {
		wp_delete_post( $id, true );
	}
	wp_delete_attachment( $image_id, true );
} );
require_once ABSPATH . 'wp-admin/includes/ms.php';
foreach ( $tfv_blogs as $blog ) {
	wpmu_delete_blog( $blog, true );
}
