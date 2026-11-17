<?php
/**
 * Design library: reusable sections built from TFV blocks and styled core blocks.
 *
 * Copy is German placeholder text without prices, availability claims or
 * invented testimonials. Images are bundled illustrations meant to be replaced.
 *
 * @package TFV\Studio
 */

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

$tfv_img = static function ( $name ) {
	return TFV_STUDIO_URL . 'assets/demo/' . $name . '.jpg';
};

$tfv_reveal  = array(
	'entrance' => 'slide-up',
	'trigger'  => 'scroll',
	'duration' => 800,
);
$tfv_stagger = array(
	'entrance' => 'slide-up',
	'trigger'  => 'scroll',
	'duration' => 800,
	'stagger'  => 120,
);

$tfv_patterns = array();

/* ---------------------------------------------------------------- Hero */

$tfv_patterns['hero-cinematic'] = array(
	'title'       => __( 'Hero – Cinematic (image, bottom left)', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-hero' ),
	'description' => __( 'Fullscreen hero with large editorial heading, intro text and two buttons.', 'tfv-dynamic-studio' ),
	'content'     => M::block(
		'tfv/hero',
		array(
			'eyebrow'    => 'Willkommen',
			'heading'    => 'Ein Ort, der <em>bleibt</em>',
			'text'       => 'Beschreiben Sie in zwei Sätzen, was Ihre Gäste erwartet – ruhig, konkret und einladend.',
			'buttons'    => array(
				array(
					'text'    => 'Angebote entdecken',
					'url'     => '#angebote',
					'variant' => 'primary',
				),
				array(
					'text'    => 'Unverbindlich anfragen',
					'url'     => '#anfrage',
					'variant' => 'secondary',
				),
			),
			'imageUrl'   => $tfv_img( 'sonnenuntergang' ),
			'imageAlt'   => 'Sonnenuntergang über dem Meer an der Küste',
			'scrollHint' => true,
		)
	),
);

$tfv_patterns['hero-centered'] = array(
	'title'       => __( 'Hero – Centered with vignette', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-hero' ),
	'description' => __( 'Centered heading on a softly darkened image.', 'tfv-dynamic-studio' ),
	'content'     => M::block(
		'tfv/hero',
		array(
			'eyebrow'        => 'Ihre Auszeit',
			'heading'        => 'Ankommen. Durchatmen.',
			'text'           => 'Ein kurzer, emotionaler Einstieg in Ihr Haus oder Ihre Reise.',
			'buttons'        => array(
				array(
					'text'    => 'Mehr erfahren',
					'url'     => '#mehr',
					'variant' => 'primary',
				),
			),
			'imageUrl'       => $tfv_img( 'alpen-chalet' ),
			'imageAlt'       => 'Chalet in alpiner Landschaft',
			'height'         => 'large',
			'contentAlign'   => 'center',
			'verticalAlign'  => 'center',
			'overlayStyle'   => 'vignette',
			'overlayOpacity' => 50,
			'entrance'       => 'reveal',
			'kenBurns'       => true,
		)
	),
);

$tfv_patterns['hero-page-header'] = array(
	'title'       => __( 'Hero – Page header (gradient)', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-hero' ),
	'description' => __( 'Compact header for sub pages without an image.', 'tfv-dynamic-studio' ),
	'content'     => M::block(
		'tfv/hero',
		array(
			'eyebrow'        => 'Rubrik',
			'heading'        => 'Seitentitel',
			'text'           => 'Ein einleitender Satz zu dieser Seite.',
			'mediaType'      => 'gradient',
			'gradient'       => 'linear-gradient(135deg,#1e3a2b 0%,#0f1f17 100%)',
			'height'         => 'medium',
			'headingSize'    => 'm',
			'verticalAlign'  => 'bottom',
			'overlayOpacity' => 0,
		)
	),
);

/* --------------------------------------------------------------- About */

$tfv_patterns['about-editorial'] = array(
	'title'       => __( 'About – Editorial image and text', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-about' ),
	'description' => __( 'Asymmetric two-column introduction with image, lead text and link.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '46%',
					'content' => M::image( $tfv_img( 'altstadt-hafen' ), 'Altstadt mit Hafen am Meer' ),
				),
				array(
					'width'   => '54%',
					'content' => M::intro( 'Über uns', 'Gastgeber aus <em>Leidenschaft</em>', 'Erzählen Sie hier, wer hinter Ihrem Haus oder Ihrem Unternehmen steht.' ) . "\n\n" .
						M::paragraph( 'Zwei bis drei Sätze zu Ihrer Geschichte, Ihrer Haltung und dem, was Ihre Gäste bei Ihnen besonders schätzen. Schreiben Sie so, wie Sie auch persönlich erzählen würden.' ) . "\n\n" .
						M::buttons(
							array(
								array(
									'text' => 'Unsere Geschichte',
									'url'  => '#',
								),
							)
						),
				),
			),
			array( 'valign' => 'center' )
		)
	),
);

$tfv_patterns['about-story'] = array(
	'title'       => __( 'About – Story as timeline', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-about' ),
	'description' => __( 'Company or house history as a vertical timeline.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Unsere Geschichte', 'Meilensteine' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/timeline',
			array(
				'marker'       => 'dot',
				'tfvAnimation' => $tfv_stagger,
			),
			M::block(
				'tfv/timeline-item',
				array(
					'label' => 'Jahr',
					'title' => 'Der Anfang',
					'text'  => 'Beschreiben Sie den ersten Meilenstein.',
				)
			) . "\n" .
			M::block(
				'tfv/timeline-item',
				array(
					'label' => 'Jahr',
					'title' => 'Ein wichtiger Schritt',
					'text'  => 'Beschreiben Sie den zweiten Meilenstein.',
				)
			) . "\n" .
			M::block(
				'tfv/timeline-item',
				array(
					'label' => 'Heute',
					'title' => 'Wo wir stehen',
					'text'  => 'Beschreiben Sie, was Sie heute ausmacht.',
				)
			)
		),
		'alt'
	),
);

/* ------------------------------------------------------------ Services */

$tfv_patterns['services-cards'] = array(
	'title'       => __( 'Services – Three text cards', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-services' ),
	'description' => __( 'Three outlined cards without images for services or benefits.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Leistungen', 'Was wir für Sie tun' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/cards',
			array(
				'align'        => 'wide',
				'cardStyle'    => 'outline',
				'showImage'    => false,
				'showPrice'    => false,
				'hover'        => 'lift',
				'tfvAnimation' => $tfv_stagger,
			),
			M::block(
				'tfv/card',
				array(
					'badge'    => '01',
					'title'    => 'Erste Leistung',
					'text'     => 'Beschreiben Sie den Nutzen in ein bis zwei Sätzen.',
					'features' => array( 'Merkmal eins', 'Merkmal zwei' ),
				)
			) . "\n" .
			M::block(
				'tfv/card',
				array(
					'badge'    => '02',
					'title'    => 'Zweite Leistung',
					'text'     => 'Beschreiben Sie den Nutzen in ein bis zwei Sätzen.',
					'features' => array( 'Merkmal eins', 'Merkmal zwei' ),
				)
			) . "\n" .
			M::block(
				'tfv/card',
				array(
					'badge'    => '03',
					'title'    => 'Dritte Leistung',
					'text'     => 'Beschreiben Sie den Nutzen in ein bis zwei Sätzen.',
					'features' => array( 'Merkmal eins', 'Merkmal zwei' ),
				)
			)
		)
	),
);

$tfv_patterns['experiences-overlay'] = array(
	'title'       => __( 'Services – Experiences on images', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-services' ),
	'description' => __( 'Tall image cards with text on the image and a reveal on hover.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Erlebnisse', 'Momente, die bleiben', 'Stellen Sie drei besondere Erlebnisse vor.' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/cards',
			array(
				'align'        => 'wide',
				'cardStyle'    => 'overlay',
				'imageRatio'   => '3/4',
				'hover'        => 'reveal',
				'showPrice'    => false,
				'tfvAnimation' => $tfv_stagger,
			),
			M::block(
				'tfv/card',
				array(
					'imageUrl' => $tfv_img( 'weinberge' ),
					'imageAlt' => 'Weinberge in sanfter Hügellandschaft',
					'badge'    => 'Genuss',
					'title'    => 'Erlebnis eins',
					'text'     => 'Kurze Beschreibung dieses Erlebnisses.',
				)
			) . "\n" .
			M::block(
				'tfv/card',
				array(
					'imageUrl' => $tfv_img( 'inselbucht' ),
					'imageAlt' => 'Bucht mit türkisfarbenem Wasser vor einer Insel',
					'badge'    => 'Natur',
					'title'    => 'Erlebnis zwei',
					'text'     => 'Kurze Beschreibung dieses Erlebnisses.',
				)
			) . "\n" .
			M::block(
				'tfv/card',
				array(
					'imageUrl' => $tfv_img( 'wasserfaelle' ),
					'imageAlt' => 'Wasserfälle im grünen Wald',
					'badge'    => 'Kultur',
					'title'    => 'Erlebnis drei',
					'text'     => 'Kurze Beschreibung dieses Erlebnisses.',
				)
			)
		),
		'alt'
	),
);

/* ---------------------------------------------------------- Tour cards */

$tfv_patterns['tours-collection'] = array(
	'title'       => __( 'Tours – Live from the Tours collection', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-tours' ),
	'description' => __( 'Carousel connected to the Tours collection. New tours appear automatically.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Unsere Touren', 'Ausgewählte Routen', 'Diese Übersicht ist mit der Sammlung „Touren“ verbunden und aktualisiert sich automatisch.' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/cards',
			array(
				'align'       => 'wide',
				'source'      => 'collection',
				'collection'  => 'tfv_tour',
				'layout'      => 'carousel',
				'cardStyle'   => 'minimal',
				'imageRatio'  => '4/5',
				'buttonLabel' => 'Zur Tour',
			)
		),
		'',
		'touren'
	),
);

$tfv_patterns['tours-manual'] = array(
	'title'       => __( 'Tours – Three hand-edited cards', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-tours' ),
	'description' => __( 'Grid of three tour cards edited directly on the page.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Touren', 'Drei Wege, das Land zu erleben' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/cards',
			array(
				'align'        => 'wide',
				'cardStyle'    => 'elevated',
				'tfvAnimation' => $tfv_stagger,
			),
			M::block(
				'tfv/card',
				array(
					'imageUrl'   => $tfv_img( 'adria-kuestenstrasse' ),
					'imageAlt'   => 'Küstenstraße entlang der Adria',
					'badge'      => 'Küste',
					'title'      => 'Tour eins',
					'text'       => 'Kurze Beschreibung der Route und ihrer Höhepunkte.',
					'features'   => array( 'Dauer', 'Start / Ziel' ),
					'buttonText' => 'Details ansehen',
					'buttonUrl'  => '#',
				)
			) . "\n" .
			M::block(
				'tfv/card',
				array(
					'imageUrl'   => $tfv_img( 'bergpass' ),
					'imageAlt'   => 'Kurvige Passstraße in den Bergen',
					'badge'      => 'Berge',
					'title'      => 'Tour zwei',
					'text'       => 'Kurze Beschreibung der Route und ihrer Höhepunkte.',
					'features'   => array( 'Dauer', 'Start / Ziel' ),
					'buttonText' => 'Details ansehen',
					'buttonUrl'  => '#',
				)
			) . "\n" .
			M::block(
				'tfv/card',
				array(
					'imageUrl'   => $tfv_img( 'inselbucht' ),
					'imageAlt'   => 'Bucht mit türkisfarbenem Wasser vor einer Insel',
					'badge'      => 'Inseln',
					'title'      => 'Tour drei',
					'text'       => 'Kurze Beschreibung der Route und ihrer Höhepunkte.',
					'features'   => array( 'Dauer', 'Start / Ziel' ),
					'buttonText' => 'Details ansehen',
					'buttonUrl'  => '#',
				)
			)
		)
	),
);

$tfv_patterns['itinerary-timeline'] = array(
	'title'       => __( 'Tours – Itinerary day by day', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-tours' ),
	'description' => __( 'Expandable day-by-day itinerary.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Reiseverlauf', 'Tag für Tag' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/timeline',
			array(
				'expandable' => true,
				'marker'     => 'number',
			),
			M::block(
				'tfv/timeline-item',
				array(
					'label' => 'Tag 1',
					'title' => 'Ankunft',
					'text'  => 'Beschreiben Sie den ersten Tag.',
					'open'  => true,
				)
			) . "\n" .
			M::block(
				'tfv/timeline-item',
				array(
					'label' => 'Tag 2',
					'title' => 'Unterwegs',
					'text'  => 'Beschreiben Sie den zweiten Tag.',
				)
			) . "\n" .
			M::block(
				'tfv/timeline-item',
				array(
					'label' => 'Tag 3',
					'title' => 'Abschied',
					'text'  => 'Beschreiben Sie den dritten Tag.',
				)
			)
		),
		'alt'
	),
);

/* ------------------------------------------------------- Room listings */

$tfv_patterns['rooms-collection'] = array(
	'title'       => __( 'Rooms – Live from the Rooms collection', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-rooms' ),
	'description' => __( 'Grid connected to the Rooms collection, including price and key facts.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Zimmer & Suiten', 'Ihr Zuhause auf Zeit', 'Diese Übersicht ist mit der Sammlung „Zimmer“ verbunden. Preise und Ausstattung pflegen Sie zentral am Zimmer.' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/cards',
			array(
				'align'       => 'wide',
				'source'      => 'collection',
				'collection'  => 'tfv_room',
				'cardStyle'   => 'elevated',
				'imageRatio'  => '3/2',
				'hover'       => 'lift',
				'buttonLabel' => 'Zimmer ansehen',
			)
		),
		'',
		'zimmer'
	),
);

$tfv_patterns['rooms-feature'] = array(
	'title'       => __( 'Rooms – Featured room', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-rooms' ),
	'description' => __( 'One room presented large with image, description and amenities.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '55%',
					'content' => M::image( $tfv_img( 'alpen-chalet' ), 'Holzchalet vor Berggipfeln in den Alpen' ),
				),
				array(
					'width'   => '45%',
					'content' => M::intro( 'Zimmerkategorie', 'Name des Zimmers' ) . "\n\n" .
						M::paragraph( 'Beschreiben Sie Atmosphäre, Ausblick und Besonderheiten dieses Zimmers.' ) . "\n\n" .
						M::bullets( array( 'Größe in m²', 'Belegung', 'Ausstattungsmerkmal', 'Ausstattungsmerkmal' ) ) . "\n\n" .
						M::buttons(
							array(
								array(
									'text' => 'Verfügbarkeit anfragen',
									'url'  => '#anfrage',
								),
							)
						),
				),
			),
			array( 'valign' => 'center' )
		),
		'alt'
	),
);

