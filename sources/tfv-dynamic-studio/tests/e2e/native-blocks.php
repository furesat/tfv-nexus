<?php
// phpcs:disable -- Test helper: prints markup to validate in the editor (see native-blocks.mjs).
$_SERVER['HTTP_HOST']   = getenv( 'WP_HOST' ) ?: 'localhost:8881';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
wp_set_current_user( 1 );
$out    = array();
$sample = '<!-- wp:tfv/hero {"heading":"Hallo","eyebrow":"E","text":"T","imageUrl":"https://example.com/a.jpg","overlayOpacity":40,"verticalAlign":"bottom","buttons":[{"text":"Los","url":"/x/","variant":"primary"},{"text":"Mehr","url":"/m/","variant":"secondary"}]} /-->'
	. '<!-- wp:tfv/hero {"heading":"Mitte","mediaType":"gradient","contentAlign":"center","verticalAlign":"center","height":"medium"} /-->'
	. '<!-- wp:tfv/button {"text":"Klick","url":"/y/"} /-->'
	. '<!-- wp:tfv/accordion --><!-- wp:tfv/accordion-item {"title":"Frage?","open":true} --><!-- wp:paragraph --><p>Antwort</p><!-- /wp:paragraph --><!-- /wp:tfv/accordion-item --><!-- /wp:tfv/accordion -->'
	. '<!-- wp:tfv/gallery {"images":[{"url":"https://example.com/1.jpg","alt":"1"},{"url":"https://example.com/2.jpg","alt":"2"}],"columns":2} /-->'
	. '<!-- wp:tfv/cards {"columns":2} --><!-- wp:tfv/card {"title":"Karte","badge":"Neu","text":"Text","features":["A","B"],"price":"99 €","buttonText":"Mehr","buttonUrl":"/z/","imageUrl":"https://example.com/c.jpg"} /--><!-- wp:tfv/card {"title":"Zwei"} /--><!-- /wp:tfv/cards -->';
$report = array( 'converted' => array(), 'kept' => array() );
$out['converter sample'] = serialize_blocks( \TFV\Studio\Core_Converter::convert( parse_blocks( $sample ), $report ) );
foreach ( \TFV\Studio\Patterns::library() as $slug => $pattern ) {
	$report = array( 'converted' => array(), 'kept' => array() );
	$out[ 'converted pattern ' . $slug ] = serialize_blocks( \TFV\Studio\Core_Converter::convert( parse_blocks( $pattern['content'] ), $report ) );
}
$theme = \TFV\Studio\Theme_Export::files( array( 'name' => 'E2E' ) );
foreach ( $theme['files'] as $path => $content ) {
	if ( '.html' === substr( $path, -5 ) ) {
		$out[ 'theme ' . $path ] = $content;
	}
}
$bp = \TFV\Studio\Site_Kits::blueprint( 'boutique-hotel' );
$bp['pages'][1]['sections'][] = array( 'blocks' => '<!-- wp:heading --><h2 class="wp-block-heading">Alt</h2><!-- /wp:heading -->', 'content' => array( '0' => array( 'text' => 'Neu <em>x</em>' ) ) );
$reflect = new ReflectionMethod( '\TFV\Studio\Blueprint', 'section' );
$reflect->setAccessible( true );
foreach ( $bp['pages'][1]['sections'] as $i => $section ) {
	$out[ 'blueprint section ' . $i ] = serialize_blocks( $reflect->invoke( null, $section ) );
}
// fix-media output: an image linked by URL only and without alt, as the editor saved it.
$att = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'post_status' => 'inherit' ) );
if ( $att ) {
	$url     = wp_get_attachment_url( $att[0]->ID );
	$markup  = '<!-- wp:image {"width":"184px","sizeSlug":"full","className":"cct-logo"} --><figure class="wp-block-image size-full is-resized cct-logo"><a href="/"><img src="' . $url . '" alt="" style="width:184px"/></a></figure><!-- /wp:image -->'
		. '<!-- wp:image {"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . $url . '" alt=""/></figure><!-- /wp:image -->';
	$fix     = new ReflectionMethod( '\TFV\Studio\Network\Media_Fix', 'fix' );
	$fix->setAccessible( true );
	$found   = array();
	$created = array();
	$out['fix-media output'] = $fix->invokeArgs( null, array( $markup, array( (string) $att[0]->ID => 'Logo "quoted" & more' ), false, true, &$found, &$created ) );
}
// Patterns as saved: bundled images moved into the media library (Media_Fix::localize).
foreach ( array( 'about-editorial', 'rooms-feature', 'gallery-masonry', 'hero-cinematic' ) as $slug ) {
	$out[ 'localized pattern ' . $slug ] = \TFV\Studio\Network\Media_Fix::localize( \TFV\Studio\Patterns::library()[ $slug ]['content'] );
}
// apply-block-style output: CSS classes converted to block styles.
$cct = '<!-- wp:group {"className":"cct-section","layout":{"type":"constrained"}} --><div class="wp-block-group cct-section"><!-- wp:heading {"className":"cct-route-heading"} --><h2 class="wp-block-heading cct-route-heading">Route</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph {"className":"cct-route-stops"} --><p class="cct-route-stops">A · B</p><!-- /wp:paragraph -->'
	. '<!-- wp:columns {"className":"cct-story"} --><div class="wp-block-columns cct-story"><!-- wp:column --><div class="wp-block-column"><!-- wp:image {"sizeSlug":"large","className":"cct-pic"} --><figure class="wp-block-image size-large cct-pic"><img src="https://example.com/a.jpg" alt="A"/></figure><!-- /wp:image --></div><!-- /wp:column --></div><!-- /wp:columns -->'
	. '<!-- wp:buttons {"className":"cct-btn-gold"} --><div class="wp-block-buttons cct-btn-gold"><!-- wp:button {"className":"cct-cta"} --><div class="wp-block-button cct-cta"><a class="wp-block-button__link wp-element-button" href="/x/">Go</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->';
