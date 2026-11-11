<?php
// phpcs:disable -- CLI helper, not loaded by WordPress.
/**
 * Print the CSS WordPress generates for block style definitions, for
 * tests/e2e/css-compare.mjs, without touching a live site.
 *
 *   php bin/block-style-css.php /path/to/local/wordpress styles.json variations.css
 *
 * styles.json: [{ "name", "label", "blocks", "style" }, …] (the save-block-style format).
 * Generated classes get the suffix --sim instead of WordPress's counter.
 */
if ( $argc < 4 ) {
	fwrite( STDERR, "usage: php bin/block-style-css.php <wp-root> <styles.json> <out.css>\n" );
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = getenv( 'WP_HOST' ) ?: 'localhost';
$_SERVER['REQUEST_URI'] = '/';
require rtrim( $argv[1], '/' ) . '/wp-load.php';
wp_set_current_user( 1 );
$defs = json_decode( file_get_contents( $argv[2] ), true );
$keep = get_option( \TFV\Studio\Block_Styles::OPTION, null );
update_option( \TFV\Studio\Block_Styles::OPTION, array() );
foreach ( $defs as $d ) {
	$r = \TFV\Studio\Block_Styles::save( $d );
	if ( is_wp_error( $r ) ) { fwrite( STDERR, $d['name'] . ': ' . $r->get_error_message() . "\n" ); exit( 1 ); }
}
\TFV\Studio\Block_Styles::register();
wp_clean_theme_json_cache();
$samples = array(
	'core/group' => '<!-- wp:group {"className":"is-style-%s"} --><div class="wp-block-group is-style-%s"></div><!-- /wp:group -->',
	'core/columns' => '<!-- wp:columns {"className":"is-style-%s"} --><div class="wp-block-columns is-style-%s"></div><!-- /wp:columns -->',
	'core/paragraph' => '<!-- wp:paragraph {"className":"is-style-%s"} --><p class="is-style-%s">x</p><!-- /wp:paragraph -->',
	'core/heading' => '<!-- wp:heading {"className":"is-style-%s"} --><h2 class="wp-block-heading is-style-%s">x</h2><!-- /wp:heading -->',
	'core/buttons' => '<!-- wp:buttons {"className":"is-style-%s"} --><div class="wp-block-buttons is-style-%s"></div><!-- /wp:buttons -->',
	'core/button' => '<!-- wp:button {"className":"is-style-%s"} --><div class="wp-block-button is-style-%s"><a class="wp-block-button__link wp-element-button">x</a></div><!-- /wp:button -->',
);
$map = array();
foreach ( $defs as $d ) {
	foreach ( $d['blocks'] as $b ) {
		$html = do_blocks( sprintf( $samples[ $b ], $d['name'], $d['name'] ) );
		if ( preg_match( '~is-style-' . preg_quote( $d['name'], '~' ) . '--(\d+)~', $html, $m ) ) {
			$map[ 'is-style-' . $d['name'] . '--' . $m[1] ] = 'is-style-' . $d['name'] . '--sim';
		}
	}
}
$css = implode( "\n", (array) wp_styles()->get_data( 'block-style-variation-styles', 'after' ) );
uksort( $map, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
$css = strtr( $css, $map );
null === $keep ? delete_option( \TFV\Studio\Block_Styles::OPTION ) : update_option( \TFV\Studio\Block_Styles::OPTION, $keep );
file_put_contents( $argv[3], $css );
echo strlen( $css ), " bytes, ", count( $map ), " variations\n";
