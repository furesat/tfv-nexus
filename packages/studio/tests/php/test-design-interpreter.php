<?php
// phpcs:disable -- Integration tests running inside disposable WordPress.
use TFV\Studio\Abilities;
use TFV\Studio\Design_Interpreter;

( static function () {
	T::admin();

	$features = Design_Interpreter::catalog();
	T::ok( isset( $features['interaction.carousel'], $features['visual.3d-scene'] ), 'design feature catalog is explicit' );

	$input = array(
		'scope' => 'core',
		'requirements' => array(
			array( 'id' => 'columns', 'feature' => 'layout.columns' ),
			array( 'id' => 'grid', 'feature' => 'layout.grid' ),
			array( 'id' => '3d', 'feature' => 'visual.3d-scene' ),
		),
	);
	$report = Design_Interpreter::analyze( $input );
	T::ok( is_array( $report ), 'interpreter produces a report' );
	if ( ! is_array( $report ) ) {
		return;
	}
	T::same( '1.0.0', $report['schema_version'], 'interpreter schema is versioned' );
	T::same( Design_Interpreter::MAX_REQUIREMENTS >= 3, true, 'multiple features allowed' );
	T::same( get_current_blog_id(), $report['site_id'], 'report records the current site' );
	T::same( 'native', $report['requirements'][0]['status'], 'core/columns is native when installed' );
	T::same( 'core/columns', $report['requirements'][0]['evidence']['block'], 'native decision cites real registered block' );
	T::same( 'adaptive_candidate', $report['requirements'][1]['status'], 'core columns can only approximate a grid' );
	T::same( 'requires_custom_component', $report['requirements'][2]['status'], 'unknown 3D rendering capability is not invented' );
	T::same( 'not_verified', $report['requirements'][0]['editability'], 'metadata never claims customer editability' );
	T::same( false, $report['verification']['visual_comparison'], 'no visual pixel comparison is claimed' );
	T::same( false, $report['verification']['customer_edit_test'], 'no Gutenberg interaction test is claimed' );
	T::same( array( 'native' => 1, 'adaptive_candidate' => 1, 'requires_custom_component' => 1 ), $report['summary'], 'gap totals are deterministic' );

	T::code( 'tfv_invalid_design_requirements', Design_Interpreter::analyze( array( 'requirements' => array() ) ), 'empty requirements rejected' );
	T::code( 'tfv_invalid_design_requirements', Design_Interpreter::analyze( array( 'requirements' => array_fill( 0, Design_Interpreter::MAX_REQUIREMENTS + 1, array( 'feature' => 'hero.image' ) ) ) ), 'oversized plan rejected' );
	T::code( 'tfv_unknown_design_feature', Design_Interpreter::analyze( array( 'requirements' => array( array( 'feature' => 'js.eval' ) ) ) ), 'unknown feature not silently accepted' );
	T::code( 'tfv_invalid_design_requirement', Design_Interpreter::analyze( array( 'requirements' => array( array( 'id' => 'x' ) ) ) ), 'missing feature rejected' );
	T::code( 'tfv_invalid_design_requirement_id', Design_Interpreter::analyze( array( 'requirements' => array( array( 'id' => '../x', 'feature' => 'hero.image' ) ) ) ), 'invalid ID rejected' );
	T::code( 'tfv_invalid_design_requirement_id', Design_Interpreter::analyze( array( 'requirements' => array( array( 'id' => 'duplicate', 'feature' => 'layout.grid' ), array( 'id' => 'duplicate', 'feature' => 'layout.grid' ) ) ) ), 'duplicate IDs rejected' );
	T::code( 'tfv_invalid_design_value', Design_Interpreter::analyze( array( 'requirements' => array( array( 'feature' => 'hero.image', 'value' => 'random' ) ) ) ), 'unrecognized non-motion preset rejected' );
	T::code( 'tfv_unknown_motion_preset', Design_Interpreter::analyze( array( 'requirements' => array( array( 'feature' => 'motion.entrance', 'value' => 'not-an-effect' ) ) ) ), 'unsupported motion preset rejected' );

	$studio = Design_Interpreter::analyze( array( 'scope' => 'tfv', 'requirements' => array( array( 'feature' => 'interaction.carousel' ) ) ) );
	T::ok( is_array( $studio ), 'TFV-only inventory can be evaluated independently' );
	$has_gallery = \WP_Block_Type_Registry::get_instance()->is_registered( 'tfv/gallery' );
	T::same( $has_gallery ? 'native' : 'requires_custom_component', $studio['requirements'][0]['status'], 'carousel decision follows real gallery registration' );

	T::ok( isset( Abilities::definitions()['analyze-design-needs'] ), 'design interpreter is registered as an ability' );
	T::same( true, Abilities::definitions()['analyze-design-needs']['readonly'], 'design interpreter cannot write' );
	$via_ability = Abilities::run( 'analyze-design-needs', $input );
	T::same( $report['summary'], $via_ability['summary'], 'MCP ability returns same deterministic result' );
	T::user( 'subscriber' );
	T::same( false, Abilities::can( 'analyze-design-needs', $input ), 'subscriber denied by WordPress capability check' );
	T::admin();
} )();
