<?php
/**
 * Shared server-side rendering helpers for all blocks.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Stateless helpers. Everything returned from here is already escaped.
 */
final class Render {

	/**
	 * Inline SVG icon paths (24×24, stroke based).
	 *
	 * @return array<string,string>
	 */
	public static function icons() {
		return array(
			'pin'          => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.4"/>',
			'clock'        => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
			'calendar'     => '<rect x="4" y="5.5" width="16" height="14" rx="1.5"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
			'people'       => '<circle cx="9" cy="8.5" r="3"/><path d="M3.5 19.5c.4-3.2 2.6-5 5.5-5s5.1 1.8 5.5 5"/><path d="M15.5 5.800a3 3 0 0 1 0 5.400M17.5 14.800c1.7.7 2.7 2.3 3 4.7"/>',
			'bed'          => '<path d="M3.5 18.500v-12M3.5 15.500h17v3M20.5 15.500v-3a3 3 0 0 0-3-3h-7v6"/><circle cx="7" cy="11.5" r="1.8"/>',
			'size'         => '<path d="M4.5 9.500v-5h5M19.5 14.500v5h-5M4.5 4.500l6 6M19.5 19.500l-6-6"/>',
			'car'          => '<path d="M3.5 16.500v-3.200l2-1.3 2-4h7.500l2.5 4 3 1v3.500h-2"/><path d="M8.5 16.500h7"/><circle cx="6.8" cy="16.7" r="1.7"/><circle cx="17.2" cy="16.7" r="1.7"/><path d="M6 12h11.5"/>',
			'route'        => '<circle cx="6" cy="18" r="2"/><circle cx="18" cy="6" r="2"/><path d="M8 18h7.500a3.5 3.5 0 0 0 0-7h-7a3.5 3.5 0 0 1 0-7H16"/>',
			'food'         => '<path d="M7 3.500v7a2.5 2.5 0 0 0 2.5 2.500V20.500M4.5 3.500v5a2.5 2.5 0 0 0 5 0v-5M17 20.500v-17c-2 1-3.5 3.5-3.5 7 0 1.7 1 2.5 3.5 2.5"/>',
			'sun'          => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2.200M12 18.800V21M3 12h2.200M18.8 12H21M5.6 5.600l1.6 1.600M16.8 16.800l1.6 1.600M5.6 18.400l1.6-1.600M16.8 7.200l1.6-1.6"/>',
			'star'         => '<path d="m12 3.8 2.5 5.2 5.7.8-4.1 4 1 5.700L12 16.800l-5.1 2.7 1-5.7-4.1-4 5.7-.800Z"/>',
			'tag'          => '<path d="M3.5 12.200V4.500h7.700l9.3 9.3-7.7 7.700Z"/><circle cx="8" cy="9" r="1.4"/>',
			'flag'         => '<path d="M5.5 21V4M5.5 4.500h12l-2.5 4 2.5 4h-12"/>',
			'quote'        => '<path d="M9.5 7C6.5 8 5 10.2 5 13.500V17h5v-5H7.500c0-1.8.8-3 2.5-3.500ZM18.5 7c-3 1-4.5 3.2-4.5 6.500V17h5v-5h-2.500c0-1.8.8-3 2.5-3.500Z"/>',
			'camera'       => '<path d="M4 8h3.500l1.5-2.500h6L16.5 8H20v11H4Z"/><circle cx="12" cy="13" r="3.3"/>',
			'boat'         => '<path d="M3 16.500h18l-2.5 4h-13ZM12 3.500v10.500M12 5l6 9H12M10 8l-4 6h4"/>',
			'mountain'     => '<path d="m2.5 19.5 6.5-11 4 6.5 2.5-3.5 6 8Z"/><path d="m7 12 2 1.5 1.8-1.7"/>',
			'wine'         => '<path d="M8 3.500h8c.5 4.5-1 8-4 8s-4.5-3.5-4-8ZM12 11.500v9M8.5 20.500h7"/>',
			'heart'        => '<path d="M12 20s-7.5-4.6-7.5-10.200A4.3 4.3 0 0 1 12 7.300a4.3 4.3 0 0 1 7.5 2.500C19.5 15.4 12 20 12 20Z"/>',
			'check'        => '<path d="m5 12.5 4.5 4.500L19 7.5"/>',
			'arrow-right'  => '<path d="M4 12h16M14 6l6 6-6 6"/>',
			'arrow-left'   => '<path d="M20 12H4M10 6l-6 6 6 6"/>',
			'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
			'close'        => '<path d="M6 6l12 12M18 6 6 18"/>',
			'expand'       => '<path d="M4.5 9.500v-5h5M19.5 9.500v-5h-5M4.5 14.500v5h5M19.5 14.500v5h-5"/>',
			'play'         => '<path d="M8 5.500v13l10.5-6.500Z"/>',
			'pause'        => '<path d="M8.5 5.500v13M15.5 5.500v13"/>',
		);
	}

