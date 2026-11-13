<?php
/**
 * Deterministic, read-only matching of design needs to installed block metadata.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Turns an AI-authored feature list into an explicit capability gap report.
 *
 * It does not interpret image pixels, generate custom code, create blocks or
 * claim that a declared support has passed a real Gutenberg editor test.
 */
final class Design_Interpreter {

	const SCHEMA_VERSION   = '1.0.0';
	const MAX_REQUIREMENTS = 24;

	/**
	 * Small, audited feature vocabulary. Rules must be backed by actual
	 * registered block metadata; block names alone are not sufficient where
	 * attributes or supports are required.
	 *
	 * @return array Feature => native candidates and optional composition.
	 */
	public static function catalog() {
		return array(
			'hero.image'            => array(
				'native'  => array(
					array(
						'block' => 'tfv/hero',
						'attrs' => array( 'heading', 'imageId' ),
					),
					array(
						'block' => 'core/cover',
						'attrs' => array( 'url' ),
					),
				),
				'compose' => array( array( 'core/group', 'core/image', 'core/heading' ) ),
			),
			'layout.columns'        => array(
				'native' => array(
					array( 'block' => 'core/columns' ),
					array(
						'block' => 'tfv/cards',
						'attrs' => array( 'columns' ),
					),
				),
			),
			'layout.grid'           => array(
				'native'  => array(
					array(
						'block' => 'tfv/gallery',
						'enum'  => array( 'layout', 'grid' ),
					),
					array(
						'block' => 'tfv/cards',
						'enum'  => array( 'layout', 'grid' ),
					),
				),
				// Columns are only a possible approximation, never an exact grid.
				'compose' => array( array( 'core/group', 'core/columns' ) ),
			),
			'visual.typography'     => array(
				'native' => array(
					array(
						'block'    => 'core/heading',
						'supports' => array( 'typography' ),
					),
					array(
						'block' => 'tfv/hero',
						'attrs' => array( 'headingSize' ),
					),
				),
			),
			'visual.spacing'        => array(
				'native' => array(
					array(
						'block'    => 'core/group',
						'supports' => array( 'spacing' ),
					),
					array(
						'block'    => 'tfv/hero',
						'supports' => array( 'spacing' ),
					),
				),
			),
			'visual.overlay'        => array(
				'native'  => array(
					array(
						'block' => 'tfv/hero',
						'attrs' => array( 'overlayColor', 'overlayOpacity' ),
					),
					array(
						'block' => 'core/cover',
						'attrs' => array( 'dimRatio' ),
					),
				),
				'compose' => array( array( 'core/cover', 'core/heading' ) ),
			),
			'interaction.carousel'  => array(
				'native' => array(
					array(
						'block' => 'tfv/gallery',
						'enum'  => array( 'layout', 'carousel' ),
					),
					array(
						'block' => 'tfv/cards',
						'enum'  => array( 'layout', 'carousel' ),
					),
				),
			),
			'interaction.lightbox'  => array(
				'native' => array(
					array(
						'block' => 'tfv/gallery',
						'attrs' => array( 'lightbox' ),
					),
				),
			),
			'interaction.accordion' => array(
				'native' => array(
					array( 'block' => 'core/details' ),
					array( 'block' => 'tfv/accordion' ),
				),
			),
			'interaction.tabs'      => array(
				'native' => array(
					array( 'block' => 'core/tabs' ),
					array( 'block' => 'tfv/tabs' ),
				),
			),
			'interaction.modal'     => array(
				'native' => array(
					array( 'block' => 'tfv/modal' ),
				),
			),
			'motion.entrance'       => array( 'motion' => 'entrance_effects' ),
			'motion.hover'          => array( 'motion' => 'hover_effects' ),
			'motion.scroll'         => array( 'motion' => 'scroll_effects' ),
			'visual.depth-scene'    => array(
				'native' => array(
					array(
						'block' => 'tfv/depth-scene',
						'attrs' => array( 'headline', 'poster', 'poster_alt', 'tilt', 'motion_enabled' ),
					),
				),
			),
			'visual.3d-scene'       => array( 'native' => array() ),
		);
	}

