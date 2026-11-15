<?php
// phpcs:disable
use TFV\Studio\Render;

$xss  = '<img src=x onerror=alert(1)><script>alert(2)</script>';
$hero = do_blocks( '<!-- wp:tfv/hero ' . wp_json_encode( array(
	'heading'      => 'Hallo <em>Welt</em>' . $xss,
	'text'         => $xss,
	'eyebrow'      => $xss,
	'imageUrl'     => 'javascript:alert(1)',
	'gradient'     => 'red;}</style><script>alert(3)</script>',
	'mediaType'    => 'gradient',
	'customHeight' => '10px;background:url(javascript:alert(4))',
	'height'       => 'custom',
	'overlayColor' => '"><script>',
	'buttons'      => array( array( 'text' => 'Los' . $xss, 'url' => 'javascript:alert(5)' ), array( 'text' => 'Ok', 'url' => 'https://example.com/a', 'newTab' => true ) ),
) ) . ' /-->' );
T::contains( '<em>Welt</em>', $hero, 'hero keeps allowed inline formatting' );
T::lacks( '<script', $hero, 'hero strips script tags' );
T::lacks( 'onerror', $hero, 'hero strips event handlers' );
T::lacks( 'javascript:', $hero, 'hero strips javascript: URLs' );
T::lacks( 'red;}', $hero, 'hero rejects malformed gradients' );
T::contains( 'rel="noopener noreferrer"', $hero, 'new-tab links get rel=noopener' );
T::contains( '<h1 class="tfv-hero__heading">', $hero, 'hero heading defaults to h1' );
T::contains( '<section', $hero, 'hero uses a section element' );

$hero2 = do_blocks( '<!-- wp:tfv/hero {"heading":"X","headingLevel":7,"height":"nope","overlayOpacity":900} /-->' );
T::contains( '<h1', $hero2, 'out-of-range heading level falls back to the default' );
T::contains( 'tfv-hero--h-full', $hero2, 'invalid enum falls back to the default' );
T::contains( '--tfv-hero-overlay-o:1', $hero2, 'overlay opacity is clamped' );

T::same( '', trim( do_blocks( '<!-- wp:tfv/cards --><!-- wp:tfv/card /--><!-- /wp:tfv/cards -->' ) ), 'a cards block with only empty cards renders nothing' );
$cards = do_blocks( '<!-- wp:tfv/cards {"layout":"carousel","columns":99} --><!-- wp:tfv/card {"title":"A' . '<script>' . '","price":"100 €","buttonText":"Mehr","buttonUrl":"/a"} /--><!-- wp:tfv/card {"title":"B"} /--><!-- /wp:tfv/cards -->' );
T::contains( 'data-wp-interactive="tfv/slider"', $cards, 'carousel is wired to the slider store' );
T::contains( '--tfv-cols:6', $cards, 'column count is clamped' );
T::contains( 'aria-roledescription="carousel"', $cards, 'carousel is labelled for assistive tech' );
T::lacks( '<script', $cards, 'card title is sanitized' );
T::contains( '<article', $cards, 'cards use article elements' );

// Gallery: deleted attachments are skipped, URL fallback works.
$gallery = do_blocks( '<!-- wp:tfv/gallery {"images":[{"id":99999999},{"id":0,"url":"https://example.com/a.jpg","alt":"Alt A","caption":"Cap <b>A</b>"}]} /-->' );
T::same( 1, substr_count( $gallery, '<figure class="tfv-gallery__item' ), 'deleted attachments without URL are skipped' );
T::contains( 'alt="Alt A"', $gallery, 'gallery image keeps its alt text' );
T::contains( '<dialog class="tfv-lightbox"', $gallery, 'lightbox dialog is rendered' );
T::contains( 'aria-haspopup="dialog"', $gallery, 'gallery buttons announce the dialog' );
T::contains( 'loading="lazy"', $gallery, 'gallery images are lazy loaded' );
wp_set_current_user( 0 );
T::same( '', trim( do_blocks( '<!-- wp:tfv/gallery {"images":[{"id":99999999}]} /-->' ) ), 'gallery with only deleted images renders nothing for visitors' );
T::admin();

