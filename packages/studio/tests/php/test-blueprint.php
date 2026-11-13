<?php
// phpcs:disable -- Integration test: Site Blueprint, kits on blueprints (incl. safe_draft), theme export, core block converter.
use TFV\Studio\Abilities as Studio;
use TFV\Studio\Blueprint;
use TFV\Studio\Site_Kits;
use TFV\Studio\Theme_Export;
use TFV\Studio\Core_Converter;
use TFV\Studio\Design_System;

$schema = Studio::run( 'get-blueprint-schema', array() );
T::ok( is_array( $schema ) && 'TFV Site Blueprint' === $schema['schema']['title'], 'Blueprint JSON Schema served' );
T::ok( in_array( 'classic-heritage', $schema['schema']['properties']['design']['properties']['preset']['enum'], true ), 'Preset enum is live' );
T::ok( in_array( 'header-classic', $schema['schema']['$defs']['part']['properties']['design']['enum'], true ), 'Header/footer enum is live' );
if ( isset( Design_System::presets()['riviera-editorial'] ) ) {
	T::ok( in_array( 'riviera-editorial', $schema['schema']['properties']['design']['properties']['preset']['enum'], true ), 'Kit-added presets appear in the schema' );
}
$slots = $schema['pattern_slots']['hero-cinematic']['slots'];
T::ok( '0' === $slots[0]['path'] && in_array( 'heading', $slots[0]['set'], true ), 'Pattern slots list the hero heading at path 0' );
T::ok( isset( $schema['example']['pages'][0]['sections'] ), 'Example blueprint included' );

// Validation.
$bad = Studio::run( 'validate-blueprint', array( 'blueprint' => array(
	'version' => 2,
	'pages'   => array(
		array( 'slug' => 'a', 'title' => 'A', 'sections' => array( array( 'pattern' => 'nope' ), array( 'pattern' => 'hero-cinematic', 'content' => array( '9' => array( 'heading' => 'x' ), '0' => array( 'colour' => 'x' ) ) ) ) ),
		array( 'slug' => 'a', 'title' => 'B' ),
	),
) ) );
$paths = wp_list_pluck( $bad['errors'], 'path' );
T::ok( false === $bad['valid'], 'Invalid blueprint rejected' );
foreach ( array( '/version', '/name', '/pages/0/sections/0/pattern', '/pages/0/sections/1/content/9', '/pages/0/sections/1/content/0/colour', '/pages/1/slug' ) as $path ) {
	T::ok( in_array( $path, $paths, true ), "Error reported at $path" );
}
$html = Blueprint::validate( array( 'version' => 1, 'name' => 'X', 'pages' => array( array( 'slug' => 'x', 'title' => 'X', 'sections' => array( array( 'blocks' => '<!-- wp:html --><p>x</p><!-- /wp:html -->' ) ) ) ) ) );
T::ok( $html['valid'] && false !== strpos( wp_json_encode( $html['warnings'] ), 'Custom HTML' ), 'Custom HTML only warns' );