/* ----------------------------------------------------------- Galleries */

$tfv_gallery_images = array();
foreach ( array(
	'adria-kuestenstrasse' => 'Küstenstraße an der Adria über dem Meer',
	'altstadt-hafen'       => 'Altstadt mit Hafen am Meer',
	'inselbucht'           => 'Bucht mit türkisem Wasser vor einer Insel',
	'weinberge'            => 'Weinberge in sanfter Hügellandschaft',
	'bergpass'             => 'Kurvige Passstraße in den Bergen',
	'wasserfaelle'         => 'Wasserfälle zwischen grünen Seen',
) as $tfv_name => $tfv_alt ) {
	$tfv_gallery_images[] = array(
		'id'      => 0,
		'url'     => $tfv_img( $tfv_name ),
		'alt'     => $tfv_alt,
		'caption' => '',
	);
}

$tfv_patterns['gallery-masonry'] = array(
	'title'       => __( 'Gallery – Masonry with lightbox', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-gallery' ),
	'description' => __( 'Masonry gallery that opens images in a fullscreen viewer.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Impressionen', 'Einblicke' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/gallery',
			array(
				'align'        => 'wide',
				'layout'       => 'masonry',
				'images'       => $tfv_gallery_images,
				'tfvAnimation' => array(
					'entrance' => 'fade',
					'trigger'  => 'scroll',
					'duration' => 900,
					'stagger'  => 80,
				),
			)
		)
	),
);

