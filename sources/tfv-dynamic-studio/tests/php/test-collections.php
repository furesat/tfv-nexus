<?php
// phpcs:disable
use TFV\Studio\Collections as C;
use TFV\Studio\Settings;

T::same( '', C::sanitize_number( 'abc' ), 'non-numeric price becomes empty' );
T::same( '', C::sanitize_number( '-5' ), 'negative price becomes empty' );
T::same( '120', C::sanitize_number( '120' ), 'integer price is kept' );
T::same( '99.5', C::sanitize_number( '99,50' ), 'comma decimals are understood' );
T::same( '', C::format_price( 'kostenlos' ), 'invalid price formats to nothing' );
T::contains( '€', C::format_price( '1490' ), 'price contains the currency symbol' );
T::same( array( 'a', 'b' ), C::sanitize_list( array( ' a ', '', array( 'x' ), '<b>b</b>' ) ), 'feature list is cleaned' );
T::same( array(), C::sanitize_itinerary( 'x' ), 'invalid itinerary becomes empty' );

T::ok( post_type_exists( 'tfv_tour' ), 'tour collection is registered' );
T::ok( C::is_collection( 'tfv_tour' ), 'tour collection is enabled' );
T::ok( ! C::is_collection( 'post' ), 'regular posts are not a collection' );
T::same( array(), C::query( 'post' ), 'querying a non-collection returns nothing' );
T::same( array(), C::query( 'tfv_does_not_exist' ), 'querying an unknown collection returns nothing' );

// New entries appear in connected listings automatically; changes propagate.
$id = wp_insert_post( array( 'post_type' => 'tfv_tour', 'post_status' => 'publish', 'post_title' => 'Probetour <script>alert(1)</script>', 'post_excerpt' => 'Kurztext', 'menu_order' => -5 ) );
update_post_meta( $id, 'tfv_price', '1490' );
update_post_meta( $id, 'tfv_price_prefix', 'ab' );
update_post_meta( $id, 'tfv_duration', '7 Tage' );
update_post_meta( $id, 'tfv_features', array( 'Eins', 'Zwei' ) );

$block = '<!-- wp:tfv/cards {"source":"collection","collection":"tfv_tour","count":24} /-->';
$html  = do_blocks( $block );
T::contains( 'Probetour', $html, 'new entry appears in the connected listing' );
T::lacks( '<script>alert(1)</script>', $html, 'entry titles are escaped' );
T::contains( number_format_i18n( 1490 ), $html, 'price is formatted' );
T::contains( '7 Tage', $html, 'facts are shown' );

update_post_meta( $id, 'tfv_price', '1590' );
T::contains( number_format_i18n( 1590 ), do_blocks( $block ), 'price change is reflected immediately' );

update_post_meta( $id, 'tfv_price', 'ungültig' );
T::same( '', get_post_meta( $id, 'tfv_price', true ), 'invalid price is rejected on save' );
T::lacks( 'tfv-card__price', C::item_data( $id )['price'] . do_blocks( '<!-- wp:tfv/cards {"source":"collection","collection":"tfv_tour","count":1,"orderBy":"menu_order"} /-->' ), 'entry without valid price shows no price' );

// Missing image: placeholder, no broken <img>.
$single = do_blocks( '<!-- wp:tfv/cards {"source":"collection","collection":"tfv_tour","count":1} /-->' );
T::contains( 'tfv-card__placeholder', $single, 'entry without image shows a placeholder' );

// Drafts and deleted entries never leak.
wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
wp_set_current_user( 0 );
T::same( null, C::item_data( $id ), 'draft entries are hidden from visitors' );
T::lacks( 'Probetour', do_blocks( $block ), 'draft entries are not listed' );
T::admin();
wp_delete_post( $id, true );
T::same( null, C::item_data( $id ), 'deleted entries resolve to null' );
T::same( '', trim( do_blocks( '<!-- wp:tfv/item-details {"postId":' . $id . '} /-->' ) ), 'details block of a deleted entry renders nothing' );

// Empty collection: visitors see nothing or the configured text.
$settings = Settings::all();
if ( ! in_array( 'tfv_service', $settings['collections'], true ) ) {
	$settings['collections'][] = 'tfv_service';
	update_option( Settings::OPTION, $settings );
	C::register();
}
wp_set_current_user( 0 );
T::same( '', trim( do_blocks( '<!-- wp:tfv/cards {"source":"collection","collection":"tfv_service"} /-->' ) ), 'empty collection renders nothing for visitors' );
T::contains( 'Bald mehr', do_blocks( '<!-- wp:tfv/cards {"source":"collection","collection":"tfv_service","emptyText":"Bald mehr"} /-->' ), 'empty collection shows the configured text' );
T::same( '', trim( do_blocks( '<!-- wp:tfv/cards {"source":"collection","collection":"../../etc/passwd"} /-->' ) ), 'bogus collection names render nothing for visitors' );
T::admin();
T::contains( 'tfv-editor-notice', do_blocks( '<!-- wp:tfv/cards {"source":"collection","collection":"tfv_service"} /-->' ), 'editors get a hint for an empty collection' );

// Meta auth: subscribers cannot write fields.
$id = wp_insert_post( array( 'post_type' => 'tfv_tour', 'post_status' => 'publish', 'post_title' => 'Auth' ) );
T::user( 'subscriber' );
T::ok( ! current_user_can( 'edit_post_meta', $id, 'tfv_price' ), 'subscribers may not edit collection fields' );
T::admin();
T::ok( current_user_can( 'edit_post_meta', $id, 'tfv_price' ), 'editors of the entry may edit its fields' );

// Block bindings.
update_post_meta( $id, 'tfv_price', '250' );
update_post_meta( $id, 'tfv_price_suffix', 'pro Person' );
$bound = do_blocks( '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"tfv/field","args":{"key":"price","id":' . $id . '}}}}} --><p>Fallback</p><!-- /wp:paragraph -->' );
T::contains( '250', $bound, 'block binding outputs the formatted price' );
T::contains( 'pro Person', $bound, 'block binding includes the price suffix' );
wp_delete_post( $id, true );