	/**
	 * Returns an inline SVG icon.
	 *
	 * @param string $name  Icon slug.
	 * @param string $class_name Extra class.
	 * @return string
	 */
	public static function icon( $name, $class_name = '' ) {
		$icons = self::icons();
		if ( ! isset( $icons[ $name ] ) ) {
			return '';
		}
		return '<svg class="tfv-icon ' . esc_attr( $class_name ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
	}

	/**
	 * Sanitizes inline rich text (what RichText produces).
	 *
	 * @param mixed $html Raw HTML.
	 * @return string
	 */
	public static function inline( $html ) {
		if ( ! is_scalar( $html ) ) {
			return '';
		}
		static $allowed = null;
		if ( null === $allowed ) {
			$allowed = array(
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
					'class'  => true,
				),
				'strong' => array(),
				'b'      => array(),
				'em'     => array(),
				'i'      => array(),
				's'      => array(),
				'u'      => array(),
				'sub'    => array(),
				'sup'    => array(),
				'br'     => array(),
				'mark'   => array(
					'class' => true,
					'style' => true,
				),
				'span'   => array(
					'class' => true,
					'style' => true,
					'lang'  => true,
				),
				'code'   => array(),
				'kbd'    => array(),
			);
		}
		return wp_kses( (string) $html, $allowed );
	}

	/**
	 * Joins truthy class names.
	 *
	 * @param array $classes Class names (falsy entries are skipped).
	 * @return string
	 */
	public static function classes( $classes ) {
		return implode( ' ', array_filter( array_map( 'strval', array_filter( $classes ) ) ) );
	}

	/**
	 * Builds a style attribute value from a property map (empty values skipped).
	 *
	 * @param array $props CSS property => value.
	 * @return string
	 */
	public static function style( $props ) {
		$css = '';
		foreach ( $props as $prop => $value ) {
			if ( '' === $value || null === $value || false === $value ) {
				continue;
			}
			$css .= $prop . ':' . $value . ';';
		}
		return safecss_filter_attr( $css ) === $css ? $css : self::safe_style( $props );
	}

