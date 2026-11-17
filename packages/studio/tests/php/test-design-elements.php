<?php
// phpcs:disable -- Integration assertions use shared T runner.
use TFV\Studio\Design_Elements;
use TFV\Studio\Patterns;

$catalog = Design_Elements::catalog();
T::same( 'furesat/furesart', $catalog['source_repository'], 'Source repo is pinned' );
T::same( 20, count( $catalog['sites'] ), 'Twenty source design folders inventoried; full audit pending' );
$seen = array();
foreach ( $catalog['elements'] as $element ) {
	T::ok( ! isset( $seen[ $element['id'] ] ), 'Stable ID unique: ' . $element['id'] );
	$seen[ $element['id'] ] = true;
	T::ok( ! empty( $element['source_selectors'] ), 'Source selectors documented: ' . $element['id'] );
	T::ok( ! empty( $element['editable'] ), 'Editor control contract documented: ' . $element['id'] );
	T::ok( ! empty( $element['translation'] ), 'CSS/JS-to-Gutenberg mapping documented: ' . $element['id'] );
}
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/kinetic-marquee' ), 'Kinetic marquee registered as Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/editorial-split' ), 'Editorial split registered as Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/feeling-explorer' ), 'Feeling Explorer parent registered' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/feeling-item' ), 'Feeling Explorer child registered' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/cinema-scene' ), 'Cinematic Story Scene registered' );
$patterns = Patterns::library();
foreach ( array( 'furesart-kinetic-roadster', 'furesart-filmic-hero', 'furesart-editorial-split', 'furesart-feeling-explorer', 'furesart-cinema-story' ) as $slug ) {
	T::ok( isset( $patterns[ $slug ] ), 'Native pattern exists: ' . $slug );
	T::ok( ! has_block( 'core/html', $patterns[ $slug ]['content'] ), 'Pattern avoids Custom HTML: ' . $slug );
}
$report = Design_Elements::discover( array( 'id' => 'tfv.kinetic-marquee.v1' ) );
T::same( 'tfv/kinetic-marquee', $report['element']['block'], 'AI can resolve source element to block' );
T::ok( is_wp_error( Design_Elements::discover( array( 'id' => 'missing' ) ) ), 'Unknown semantic ID rejected' );

$feel_tree = parse_blocks( $patterns['furesart-feeling-explorer']['content'] );
T::same( 'tfv/feeling-explorer', $feel_tree[0]['blockName'], 'Feeling Explorer serialized as native parent' );
T::same( 4, count( $feel_tree[0]['innerBlocks'] ), 'Four separate editable Gutenberg feeling items' );
foreach ( $feel_tree[0]['innerBlocks'] as $child ) {
	T::same( 'tfv/feeling-item', $child['blockName'], 'Feeling is a Gutenberg child block' );
	T::ok( ! empty( $child['attrs']['imageAlt'] ), 'Sample feeling has accessible image alternative' );
}

// The PHP renderer is a genuine Gutenberg parent/child interaction, not Custom HTML.
$feeling_html = do_blocks( $patterns['furesart-feeling-explorer']['content'] );
T::contains( 'data-tfv-feeling-explorer', $feeling_html, 'Rendered Feeling Explorer has progressive enhancement target' );
T::contains( 'data-tfv-feeling-tab', $feeling_html, 'Each feeling has an accessible no-JS navigation anchor' );
T::contains( 'Das Wir', $feeling_html, 'Fourth feeling remains in no-JS server rendering' );
$cinema_html = do_blocks( $patterns['furesart-cinema-story']['content'] );
T::contains( 'tfv-cinema-scene__watermark', $cinema_html, 'Cinematic scene exposes editable visual watermark' );
T::contains( 'Unsere Geschichte', $cinema_html, 'Cinematic CTA is server-rendered' );
