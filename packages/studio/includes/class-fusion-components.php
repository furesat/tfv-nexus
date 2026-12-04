<?php
/**
 * Explicit native bridges for the CCT visual storytelling capabilities.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Only reviewed, bounded native contracts. No imported scripts or page HTML. */
final class Fusion_Components {

	/**
	 * Native content and presentation contracts.
	 *
	 * @return array
	 */
	private static function catalog() {
		return array(
			'feeling-explorer.v1' => array(
				'block'        => 'tfv/feeling-explorer',
				'source_ids'   => array( 'tfv.feeling-explorer.v1' ),
				'content'      => array( 'navLabel', 'items' ),
				'presentation' => array( 'minHeight', 'accentColor', 'photoRatio' ),
				'checks'       => array( 'item_edit', 'item_reorder', 'image_replace', 'alt_edit', 'keyboard', 'touch', 'no_js_panels', 'mobile_stack' ),
			),
			'cinema-scene.v1'     => array(
				'block'        => 'tfv/cinema-scene',
				'source_ids'   => array( 'tfv.cinematic-story.v1' ),
				'content'      => array( 'eyebrow', 'heading', 'highlight', 'body', 'watermark', 'buttonText', 'buttonUrl', 'imageId', 'imageAlt' ),
				'presentation' => array( 'overlayColor', 'overlayOpacity', 'minHeight', 'contentPosition', 'imageDrift' ),
				'checks'       => array( 'headline_edit', 'body_edit', 'image_replace', 'alt_edit', 'link_target', 'contrast', 'reduced_motion', 'mobile_readability' ),
			),
		);
	}

	/**
	 * Check whether this class owns an adapter.
	 *
	 * @param string $id Adapter ID.
	 * @return bool
	 */
	public static function supports( $id ) {
		return is_string( $id ) && isset( self::catalog()[ $id ] );
	}

	/**
	 * Require actual native block registrations and expected fields.
	 *
	 * @param string $id Adapter ID.
	 * @return bool
	 */
	private static function available( $id ) {
		$entry    = self::catalog()[ $id ];
		$registry = \WP_Block_Type_Registry::get_instance();
		$type     = $registry->get_registered( $entry['block'] );
		if ( ! $type || ! $type->is_dynamic() ) {
			return false;
		}
		$fields = array_merge( array_diff( $entry['content'], array( 'items' ) ), $entry['presentation'] );
		if ( array_diff( $fields, array_keys( (array) $type->attributes ) ) ) {
			return false;
		}
		if ( 'feeling-explorer.v1' === $id ) {
			$child = $registry->get_registered( 'tfv/feeling-item' );
			return $child && in_array( 'tfv/feeling-explorer', (array) $child->parent, true ) && in_array( 'tfv/feeling-item', (array) $type->allowed_blocks, true ) && ! array_diff( array( 'label', 'eyebrow', 'title', 'text', 'imageId', 'imageAlt' ), array_keys( (array) $child->attributes ) );
		}
		return true;
	}

	/**
	 * Read-only metadata for the existing Atelier discovery ability.
	 *
	 * @return array
	 */
	public static function discover() {
		$out = array();
		foreach ( self::catalog() as $id => $entry ) {
			$entry['id']                = $id;
			$entry['status']            = self::available( $id ) ? 'RUNTIME_REGISTERED_UNVERIFIED' : 'MISSING_OR_SCHEMA_DRIFT';
			$entry['editor_status']     = 'NOT_RUN';
			$entry['functional_status'] = 'NOT_RUN';
			$entry['attributes']        = array();
			$out[]                      = $entry;
		}
		return $out;
	}

	/**
	 * Bounded plain text; reject rather than silently normalize content.
	 *
	 * @param mixed $value Content.
	 * @param int   $max Byte limit.
	 * @param bool  $optional Allow an empty string.
	 * @return bool
	 */
	private static function text( $value, $max, $optional = false ) {
		return is_string( $value ) && strlen( $value ) <= $max && ( $optional || '' !== trim( $value ) ) && sanitize_text_field( $value ) === $value && ! preg_match( Skill_Runs::INJECTION, $value );
	}

	/**
	 * Check readable local media only.
	 *
	 * @param mixed $id Attachment ID.
	 * @return bool
	 */
	private static function image( $id ) {
		return is_int( $id ) && $id > 0 && current_user_can( 'read_post', $id ) && wp_attachment_is_image( $id ) && (bool) wp_get_attachment_image_url( $id, 'large' );
	}

	/**
	 * Invalid component.
	 *
	 * @param string $message Explanation.
	 * @return \WP_Error
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_fusion_component', $message, array( 'status' => 400 ) );
	}

	/**
	 * Validate presentation values without allowing arbitrary CSS.
	 *
	 * @param string $id Adapter ID.
	 * @param array  $style Presentation.
	 * @return bool
	 */
	private static function style_valid( $id, array $style ) {
		foreach ( $style as $key => $value ) {
			switch ( $key ) {
				case 'minHeight':
					$min = 'cinema-scene.v1' === $id ? 450 : 400;
					$max = 'cinema-scene.v1' === $id ? 1000 : 820;
					if ( ! is_int( $value ) || $value < $min || $value > $max ) {
						return false;
					}
					break;
				case 'accentColor':
				case 'overlayColor':
					if ( ! is_string( $value ) || ! preg_match( '/^#[a-f0-9]{6}$/iD', $value ) ) {
						return false;
					}
					break;
				case 'overlayOpacity':
					if ( ! is_int( $value ) || $value < 0 || $value > 100 ) {
						return false;
					}
					break;
				case 'photoRatio':
					if ( ! in_array( $value, array( 'balanced', 'wide', 'narrow' ), true ) ) {
						return false;
					}
					break;
				case 'contentPosition':
					if ( ! in_array( $value, array( 'left', 'center', 'right' ), true ) ) {
						return false;
					}
					break;
				case 'imageDrift':
					if ( ! is_bool( $value ) ) {
						return false;
					}
					break;
				default:
					return false;
			}
		}
		return true;
	}