$tfv_patterns['gallery-slider'] = array(
	'title'       => __( 'Gallery – Wide slider', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-gallery' ),
	'description' => __( 'Large cross-fading image slider with captions.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::block(
			'tfv/gallery',
			array(
				'align'      => 'wide',
				'layout'     => 'slider',
				'ratio'      => '21/9',
				'transition' => 'fade',
				'captions'   => 'overlay',
				'images'     => array_slice( $tfv_gallery_images, 0, 4 ),
			)
		)
	),
);

/* -------------------------------------------------------- Testimonials */

$tfv_empty_testimonials = M::block( 'tfv/testimonial' ) . "\n" . M::block( 'tfv/testimonial' ) . "\n" . M::block( 'tfv/testimonial' );

$tfv_patterns['testimonials-grid'] = array(
	'title'       => __( 'Testimonials – Grid (empty, for real quotes)', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-testimonials' ),
	'description' => __( 'Three empty testimonial cards. They only appear on the website once real quotes are entered.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Gästestimmen', 'Was unsere Gäste sagen' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/testimonials',
			array(
				'align'        => 'wide',
				'tfvAnimation' => $tfv_stagger,
			),
			$tfv_empty_testimonials
		),
		'alt'
	),
);

$tfv_patterns['testimonials-featured'] = array(
	'title'       => __( 'Testimonials – Featured slider (empty)', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-testimonials' ),
	'description' => __( 'One large quote at a time on a dark background.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::block(
			'tfv/testimonials',
			array(
				'layout'  => 'slider',
				'variant' => 'featured',
			),
			$tfv_empty_testimonials
		),
		'dark'
	),
);