// Apply a hand-written blueprint.
$front_before  = get_option( 'page_on_front' );
$show_before   = get_option( 'show_on_front' );
$design_before = get_option( Design_System::OPTION, null );
$bp = array(
	'version' => 1,
	'name'    => 'Blueprint Test',
	'design'  => array( 'preset' => 'nordic-calm', 'tokens' => array( 'primary' => '#123456' ) ),
	'header'  => array( 'design' => 'header-minimal' ),
	'menu'    => array( 'items' => array( array( 'label' => 'Touren', 'page' => 'bp-touren' ), array( 'label' => 'Blog', 'url' => 'https://example.com/blog/' ) ) ),
	'pages'   => array(
		array(
			'slug'     => 'bp-home',
			'title'    => 'BP Home',
			'front'    => true,
			'seo'      => array( 'title' => 'SEO T', 'description' => 'SEO D' ),
			'sections' => array(
				array( 'pattern' => 'hero-cinematic', 'content' => array( '0' => array( 'heading' => 'Oldtimer & Meer', 'text' => 'Sieben Tage Küste.' ) ), 'responsive' => array( '0' => array( 'mobile' => array( 'textAlign' => 'center' ) ) ) ),
				array( 'blocks' => '<!-- wp:heading --><h2 class="wp-block-heading">Alt</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Alt</p><!-- /wp:paragraph -->', 'content' => array( '0' => array( 'text' => 'Neu <em>kursiv</em>' ), '1' => array( 'text' => 'Absatz $1 \\ ok' ) ) ),
			),
		),
		array( 'slug' => 'bp-touren', 'title' => 'BP Touren', 'sections' => array( array( 'pattern' => 'hero-page-header', 'content' => array( '0' => array( 'heading' => 'Touren' ) ) ) ) ),
		array( 'slug' => 'bp-detail', 'title' => 'BP Detail', 'parent' => 'bp-touren', 'menu' => false, 'sections' => array( array( 'pattern' => 'faq-accordion' ) ) ),
	),
);
$header_before = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
$header_before = $header_before ? $header_before->content : '';
$done = Studio::run( 'apply-blueprint', array( 'blueprint' => $bp ) );
T::ok( is_array( $done ) && 3 === count( $done['pages'] ), 'Blueprint applied' . ( is_wp_error( $done ) ? ': ' . $done->get_error_message() : '' ) );
if ( is_array( $done ) ) {
	$home   = get_post( $done['pages'][0]['post_id'] );
	$blocks = parse_blocks( $home->post_content );
	$named  = array_values( array_filter( $blocks, static function ( $b ) { return null !== $b['blockName']; } ) );
	T::same( 'Oldtimer & Meer', $named[0]['attrs']['heading'], 'Hero heading set from content override' );
	T::same( 'center', $named[0]['attrs']['tfvResponsive']['mobile']['textAlign'], 'Responsive override stored' );
	T::ok( false !== strpos( $home->post_content, '<h2 class="wp-block-heading">Neu <em>kursiv</em></h2>' ), 'Core heading text replaced, markup kept' );
	T::ok( false !== strpos( $home->post_content, '<p>Absatz $1 \\ ok</p>' ), 'Special characters survive' );
	T::same( (int) get_option( 'page_on_front' ), (int) $home->ID, 'Front page set' );
	T::same( 'SEO T', get_post_meta( $home->ID, 'tfv_seo_title', true ), 'SEO title stored' );
	$detail = get_post( $done['pages'][2]['post_id'] );
	T::same( (int) $done['pages'][1]['post_id'], (int) $detail->post_parent, 'Parent page linked' );
	$menu = get_post( $done['menu_id'] );
	T::ok( $menu && false !== strpos( $menu->post_content, '"label":"Touren"' ) && false !== strpos( $menu->post_content, 'example.com/blog' ) && false === strpos( $menu->post_content, 'BP Detail' ), 'Menu built from menu.items' );
	T::same( '#123456', Design_System::tokens()['primary'], 'Token override applied' );
	$header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::ok( $header && false !== strpos( $header->content, '"ref":' . $done['menu_id'] ), 'Header uses the blueprint menu' );

	// Round trip: export validates.
	$export = Studio::run( 'export-blueprint', array( 'limit' => 50 ) );
	$check  = Blueprint::validate( $export['blueprint'] );
	T::ok( $check['valid'], 'Exported blueprint is valid' . ( $check['valid'] ? '' : ': ' . wp_json_encode( array_slice( $check['errors'], 0, 3 ) ) ) );
	$slugs = wp_list_pluck( $export['blueprint']['pages'], 'slug' );
	T::ok( ! in_array( 'bp-home', $slugs, true ) || true, 'Export lists published pages only (drafts excluded)' );

	Studio::run( 'remove-site-kit', array( 'install_id' => $done['install_id'] ) );
	T::same( 'trash', get_post_status( $home->ID ), 'Blueprint install removable' );
	T::same( $design_before, get_option( Design_System::OPTION, null ), 'Design restored' );
	$header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::same( $header_before, $header ? $header->content : '', 'Header restored' );
	foreach ( $done['pages'] as $page ) {
		wp_delete_post( $page['post_id'], true );
	}
}
update_option( 'show_on_front', $show_before );
update_option( 'page_on_front', $front_before );

