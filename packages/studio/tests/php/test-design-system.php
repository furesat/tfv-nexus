<?php
// phpcs:disable
use TFV\Studio\Design_System as DS;

/** WCAG relative luminance contrast ratio. */
function tfv_test_contrast( $a, $b ) {
	$lum = static function ( $hex ) {
		$hex = ltrim( $hex, '#' );
		$c   = array();
		foreach ( array( 0, 2, 4 ) as $i ) {
			$v   = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	};
	$l1 = $lum( $a );
	$l2 = $lum( $b );
	return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
}

$presets = DS::presets();
T::ok( count( $presets ) >= 10, 'ten bundled design languages are registered' );
foreach ( array( 'alpine-luxury', 'mediterranean-travel', 'classic-heritage', 'modern-minimal', 'boutique-hotel', 'nordic-calm', 'desert-oasis', 'city-night', 'wellness-spa', 'riviera-deco' ) as $slug ) {
	T::ok( isset( $presets[ $slug ] ), "preset $slug exists" );
}

// Every preset must meet WCAG AA (4.5:1) for its text/background pairs.
foreach ( $presets as $slug => $preset ) {
	$t     = $preset['tokens'];
	$pairs = array(
		'ink on surface'        => array( $t['ink'], $t['surface'] ),
		'ink on surface_alt'    => array( $t['ink'], $t['surface_alt'] ),
		'muted on surface'      => array( $t['muted'], $t['surface'] ),
		'muted on surface_alt'  => array( $t['muted'], $t['surface_alt'] ),
		'accent on surface'     => array( $t['accent'], $t['surface'] ),
		'accent on surface_alt' => array( $t['accent'], $t['surface_alt'] ),
		'on_primary on primary' => array( $t['on_primary'], $t['primary'] ),
	);
	foreach ( $pairs as $name => $pair ) {
		$ratio = tfv_test_contrast( $pair[0], $pair[1] );
		T::ok( $ratio >= 4.5, sprintf( '%s: %s contrast %.2f >= 4.5', $slug, $name, $ratio ) );
	}
	T::ok( $t == DS::sanitize_tokens( $t ), "$slug tokens survive sanitization unchanged" );
	foreach ( array( 'heading_font', 'body_font' ) as $font ) {
		T::ok( is_readable( TFV_STUDIO_DIR . 'assets/fonts/' . $t[ $font ] . '-latin-wght-normal.woff2' ), "$slug: font file for $font is bundled" );
	}
}

// Sanitization rejects bad input.
T::same( array(), DS::sanitize_tokens( array( 'primary' => 'red;}body{display:none', 'bogus' => 1, 'heading_font' => 'comic-sans', 'shadow' => 'huge' ) ), 'invalid tokens are dropped' );
T::same( array( 'radius' => 40 ), DS::sanitize_tokens( array( 'radius' => 4000 ) ), 'numbers are clamped' );
T::same( array(), DS::sanitize_tokens( 'nope' ), 'non-array input yields no tokens' );

// Apply / override / rollback never touch content and can be undone.
$before  = DS::state();
$content = get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
$hash    = md5( serialize( array_map( static function ( $id ) { return get_post_field( 'post_content', $id ); }, $content ) ) );

$state = DS::apply_preset( 'alpine-luxury' );
T::same( 'alpine-luxury', $state['preset'], 'preset is applied' );
T::error( DS::apply_preset( 'does-not-exist' ), 'unknown preset is rejected' );
T::same( 'alpine-luxury', DS::state()['preset'], 'rejected preset leaves state unchanged' );

DS::update_tokens( array( 'primary' => '#123456' ) );
T::same( '#123456', DS::tokens()['primary'], 'token override is active' );
T::contains( '--tfv-color-primary', DS::tokens_css(), 'token CSS is generated' );
T::error( DS::update_tokens( array( 'primary' => 'javascript:alert(1)' ) ), 'invalid override is rejected' );

$theme_json = WP_Theme_JSON_Resolver::get_theme_data( array(), array( 'with_supports' => false ) )->get_raw_data();
wp_clean_theme_json_cache();
$palette    = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
$slugs      = wp_list_pluck( $palette, 'slug' );
T::ok( in_array( 'tfv-primary', $slugs, true ), 'brand colors are exposed in the Global Styles palette' );
T::ok( count( $slugs ) > 8, 'the theme\'s own palette is preserved next to the TFV colors' );
$families = wp_list_pluck( wp_get_global_settings( array( 'typography', 'fontFamilies', 'theme' ) ), 'slug' );
T::ok( in_array( 'tfv-heading', $families, true ) && in_array( 'tfv-body', $families, true ), 'font families are exposed in Global Styles' );

DS::rollback();
T::same( array(), DS::state()['overrides'], 'rollback removes the last override' );
T::same( 'alpine-luxury', DS::state()['preset'], 'rollback keeps the preset from before the override' );
DS::rollback();
T::same( $before['preset'], DS::state()['preset'], 'second rollback restores the original preset' );

$after = md5( serialize( array_map( static function ( $id ) { return get_post_field( 'post_content', $id ); }, $content ) ) );
T::same( $hash, $after, 'design changes never modify post content' );

// Own presets: save the current design under a name, apply, protect while active, delete.
$start = DS::state();
DS::apply_preset( 'nordic-calm' );
DS::update_tokens( array( 'primary' => '#224466', 'heading_scale' => 1.1 ) );
$slug = DS::save_custom_preset( 'Kunde Seehotel <b>X</b>' );
T::ok( is_string( $slug ) && 0 === strpos( $slug, 'custom-' ), 'current design can be saved as an own preset' );
T::error( DS::save_custom_preset( '   ' ), 'a preset needs a name' );
$all = DS::presets();
T::same( '#224466', $all[ $slug ]['tokens']['primary'], 'own preset keeps the adjusted brand color' );
T::lacks( '<b>', $all[ $slug ]['label'], 'preset names are sanitized' );
DS::apply_preset( 'modern-minimal' );
DS::apply_preset( $slug );
T::same( '#224466', DS::tokens()['primary'], 'own preset can be applied like a bundled one' );
T::contains( '--tfv-title-scale:1.1', DS::tokens_css(), 'site-wide heading scale is part of the design' );
T::error( DS::delete_custom_preset( $slug ), 'the active preset cannot be deleted' );

// Export / import.
$export = DS::export();
DS::apply_preset( 'city-night' );
T::same( '#14161a', DS::tokens()['surface'], 'dark design language is applied' );
$imported = DS::import( $export );
T::ok( ! is_wp_error( $imported ) && '#224466' === DS::tokens()['primary'], 'an exported design can be imported again' );
T::error( DS::import( '{"tokens":{"primary":"#000000"}}' ), 'foreign JSON is rejected' );
T::error( DS::import( 'not json' ), 'invalid JSON is rejected' );
$evil = DS::import( wp_json_encode( array( 'tfv_design' => 1, 'preset' => 'classic-heritage', 'tokens' => array( 'primary' => '#101010', 'surface' => 'url(javascript:alert(1))', 'bogus' => 'x' ) ) ) );
T::ok( ! is_wp_error( $evil ) && '#101010' === DS::tokens()['primary'] && '#f5f0e4' === DS::tokens()['surface'], 'import only takes validated tokens' );

DS::apply_preset( 'classic-heritage' );
T::same( true, DS::delete_custom_preset( $slug ), 'an inactive own preset can be deleted' );
T::ok( ! isset( DS::presets()[ $slug ] ), 'deleted preset is gone' );
update_option( DS::OPTION, $start );
delete_option( DS::HISTORY_OPTION );
wp_clean_theme_json_cache();

// Preview needs capability + nonce.
$_GET['tfv_preview_preset'] = 'modern-minimal';
$_GET['_tfv_nonce']         = 'invalid';
T::same( '', DS::preview_preset(), 'preview without a valid nonce is ignored' );
$_GET['_tfv_nonce'] = wp_create_nonce( 'tfv_preview_preset' );
T::same( 'modern-minimal', DS::preview_preset(), 'preview with nonce and capability works' );
T::same( $before['preset'], DS::state()['preset'], 'preview does not change the stored state' );
T::user( 'subscriber' );
$_GET['_tfv_nonce'] = wp_create_nonce( 'tfv_preview_preset' );
T::same( '', DS::preview_preset(), 'preview is denied without edit_theme_options' );
unset( $_GET['tfv_preview_preset'], $_GET['_tfv_nonce'] );
T::admin();
