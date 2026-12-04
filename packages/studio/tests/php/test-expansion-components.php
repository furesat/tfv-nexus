<?php
/** Native capability expansion regression, disposable WordPress only. */
// phpcs:disable -- Test tooling.
use TFV\Studio\Atelier_Components;
use TFV\Studio\Creative_Compiler;
use TFV\Studio\Expansion_Components;
use TFV\Studio\Modules;

$old = get_option( Modules::OPTION, null );
$switches = Modules::switches();
$switches['atelier'] = true;
update_option( Modules::OPTION, $switches );
try {
	$catalog = array_column( Atelier_Components::discover()['components'], null, 'id' );
	foreach ( array( 'collection-explorer.v1', 'seasonal-explorer.v1', 'stay-estimator.v1' ) as $id ) {
		T::same( 'RUNTIME_REGISTERED_UNVERIFIED', $catalog[$id]['status'], 'Runtime registration for ' . $id );
		T::same( 'NOT_RUN', $catalog[$id]['functional_status'], 'No fabricated functional evidence' );
		T::ok( ! empty( $catalog[$id]['contract'] ) && ! empty( $catalog[$id]['source_ids'] ), 'Explicit contract and provenance' );
	}
	$collection = array(
		'id' => 'collection-explorer.v1',
		'content' => array(
			'heading' => 'Klangarchiv', 'intro' => 'Eine kuratierte Sammlung.',
			'searchLabel' => 'Suche', 'searchPlaceholder' => 'Titel suchen', 'categoryLabel' => 'Genre',
			'allLabel' => 'Alle Genres', 'detailLabel' => 'Details', 'emptyLabel' => 'Keine Einträge',
			'resultsLabel' => 'Treffer', 'disclaimer' => 'Beispielsammlung, kein Verkauf.',
			'items' => array(
				array( 'name' => 'Blue Notes', 'category' => 'Jazz', 'description' => 'Eine fiktive Aufnahme.', 'priceLabel' => '', 'credit' => '', 'imageId' => 0, 'imageAlt' => '' ),
				array( 'name' => 'Golden Sound', 'category' => 'Soul', 'description' => 'Eine weitere fiktive Aufnahme.', 'priceLabel' => '', 'credit' => '', 'imageId' => 0, 'imageAlt' => '' ),
			),
		),
		'presentation' => array(),
	);
	$seasonal = array(
		'id' => 'seasonal-explorer.v1',
		'content' => array(
			'eyebrow' => 'Zwei Jahreszeiten', 'heading' => 'Der Klang der Berge', 'intro' => 'Entdecken Sie beide Sammlungen.',
			'winterLabel' => 'Winter', 'summerLabel' => 'Sommer',
			'winterItems' => array( array( 'title' => 'Winterkonzert', 'description' => 'Eine ruhige Klangreise.' ) ),
			'summerItems' => array( array( 'title' => 'Sommerkonzert', 'description' => 'Eine offene Klangreise.' ) ),
			'imageId' => 0, 'imageAlt' => '', 'imageCaption' => '', 'disclaimer' => 'Fiktives Programm.',
		),
		'presentation' => array( 'defaultSeason' => 'summer', 'tone' => 'night' ),
	);
	$estimator = array(
		'id' => 'stay-estimator.v1',
		'content' => array(
			'heading' => 'Preisvorschau', 'intro' => 'Fiktive Zimmerpreise pro Nacht.',
			'roomOptions' => array( array( 'name' => 'Studio', 'price' => 125.5, 'maxGuests' => 2, 'note' => 'Beispiel' ) ),
			'extraOptions' => array( array( 'name' => 'Frühstück', 'price' => 12 ) ),
			'currency' => 'EUR', 'locale' => 'de-AT', 'maxNights' => 21,
			'arrivalLabel' => 'Anreise', 'departureLabel' => 'Abreise', 'guestsLabel' => 'Gäste',
			'roomLabel' => 'Zimmer', 'extrasLabel' => 'Extras pro Person und Nacht',
			'totalLabel' => 'Beispielpreis', 'nightsLabel' => 'Nächte', 'calculateLabel' => 'Berechnen',
			'invalidLabel' => 'Ungültiges Datum', 'capacityLabel' => 'Keine passende Kategorie',
			'disclaimer' => Expansion_Components::NOTICES['de'],
		),
		'presentation' => array(),
	);
	$document = array(
		'schema' => Creative_Compiler::SCHEMA,
		'layout' => array(
			'id' => 'experience', 'kind' => 'group',
			'children' => array(
				array( 'id' => 'archive', 'kind' => 'slot', 'content_id' => 'catalogue' ),
				array( 'id' => 'calendar', 'kind' => 'slot', 'content_id' => 'seasons' ),
				array( 'id' => 'estimate', 'kind' => 'slot', 'content_id' => 'cost' ),
			),
		),
		'content' => array(
			array( 'id' => 'catalogue', 'component' => $collection ),
			array( 'id' => 'seasons', 'component' => $seasonal ),
			array( 'id' => 'cost', 'component' => $estimator ),
		),
		'unresolved_features' => array(),
	);
	$result = Creative_Compiler::compile( $document );
	T::ok( is_array( $result ) && $result['ready_for_guarded_draft_preview'], 'All three capabilities compile in one layout' );
	if ( is_array( $result ) && $result['ready_for_guarded_draft_preview'] ) {
		T::same( array( 'collection-explorer.v1', 'seasonal-explorer.v1', 'stay-estimator.v1' ), array_column( $result['content_map'], 'component' ), 'All three identities retained' );
		$tree = parse_blocks( $result['markup'] );
		$catalogue = $tree[0]['innerBlocks'][0]['innerBlocks'][0];
		$calendar = $tree[0]['innerBlocks'][1]['innerBlocks'][0];
		$cost = $tree[0]['innerBlocks'][2]['innerBlocks'][0];
		T::same( 'tfv/collection-explorer', $catalogue['blockName'], 'Native collection block' );
		T::same( $collection['content']['items'], $catalogue['attrs']['items'], 'Editable catalog items retained exactly' );
		T::same( $seasonal['content']['summerItems'], $calendar['attrs']['summerItems'], 'Editable seasonal items retained exactly' );
		T::same( $estimator['content']['roomOptions'], $cost['attrs']['roomOptions'], 'Explicit room prices retained' );
		$html = do_blocks( $result['markup'] );
		T::contains( 'Blue Notes', $html, 'Native collection renders' );
		T::contains( 'Winterkonzert', $html, 'Winter content rendered without JavaScript' );
		T::contains( 'Sommerkonzert', $html, 'Summer content rendered without JavaScript' );
		T::contains( '125.5 EUR', $html, 'Explicit example rate rendered' );
		T::contains( Expansion_Components::NOTICES['de'], $html, 'Nonbooking disclosure visible' );
		T::same( 'NOT_RUN', $result['editor_status'], 'No editor evidence claimed' );
		T::same( 'NOT_GRANTED', $result['publish_authority'], 'Read-only preview' );
	}
	$bad = $collection;
	$bad['content']['items'][0]['imageUrl'] = 'https://example.test/remote.jpg';
	T::error( Atelier_Components::compile( $bad ), 'Reject external image URLs' );
	$bad = $collection;
	$bad['content']['items'][0]['description'] = '<script>alert(1)</script>';
	T::error( Atelier_Components::compile( $bad ), 'Reject unsafe description' );
	$bad = $seasonal;
	$bad['content']['summerLabel'] = 'Winter';
	T::error( Atelier_Components::compile( $bad ), 'Reject ambiguous season labels' );
	$bad = $seasonal;
	$bad['content']['summerItems'] = array();
	T::error( Atelier_Components::compile( $bad ), 'No silent missing season content' );
	$bad = $estimator;
	$bad['content']['roomOptions'][0]['price'] = -1;
	T::error( Atelier_Components::compile( $bad ), 'No silently clamped rate' );
	$bad = $estimator;
	$bad['content']['roomOptions'][0]['price'] = 1.234;
	T::error( Atelier_Components::compile( $bad ), 'No silently rounded rate' );
	$bad = $estimator;
	$bad['content']['roomOptions'][0]['maxGuests'] = 13;
	T::error( Atelier_Components::compile( $bad ), 'No silently clamped capacity' );
	$bad = $estimator;
	$bad['content']['disclaimer'] = 'Book now';
	T::error( Atelier_Components::compile( $bad ), 'Required demo disclosure cannot be removed at compilation' );
	$bad = $estimator;
	$bad['presentation']['roomOptions'] = array();
	T::error( Atelier_Components::compile( $bad ), 'Presentation cannot replace room content' );
} finally {
	if ( null === $old ) {
		delete_option( Modules::OPTION );
	} else {
		update_option( Modules::OPTION, $old );
	}
}
