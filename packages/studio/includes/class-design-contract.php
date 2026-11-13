<?php
/**
 * Safe planning contract for future customer-editable Gutenberg components.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Validates AI-proposed controls, then binds the proposal to a real gap report.
 *
 * This class is intentionally read-only. It does not register blocks, execute
 * markup or code, render components, or claim editability has been tested.
 */
final class Design_Contract {

	const VERSION    = '1.0.0';
	const MAX_FIELDS = 24;

	/**
	 * The only field types supported by the proposal format.
	 *
	 * @return string[]
	 */
	public static function field_types() {
		return array( 'text', 'richtext', 'image', 'link', 'token_color', 'range', 'toggle', 'select' );
	}

	/**
	 * Token names are not raw CSS values or untrusted variable expressions.
	 *
	 * @return string[]
	 */
	public static function color_tokens() {
		return array( 'primary', 'on_primary', 'accent', 'surface', 'surface_alt', 'ink', 'muted', 'line' );
	}

	/**
	 * Public, versioned contract schema; no arbitrary script/style/code fields.
	 *
	 * @return array JSON Schema.
	 */
	public static function schema() {
		$label  = array(
			'type'      => 'string',
			'minLength' => 1,
			'maxLength' => 120,
		);
		$choice = array(
			'type'                 => 'object',
			'properties'           => array(
				'value' => array(
					'type'    => 'string',
					'pattern' => '^[a-z][a-z0-9_-]{0,47}$',
				),
				'label' => array(
					'type'      => 'string',
					'minLength' => 1,
					'maxLength' => 80,
				),
			),
			'required'             => array( 'value', 'label' ),
			'additionalProperties' => false,
		);
		$field  = array(
			'type'                 => 'object',
			'properties'           => array(
				'key'     => array(
					'type'    => 'string',
					'pattern' => '^[a-z][a-z0-9_]{0,43}$',
				),
				'label'   => $label,
				'type'    => array(
					'type' => 'string',
					'enum' => self::field_types(),
				),
				'default' => array( 'description' => 'Optional type-specific scalar default; images use media-library attachment IDs.' ),
				'min'     => array(
					'type'    => 'number',
					'minimum' => -1000,
					'maximum' => 1000,
				),
				'max'     => array(
					'type'    => 'number',
					'minimum' => -1000,
					'maximum' => 1000,
				),
				'options' => array(
					'type'     => 'array',
					'minItems' => 2,
					'maxItems' => 12,
					'items'    => $choice,
				),
			),
			'required'             => array( 'key', 'label', 'type' ),
			'additionalProperties' => false,
		);
		return array(
			'$schema'              => 'https://json-schema.org/draft/2020-12/schema',
			'type'                 => 'object',
			'properties'           => array(
				'id'      => array(
					'type'    => 'string',
					'pattern' => '^[a-z][a-z0-9-]{0,47}$',
				),
				'title'   => $label,
				'feature' => array(
					'type' => 'string',
					'enum' => array_keys( Design_Interpreter::catalog() ),
				),
				'value'   => array(
					'type'      => 'string',
					'maxLength' => 64,
				),
				'scope'   => array(
					'type' => 'string',
					'enum' => array( 'all', 'core', 'tfv' ),
				),
				'fields'  => array(
					'type'     => 'array',
					'minItems' => 1,
					'maxItems' => self::MAX_FIELDS,
					'items'    => $field,
				),
			),
			'required'             => array( 'id', 'title', 'feature', 'fields' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * A valid example for agents generating contracts from design references.
	 *
	 * @return array
	 */
	public static function example() {
		// A true 3D scene is not implemented, so the example proposes a new block. Its name must not be
		// one that is registered: tfv/depth-scene is the real 2.5D block (see depth_scene_example()).
		return array(
			'id'      => 'scene-3d',
			'title'   => 'Interactive 3D scene',
			'feature' => 'visual.3d-scene',
			'scope'   => 'all',
			'fields'  => array(
				array(
					'key'     => 'headline',
					'label'   => 'Heading',
					'type'    => 'text',
					'default' => 'Explore',
				),
				array(
					'key'   => 'poster',
					'label' => 'Fallback image',
					'type'  => 'image',
				),
				array(
					'key'   => 'poster_alt',
					'label' => 'Image alternative text',
					'type'  => 'text',
				),
				array(
					'key'     => 'tilt',
					'label'   => 'Tilt strength',
					'type'    => 'range',
					'min'     => 0,
					'max'     => 100,
					'default' => 20,
				),
				array(
					'key'     => 'motion_enabled',
					'label'   => 'Enable motion',
					'type'    => 'toggle',
					'default' => false,
				),
			),
		);
	}

	/**
	 * Contract mirrored by the first real, safely registered Gutenberg block.
	 *
	 * @return array
	 */
	public static function depth_scene_example() {
		return array(
			'id'      => 'depth-scene',
			'title'   => 'Depth Scene (2.5D)',
			'feature' => 'visual.depth-scene',
			'scope'   => 'tfv',
			'fields'  => array(
				array(
					'key'   => 'headline',
					'label' => 'Headline',
					'type'  => 'text',
				),
				array(
					'key'   => 'poster',
					'label' => 'Media Library image',
					'type'  => 'image',
				),
				array(
					'key'   => 'poster_alt',
					'label' => 'Alternative text',
					'type'  => 'text',
				),
				array(
					'key'     => 'tilt',
					'label'   => 'Tilt intensity',
					'type'    => 'range',
					'min'     => 0,
					'max'     => 100,
					'default' => 20,
				),
				array(
					'key'     => 'motion_enabled',
					'label'   => 'Enable motion',
					'type'    => 'toggle',
					'default' => false,
				),
			),
		);
	}

	/**
	 * Basic string safety for future display as editor UI labels or text.
	 *
	 * @param mixed $text String.
	 * @return bool
	 */
	private static function plain( $text ) {
		return is_string( $text ) && ! preg_match( '/[<>\x00-\x08\x0B\x0C\x0E-\x1F]/', $text );
	}

	/**
	 * Require safe, explicit link targets; never accept script or data URLs.
	 *
	 * @param mixed $url Proposed link default.
	 * @return bool
	 */
	private static function safe_link( $url ) {
		if ( ! self::plain( $url ) || strlen( $url ) > 2048 ) {
			return false;
		}
		if ( '' === $url ) {
			return true;
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return 0 !== strpos( $url, '//' ) && (bool) preg_match( '~^/[a-z0-9_/?#%=&.+-]*$~i', $url );
		}
		return (bool) preg_match( '~^https://[a-z0-9.-]+(?::[0-9]{1,5})?(?:[/?#][a-z0-9_/?#%=&.+:@-]*)?$~i', $url );
	}

	/**
	 * Validate field semantics beyond structural JSON Schema.
	 *
	 * @param array $fields Fields from contract.
	 * @return string[] Actionable errors.
	 */
	private static function field_errors( $fields ) {
		$errors = array();
		$seen   = array();
		foreach ( $fields as $i => $field ) {
			$key  = $field['key'];
			$type = $field['type'];
			if ( isset( $seen[ $key ] ) ) {
				$errors[] = 'fields[' . $i . '].key duplicates ' . $key;
			}
			$seen[ $key ] = $type;
			if ( in_array( $key, array( 'html', 'javascript', 'php', 'css', 'style', 'script', 'markup', 'onclick', 'onload', 'srcdoc', 'code' ), true ) ) {
				$errors[] = 'fields[' . $i . '] reserves this key to prevent executable content';
			}
			if ( ! self::plain( $field['label'] ) ) {
				$errors[] = 'fields[' . $i . '].label must be plain text';
			}
			$range  = 'range' === $type;
			$select = 'select' === $type;
			if ( $range ) {
				if ( ! isset( $field['min'], $field['max'] ) || $field['min'] >= $field['max'] ) {
					$errors[] = 'fields[' . $i . '] range requires min below max';
				}
			} elseif ( isset( $field['min'] ) || isset( $field['max'] ) ) {
				$errors[] = 'fields[' . $i . '] bounds allowed only on range';
			}
			if ( $select ) {
				if ( empty( $field['options'] ) ) {
					$errors[] = 'fields[' . $i . '] select requires options';
				} else {
					$values = array();
					foreach ( $field['options'] as $option ) {
						if ( isset( $values[ $option['value'] ] ) || ! self::plain( $option['label'] ) ) {
							$errors[] = 'fields[' . $i . '] option values must be unique and labels plain text';
						}
						$values[ $option['value'] ] = true;
					}
				}
			} elseif ( isset( $field['options'] ) ) {
				$errors[] = 'fields[' . $i . '] options allowed only on select';
			}
			if ( ! array_key_exists( 'default', $field ) ) {
				continue;
			}
			$default = $field['default'];
			switch ( $type ) {
				case 'text':
				case 'richtext':
					if ( ! self::plain( $default ) || strlen( $default ) > 1000 ) {
						$errors[] = 'fields[' . $i . '] text default must be plain text under 1001 bytes';
					}
					break;
				case 'link':
					if ( ! self::safe_link( $default ) ) {
						$errors[] = 'fields[' . $i . '] link defaults must be a site path or https URL';
					}
					break;
				case 'image':
					if ( ! is_int( $default ) || $default < 0 ) {
						$errors[] = 'fields[' . $i . '] image default must be a non-negative media ID';
					}
					break;
				case 'token_color':
					if ( ! in_array( $default, self::color_tokens(), true ) ) {
						$errors[] = 'fields[' . $i . '] use a known theme token, not CSS or a hex literal';
					}
					break;
				case 'range':
					if ( ! is_numeric( $default ) || ! isset( $field['min'], $field['max'] ) || $default < $field['min'] || $default > $field['max'] ) {
						$errors[] = 'fields[' . $i . '] range default is outside bounds';
					}
					break;
				case 'toggle':
					if ( ! is_bool( $default ) ) {
						$errors[] = 'fields[' . $i . '] toggle default must be boolean';
					}
					break;
				case 'select':
					$allowed = isset( $field['options'] ) ? array_column( $field['options'], 'value' ) : array();
					if ( ! is_string( $default ) || ! in_array( $default, $allowed, true ) ) {
						$errors[] = 'fields[' . $i . '] select default must match an option';
					}
					break;
			}
		}
		foreach ( $seen as $key => $type ) {
			if ( 'image' === $type && ( ! isset( $seen[ $key . '_alt' ] ) || 'text' !== $seen[ $key . '_alt' ] ) ) {
				$errors[] = 'Image field "' . $key . '" requires a separate editable "' . $key . '_alt" text field';
			}
		}
		return $errors;
	}

	/**
	 * Validate an AI-authored contract without modifying any stored data.
	 *
	 * @param array $contract Proposed component fields.
	 * @return array Validation result with errors and optional planning proposal.
	 */
	public static function validate_and_plan( $contract ) {
		$errors = Json_Schema::validate( $contract, self::schema() );
		if ( ! $errors ) {
			if ( ! self::plain( $contract['title'] ) ) {
				$errors[] = 'title must be plain text';
			}
			$errors = array_merge( $errors, self::field_errors( $contract['fields'] ) );
		}
		if ( $errors ) {
			return array(
				'valid'            => false,
				'schema_version'   => self::VERSION,
				'errors'           => array_slice( $errors, 0, 25 ),
				'writes_performed' => false,
			);
		}
		$input = array(
			'scope'        => isset( $contract['scope'] ) ? $contract['scope'] : 'all',
			'requirements' => array(
				array(
					'id'      => $contract['id'],
					'feature' => $contract['feature'],
					'value'   => isset( $contract['value'] ) ? $contract['value'] : '',
				),
			),
		);
		$gap   = Design_Interpreter::analyze( $input );
		if ( is_wp_error( $gap ) ) {
			return array(
				'valid'            => false,
				'schema_version'   => self::VERSION,
				'errors'           => array( $gap->get_error_message() ),
				'writes_performed' => false,
			);
		}
		$finding    = $gap['requirements'][0];
		$block_name = 'tfv/' . $contract['id'];
		if ( \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) && 'requires_custom_component' === $finding['status'] ) {
			return array(
				'valid'            => false,
				'schema_version'   => self::VERSION,
				'errors'           => array( 'Proposed block name already exists: ' . $block_name ),
				'writes_performed' => false,
			);
		}
		$editor_fields = array();
		foreach ( $contract['fields'] as $field ) {
			$type                    = $field['type'];
			$field['editor_control'] = in_array( $type, array( 'text', 'richtext' ), true ) ? 'canvas_or_inspector' : ( 'token_color' === $type ? 'site_styles_or_inspector' : 'inspector' );
			$field['storage']        = 'planned_block_attribute';
			$field['verified']       = false;
			$editor_fields[]         = $field;
		}
		$mode = array(
			'native'                    => 'reuse_existing',
			'adaptive_candidate'        => 'compose_or_configure',
			'requires_custom_component' => 'reviewed_custom_block',
		);
		$next = array(
			'native'                    => 'Reuse the registered block; verify its real editor controls, saved attributes, responsive layout and visual fidelity.',
			'adaptive_candidate'        => 'Prototype the registered composition in staging; verify each proposed field maps to a Gutenberg control, then test round-trip and editability.',
			'requires_custom_component' => 'Review a new component implementation in a staging branch with registered block attributes; verify a customer can edit every field in Gutenberg before release.',
		);
		return array(
			'valid'                     => true,
			'schema_version'            => self::VERSION,
			'capability_schema_version' => $gap['capability_schema_version'],
			'site_id'                   => (int) get_current_blog_id(),
			'component_id'              => $contract['id'],
			'feature'                   => $contract['feature'],
			'gap_status'                => $finding['status'],
			'plan_type'                 => $mode[ $finding['status'] ],
			'suggested_block_name'      => 'requires_custom_component' === $finding['status'] ? $block_name : null,
			'composition_evidence'      => $finding['evidence'],
			'editor_contract'           => array(
				'title'  => $contract['title'],
				'fields' => $editor_fields,
			),
			'implementation_status'     => 'native' === $finding['status'] ? 'reuse_registered_block' : 'not_implemented',
			'editability_verified'      => false,
			'visual_fidelity_verified'  => false,
			'approval_required'         => true,
			'writes_performed'          => false,
			'verification_gates'        => array( 'editor_round_trip', 'customer_role_edit', 'responsive_visual', 'accessibility', 'audit_editability_100' ),
			'next_step'                 => $next[ $finding['status'] ],
		);
	}
}
