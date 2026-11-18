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
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/threshold-stage' ), 'Threshold Stage is registered as a native Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/story-triptych' ), 'Three-plane Story Triptych registered as native Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/stay-estimator' ), 'Demo stay estimator is registered as native Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/collection-explorer' ), 'Native Collection Explorer Gutenberg block registered' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/demo-basket' ), 'Editable local demonstration basket registered as native Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/room-story' ), 'Editorial Room Story is native Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/seasonal-explorer' ), 'Alpine Seasonal Explorer registers as native Gutenberg block' );
T::ok( \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/editorial-poster-stage' ), 'Two-plane Editorial Poster Stage registers as native block' );
$patterns = Patterns::library();
foreach ( array( 'furesart-kinetic-roadster', 'furesart-filmic-hero', 'furesart-editorial-split', 'furesart-feeling-explorer', 'furesart-cinema-story' ) as $slug ) {
	T::ok( isset( $patterns[ $slug ] ), 'Native pattern exists: ' . $slug );
	T::ok( ! has_block( 'core/html', $patterns[ $slug ]['content'] ), 'Pattern avoids Custom HTML: ' . $slug );
}
T::ok( isset( $patterns['furesart-golge-threshold'] ), 'GÖLGE architectural threshold pattern is registered' );
T::ok( ! has_block( 'core/html', $patterns['furesart-golge-threshold']['content'] ), 'Threshold composition is native Gutenberg only' );
$tfv_threshold_tree = parse_blocks( $patterns['furesart-golge-threshold']['content'] );
T::same( 'tfv/threshold-stage', $tfv_threshold_tree[0]['blockName'], 'Threshold Stage serializes as a registered native parent' );
T::same( 2, count( $tfv_threshold_tree[0]['innerBlocks'] ), 'Story and dock are independently editable core groups' );
T::same( 'core/group', $tfv_threshold_tree[0]['innerBlocks'][1]['blockName'], 'Second corner is a native Gutenberg group' );
$tfv_threshold_html = do_blocks( $patterns['furesart-golge-threshold']['content'] );
T::contains( 'tfv-threshold-stage__regions', $tfv_threshold_html, 'Frontend keeps the two editable corner regions' );
T::contains( 'Ihre Zeit beginnt hier', $tfv_threshold_html, 'Frontend renders native editable dock copy' );
$tfv_threshold_element = Design_Elements::discover( array( 'id' => 'tfv.golge.threshold-arrival.v1' ) );
T::same( 'tfv/threshold-stage', $tfv_threshold_element['element']['block'], 'Semantic catalog maps G01 to new Gutenberg block' );
T::same( '3e8799a6c9e0bb0d04abc16a283d929d57acc1f8', $tfv_threshold_element['source_ref'], 'Audited GÖLGE mapping reports its own source commit' );

foreach ( array( 'furesart-golge-courtyard', 'furesart-golge-doorway', 'furesart-golge-room-editorial', 'furesart-golge-dining', 'furesart-golge-night' ) as $tfv_golge_slug ) {
	T::ok( isset( $patterns[ $tfv_golge_slug ] ), 'GÖLGE editorial Gutenberg pattern exists: ' . $tfv_golge_slug );
	T::ok( ! has_block( 'core/html', $patterns[ $tfv_golge_slug ]['content'] ), 'GÖLGE pattern contains no Custom HTML: ' . $tfv_golge_slug );
}
$tfv_triptych_tree = parse_blocks( $patterns['furesart-golge-courtyard']['content'] );
T::same( 'tfv/story-triptych', $tfv_triptych_tree[0]['blockName'], 'Three-plane courtyard has correct native parent' );
T::same( 3, count( $tfv_triptych_tree[0]['innerBlocks'] ), 'Courtyard has three independently editable group planes' );
$tfv_triptych_html = do_blocks( $patterns['furesart-golge-courtyard']['content'] );
T::contains( 'tfv-story-triptych__planes', $tfv_triptych_html, 'Triptych renders native three-plane grid' );
T::contains( 'Licht, Schatten', $tfv_triptych_html, 'Triptych narrative is rendered' );
$tfv_triptych_element = Design_Elements::discover( array( 'id' => 'tfv.golge.courtyard-triptych.v1' ) );
T::same( 'tfv/story-triptych', $tfv_triptych_element['element']['block'], 'AI maps G02 into the new reusable block' );

T::ok( isset( $patterns['furesart-golge-estimator'] ), 'Native illustrative GÖLGE estimator pattern exists' );
T::ok( has_block( 'tfv/stay-estimator', $patterns['furesart-golge-estimator']['content'] ), 'GÖLGE estimator pattern has native price preview' );
T::ok( ! has_block( 'core/html', $patterns['furesart-golge-estimator']['content'] ), 'GÖLGE estimator is not pasted HTML' );
$tfv_estimator_html = do_blocks( $patterns['furesart-golge-estimator']['content'] );
T::contains( 'data-tfv-stay-estimator', $tfv_estimator_html, 'Estimator exposes client behavior root' );
T::contains( 'data-tfv-room', $tfv_estimator_html, 'Estimator has native room options' );
T::contains( 'Keine Buchung', $tfv_estimator_html, 'Estimator clearly disclaims real reservations' );
$tfv_estimator_element = Design_Elements::discover( array( 'id' => 'tfv.golge.stay-estimator.v1' ) );
T::same( 'tfv/stay-estimator', $tfv_estimator_element['element']['block'], 'AI maps G07 to reusable native estimator' );

foreach ( array( 'furesart-blau-specimen-cabinet', 'furesart-kanat-care-collection' ) as $tfv_collection_slug ) {
	T::ok( isset( $patterns[ $tfv_collection_slug ] ), 'Native collection pattern exists: ' . $tfv_collection_slug );
	T::ok( ! has_block( 'core/html', $patterns[ $tfv_collection_slug ]['content'] ), 'Collection pattern uses no injected HTML: ' . $tfv_collection_slug );
}
$tfv_specimen_html = do_blocks( $patterns['furesart-blau-specimen-cabinet']['content'] );
T::contains( 'data-tfv-collection-explorer', $tfv_specimen_html, 'Filterable catalog has no-JS native content' );
T::contains( 'Bergkristall', $tfv_specimen_html, 'Specimen catalog renders editable records' );
T::contains( 'data-tfv-entry', $tfv_specimen_html, 'Specimen records exposed for progressive search' );
$tfv_collection_element = Design_Elements::discover( array( 'id' => 'tfv.blau-stein.specimen-cabinet.v1' ) );
T::same( 'tfv/collection-explorer', $tfv_collection_element['element']['block'], 'AI finds mapped native catalog block' );


foreach ( array( 'furesart-hatice-demo-menu', 'furesart-kirinti-demo-basket', 'furesart-kivrik-simit-demo', 'furesart-pof-pastry-demo' ) as $tfv_basket_slug ) {
	T::ok( isset( $patterns[ $tfv_basket_slug ] ), 'Demo basket pattern registered: ' . $tfv_basket_slug );
	T::ok( has_block( 'tfv/demo-basket', $patterns[ $tfv_basket_slug ]['content'] ), 'Pattern contains editable native basket: ' . $tfv_basket_slug );
	T::ok( ! has_block( 'core/html', $patterns[ $tfv_basket_slug ]['content'] ), 'Demo basket pattern has no injected HTML: ' . $tfv_basket_slug );
}
$tfv_basket_html = do_blocks( $patterns['furesart-hatice-demo-menu']['content'] );
T::contains( 'data-tfv-demo-basket', $tfv_basket_html, 'Basket server-renders local-only enhancement root' );
T::contains( 'data-tfv-add', $tfv_basket_html, 'Basket provides add-item controls' );
T::contains( '<dialog', $tfv_basket_html, 'Accessible native dialog markup rendered' );
T::contains( 'keine echte Bestellung', $tfv_basket_html, 'Visitor sees non-commerce disclaimer' );
$tfv_basket_element = Design_Elements::discover( array( 'id' => 'tfv.hatice-ninenin-mantilari.family-menu-selection.v1' ) );
T::same( 'tfv/demo-basket', $tfv_basket_element['element']['block'], 'AI maps family menu selection to demo basket' );

T::ok( isset( $patterns['furesart-golge-room-stories'] ), 'GÖLGE three-room native editorial pattern exists' );
T::ok( ! has_block( 'core/html', $patterns['furesart-golge-room-stories']['content'] ), 'Room stories contain only native Gutenberg blocks' );
$tfv_room_tree = parse_blocks( $patterns['furesart-golge-room-stories']['content'] );
T::same( 'core/group', $tfv_room_tree[0]['blockName'], 'Three room items are nested in a moveable Gutenberg group' );
T::same( 3, count( $tfv_room_tree[0]['innerBlocks'] ), 'All three source room stories are independently re-orderable blocks' );
T::same( 'tfv/room-story', $tfv_room_tree[0]['innerBlocks'][0]['blockName'], 'Native room block is child of group' );
T::same( 'tfv/room-story', $tfv_room_tree[0]['innerBlocks'][1]['blockName'], 'Second room is a native room block' );
T::same( true, $tfv_room_tree[0]['innerBlocks'][1]['attrs']['reverse'], 'Sahara preserves original right-side photo rhythm' );
T::same( 'Horizon', $tfv_room_tree[0]['innerBlocks'][2]['attrs']['name'], 'Third source room is Horizon' );
$tfv_room_html = do_blocks( $patterns['furesart-golge-room-stories']['content'] );
T::same( 3, substr_count( $tfv_room_html, 'data-tfv-room-story ' ), 'Frontend renders three semantic editable room stories' );
T::contains( 'tfv-room-story__media', $tfv_room_html, 'Room story preserves photo plane' );
T::contains( '<dl>', $tfv_room_html, 'Room story renders definition-list facts' );
T::contains( '€340', $tfv_room_html, 'Original Horizon sample price preserved' );
T::contains( 'href="#golge-price-preview"', $tfv_room_html, 'Room selection links to native demo estimator' );
$tfv_room_map = Design_Elements::discover( array( 'id' => 'tfv.golge.room-story-stack.v1' ) );
T::same( 'tfv/room-story', $tfv_room_map['element']['block'], 'AI source catalog points G04 to reusable native Room Story' );
$tfv_price_tree = parse_blocks( $patterns['furesart-golge-estimator']['content'] );
T::same( 'golge-price-preview', $tfv_price_tree[0]['attrs']['anchor'], 'Paired demo estimator has matching accessible hash target' );

T::ok( isset( $patterns['furesart-acht-seasonal-almanac'] ), 'ACHT seasonal stories registered as reusable Gutenberg pattern' );
T::ok( isset( $patterns['furesart-acht-stay-preview'] ), 'ACHT stay example registered as reusable Gutenberg pattern' );
T::ok( has_block( 'tfv/seasonal-explorer', $patterns['furesart-acht-seasonal-almanac']['content'] ), 'ACHT activities use native seasonal control' );
T::ok( ! has_block( 'core/html', $patterns['furesart-acht-seasonal-almanac']['content'] ), 'ACHT seasonal pattern avoids Custom HTML' );
$tfv_acht_seasons = do_blocks( $patterns['furesart-acht-seasonal-almanac']['content'] );
T::contains( 'data-tfv-seasonal-explorer', $tfv_acht_seasons, 'Alpine experiences render accessible two-season control root' );
T::contains( 'data-tfv-season-panel="winter"', $tfv_acht_seasons, 'Winter text is readable without JavaScript' );
T::contains( 'data-tfv-season-panel="summer"', $tfv_acht_seasons, 'Summer text is readable without JavaScript' );
T::contains( 'Gipfelwanderungen', $tfv_acht_seasons, 'Source-grounded summer content preserved' );
$tfv_acht_pricing_tree = parse_blocks( $patterns['furesart-acht-stay-preview']['content'] );
$tfv_acht_season_tree = parse_blocks( $patterns['furesart-acht-seasonal-almanac']['content'] );
T::same( 3, count( $tfv_acht_season_tree[0]['attrs']['winterItems'] ), 'ACHT winter source captures three editable activities' );
T::same( 3, count( $tfv_acht_season_tree[0]['attrs']['summerItems'] ), 'ACHT summer source captures three editable activities' );
T::same( 'wine', $tfv_acht_season_tree[0]['attrs']['tone'], 'ACHT retains the source oxblood editorial atmosphere' );
T::same( 'tfv/stay-estimator', $tfv_acht_pricing_tree[0]['blockName'], 'ACHT rate preview reuses native estimator' );
T::same( 21, $tfv_acht_pricing_tree[0]['attrs']['maxNights'], 'ACHT retains original max stay' );
T::same( 3, count( $tfv_acht_pricing_tree[0]['attrs']['roomOptions'] ), 'ACHT has exactly three sample room categories' );
T::same( 329, $tfv_acht_pricing_tree[0]['attrs']['roomOptions'][2]['price'], 'Peak suite sample rate matches original' );
$tfv_acht_element = Design_Elements::discover( array( 'id' => 'tfv.acht2800.seasonal-experience-switch.v1' ) );
T::same( 'tfv/seasonal-explorer', $tfv_acht_element['element']['block'], 'AI maps source winter/summer switch to native component' );

T::ok( isset( $patterns['furesart-acht-editorial-poster'] ), 'ACHT typographic entrance pattern is registered' );
T::ok( has_block( 'tfv/editorial-poster-stage', $patterns['furesart-acht-editorial-poster']['content'] ), 'ACHT poster pattern uses native Gutenberg editor controls' );
T::ok( ! has_block( 'core/html', $patterns['furesart-acht-editorial-poster']['content'] ), 'ACHT poster has no custom HTML' );
$tfv_acht_poster_tree = parse_blocks( $patterns['furesart-acht-editorial-poster']['content'] );
T::same( 'tfv/editorial-poster-stage', $tfv_acht_poster_tree[0]['blockName'], 'Native 2-plane editorial poster parent is serialized' );
T::same( '47-53', $tfv_acht_poster_tree[0]['attrs']['ratio'], 'Source 47/53 layout is an editor attribute' );
T::same( 2, count( $tfv_acht_poster_tree[0]['attrs']['facts'] ), 'Two independent poster facts preserve source metadata' );
T::same( '', $tfv_acht_poster_tree[0]['attrs']['imageUrl'], 'No unlicensed source photograph is imported' );
$tfv_acht_poster_html = do_blocks( $patterns['furesart-acht-editorial-poster']['content'] );
T::contains( 'tfv-editorial-poster-stage__stamp', $tfv_acht_poster_html, 'Photo art stamp stays independently configurable' );
T::contains( '<h1 class="tfv-editorial-poster-stage__heading">', $tfv_acht_poster_html, 'Poster emits accessible single main heading' );
T::contains( 'Mehr Berg.', $tfv_acht_poster_html, 'ACHT special typographic line is visible in native output' );
T::contains( 'href="#zimmer"', $tfv_acht_poster_html, 'Editable CTA keeps original room section target' );
T::contains( 'ROOMS ONLY', $tfv_acht_poster_html, 'Illustrative stamp text preserved' );
$tfv_poster_map = Design_Elements::discover( array( 'id' => 'tfv.acht2800.alpine-altitude-stage.v1' ) );
T::same( 'tfv/editorial-poster-stage', $tfv_poster_map['element']['block'], 'AI maps ACHT poster architecture to native reusable block' );

T::ok( isset( $patterns['furesart-acht-room-categories'] ), 'ACHT native three-card room pattern exists' );
T::ok( has_block( 'tfv/cards', $patterns['furesart-acht-room-categories']['content'] ), 'ACHT room grid reuses native TFV Cards' );
T::ok( ! has_block( 'core/html', $patterns['furesart-acht-room-categories']['content'] ), 'ACHT room cards avoid raw HTML' );
$tfv_acht_grid_tree = parse_blocks( $patterns['furesart-acht-room-categories']['content'] );
T::same( 'core/group', $tfv_acht_grid_tree[0]['blockName'], 'ACHT room grid in editable Gutenberg Group' );
T::same( 'zimmer', $tfv_acht_grid_tree[0]['attrs']['anchor'], 'ACHT poster #zimmer target is real group anchor' );
$tfv_acht_cards = $tfv_acht_grid_tree[0]['innerBlocks'][2];
T::same( 'tfv/cards', $tfv_acht_cards['blockName'], 'ACHT room grid uses existing cards parent' );
T::same( 3, count( $tfv_acht_cards['innerBlocks'] ), 'Three individual TFV card children match room categories' );
T::same( 'Gipfelstube', $tfv_acht_cards['innerBlocks'][2]['attrs']['title'], 'Third room name preserved' );
T::same( '329 €', $tfv_acht_cards['innerBlocks'][2]['attrs']['price'], 'Sample third room price correct' );
T::same( '', $tfv_acht_cards['innerBlocks'][0]['attrs']['imageUrl'], 'No unlicensed image URL copied into cards' );
T::same( '#acht-stay-preview', $tfv_acht_cards['innerBlocks'][0]['attrs']['buttonUrl'], 'Room card navigates to example estimator, not instant booking' );
T::contains( 'Lärchenkammer', do_blocks( $patterns['furesart-acht-room-categories']['content'] ), 'First native card renders to visitor' );
$tfv_acht_card_map = Design_Elements::discover( array( 'id' => 'tfv.acht2800.room-category-grid.v1' ) );
T::same( 'tfv/cards', $tfv_acht_card_map['element']['block'], 'AI discovers existing card block for source layout' );

T::same( 'Lärchenkammer', $tfv_acht_cards['innerBlocks'][0]['attrs']['estimatorRoomName'], 'First room maps to estimator by exact configurable name' );
T::same( 'Schneefenster', $tfv_acht_cards['innerBlocks'][1]['attrs']['estimatorRoomName'], 'Second room keeps distinct radio matching' );
T::same( 'Gipfelstube', $tfv_acht_cards['innerBlocks'][2]['attrs']['estimatorRoomName'], 'Third room is explicitly configurable' );
T::contains( 'data-tfv-estimator-room="Lärchenkammer"', do_blocks( $patterns['furesart-acht-room-categories']['content'] ), 'Native card wrapper advertises same-page preselection' );
T::contains( 'data-tfv-room-name="Schneefenster"', do_blocks( $patterns['furesart-acht-stay-preview']['content'] ), 'Estimator radio exposes escaped matching name' );
$tfv_card_selection_map = Design_Elements::discover( array( 'id' => 'tfv.acht2800.room-card-estimator-selection.v1' ) );
T::same( 'tfv/card', $tfv_card_selection_map['element']['block'], 'Native card-to-estimator capability is discoverable' );


$tfv_acht_draft_blocks = parse_blocks( $patterns['furesart-acht-room-categories']['content'] );
$tfv_acht_draft_blocks[0]['innerBlocks'][2]['innerBlocks'][0]['attrs']['title'] = 'Lärchenkammer Individual';
$tfv_acht_draft_id = wp_insert_post(
	wp_slash(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'TFV ACHT native Room Cards Gutenberg round-trip',
			'post_content' => serialize_blocks( $tfv_acht_draft_blocks ),
		)
	),
	true
);
T::ok( ! is_wp_error( $tfv_acht_draft_id ) && $tfv_acht_draft_id > 0, 'Native room card edits save to WordPress draft' );
if ( ! is_wp_error( $tfv_acht_draft_id ) && $tfv_acht_draft_id > 0 ) {
	$tfv_acht_saved_blocks = parse_blocks( get_post_field( 'post_content', $tfv_acht_draft_id ) );
	T::same( 'Lärchenkammer Individual', $tfv_acht_saved_blocks[0]['innerBlocks'][2]['innerBlocks'][0]['attrs']['title'], 'Card title survives WP native draft save/reload' );
	T::contains( 'Lärchenkammer Individual', do_blocks( get_post_field( 'post_content', $tfv_acht_draft_id ) ), 'Updated card headline appears on frontend' );
	wp_delete_post( $tfv_acht_draft_id, true );
}


