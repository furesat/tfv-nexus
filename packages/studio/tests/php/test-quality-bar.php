<?php
// phpcs:disable -- Quality bar: everything the plugin ships must pass the editability audit (see AGENTS.md).
use TFV\Studio\Editability;
use TFV\Studio\Patterns;

$media_before = (array) get_option( 'tfv_studio_asset_media', array() );
$failures     = array();
$pages        = array();
foreach ( Patterns::library() as $slug => $pattern ) {
	$id      = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'quality ' . $slug, 'post_content' => $pattern['content'] ) ) );
	$pages[] = $id;
	$report  = Editability::audit( array( 'post_id' => $id ) );
	foreach ( $report['findings'] as $finding ) {
		if ( 'content' === $finding['area'] ) {
			$failures[] = $slug . ': ' . $finding['severity'] . ' ' . $finding['issue'];
		}
	}
}
T::same( array(), $failures, 'Every library pattern scores 100 for content once saved (blocks, media IDs, alt text)' );

// Saving moved the bundled images into the media library, once per file, with their alt text.
$map = (array) get_option( 'tfv_studio_asset_media', array() );
T::ok( count( $map ) > 0, 'Bundled images are in the media library after saving patterns' );
$hero  = parse_blocks( get_post_field( 'post_content', $pages[0] ) );
$plain = wp_json_encode( $hero );
T::lacks( 'assets\/demo', $plain, 'Saved pattern no longer points at plugin files' );
$again = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'quality again', 'post_content' => Patterns::library()['hero-cinematic']['content'] ) ) );
T::same( count( $map ), count( (array) get_option( 'tfv_studio_asset_media', array() ) ), 'Saving the same images again reuses the attachments' );
$pages[] = $again;
$alts    = array_filter( array_map( static function ( $id ) { return get_post_meta( (int) $id, '_wp_attachment_image_alt', true ); }, $map ) );
T::ok( count( $alts ) > 0, 'Imported images keep their alt text' );

$report = Editability::audit( array( 'limit' => 1 ) );
T::same( 100, $report['target'], 'Audit reports the target score 100' );
T::ok( ! empty( $report['next_step'] ), 'Audit tells the agent the next step' );

foreach ( $pages as $id ) {
	wp_delete_post( $id, true );
}
foreach ( array_diff_key( (array) get_option( 'tfv_studio_asset_media', array() ), $media_before ) as $id ) {
	wp_delete_attachment( (int) $id, true );
}
update_option( 'tfv_studio_asset_media', $media_before, false );
