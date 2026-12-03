<?php
/** Design knowledge module and bounded read-only retrieval. */
use TFV\Studio\Abilities;
use TFV\Studio\Design_Knowledge;
use TFV\Studio\Modules;

$old = Modules::switches();
try {
	Modules::save( array_merge( array_keys( array_filter( $old ) ), array( 'design-knowledge' ) ) );
	T::ok( Design_Knowledge::available(), 'complete indexed collections present' );
	T::ok( ! empty( Abilities::definitions()['get-design-knowledge']['readonly'] ), 'ability is read-only' );
	$catalog = Design_Knowledge::run( array( 'mode' => 'catalog', 'limit' => 2 ) );
	T::ok( ! is_wp_error( $catalog ) && $catalog['total_files'] >= 189, 'all source references discoverable' );
	T::same( 2, count( $catalog['files'] ), 'catalog pagination bounded' );
	foreach ( array( 'fonts' => 104, 'palettes' => 9216, 'evidence' => 74, 'rules' => 41, 'research' => 77, 'font-pairs' => 300, 'fontpair-palettes' => 463, 'colorhunt' => 230 ) as $name => $count ) {
		$result = Design_Knowledge::run( array( 'mode' => 'records', 'collection' => $name, 'limit' => 2 ) );
		T::ok( ! is_wp_error( $result ), "$name query works" );
		if ( ! is_wp_error( $result ) ) {
			T::same( $count, $result['total_matches'], "$name count" );
			T::same( 2, count( $result['records'] ), "$name bounded result" );
		}
	}
	$older = Design_Knowledge::run( array( 'mode' => 'records', 'collection' => 'rules', 'query' => 'older-adults' ) );
	T::ok( ! is_wp_error( $older ) && $older['total_matches'] > 0, 'audience-specific rules discoverable' );
	$palettes = Design_Knowledge::run( array( 'mode' => 'recommend-palettes', 'query' => 'heritage hotel', 'theme' => 'light', 'brand_color' => '#123456', 'limit' => 3 ) );
	T::ok( ! is_wp_error( $palettes ) && ! empty( $palettes['candidates'] ), 'contextual palette recommendations' );
	if ( ! is_wp_error( $palettes ) && ! empty( $palettes['candidates'] ) ) {
		$candidate = $palettes['candidates'][0];
		T::same( '#123456', $candidate['tfv_token_proposal']['primary'], 'fixed brand color preserved' );
		T::same( 'light', $candidate['mode'], 'requested theme preserved' );
		T::ok( $candidate['contrast_checks']['text_on_primary']['aa_normal'], 'brand primary text contrast tested' );
	}
	$fonts = Design_Knowledge::run( array( 'mode' => 'records', 'collection' => 'fonts', 'query' => 'Cormorant Garamond' ) );
	T::ok( ! is_wp_error( $fonts ) && ! empty( $fonts['records'] ), 'font lookup works' );
	if ( ! is_wp_error( $fonts ) && ! empty( $fonts['records'] ) ) {
		T::same( 'cormorant-garamond', $fonts['records'][0]['tfv_font_tokens']['family'], 'native font token mapped' );
	}
	$contrast = Design_Knowledge::run( array( 'mode' => 'contrast', 'foreground' => '#000000', 'background' => '#FFFFFF' ) );
	T::ok( ! is_wp_error( $contrast ) && 21.0 === (float) $contrast['contrast']['ratio'], 'black white contrast' );
	T::error( Design_Knowledge::run( array( 'mode' => 'read', 'path' => '../../wp-config.php' ) ), 'path traversal rejected' );
	T::error( Design_Knowledge::run( array( 'mode' => 'read', 'path' => 'references/unknown.md' ) ), 'unknown reference rejected' );
	Modules::save( array_diff( array_keys( array_filter( $old ) ), array( 'design-knowledge' ) ) );
	T::ok( ! isset( Abilities::definitions()['get-design-knowledge'] ), 'owner can switch off module' );
	T::error( Design_Knowledge::run( array() ), 'disabled module refuses calls' );
} finally {
	Modules::save( array_keys( array_filter( $old ) ) );
}