// ACHT dining source translates into reusable editor-native split and five independently editable core rows.
T::ok( isset( $patterns['furesart-acht-wildkueche-menu'] ), 'ACHT Wildküche native menu composition registered' );
$tfv_acht_menu_content = $patterns['furesart-acht-wildkueche-menu']['content'];
T::ok( has_block( 'tfv/editorial-split', $tfv_acht_menu_content ), 'Dining reuses TFV native editable Editorial Split' );
T::ok( ! has_block( 'core/html', $tfv_acht_menu_content ), 'Dining has no embedded HTML block' );
T::same( 5, substr_count( $tfv_acht_menu_content, '<!-- wp:columns' ), 'All five example dish rows are native Gutenberg Columns' );
$tfv_acht_menu_tree = parse_blocks( $tfv_acht_menu_content );
T::same( 'tfv/editorial-split', $tfv_acht_menu_tree[0]['blockName'], 'Dining composition retains native split parent' );
T::same( 'kueche', $tfv_acht_menu_tree[0]['attrs']['anchor'], 'ACHT dining navigation retains real #kueche anchor' );
T::same( 2, count( array_filter( $tfv_acht_menu_tree[0]['innerBlocks'], function ( $node ) { return null !== $node['blockName']; } ) ), 'Photo slot and menu copy are separate editor regions' );
T::ok( false === strpos( $tfv_acht_menu_content, 'images.unsplash.com/' ), 'No external source photograph is hotlinked' );
$tfv_acht_menu_html = do_blocks( $tfv_acht_menu_content );
T::contains( 'Hirschragout aus dem Kupfertopf', $tfv_acht_menu_html, 'First source dish title survives native render' );
T::contains( '€ 12', $tfv_acht_menu_html, 'Fifth illustrative example price survives native render' );
T::contains( 'Kein reales Restaurant.', $tfv_acht_menu_html, 'Fictional source disclosure is visible' );
$tfv_acht_menu_map = Design_Elements::discover( array( 'id' => 'tfv.acht2800.wildkueche-menu.v1' ) );
T::same( 'tfv/editorial-split', $tfv_acht_menu_map['element']['block'], 'MCP discovery maps ACHT kitchen to reused split block' );
$tfv_acht_menu_edit = str_replace( 'Hirschragout aus dem Kupfertopf', 'Hirschragout nach Hausart', $tfv_acht_menu_content );
$tfv_acht_menu_draft = wp_insert_post(
	wp_slash(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'TFV ACHT native Wildküche Gutenberg round-trip',
			'post_content' => $tfv_acht_menu_edit,
		)
	),
	true
);
T::ok( ! is_wp_error( $tfv_acht_menu_draft ) && $tfv_acht_menu_draft > 0, 'Edited native dining menu can be saved as a WP draft' );
if ( ! is_wp_error( $tfv_acht_menu_draft ) && $tfv_acht_menu_draft > 0 ) {
	$tfv_acht_menu_saved = get_post_field( 'post_content', $tfv_acht_menu_draft );
	T::contains( 'Hirschragout nach Hausart', do_blocks( $tfv_acht_menu_saved ), 'User-edited dish survives WP draft persistence and rendering' );
	T::same( 'tfv/editorial-split', parse_blocks( $tfv_acht_menu_saved )[0]['blockName'], 'Native dining wrapper re-parses on save/reload' );
	wp_delete_post( $tfv_acht_menu_draft, true );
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


// Real WordPress save/reload of edited and reordered native child blocks.
$tfv_edited_feelings = parse_blocks( $patterns['furesart-feeling-explorer']['content'] );
$tfv_edited_feelings[0]['innerBlocks'][0]['attrs']['label'] = 'Der Aufbruch';
$tfv_edited_feelings[0]['innerBlocks'][0]['attrs']['text'] = 'Die neue Geschichte wird im Editor gepflegt.';
$tfv_last_feeling = array_pop( $tfv_edited_feelings[0]['innerBlocks'] );
array_unshift( $tfv_edited_feelings[0]['innerBlocks'], $tfv_last_feeling );
$tfv_fsave = wp_insert_post(
	wp_slash(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'TFV Feeling Explorer editability test',
			'post_content' => serialize_blocks( $tfv_edited_feelings ),
		)
	),
	true
);
T::ok( ! is_wp_error( $tfv_fsave ) && $tfv_fsave > 0, 'Editable Feeling Explorer saved as a WordPress draft' );
if ( ! is_wp_error( $tfv_fsave ) && $tfv_fsave > 0 ) {
	$tfv_freload = parse_blocks( get_post_field( 'post_content', $tfv_fsave ) );
	T::same( 'tfv/feeling-explorer', $tfv_freload[0]['blockName'], 'Feeling parent survives WordPress save/reload' );
	T::same( 'Das Wir', $tfv_freload[0]['innerBlocks'][0]['attrs']['label'], 'Reordered feeling items retain new order' );
	T::same( 'Der Aufbruch', $tfv_freload[0]['innerBlocks'][1]['attrs']['label'], 'Inline edited label remains editable on reload' );
	T::contains( 'Die neue Geschichte', $tfv_freload[0]['innerBlocks'][1]['attrs']['text'], 'Edited narrative survives persistence' );
	T::contains( 'Der Aufbruch', do_blocks( get_post_field( 'post_content', $tfv_fsave ) ), 'Edited feeling renders for visitors' );
	wp_delete_post( $tfv_fsave, true );
}

