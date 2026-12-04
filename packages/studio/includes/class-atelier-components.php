<?php
/**
 * Reviewed interactive component adapters for creative layouts.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * An extensible, code-reviewed registry. The request cannot register code,
 * select arbitrary callbacks or install a block. All outputs are native blocks.
 */
final class Atelier_Components {

	const VERSION = 'tfv.atelier-components.v1';

	/**
	 * Catalog.
	 *
	 * @return mixed
	 */
	private static function catalog() {
		return array(
			'gallery.v1'     => array(
				'block'        => 'tfv/gallery',
				'content'      => array( 'images' ),
				'presentation' => array( 'layout', 'columns', 'columnsTablet', 'columnsMobile', 'gap', 'ratio', 'lightbox', 'captions', 'hover', 'transition', 'showArrows', 'showDots' ),
				'checks'       => array( 'media_replace', 'caption_edit', 'alt_edit', 'reorder', 'keyboard', 'touch', 'lightbox_escape_focus', 'reduced_motion' ),
			),
			'depth-scene.v1' => array(
				'block'        => 'tfv/depth-scene',
				'content'      => array( 'headline', 'poster', 'poster_alt' ),
				'presentation' => array( 'tilt', 'motion_enabled' ),
				'checks'       => array( 'headline_edit', 'media_replace', 'alt_edit', 'reduced_motion', 'touch_fallback' ),
			),
			'inquiry.v1'     => array(
				'block'        => 'tfv/inquiry-form',
				'content'      => array( 'formName', 'labels', 'consentText', 'successMessage', 'interestLabel', 'interestOptions', 'showPhone', 'showDates', 'showGuests', 'showInterest' ),
				'presentation' => array( 'variant' ),
				'checks'       => array( 'labels_edit', 'options_edit', 'consent_edit', 'success_message_edit', 'keyboard', 'validation', 'privacy', 'authorized_test_delivery' ),
			),
		);
	}