$n = 0;
$w = array();
foreach ( array( array( 'cct-section', 'core/group' ), array( 'cct-route-heading', 'core/heading' ), array( 'cct-route-stops', 'core/paragraph' ), array( 'cct-story', 'core/columns' ), array( 'cct-pic', 'core/image' ), array( 'cct-btn-gold', 'core/buttons' ), array( 'cct-cta', 'core/button' ) ) as $pair ) {
	$cct = \TFV\Studio\Network\Style_Migration::convert( $cct, $pair[0], 'tfv-e2e', array( $pair[1] ), '', true, true, $n, $w );
}
$out['apply-block-style output'] = $cct;
// apply-block-style on a menu: leftovers removed, plain class added, navigation settings merged.
$nav = '<!-- wp:group {"className":"cct-header","layout":{"type":"flex"}} --><div class="wp-block-group cct-header"><!-- wp:navigation {"overlayMenu":"mobile","className":"cct-mainnav"} --><!-- wp:navigation-link {"label":"Tours","url":"/t/","kind":"custom"} /-->' . "\n" . '<!-- wp:navigation-link {"label":"Ask","url":"/k/","kind":"custom","className":"cct-mobile-cta"} /--><!-- wp:navigation-link {"label":"DE","url":"/de/","kind":"custom","className":"cct-langlink"} /-->' . "\n" . '<!-- wp:navigation-link {"label":"EN","url":"/en/","kind":"custom","className":"cct-langlink"} /--><!-- /wp:navigation --></div><!-- /wp:group -->';
foreach ( array(
	array( 'class' => 'cct-langlink', 'remove_block' => true ),
	array( 'class' => 'cct-mobile-cta', 'add_class' => 'is-style-tfv-mobile-button', 'remove_class' => true ),
	array( 'class' => 'cct-mainnav', 'block' => 'core/navigation', 'attributes' => array( 'textColor' => 'base', 'overlayBackgroundColor' => 'contrast', 'overlayTextColor' => 'base' ) ),
) as $rule ) {
	$nav = \TFV\Studio\Network\Style_Migration::transform( $nav, $rule, array(), true, $n, $w );
}
$out['apply-block-style menu output'] = $nav;
echo wp_json_encode( $out );