	/**
	 * Check a block against a declared candidate rule.
	 *
	 * @param array $rule A candidate rule.
	 * @param array $blocks Registered blocks.
	 * @return array|null Evidence or no match.
	 */
	private static function match( $rule, $blocks ) {
		$name = $rule['block'];
		if ( ! isset( $blocks[ $name ] ) ) {
			return null;
		}
		$block = $blocks[ $name ];
		foreach ( isset( $rule['attrs'] ) ? $rule['attrs'] : array() as $attr ) {
			if ( ! array_key_exists( $attr, $block['attributes'] ) ) {
				return null;
			}
		}
		foreach ( isset( $rule['supports'] ) ? $rule['supports'] : array() as $support ) {
			if ( ! isset( $block['visual_supports'][ $support ] ) ) {
				return null;
			}
			$flag = $block['visual_supports'][ $support ];
			if ( false === $flag || array() === $flag || ( is_array( $flag ) && ! array_filter( $flag ) ) ) {
				return null;
			}
		}
		if ( isset( $rule['enum'] ) ) {
			list( $attr, $value ) = $rule['enum'];
			if ( ! isset( $block['attributes'][ $attr ]['enum'] ) || ! in_array( $value, $block['attributes'][ $attr ]['enum'], true ) ) {
				return null;
			}
		}
		return array(
			'block'             => $name,
			'declared_attrs'    => isset( $rule['attrs'] ) ? $rule['attrs'] : array(),
			'declared_supports' => isset( $rule['supports'] ) ? $rule['supports'] : array(),
			'declared_enum'     => isset( $rule['enum'] ) ? $rule['enum'] : array(),
			'proof'             => 'registered_metadata_only',
		);
	}

