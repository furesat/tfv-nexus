<?php
/**
 * Serialized block markup builder.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Generates block markup that the editor accepts without validation errors.
 *
 * TFV blocks are fully dynamic (attributes only), so their markup is trivial.
 * For the handful of core blocks used by the design library the exact saved
 * HTML is produced here in one place; tests/e2e validates every pattern in
 * the real editor.
 */
final class Markup {

	/**
	 * Serializes any block from a name, attributes and inner markup.
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Attributes.
	 * @param string $inner Inner markup ('' = self-closing).
	 * @return string
	 */
	public static function block( $name, $attrs = array(), $inner = '' ) {
		$name = 0 === strpos( $name, 'core/' ) ? substr( $name, 5 ) : $name;
		$json = $attrs ? ' ' . self::json( $attrs ) : '';
		if ( '' === $inner ) {
			return '<!-- wp:' . $name . $json . ' /-->';
		}
		return '<!-- wp:' . $name . $json . " -->\n" . $inner . "\n<!-- /wp:" . $name . ' -->';
	}

	/**
	 * Encodes attributes the same way serialize_block_attributes() does.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public static function json( $attrs ) {
		return serialize_block_attributes( $attrs );
	}

	/**
	 * Class attribute helper.
	 *
	 * @param array $classes Classes.
	 * @return string
	 */
	private static function cls( $classes ) {
		return esc_attr( implode( ' ', array_filter( $classes ) ) );
	}

	/**
	 * Core heading.
	 *
	 * @param string $text  Inline HTML.
	 * @param int    $level Heading level.
	 * @param string $class_name Extra class (block style).
	 * @param string $text_align WordPress-native text alignment (optional).
	 * @param array  $typography Native typography attributes.
	 * @param array  $responsive TFV responsive settings.
	 * @return string
	 */
	public static function heading( $text, $level = 2, $class_name = '', $text_align = '', $typography = array(), $responsive = array() ) {
		$attrs = array();
		if ( 2 !== $level ) {
			$attrs['level'] = $level;
		}
		if ( $class_name ) {
			$attrs['className'] = $class_name;
		}
		$family     = isset( $typography['fontFamily'] ) ? $typography['fontFamily'] : '';
		$font_class = '';
		if ( in_array( $family, array( 'tfv-font-playfair-display', 'tfv-font-dm-sans', 'tfv-font-barlow-condensed' ), true ) ) {
			$attrs['fontFamily'] = $family;
			$font_class          = 'has-' . $family . '-font-family';
		}
		unset( $typography['fontFamily'] );
		$align_class = '';
		if ( in_array( $text_align, array( 'left', 'center', 'right' ), true ) ) {
			$attrs['textAlign'] = $text_align;
			$align_class        = 'has-text-align-' . $text_align;
		}
		if ( $responsive ) {
			$attrs['tfvResponsive'] = $responsive;
		}
		$css = self::native_typography_css( $typography );
		if ( $css ) {
			$attrs['style'] = array( 'typography' => $typography );
		}
		return self::block( 'heading', $attrs, sprintf( '<h%1$d class="%2$s"%4$s>%3$s</h%1$d>', $level, self::cls( array( 'wp-block-heading', $class_name, $font_class, $align_class ) ), $text, $css ? ' style="' . esc_attr( $css ) . '"' : '' ) );
	}

	/**
	 * Core paragraph.
	 *
	 * @param string $text  Inline HTML.
	 * @param string $class_name Extra class (block style).
	 * @param string $text_align WordPress-native text alignment (optional).
	 * @param array  $typography Native typography attributes.
	 * @param array  $responsive TFV responsive controls.
	 * @return string
	 */
	public static function paragraph( $text, $class_name = '', $text_align = '', $typography = array(), $responsive = array() ) {
		$attrs   = $class_name ? array( 'className' => $class_name ) : array();
		$classes = array( $class_name );
		$family  = isset( $typography['fontFamily'] ) ? $typography['fontFamily'] : '';
		if ( in_array( $family, array( 'tfv-font-playfair-display', 'tfv-font-dm-sans', 'tfv-font-barlow-condensed' ), true ) ) {
			$attrs['fontFamily'] = $family;
			$classes[]           = 'has-' . $family . '-font-family';
		}
		unset( $typography['fontFamily'] );
		if ( in_array( $text_align, array( 'left', 'center', 'right' ), true ) ) {
			$attrs['textAlign'] = $text_align;
			$classes[]          = 'has-text-align-' . $text_align;
		}
		if ( $responsive ) {
			$attrs['tfvResponsive'] = $responsive;
		}
		$css = self::native_typography_css( $typography );
		if ( $css ) {
			$attrs['style'] = array( 'typography' => $typography );
		}
		return self::block( 'paragraph', $attrs, '<p' . ( array_filter( $classes ) ? ' class="' . self::cls( $classes ) . '"' : '' ) . ( $css ? ' style="' . esc_attr( $css ) . '"' : '' ) . '>' . $text . '</p>' );
	}

