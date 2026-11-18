<?php
/**
 * Reusable FuresArt-inspired Gutenberg compositions (not page imports).
 *
 * @package TFV\Studio
 */

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Arrays.MultipleStatementAlignment,WordPress.Arrays.ArrayDeclarationSpacing,PEAR.Functions.FunctionCallSignature -- Compact nested pattern fixtures; native block structure is integration-tested.

return array(
	'furesart-hatice-demo-menu' => array(
		'title'       => __( 'Hatice Nine · Family dish demo', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-pricing' ),
		'description' => __( 'Editable local-only illustrative menu selection; keyboard dialog, quantities and pricing without checkout or personal data.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/demo-basket', array(
			'heading'    => 'Hatice Nine · Family dish demo',
			'intro'      => 'Eine freundliche illustrative Auswahl hausgemachter Teigtaschen.',
			'items'      => array(
				array( 'name' => 'Klassische Mantı', 'category' => 'Hausgemacht', 'description' => 'Illustratives Beispiel, Text und Bild im Editor frei austauschbar.', 'price' => 12, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Kräuter-Mantı', 'category' => 'Hausgemacht', 'description' => 'Ein weiterer frei editierbarer Vorschauartikel ohne echte Bestandsangaben.', 'price' => 14, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
			),
			'disclaimer' => 'Fiktive Menü-Demo. Kein Betrieb, keine echte Bestellung oder Zahlung.',
		) ),
	),
	'furesart-kirinti-demo-basket' => array(
		'title'       => __( 'Kırıntı · Bakery sample selection', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-pricing' ),
		'description' => __( 'Editable local-only illustrative menu selection; keyboard dialog, quantities and pricing without checkout or personal data.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/demo-basket', array(
			'heading'    => 'Kırıntı · Bakery sample selection',
			'intro'      => 'Kleine Backwaren, eine unverbindliche Auswahl, kein Warenkorb mit Checkout.',
			'items'      => array(
				array( 'name' => 'Börek', 'category' => 'Herzhaft', 'description' => 'Illustratives Beispiel, Text und Bild im Editor frei austauschbar.', 'price' => 5, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Peynirli Poğaça', 'category' => 'Herzhaft', 'description' => 'Ein weiterer frei editierbarer Vorschauartikel ohne echte Bestandsangaben.', 'price' => 4, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
			),
			'disclaimer' => 'Nur illustrative Bäckerei-Demo; Preise frei erfunden, keine Bestellung.',
		) ),
	),
	'furesart-kivrik-simit-demo' => array(
		'title'       => __( 'Kıvrık · Simit selection', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-pricing' ),
		'description' => __( 'Editable local-only illustrative menu selection; keyboard dialog, quantities and pricing without checkout or personal data.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/demo-basket', array(
			'heading'    => 'Kıvrık · Simit selection',
			'intro'      => 'Ein unkomplizierter Einblick in Sesamgebäck als Designbeispiel.',
			'items'      => array(
				array( 'name' => 'Klassischer Simit', 'category' => 'Simit', 'description' => 'Illustratives Beispiel, Text und Bild im Editor frei austauschbar.', 'price' => 3, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Sesamkringel', 'category' => 'Simit', 'description' => 'Ein weiterer frei editierbarer Vorschauartikel ohne echte Bestandsangaben.', 'price' => 4, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
			),
			'disclaimer' => 'Erfundene Artikel, keine tatsächliche Bestellung, keine Datenübertragung.',
		) ),
	),
	'furesart-pof-pastry-demo' => array(
		'title'       => __( 'POF · Illustrated pastry cart', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-pricing' ),
		'description' => __( 'Editable local-only illustrative menu selection; keyboard dialog, quantities and pricing without checkout or personal data.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/demo-basket', array(
			'heading'    => 'POF · Illustrated pastry cart',
			'intro'      => 'Ein kleines Muster für austauschbare Poğaça-Geschmacksrichtungen.',
			'items'      => array(
				array( 'name' => 'Peynirli Poğaça', 'category' => 'Peynirli', 'description' => 'Illustratives Beispiel, Text und Bild im Editor frei austauschbar.', 'price' => 4, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Patatesli Poğaça', 'category' => 'Peynirli', 'description' => 'Ein weiterer frei editierbarer Vorschauartikel ohne echte Bestandsangaben.', 'price' => 4, 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
			),
			'disclaimer' => 'Nur eine Design-Demo: keine Verfügbarkeit, Bezahlung oder Bestellung.',
		) ),
	),
	'furesart-blau-specimen-cabinet' => array(
		'title'       => __( 'FuresArt · Curated mineral cabinet', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-gallery' ),
		'description' => __( 'Search and categorize independently editable specimen records, including credits and accessible details. No verified stock or sales.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/collection-explorer', array(
			'heading'    => 'BLAU STEIN. · Objektarchiv',
			'intro'      => 'Ein kuratierter Blick auf Formen, Strukturen und Materialien. Illustrative Beispielobjekte, kein verifizierter Warenbestand.',
			'items'      => array(
				array( 'name' => 'Bergkristall', 'category' => 'Quarz', 'description' => 'Transparenter Quarz. Alle Herkunfts-, Maß- und Preisangaben sind im Beispiel bewusst weggelassen.', 'priceLabel' => 'Anschauungsobjekt', 'credit' => 'Eigenes lizenziertes Foto vor Veröffentlichung ergänzen.', 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Amethyst', 'category' => 'Quarz', 'description' => 'Violette Varietät des Quarzes. Beispielobjekt für den editierbaren Filter.', 'priceLabel' => '', 'credit' => 'Beispiel ohne Herkunfts- oder Bestandsnachweis.', 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Malachit', 'category' => 'Kupfermineral', 'description' => 'Grüne charakteristische Bänderung. Illustrativer Katalogeintrag ohne Produktanspruch.', 'priceLabel' => '', 'credit' => 'Eigenes lizenziertes Foto vor Veröffentlichung ergänzen.', 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
			),
			'disclaimer' => 'Fiktive Designstudie. Keine geprüften Einzelstücke, Preise oder Lagerbestände. Bilder müssen mit Rechten und Quellnachweis ergänzt werden.',
		) ),
	),
	'furesart-kanat-care-collection' => array(
		'title'       => __( 'FuresArt · Species and care collection', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-gallery' ),
		'description' => __( 'Filterable, locally editable species and care index; no sale, stock or animal health claims.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/collection-explorer', array(
			'heading'    => 'KANAT. · Arten entdecken',
			'intro'      => 'Ein übersichtlicher Wegweiser für eine illustrative Vogelsammlung.',
			'items'      => array(
				array( 'name' => 'Wellensittich', 'category' => 'Sittiche', 'description' => 'Kleine, soziale Vögel mit hoher Bewegungs- und Beschäftigungsfreude.', 'priceLabel' => '', 'credit' => '', 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
				array( 'name' => 'Nymphensittich', 'category' => 'Sittiche', 'description' => 'Ein sozialer australischer Sittich. Die Informationen ersetzen keine fachkundige Haltungsberatung.', 'priceLabel' => '', 'credit' => '', 'imageId' => 0, 'imageUrl' => '', 'imageAlt' => '' ),
			),
			'disclaimer' => 'Demobeispiele, kein Tierbestand und keine Verkaufsfunktion. Tierhaltung benötigt fachkundige Beratung.',
		) ),
	),

	'furesart-golge-estimator' => array(
		'title'       => __( 'FuresArt · Demonstration stay price preview', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-pricing', 'tfv-rooms' ),
		'description' => __( 'An editable example-only cost estimate: dates, guests, room rates and optional extras. No reservation, payment or visitor data transfer.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/stay-estimator', array(
			'anchor'       => 'golge-price-preview',
			'heading'      => 'Was kostet ein Aufenthalt im Beispiel?',
			'intro'        => 'Wählen Sie Reisedaten und eine Zimmerart für eine rein illustrative Vorschau.',
			'roomOptions'  => array(
				array( 'name' => 'Avlu', 'price' => 190, 'maxGuests' => 2, 'note' => '28 m² · Beispielzimmer' ),
				array( 'name' => 'Sahara', 'price' => 250, 'maxGuests' => 3, 'note' => '38 m² · Beispielzimmer' ),
				array( 'name' => 'Horizon', 'price' => 340, 'maxGuests' => 4, 'note' => '52 m² · Beispielzimmer' ),
			),
			'extraOptions' => array(
				array( 'name' => 'Frühstück', 'price' => 18 ),
				array( 'name' => 'Abendessen', 'price' => 42 ),
			),
			'disclaimer'   => 'Fiktive Designstudie. Alle Zimmer, Preise und Leistungen sind frei erfundene Beispiele. Keine Buchung, Verfügbarkeitsprüfung oder Datenübertragung. Steuern werden nicht berechnet.',
		) ),
	),

	'furesart-golge-courtyard' => array(
		'title'       => __( 'FuresArt · Quiet courtyard triptych', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial' ),
		'description' => __( 'Three independent editable Gutenberg regions: narrative above, large photo, reflective side note.', 'tfv-dynamic-studio' ),
		'content'     => M::block(
			'tfv/story-triptych',
			array( 'columnBias' => 'courtyard', 'photoRatio' => 1.48 ),
			M::group(
				M::paragraph( '02 / EIN ORT ZUM BLEIBEN', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Licht, Schatten und ein wenig Zeit.', 2, 'is-style-tfv-display' ) . "\n\n" .
				M::paragraph( 'Ein stiller Platz. Eine Geschichte zwischen den Räumen.' )
			) . "\n\n" .
			M::group( M::image( TFV_STUDIO_URL . 'assets/demo/sonnenuntergang.jpg', 'Austauschbares atmosphärisches Referenzmotiv' ) ) . "\n\n" .
			M::group( M::paragraph( 'Manchmal braucht ein guter Augenblick nur ein wenig Schatten und die Freiheit, länger zu bleiben.' ) )
		),
	),
	'furesart-golge-doorway' => array(
		'title'       => __( 'FuresArt · Passage into the next chapter', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial' ),
		'description' => __( 'A photographic threshold and concise words, composed from native two-column Gutenberg blocks.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/editorial-split', array( 'ratio' => '55-45', 'minHeight' => 540 ),
			M::group( M::image( TFV_STUDIO_URL . 'assets/demo/sonnenuntergang.jpg', 'Austauschbares Licht- und Landschaftsmotiv' ) ) . "\n\n" .
			M::group(
				M::paragraph( 'WEITERGEHEN / 03', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Hinter jeder Tür ein anderer Blick.', 2 ) . "\n\n" .
				M::paragraph( 'Nicht schneller. Nur bewusster.' )
			)
		),
	),
	'furesart-acht-room-categories' => array(
		'title'       => __( 'FuresArt · ACHT three editable room cards', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-rooms', 'tfv-editorial' ),
		'description' => __( 'Three individually editable cards; eight illustrative rooms and non-transactional price preview.', 'tfv-dynamic-studio' ),
		'content'     => M::group(
			M::heading( 'Acht mal Ankommen.', 2 ) . "\n\n" .
			M::paragraph( 'Drei Zimmerarten, insgesamt genau acht Rückzugsorte. Warme Naturmaterialien statt großer Hotelgesten.' ) . "\n\n" .
			M::block( 'tfv/cards', array(
				'source'        => 'manual',
				'layout'        => 'grid',
				'columns'       => 3,
				'columnsTablet' => 2,
				'columnsMobile' => 1,
				'cardStyle'     => 'outline',
				'imageRatio'    => '4/3',
				'hover'         => 'lift',
			),
				M::block( 'tfv/card', array(
					'title'       => 'Lärchenkammer',
					'badge'       => '3 ZIMMER',
					'text'        => 'Ein ruhiger Rückzugsort mit warmem Holz, Wolldecken und Bergluft.',
					'features'    => array( '01 / 18 M² · 1–2 P', 'Maximal 2 Gäste' ),
					'pricePrefix' => 'ab',
					'price'       => '189 €',
					'priceSuffix' => 'pro Nacht · Beispiel',
					'buttonText'  => 'Beispielpreis vergleichen',
					'buttonUrl'   => '#acht-stay-preview',
					'estimatorRoomName' => 'Lärchenkammer',
					'imageId'     => 0,
					'imageUrl'    => '',
					'imageAlt'    => 'Foto vor Veröffentlichung lizenzgerecht ergänzen',
				) ) . "\n\n" .
				M::block( 'tfv/card', array(
					'title'       => 'Schneefenster',
					'badge'       => '3 ZIMMER',
					'text'        => 'Mehr Raum für lange Morgen und das Panorama vor dem Fenster.',
					'features'    => array( '02 / 26 M² · 1–2 P', 'Maximal 2 Gäste' ),
					'pricePrefix' => 'ab',
					'price'       => '249 €',
					'priceSuffix' => 'pro Nacht · Beispiel',
					'buttonText'  => 'Beispielpreis vergleichen',
					'buttonUrl'   => '#acht-stay-preview',
					'estimatorRoomName' => 'Schneefenster',
					'imageId'     => 0,
					'imageUrl'    => '',
					'imageAlt'    => 'Foto vor Veröffentlichung lizenzgerecht ergänzen',
				) ) . "\n\n" .
				M::block( 'tfv/card', array(
					'title'       => 'Gipfelstube',
					'badge'       => '2 SUITEN',
					'text'        => 'Für kleine Familien, große Aussichten und Nächte, die man behalten möchte.',
					'features'    => array( '03 / 39 M² · 1–4 P', 'Maximal 4 Gäste' ),
					'pricePrefix' => 'ab',
					'price'       => '329 €',
					'priceSuffix' => 'pro Nacht · Beispiel',
					'buttonText'  => 'Beispielpreis vergleichen',
					'buttonUrl'   => '#acht-stay-preview',
					'estimatorRoomName' => 'Gipfelstube',
					'imageId'     => 0,
					'imageUrl'    => '',
					'imageAlt'    => 'Foto vor Veröffentlichung lizenzgerecht ergänzen',
				) )
			) . "\n\n" .
			M::paragraph( 'ACHT. 2800 ist eine fiktive Designstudie. Alle Zimmer, Preise und Bilder sind illustrative Muster. Karten öffnen die unverbindliche Preisvorschau, aber wählen die Zimmerart dort nicht automatisch aus. Bitte eigenes oder lizenziertes Bild ergänzen.' ),
			array( 'align' => 'wide', 'anchor' => 'zimmer', 'class' => 'tfv-acht-room-preview' )
		),
	),

	'furesart-acht-editorial-poster' => array(
		'title'       => __( 'FuresArt · ACHT Alpine Editorial Poster', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-hero' ),
		'description' => __( 'Typography-first Alps editorial entrance: independently editable giant 3-line poster, region labels, two factual badges, media stamp, image caption and CTA.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/editorial-poster-stage', array(
			'align'        => 'full',
			'kickerLeft'   => 'KÄRNTEN · HOHE TAUERN',
			'kickerRight'  => '46° N / 2.800 M',
			'eyebrow'      => 'Ein Familienhaus am Rand des Himmels',
			'lineOne'      => 'Weniger',
			'lineTwo'      => 'Welt.',
			'accentLine'   => 'Mehr Berg.',
			'description'  => 'Acht Zimmer. Ein großer Himmel. Und das seltene Gefühl, endlich nirgendwo anders sein zu müssen.',
			'ctaText'      => 'Unsere acht Zimmer entdecken',
			'ctaHref'      => '#zimmer',
			'facts'        => array(
				array( 'number' => '08', 'label' => 'ZIMMER' ),
				array( 'number' => '2800', 'label' => 'METER SEEHÖHE' ),
			),
			'footnote'     => 'WO SCHNEE ZUHAUSE IST',
			'imageId'      => 0,
			'imageUrl'     => '',
			'imageAlt'     => 'Illustratives Hochgebirgsfoto; ein echtes lizenzfreies oder eigenes Bild vor Veröffentlichung einfügen',
			'imageFocus'   => 'center',
			'stampTop'     => 'EST. / DEMO',
			'stampNumber'  => '08',
			'stampBottom'  => 'ROOMS ONLY',
			'photoKicker'  => 'EIN GEDACHTER ORT ÜBER DEN WOLKEN',
			'photoCaption' => 'Der Berg gehört dir.',
			'photoRegion'  => 'MÖLLTALER GLETSCHER / REGION',
			'minHeight'    => 740,
			'ratio'        => '47-53',
			'photoSide'    => 'right',
			'mobileOrder'  => 'story-first',
			'tone'         => 'almanac',
			'typography'   => 'heritage',
			'disclaimer'   => 'Fiktive Designstudie. ACHT. 2800 ist kein tatsächliches Hotel. Vor Veröffentlichung eigenes oder ausreichend lizenziertes Bild ergänzen.',
		) ),
	),

	'furesart-acht-seasonal-almanac' => array(
		'title'       => __( 'FuresArt · ACHT winter and summer almanac', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-services' ),
		'description' => __( 'Native winter/summer activity selector with editable stories, accessible pressed buttons and optional photo.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/seasonal-explorer', array(
			'heading'    => 'Ein Berg. Viele Wege.',
			'tone'       => 'wine',
			'eyebrow'    => 'DIE NATUR GIBT DEN TAKT VOR',
			'intro'      => 'Vom ersten Schwung auf dem Gletscher bis zum letzten Blick in einen klaren Sternenhimmel.',
			'winterLabel' => 'WINTER',
			'summerLabel' => 'SOMMER',
			'winterItems' => array(
				array( 'title' => 'Gletscherski', 'description' => 'Pistenvergnügen in der Region Mölltaler Gletscher, auf Höhen bis über 3.000 Meter.' ),
				array( 'title' => 'Schneeschuh-Spuren', 'description' => 'Geführte Touren nur bei sicheren Bedingungen und freigegebenen Routen.' ),
				array( 'title' => 'Sternenruhe', 'description' => 'Klare Nächte, warme Decken und ein weiter Sternenhimmel.' ),
			),
			'summerItems' => array(
				array( 'title' => 'Gipfelwanderungen', 'description' => 'Markierte Wege und Bergpanorama, sofern Saison und Wetter es erlauben.' ),
				array( 'title' => 'Natur entdecken', 'description' => 'Geführte Erlebnisse im Nationalpark-Umfeld, mit Rücksicht auf sensible Lebensräume.' ),
				array( 'title' => 'Wilde Wasser', 'description' => 'Tagesausflüge Richtung Raggaschlucht und Mölltal.' ),
			),
			'disclaimer' => 'ACHT. 2800 ist eine fiktive Designstudie. Unternehmungen im Hochgebirge hängen von Wetter, Lawinenlage und gesicherten Wegen ab. Bilder sind illustrative Beispiele.',
		) ),
	),
	'furesart-acht-wildkueche-menu' => array(
		'title'       => __( 'FuresArt · ACHT Wildküche editorial menu', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-about' ),
		'description' => __( 'Editable split-stage Alpine kitchen story with five native menu rows and a replaceable Media Library photo slot. Example prices only.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/editorial-split', array( 'align' => 'full', 'ratio' => '49-51', 'collapseAt' => '860', 'minHeight' => 780, 'style' => array( 'color' => array( 'background' => 'var(--wp--preset--color--tfv-surface-alt)' ) ), 'anchor' => 'kueche' ),
			M::group(
				M::paragraph( 'FOTOPLATZHALTER / Eigenes oder lizenziertes Küchenfoto als Bild-Block einsetzen.', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::paragraph( 'SYMBOLBILD · SAISONALE KÜCHE' )
			) . "\n\n" .
			M::group(
				M::paragraph( 'DIE WILDE TAFEL / UNSERE BERGKÜCHE', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Wald. Feuer. Teller.', 2, 'is-style-tfv-display', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '65px', 'lineHeight' => '1.05' ) ) . "\n\n" .
				M::paragraph( 'Am Abend rücken alle näher zusammen. Wild aus verantwortungsvoller Herkunft, Kärntner Klassiker, alpine Kräuter und Pilze aus kontrollierter, sicherer Quelle.', '', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '18px', 'lineHeight' => '1.65' ) ) . "\n\n" .
				M::columns(
					array(
						array( 'width' => '80%', 'content' => M::heading( 'Hirschragout aus dem Kupfertopf', 3, '', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '17px' ) ) . "\n\n" . M::paragraph( 'Preiselbeeren · Serviettenknödel' ) ),
						array( 'width' => '20%', 'content' => M::paragraph( '€ 29', '', 'right', array( 'fontFamily' => 'tfv-font-barlow-condensed', 'fontWeight' => '700', 'fontSize' => '19px' ) ) ),
					),
					array( 'align' => '', 'valign' => 'center' )
				) . "\n\n" .
				M::columns(
					array(
						array( 'width' => '80%', 'content' => M::heading( 'Rosa Gamsrücken', 3, '', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '17px' ) ) . "\n\n" . M::paragraph( 'Wurzelgemüse · Wacholderjus' ) ),
						array( 'width' => '20%', 'content' => M::paragraph( '€ 39', '', 'right', array( 'fontFamily' => 'tfv-font-barlow-condensed', 'fontWeight' => '700', 'fontSize' => '19px' ) ) ),
					),
					array( 'align' => '', 'valign' => 'center' )
				) . "\n\n" .
				M::columns(
					array(
						array( 'width' => '80%', 'content' => M::heading( 'Kärntner Kasnudeln', 3, '', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '17px' ) ) . "\n\n" . M::paragraph( 'Braune Butter · Minze · Schnittlauch' ) ),
						array( 'width' => '20%', 'content' => M::paragraph( '€ 22', '', 'right', array( 'fontFamily' => 'tfv-font-barlow-condensed', 'fontWeight' => '700', 'fontSize' => '19px' ) ) ),
					),
					array( 'align' => '', 'valign' => 'center' )
				) . "\n\n" .
				M::columns(
					array(
						array( 'width' => '80%', 'content' => M::heading( 'Waldschwammerl-Risotto', 3, '', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '17px' ) ) . "\n\n" . M::paragraph( 'Pilze aus geprüfter Herkunft · Bergkäse' ) ),
						array( 'width' => '20%', 'content' => M::paragraph( '€ 25', '', 'right', array( 'fontFamily' => 'tfv-font-barlow-condensed', 'fontWeight' => '700', 'fontSize' => '19px' ) ) ),
					),
					array( 'align' => '', 'valign' => 'center' )
				) . "\n\n" .
				M::columns(
					array(
						array( 'width' => '80%', 'content' => M::heading( 'Kärntner Reindling', 3, '', '', array( 'fontFamily' => 'tfv-font-playfair-display', 'fontSize' => '17px' ) ) . "\n\n" . M::paragraph( 'Zimt · Rosinen · warme Vanillesauce' ) ),
						array( 'width' => '20%', 'content' => M::paragraph( '€ 12', '', 'right', array( 'fontFamily' => 'tfv-font-barlow-condensed', 'fontWeight' => '700', 'fontSize' => '19px' ) ) ),
					),
					array( 'align' => '', 'valign' => 'center' )
				) . "\n\n" .
				M::paragraph( 'Speisen, Verfügbarkeit und Preise sind beispielhaft. Kein reales Restaurant.' )
			)
		),
	),

	'furesart-acht-stay-preview' => array(
		'title'       => __( 'FuresArt · ACHT 2800 sample mountain stay', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-rooms', 'tfv-pricing' ),
		'description' => __( 'Editable example rate comparison for fictional eight-room mountain guesthouse. No live availability or booking.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/stay-estimator', array(
			'anchor'       => 'acht-stay-preview',
			'heading'      => 'Stell dir deinen Aufenthalt zusammen.',
			'intro'        => 'Eine unverbindliche Beispielsumme. Keine Reservierung, keine Zahlung.',
			'roomOptions'  => array(
				array( 'name' => 'Lärchenkammer', 'price' => 189, 'maxGuests' => 2, 'note' => '3 Zimmer · Beispiel' ),
				array( 'name' => 'Schneefenster', 'price' => 249, 'maxGuests' => 2, 'note' => '3 Zimmer · Beispiel' ),
				array( 'name' => 'Gipfelstube', 'price' => 329, 'maxGuests' => 4, 'note' => '2 Zimmer · Beispiel' ),
			),
			'extraOptions' => array(
				array( 'name' => 'Bergfrühstück', 'price' => 22 ),
				array( 'name' => 'Abendliche Wildküche', 'price' => 45 ),
			),
			'maxNights'    => 21,
			'disclaimer'   => 'Fiktive Designstudie. Acht Zimmer insgesamt: 3 Lärchenkammer, 3 Schneefenster, 2 Gipfelstube. Preise nur Beispiele, keine Zimmerverfügbarkeit, kein echter Buchungsvorgang, keine Zahlung und keine personenbezogene Datenübertragung. Saisonwahl ändert keine Preise.',
		) ),
	),

	'furesart-golge-room-stories' => array(
		'title'       => __( 'FuresArt · Three alternating room stories', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-rooms', 'tfv-editorial' ),
		'description' => __( 'Three reorderable native Room Story blocks with photos, narrative, room facts and optional linked example-price estimator.', 'tfv-dynamic-studio' ),
		'content'     => M::group(
			M::block( 'tfv/room-story', array(
				'eyebrow'         => '05 ZIMMER · INNENHOF',
				'name'            => 'Avlu',
				'description'     => 'Ein Rückzugsort direkt am stillen Hof. Morgens fällt das Licht ganz langsam hinein.',
				'imageIndex'      => '01 / 03',
				'facts'           => array(
					array( 'label' => 'Größe', 'value' => '28 m²' ),
					array( 'label' => 'Blick', 'value' => 'Innenhof' ),
					array( 'label' => 'Bett', 'value' => 'Kingsize · 2 Gäste' ),
				),
				'priceLabel'      => 'ab / Nacht · Beispiel',
				'priceValue'      => '€190',
				'estimatorAnchor' => 'golge-price-preview',
				'imageAlt'        => 'Atmosphärisches Beispielbild für ein Zimmer mit Innenhofblick',
				'disclaimer'      => 'Fiktive Zimmerbeschreibung und Preis. Foto vor Veröffentlichung ersetzen.',
			) ) . "\n\n" .
			M::block( 'tfv/room-story', array(
				'eyebrow'         => '04 ZIMMER · DÜNENBLICK',
				'name'            => 'Sahara',
				'description'     => 'Mehr Weite, tiefer Schatten. Die Farben des Tages wandern über die Wände.',
				'imageIndex'      => '02 / 03',
				'reverse'         => true,
				'facts'           => array(
					array( 'label' => 'Größe', 'value' => '38 m²' ),
					array( 'label' => 'Blick', 'value' => 'Dünen' ),
					array( 'label' => 'Bett', 'value' => 'Kingsize + Daybed · 3 Gäste' ),
				),
				'priceLabel'      => 'ab / Nacht · Beispiel',
				'priceValue'      => '€250',
				'estimatorAnchor' => 'golge-price-preview',
				'imageAlt'        => 'Atmosphärisches Beispielbild für ein Zimmer mit Dünenblick',
				'disclaimer'      => 'Fiktive Zimmerbeschreibung und Preis. Foto vor Veröffentlichung ersetzen.',
			) ) . "\n\n" .
			M::block( 'tfv/room-story', array(
				'eyebrow'         => '03 SUITEN · PRIVATTERRASSE',
				'name'            => 'Horizon',
				'description'     => 'Ein eigener Außenraum für die kühlste Stunde des Tages. Und für die dunkelste Nacht.',
				'imageIndex'      => '03 / 03',
				'facts'           => array(
					array( 'label' => 'Größe', 'value' => '52 m²' ),
					array( 'label' => 'Blick', 'value' => 'Dünen & Himmel' ),
					array( 'label' => 'Bett', 'value' => 'King + Schlafsofa · 4 Gäste' ),
				),
				'priceLabel'      => 'ab / Nacht · Beispiel',
				'priceValue'      => '€340',
				'estimatorAnchor' => 'golge-price-preview',
				'imageAlt'        => 'Atmosphärisches Beispielbild für eine Suite mit Terrasse',
				'disclaimer'      => 'Fiktive Zimmerbeschreibung und Preis. Foto vor Veröffentlichung ersetzen.',
			) ),
			array( 'class' => 'tfv-room-story-list', 'align' => 'wide' )
		),
	),

	'furesart-golge-room-editorial' => array(
		'title'       => __( 'FuresArt · Alternating room editorial', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-rooms', 'tfv-editorial' ),
		'description' => __( 'An edit-friendly room or product story, repeat and reverse to alternate the editorial rhythm.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/editorial-split', array( 'ratio' => '55-45', 'minHeight' => 560 ),
			M::group( M::image( TFV_STUDIO_URL . 'assets/demo/sonnenuntergang.jpg', 'Austauschbares Beispielmotiv für ein Zimmer' ) ) . "\n\n" .
			M::group(
				M::paragraph( '01 / EIN RAUM FÜR SICH', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Ruhe. Wärme. Weite.', 2, 'is-style-tfv-display' ) . "\n\n" .
				M::paragraph( 'Ein Raum, in dem nicht viel geschehen muss.' ) . "\n\n" .
				M::paragraph( 'Größe, Ausstattung und Preis hier durch tatsächliche Angaben ersetzen.' )
			)
		),
	),
	'furesart-golge-dining' => array(
		'title'       => __( 'FuresArt · Dining image and menu chapter', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-about' ),
		'description' => __( 'A large image and simple editable menu narrative for restaurants, wineries and boutique hospitality.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/editorial-split', array( 'ratio' => '55-45', 'minHeight' => 560 ),
			M::group( M::image( TFV_STUDIO_URL . 'assets/demo/sonnenuntergang.jpg', 'Austauschbares Bild für eine Speise- oder Tischszene' ) ) . "\n\n" .
			M::group(
				M::paragraph( '04 / AM TISCH', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Der Abend darf bleiben.', 2 ) . "\n\n" .
				M::paragraph( 'Ein guter Tisch braucht keine Eile.' ) . "\n\n" .
				M::paragraph( 'Menü und Preise werden als normale Gutenberg-Absätze gepflegt. Beispielwerte hier ersetzen.' )
			)
		),
	),
	'furesart-golge-night' => array(
		'title'       => __( 'FuresArt · Desert night cinematic bookend', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial', 'tfv-hero' ),
		'description' => __( 'A quiet cinematic closing scene with independently editable imagery, story, action and overlay.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/cinema-scene', array(
			'eyebrow' => '05 / DIE STILLE DER NACHT',
			'heading' => 'Manche Nächte',
			'highlight' => 'vergisst man nicht.',
			'body' => 'Draußen wird es still. Und drinnen beginnt das Ankommen.',
			'imageAlt' => '',
			'overlayColor' => '#111a28',
			'overlayOpacity' => 88,
			'minHeight' => 760,
			'imageDrift' => false,
		) ),
	),

	'furesart-golge-threshold' => array(
		'title'       => __( 'FuresArt · Architectural threshold arrival', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-hero', 'tfv-editorial' ),
		'description' => __( 'An immersive photograph with two separate editable corner zones. Add your own media and optional native form to the right dock.', 'tfv-dynamic-studio' ),
		'content'     => M::block(
			'tfv/threshold-stage',
			array(
				'overlayStyle' => 'balanced',
				'overlayOpacity' => 65,
				'minHeight' => 760,
			),
			M::group(
				M::paragraph( '01 / EIN ORT ZUM ANKOMMEN', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Die Stille hat hier Raum.', 2, 'is-style-tfv-display' ) . "\n\n" .
				M::paragraph( 'Hinter den Mauern beginnt ein anderer Rhythmus. Hier darf der Tag leiser werden.' )
			) . "\n\n" .
			M::group(
				M::paragraph( 'UNVERBINDLICHER EINBLICK', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Ihre Zeit beginnt hier.', 3 ) . "\n\n" .
				M::paragraph( 'Ersetzen Sie diesen Bereich durch eigene Gutenberg-Blöcke oder ein echtes Anfrageformular. Dieses Muster enthält keine Buchung oder Verfügbarkeitsprüfung.' )
			)
		),
	),

	'furesart-cinema-story' => array(
		'title'       => __( 'FuresArt · Cinematic chapter scene', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial' ),
		'description' => __( 'Cinematic image, expressive two-tone typographic headline, giant watermark and optional action, all editable.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/cinema-scene', array(
			'eyebrow' => '02 / DER AUFBRUCH',
			'heading' => 'Manchmal braucht Freiheit',
			'highlight' => 'nur einen Zündschlüssel.',
			'body' => 'Das vertraute Geräusch beim Start. Die ersten Meter. Und plötzlich ist der Alltag nur noch eine Erinnerung im Rückspiegel.',
			'watermark' => 'LOSFAHREN',
			'imageUrl' => TFV_STUDIO_URL . 'assets/demo/oldtimer-cabrio.jpg',
			'imageAlt' => 'Klassischer Wagen während einer Ausfahrt',
			'overlayColor' => '#061e31',
			'overlayOpacity' => 85,
			'minHeight' => 720,
			'imageDrift' => true,
			'buttonText' => 'Unsere Geschichte',
			'buttonUrl' => '#geschichte',
		) ),
	),

	'furesart-feeling-explorer' => array(
		'title'       => __( 'FuresArt · Feeling Explorer (four emotions)', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-editorial' ),
		'description' => __( 'Three-panel emotional selector: every story and photo is editable and reorderable in Gutenberg.', 'tfv-dynamic-studio' ),
		'content'     => M::block(
			'tfv/feeling-explorer',
			array( 'minHeight' => 560, 'navLabel' => 'Welcher Moment begeistert Sie?' ),
			implode( "\n\n", array(
				M::block( 'tfv/feeling-item', array(
					'label' => 'Der Puls',
					'eyebrow' => 'DIE FAHRFREUDE',
					'title' => 'Dieses Kribbeln vor der nächsten Kurve.',
					'text' => 'Die Hände am Lenkrad. Der Motor antwortet. Und das Lächeln kommt ganz von allein.',
					'imageUrl' => TFV_STUDIO_URL . 'assets/demo/oldtimer-cabrio.jpg',
					'imageAlt' => 'Klassischer Wagen auf einer Ausfahrt',
				) ),
				M::block( 'tfv/feeling-item', array(
					'label' => 'Die Freiheit',
					'eyebrow' => 'DIE WEITE',
					'title' => 'Plötzlich ist der Horizont wieder offen.',
					'text' => 'Links die Berge, rechts das Meer. Das Verdeck offen, die Gedanken frei.',
					'imageUrl' => TFV_STUDIO_URL . 'assets/demo/adria-kuestenstrasse.jpg',
					'imageAlt' => 'Panoramastraße an der Adriaküste',
				) ),
				M::block( 'tfv/feeling-item', array(
					'label' => 'Die Ruhe',
					'eyebrow' => 'DAS ANKOMMEN',
					'title' => 'Ein Halt, für den es keinen Grund braucht.',
					'text' => 'Ein Espresso im Schatten. Noch ein bisschen bleiben. Der nächste Gang kann warten.',
					'imageUrl' => TFV_STUDIO_URL . 'assets/demo/sonnenuntergang.jpg',
					'imageAlt' => 'Warmes Licht am Meer während einer Reise',
				) ),
				M::block( 'tfv/feeling-item', array(
					'label' => 'Das Wir',
					'eyebrow' => 'DIE BEGEGNUNG',
					'title' => 'Aus Mitfahrenden werden Weggefährten.',
					'text' => 'Man spricht zuerst über die Autos. Bald über die Dinge, die wirklich zählen.',
					'imageUrl' => TFV_STUDIO_URL . 'assets/demo/altstadt-hafen.jpg',
					'imageAlt' => 'Historischer Hafen und Altstadt',
				) ),
			) )
		),
	),

	'furesart-kinetic-roadster' => array(
		'title'       => __( 'FuresArt · Kinetic roadster ticker', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-motion', 'tfv-cta' ),
		'description' => __( 'Moving typographic band; text, speed, direction, color, size and motion preferences are editable.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/kinetic-marquee', array(
			'text' => 'Fahrfreude · Freiheit · Entdecken',
			'direction' => 'left',
			'duration' => 32,
			'separator' => 'dot',
		) ),
	),
	'furesart-filmic-hero' => array(
		'title'       => __( 'FuresArt · Filmic grand touring hero', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-hero' ),
		'description' => __( 'Layered cinematic image hero paired with kinetic typography; edit through Gutenberg, not source CSS.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/hero', array(
			'eyebrow' => 'OLDTIMER · FAHRKULTUR · FREIHEIT',
			'heading' => 'Die Straße ruft.',
			'text' => 'Nicht nur ankommen. Unterwegs sein, die Landschaft spüren und Geschichten sammeln.',
			'mediaType' => 'image',
			'imageUrl' => TFV_STUDIO_URL . 'assets/demo/altstadt-hafen.jpg',
			'imageAlt' => 'Hafenlandschaft und Altstadt',
			'overlayStyle' => 'gradient-left',
			'overlayOpacity' => 58,
			'kenBurns' => true,
			'buttons' => array( array( 'text' => 'Entdecken', 'url' => '#entdecken', 'variant' => 'primary' ) ),
		) ) . "\n\n" . M::block( 'tfv/kinetic-marquee', array( 'text' => 'Erleben · Entdecken · Unterwegs sein' ) ),
	),
	'furesart-editorial-split' => array(
		'title'       => __( 'FuresArt · Art-gallery editorial split', 'tfv-dynamic-studio' ),
		'categories'  => array( 'tfv-about' ),
		'description' => __( 'Asymmetric split stage inspired by Blau Stein. Both layers are editable native blocks.', 'tfv-dynamic-studio' ),
		'content'     => M::block( 'tfv/editorial-split', array( 'ratio' => '55-45', 'minHeight' => 580 ),
			M::group(
				M::paragraph( 'ATELIER / EDITION 01', 'is-style-tfv-eyebrow' ) . "\n\n" .
				M::heading( 'Mineralien als <em>Kunst.</em>', 2, 'is-style-tfv-display' ) . "\n\n" .
				M::paragraph( 'Jedes Stück erzählt seine eigene Geschichte. Entdecken Sie Objekte, die zum Verweilen einladen.' )
			) . "\n\n" .
			M::group( M::image( TFV_STUDIO_URL . 'assets/demo/altstadt-hafen.jpg', 'Historische Stadt und Hafen, Motiv austauschbar' ) )
		),
	),
);

// phpcs:enable WordPress.Arrays.MultipleStatementAlignment,WordPress.Arrays.ArrayDeclarationSpacing,PEAR.Functions.FunctionCallSignature
