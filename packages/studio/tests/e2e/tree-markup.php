<?php
/**
 * Produces the markup edit-block-tree writes, for validation in the real block editor:
 *
 *     WP_ROOT=/path/to/wordpress php tests/e2e/tree-markup.php > /tmp/tree-markup.json
 *     TREE_JSON=/tmp/tree-markup.json WP_USER=… WP_PASS=… node tests/e2e/tree-editor.mjs
 *
 * @package TFV\Studio
 */

// phpcs:disable -- test tooling, not shipped with the plugin.

$root = getenv( 'WP_ROOT' );
$_SERVER['HTTP_HOST']   = getenv( 'WP_HOST' ) ?: 'localhost:8881';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require $root . '/wp-load.php';
wp_set_current_user( 1 );

$base = "<!-- wp:group {\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">One</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Two</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n\n<!-- wp:paragraph -->\n<p>Three</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\">Go</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";

$cases = array(
	'duplicate nested'        => array( array( 'op' => 'duplicate', 'path' => '0.0' ) ),
	'duplicate top level'     => array( array( 'op' => 'duplicate', 'path' => '0' ) ),
	'move into group'         => array( array( 'op' => 'move', 'path' => '1', 'destination' => '0.1' ) ),
	'move out of group'       => array( array( 'op' => 'move', 'path' => '0.1', 'destination' => '0' ) ),
	'remove nested'           => array( array( 'op' => 'remove-block', 'path' => '0.0' ) ),
	'wrap paragraph'          => array( array( 'op' => 'wrap-in-group', 'path' => '1' ) ),
	'wrap nested'             => array( array( 'op' => 'wrap-in-group', 'path' => '0.1' ) ),
	'unwrap group'            => array( array( 'op' => 'unwrap-group', 'path' => '0' ) ),
	'insert paragraph'        => array( array( 'op' => 'insert-child', 'path' => '0', 'position' => 'start', 'block' => array( 'name' => 'core/paragraph', 'innerHTML' => '<p>New first</p>' ) ) ),
	'insert button'           => array( array( 'op' => 'insert-child', 'path' => '2', 'block' => array( 'name' => 'core/button', 'innerHTML' => '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">More</a></div>' ) ) ),
	'insert TFV hero'         => array( array( 'op' => 'insert-child', 'path' => '0', 'block' => array( 'name' => 'tfv/hero', 'attributes' => array( 'heading' => 'From the platform' ) ) ) ),
	'replace with columns'    => array(
		array(
			'op'    => 'replace-block',
			'path'  => '1',
			'block' => array(
				'name'        => 'core/columns',
				'innerHTML'   => '<div class="wp-block-columns"></div>',
				'innerBlocks' => array(
					array( 'name' => 'core/column', 'innerHTML' => '<div class="wp-block-column"></div>', 'innerBlocks' => array( array( 'name' => 'core/heading', 'attributes' => array( 'level' => 3 ), 'innerHTML' => '<h3 class="wp-block-heading">Left</h3>' ) ) ),
					array( 'name' => 'core/column', 'innerHTML' => '<div class="wp-block-column"></div>', 'innerBlocks' => array( array( 'name' => 'core/paragraph', 'innerHTML' => '<p>Right</p>' ) ) ),
				),
			),
		),
	),
	'update heading markup'   => array( array( 'op' => 'update-html', 'path' => '0.0', 'innerHTML' => '<h2 class="wp-block-heading">Changed</h2>' ) ),
	'name a section'          => array( array( 'op' => 'update-attrs', 'path' => '0', 'attributes' => array( 'metadata' => array( 'name' => 'Intro' ) ) ) ),
	'batch of four'           => array(
		array( 'op' => 'duplicate', 'path' => '1' ),
		array( 'op' => 'move', 'path' => '2', 'destination' => '0.0' ),
		array( 'op' => 'wrap-in-group', 'path' => '1' ),
		array( 'op' => 'remove-block', 'path' => '0.1' ),
	),
);

