<?php
/**
 * Read-only inventory of the design capabilities actually registered on a site.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Design capability registry, consumed by the future adaptive design planner.
 *
 * This reports declared block metadata, not a claim that an editor interaction,
 * frontend animation or customer edit has been tested.
 */
final class Design_Capabilities {

	const SCHEMA_VERSION = '1.0.0';

	/**
	 * Block supports relevant to visual composition.
	 */
	const VISUAL_SUPPORTS = array(
		'align',
		'alignWide',
		'anchor',
		'background',
		'border',
		'color',
		'dimensions',
		'filter',
		'layout',
		'position',
		'shadow',
		'spacing',
		'typography',
		'interactivity',
		'multiple',
		'reusable',
	);

	/**
	 * Inspect registered core and/or TFV blocks, never plugin source files.
	 *
	 * @param array $input Optional scope (tfv|core|all) and block name.
	 * @return array|\WP_Error Versioned, machine-readable read-only snapshot.
	 */
	public static function inspect( $input = array() ) {
		$scope = isset( $input['scope'] ) ? (string) $input['scope'] : 'tfv';
		$block = isset( $input['block'] ) ? (string) $input['block'] : '';
		if ( ! in_array( $scope, array( 'tfv', 'core', 'all' ), true ) ) {
			return new \WP_Error( 'tfv_invalid_capability_scope', __( 'Invalid design capability scope.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}

		$registered = \WP_Block_Type_Registry::get_instance()->get_all_registered();
		ksort( $registered );
		$blocks = array();
		$count  = array(
			'tfv'  => 0,
			'core' => 0,
		);
		foreach ( $registered as $name => $type ) {
			$origin = 0 === strpos( $name, 'tfv/' ) ? 'tfv' : ( 0 === strpos( $name, 'core/' ) ? 'core' : '' );
			if ( ! $origin || ( 'all' !== $scope && $scope !== $origin ) || ( '' !== $block && $block !== $name ) ) {
				continue;
			}
			$attributes = array();
			foreach ( (array) $type->attributes as $key => $definition ) {
				// These are editor bookkeeping, not design controls.
				if ( in_array( $key, array( 'lock', 'metadata' ), true ) ) {
					continue;
				}
				$definition         = is_array( $definition ) ? $definition : array();
				$attributes[ $key ] = array_intersect_key( $definition, array_flip( array( 'type', 'enum' ) ) );
			}
			ksort( $attributes );
			$supports = array_intersect_key( (array) $type->supports, array_flip( self::VISUAL_SUPPORTS ) );
			ksort( $supports );
			$blocks[ $name ] = array(
				'name'                 => $name,
				'title'                => (string) $type->title,
				'origin'               => $origin,
				'attributes'           => $attributes,
				'visual_supports'      => $supports,
				'parent'               => (array) $type->parent,
				'allowed_inner_blocks' => isset( $type->allowed_blocks ) ? (array) $type->allowed_blocks : array(),
				'dynamic_rendering'    => is_callable( $type->render_callback ),
				'editability_evidence' => 'declared_metadata_only',
			);
			++$count[ $origin ];
		}
		if ( '' !== $block && ! isset( $blocks[ $block ] ) ) {
			return new \WP_Error( 'tfv_unknown_capability_block', __( 'The block is not registered in the selected scope.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}

		return array(
			'schema_version'              => self::SCHEMA_VERSION,
			'studio_version'              => TFV_STUDIO_VERSION,
			'site_id'                     => (int) get_current_blog_id(),
			'scope'                       => $scope,
			'block_count'                 => count( $blocks ),
			'origin_counts'               => $count,
			'blocks'                      => $blocks,
			'design_requirement_features' => array_keys( Design_Interpreter::catalog() ),
			'tfv_extensions'              => array(
				'design_tokens'      => Design_System::REQUIRED_TOKENS,
				'responsive_devices' => Responsive::DEVICES,
				'entrance_effects'   => Animations::ENTRANCES,
				'hover_effects'      => Animations::HOVERS,
				'scroll_effects'     => Animations::SCROLL_EFFECTS,
				'loop_effects'       => Animations::LOOPS,
				'ticker_directions'  => array( 'left', 'right' ),
				'text_effects'       => Animations::TEXTS,
				'counter'            => true,
				'magnetic'           => '0-100',
				'press_effects'      => Animations::PRESSES,
				'overlay'            => array( 'center', 'drawer' ),
				'group_effects'      => array( 'flip', 'stack', 'hscroll', 'imageTrail', 'footerReveal', 'collapse', 'countdown' ),
				'block_effects'      => array( 'drag', 'cursorLabel', 'videoScrub' ),
				'animations_enabled' => (bool) Settings::get( 'animations_enabled' ),
			),
			'verification'                => array(
				'level'           => 'metadata_only',
				'editor_tested'   => false,
				'frontend_tested' => false,
				'note'            => 'Registered metadata is not proof of visual editability, rendered fidelity or safe saving. Test in a disposable draft before claiming support.',
			),
		);
	}
}