// Testimonials: empty placeholders never reach visitors.
wp_set_current_user( 0 );
T::same( '', trim( do_blocks( '<!-- wp:tfv/testimonials --><!-- wp:tfv/testimonial /--><!-- wp:tfv/testimonial {"name":"Nur Name"} /--><!-- /wp:tfv/testimonials -->' ) ), 'testimonials without quotes render nothing' );
$t = do_blocks( '<!-- wp:tfv/testimonials --><!-- wp:tfv/testimonial {"quote":"Sehr schön","name":"A. B.","rating":9} /--><!-- /wp:tfv/testimonials -->' );
T::contains( '<blockquote', $t, 'testimonial uses blockquote' );
T::contains( 'Rated 5 out of 5', $t, 'rating is clamped and labelled' );
T::admin();

// Timeline.
$tl = do_blocks( '<!-- wp:tfv/timeline {"expandable":true} --><!-- wp:tfv/timeline-item {"label":"Tag 1","title":"Start","text":"Text","open":true} /--><!-- /wp:tfv/timeline -->' );
T::contains( '<ol class="tfv-timeline__list"', $tl, 'timeline is an ordered list' );
T::contains( '<details class="tfv-timeline__details" open', $tl, 'expandable steps use native details' );

// Animation attribute on a core block (third-party/static blocks work the same way).
$p = do_blocks( '<!-- wp:paragraph {"tfvAnimation":{"entrance":"slide-up","duration":99999,"delay":120,"easing":"evil","stagger":40}} --><p>Hi</p><!-- /wp:paragraph -->' );
T::contains( 'data-tfv-anim="slide-up"', $p, 'animation is applied to core blocks' );
T::contains( '--tfv-anim-duration:3000ms', $p, 'animation duration is clamped' );
T::contains( 'cubic-bezier(.22,.61,.36,1)', $p, 'unknown easing falls back to the default' );
T::ok( wp_script_is( 'tfv-studio-animations', 'enqueued' ), 'animation script is enqueued only when needed' );
$p2 = do_blocks( '<!-- wp:paragraph {"tfvAnimation":{"entrance":"wobble"}} --><p>Hi</p><!-- /wp:paragraph -->' );
T::lacks( 'data-tfv-anim', $p2, 'unknown animation types are ignored' );

// Per-block design fine-tuning.
$styled = do_blocks( '<!-- wp:tfv/cards {"tfvStyle":{"accent":"#aa3355","radius":999,"titleScale":120,"evil":"x"}} --><!-- wp:tfv/card {"title":"A"} /--><!-- /wp:tfv/cards -->' );
T::contains( '--tfv-color-accent:#aa3355;', $styled, 'accent override is applied to the block' );
T::contains( '--tfv-radius:40px;', $styled, 'radius override is clamped' );
T::contains( '--tfv-title-scale:1.2;', $styled, 'heading scale override is applied' );
T::lacks( 'evil', $styled, 'unknown style keys are ignored' );
$styled = do_blocks( '<!-- wp:tfv/cards {"tfvStyle":{"accent":"red;}body{display:none"}} --><!-- wp:tfv/card {"title":"A"} /--><!-- /wp:tfv/cards -->' );
T::lacks( 'display:none', $styled, 'invalid accent colors are dropped' );

// Helpers.
T::same( '', Render::css_length( 'calc(1px);x' ), 'css_length rejects expressions' );
T::same( '80vh', Render::css_length( '80vh' ), 'css_length accepts viewport units' );
T::same( '4/3', Render::ratio( '4/3;x' ), 'ratio falls back for invalid input' );
T::same( '', Render::button( array( 'text' => '', 'url' => '/x' ) ), 'buttons without text are not rendered' );

// Every pattern renders and contains only registered blocks.
$registry = WP_Block_Type_Registry::get_instance();
$count    = 0;
foreach ( TFV\Studio\Patterns::library() as $slug => $pattern ) {
	++$count;
	$unknown = array();
	$walk    = static function ( $blocks ) use ( &$walk, &$unknown, $registry ) {
		foreach ( $blocks as $block ) {
			if ( $block['blockName'] && ! $registry->is_registered( $block['blockName'] ) ) {
				$unknown[] = $block['blockName'];
			}
			$walk( $block['innerBlocks'] );
		}
	};
	$walk( parse_blocks( $pattern['content'] ) );
	T::same( array(), $unknown, "pattern $slug uses only registered blocks" );
	T::ok( strlen( do_blocks( $pattern['content'] ) ) > 100, "pattern $slug renders" );
}
T::ok( $count >= 20, 'the design library has at least 20 patterns' );
foreach ( array_keys( TFV\Studio\Patterns::categories() ) as $category ) {
	$used = false;
	foreach ( TFV\Studio\Patterns::library() as $pattern ) {
		$used = $used || in_array( $category, $pattern['categories'], true );
	}
	T::ok( $used, "pattern category $category has at least one pattern" );
}

