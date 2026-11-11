<?php
/**
 * Riviera Editorial premium site kit integration checks.
 *
 * @package TFV\Studio
 */

// phpcs:disable -- Run inside the disposable WordPress test installation.

use TFV\Studio\Design_System;
use TFV\Studio\Patterns;
use TFV\Studio\Riviera_Editorial;
use TFV\Studio\Site_Kits;
use TFV\Studio\Theme_Builder;

$presets = Design_System::presets();
$kits    = Site_Kits::kits();
$lib     = Patterns::library();

T::ok( class_exists( Riviera_Editorial::class ), 'Riviera module autoloads' );
T::ok( isset( $presets['riviera-editorial'] ), 'Riviera is a selectable preset' );
T::ok( isset( $kits['riviera-editorial'] ), 'Riviera is an installable site kit' );
T::same( 'riviera-editorial', $kits['riviera-editorial']['preset'], 'Riviera uses its own design tokens' );
T::same( '#143740', $presets['riviera-editorial']['tokens']['primary'], 'Sea-ink brand token is correct' );
T::same( '#fcf9f2', $presets['riviera-editorial']['tokens']['surface'], 'Parchment surface token is correct' );
T::same( 'cormorant-garamond', $presets['riviera-editorial']['tokens']['heading_font'], 'Editorial typeface is available' );
T::same( 'manrope', $presets['riviera-editorial']['tokens']['body_font'], 'Accessible body typeface is available' );
T::ok( ! empty( $kits['riviera-editorial']['safe_draft'] ), 'Riviera enforces non-destructive draft preview' );
T::same( 6, count( $kits['riviera-editorial']['pages'] ), 'Six editable core pages are provided' );
T::ok( isset( Theme_Builder::headers()['header-riviera'] ), 'Riviera header is selectable' );
T::ok( isset( Theme_Builder::footers()['footer-riviera'] ), 'Riviera footer is selectable' );

$names = array( 'riviera-hero', 'riviera-story', 'riviera-stays', 'riviera-moments', 'riviera-journal', 'riviera-manifesto', 'riviera-inquiry' );
foreach ( $names as $name ) {
	T::ok( isset( $lib[ $name ] ), "$name appears in the pattern library" );
	$blocks = parse_blocks( $lib[ $name ]['content'] );
	T::ok( ! empty( $blocks[0]['blockName'] ), "$name serializes into valid block markup" );
	T::ok( ! empty( $lib[ $name ]['categories'] ), "$name has a valid category" );
}
T::contains( 'tfv/inquiry-form', $lib['riviera-inquiry']['content'], 'Inquiry uses the existing functional TFV form' );
T::contains( 'assets/demo/', $lib['riviera-hero']['content'], 'Hero uses locally bundled example photography' );
T::lacks( 'framer.com', $lib['riviera-hero']['content'], 'No third-party premium template is embedded' );
T::lacks( 'images.unsplash.com', $lib['riviera-hero']['content'], 'No third-party remote image hotlinks are embedded' );

$before_front  = (string) get_option( 'page_on_front' );
$before_mode   = (string) get_option( 'show_on_front' );
$before_design = get_option( Design_System::OPTION, null );
$before_header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
$header_markup = $before_header ? $before_header->content : '';

$install = Site_Kits::install( 'riviera-editorial', array( 'status' => 'draft' ) );
T::ok( is_array( $install ) && 6 === count( $install['pages'] ), 'Draft preview creates six editable pages' );
if ( is_array( $install ) ) {
	T::same( $before_front, (string) get_option( 'page_on_front' ), 'Draft install does not replace homepage' );
	T::same( $before_mode, (string) get_option( 'show_on_front' ), 'Draft install does not change front-page mode' );
	T::same( $before_design, get_option( Design_System::OPTION, null ), 'Draft install preserves selected design' );
	T::same( array(), $install['parts'], 'Draft install does not write live header/footer' );
	$after_header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::same( $header_markup, $after_header ? $after_header->content : '', 'Draft install preserves the live header' );
	foreach ( $install['pages'] as $page ) {
		T::same( 'draft', $page['status'], 'New Riviera page is a draft' );
	}
	$removed = Site_Kits::remove( $install['install_id'] );
	T::ok( is_array( $removed ), 'Draft site kit can be rolled back' );
	foreach ( $install['pages'] as $page ) {
		wp_delete_post( $page['post_id'], true );
	}
}