	/**
	 * Fallback style builder that keeps custom properties (which
	 * safecss_filter_attr handles conservatively) while stripping anything
	 * that could break out of the attribute.
	 *
	 * @param array $props CSS property => value.
	 * @return string
	 */
	private static function safe_style( $props ) {
		$css = '';
		foreach ( $props as $prop => $value ) {
			if ( '' === $value || null === $value || false === $value ) {
				continue;
			}
			$prop  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $prop );
			$value = preg_replace( '/[;{}<>"\\\\]|\/\*|\*\/|expression|javascript:/i', '', (string) $value );
			$css  .= $prop . ':' . $value . ';';
		}
		return $css;
	}

	/**
	 * Validates a CSS length such as `80vh`, `640px`, `40rem`.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function css_length( $value, $fallback = '' ) {
		if ( is_numeric( $value ) ) {
			return (float) $value . 'px';
		}
		if ( is_string( $value ) && preg_match( '/^\d+(\.\d+)?(px|rem|em|vh|svh|dvh|vw|%)$/', trim( $value ) ) ) {
			return trim( $value );
		}
		return $fallback;
	}

	/**
	 * Validates an aspect ratio (`4/3`) from a whitelist.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function ratio( $value, $fallback = '4/3' ) {
		return in_array( $value, array( '1/1', '4/3', '3/2', '16/9', '21/9', '3/4', '2/3', '4/5' ), true ) ? $value : $fallback;
	}

	/**
	 * Clamps an integer.
	 *
	 * @param mixed $value Value.
	 * @param int   $min   Min.
	 * @param int   $max   Max.
	 * @param int   $def   Default for non-numeric input.
	 * @return int
	 */
	public static function int( $value, $min, $max, $def ) {
		return is_numeric( $value ) ? min( $max, max( $min, (int) $value ) ) : $def;
	}

	/**
	 * Picks a value from a whitelist.
	 *
	 * @param mixed  $value   Value.
	 * @param array  $allowed Allowed values.
	 * @param string $def     Default.
	 * @return string
	 */
	public static function enum( $value, $allowed, $def ) {
		return in_array( $value, $allowed, true ) ? $value : $def;
	}

	/**
	 * Renders a responsive image.
	 *
	 * Uses the Media Library attachment (srcset, sizes, dimensions) when the
	 * ID belongs to an image on the current site; otherwise falls back to the
	 * stored URL. A deleted attachment with no usable URL renders nothing.
	 *
	 * @param int    $id    Attachment ID.
	 * @param string $url   Fallback URL.
	 * @param string $alt   Alt text ('' keeps the attachment's own alt).
	 * @param array  $args  { size, sizes, class, lazy, style, fetchpriority }.
	 * @return string
	 */
	public static function image( $id, $url = '', $alt = '', $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'size'          => 'large',
				'sizes'         => '',
				'class'         => '',
				'lazy'          => true,
				'style'         => '',
				'fetchpriority' => '',
			)
		);
		$id   = (int) $id;
		$attr = array(
			'loading'  => $args['lazy'] ? 'lazy' : 'eager',
			'decoding' => 'async',
		);
		if ( $args['class'] ) {
			$attr['class'] = $args['class'];
		}
		if ( $args['sizes'] ) {
			$attr['sizes'] = $args['sizes'];
		}
		if ( $args['style'] ) {
			$attr['style'] = $args['style'];
		}
		if ( $args['fetchpriority'] ) {
			$attr['fetchpriority'] = $args['fetchpriority'];
		}

		if ( $id && wp_attachment_is_image( $id ) ) {
			if ( is_string( $alt ) && '' !== $alt ) {
				$attr['alt'] = $alt;
			}
			$html = wp_get_attachment_image( $id, $args['size'], false, $attr );
			if ( $html ) {
				return $html;
			}
		}

		$url = is_string( $url ) ? esc_url( $url ) : '';
		if ( '' === $url ) {
			return '';
		}
		$html = '<img src="' . $url . '" alt="' . esc_attr( is_string( $alt ) ? $alt : '' ) . '"';
		foreach ( $attr as $name => $value ) {
			if ( '' !== $value && 'alt' !== $name ) {
				$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
			}
		}
		return $html . '>';
	}

	/**
	 * Full-size URL of an image for lightbox use.
	 *
	 * @param int    $id  Attachment ID.
	 * @param string $url Fallback URL.
	 * @return array { src, width, height }
	 */
	public static function full_image( $id, $url = '' ) {
		$id = (int) $id;
		if ( $id && wp_attachment_is_image( $id ) ) {
			$src = wp_get_attachment_image_src( $id, 'full' );
			if ( $src ) {
				// Avoid shipping camera originals to the lightbox.
				if ( $src[1] > 2560 ) {
					$scaled = wp_get_attachment_image_src( $id, '2048x2048' );
					if ( $scaled ) {
						$src = $scaled;
					}
				}
				return array(
					'src'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
				);
			}
		}
		return array(
			'src'    => is_string( $url ) ? esc_url_raw( $url ) : '',
			'width'  => 0,
			'height' => 0,
		);
	}

	/**
	 * Renders a link styled as a button.
	 *
	 * @param array $button { text, url, variant, newTab }.
	 * @return string
	 */
	public static function button( $button ) {
		if ( ! is_array( $button ) ) {
			return '';
		}
		$text = isset( $button['text'] ) ? self::inline( $button['text'] ) : '';
		if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
			return '';
		}
		$variant = self::enum( isset( $button['variant'] ) ? $button['variant'] : '', array( 'primary', 'secondary', 'ghost', 'link' ), 'primary' );
		$url     = isset( $button['url'] ) && is_string( $button['url'] ) ? esc_url( $button['url'] ) : '';
		$class   = 'tfv-button tfv-button--' . $variant;

		if ( '' === $url ) {
			return '<span class="' . esc_attr( $class ) . '">' . $text . '</span>';
		}
		$target = ! empty( $button['newTab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
		return '<a class="' . esc_attr( $class ) . '" href="' . $url . '"' . $target . '>' . $text . '</a>';
	}

	/**
	 * Renders a content card. Used by manual cards and by collection items.
	 *
	 * @param array  $data Card data { image_id, image_url, image_alt, badge, title, text, price,
	 *                     price_prefix, price_suffix, features[], facts[], button_text, url, new_tab }.
	 * @param array  $ctx  Display context from the parent block.
	 * @param string $wrapper_attributes Pre-built wrapper attributes (manual cards) or ''.
	 * @return string
	 */
	public static function card( $data, $ctx = array(), $wrapper_attributes = '' ) {
		$ctx = wp_parse_args(
			$ctx,
			array(
				'style'        => 'elevated',
				'ratio'        => '4/3',
				'hover'        => 'lift',
				'title_tag'    => 'h3',
				'show_image'   => true,
				'show_badge'   => true,
				'show_text'    => true,
				'show_price'   => true,
				'show_meta'    => true,
				'show_button'  => true,
				'button_label' => '',
				'sizes'        => '(max-width: 600px) 100vw, (max-width: 1024px) 50vw, 33vw',
			)
		);

		$title_tag = self::enum( $ctx['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'p' ), 'h3' );
		$title     = isset( $data['title'] ) ? self::inline( $data['title'] ) : '';
		$text      = isset( $data['text'] ) ? self::inline( $data['text'] ) : '';
		$url       = isset( $data['url'] ) && is_string( $data['url'] ) ? esc_url( $data['url'] ) : '';
		$target    = ! empty( $data['new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
		$badge     = isset( $data['badge'] ) ? trim( wp_strip_all_tags( (string) $data['badge'] ) ) : '';
		$price     = isset( $data['price'] ) ? trim( wp_strip_all_tags( (string) $data['price'] ) ) : '';
		$label     = isset( $data['button_text'] ) && '' !== trim( wp_strip_all_tags( (string) $data['button_text'] ) ) ? self::inline( $data['button_text'] ) : esc_html( $ctx['button_label'] );

		$image = '';
		if ( $ctx['show_image'] ) {
			$image = self::image(
				isset( $data['image_id'] ) ? $data['image_id'] : 0,
				isset( $data['image_url'] ) ? $data['image_url'] : '',
				isset( $data['image_alt'] ) ? $data['image_alt'] : '',
				array(
					'size'  => 'large',
					'sizes' => $ctx['sizes'],
				)
			);
		}

		$html = '';
		if ( $ctx['show_image'] ) {
			$html .= '<div class="tfv-card__media" style="aspect-ratio:' . esc_attr( self::ratio( $ctx['ratio'] ) ) . '">';
			$html .= $image ? $image : '<div class="tfv-card__placeholder" aria-hidden="true">' . self::icon( 'camera' ) . '</div>';
			if ( $ctx['show_badge'] && '' !== $badge ) {
				$html .= '<span class="tfv-card__badge">' . esc_html( $badge ) . '</span>';
			}
			$html .= '</div>';
		}

		$html .= '<div class="tfv-card__body">';
		if ( ! $ctx['show_image'] && $ctx['show_badge'] && '' !== $badge ) {
			$html .= '<span class="tfv-card__badge tfv-card__badge--inline">' . esc_html( $badge ) . '</span>';
		}
		if ( ! empty( $data['kicker'] ) ) {
			$html .= '<p class="tfv-card__kicker">' . esc_html( $data['kicker'] ) . '</p>';
		}
		if ( '' !== $title ) {
			$inner = $url ? '<a class="tfv-card__title-link" href="' . $url . '"' . $target . '>' . $title . '</a>' : $title;
			$html .= '<' . $title_tag . ' class="tfv-card__title">' . $inner . '</' . $title_tag . '>';
		}
		if ( $ctx['show_text'] && '' !== $text ) {
			$html .= '<p class="tfv-card__text">' . $text . '</p>';
		}

		if ( $ctx['show_meta'] ) {
			$meta = '';
			if ( ! empty( $data['facts'] ) && is_array( $data['facts'] ) ) {
				foreach ( $data['facts'] as $fact ) {
					if ( empty( $fact['value'] ) ) {
						continue;
					}
					$meta .= '<li class="tfv-card__fact">' . self::icon( isset( $fact['icon'] ) ? $fact['icon'] : 'check' ) . '<span><span class="screen-reader-text">' . esc_html( isset( $fact['label'] ) ? $fact['label'] . ': ' : '' ) . '</span>' . esc_html( $fact['value'] ) . '</span></li>';
				}
			}
			if ( ! empty( $data['features'] ) && is_array( $data['features'] ) ) {
				foreach ( $data['features'] as $feature ) {
					$feature = is_scalar( $feature ) ? trim( wp_strip_all_tags( (string) $feature ) ) : '';
					if ( '' !== $feature ) {
						$meta .= '<li class="tfv-card__fact">' . self::icon( 'check' ) . '<span>' . esc_html( $feature ) . '</span></li>';
					}
				}
			}
			if ( '' !== $meta ) {
				$html .= '<ul class="tfv-card__facts">' . $meta . '</ul>';
			}
		}

		$footer = '';
		if ( $ctx['show_price'] && '' !== $price ) {
			$footer .= '<p class="tfv-card__price">';
			if ( ! empty( $data['price_prefix'] ) ) {
				$footer .= '<span class="tfv-card__price-note">' . esc_html( $data['price_prefix'] ) . '</span> ';
			}
			$footer .= '<span class="tfv-card__price-value">' . esc_html( $price ) . '</span>';
			if ( ! empty( $data['price_suffix'] ) ) {
				$footer .= ' <span class="tfv-card__price-note">' . esc_html( $data['price_suffix'] ) . '</span>';
			}
			$footer .= '</p>';
		}
		if ( $ctx['show_button'] && '' !== $label && $url ) {
			$footer .= '<a class="tfv-card__link" href="' . $url . '"' . $target . '><span>' . $label . '</span>' . self::icon( 'arrow-right' ) . '<span class="screen-reader-text">: ' . esc_html( wp_strip_all_tags( $title ) ) . '</span></a>';
		}
		if ( '' !== $footer ) {
			$html .= '<div class="tfv-card__footer">' . $footer . '</div>';
		}
		$html .= '</div>';

		if ( '' === $wrapper_attributes ) {
			$wrapper_attributes = 'class="wp-block-tfv-card tfv-card"';
		}
		return '<article ' . $wrapper_attributes . '>' . $html . '</article>';
	}

	/**
	 * Opening attributes for an interactive slider region.
	 *
	 * @param array $args { count, autoplay, delay, label, fade }.
	 * @return string HTML attributes (leading space included).
	 */
	public static function slider_attributes( $args ) {
		$context = array(
			'index'    => 0,
			'count'    => (int) $args['count'],
			'autoplay' => ! empty( $args['autoplay'] ),
			'delay'    => self::int( isset( $args['delay'] ) ? $args['delay'] : 5000, 2000, 20000, 5000 ),
			'fade'     => ! empty( $args['fade'] ),
			'playing'  => ! empty( $args['autoplay'] ),
			'atStart'  => true,
			'atEnd'    => (int) $args['count'] <= 1,
		);
		return ' data-wp-interactive="tfv/slider" data-wp-context=\'' . esc_attr( wp_json_encode( $context ) ) . '\' data-wp-init="callbacks.init" role="region" aria-roledescription="carousel" aria-label="' . esc_attr( isset( $args['label'] ) ? $args['label'] : __( 'Slider', 'tfv-dynamic-studio' ) ) . '"';
	}

	/**
	 * Attributes for the scrollable slider track.
	 *
	 * @return string
	 */
	public static function slider_track_attributes() {
		return ' data-wp-on--scroll="actions.onScroll" data-wp-on--keydown="actions.onKey" data-wp-on--touchstart="actions.touchStart" data-wp-on--touchend="actions.touchEnd" tabindex="0"';
	}

	/**
	 * Slider controls (previous/next, dots, autoplay toggle).
	 *
	 * @param array $args { count, arrows, dots, autoplay }.
	 * @return string
	 */
	public static function slider_controls( $args ) {
		$count = (int) $args['count'];
		if ( $count <= 1 ) {
			return '';
		}
		$html = '<div class="tfv-slider__controls">';
		if ( ! empty( $args['autoplay'] ) ) {
			$html .= '<button type="button" class="tfv-slider__button tfv-slider__toggle" data-wp-on--click="actions.toggle" data-wp-class--is-paused="!context.playing" aria-label="' . esc_attr__( 'Pause or resume automatic slide change', 'tfv-dynamic-studio' ) . '">' . self::icon( 'pause', 'tfv-icon--pause' ) . self::icon( 'play', 'tfv-icon--play' ) . '</button>';
		}
		if ( ! isset( $args['dots'] ) || $args['dots'] ) {
			$html .= '<div class="tfv-slider__dots">';
			for ( $i = 0; $i < $count; $i++ ) {
				/* translators: %d: slide number. */
				$label = sprintf( __( 'Go to slide %d', 'tfv-dynamic-studio' ), $i + 1 );
				$html .= '<button type="button" class="tfv-slider__dot' . ( 0 === $i ? ' is-active' : '' ) . '" data-wp-context=\'{"dot":' . $i . '}\' data-wp-on--click="actions.goToDot" data-wp-class--is-active="state.isActiveDot" aria-label="' . esc_attr( $label ) . '"></button>';
			}
			$html .= '</div>';
		}
		if ( ! isset( $args['arrows'] ) || $args['arrows'] ) {
			$html .= '<div class="tfv-slider__arrows">';
			$html .= '<button type="button" class="tfv-slider__button tfv-slider__prev" data-wp-on--click="actions.prev" data-wp-bind--disabled="context.atStart" disabled aria-label="' . esc_attr__( 'Previous slide', 'tfv-dynamic-studio' ) . '">' . self::icon( 'arrow-left' ) . '</button>';
			$html .= '<button type="button" class="tfv-slider__button tfv-slider__next" data-wp-on--click="actions.next" data-wp-bind--disabled="context.atEnd" aria-label="' . esc_attr__( 'Next slide', 'tfv-dynamic-studio' ) . '">' . self::icon( 'arrow-right' ) . '</button>';
			$html .= '</div>';
		}
		return $html . '</div>';
	}

	/**
	 * CSS custom properties for responsive column counts.
	 *
	 * @param array $attributes Block attributes.
	 * @param int   $fallback   Default desktop columns.
	 * @return array
	 */
	public static function column_vars( $attributes, $fallback = 3 ) {
		return array(
			'--tfv-cols'   => self::int( isset( $attributes['columns'] ) ? $attributes['columns'] : $fallback, 1, 6, $fallback ),
			'--tfv-cols-t' => self::int( isset( $attributes['columnsTablet'] ) ? $attributes['columnsTablet'] : 2, 1, 4, 2 ),
			'--tfv-cols-m' => self::int( isset( $attributes['columnsMobile'] ) ? $attributes['columnsMobile'] : 1, 1, 3, 1 ),
			'--tfv-gap'    => self::int( isset( $attributes['gap'] ) ? $attributes['gap'] : 28, 0, 80, 28 ) . 'px',
		);
	}

	/**
	 * Notice shown only to users who can edit, never to visitors.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	public static function editor_notice( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return '<p class="tfv-editor-notice">' . esc_html( $message ) . '</p>';
	}

	/**
	 * Renders one timeline step. Used by manual items and itinerary data.
	 *
	 * @param array  $data { label, title, text, image_id, image_url, image_alt, icon, open }.
	 * @param array  $ctx  { expandable, marker, group, title_tag }.
	 * @param string $wrapper_attributes Pre-built wrapper attributes or ''.
	 * @return string
	 */
	public static function timeline_item( $data, $ctx = array(), $wrapper_attributes = '' ) {
		$ctx = wp_parse_args(
			$ctx,
			array(
				'expandable' => false,
				'marker'     => 'number',
				'group'      => '',
				'title_tag'  => 'h3',
			)
		);

		$title = isset( $data['title'] ) ? self::inline( $data['title'] ) : '';
		$label = isset( $data['label'] ) ? self::inline( $data['label'] ) : '';
		$text  = isset( $data['text'] ) ? (string) $data['text'] : '';
		$text  = ! empty( $data['plain_text'] ) ? nl2br( esc_html( $text ) ) : self::inline( $text );
		$tag   = self::enum( $ctx['title_tag'], array( 'h2', 'h3', 'h4', 'p' ), 'h3' );
		$image = self::image(
			isset( $data['image_id'] ) ? $data['image_id'] : 0,
			isset( $data['image_url'] ) ? $data['image_url'] : '',
			isset( $data['image_alt'] ) ? $data['image_alt'] : '',
			array(
				'size'  => 'large',
				'sizes' => '(max-width: 781px) 100vw, 480px',
			)
		);

		if ( '' === trim( wp_strip_all_tags( $title . $text ) ) && '' === $image ) {
			return '';
		}

		$marker = '';
		if ( 'icon' === $ctx['marker'] ) {
			$marker = self::icon( isset( $data['icon'] ) && isset( self::icons()[ $data['icon'] ] ) ? $data['icon'] : 'pin' );
		}

		$head = '';
		if ( '' !== trim( wp_strip_all_tags( $label ) ) ) {
			$head .= '<span class="tfv-timeline__label">' . $label . '</span>';
		}
		if ( '' !== $title ) {
			$head .= '<' . $tag . ' class="tfv-timeline__title">' . $title . '</' . $tag . '>';
		}

		$body = '';
		if ( '' !== $image ) {
			$body .= '<div class="tfv-timeline__image">' . $image . '</div>';
		}
		if ( '' !== trim( wp_strip_all_tags( $text ) ) ) {
			$body .= '<p class="tfv-timeline__text">' . $text . '</p>';
		}

		if ( $ctx['expandable'] && '' !== $body ) {
			$content = '<details class="tfv-timeline__details"' . ( ! empty( $data['open'] ) ? ' open' : '' ) . ( $ctx['group'] ? ' name="' . esc_attr( $ctx['group'] ) . '"' : '' ) . '><summary class="tfv-timeline__summary"><span class="tfv-timeline__head">' . $head . '</span>' . self::icon( 'chevron-down', 'tfv-timeline__chevron' ) . '</summary><div class="tfv-timeline__body">' . $body . '</div></details>';
		} else {
			$content = '<div class="tfv-timeline__head">' . $head . '</div>' . ( '' !== $body ? '<div class="tfv-timeline__body">' . $body . '</div>' : '' );
		}

		if ( '' === $wrapper_attributes ) {
			$wrapper_attributes = 'class="wp-block-tfv-timeline-item tfv-timeline__item"';
		}
		return '<li ' . $wrapper_attributes . '><span class="tfv-timeline__marker" aria-hidden="true">' . $marker . '</span><div class="tfv-timeline__content">' . $content . '</div></li>';
	}

	/**
	 * Renders one testimonial. Returns '' when there is no quote, so empty
	 * placeholders never reach visitors.
	 *
	 * @param array  $data { quote, name, role, image_id, image_url, rating, plain }.
	 * @param array  $ctx  { show_rating, show_image }.
	 * @param string $wrapper_attributes Pre-built wrapper attributes or ''.
	 * @return string
	 */
	public static function testimonial( $data, $ctx = array(), $wrapper_attributes = '' ) {
		$ctx = wp_parse_args(
			$ctx,
			array(
				'show_rating' => true,
				'show_image'  => true,
			)
		);

		$quote = isset( $data['quote'] ) ? (string) $data['quote'] : '';
		$quote = ! empty( $data['plain'] ) ? nl2br( esc_html( trim( wp_strip_all_tags( $quote ) ) ) ) : self::inline( $quote );
		if ( '' === trim( wp_strip_all_tags( $quote ) ) ) {
			return '';
		}
		$name   = isset( $data['name'] ) ? trim( wp_strip_all_tags( (string) $data['name'] ) ) : '';
		$role   = isset( $data['role'] ) ? trim( wp_strip_all_tags( (string) $data['role'] ) ) : '';
		$rating = self::int( isset( $data['rating'] ) ? $data['rating'] : 0, 0, 5, 0 );

		$html = '';
		if ( $ctx['show_rating'] && $rating > 0 ) {
			/* translators: %d: rating from 1 to 5. */
			$html .= '<div class="tfv-testimonial__rating" role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %d out of 5', 'tfv-dynamic-studio' ), $rating ) ) . '">';
			for ( $i = 1; $i <= 5; $i++ ) {
				$html .= self::icon( 'star', $i <= $rating ? 'is-filled' : 'is-empty' );
			}
			$html .= '</div>';
		}
		$html .= '<blockquote class="tfv-testimonial__quote"><p>' . $quote . '</p></blockquote>';

		if ( '' !== $name || '' !== $role ) {
			$image = '';
			if ( $ctx['show_image'] ) {
				$image = self::image(
					isset( $data['image_id'] ) ? $data['image_id'] : 0,
					isset( $data['image_url'] ) ? $data['image_url'] : '',
					'',
					array(
						'size'  => 'thumbnail',
						'sizes' => '56px',
						'class' => 'tfv-testimonial__photo',
					)
				);
			}
			$html .= '<figcaption class="tfv-testimonial__author">' . $image . '<span class="tfv-testimonial__meta">';
			if ( '' !== $name ) {
				$html .= '<span class="tfv-testimonial__name">' . esc_html( $name ) . '</span>';
			}
			if ( '' !== $role ) {
				$html .= '<span class="tfv-testimonial__role">' . esc_html( $role ) . '</span>';
			}
			$html .= '</span></figcaption>';
		}

		if ( '' === $wrapper_attributes ) {
			$wrapper_attributes = 'class="wp-block-tfv-testimonial tfv-testimonial"';
		}
		return '<figure ' . $wrapper_attributes . '>' . $html . '</figure>';
	}
}