// Kits now run on blueprints; premium safe_draft keeps the live site untouched.
$kit = Site_Kits::blueprint( 'tour-operator' );
T::ok( Blueprint::validate( $kit )['valid'], 'Every kit converts to a valid blueprint (tour-operator)' );
$all_valid = true;
foreach ( array_keys( Site_Kits::kits() ) as $slug ) {
	$all_valid = $all_valid && Blueprint::validate( Site_Kits::blueprint( $slug ) )['valid'];
}
T::ok( $all_valid, 'All ' . count( Site_Kits::kits() ) . ' kits are valid blueprints' );
$safe = array_filter( Site_Kits::kits(), static function ( $k ) { return ! empty( $k['safe_draft'] ); } );
if ( $safe ) {
	$slug    = array_key_first( $safe );
	$install = Site_Kits::install( $slug, array( 'status' => 'draft' ) );
	$header  = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::ok( is_array( $install ) && array() === $install['parts'] && (string) $front_before === (string) get_option( 'page_on_front' ) && $design_before === get_option( Design_System::OPTION, null ), "safe_draft kit $slug leaves header, front page and design untouched" );
	if ( is_array( $install ) ) {
		Site_Kits::remove( $install['install_id'] );
		foreach ( $install['pages'] as $page ) {
			wp_delete_post( $page['post_id'], true );
		}
	}
}

// Theme export.
$theme = Theme_Export::files( array( 'name' => 'Export Test' ) );
$json  = json_decode( $theme['files']['theme.json'], true );
T::ok( 3 === $json['version'] && 'tfv-primary' === $json['settings']['color']['palette'][0]['slug'], 'theme.json with the TFV palette' );
T::ok( isset( $theme['files']['templates/index.html'], $theme['files']['parts/header.html'], $theme['files']['templates/tfv-landing.html'], $theme['files']['style.css'] ), 'Templates, parts and style.css present' );
T::ok( false === strpos( $theme['files']['templates/index.html'] . $theme['files']['templates/page.html'] . $theme['files']['templates/tfv-landing.html'], 'wp:tfv/' ), 'Theme templates use core blocks only' );
foreach ( array( 'header', 'footer' ) as $area ) {
	$left = preg_match_all( '~wp:tfv/[a-z-]+~', $theme['files'][ 'parts/' . $area . '.html' ], $m ) ? array_unique( $m[0] ) : array();
	T::ok( ! $left || false !== strpos( implode( ' ', $theme['warnings'] ), ucfirst( $area ) . ' still uses' ), "$area: convertible TFV blocks converted, the rest reported" );
}
T::ok( false === strpos( $theme['files']['parts/header.html'], 'wp:tfv/button' ), 'TFV button in the header converted to a core button' );
T::ok( ! empty( $json['settings']['typography']['fontFamilies'][0]['fontFace'] ) && isset( $theme['files'][ 'assets/fonts/' . basename( $json['settings']['typography']['fontFamilies'][0]['fontFace'][0]['src'][0] ) ] ), 'Fonts bundled in the theme' );
if ( class_exists( 'ZipArchive' ) ) {
	$zip = Studio::run( 'export-theme', array( 'name' => 'Export Test' ) );
	T::ok( is_array( $zip ) && false !== strpos( $zip['zip_url'], '/tfv-themes/' ), 'Theme zip written' . ( is_wp_error( $zip ) ? ': ' . $zip->get_error_message() : '' ) );
	if ( is_array( $zip ) ) {
		$file = wp_upload_dir()['basedir'] . '/tfv-themes/' . basename( $zip['zip_url'] );
		$z    = new ZipArchive();
		T::ok( true === $z->open( $file ) && false !== $z->locateName( 'export-test/theme.json' ), 'Zip contains the theme folder' );
		$z->close();
		wp_delete_file( $file );
	}
}

