<?php
/**
 * Per-block design fine-tuning.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Lets customers adjust the look of a single section without touching the
 * site-wide preset: accent color, corner radius and heading scale. The values
 * live in one `tfvStyle` attribute and are applied as CSS custom properties
 * on the block's outer element, so every element inside follows.
 */
final class Style_Overrides {

	const BLOCKS = array( 'tfv/hero', 'tfv/cards', 'tfv/gallery', 'tfv/timeline', 'tfv/testimonials', 'tfv/inquiry-form', 'tfv/item-details' );

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'register_block_type_args', array( __CLASS__, 'add_attribute' ), 10, 2 );
		add_filter( 'render_block', array( __CLASS__, 'render' ), 9, 2 );
	}

	/**
	 * Adds the attribute to the supported blocks.
	 *
	 * @param array  $args Block type args.
	 * @param string $name Block name.
	 * @return array
	 */
	public static function add_attribute( $args, $name ) {
		if ( in_array( $name, self::BLOCKS, true ) ) {
			if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
				$args['attributes'] = array();
			}
			$args['attributes']['tfvStyle'] = array(
				'type'        => 'object',
				'description' => 'Optional design fine-tuning for this block only: accent (hex color), radius (0–40 px), titleScale (70–150 percent).',
			);
		}
		return $args;
	}

	/**
	 * Normalizes the settings.
	 *
	 * @param mixed $raw Raw attribute value.
	 * @return array Clean settings (possibly empty).
	 */
	public static function normalize( $raw ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		if ( isset( $raw['accent'] ) && is_string( $raw['accent'] ) ) {
			$color = sanitize_hex_color( $raw['accent'] );
			if ( $color ) {
				$out['accent'] = $color;
			}
		}
		if ( isset( $raw['radius'] ) && is_numeric( $raw['radius'] ) ) {
			$out['radius'] = min( 40, max( 0, (int) $raw['radius'] ) );
		}
		if ( isset( $raw['titleScale'] ) && is_numeric( $raw['titleScale'] ) && 100 !== (int) $raw['titleScale'] ) {
			$out['titleScale'] = min( 150, max( 70, (int) $raw['titleScale'] ) );
		}
		return $out;
	}

	/**
	 * CSS custom properties for the settings.
	 *
	 * @param array $settings Normalized settings.
	 * @return string
	 */
	public static function css( $settings ) {
		$css = '';
		if ( isset( $settings['accent'] ) ) {
			$css .= '--tfv-color-accent:' . $settings['accent'] . ';';
		}
		if ( isset( $settings['radius'] ) ) {
			$css .= '--tfv-radius:' . $settings['radius'] . 'px;';
		}
		if ( isset( $settings['titleScale'] ) ) {
			$css .= '--tfv-title-scale:' . ( $settings['titleScale'] / 100 ) . ';';
		}
		return $css;
	}

	/**
	 * Applies the settings to the rendered block.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public static function render( $content, $block ) {
		if ( empty( $block['attrs']['tfvStyle'] ) || ! in_array( $block['blockName'], self::BLOCKS, true ) || '' === trim( (string) $content ) ) {
			return $content;
		}
		$css = self::css( self::normalize( $block['attrs']['tfvStyle'] ) );
		if ( '' === $css || ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $content;
		}
		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag() ) {
			return $content;
		}
		$style = rtrim( (string) $tags->get_attribute( 'style' ) );
		if ( '' !== $style && ';' !== substr( $style, -1 ) ) {
			$style .= ';';
		}
		$tags->set_attribute( 'style', $style . $css );
		return $tags->get_updated_html();
	}
}