/* ---------------------------------------------------------- Statistics */

$tfv_stat = static function ( $number, $label ) {
	return M::group(
		M::paragraph( $number ) . "\n\n" . M::paragraph( $label ),
		array(
			'class'  => 'is-style-tfv-stat',
			'layout' => array( 'type' => 'default' ),
		)
	);
};

$tfv_patterns['stats-row'] = array(
	'title'       => __( 'Statistics – Four key figures', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-stats' ),
	'description' => __( 'Four large figures on the primary color. Replace the placeholders with your real numbers.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				$tfv_stat( '00', 'Jahre Erfahrung' ),
				$tfv_stat( '00', 'Routen' ),
				$tfv_stat( '00', 'Fahrzeuge' ),
				$tfv_stat( '00', 'Partnerhotels' ),
			),
			array( 'align' => 'wide' )
		),
		'dark'
	),
);

/* ------------------------------------------------------------- Pricing */

$tfv_price_card = static function ( $name, $note ) {
	return M::group(
		M::paragraph( $name, 'is-style-tfv-eyebrow' ) . "\n\n" .
		M::heading( 'Preis auf Anfrage', 3 ) . "\n\n" .
		M::paragraph( $note ) . "\n\n" .
		M::bullets( array( 'Leistung eins', 'Leistung zwei', 'Leistung drei' ) ) . "\n\n" .
		M::buttons(
			array(
				array(
					'text'    => 'Anfragen',
					'url'     => '#anfrage',
					'outline' => true,
				),
			)
		),
		array(
			'class'  => 'is-style-tfv-price-card',
			'layout' => array( 'type' => 'default' ),
		)
	);
};