// Independent cinema attributes must also survive a real WordPress draft save.
$tfv_cinema_edit = parse_blocks( $patterns['furesart-cinema-story']['content'] );
$tfv_cinema_edit[0]['attrs']['heading'] = 'Die Straße erzählt';
$tfv_cinema_edit[0]['attrs']['watermark'] = 'FREIHEIT';
$tfv_cinema_save = wp_insert_post(
	wp_slash(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'TFV Cinema Scene editability test',
			'post_content' => serialize_blocks( $tfv_cinema_edit ),
		)
	),
	true
);
T::ok( ! is_wp_error( $tfv_cinema_save ) && $tfv_cinema_save > 0, 'Cinematic scene saves as an editable draft' );
if ( ! is_wp_error( $tfv_cinema_save ) && $tfv_cinema_save > 0 ) {
	$tfv_cinema_reload = parse_blocks( get_post_field( 'post_content', $tfv_cinema_save ) );
	T::same( 'Die Straße erzählt', $tfv_cinema_reload[0]['attrs']['heading'], 'Edited scene heading persists' );
	T::same( 'FREIHEIT', $tfv_cinema_reload[0]['attrs']['watermark'], 'Decorative layer remains independently editable' );
	T::contains( 'FREIHEIT', do_blocks( get_post_field( 'post_content', $tfv_cinema_save ) ), 'Edited decorative layer renders' );
	wp_delete_post( $tfv_cinema_save, true );
}