// Theme link colours (one class strong) must not win over TFV buttons and card links.
$tfv_base_css  = (string) file_get_contents( TFV_STUDIO_DIR . 'build/base/index.css' );
$tfv_cards_css = (string) file_get_contents( TFV_STUDIO_DIR . 'build/blocks/cards/style-index.css' );
foreach ( array( 'primary', 'secondary', 'ghost', 'link' ) as $tfv_variant ) {
	T::contains( '.tfv-button.tfv-button--' . $tfv_variant . '{', $tfv_base_css, 'Button variant ' . $tfv_variant . ' is two classes strong' );
}
T::contains( '.tfv-card .tfv-card__title-link{', $tfv_cards_css, 'Card title link is two classes strong' );
T::contains( '.tfv-card .tfv-card__link{', $tfv_cards_css, 'Card link is two classes strong' );

/* Configurator: real form controls, defaults, multiple steps, rules and images as data. */
$tfv_cfg_opt  = static function ( $a ) {
	return '<!-- wp:tfv/config-option ' . wp_json_encode( $a ) . ' /-->';
};
$tfv_cfg_html = do_blocks(
	'<!-- wp:tfv/configurator {"model":"911 Carrera"} -->'
	. '<!-- wp:tfv/config-step {"title":"Farbe","display":"swatches","imageSource":true} -->' . $tfv_cfg_opt( array( 'label' => 'Schwarz', 'code' => 'black', 'color' => '#111111' ) ) . $tfv_cfg_opt( array( 'label' => 'Rot', 'code' => 'red', 'color' => 'red;}body{' ) ) . '<!-- /wp:tfv/config-step -->'
	. '<!-- wp:tfv/config-step {"title":"Pakete","multiple":true} -->' . $tfv_cfg_opt( array( 'label' => 'Chrono', 'code' => 'chrono', 'excludes' => array( 'Winter Pack' ), 'requires' => array( 'w-rs' ) ) ) . '<!-- /wp:tfv/config-step -->'
	. '<!-- /wp:tfv/configurator -->'
);
T::contains( 'data-tfv-cfg=', $tfv_cfg_html, 'configurator renders its data' );
$tfv_config_type = WP_Block_Type_Registry::get_instance()->get_registered( 'tfv/configurator' );
T::ok( $tfv_config_type, 'native configurator block is registered before property checks' );
T::contains( 'data-tfv-cfg-prev', $tfv_cfg_html, 'native previous gallery button is rendered' );
T::contains( 'data-tfv-cfg-next', $tfv_cfg_html, 'native next gallery button is rendered' );
T::contains( 'data-tfv-cfg-counter', $tfv_cfg_html, 'visible gallery count is rendered' );
T::contains( 'data-tfv-cfg-retry', $tfv_cfg_html, 'a retry control exists for failed image networks' );
T::contains( 'Retry photo', $tfv_cfg_html, 'a translatable gallery retry label is rendered' );
$tfv_soft_selection_html = \TFV\Studio\Components::render_configurator( array( 'selectionStyle' => 'soft' ), '<p>Soft selection demo</p>' );
$tfv_classic_selection_html = \TFV\Studio\Components::render_configurator( array(), '<p>Classic selection demo</p>' );
$tfv_invalid_selection_html = \TFV\Studio\Components::render_configurator( array( 'selectionStyle' => 'soft;outline:0' ), '<p>Reject unsafe selection</p>' );
T::contains( 'tfv-cfg--soft-selection', $tfv_soft_selection_html, 'editor can choose understated native selection appearance' );
T::lacks( 'tfv-cfg--soft-selection', $tfv_classic_selection_html, 'existing configurators keep their classic default' );
T::lacks( 'tfv-cfg--soft-selection', $tfv_invalid_selection_html, 'invalid style values cannot create class or CSS injection' );
T::ok( isset( $tfv_config_type->attributes['selectionStyle'] ), 'selection appearance is an editable Gutenberg block attribute' );
$tfv_layout_html = \TFV\Studio\Components::render_configurator( array(
	'imageFit' => 'contain', 'imageRatio' => '3/2', 'mobileImageRatio' => '4/3',
), '<p>Editable demo</p>' );
T::contains( '--tfv-cfg-fit:contain', $tfv_layout_html, 'editor can show full vehicle without cropping' );
T::contains( '--tfv-cfg-ratio:3/2', $tfv_layout_html, 'editor can choose desktop gallery ratio' );
T::contains( '--tfv-cfg-mobile-ratio:4/3', $tfv_layout_html, 'editor can choose mobile gallery ratio' );
$tfv_unsafe_layout_html = \TFV\Studio\Components::render_configurator( array(
	'imageFit' => 'contain; background:red', 'imageRatio' => '5/100;z-index:99999', 'mobileImageRatio' => '2/1',
), '<p>Editable demo</p>' );
T::contains( '--tfv-cfg-fit:cover', $tfv_unsafe_layout_html, 'invalid image fit rejected' );
T::contains( '--tfv-cfg-ratio:16/9', $tfv_unsafe_layout_html, 'invalid image ratio rejected' );
T::contains( '--tfv-cfg-mobile-ratio:16/8', $tfv_unsafe_layout_html, 'invalid mobile image ratio rejected' );
T::lacks( 'z-index:99999', $tfv_unsafe_layout_html, 'unsafe layout CSS is never serialized' );
T::ok( isset( $tfv_config_type->attributes['imageFit'] ), 'image framing is a Gutenberg attribute' );
T::ok( isset( $tfv_config_type->attributes['imageRatio'] ), 'desktop image ratio is a Gutenberg attribute' );
T::ok( isset( $tfv_config_type->attributes['mobileImageRatio'] ), 'mobile image ratio is a Gutenberg attribute' );
T::contains( 'Previous vehicle photo', $tfv_cfg_html, 'gallery controls are translatable and labelled' );
$tfv_german_gallery = \TFV\Studio\Components::render_configurator( array(
	'prevImageText' => 'Vorheriges Fahrzeugfoto',
	'nextImageText' => 'Nächstes Fahrzeugfoto',
	'photoCountText' => 'Bild %1$d von %2$d',
), '<p>Galerie</p>' );
T::contains( 'Vorheriges Fahrzeugfoto', $tfv_german_gallery, 'native gallery previous button is editor-translatable' );
T::contains( 'Nächstes Fahrzeugfoto', $tfv_german_gallery, 'native gallery next button is editor-translatable' );
T::contains( 'Bild %1$d von %2$d', $tfv_german_gallery, 'photo counter is editor-translatable' );
T::ok( isset( $tfv_config_type->attributes['prevImageText'] ), 'gallery previous label is a native editable attribute' );
T::ok( isset( $tfv_config_type->attributes['nextImageText'] ), 'gallery next label is a native editable attribute' );
T::ok( isset( $tfv_config_type->attributes['photoCountText'] ), 'gallery photo count is a native editable attribute' );
T::ok( isset( $tfv_config_type->attributes['retryImageText'] ), 'gallery retry text is a native editable attribute' );
T::ok( isset( $tfv_config_type->attributes['imageLoadFailedText'] ), 'gallery error text is a native editable attribute' );
T::contains( 'imageLoadFailed', $tfv_cfg_html, 'configurator includes localized missing-image error' );
$tfv_rejected_photo = \TFV\Studio\Components::render_configurator( array(
	'baseImages' => array(
		array( 'url' => 'javascript:alert(1)', 'alt' => 'Unsafe photo' ),
		array( 'url' => 'https://example.com/approved-test-asset.jpg', 'alt' => 'Valid photo' ),
	),
), '<p>Image safety check</p>' );
T::lacks( 'javascript:alert', $tfv_rejected_photo, 'disallowed image URL schemes never reach output' );
T::contains( 'approved-test-asset.jpg', $tfv_rejected_photo, 'a valid URL after the rejected entry remains available' );