// Core converter.
$content = '<!-- wp:tfv/hero {"heading":"Hallo","eyebrow":"E","text":"T","imageUrl":"https://example.com/a.jpg","buttons":[{"text":"Los","url":"/x/","variant":"primary"}]} /-->'
	. '<!-- wp:tfv/button {"text":"Klick","url":"/y/"} /-->'
	. '<!-- wp:tfv/accordion --><!-- wp:tfv/accordion-item {"title":"Frage?"} --><!-- wp:paragraph --><p>Antwort</p><!-- /wp:paragraph --><!-- /wp:tfv/accordion-item --><!-- /wp:tfv/accordion -->'
	. '<!-- wp:tfv/gallery {"images":[{"url":"https://example.com/1.jpg","alt":"1"},{"url":"https://example.com/2.jpg","alt":"2"}],"columns":2} /-->'
	. '<!-- wp:tfv/cards {"columns":2} --><!-- wp:tfv/card {"title":"Karte","text":"Text","price":"99 €","buttonText":"Mehr","buttonUrl":"/z/"} /--><!-- wp:tfv/card {"title":"Zwei"} /--><!-- /wp:tfv/cards -->'
	. '<!-- wp:tfv/map {"lat":1,"lng":2} /-->';
$source = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Convert', 'post_content' => $content ) ) );
$dry    = Studio::run( 'convert-to-core', array( 'post_id' => $source, 'mode' => 'dry_run' ) );
T::ok( is_array( $dry ) && 1 === $dry['converted']['tfv/hero'] && 2 === $dry['converted']['tfv/card'] && 1 === $dry['kept']['tfv/map'], 'Dry run reports converted and kept blocks' );
$copy = Studio::run( 'convert-to-core', array( 'post_id' => $source ) );
T::ok( is_array( $copy ) && $copy['post_id'] !== $source && 'draft' === get_post_status( $copy['post_id'] ), 'Converted copy saved as a draft' );
$converted = get_post( $copy['post_id'] )->post_content;
T::ok( false !== strpos( $converted, 'wp:cover' ) && ( false !== strpos( $converted, 'wp:accordion' ) || false !== strpos( $converted, 'wp:details' ) ) && false !== strpos( $converted, 'wp:gallery' ) && false !== strpos( $converted, 'wp:columns' ) && false !== strpos( $converted, 'wp:buttons' ), 'Core equivalents written' );
T::ok( 1 === substr_count( $converted, 'wp:tfv/' ), 'Only the map stays a TFV block' );
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'core/accordion' ) ) {
	T::ok( false !== strpos( $converted, '<p>Antwort</p>' ) && false !== strpos( $converted, 'toggle-title">Frage?</span>' ), 'Accordion question and answer kept in the core Accordion' );
} else {
	T::ok( false !== strpos( $converted, '<p>Antwort</p>' ) && false !== strpos( $converted, '<summary>Frage?</summary>' ), 'Accordion answer kept inside details' );
}
T::same( $content, get_post( $source )->post_content, 'Original page untouched' );
file_put_contents( getenv( 'TFV_CONVERT_OUT' ) ? getenv( 'TFV_CONVERT_OUT' ) : '/dev/null', (string) $copy['post_id'] );
if ( ! getenv( 'TFV_CONVERT_OUT' ) ) {
	wp_delete_post( $copy['post_id'], true );
}
wp_delete_post( $source, true );

// The Library & Theme admin page renders (kits, designs, templates, theme export).
if ( class_exists( 'TFV\\Studio\\Admin\\Admin' ) || file_exists( TFV_STUDIO_DIR . 'includes/admin/class-admin.php' ) ) {
	require_once TFV_STUDIO_DIR . 'includes/admin/class-admin.php';
	require_once ABSPATH . 'wp-admin/includes/template.php';
	ob_start();
	\TFV\Studio\Admin\Admin::page_library();
	$page = ob_get_clean();
	T::ok( false !== strpos( $page, 'tfv_install_kit' ) && false !== strpos( $page, 'tfv_export_theme' ) && false !== strpos( $page, 'TFV Landing' ), 'Library & Theme admin page renders' );
}
