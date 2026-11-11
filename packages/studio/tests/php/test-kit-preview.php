<?php
/** Public kit preview regression tests, run within the WordPress harness. */

use TFV\Studio\Blueprint;
use TFV\Studio\Design_System;
use TFV\Studio\Kit_Preview;
use TFV\Studio\Site_Kits;
use TFV\Studio\Theme_Builder;

$before = get_option( Design_System::OPTION, null );
$front = get_option( 'page_on_front' );
$posts = (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts}" );
wp_set_current_user( 0 );

foreach ( Site_Kits::kits() as $slug => $kit ) {
	$_GET = array( 'tfv_kit_preview' => $slug );
	Kit_Preview::prepare();
	T::same( $kit['preset'], Design_System::state()['preset'], "$slug uses its own preset anonymously" );
	T::same( array(), Design_System::state()['overrides'], "$slug ignores production overrides" );
	T::lacks( '_nonce', Kit_Preview::url( $slug ), 'share links do not expire with a nonce' );
	add_filter( 'pre_render_block', array( Kit_Preview::class, 'block' ), 10, 2 );
	add_filter( 'render_block_data', array( Kit_Preview::class, 'navigation' ) );
	add_filter( 'render_block_tfv/inquiry-form', array( Kit_Preview::class, 'form' ) );
	foreach ( Site_Kits::blueprint( $slug )['pages'] as $page ) {
		foreach ( $page['sections'] as $section ) {
			$blocks = Blueprint::section( $section );
			T::ok( ! is_wp_error( $blocks ), "$slug/{$page['slug']} compiles" );
			$html = do_blocks( serialize_blocks( $blocks ) );
			T::ok( is_string( $html ) && strlen( $html ) > 0, "$slug/{$page['slug']} renders" );
		}
	}
	$headers = Theme_Builder::headers();
	$footers = Theme_Builder::footers();
	foreach ( array( $headers[$kit['header']]['content'], $footers[$kit['footer']]['content'] ) as $markup ) {
		$html = Kit_Preview::links( do_blocks( $markup ) );
		T::contains( 'tfv_kit_preview', $html, "$slug layout contains preview navigation" );
	}
	$nav = Kit_Preview::navigation( array( 'blockName' => 'core/navigation', 'attrs' => array( 'ref' => 999 ), 'innerBlocks' => array() ) );
	T::ok( ! isset( $nav['attrs']['ref'] ), 'production navigation ref removed' );
	T::contains( 'tfv_kit_page=', serialize_blocks( $nav['innerBlocks'] ), 'navigation links to virtual pages' );
	$links = Kit_Preview::links( '<a href="/kontakt/">Contact</a><a href="#anfrage">Anchor</a><a href="https://example.org">External</a>' );
	$contact = array_values( array_filter( $kit['pages'], static function ( $page ) { return 'Kontakt' === $page['title']; } ) )[0]['slug'];
	T::contains( 'tfv_kit_page=' . $contact, $links, 'contact stays in selected kit' );
	T::contains( 'href="#anfrage"', $links, 'anchors preserved' );
	T::contains( 'href="https://example.org"', $links, 'external links preserved' );
	$form = Kit_Preview::form( '<form><input><textarea></textarea><select></select><button>Send</button></form>' );
	T::same( 4, preg_match_all( '/<(?:input|button|select|textarea)\b[^>]*\bdisabled\b/i', $form ), 'all form controls disabled' );
}

remove_filter( 'pre_option_' . Design_System::OPTION, array( Kit_Preview::class, 'design' ) );
remove_filter( 'pre_render_block', array( Kit_Preview::class, 'block' ), 10 );
remove_filter( 'render_block_data', array( Kit_Preview::class, 'navigation' ) );
remove_filter( 'render_block_tfv/inquiry-form', array( Kit_Preview::class, 'form' ) );
$_GET = array();
T::same( $before, get_option( Design_System::OPTION, null ), 'stored design unchanged' );
T::same( $front, get_option( 'page_on_front' ), 'live homepage unchanged' );
T::same( $posts, (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts}" ), 'no pages or menus created' );
T::admin();