$tfv_patterns['pricing-three'] = array(
	'title'       => __( 'Pricing – Three packages', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-pricing' ),
	'description' => __( 'Three package cards without invented prices.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Pakete', 'Wählen Sie Ihren Rahmen' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::columns(
			array(
				$tfv_price_card( 'Paket Eins', 'Für wen eignet sich dieses Paket?' ),
				$tfv_price_card( 'Paket Zwei', 'Für wen eignet sich dieses Paket?' ),
				$tfv_price_card( 'Paket Drei', 'Für wen eignet sich dieses Paket?' ),
			),
			array( 'align' => 'wide' )
		)
	),
);

/* ----------------------------------------------------------------- FAQ */

$tfv_patterns['faq-accordion'] = array(
	'title'       => __( 'FAQ – Accordion', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-faq' ),
	'description' => __( 'Questions and answers as an accessible accordion.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '38%',
					'content' => M::intro( 'Gut zu wissen', 'Häufige Fragen', 'Ergänzen Sie hier die Fragen, die Ihre Gäste wirklich stellen.' ),
				),
				array(
					'width'   => '62%',
					'content' => M::details( 'Erste Frage?', 'Antwort auf die erste Frage.' ) . "\n\n" .
						M::details( 'Zweite Frage?', 'Antwort auf die zweite Frage.' ) . "\n\n" .
						M::details( 'Dritte Frage?', 'Antwort auf die dritte Frage.' ) . "\n\n" .
						M::details( 'Vierte Frage?', 'Antwort auf die vierte Frage.' ),
				),
			)
		)
	),
);