	/**
	 * Produce WordPress-native CSS only from validated typography values.
	 *
	 * @param array $style Supported fontSize and lineHeight attributes.
	 * @return string Inline CSS in the order Gutenberg serializes it.
	 */
	private static function native_typography_css( $style ) {
		$css = array();
		if ( ! empty( $style['fontSize'] ) && preg_match( '/^[0-9]{1,3}(?:\.[0-9]{1,3})?(?:px|rem|em)$/i', $style['fontSize'] ) ) {
			$css[] = 'font-size:' . $style['fontSize'];
		}
		if ( ! empty( $style['lineHeight'] ) && preg_match( '/^[0-9](?:\.[0-9]{1,2})?$/', $style['lineHeight'] ) ) {
			$css[] = 'line-height:' . $style['lineHeight'];
		}
		if ( ! empty( $style['fontWeight'] ) && preg_match( '/^(400|500|600|700|800)$/', $style['fontWeight'] ) ) {
			$css[] = 'font-weight:' . $style['fontWeight'];
		}
		if ( ! empty( $style['letterSpacing'] ) && preg_match( '/^-?(?:0|[0-9]{1,2})(?:\\.[0-9]{1,3})?(?:px|em)$/', $style['letterSpacing'] ) ) {
			$css[] = 'letter-spacing:' . $style['letterSpacing'];
		}
		if ( ! empty( $style['fontStyle'] ) && in_array( $style['fontStyle'], array( 'normal', 'italic' ), true ) ) {
			$css[] = 'font-style:' . $style['fontStyle'];
		}
		return implode( ';', $css );
	}

	/**
	 * Core group.
	 *
	 * @param string $inner Inner markup.
	 * @param array  $args  { class, align, tag, layout, anchor }.
	 * @return string
	 */
	public static function group( $inner, $args = array() ) {
		$args  = wp_parse_args(
			$args,
			array(
				'class'  => '',
				'align'  => '',
				'tag'    => 'div',
				'layout' => array( 'type' => 'constrained' ),
				'anchor' => '',
			)
		);
		$attrs = array();
		if ( 'div' !== $args['tag'] ) {
			$attrs['tagName'] = $args['tag'];
		}
		if ( $args['align'] ) {
			$attrs['align'] = $args['align'];
		}
		if ( $args['class'] ) {
			$attrs['className'] = $args['class'];
		}
		$attrs['layout'] = $args['layout'];
		if ( $args['anchor'] ) {
			$attrs['anchor'] = $args['anchor'];
		}
		$html = sprintf(
			'<%1$s%2$s class="%3$s">%4$s</%1$s>',
			$args['tag'],
			$args['anchor'] ? ' id="' . esc_attr( $args['anchor'] ) . '"' : '',
			self::cls( array( 'wp-block-group', $args['align'] ? 'align' . $args['align'] : '', $args['class'] ) ),
			$inner
		);
		return self::block( 'group', $attrs, $html );
	}

	/**
	 * Core columns.
	 *
	 * @param array $columns List of column inner markup, or [ 'width' => '40%', 'content' => … ].
	 * @param array $args    { align, valign, class }.
	 * @return string
	 */
	public static function columns( $columns, $args = array() ) {
		$args  = wp_parse_args(
			$args,
			array(
				'align'  => 'wide',
				'valign' => '',
				'class'  => '',
			)
		);
		$inner = '';
		foreach ( $columns as $column ) {
			$content = is_array( $column ) ? $column['content'] : $column;
			$width   = is_array( $column ) && ! empty( $column['width'] ) ? $column['width'] : '';
			$attrs   = array();
			if ( $args['valign'] ) {
				$attrs['verticalAlignment'] = $args['valign'];
			}
			if ( $width ) {
				$attrs['width'] = $width;
			}
			$inner .= self::block(
				'column',
				$attrs,
				sprintf(
					'<div class="%1$s"%2$s>%3$s</div>',
					self::cls( array( 'wp-block-column', $args['valign'] ? 'is-vertically-aligned-' . $args['valign'] : '' ) ),
					$width ? ' style="flex-basis:' . esc_attr( $width ) . '"' : '',
					$content
				)
			);
		}
		$attrs = array();
		if ( $args['valign'] ) {
			$attrs['verticalAlignment'] = $args['valign'];
		}
		if ( $args['align'] ) {
			$attrs['align'] = $args['align'];
		}
		if ( $args['class'] ) {
			$attrs['className'] = $args['class'];
		}
		return self::block(
			'columns',
			$attrs,
			'<div class="' . self::cls( array( 'wp-block-columns', $args['align'] ? 'align' . $args['align'] : '', $args['valign'] ? 'are-vertically-aligned-' . $args['valign'] : '', $args['class'] ) ) . '">' . $inner . '</div>'
		);
	}