T::contains( 'noPhoto', $tfv_cfg_html, 'configurator distinguishes absent photos from an illustrative base' );
T::ok( $tfv_config_type && isset( $tfv_config_type->attributes['noPhotoText'] ), 'no-photo override remains a native editable Gutenberg attribute' );
T::contains( wp_json_encode( 'Noch kein Konfigurationsbild verfügbar' ), html_entity_decode( \TFV\Studio\Components::render_configurator( array( 'noPhotoText' => 'Noch kein Konfigurationsbild verfügbar' ), '<p>Configured choices</p>' ), ENT_QUOTES ), 'editor-authored no-photo warning persists into PHP render data' );
T::contains( 'Bild konnte nicht geladen werden', \TFV\Studio\Components::render_configurator( array( 'imageLoadFailedText' => 'Bild konnte nicht geladen werden', 'retryImageText' => 'Erneut versuchen' ), '<p>Test</p>' ), 'editor-authored German photo load failure persists to frontend' );
T::contains( 'type="radio"', $tfv_cfg_html, 'single steps use radio buttons' );
T::contains( 'type="checkbox"', $tfv_cfg_html, 'multiple steps use checkboxes' );
T::lacks( '__TFV_STEP__', $tfv_cfg_html, 'step name placeholder is replaced' );
T::ok( 1 === preg_match_all( '/data-tfv-cfg-input checked/', $tfv_cfg_html ), 'the first option of a single step is chosen when none is default' );
T::contains( 'data-excludes="winter-pack"', $tfv_cfg_html, 'rule codes are normalised' );
T::contains( 'data-requires="w-rs"', $tfv_cfg_html, 'requires codes are rendered' );
T::lacks( 'body{', $tfv_cfg_html, 'invalid swatch colours are dropped' );
T::contains( 'data-tfv-cfg-images="1"', $tfv_cfg_html, 'image steps are marked' );
T::ok( wp_script_is( 'tfv-studio-configurator', 'enqueued' ), 'configurator enqueues its script' );
T::same( '', do_blocks( '<!-- wp:tfv/config-option {"label":""} /-->' ), 'an option without a name renders nothing' );