	/**
	 * Inspect design requirements without writing to WordPress.
	 *
	 * @param array $input scope and requirements [{id?, feature, value?}].
	 * @return array|\WP_Error Gap report.
	 */
	public static function analyze( $input ) {
		$requirements = isset( $input['requirements'] ) ? $input['requirements'] : null;
		if ( ! is_array( $requirements ) || ! count( $requirements ) || count( $requirements ) > self::MAX_REQUIREMENTS ) {
			return new \WP_Error( 'tfv_invalid_design_requirements', __( 'Provide 1 to 24 design requirements.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$scope     = isset( $input['scope'] ) ? $input['scope'] : 'all';
		$inventory = Design_Capabilities::inspect( array( 'scope' => $scope ) );
		if ( is_wp_error( $inventory ) ) {
			return $inventory;
		}
		$catalog = self::catalog();
		$results = array();
		$seen    = array();
		$totals  = array(
			'native'                    => 0,
			'adaptive_candidate'        => 0,
			'requires_custom_component' => 0,
		);
		foreach ( $requirements as $index => $requirement ) {
			if ( ! is_array( $requirement ) || ! isset( $requirement['feature'] ) || ! is_string( $requirement['feature'] ) ) {
				return new \WP_Error( 'tfv_invalid_design_requirement', __( 'Each requirement needs a feature name.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$feature = $requirement['feature'];
			if ( ! isset( $catalog[ $feature ] ) ) {
				return new \WP_Error( 'tfv_unknown_design_feature', __( 'Unknown design feature. Read the supported catalog first.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$id = isset( $requirement['id'] ) ? $requirement['id'] : 'r' . ( $index + 1 );
			if ( ! is_string( $id ) || ! preg_match( '/^[a-z][a-z0-9_-]{0,63}$/', $id ) || isset( $seen[ $id ] ) ) {
				return new \WP_Error( 'tfv_invalid_design_requirement_id', __( 'Design requirement IDs must be unique slugs.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$seen[ $id ] = true;
			$value       = isset( $requirement['value'] ) ? $requirement['value'] : '';
			$rule        = $catalog[ $feature ];
			if ( ! is_string( $value ) || strlen( $value ) > 64 || ( '' !== $value && ! isset( $rule['motion'] ) ) ) {
				return new \WP_Error( 'tfv_invalid_design_value', __( 'Only motion features accept a named preset value.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$status   = 'requires_custom_component';
			$evidence = array();
			$reason   = 'No matching registered capability; check installed plugins before designing a reviewed custom component.';
			if ( isset( $rule['motion'] ) ) {
				$allowed = $inventory['tfv_extensions'][ $rule['motion'] ];
				if ( '' !== $value && ! in_array( $value, $allowed, true ) ) {
					return new \WP_Error( 'tfv_unknown_motion_preset', __( 'Requested motion preset is not supported.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
				}
				$motion_block = null;
				foreach ( $inventory['blocks'] as $item ) {
					if ( isset( $item['attributes']['tfvAnimation'] ) ) {
						$motion_block = $item['name'];
						break;
					}
				}
				if ( $motion_block && $allowed ) {
					$status = $inventory['tfv_extensions']['animations_enabled'] ? 'native' : 'adaptive_candidate';
					$reason = 'TFV animation attribute and preset are declared on a registered block.';
					if ( 'adaptive_candidate' === $status ) {
						$reason = 'TFV animations are disabled; a site administrator must enable them before testing.';
					}
					$evidence = array(
						'block'     => $motion_block,
						'attribute' => 'tfvAnimation',
						'preset'    => $value,
						'proof'     => 'registered_metadata_only',
					);
				}
			} else {
				foreach ( isset( $rule['native'] ) ? $rule['native'] : array() as $candidate ) {
					$match = self::match( $candidate, $inventory['blocks'] );
					if ( $match ) {
						$status   = 'native';
						$evidence = $match;
						$reason   = 'An installed block declares the required capability.';
						break;
					}
				}
				if ( 'native' !== $status ) {
					foreach ( isset( $rule['compose'] ) ? $rule['compose'] : array() as $parts ) {
						if ( ! array_diff( $parts, array_keys( $inventory['blocks'] ) ) ) {
							$status   = 'adaptive_candidate';
							$evidence = array(
								'blocks' => $parts,
								'proof'  => 'possible_composition_not_tested',
							);
							$reason   = 'A composition of registered blocks may approximate this design; fidelity is unverified.';
							break;
						}
					}
				}
			}
			$next = 'Validate settings, content edit, visual fidelity and responsive behaviour in a disposable Gutenberg draft.';
			if ( 'adaptive_candidate' === $status ) {
				$next = 'Prototype the composition or enable the existing feature in staging; then run editability and visual tests.';
			} elseif ( 'requires_custom_component' === $status ) {
				$next = 'Check other installed block providers; if still missing, propose a versioned editable component for review. Never inject arbitrary HTML, CSS or JavaScript.';
			}
			$results[] = array(
				'id'          => $id,
				'feature'     => $feature,
				'value'       => $value,
				'status'      => $status,
				'reason'      => $reason,
				'evidence'    => $evidence,
				'next_step'   => $next,
				'editability' => 'not_verified',
			);
			++$totals[ $status ];
		}
		return array(
			'schema_version'            => self::SCHEMA_VERSION,
			'capability_schema_version' => $inventory['schema_version'],
			'studio_version'            => TFV_STUDIO_VERSION,
			'site_id'                   => (int) get_current_blog_id(),
			'scope'                     => $scope,
			'summary'                   => $totals,
			'requirements'              => $results,
			'supported_features'        => array_keys( $catalog ),
			'verification'              => array(
				'level'              => 'metadata_only',
				'visual_comparison'  => false,
				'customer_edit_test' => false,
				'note'               => 'This report matches an AI-authored structured feature list; it does not read image pixels or certify visual fidelity or editability.',
			),
		);
	}
}