	/**
	 * Core buttons.
	 *
	 * @param array $buttons List of { text, url, outline }.
	 * @return string
	 */
	public static function buttons( $buttons ) {
		$inner = '';
		foreach ( $buttons as $button ) {
			$outline = ! empty( $button['outline'] );
			$inner  .= self::block(
				'button',
				$outline ? array( 'className' => 'is-style-outline' ) : array(),
				'<div class="' . self::cls( array( 'wp-block-button', $outline ? 'is-style-outline' : '' ) ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $button['url'] ) . '">' . $button['text'] . '</a></div>'
			);
		}
		return self::block( 'buttons', array(), '<div class="wp-block-buttons">' . $inner . '</div>' );
	}

	/**
	 * Core image.
	 *
	 * @param string $url   Image URL.
	 * @param string $alt   Alt text.
	 * @param int    $id    Attachment ID (0 = external/bundled image).
	 * @param string $class_name Extra class.
	 * @param string $caption Caption text.
	 * @param string $caption_style Overlay or normal caption display.
	 * @return string
	 */
	public static function image( $url, $alt = '', $id = 0, $class_name = 'is-style-tfv-frame', $caption = '', $caption_style = '' ) {
		$attrs = array();
		if ( $id ) {
			$attrs['id'] = (int) $id;
		}
		$attrs['sizeSlug']        = 'large';
		$attrs['linkDestination'] = 'none';
		if ( $class_name ) {
			$attrs['className'] = $class_name;
		}
		if ( $caption_style && 'overlay' !== $caption_style && 'below' !== $caption_style ) {
			return '';
		}
		$figcaption = '' !== $caption ? '<figcaption class="wp-element-caption">' . wp_kses_post( $caption ) . '</figcaption>' : '';
		return self::block(
			'image',
			$attrs,
			'<figure class="' . self::cls( array( 'wp-block-image', 'size-large', $class_name ) ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"' . ( $id ? ' class="wp-image-' . (int) $id . '"' : '' ) . '/>' . $figcaption . '</figure>'
		);
	}

	/**
	 * Core details (FAQ entry).
	 *
	 * @param string $summary Question.
	 * @param string $answer  Answer (inline HTML).
	 * @return string
	 */
	public static function details( $summary, $answer ) {
		return self::block(
			'details',
			array( 'className' => 'is-style-tfv-faq' ),
			'<details class="wp-block-details is-style-tfv-faq"><summary>' . $summary . '</summary>' . self::paragraph( $answer ) . '</details>'
		);
	}

	/**
	 * Core list.
	 *
	 * @param array $items Inline HTML items.
	 * @return string
	 */
	public static function bullets( $items ) {
		$inner = '';
		foreach ( $items as $item ) {
			$inner .= self::block( 'list-item', array(), '<li>' . $item . '</li>' );
		}
		return self::block( 'list', array(), '<ul class="wp-block-list">' . $inner . '</ul>' );
	}

	/**
	 * Core spacer.
	 *
	 * @param string $height CSS height.
	 * @return string
	 */
	public static function spacer( $height = '40px' ) {
		return self::block( 'spacer', array( 'height' => $height ), '<div style="height:' . esc_attr( $height ) . '" aria-hidden="true" class="wp-block-spacer"></div>' );
	}

	/**
	 * A section intro: eyebrow, display heading and optional lead text.
	 *
	 * @param string $eyebrow Eyebrow text.
	 * @param string $heading Heading (inline HTML).
	 * @param string $lead    Lead text.
	 * @param int    $level   Heading level.
	 * @return string
	 */
	public static function intro( $eyebrow, $heading, $lead = '', $level = 2 ) {
		$out = '';
		if ( '' !== $eyebrow ) {
			$out .= self::paragraph( $eyebrow, 'is-style-tfv-eyebrow' ) . "\n\n";
		}
		$out .= self::heading( $heading, $level, 'is-style-tfv-display' );
		if ( '' !== $lead ) {
			$out .= "\n\n" . self::paragraph( $lead, 'is-style-tfv-lead' );
		}
		return self::group(
			$out,
			array(
				'align'  => 'wide',
				'class'  => 'tfv-intro',
				'layout' => array( 'type' => 'default' ),
			)
		);
	}

	/**
	 * A full-width section wrapper using one of the TFV section styles.
	 *
	 * @param string $inner Inner markup.
	 * @param string $style Section style: '', 'alt' or 'dark'.
	 * @param string $anchor Optional anchor.
	 * @return string
	 */
	public static function section( $inner, $style = '', $anchor = '' ) {
		return self::group(
			$inner,
			array(
				'tag'    => 'section',
				'align'  => 'full',
				'class'  => 'is-style-tfv-section' . ( $style ? '-' . $style : '' ),
				'anchor' => $anchor,
				'layout' => array( 'type' => 'constrained' ),
			)
		);
	}
}