// WordPress 7: tour details as core Tabs. The customer renames a tab in its
// panel's settings and adds tabs with the inserter; no TFV block needed.
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'core/tabs' ) ) {
	$tfv_tab     = static function ( $label, $content ) {
		return M::block( 'tab-panel', array( 'label' => $label ), '<section role="tabpanel" tabindex="0" class="wp-block-tab-panel">' . $content . '</section>' );
	};
	$tfv_tabs    = array(
		'Programm'   => M::paragraph( '<strong>Tag 1</strong> – Ankunft und Begrüßung am Abend.' ) . "\n\n" . M::paragraph( '<strong>Tag 2</strong> – Geführte Tour zu den Höhepunkten der Region.' ) . "\n\n" . M::paragraph( '<strong>Tag 3</strong> – Freier Vormittag, Rückreise am Nachmittag.' ),
		'Leistungen' => M::bullets( array( 'Zwei Übernachtungen mit Frühstück', 'Geführte Tour mit örtlicher Begleitung', 'Transfers vor Ort' ) ),
		'Preise'     => M::paragraph( 'Ab <strong>Ihr Preis</strong> pro Person im Doppelzimmer.' ) . "\n\n" . M::paragraph( 'Einzelzimmer und Termine auf Anfrage.' ),
	);
	$tfv_buttons = '';
	$tfv_panels  = array();
	foreach ( $tfv_tabs as $tfv_label => $tfv_content ) {
		$tfv_buttons .= '<button type="button" role="tab">' . esc_html( $tfv_label ) . '</button>';
		$tfv_panels[] = $tfv_tab( $tfv_label, $tfv_content );
	}
	$tfv_patterns['tour-details-tabs'] = array(
		'title'       => __( 'Tour – Details in tabs', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-tours' ),
		'description' => __( 'Programme, inclusions and prices of one tour in WordPress core Tabs.', 'tfv-dynamic-studio' ),
		'content'     => M::section(
			M::intro( 'Ihre Reise', 'Alles auf einen Blick', 'Programm, Leistungen und Preise – jeder Reiter lässt sich direkt im Editor ändern.' ) . "\n\n" .
			M::block(
				'tabs',
				array(),
				'<div class="wp-block-tabs">' . M::block( 'tab-list', array(), '<div role="tablist" class="wp-block-tab-list">' . $tfv_buttons . '</div>' ) . "\n\n" .
				M::block( 'tab-panels', array(), '<div class="wp-block-tab-panels">' . implode( "\n\n", $tfv_panels ) . '</div>' ) . '</div>'
			)
		),
	);
}

// WordPress 7: page header with core Breadcrumbs (the trail follows the page
// automatically) and an advantages row with core Icons the customer swaps
// in the block toolbar.
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'core/breadcrumbs' ) ) {
	$tfv_patterns['hero-breadcrumbs'] = array(
		'title'       => __( 'Hero – Page header with breadcrumbs', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-hero' ),
		'description' => __( 'Breadcrumb trail, page title and lead text for inner pages.', 'tfv-dynamic-studio' ),
		'content'     => M::section(
			M::block( 'breadcrumbs' ) . "\n\n" .
			M::intro( 'Reiseziele', 'Österreich entdecken', 'Von den Alpen bis zu den Seen – wählen Sie Ihre nächste Reise.', 1 )
		),
	);
}
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'core/icon' ) ) {
	$tfv_icon_items = '';
	foreach ( array(
		array( 'core/map-marker', 'Ortskundig', 'Unsere Reiseleiter leben in der Region und kennen jeden Weg.' ),
		array( 'core/people', 'Persönlich', 'Kleine Gruppen und ein fester Ansprechpartner vom ersten Anruf an.' ),
		array( 'core/calendar', 'Flexibel', 'Termine und Programm passen wir an Ihre Wünsche an.' ),
		array( 'core/shield', 'Abgesichert', 'Pauschalreisen mit Sicherungsschein und klaren Bedingungen.' ),
	) as $tfv_item ) {
		$tfv_icon_items .= M::group(
			M::block( 'icon', array( 'icon' => $tfv_item[0] ) ) . "\n\n" . M::heading( $tfv_item[1], 3 ) . "\n\n" . M::paragraph( $tfv_item[2] )
		);
	}
	$tfv_patterns['features-icons'] = array(
		'title'       => __( 'Services – Advantages with icons', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-services' ),
		'description' => __( 'Four advantages, each with a WordPress core icon, heading and text.', 'tfv-dynamic-studio' ),
		'content'     => M::section(
			M::intro( 'Warum mit uns', 'Reisen mit Menschen, die sich auskennen' ) . "\n\n" .
			M::block(
				'group',
				array(
					'layout' => array(
						'type'               => 'grid',
						'minimumColumnWidth' => '14rem',
					),
				),
				'<div class="wp-block-group">' . $tfv_icon_items . '</div>'
			)
		),
	);
}

/* ------------------------------------------------------------- Contact */

$tfv_patterns['contact-inquiry'] = array(
	'title'       => __( 'Contact – Inquiry form with intro', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-contact' ),
	'description' => __( 'Two columns: contact details and the inquiry form.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '40%',
					'content' => M::intro( 'Kontakt', 'Schreiben Sie uns', 'Wir melden uns persönlich bei Ihnen zurück.' ) . "\n\n" .
						M::paragraph( '<strong>Telefon</strong><br>Ihre Telefonnummer' ) . "\n\n" .
						M::paragraph( '<strong>E-Mail</strong><br>Ihre E-Mail-Adresse' ),
				),
				array(
					'width'   => '60%',
					'content' => M::block(
						'tfv/inquiry-form',
						array(
							'formName' => 'Kontaktanfrage',
							'variant'  => 'card',
							'labels'   => array(
								'name'     => 'Name',
								'email'    => 'E-Mail',
								'phone'    => 'Telefon',
								'guests'   => 'Personen',
								'dateFrom' => 'Von',
								'dateTo'   => 'Bis',
								'message'  => 'Ihre Nachricht',
								'submit'   => 'Anfrage senden',
							),
						)
					),
				),
			)
		),
		'alt',
		'anfrage'
	),
);