// Variant-matched photos are native Gutenberg blocks, not static code in HTML.
$tfv_photo_attrs = array(
	'title'  => '911 Carrera T · Weiß',
	'match'  => array( 'Carrera T', 'Weiß', 'Carrera T' ),
	'images' => array( array( 'url' => 'https://example.org/carrera-t-white.jpg', 'alt' => 'Carrera T in white' ) ),
);
$tfv_photo_block = '<!-- wp:tfv/config-photo ' . wp_json_encode( $tfv_photo_attrs ) . ' /-->';
$tfv_photo_html  = do_blocks(
	'<!-- wp:tfv/configurator {"model":"911 Carrera"} -->'
	. '<!-- wp:tfv/config-step {"title":"Modell"} -->'
	. '<!-- wp:tfv/config-option {"label":"Carrera T","code":"carrera-t"} /-->'
	. '<!-- /wp:tfv/config-step -->'
	. $tfv_photo_block
	. '<!-- /wp:tfv/configurator -->'
);
T::contains( 'data-tfv-cfg-photo', $tfv_photo_html, 'native config-photo block is rendered' );
T::contains( 'data-tfv-cfg-image-status role="status" aria-live="polite"', $tfv_photo_html, 'photo stage announces image changes accessibly' );
T::contains( 'data-match="carrera-t weiss"', $tfv_photo_html, 'photo rule codes are normalised and deduplicated' );
T::contains( 'carrera-t-white.jpg', $tfv_photo_html, 'photo rule includes its selected media' );
T::lacks( '<script', $tfv_photo_html, 'photo rule never injects a script' );
T::same( '', do_blocks( '<!-- wp:tfv/config-photo {"title":"Empty"} /-->' ), 'incomplete photo rules are inert' );


$tfv_hero_html = do_blocks( '<!-- wp:tfv/slider {"heightVh":85,"minHeight":560,"controlsOn":"overlay"} --><!-- wp:tfv/slide --><!-- wp:paragraph --><p>A</p><!-- /wp:paragraph --><!-- /wp:tfv/slide --><!-- wp:tfv/slide --><!-- wp:paragraph --><p>B</p><!-- /wp:paragraph --><!-- /wp:tfv/slide --><!-- /wp:tfv/slider -->' );
T::contains( 'tfv-slides--overlay', $tfv_hero_html, 'slider controls can sit on the image' );
T::contains( 'max(560px, 85svh)', $tfv_hero_html, 'slider height can follow the screen height' );
