<?php
/**
 * Depth Scene is a real editable dynamic block, not a custom-HTML shortcut.
 *
 * @package TFV\Studio
 */

// phpcs:disable -- Integration tests run on disposable WordPress instances.

use TFV\Studio\Design_Contract;
use TFV\Studio\Design_Interpreter;
use TFV\Studio\Editability;

( static function () {
	$registry = \WP_Block_Type_Registry::get_instance();
	T::ok( $registry->is_registered( 'tfv/depth-scene' ), 'Depth Scene block is registered from compiled block metadata' );
	if ( ! $registry->is_registered( 'tfv/depth-scene' ) ) {
		return;
	}
	$type = $registry->get_registered( 'tfv/depth-scene' );
	foreach ( array( 'headline', 'poster', 'poster_alt', 'tilt', 'motion_enabled' ) as $field ) {
		T::ok( isset( $type->attributes[ $field ] ), $field . ' has a Gutenberg block attribute' );
	}
	T::same( false, $type->supports['html'], 'Custom HTML editing is explicitly disabled' );
	T::ok( is_callable( $type->render_callback ), 'Dynamic frontend renderer is registered' );

	$attrs = array(
		'headline'       => 'Explore & discover',
		'poster'         => 0,
		'poster_alt'     => '',
		'tilt'           => 25,
		'motion_enabled' => false,
	);
	$markup = '<!-- wp:tfv/depth-scene ' . wp_json_encode( $attrs ) . ' /-->';
	$parsed = parse_blocks( $markup );
	T::same( 'tfv/depth-scene', $parsed[0]['blockName'], 'native block comments round-trip through parse_blocks' );
	T::same( 25, $parsed[0]['attrs']['tilt'], 'numeric block settings round-trip' );
	T::same( $attrs, $parsed[0]['attrs'], 'editable values survive parse_blocks without hidden CSS/HTML' );
	$rendered = do_blocks( $markup );
	T::contains( 'tfv-depth-scene', $rendered, 'frontend server renders the component' );
	T::contains( 'Explore &amp; discover', $rendered, 'headline is HTML-escaped' );
	T::lacks( 'is-motion-enabled', $rendered, 'motion is opt-in' );
	T::same( array(), Editability::content_findings( $markup ), 'empty media state stays clean in editability audit' );

	$malicious = $attrs;
	$malicious['headline'] = '<script>alert(1)</script><b>Safety & clarity</b>';
	$malicious['tilt'] = 99999;
	$malicious['motion_enabled'] = true;
	$malicious['poster'] = -10;
	$html = do_blocks( '<!-- wp:tfv/depth-scene ' . wp_json_encode( $malicious ) . ' /-->' );
	T::lacks( '<script', $html, 'script tags are stripped from the heading' );
	T::lacks( '<b>', $html, 'arbitrary heading markup cannot affect render output' );
	T::contains( 'Safety &amp; clarity', $html, 'safe heading text is preserved and escaped' );
	T::contains( '--tfv-depth-tilt:10deg', $html, 'tilt is clamped to ten degrees' );
	T::contains( 'is-motion-enabled', $html, 'the motion opt-in survives serialization' );
	T::lacks( '<img', $html, 'invalid media IDs do not render remote or malformed images' );

	// An actual media attachment must render from its ID, never from a
	// user-provided URL or raw image HTML.
	$fixture = TFV_STUDIO_DIR . 'assets/demo/inselbucht.jpg';
	T::ok( is_readable( $fixture ), 'image fixture is available for real Media Library test' );
	if ( is_readable( $fixture ) ) {
		$upload = wp_upload_bits( 'tfv-depth-test.jpg', null, file_get_contents( $fixture ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Disposable test fixture.
		T::ok( empty( $upload['error'] ), 'image uploads into disposable WordPress media' );
		if ( empty( $upload['error'] ) ) {
			$attachment = wp_insert_attachment(
				array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'TFV depth test image', 'post_status' => 'inherit' ),
				$upload['file']
			);
			if ( ! is_wp_error( $attachment ) && $attachment ) {
				$with_image = $attrs;
				$with_image['poster'] = (int) $attachment;
				$with_image['poster_alt'] = 'Alpine landscape';
				$image_html = do_blocks( '<!-- wp:tfv/depth-scene ' . wp_json_encode( $with_image ) . ' /-->' );
				T::contains( '<img', $image_html, 'attachment ID produces a genuine image' );
				T::contains( 'alt="Alpine landscape"', $image_html, 'user-editable ALT is used in frontend image' );
				T::same( array(), Editability::content_findings( '<!-- wp:tfv/depth-scene ' . wp_json_encode( $with_image ) . ' /-->' ), 'real ID plus ALT passes content editability audit' );
				wp_delete_attachment( $attachment, true );
			} else {
				T::ok( false, 'fixture created an attachment in WordPress' );
			}
		}
	}

	$missing_alt = $attrs;
	$missing_alt['poster'] = 42;
	T::ok( in_array( 'missing_alt', wp_list_pluck( Editability::content_findings( '<!-- wp:tfv/depth-scene ' . wp_json_encode( $missing_alt ) . ' /-->' ), 'code' ), true ), 'quality engine finds missing editable poster alt text' );
	$missing_alt['poster_alt'] = 'A scenic view';
	T::ok( ! in_array( 'missing_alt', wp_list_pluck( Editability::content_findings( '<!-- wp:tfv/depth-scene ' . wp_json_encode( $missing_alt ) . ' /-->' ), 'code' ), true ), 'quality engine accepts a described poster' );

	$gap = Design_Interpreter::analyze( array( 'scope' => 'tfv', 'requirements' => array(
		array( 'feature' => 'visual.depth-scene' ),
		array( 'feature' => 'visual.3d-scene' ),
	) ) );
	T::same( 'native', $gap['requirements'][0]['status'], 'new real 2.5D block is discoverable in design planner' );
	T::same( 'tfv/depth-scene', $gap['requirements'][0]['evidence']['block'], 'depth-scene plan identifies its registered block' );
	T::same( 'requires_custom_component', $gap['requirements'][1]['status'], 'CSS-based 2.5D effect never claims to be a true 3D scene' );

	$contract = array(
		'id'      => 'depth-scene',
		'title'   => 'Depth Scene',
		'feature' => 'visual.depth-scene',
		'fields'  => array(
			array( 'key' => 'headline', 'label' => 'Headline', 'type' => 'text' ),
			array( 'key' => 'poster', 'label' => 'Image', 'type' => 'image' ),
			array( 'key' => 'poster_alt', 'label' => 'Alternative text', 'type' => 'text' ),
			array( 'key' => 'tilt', 'label' => 'Tilt', 'type' => 'range', 'min' => 0, 'max' => 100, 'default' => 20 ),
			array( 'key' => 'motion_enabled', 'label' => 'Enable motion', 'type' => 'toggle', 'default' => false ),
		),
	);
	$plan = Design_Contract::validate_and_plan( $contract );
	T::same( true, $plan['valid'], 'existing block matches the saved editable field contract' );
	T::same( 'reuse_existing', $plan['plan_type'], 'component builder reuses the registered block' );
	T::same( false, $plan['editability_verified'], 'contract metadata does not claim an untested UI' );
} )();