/* ------------------------------------------------------ Call to action */

$tfv_patterns['cta-banner'] = array(
	'title'       => __( 'Call to action – Image banner', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-cta' ),
	'description' => __( 'Wide image banner with a centered call to action.', 'tfv-dynamic-studio' ),
	'content'     => M::block(
		'tfv/hero',
		array(
			'heading'        => 'Bereit für Ihre Reise?',
			'headingLevel'   => 2,
			'headingSize'    => 'm',
			'text'           => 'Wir beraten Sie persönlich und unverbindlich.',
			'buttons'        => array(
				array(
					'text'    => 'Jetzt anfragen',
					'url'     => '#anfrage',
					'variant' => 'primary',
				),
			),
			'imageUrl'       => $tfv_img( 'bergpass' ),
			'imageAlt'       => 'Kurvige Passstraße in den Bergen',
			'height'         => 'medium',
			'contentAlign'   => 'center',
			'verticalAlign'  => 'center',
			'overlayStyle'   => 'solid',
			'overlayOpacity' => 55,
			'entrance'       => 'none',
			'parallax'       => true,
			'tfvAnimation'   => array(
				'entrance' => 'fade',
				'trigger'  => 'scroll',
				'duration' => 1000,
			),
		)
	),
);

$tfv_patterns['cta-dark'] = array(
	'title'       => __( 'Call to action – Dark text band', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-cta' ),
	'description' => __( 'Heading and buttons on the primary color.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '65%',
					'content' => M::heading( 'Lassen Sie uns Ihre Reise planen.', 2, 'is-style-tfv-display' ),
				),
				array(
					'width'   => '35%',
					'content' => M::block(
						'tfv/hero',
						array(
							'mediaType'     => 'none',
							'height'        => 'custom',
							'customHeight'  => '80px',
							'entrance'      => 'none',
							'verticalAlign' => 'center',
							'contentAlign'  => 'right',
							'buttons'       => array(
								array(
									'text'    => 'Kontakt aufnehmen',
									'url'     => '#anfrage',
									'variant' => 'primary',
								),
							),
						)
					),
				),
			),
			array( 'valign' => 'center' )
		),
		'dark'
	),
);

/* -------------------------------------------------------------- Footer */

$tfv_patterns['footer-columns'] = array(
	'title'       => __( 'Footer – Columns on dark', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-footer' ),
	'description' => __( 'Footer with short description, two link lists and legal line.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '40%',
					'content' => M::heading( 'Ihr Unternehmen', 3 ) . "\n\n" . M::paragraph( 'Ein Satz, der Ihr Haus oder Ihr Angebot auf den Punkt bringt.' ),
				),
				array(
					'width'   => '20%',
					'content' => M::paragraph( 'Entdecken', 'is-style-tfv-eyebrow' ) . "\n\n" . M::bullets( array( '<a href="#">Angebote</a>', '<a href="#">Galerie</a>', '<a href="#">Über uns</a>' ) ),
				),
				array(
					'width'   => '20%',
					'content' => M::paragraph( 'Kontakt', 'is-style-tfv-eyebrow' ) . "\n\n" . M::paragraph( 'Straße und Hausnummer<br>PLZ Ort<br>Telefon' ),
				),
				array(
					'width'   => '20%',
					'content' => M::paragraph( 'Rechtliches', 'is-style-tfv-eyebrow' ) . "\n\n" . M::bullets( array( '<a href="#">Impressum</a>', '<a href="#">Datenschutz</a>' ) ),
				),
			)
		),
		'dark'
	),
);

/* ------------------------------------------------------ More sections */

$tfv_patterns['offers-collection'] = array(
	'title'       => __( 'Offers – Live carousel from the Offers collection', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-services' ),
	'description' => __( 'Carousel connected to the Offers collection on a tinted background.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Angebote', 'Aktuelle Arrangements', 'Diese Übersicht ist mit der Sammlung „Angebote“ verbunden.' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/cards',
			array(
				'align'       => 'wide',
				'source'      => 'collection',
				'collection'  => 'tfv_offer',
				'layout'      => 'carousel',
				'cardStyle'   => 'outline',
				'imageRatio'  => '3/2',
				'buttonLabel' => 'Zum Angebot',
			)
		),
		'alt',
		'angebote'
	),
);

