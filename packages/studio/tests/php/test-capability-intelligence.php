<?php
// phpcs:disable -- Integration assertions use shared T runner.

use TFV\Studio\Abilities;
use TFV\Studio\Capability_Intelligence;

$defs = Abilities::definitions();
T::ok( isset( $defs['discover-capabilities'] ), 'Project capability discovery is registered' );
T::ok( ! empty( $defs['discover-capabilities']['readonly'] ), 'Discovery is read-only' );
T::same( 'edit_pages', $defs['discover-capabilities']['capability'], 'Discovery requires page editing permission' );

$result = Abilities::run( 'discover-capabilities', array( 'query' => 'Feeling Explorer cinematic storytelling', 'limit' => 12 ) );
T::ok( ! is_wp_error( $result ), 'Discover CCT interaction by visitor task' );
if ( ! is_wp_error( $result ) ) {
	T::same( 'tfv.capability-intelligence.v1', $result['schema'], 'Versioned discovery response' );
	T::same( get_current_blog_id(), $result['site_id'], 'Discovery identifies the selected site' );
	T::same( 'NOT_RUN', $result['visual_status'], 'Registration is not visual evidence' );
	T::same( 'NOT_GRANTED', $result['publish_authority'], 'Read does not grant publishing' );
	$found = array_column( $result['candidates']['elements'], null, 'id' );
	T::ok( isset( $found['tfv.feeling-explorer.v1'] ), 'CCT Feeling Explorer is discoverable' );
	if ( isset( $found['tfv.feeling-explorer.v1'] ) ) {
		T::same( 'REGISTERED_QA_REQUIRED', $found['tfv.feeling-explorer.v1']['status'], 'Runtime registration does not assert QA' );
		T::same( 'tfv/feeling-explorer', $found['tfv.feeling-explorer.v1']['block'], 'Native block is identified' );
		T::same( 'cct-erinnerung', $found['tfv.feeling-explorer.v1']['source_site'], 'Source provenance preserved' );
	}
	T::same( $result, Abilities::run( 'discover-capabilities', array( 'query' => 'Feeling Explorer cinematic storytelling', 'limit' => 12 ) ), 'Ranking is deterministic' );
}

$gap = Capability_Intelligence::discover( array( 'query' => 'mil24 vehicle picker', 'limit' => 12 ) );
$gap_ids = array_column( $gap['candidates']['gaps'], null, 'id' );
T::ok( isset( $gap_ids['tfv.mil24.vehicle-picker.v1'] ), 'Source-only vehicle interaction remains discoverable as a gap' );
if ( isset( $gap_ids['tfv.mil24.vehicle-picker.v1'] ) ) {
	T::same( 'SOURCE_ONLY', $gap_ids['tfv.mil24.vehicle-picker.v1']['status'], 'Unimplemented interaction is not claimed usable' );
}
T::ok( ! in_array( 'tfv.mil24.vehicle-picker.v1', array_column( $gap['candidates']['elements'], 'id' ), true ), 'Source-only entries cannot appear as usable element candidates' );

$patterns_result = Capability_Intelligence::discover( array( 'query' => 'hero cinematic', 'limit' => 12 ) );
$pattern_ids = array_column( $patterns_result['candidates']['patterns'], null, 'id' );
T::ok( isset( $pattern_ids['pattern:tfv/hero-cinematic'] ), 'Reusable TFV patterns outside FuresArt are discoverable' );
if ( isset( $pattern_ids['pattern:tfv/hero-cinematic'] ) ) {
	T::ok( in_array( 'tfv/hero', $pattern_ids['pattern:tfv/hero-cinematic']['blocks'], true ), 'Pattern declares actual parsed block dependencies' );
	T::ok( empty( $pattern_ids['pattern:tfv/hero-cinematic']['missing_blocks'] ), 'Registered pattern dependencies are available' );
	T::ok( ! isset( $pattern_ids['pattern:tfv/hero-cinematic']['content'] ), 'Discovery never returns raw pattern content' );
}

$gallery_result = Capability_Intelligence::discover( array( 'query' => 'gallery lightbox', 'limit' => 12 ) );
T::ok( in_array( 'native:tfv/gallery', array_column( $gallery_result['candidates']['native'], 'id' ), true ), 'Actual native block registry participates in discovery' );
if ( \TFV\Studio\Modules::active( 'atelier' ) ) {
	$gallery_adapter = array_column( $gallery_result['candidates']['adapters'], null, 'id' );
	T::ok( isset( $gallery_adapter['adapter:gallery.v1'] ), 'Reviewed available gallery adapter is discoverable' );
}

$bounded = Capability_Intelligence::discover( array( 'query' => 'story gallery photo', 'limit' => 1 ) );
foreach ( $bounded['candidates'] as $group ) {
	T::ok( count( $group ) <= 1, 'Result groups honor their requested limit' );
}

$empty = Capability_Intelligence::discover( array( 'query' => 'zzqnonexistentcapabilityzzq' ) );
T::same( 'NO_MATCHES', $empty['status'], 'Unknown intent does not invent a fallback recommendation' );
T::error( Capability_Intelligence::discover( array( 'query' => '' ) ), 'Empty intent is rejected' );
T::error( Capability_Intelligence::discover( array( 'query' => str_repeat( 'a', 601 ) ) ), 'Oversized query is rejected' );
T::error( Capability_Intelligence::discover( array( 'query' => 'gallery', 'limit' => 13 ) ), 'Oversized limit is rejected' );

T::user( 'subscriber' );
T::code( 'tfv_capability_forbidden', Capability_Intelligence::discover( array( 'query' => 'gallery' ) ), 'Direct discovery checks authorization' );
T::admin();
