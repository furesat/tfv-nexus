<?php
// phpcs:disable -- WordPress integration tests, executed by tests/php/run.php.
use TFV\Studio\Abilities;
use TFV\Studio\Design_Capabilities;

( static function () {
	T::admin();

	$report = Design_Capabilities::inspect( array( 'scope' => 'core', 'block' => 'core/group' ) );
	T::ok( is_array( $report ), 'core/group capability metadata is available' );
	if ( ! is_array( $report ) ) {
		return;
	}
	T::same( '1.0.0', $report['schema_version'], 'capability schema has a version' );
	T::same( get_current_blog_id(), $report['site_id'], 'capability snapshot is site-scoped' );
	T::same( 1, $report['block_count'], 'exact block query returns one block' );
	T::same( 'core', $report['blocks']['core/group']['origin'], 'block origin is reported' );
	T::ok( isset( $report['blocks']['core/group']['visual_supports'] ), 'visual supports are included' );
	T::same( 'declared_metadata_only', $report['blocks']['core/group']['editability_evidence'], 'metadata is not presented as proof of editability' );
	T::same( false, $report['verification']['editor_tested'], 'editor test is explicitly not claimed' );
	T::same( false, $report['verification']['frontend_tested'], 'frontend test is explicitly not claimed' );
	T::ok( in_array( 'interaction.carousel', $report['design_requirement_features'], true ), 'AI can discover supported requirement names before planning' );
	T::ok( in_array( 'desktop', $report['tfv_extensions']['responsive_devices'], true ), 'existing responsive devices are reused' );
	T::ok( in_array( 'fade', $report['tfv_extensions']['entrance_effects'], true ), 'existing animation registry is reused' );

	$tfv = Design_Capabilities::inspect( array( 'scope' => 'tfv' ) );
	T::ok( is_array( $tfv ), 'TFV capability inventory is available even without compiled blocks' );
	T::same( 0, $tfv['origin_counts']['core'], 'TFV-only inventory excludes core blocks' );
	T::code( 'tfv_unknown_capability_block', Design_Capabilities::inspect( array( 'scope' => 'tfv', 'block' => 'core/group' ) ), 'scope mismatch cannot silently return fake support' );
	T::code( 'tfv_invalid_capability_scope', Design_Capabilities::inspect( array( 'scope' => 'foreign' ) ), 'unknown scope is rejected' );

	T::ok( isset( Abilities::definitions()['get-design-capabilities'] ), 'read-only design capability ability is exposed' );
	T::same( true, Abilities::definitions()['get-design-capabilities']['readonly'], 'ability is declared read-only' );
	$via_ability = Abilities::run( 'get-design-capabilities', array( 'scope' => 'core', 'block' => 'core/group' ) );
	T::same( 1, $via_ability['block_count'], 'ability uses the same capability inventory' );
	T::user( 'subscriber' );
	T::same( false, Abilities::can( 'get-design-capabilities' ), 'subscriber cannot read the inventory through MCP' );
	T::admin();
} )();