	/**
	 * Compile a bounded, native, independently editable component.
	 *
	 * @param array $spec Component request.
	 * @return array|\WP_Error
	 */
	public static function compile( array $spec ) {
		$id = $spec['id'] ?? '';
		if ( ! self::supports( $id ) || ! Modules::active( 'atelier' ) || ! current_user_can( 'edit_pages' ) || array_diff( array_keys( $spec ), array( 'id', 'content', 'presentation' ) ) || strlen( (string) wp_json_encode( $spec ) ) > 48000 || ! is_array( $spec['content'] ?? null ) || ! is_array( $spec['presentation'] ?? null ) ) {
			return self::error( 'Invalid or unauthorized fusion component contract.' );
		}
		$entry   = self::catalog()[ $id ];
		$content = $spec['content'];
		$style   = $spec['presentation'];
		if ( array_diff( $entry['content'], array_keys( $content ) ) || array_diff( array_keys( $content ), $entry['content'] ) || array_diff( array_keys( $style ), $entry['presentation'] ) || ! self::style_valid( $id, $style ) ) {
			return self::error( 'Explicit content fields and bounded presentation controls are required.' );
		}
		if ( ! self::available( $id ) ) {
			return array(
				'markup'          => '',
				'ready_for_draft' => false,
				'blockers'        => array(
					array(
						'code'      => 'COMPONENT_UNAVAILABLE',
						'component' => $id,
					),
				),
			);
		}
		$inner = '';
		if ( 'feeling-explorer.v1' === $id ) {
			$items = $content['items'];
			if ( ! self::text( $content['navLabel'], 150 ) || ! is_array( $items ) || count( $items ) < 2 || count( $items ) > 8 || array_keys( $items ) !== range( 0, count( $items ) - 1 ) ) {
				return self::error( 'Feeling Explorer requires a navigation label and two to eight editable choices.' );
			}
			$labels = array();
			$fields = array( 'label', 'eyebrow', 'title', 'text', 'imageId', 'imageAlt' );
			foreach ( $items as $item ) {
				if ( ! is_array( $item ) || array_diff( $fields, array_keys( $item ) ) || array_diff( array_keys( $item ), $fields ) || ! self::image( $item['imageId'] ) ) {
					return self::error( 'Each choice requires an exact field contract and a readable local image.' );
				}
				foreach ( array_diff( $fields, array( 'imageId' ) ) as $field ) {
					if ( ! self::text( $item[ $field ], 'text' === $field ? 1600 : 200, 'eyebrow' === $field ) ) {
						return self::error( 'Invalid editable feeling field: ' . $field );
					}
				}
				$label = strtolower( remove_accents( $item['label'] ) );
				if ( isset( $labels[ $label ] ) ) {
					return self::error( 'Choice labels must be distinct.' );
				}
				$labels[ $label ] = true;
				$prepared         = Page_Builder::prepare_attributes( 'tfv/feeling-item', $item );
				if ( is_wp_error( $prepared ) ) {
					return $prepared;
				}
				$inner .= Markup::block( 'tfv/feeling-item', $prepared );
			}
			$attrs = array( 'navLabel' => $content['navLabel'] );
		} else {
			foreach ( array_diff( $entry['content'], array( 'imageId', 'buttonUrl' ) ) as $field ) {
				if ( ! self::text( $content[ $field ], 'body' === $field ? 2400 : 200, ! in_array( $field, array( 'heading', 'body', 'imageAlt' ), true ) ) ) {
					return self::error( 'Invalid editable scene field: ' . $field );
				}
			}
			if ( ! self::image( $content['imageId'] ) || ! is_string( $content['buttonUrl'] ) || strlen( $content['buttonUrl'] ) > 1200 || ( '' === $content['buttonText'] ) !== ( '' === $content['buttonUrl'] ) || ( '' !== $content['buttonUrl'] && esc_url_raw( $content['buttonUrl'], array( 'http', 'https' ) ) !== $content['buttonUrl'] ) ) {
				return self::error( 'Scene needs a readable local image and a complete safe optional link.' );
			}
			$attrs = $content;
			// Motion is opt-in. Actual reduced-motion behavior must still be tested.
			$style['imageDrift'] = $style['imageDrift'] ?? false;
		}
		$prepared = Page_Builder::prepare_attributes( $entry['block'], array_merge( $attrs, $style ) );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}
		return array(
			'markup'            => Markup::block( $entry['block'], $prepared, $inner ),
			'blockers'          => array(),
			'ready_for_draft'   => true,
			'component'         => $id,
			'block'             => $entry['block'],
			'content_fields'    => array_keys( $content ),
			'required_checks'   => $entry['checks'],
			'editor_status'     => 'NOT_RUN',
			'functional_status' => 'NOT_RUN',
		);
	}
}