$out = array();
$extra = static function ( $name, $ability, $input, $content ) use ( &$out ) {
	$id     = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Tree editor case', 'post_content' => $content ) );
	$result = TFV\Studio\Abilities::run( $ability, array( 'post_id' => $id ) + $input );
	$out[ $name ] = is_wp_error( $result ) ? 'ERROR: ' . $result->get_error_message() : get_post( $id )->post_content;
	wp_delete_post( $id, true );
};
$theme_pattern = '';
foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $registered ) {
	if ( 0 === strpos( $registered['name'], get_stylesheet() . '/' ) && false === strpos( $registered['content'], 'wp:html' ) && false !== strpos( $registered['content'], 'wp:heading' ) ) {
		$theme_pattern = $registered['name'];
		break;
	}
}
if ( $theme_pattern ) {
	$extra( 'insert theme pattern ' . $theme_pattern, 'insert-pattern', array( 'pattern' => $theme_pattern, 'position' => 1 ), $base );
	$extra( 'name sections after theme pattern', 'name-sections', array(), $base . "\n\n" . WP_Block_Patterns_Registry::get_instance()->get_registered( $theme_pattern )['content'] );
}
$extra( 'name sections', 'name-sections', array(), $base );
$extra( 'customer mode', 'set-customer-mode', array( 'mode' => 'content' ), $base );
$extra( 'name TFV hero', 'name-sections', array(), '<!-- wp:tfv/hero {"heading":"Welcome to the coast"} /-->' . "\n\n" . $base );
foreach ( $cases as $name => $ops ) {
	$id     = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Tree editor case', 'post_content' => $base ) );
	$result = TFV\Studio\Abilities::run( 'edit-block-tree', array( 'post_id' => $id, 'ops' => $ops ) );
	$out[ $name ] = is_wp_error( $result ) ? 'ERROR: ' . $result->get_error_message() : get_post( $id )->post_content;
	wp_delete_post( $id, true );
}
// Validate every new native FuresArt pattern against actual Gutenberg JS registrations.
// This catches unknown/missing block types and invalid saved serialization in the browser.
$tfv_furesart_patterns = \TFV\Studio\Patterns::library();
foreach (
	array(
		'furesart-kinetic-roadster',
		'furesart-filmic-hero',
		'furesart-editorial-split',
		'furesart-feeling-explorer',
		'furesart-cinema-story',
		'furesart-acht-editorial-poster',
		'furesart-acht-seasonal-almanac',
		'furesart-acht-room-categories',
		'furesart-acht-wildkueche-menu',
		'furesart-acht-stay-preview',
	) as $tfv_furesart_slug
) {
	$out[ 'FuresArt pattern: ' . $tfv_furesart_slug ] = isset( $tfv_furesart_patterns[ $tfv_furesart_slug ]['content'] )
		? $tfv_furesart_patterns[ $tfv_furesart_slug ]['content']
		: 'ERROR: missing FuresArt Gutenberg pattern ' . $tfv_furesart_slug;
}


// Validate compiler output as actual Gutenberg markup in the existing
// Nexus editor save/parse/roundtrip suite. No production content is changed.
$tfv_compiler_fixture = array(
	'schema' => \TFV\Studio\Design_Compiler::SCHEMA,
	'nodes'  => array(
		array(
			'type'         => 'heading',
			'level'        => 1,
			'text'         => 'Nexus Design Compiler',
			'source_style' => 'font-size:48px;line-height:1.15;text-align:center;',
			'responsive'   => array( 'mobile' => array( 'textAlign' => 'center' ) ),
		),
		array(
			'type'         => 'paragraph',
			'text'         => 'Im Gutenberg Editor direkt editierbar.',
			'source_style' => 'font-size:1.125rem;text-align:right;',
		),
	),
);
$tfv_compiler_output = \TFV\Studio\Design_Compiler::compile( $tfv_compiler_fixture );
$out['Nexus Design Compiler native output'] = ! is_wp_error( $tfv_compiler_output ) && ! empty( $tfv_compiler_output['ready_for_draft'] )
	? $tfv_compiler_output['markup']
	: 'ERROR: Design Compiler fixture rejected or its output is not editor-ready';


// Source-grounded ACHT editorial split compiled from Design IR into
// independently editable Gutenberg panels, price and font family.
$acht_compiler_ir = array(
    'schema' => \TFV\\Studio\\Design_Compiler::SCHEMA,
    'nodes'  => array(
        array(
            'type' => 'tfv-block', 'name' => 'tfv/editorial-split',
            'attributes' => array( 'ratio' => '49-51', 'collapseAt' => '860', 'minHeight' => 780 ),
            'children' => array(
                array( 'type' => 'group', 'children' => array( array( 'type' => 'paragraph', 'text' => 'Lizenzierte Fotografie einfügen' ) ) ),
                array( 'type' => 'group', 'children' => array(
                    array( 'type' => 'heading', 'text' => 'Wald. Feuer. Teller.', 'source_style' => 'font-family:"Playfair Display";font-weight:400;font-size:65px' ),
                    array( 'type' => 'columns', 'children' => array(
                        array( 'type' => 'column', 'width' => '80%', 'children' => array( array( 'type' => 'heading', 'level' => 3, 'text' => 'Hirschragout aus dem Kupfertopf' ) ) ),
                        array( 'type' => 'column', 'width' => '20%', 'children' => array( array( 'type' => 'paragraph', 'text' => '€ 29', 'source_style' => 'font-family:"Barlow Condensed";font-weight:700;text-align:right' ) ) ),
                    ) ),
                ) ),
            ),
        ),
    ),
);
$acht_compiled = \TFV\\Studio\\Design_Compiler::compile( $acht_compiler_ir );
$out['Nexus Compiler ACHT Wilde Kueche'] = ! is_wp_error( $acht_compiled ) && ! empty( $acht_compiled['ready_for_draft'] )
    ? $acht_compiled['markup']
    : 'ERROR: ACHT visual fidelity fixture did not compile into native blocks';

echo wp_json_encode( $out );