$tfv_patterns['about-stats'] = array(
	'title'       => __( 'About – Statement with key figures', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-about', 'tfv-stats' ),
	'description' => __( 'Large statement on the left, three key figures on the right.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '55%',
					'content' => M::intro( 'Unser Haus', 'Ein Satz, der Ihr Haus <em>unverwechselbar</em> macht.', 'Ergänzen Sie zwei bis drei Sätze, die dieses Versprechen einlösen.' ),
				),
				array(
					'width'   => '45%',
					'content' => $tfv_stat( '00', 'Zimmer & Suiten' ) . "\n\n" . $tfv_stat( '00', 'Jahre Gastgeber' ) . "\n\n" . $tfv_stat( '00', 'Minuten zum See' ),
				),
			),
			array( 'valign' => 'center' )
		)
	),
);

$tfv_patterns['gallery-carousel'] = array(
	'title'       => __( 'Gallery – Carousel on dark', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-gallery' ),
	'description' => __( 'Image carousel with captions and lightbox on the primary color.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::intro( 'Galerie', 'Augenblicke' ) . "\n\n" . M::spacer( '32px' ) . "\n\n" .
		M::block(
			'tfv/gallery',
			array(
				'align'    => 'wide',
				'layout'   => 'carousel',
				'ratio'    => '4/5',
				'columns'  => 3,
				'captions' => 'below',
				'images'   => $tfv_gallery_images,
			)
		),
		'dark'
	),
);

$tfv_patterns['cta-accent'] = array(
	'title'       => __( 'Call to action – Accent band', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-cta' ),
	'description' => __( 'Compact call to action on the accent color.', 'tfv-dynamic-studio' ),
	'content'     => M::section(
		M::columns(
			array(
				array(
					'width'   => '68%',
					'content' => M::intro( 'Jetzt planen', 'Ihr Wunschtermin ist noch frei?', 'Fragen Sie unverbindlich an – wir melden uns persönlich.' ),
				),
				array(
					'width'   => '32%',
					'content' => M::buttons(
						array(
							array(
								'text' => 'Anfrage senden',
								'url'  => '#anfrage',
							),
						)
					),
				),
			),
			array( 'valign' => 'center' )
		),
		'accent'
	),
);

/* ---------------------------------------------------------- Full pages */

$tfv_patterns['page-hotel-home'] = array(
	'title'       => __( 'Page – Hotel homepage', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-pages' ),
	'description' => __( 'Complete homepage for a hotel: hero, introduction, rooms, experiences, gallery, guest voices, inquiry.', 'tfv-dynamic-studio' ),
	'page'        => true,
	'content'     => implode(
		"\n\n",
		array(
			$tfv_patterns['hero-centered']['content'],
			$tfv_patterns['about-editorial']['content'],
			$tfv_patterns['rooms-collection']['content'],
			$tfv_patterns['experiences-overlay']['content'],
			$tfv_patterns['gallery-masonry']['content'],
			$tfv_patterns['testimonials-grid']['content'],
			$tfv_patterns['contact-inquiry']['content'],
		)
	),
);

$tfv_patterns['page-tour-operator-home'] = array(
	'title'       => __( 'Page – Tour operator homepage', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-pages' ),
	'description' => __( 'Complete homepage for a tour operator: hero, introduction, tours, itinerary, gallery, call to action, inquiry.', 'tfv-dynamic-studio' ),
	'page'        => true,
	'content'     => implode(
		"\n\n",
		array(
			$tfv_patterns['hero-cinematic']['content'],
			$tfv_patterns['about-editorial']['content'],
			$tfv_patterns['tours-collection']['content'],
			$tfv_patterns['itinerary-timeline']['content'],
			$tfv_patterns['gallery-slider']['content'],
			$tfv_patterns['cta-banner']['content'],
			$tfv_patterns['contact-inquiry']['content'],
		)
	),
);

$tfv_patterns['page-destination-landing'] = array(
	'title'       => __( 'Page – Destination landing page', 'tfv-dynamic-studio' ),
	'categories'  => array( 'tfv-pages' ),
	'description' => __( 'Landing page for one destination: hero, introduction, highlights, gallery, FAQ, call to action.', 'tfv-dynamic-studio' ),
	'page'        => true,
	'content'     => implode(
		"\n\n",
		array(
			$tfv_patterns['hero-cinematic']['content'],
			$tfv_patterns['about-editorial']['content'],
			$tfv_patterns['experiences-overlay']['content'],
			$tfv_patterns['gallery-masonry']['content'],
			$tfv_patterns['faq-accordion']['content'],
			$tfv_patterns['cta-banner']['content'],
		)
	),
);

return array_merge( $tfv_patterns, require TFV_STUDIO_DIR . 'patterns/furesart-library.php' );