	/**
	 * Error.
	 *
	 * @param mixed $message Input value.
	 * @return mixed
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_atelier_component', $message, array( 'status' => 400 ) );
	}

	/**
	 * List array.
	 *
	 * @param mixed $value Input value.
	 * @return mixed
	 */
	private static function list_array( $value ) {
		return is_array( $value ) && ( array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) );
	}

	/**
	 * Plain.
	 *
	 * @param mixed $value Input value.
	 * @param mixed $max Input value.
	 * @param mixed $allow_empty Input value.
	 * @return mixed
	 */
	private static function plain( $value, $max = 500, $allow_empty = false ) {
		return is_string( $value ) && strlen( $value ) <= $max && ( $allow_empty || '' !== trim( $value ) ) && wp_strip_all_tags( $value ) === $value && ! preg_match( Skill_Runs::INJECTION, $value ) && ! preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value );
	}

	/**
	 * Same value.
	 *
	 * @param mixed $expected Input value.
	 * @param mixed $actual Input value.
	 * @return mixed
	 */
	private static function same_value( $expected, $actual ) {
		// WordPress number schemas may normalize an integral number to float.
		return $expected === $actual || ( is_int( $expected ) && is_float( $actual ) && (float) $expected === $actual );
	}

	/**
	 * Local image.
	 *
	 * @param mixed $id Input value.
	 * @return mixed
	 */
	private static function local_image( $id ) {
		return is_int( $id ) && $id > 0 && wp_attachment_is_image( $id ) && current_user_can( 'read_post', $id ) && (bool) wp_get_attachment_image_url( $id, 'large' );
	}

	/**
	 * Runtime.
	 *
	 * @param mixed $definition Input value.
	 * @return mixed
	 */
	private static function runtime( $definition ) {
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $definition['block'] );
		if ( ! $type || ! $type->is_dynamic() ) {
			return false;
		}
		foreach ( array_merge( $definition['content'], $definition['presentation'] ) as $field ) {
			if ( ! isset( $type->attributes[ $field ] ) ) {
				return false;
			}
		}
		return $type;
	}

	/**
	 * Discovery checks actual target registry; registration is not UI proof.
	 *
	 * @return array|\WP_Error
	 */
	public static function discover() {
		if ( ! Modules::active( 'atelier' ) || ! current_user_can( 'edit_pages' ) ) {
			return self::error( 'Atelier component discovery is unavailable.' );
		}
		$out = array();
		foreach ( self::catalog() as $id => $entry ) {
			$type                       = self::runtime( $entry );
			$entry['id']                = $id;
			$entry['status']            = $type ? 'RUNTIME_REGISTERED_UNVERIFIED' : 'MISSING_OR_SCHEMA_DRIFT';
			$entry['attributes']        = $type ? array_intersect_key( $type->attributes, array_flip( array_merge( $entry['content'], $entry['presentation'] ) ) ) : array();
			$entry['editor_status']     = 'NOT_RUN';
			$entry['functional_status'] = 'NOT_RUN';
			$out[]                      = $entry;
		}
		return array(
			'schema'            => self::VERSION,
			'components'        => array_merge( $out, Fusion_Components::discover(), Expansion_Components::discover() ),
			'extension'         => 'For other interactions implement a reviewed native component in the repository, register an explicit adapter with field validators and test it in disposable staging. No arbitrary JS/PHP import.',
			'publish_authority' => 'NOT_GRANTED',
		);
	}

	/**
	 * Compile one component from separately supplied customer data and design
	 * settings. Reject unknown keys even for administrators.
	 *
	 * @param array $spec Component spec.
	 * @return array|\WP_Error
	 */
	public static function compile( $spec ) {
		if ( ! is_array( $spec ) || array_diff( array_keys( $spec ), array( 'id', 'content', 'presentation' ) ) || ! is_string( $spec['id'] ?? null ) || ! is_array( $spec['content'] ?? null ) || ! is_array( $spec['presentation'] ?? null ) || strlen( (string) wp_json_encode( $spec ) ) > 48000 ) {
			return self::error( 'Invalid bounded component contract.' );
		}
		if ( Fusion_Components::supports( $spec['id'] ) ) {
			return Fusion_Components::compile( $spec );
		}
		if ( Expansion_Components::supports( $spec['id'] ) ) {
			return Expansion_Components::compile( $spec );
		}
		$id         = $spec['id'];
		$definition = self::catalog()[ $id ] ?? null;
		if ( ! $definition ) {
			return self::error( 'Unknown component; use the reviewed component development route.' );
		}
		if ( ! self::runtime( $definition ) ) {
			return array(
				'markup'          => '',
				'blockers'        => array(
					array(
						'code'      => 'COMPONENT_UNAVAILABLE',
						'component' => $id,
					),
				),
				'ready_for_draft' => false,
			);
		}
		$content = $spec['content'];
		$style   = $spec['presentation'];
		if ( array_diff( array_keys( $content ), $definition['content'] ) || array_diff( array_keys( $style ), $definition['presentation'] ) ) {
			return self::error( 'Unknown field or content/presentation boundary violation.' );
		}

		// Each adapter has explicit content validators. The existing editor
		// attribute sanitizer is not the only security boundary.
		if ( 'gallery.v1' === $id ) {
			if ( ! self::list_array( $content['images'] ?? null ) || ! $content['images'] || count( $content['images'] ) > 40 ) {
				return self::error( 'Gallery requires 1-40 local images.' );
			}
			foreach ( $content['images'] as $image ) {
				if ( ! is_array( $image ) || array_diff( array_keys( $image ), array( 'id', 'alt', 'caption' ) ) || ! self::local_image( $image['id'] ?? null ) || ! self::plain( $image['alt'] ?? null ) || ! self::plain( $image['caption'] ?? '', 1000, true ) ) {
					return self::error( 'Gallery images require readable Media Library IDs, alt text and optional plain caption; no remote URLs.' );
				}
			}
			foreach ( array( 'columns', 'columnsTablet', 'columnsMobile', 'gap' ) as $field ) {
				if ( isset( $style[ $field ] ) && ( ! is_int( $style[ $field ] ) || $style[ $field ] < ( 'gap' === $field ? 0 : 1 ) || $style[ $field ] > ( 'gap' === $field ? 100 : 8 ) ) ) {
					return self::error( 'Gallery numeric presentation value out of bounds.' );
				}
			}
			if ( isset( $style['ratio'] ) && ( ! is_string( $style['ratio'] ) || ! preg_match( '/^(auto|[1-9][0-9]?\/[1-9][0-9]?)$/D', $style['ratio'] ) ) ) {
				return self::error( 'Invalid gallery ratio.' );
			}
			if ( 'none' === ( $style['captions'] ?? 'none' ) && false === ( $style['lightbox'] ?? true ) && array_filter( array_column( $content['images'], 'caption' ) ) ) {
				// Captions are user content. Do not silently hide them.
				return self::error( 'Choose visible captions or an enabled lightbox when captions are provided.' );
			}
			// No autoplay without a separately reviewed pause/stop experience.
			$style['autoplay'] = false;
		} elseif ( 'depth-scene.v1' === $id ) {
			if ( ! self::plain( $content['headline'] ?? null ) || ! self::local_image( $content['poster'] ?? null ) || ! self::plain( $content['poster_alt'] ?? null ) ) {
				return self::error( 'Depth scene requires an editable headline, local image and alt text.' );
			}
			if ( isset( $style['tilt'] ) && ( ! is_int( $style['tilt'] ) || $style['tilt'] < 0 || $style['tilt'] > 100 ) ) {
				return self::error( 'Tilt must be 0-100.' );
			}
		} elseif ( 'inquiry.v1' === $id ) {
			foreach ( array( 'formName', 'successMessage' ) as $field ) {
				if ( ! self::plain( $content[ $field ] ?? null, 1500 ) ) {
					return self::error( 'Provide explicit form name, success and consent text in the page language.' );
				}
			}
			$consent = $content['consentText'] ?? null;
			if ( ! is_string( $consent ) || strlen( $consent ) > 1500 || '' === trim( wp_strip_all_tags( $consent ) ) || wp_kses(
				$consent,
				array(
					'a'      => array(
						'href'  => true,
						'title' => true,
					),
					'strong' => array(),
				)
			) !== $consent || preg_match( Skill_Runs::INJECTION, $consent ) ) {
				return self::error( 'Consent must contain readable text and may include a safe privacy-policy link.' );
			}
			$labels   = $content['labels'] ?? null;
			$required = array( 'name', 'email', 'message', 'submit' );
			foreach ( array(
				'showPhone'  => array( 'phone' ),
				'showDates'  => array( 'dateFrom', 'dateTo' ),
				'showGuests' => array( 'guests' ),
			) as $toggle => $fields ) {
				if ( ! is_bool( $content[ $toggle ] ?? null ) ) {
					return self::error( 'Explicitly choose the inquiry field visibility.' );
				}
				if ( $content[ $toggle ] ) {
					$required = array_merge( $required, $fields );
				}
			}
			if ( ! is_array( $labels ) || array_diff( $required, array_keys( $labels ) ) || array_diff( array_keys( $labels ), array( 'name', 'email', 'phone', 'dateFrom', 'dateTo', 'guests', 'message', 'submit' ) ) ) {
				return self::error( 'Provide all visible form labels.' );
			}
			foreach ( $labels as $label ) {
				if ( ! self::plain( $label, 150 ) ) {
					return self::error( 'Invalid form label.' );
				}
			}
			if ( ! is_bool( $content['showInterest'] ?? null ) ) {
				return self::error( 'Explicitly choose the interest field visibility.' );
			}
			if ( $content['showInterest'] && ( ! self::plain( $content['interestLabel'] ?? null ) || ! self::list_array( $content['interestOptions'] ?? null ) || ! $content['interestOptions'] || count( $content['interestOptions'] ) > 40 ) ) {
				return self::error( 'Interest field requires label and 1-40 options.' );
			}
			if ( isset( $content['interestOptions'] ) ) {
				if ( ! self::list_array( $content['interestOptions'] ) || count( $content['interestOptions'] ) > 40 ) {
					return self::error( 'Invalid interest options.' );
				}
				foreach ( $content['interestOptions'] as $option ) {
					if ( ! self::plain( $option ) ) {
						return self::error( 'Invalid interest option.' );
					}
				}
			}
			if ( isset( $content['interestLabel'] ) && ! self::plain( $content['interestLabel'], 500, true ) ) {
				return self::error( 'Invalid interest label.' );
			}
		}
		$prepared = Page_Builder::prepare_attributes( $definition['block'], array_merge( $content, $style ) );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}
		// Reject any attribute normalization that drops caller content.
		foreach ( $content as $key => $value ) {
			if ( 'images' !== $key && ( ! array_key_exists( $key, $prepared ) || ! self::same_value( $value, $prepared[ $key ] ) ) ) {
				return self::error( 'Content changed during native attribute preparation: ' . $key );
			}
		}
		if ( 'gallery.v1' === $id ) {
			foreach ( $content['images'] as $index => $image ) {
				foreach ( $image as $key => $value ) {
					if ( ! self::same_value( $value, $prepared['images'][ $index ][ $key ] ?? null ) ) {
						return self::error( 'Gallery content changed during preparation.' );
					}
				}
			}
		}
		return array(
			'markup'            => Markup::block( $definition['block'], $prepared ),
			'blockers'          => array(),
			'ready_for_draft'   => true,
			'component'         => $id,
			'block'             => $definition['block'],
			'content_fields'    => array_keys( $content ),
			'required_checks'   => $definition['checks'],
			'editor_status'     => 'NOT_RUN',
			'functional_status' => 'NOT_RUN',
		);
	}
}
