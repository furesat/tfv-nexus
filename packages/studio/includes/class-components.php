<?php
/**
 * Server-side rendering of the component library.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

// phpcs:disable Squiz.Commenting.FunctionComment.MissingParamTag -- every render method has the standard render_callback signature ( array $a attributes, string $content inner blocks, WP_Block $block ), documented once on the class.

/**
 * Each method is a block render_callback: ( $a, $content, $block ) => HTML.
 * All output is escaped here; markup works without JavaScript and is
 * progressively enhanced by assets/js/ui.js.
 */
final class Components {

	/**
	 * Wrapper attributes plus enqueue of the UI script when needed.
	 *
	 * @param string $classes Classes.
	 * @param array  $style   CSS properties.
	 * @param array  $extra   Extra attributes.
	 * @param bool   $script  Whether the block needs ui.js.
	 * @return string
	 */
	private static function wrap( $classes, $style = array(), $extra = array(), $script = false ) {
		if ( $script ) {
			wp_enqueue_script( 'tfv-studio-ui' );
		}
		$args = array( 'class' => $classes ) + $extra;
		$css  = Render::style( $style );
		if ( '' !== $css ) {
			$args['style'] = $css;
		}
		return get_block_wrapper_attributes( $args );
	}

	/**
	 * Attribute getter with fallback.
	 *
	 * @param array  $a        Attributes.
	 * @param string $key      Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	private static function get( $a, $key, $fallback = '' ) {
		return isset( $a[ $key ] ) ? $a[ $key ] : $fallback;
	}

	/**
	 * Plain text of an attribute.
	 *
	 * @param array  $a   Attributes.
	 * @param string $key Key.
	 * @return string
	 */
	private static function text( $a, $key ) {
		return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? trim( wp_strip_all_tags( (string) $a[ $key ] ) ) : '';
	}

	/**
	 * Heading tag from a whitelist.
	 *
	 * @param mixed $tag Tag.
	 * @return string
	 */
	private static function tag( $tag ) {
		return Render::enum( $tag, array( 'h2', 'h3', 'h4', 'p' ), 'h3' );
	}

	/** Accordion. */
	public static function render_accordion( $a, $content, $block ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		// Native exclusive accordions need one shared name per accordion.
		$name    = self::get( $a, 'exclusive', false ) ? ' name="' . esc_attr( wp_unique_id( 'tfv-acc-' ) ) . '"' : '';
		$content = str_replace( ' data-tfv-acc', $name, $content );
		$schema  = '';
		if ( self::get( $a, 'faqSchema', false ) ) {
			$items = array();
			foreach ( $block->inner_blocks as $inner ) {
				$question = isset( $inner->attributes['title'] ) ? trim( wp_strip_all_tags( $inner->attributes['title'] ) ) : '';
				$answer   = '';
				foreach ( $inner->inner_blocks as $part ) {
					$answer .= ' ' . wp_strip_all_tags( $part->render() );
				}
				$answer = trim( preg_replace( '/\s+/', ' ', $answer ) );
				if ( '' !== $question && '' !== $answer ) {
					$items[] = array(
						'@type'          => 'Question',
						'name'           => $question,
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $answer,
						),
					);
				}
			}
			if ( $items ) {
				$schema = '<script type="application/ld+json">' . wp_json_encode(
					array(
						'@context'   => 'https://schema.org',
						'@type'      => 'FAQPage',
						'mainEntity' => $items,
					),
					JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
				) . '</script>';
			}
		}
		return '<div ' . self::wrap( 'tfv-accordion tfv-accordion--' . Render::enum( self::get( $a, 'variant' ), array( 'lines', 'cards' ), 'lines' ) ) . '>' . $content . '</div>' . $schema;
	}

	/** Accordion item. */
	public static function render_accordion_item( $a, $content, $block ) {
		$title = Render::inline( self::get( $a, 'title' ) );
		if ( '' === trim( wp_strip_all_tags( $title ) ) && '' === trim( $content ) ) {
			return '';
		}
		$tag = self::tag( isset( $block->context['tfv/accordion/titleTag'] ) ? $block->context['tfv/accordion/titleTag'] : 'h3' );
		return '<details ' . self::wrap( 'tfv-accordion__item' ) . ' data-tfv-acc' . ( self::get( $a, 'open', false ) ? ' open' : '' ) . '><summary class="tfv-accordion__summary"><' . $tag . ' class="tfv-accordion__title">' . $title . '</' . $tag . '>' . Render::icon( 'chevron-down', 'tfv-accordion__icon' ) . '</summary><div class="tfv-accordion__body">' . $content . '</div></details>';
	}

	/** Tabs. Enhancements attach ARIA and controls client-side; nested tabs are independent. */
	public static function render_tabs( $a, $content, $block ) {
		$titles = array();
		foreach ( $block->inner_blocks as $inner ) {
			$titles[] = isset( $inner->attributes['title'] ) ? Render::inline( $inner->attributes['title'] ) : '';
		}
		if ( ! $titles || '' === trim( $content ) ) {
			return '';
		}
		$list = '<div class="tfv-tabs__list">';
		foreach ( $titles as $i => $title ) {
			/* translators: %d: tab number. */
			$label = '' !== trim( wp_strip_all_tags( $title ) ) ? $title : esc_html( sprintf( __( 'Tab %d', 'tfv-dynamic-studio' ), $i + 1 ) );
			$list .= '<button type="button" class="tfv-tabs__tab' . ( 0 === $i ? ' is-active' : '' ) . '" data-tfv-tab-button>' . $label . '</button>';
		}
		$list .= '</div>';
		return '<div ' . self::wrap( 'tfv-tabs tfv-tabs--' . Render::enum( self::get( $a, 'variant' ), array( 'underline', 'pills' ), 'underline' ) . ' is-tabs-' . Render::enum( self::get( $a, 'tabsAlign' ), array( 'left', 'center' ), 'left' ), array(), array( 'data-tfv-tabs' => '' ), true ) . '>' . $list . '<div class="tfv-tabs__panels">' . $content . '</div></div>';
	}

	/** Tab. */
	public static function render_tab( $a, $content ) {
		$title = Render::inline( self::get( $a, 'title' ) );
		return '<div ' . self::wrap( 'tfv-tabs__panel' ) . ' data-tfv-tab-panel><p class="tfv-tabs__panel-title">' . $title . '</p>' . $content . '</div>';
	}

	/** Modal. */
	public static function render_modal( $a, $content ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		$id    = wp_unique_id( 'tfv-modal-' );
		$title = self::text( $a, 'title' );
		$label = Render::inline( self::get( $a, 'buttonText' ) );
		if ( '' === trim( wp_strip_all_tags( $label ) ) ) {
			$label = esc_html__( 'Open', 'tfv-dynamic-studio' );
		}
		$auto    = Render::int( self::get( $a, 'autoOpen', 0 ), 0, 120, 0 );
		$button  = self::get( $a, 'hideButton', false ) && $auto > 0 ? '' : '<a class="tfv-button tfv-button--' . Render::enum( self::get( $a, 'variant' ), array( 'primary', 'secondary', 'ghost', 'link' ), 'primary' ) . '" href="#' . esc_attr( $id ) . '" role="button" aria-haspopup="dialog" data-tfv-modal-open="' . esc_attr( $id ) . '">' . $label . '</a>';
		$dialog  = '<dialog id="' . esc_attr( $id ) . '" class="tfv-modal tfv-modal--' . Render::enum( self::get( $a, 'size' ), array( 's', 'm', 'l' ), 'm' ) . '"' . ( '' !== $title ? ' aria-labelledby="' . esc_attr( $id ) . '-title"' : ' aria-label="' . esc_attr( wp_strip_all_tags( $label ) ) . '"' ) . ( $auto > 0 ? ' data-tfv-modal-auto="' . $auto . '" data-tfv-modal-once="' . ( self::get( $a, 'oncePerSession', true ) ? '1' : '0' ) . '"' : '' ) . '>';
		$dialog .= '<form method="dialog" class="tfv-modal__bar">' . ( '' !== $title ? '<p class="tfv-modal__title" id="' . esc_attr( $id ) . '-title">' . esc_html( $title ) . '</p>' : '<span></span>' ) . '<button type="submit" class="tfv-modal__close" aria-label="' . esc_attr__( 'Close', 'tfv-dynamic-studio' ) . '">' . Render::icon( 'close' ) . '</button></form>';
		$dialog .= '<div class="tfv-modal__body">' . $content . '</div></dialog>';
		return '<div ' . self::wrap( 'tfv-modal-trigger', array(), array(), true ) . '>' . $button . $dialog . '<noscript><div class="tfv-modal__noscript">' . $content . '</div></noscript></div>';
	}

	/** Counter. */
	public static function render_counter( $a ) {
		$value = is_numeric( self::get( $a, 'value', 0 ) ) ? (float) $a['value'] : 0;
		$label = Render::inline( self::get( $a, 'label' ) );
		$dec   = floor( $value ) === $value ? 0 : 1;
		return '<div ' . self::wrap( 'tfv-counter is-align-' . Render::enum( self::get( $a, 'align' ), array( 'left', 'center' ), 'left' ), array(), array(), true ) . '><p class="tfv-counter__number">' . esc_html( self::text( $a, 'prefix' ) ) . '<span data-tfv-count="' . esc_attr( (string) $value ) . '" data-tfv-decimals="' . $dec . '" data-tfv-duration="' . Render::int( self::get( $a, 'duration', 1600 ), 400, 5000, 1600 ) . '">' . esc_html( number_format_i18n( $value, $dec ) ) . '</span>' . esc_html( self::text( $a, 'suffix' ) ) . '</p>' . ( '' !== trim( wp_strip_all_tags( $label ) ) ? '<p class="tfv-counter__label">' . $label . '</p>' : '' ) . '</div>';
	}

	/** Pricing table. */
	public static function render_pricing( $a, $content ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		return '<div ' . self::wrap( 'tfv-pricing tfv-grid', Render::column_vars( $a, 3 ) ) . ' data-tfv-stagger-target>' . $content . '</div>';
	}

	/** Pricing plan. */
	public static function render_pricing_plan( $a ) {
		$name = Render::inline( self::get( $a, 'name' ) );
		if ( '' === trim( wp_strip_all_tags( $name ) ) && '' === self::text( $a, 'price' ) ) {
			return '';
		}
		$html = '';
		if ( '' !== self::text( $a, 'badge' ) ) {
			$html .= '<span class="tfv-plan__badge">' . esc_html( self::text( $a, 'badge' ) ) . '</span>';
		}
		$html .= '<h3 class="tfv-plan__name">' . $name . '</h3>';
		if ( '' !== self::text( $a, 'price' ) ) {
			$html .= '<p class="tfv-plan__price"><span class="tfv-plan__amount">' . esc_html( self::text( $a, 'price' ) ) . '</span>' . ( '' !== self::text( $a, 'period' ) ? ' <span class="tfv-plan__period">' . esc_html( self::text( $a, 'period' ) ) . '</span>' : '' ) . '</p>';
		}
		if ( '' !== self::text( $a, 'description' ) ) {
			$html .= '<p class="tfv-plan__text">' . Render::inline( $a['description'] ) . '</p>';
		}
		$features = '';
		foreach ( (array) self::get( $a, 'features', array() ) as $feature ) {
			$feature = is_scalar( $feature ) ? trim( wp_strip_all_tags( (string) $feature ) ) : '';
			if ( '' !== $feature ) {
				$features .= '<li>' . Render::icon( 'check' ) . '<span>' . esc_html( $feature ) . '</span></li>';
			}
		}
		if ( '' !== $features ) {
			$html .= '<ul class="tfv-plan__features">' . $features . '</ul>';
		}
		$html .= Render::button(
			array(
				'text'    => self::get( $a, 'buttonText' ),
				'url'     => self::get( $a, 'buttonUrl' ),
				'variant' => self::get( $a, 'featured', false ) ? 'primary' : 'secondary',
			)
		);
		return '<article ' . self::wrap( 'tfv-plan' . ( self::get( $a, 'featured', false ) ? ' is-featured' : '' ) ) . '>' . $html . '</article>';
	}

	/** Before / after. */
	public static function render_before_after( $a ) {
		$args   = array(
			'size'  => 'large',
			'sizes' => '(max-width: 781px) 100vw, 1200px',
		);
		$before = Render::image( self::get( $a, 'beforeId', 0 ), self::get( $a, 'beforeUrl' ), '', $args );
		$after  = Render::image( self::get( $a, 'afterId', 0 ), self::get( $a, 'afterUrl' ), self::text( $a, 'alt' ), $args );
		if ( '' === $before || '' === $after ) {
			return Render::editor_notice( __( 'Before / After: please choose both images.', 'tfv-dynamic-studio' ) );
		}
		$start = Render::int( self::get( $a, 'start', 50 ), 5, 95, 50 );
		$html  = '<div class="tfv-compare__after">' . $after . '</div><div class="tfv-compare__before" aria-hidden="true">' . $before . '</div><span class="tfv-compare__handle" aria-hidden="true"></span>';
		if ( '' !== self::text( $a, 'beforeLabel' ) ) {
			$html .= '<span class="tfv-compare__label tfv-compare__label--before">' . esc_html( self::text( $a, 'beforeLabel' ) ) . '</span>';
		}
		if ( '' !== self::text( $a, 'afterLabel' ) ) {
			$html .= '<span class="tfv-compare__label tfv-compare__label--after">' . esc_html( self::text( $a, 'afterLabel' ) ) . '</span>';
		}
		$html .= '<input class="tfv-compare__range" type="range" min="0" max="100" value="' . $start . '" aria-label="' . esc_attr__( 'Move the divider between the before and the after image', 'tfv-dynamic-studio' ) . '" data-tfv-compare>';
		return '<figure ' . self::wrap(
			'tfv-compare',
			array(
				'--tfv-pos'    => $start . '%',
				'aspect-ratio' => Render::ratio( self::get( $a, 'ratio' ), '16/9' ),
			),
			array(),
			true
		) . '>' . $html . '</figure>';
	}

	/** Hotspots. */
	public static function render_hotspots( $a ) {
		$image = Render::image(
			self::get( $a, 'imageId', 0 ),
			self::get( $a, 'imageUrl' ),
			self::text( $a, 'imageAlt' ),
			array(
				'size'  => 'full',
				'sizes' => '(max-width: 781px) 100vw, 1200px',
			)
		);
		if ( '' === $image ) {
			return Render::editor_notice( __( 'Hotspots: please choose an image.', 'tfv-dynamic-studio' ) );
		}
		$group = wp_unique_id( 'tfv-hotspots-' );
		$html  = $image;
		$n     = 0;
		foreach ( array_slice( (array) self::get( $a, 'points', array() ), 0, 20 ) as $point ) {
			if ( ! is_array( $point ) ) {
				continue;
			}
			$title = isset( $point['title'] ) ? trim( wp_strip_all_tags( (string) $point['title'] ) ) : '';
			$text  = isset( $point['text'] ) ? trim( wp_strip_all_tags( (string) $point['text'] ) ) : '';
			if ( '' === $title && '' === $text ) {
				continue;
			}
			++$n;
			$x = Render::int( isset( $point['x'] ) ? $point['x'] : 50, 0, 100, 50 );
			$y = Render::int( isset( $point['y'] ) ? $point['y'] : 50, 0, 100, 50 );
			/* translators: %d: point number. */
			$label = '' !== $title ? $title : sprintf( __( 'Point %d', 'tfv-dynamic-studio' ), $n );
			$html .= '<details class="tfv-hotspot' . ( $x > 60 ? ' is-left' : '' ) . ( $y > 60 ? ' is-up' : '' ) . '" name="' . esc_attr( $group ) . '" style="left:' . $x . '%;top:' . $y . '%"><summary aria-label="' . esc_attr( $label ) . '"><span aria-hidden="true">' . $n . '</span></summary><div class="tfv-hotspot__pop">' . ( '' !== $title ? '<strong>' . esc_html( $title ) . '</strong>' : '' ) . ( '' !== $text ? '<p>' . nl2br( esc_html( $text ) ) . '</p>' : '' ) . '</div></details>';
		}
		return '<figure ' . self::wrap( 'tfv-hotspots', array(), array(), true ) . '>' . $html . '</figure>';
	}

	/** Logos. */
	public static function render_logos( $a ) {
		$items = '';
		$count = 0;
		foreach ( array_slice( (array) self::get( $a, 'images', array() ), 0, 40 ) as $image ) {
			if ( ! is_array( $image ) ) {
				continue;
			}
			$img = Render::image(
				isset( $image['id'] ) ? $image['id'] : 0,
				isset( $image['url'] ) ? $image['url'] : '',
				isset( $image['alt'] ) ? (string) $image['alt'] : '',
				array(
					'size'  => 'medium',
					'sizes' => '200px',
				)
			);
			if ( '' !== $img ) {
				$items .= '<li class="tfv-logos__item">' . $img . '</li>';
				++$count;
			}
		}
		if ( 0 === $count ) {
			return Render::editor_notice( __( 'Logos: no logos selected yet.', 'tfv-dynamic-studio' ) );
		}
		$marquee = 'grid' !== self::get( $a, 'layout', 'marquee' ) && $count > 2;
		$style   = Render::column_vars( $a, 5 ) + array(
			'--tfv-logo-h'     => Render::int( self::get( $a, 'height', 48 ), 20, 140, 48 ) . 'px',
			'--tfv-logo-speed' => Render::int( self::get( $a, 'speed', 40 ), 10, 120, 40 ) . 's',
		);
		$inner   = $marquee
			? '<div class="tfv-logos__track"><ul class="tfv-logos__list">' . $items . '</ul><ul class="tfv-logos__list" aria-hidden="true">' . str_replace( 'alt="', 'alt="" data-alt="', $items ) . '</ul></div>'
			: '<ul class="tfv-logos__list tfv-grid">' . $items . '</ul>';
		return '<div ' . self::wrap( 'tfv-logos tfv-logos--' . ( $marquee ? 'marquee' : 'grid' ) . ( self::get( $a, 'grayscale', true ) ? ' is-grayscale' : '' ), $style ) . '>' . $inner . '</div>';
	}

	/** Advanced button. */
	public static function render_button( $a ) {
		$text = Render::inline( self::get( $a, 'text' ) );
		if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
			return '';
		}
		$icon  = Render::icon( (string) self::get( $a, 'icon' ) );
		$left  = 'left' === self::get( $a, 'iconPosition' );
		$inner = ( $left ? $icon : '' ) . '<span>' . $text . '</span>' . ( $left ? '' : $icon );
		$class = 'tfv-button tfv-button--' . Render::enum( self::get( $a, 'variant' ), array( 'primary', 'secondary', 'ghost', 'link' ), 'primary' ) . ' tfv-button--size-' . Render::enum( self::get( $a, 'size' ), array( 's', 'm', 'l' ), 'm' );
		$url   = esc_url( (string) self::get( $a, 'url' ) );
		$link  = '' !== $url
			? '<a class="' . $class . '" href="' . $url . '"' . ( self::get( $a, 'newTab', false ) ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . $inner . '</a>'
			: '<span class="' . $class . '">' . $inner . '</span>';
		return '<div ' . self::wrap( 'tfv-button-wrap is-align-' . Render::enum( self::get( $a, 'align' ), array( 'left', 'center', 'right' ), 'left' ) . ( self::get( $a, 'fullMobile', false ) ? ' is-full-mobile' : '' ) ) . '>' . $link . '</div>';
	}

	/** Icon box. */
	public static function render_icon_box( $a ) {
		$title = Render::inline( self::get( $a, 'title' ) );
		$text  = Render::inline( self::get( $a, 'text' ) );
		if ( '' === trim( wp_strip_all_tags( $title . $text ) ) ) {
			return '';
		}
		$tag  = self::tag( self::get( $a, 'titleTag' ) );
		$url  = esc_url( (string) self::get( $a, 'url' ) );
		$link = Render::inline( self::get( $a, 'linkText' ) );
		$html = '<span class="tfv-iconbox__icon" aria-hidden="true">' . Render::icon( (string) self::get( $a, 'icon', 'star' ) ) . '</span><div class="tfv-iconbox__body">';
		if ( '' !== trim( wp_strip_all_tags( $title ) ) ) {
			$html .= '<' . $tag . ' class="tfv-iconbox__title">' . ( '' !== $url && '' === trim( wp_strip_all_tags( $link ) ) ? '<a href="' . $url . '">' . $title . '</a>' : $title ) . '</' . $tag . '>';
		}
		if ( '' !== trim( wp_strip_all_tags( $text ) ) ) {
			$html .= '<p class="tfv-iconbox__text">' . $text . '</p>';
		}
		if ( '' !== $url && '' !== trim( wp_strip_all_tags( $link ) ) ) {
			$html .= '<a class="tfv-iconbox__link" href="' . $url . '"><span>' . $link . '</span>' . Render::icon( 'arrow-right' ) . '</a>';
		}
		return '<div ' . self::wrap( 'tfv-iconbox tfv-iconbox--' . Render::enum( self::get( $a, 'layout' ), array( 'top', 'left', 'center' ), 'top' ) . ' tfv-iconbox--icon-' . Render::enum( self::get( $a, 'iconStyle' ), array( 'plain', 'circle', 'filled' ), 'plain' ) ) . '>' . $html . '</div></div>';
	}

	/** Flip card. */
	public static function render_flip_card( $a ) {
		$front = Render::inline( self::get( $a, 'frontTitle' ) );
		$back  = Render::inline( self::get( $a, 'backTitle' ) );
		if ( '' === trim( wp_strip_all_tags( $front . $back . self::get( $a, 'backText' ) ) ) ) {
			return '';
		}
		$image = Render::image(
			self::get( $a, 'imageId', 0 ),
			self::get( $a, 'imageUrl' ),
			'',
			array(
				'size'  => 'large',
				'sizes' => '(max-width: 600px) 100vw, 480px',
			)
		);
		$html  = '<div class="tfv-flip__inner"><div class="tfv-flip__face tfv-flip__front' . ( $image ? ' has-image' : '' ) . '">' . $image . '<div class="tfv-flip__content"><h3 class="tfv-flip__title">' . $front . '</h3>' . ( '' !== self::text( $a, 'frontText' ) ? '<p>' . Render::inline( $a['frontText'] ) . '</p>' : '' ) . '</div></div>';
		$html .= '<div class="tfv-flip__face tfv-flip__back"><div class="tfv-flip__content">' . ( '' !== trim( wp_strip_all_tags( $back ) ) ? '<h3 class="tfv-flip__title">' . $back . '</h3>' : '' ) . ( '' !== self::text( $a, 'backText' ) ? '<p>' . Render::inline( $a['backText'] ) . '</p>' : '' ) . Render::button(
			array(
				'text'    => self::get( $a, 'buttonText' ),
				'url'     => self::get( $a, 'url' ),
				'variant' => 'secondary',
			)
		) . '</div></div></div>';
		return '<div ' . self::wrap( 'tfv-flip tfv-flip--' . Render::enum( self::get( $a, 'direction' ), array( 'horizontal', 'vertical' ), 'horizontal' ), array( '--tfv-flip-h' => Render::int( self::get( $a, 'height', 360 ), 200, 640, 360 ) . 'px' ), array( 'tabindex' => '0' ), true ) . ' data-tfv-flip>' . $html . '</div>';
	}

	/** Progress bars. */
	public static function render_progress( $a ) {
		$html = '';
		foreach ( array_slice( (array) self::get( $a, 'items', array() ), 0, 20 ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$label = isset( $item['label'] ) ? trim( wp_strip_all_tags( (string) $item['label'] ) ) : '';
			$value = Render::int( isset( $item['value'] ) ? $item['value'] : 0, 0, 100, 0 );
			if ( '' === $label ) {
				continue;
			}
			$html .= '<div class="tfv-progress__item"><div class="tfv-progress__head"><span>' . esc_html( $label ) . '</span>' . ( self::get( $a, 'showValue', true ) ? '<span class="tfv-progress__value">' . $value . '&nbsp;%</span>' : '' ) . '</div><div class="tfv-progress__bar" role="progressbar" aria-label="' . esc_attr( $label ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $value . '"><span style="width:' . $value . '%"></span></div></div>';
		}
		if ( '' === $html ) {
			return Render::editor_notice( __( 'Progress bars: add at least one bar.', 'tfv-dynamic-studio' ) );
		}
		return '<div ' . self::wrap( 'tfv-progress', array( '--tfv-progress-t' => Render::int( self::get( $a, 'thickness', 6 ), 2, 24, 6 ) . 'px' ), array( 'data-tfv-inview' => '' ), true ) . '>' . $html . '</div>';
	}

	/** Countdown. */
	public static function render_countdown( $a ) {
		$raw = self::text( $a, 'date' );
		$ts  = false;
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}(:\d{2})?)?$/', $raw ) ) {
			$date = date_create( $raw, wp_timezone() );
			$ts   = $date ? $date->getTimestamp() : false;
		}
		if ( ! $ts ) {
			return Render::editor_notice( __( 'Countdown: please choose a target date.', 'tfv-dynamic-studio' ) );
		}
		$expired = self::text( $a, 'expiredText' );
		$labels  = array(
			'd' => __( 'Days', 'tfv-dynamic-studio' ),
			'h' => __( 'Hours', 'tfv-dynamic-studio' ),
			'm' => __( 'Minutes', 'tfv-dynamic-studio' ),
			's' => __( 'Seconds', 'tfv-dynamic-studio' ),
		);
		if ( ! self::get( $a, 'showSeconds', true ) ) {
			unset( $labels['s'] );
		}
		$extra = array(
			'data-tfv-countdown' => gmdate( 'Y-m-d\TH:i:s\Z', $ts ),
			'data-tfv-labels'    => wp_json_encode( $labels ),
			'data-tfv-expired'   => $expired,
		);
		return '<div ' . self::wrap( 'tfv-countdown is-align-' . Render::enum( self::get( $a, 'align' ), array( 'left', 'center' ), 'left' ), array(), $extra, true ) . '><time class="tfv-countdown__fallback" datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '">' . esc_html( $ts < time() && '' !== $expired ? $expired : wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) ) . '</time></div>';
	}

	/** Map. */
	public static function render_map( $a ) {
		$lat  = is_numeric( self::get( $a, 'lat', null ) ) ? max( -85, min( 85, (float) $a['lat'] ) ) : 0;
		$lng  = is_numeric( self::get( $a, 'lng', null ) ) ? max( -180, min( 180, (float) $a['lng'] ) ) : 0;
		$zoom = Render::int( self::get( $a, 'zoom', 13 ), 3, 18, 13 );
		$span = 360 / pow( 2, $zoom ) * 1.4;
		$bbox = implode( ',', array( round( $lng - $span, 5 ), round( $lat - $span / 2, 5 ), round( $lng + $span, 5 ), round( $lat + $span / 2, 5 ) ) );
		$src  = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . rawurlencode( $lat . ',' . $lng );
		$link = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( (string) $lat ) . '&mlon=' . rawurlencode( (string) $lng ) . '#map=' . $zoom . '/' . $lat . '/' . $lng;
		$name = self::text( $a, 'title' );
		$note = '' !== self::text( $a, 'consentText' ) ? self::text( $a, 'consentText' ) : __( 'The map is loaded from OpenStreetMap. Your IP address is transmitted to OpenStreetMap when you load it.', 'tfv-dynamic-studio' );
		$btn  = '' !== self::text( $a, 'buttonText' ) ? self::text( $a, 'buttonText' ) : __( 'Load map', 'tfv-dynamic-studio' );
		$html = '<div class="tfv-map__placeholder">' . Render::icon( 'pin' ) . ( '' !== $name ? '<p class="tfv-map__title">' . esc_html( $name ) . '</p>' : '' ) . ( '' !== self::text( $a, 'address' ) ? '<p class="tfv-map__address">' . nl2br( esc_html( sanitize_textarea_field( (string) $a['address'] ) ) ) . '</p>' : '' ) . '<p class="tfv-map__note">' . esc_html( $note ) . '</p><div class="tfv-buttons"><button type="button" class="tfv-button tfv-button--primary" data-tfv-map="' . esc_url( $src ) . '" data-tfv-map-title="' . esc_attr( '' !== $name ? $name : __( 'Map', 'tfv-dynamic-studio' ) ) . '">' . esc_html( $btn ) . '</button><a class="tfv-button tfv-button--link" href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open in OpenStreetMap', 'tfv-dynamic-studio' ) . '</a></div></div>';
		return '<div ' . self::wrap( 'tfv-map', array( '--tfv-map-h' => Render::int( self::get( $a, 'height', 420 ), 200, 800, 420 ) . 'px' ), array(), true ) . '>' . $html . '</div>';
	}

	/** Slider. */
	public static function render_slider( $a, $content, $block ) {
		$count = count( $block->inner_blocks );
		if ( 0 === $count || '' === trim( $content ) ) {
			return '';
		}
		wp_enqueue_script_module( '@tfv-studio/slider' );
		$px      = Render::int( self::get( $a, 'minHeight', 420 ), 0, 900, 420 );
		$vh      = Render::int( self::get( $a, 'heightVh', 0 ), 0, 100, 0 );
		$style   = Render::column_vars( $a, 1 ) + array( '--tfv-slide-h' => $vh ? 'max(' . $px . 'px, ' . $vh . 'svh)' : $px . 'px' );
		$overlay = 'overlay' === self::get( $a, 'controlsOn', 'below' );
		return '<div ' . self::wrap( 'tfv-slides' . ( $overlay ? ' tfv-slides--overlay' : '' ), $style ) . '><div class="tfv-slider"' . Render::slider_attributes(
			array(
				'count'    => $count,
				'autoplay' => self::get( $a, 'autoplay', false ),
				'delay'    => self::get( $a, 'autoplayDelay', 6000 ),
				'label'    => __( 'Slider', 'tfv-dynamic-studio' ),
			)
		) . '><div class="tfv-slider__track"' . Render::slider_track_attributes() . '>' . $content . '</div>' . Render::slider_controls(
			array(
				'count'    => $count,
				'arrows'   => self::get( $a, 'showArrows', true ),
				'dots'     => self::get( $a, 'showDots', true ),
				'autoplay' => self::get( $a, 'autoplay', false ),
			)
		) . '</div></div>';
	}

	/** Slide. */
	public static function render_slide( $a, $content ) {
		$image = Render::image(
			self::get( $a, 'imageId', 0 ),
			self::get( $a, 'imageUrl' ),
			'',
			array(
				'size'  => 'full',
				'sizes' => '100vw',
			)
		);
		return '<div ' . self::wrap( 'tfv-slide is-valign-' . Render::enum( self::get( $a, 'valign' ), array( 'top', 'center', 'bottom' ), 'center' ) . ( $image ? ' has-image is-tone-' . Render::enum( self::get( $a, 'tone' ), array( 'light', 'dark' ), 'light' ) : '' ), array( '--tfv-slide-o' => Render::int( self::get( $a, 'overlay', 40 ), 0, 90, 40 ) / 100 ) ) . '>' . ( $image ? '<div class="tfv-slide__media" aria-hidden="true">' . $image . '</div>' : '' ) . '<div class="tfv-slide__content">' . $content . '</div></div>';
	}

	/** Sticky. */
	public static function render_sticky( $a, $content ) {
		return '<div ' . self::wrap( 'tfv-sticky' . ( self::get( $a, 'desktopOnly', true ) ? ' is-desktop-only' : '' ), array( '--tfv-sticky-top' => Render::int( self::get( $a, 'offset', 32 ), 0, 240, 32 ) . 'px' ) ) . '>' . $content . '</div>';
	}

	/** Content toggle. */
	public static function render_toggle( $a, $content ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		$label_a = '' !== self::text( $a, 'labelA' ) ? self::text( $a, 'labelA' ) : __( 'Option A', 'tfv-dynamic-studio' );
		$label_b = '' !== self::text( $a, 'labelB' ) ? self::text( $a, 'labelB' ) : __( 'Option B', 'tfv-dynamic-studio' );
		$uid     = wp_unique_id( 'tfv-toggle-' );
		$head    = '<div class="tfv-toggle__head"><span id="' . esc_attr( $uid ) . '-a">' . esc_html( $label_a ) . '</span><button type="button" class="tfv-toggle__switch" role="switch" aria-checked="false" aria-labelledby="' . esc_attr( $uid ) . '-b" data-tfv-toggle><span></span></button><span id="' . esc_attr( $uid ) . '-b">' . esc_html( $label_b ) . '</span></div>';
		return '<div ' . self::wrap( 'tfv-toggle', array(), array(), true ) . '>' . $head . '<div class="tfv-toggle__panes">' . $content . '</div></div>';
	}

	/** Toggle pane. */
	public static function render_toggle_pane( $a, $content ) {
		unset( $a );
		return '<div ' . self::wrap( 'tfv-toggle__pane' ) . '>' . $content . '</div>';
	}

	/** Container. */
	public static function render_container( $a, $content ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		$tag    = Render::enum( self::get( $a, 'tagName' ), array( 'div', 'section', 'aside' ), 'div' );
		$layout = Render::enum( self::get( $a, 'layout' ), array( 'grid', 'row', 'stack' ), 'grid' );
		$style  = Render::column_vars( $a, 3 ) + array(
			'--tfv-valign'  => Render::enum( self::get( $a, 'valign' ), array( 'stretch', 'start', 'center', 'end' ), 'stretch' ),
			'--tfv-justify' => Render::enum( self::get( $a, 'justify' ), array( 'start', 'center', 'end', 'space-between' ), 'start' ),
		);
		return '<' . $tag . ' ' . self::wrap( 'tfv-container tfv-container--' . $layout . ( 'grid' === $layout ? ' tfv-grid' : '' ), $style ) . ' data-tfv-stagger-target>' . $content . '</' . $tag . '>';
	}

	/** Site header. */
	public static function render_site_header( $a, $content ) {
		$classes = 'tfv-site-header' . ( self::get( $a, 'sticky', true ) ? ' is-sticky' : '' ) . ( self::get( $a, 'transparent', false ) ? ' is-transparent' : '' ) . ( self::get( $a, 'shrink', true ) ? ' is-shrinking' : '' ) . ( self::get( $a, 'border', false ) ? ' has-border' : '' );
		return '<div ' . self::wrap( $classes, array(), array( 'data-tfv-header' => '' ), true ) . '><div class="tfv-site-header__inner">' . $content . '</div></div>';
	}

	/** Mega menu. */
	public static function render_mega_menu( $a, $content ) {
		$label = Render::inline( self::get( $a, 'label' ) );
		if ( '' === trim( wp_strip_all_tags( $label ) ) ) {
			return '';
		}
		return '<details ' . self::wrap( 'tfv-mega tfv-mega--' . Render::enum( self::get( $a, 'width' ), array( 'wide', 'full', 'auto' ), 'wide' ), array(), array( 'name' => 'tfv-mega' ), true ) . ' data-tfv-mega><summary class="tfv-mega__label"><span>' . $label . '</span>' . Render::icon( 'chevron-down' ) . '</summary><div class="tfv-mega__panel">' . $content . '</div></details>';
	}

	/** Breadcrumbs. */
	public static function render_breadcrumbs( $a ) {
		$trail = array();
		if ( self::get( $a, 'showHome', true ) ) {
			$trail[] = array( '' !== self::text( $a, 'homeLabel' ) ? self::text( $a, 'homeLabel' ) : __( 'Home', 'tfv-dynamic-studio' ), home_url( '/' ) );
		}
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$type = get_post_type_object( $post->post_type );
				if ( $type && $type->has_archive ) {
					$trail[] = array( $type->labels->name, get_post_type_archive_link( $post->post_type ) );
				}
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
					$trail[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
				}
				if ( ! is_front_page() ) {
					$trail[] = array( get_the_title( $post ), '' );
				}
			}
		} elseif ( is_post_type_archive() ) {
			$trail[] = array( post_type_archive_title( '', false ), '' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$trail[] = array( single_term_title( '', false ), '' );
		} elseif ( is_search() ) {
			/* translators: %s: search term. */
			$trail[] = array( sprintf( __( 'Search: %s', 'tfv-dynamic-studio' ), get_search_query() ), '' );
		} elseif ( is_404() ) {
			$trail[] = array( __( 'Page not found', 'tfv-dynamic-studio' ), '' );
		} elseif ( is_home() && ! is_front_page() ) {
			$trail[] = array( get_the_title( (int) get_option( 'page_for_posts' ) ), '' );
		}
		if ( count( $trail ) < 2 ) {
			return current_user_can( 'edit_posts' ) && ( is_admin() || wp_is_serving_rest_request() ) ? '<nav ' . self::wrap( 'tfv-breadcrumbs' ) . '><ol><li>' . esc_html__( 'Home', 'tfv-dynamic-studio' ) . '</li><li aria-current="page">' . esc_html__( 'Current page', 'tfv-dynamic-studio' ) . '</li></ol></nav>' : '';
		}
		$sep   = Render::enum( self::get( $a, 'separator' ), array( '/', '›', '→', '·' ), '/' );
		$items = '';
		$ld    = array();
		$last  = count( $trail ) - 1;
		foreach ( $trail as $i => $crumb ) {
			$name   = wp_strip_all_tags( (string) $crumb[0] );
			$items .= '<li' . ( $i === $last ? ' aria-current="page"' : ' data-sep="' . esc_attr( $sep ) . '"' ) . '>' . ( $i !== $last && $crumb[1] ? '<a href="' . esc_url( $crumb[1] ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . '</li>';
			$entry  = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $name,
			);
			if ( $crumb[1] ) {
				$entry['item'] = $crumb[1];
			}
			$ld[] = $entry;
		}
		return '<nav ' . self::wrap( 'tfv-breadcrumbs', array(), array( 'aria-label' => __( 'Breadcrumb', 'tfv-dynamic-studio' ) ) ) . '><ol>' . $items . '</ol></nav><script type="application/ld+json">' . wp_json_encode(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $ld,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		) . '</script>';
	}

	/**
	 * Image list for the configurator: large and thumbnail URL plus alt text.
	 *
	 * @param array  $items    Items { id, url, alt }.
	 * @param string $fallback Alt text when none is set.
	 * @return array
	 */
	private static function config_images( $items, $fallback ) {
		$out = array();
		foreach ( is_array( $items ) ? $items : array() as $item ) {
			$id  = isset( $item['id'] ) ? (int) $item['id'] : 0;
			$alt = isset( $item['alt'] ) ? trim( (string) $item['alt'] ) : '';
			if ( $id && wp_attachment_is_image( $id ) ) {
				$large = wp_get_attachment_image_url( $id, 'large' );
				$full  = Render::full_image( $id );
				$thumb = wp_get_attachment_image_url( $id, 'medium' );
				$src   = esc_url_raw( ! empty( $full['src'] ) ? $full['src'] : $large );
				if ( '' === $src ) {
					continue;
				}
				if ( '' === $alt ) {
					$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
				}
				$out[] = array(
					'src'   => $src,
					'thumb' => esc_url_raw( $thumb ? $thumb : ( $large ? $large : $src ) ),
					'alt'   => '' !== $alt ? $alt : $fallback,
				);
			} elseif ( ! empty( $item['url'] ) ) {
				$url = esc_url_raw( $item['url'] );
				if ( '' === $url ) {
					continue;
				}
				$out[] = array(
					'src'   => $url,
					'thumb' => $url,
					'alt'   => '' !== $alt ? $alt : $fallback,
				);
			}
			if ( count( $out ) >= 12 ) {
				break;
			}
		}
		return $out;
	}

	/** Configurator: image area, steps, summary and actions. */
	public static function render_configurator( $a, $content ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		$model     = self::text( $a, 'model' );
		$images    = self::config_images( self::get( $a, 'baseImages', array() ), $model );
		$first     = $images ? $images[0] : null;
		$prices    = (bool) self::get( $a, 'showPrices', false );
		$tx        = static function ( $key, $fallback ) use ( $a ) {
			$value = isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? trim( wp_strip_all_tags( (string) $a[ $key ] ) ) : '';
			return '' !== $value ? $value : $fallback;
		};
		$data      = array(
			'base'      => $images,
			'model'     => $model,
			'prices'    => $prices,
			'basePrice' => (float) self::get( $a, 'basePrice', 0 ),
			'currency'  => preg_match( '/^[A-Z]{3}$/', (string) self::get( $a, 'currency', 'EUR' ) ) ? self::get( $a, 'currency', 'EUR' ) : 'EUR',
			'i18n'      => array(
				'copied'          => $tx( 'copiedText', __( 'Link copied.', 'tfv-dynamic-studio' ) ),
				'copyFailed'      => __( 'Copy the link from the address bar.', 'tfv-dynamic-studio' ),
				'noImage'         => $tx( 'noImageText', __( 'Preview: there is no picture of this selection yet. The standard view is shown; colour and equipment may differ.', 'tfv-dynamic-studio' ) ),
				'imageLoadFailed' => $tx( 'imageLoadFailedText', __( 'This photo could not be loaded. Try again or choose another view.', 'tfv-dynamic-studio' ) ),
				'noPhoto'         => $tx( 'noPhotoText', __( 'Preview: there is no photo of this configuration yet.', 'tfv-dynamic-studio' ) ),
				/* translators: %s: names of the options it clashes with. */
				'excluded'        => $tx( 'excludedText', __( 'Not available with: %s', 'tfv-dynamic-studio' ) ),
				/* translators: %s: names of the options added. */
				'added'           => $tx( 'addedText', __( 'Added automatically: %s', 'tfv-dynamic-studio' ) ),
				/* translators: 1: option name, 2: names of the removed options. */
				'removed'         => $tx( 'removedText', __( 'Removed because it does not go with %1$s: %2$s', 'tfv-dynamic-studio' ) ),
				'none'            => $tx( 'noneText', __( 'None', 'tfv-dynamic-studio' ) ),
				/* translators: 1: image number, 2: number of images. */
				'imageOf'         => $tx( 'photoCountText', __( 'Image %1$d of %2$d', 'tfv-dynamic-studio' ) ),
				'prevImage'       => $tx( 'prevImageText', __( 'Previous vehicle photo', 'tfv-dynamic-studio' ) ),
				'nextImage'       => $tx( 'nextImageText', __( 'Next vehicle photo', 'tfv-dynamic-studio' ) ),
				'retryImage'      => $tx( 'retryImageText', __( 'Retry photo', 'tfv-dynamic-studio' ) ),
			),
		);
		$selection = Render::enum( self::get( $a, 'selectionStyle', 'classic' ), array( 'classic', 'soft' ), 'classic' );
		$title     = self::text( $a, 'summaryTitle' );
		$title     = '' !== $title ? esc_html( $title ) : esc_html__( 'Your configuration', 'tfv-dynamic-studio' );
		$visual    = '<div class="tfv-cfg__visual"><figure class="tfv-cfg__stage">';
		$visual   .= $first ? '<img class="tfv-cfg__image" src="' . esc_url( $first['src'] ) . '" alt="' . esc_attr( $first['alt'] ) . '" fetchpriority="high" decoding="async">' : '<img class="tfv-cfg__image" alt="" hidden>';
		$visual   .= '<button type="button" class="tfv-cfg__nav tfv-cfg__nav--prev" data-tfv-cfg-prev aria-label="' . esc_attr( $data['i18n']['prevImage'] ) . '" hidden><span aria-hidden="true">&#8249;</span></button>';
		$visual   .= '<button type="button" class="tfv-cfg__nav tfv-cfg__nav--next" data-tfv-cfg-next aria-label="' . esc_attr( $data['i18n']['nextImage'] ) . '" hidden><span aria-hidden="true">&#8250;</span></button>';
		$visual   .= '<span class="tfv-cfg__counter" data-tfv-cfg-counter aria-hidden="true" hidden></span>';
		$visual   .= '<button type="button" class="tfv-cfg__retry" data-tfv-cfg-retry hidden>' . esc_html( $data['i18n']['retryImage'] ) . '</button>';
		$visual   .= '<figcaption class="tfv-cfg__notice" data-tfv-cfg-notice hidden></figcaption><span class="screen-reader-text" data-tfv-cfg-image-status role="status" aria-live="polite" aria-atomic="true"></span></figure>';
		$visual   .= '<div class="tfv-cfg__thumbs" data-tfv-cfg-thumbs></div></div>';
		$price     = $prices ? '<p class="tfv-cfg__price"><span class="tfv-cfg__price-label">' . esc_html( $tx( 'totalText', __( 'Total', 'tfv-dynamic-studio' ) ) ) . '</span> <strong data-tfv-cfg-total></strong></p>' . ( '' !== self::text( $a, 'priceNote' ) ? '<p class="tfv-cfg__price-note">' . esc_html( self::text( $a, 'priceNote' ) ) . '</p>' : '' ) : '';
		$summary   = '<section class="tfv-cfg__summary" aria-live="polite"><h3 class="tfv-cfg__summary-title">' . $title . '</h3><dl class="tfv-cfg__list" data-tfv-cfg-summary></dl>' . $price
			. '<p class="tfv-cfg__message" data-tfv-cfg-message role="status"></p>'
			. '<div class="tfv-cfg__actions">'
			. '<button type="button" class="tfv-cfg__action" data-tfv-cfg-undo disabled>' . esc_html( $tx( 'undoText', __( 'Undo', 'tfv-dynamic-studio' ) ) ) . '</button>'
			. '<button type="button" class="tfv-cfg__action" data-tfv-cfg-reset>' . esc_html( $tx( 'resetText', __( 'Start again', 'tfv-dynamic-studio' ) ) ) . '</button>'
			. '<button type="button" class="tfv-cfg__action tfv-cfg__action--primary" data-tfv-cfg-share>' . esc_html( $tx( 'shareText', __( 'Copy link', 'tfv-dynamic-studio' ) ) ) . '</button>'
			. '</div></section>';
		wp_enqueue_script( 'tfv-studio-configurator' );
		$head = '' !== $model ? '<h2 class="tfv-cfg__model">' . esc_html( $model ) . '</h2>' : '';
		return '<div ' . self::wrap(
			'soft' === $selection ? 'tfv-cfg tfv-cfg--soft-selection' : 'tfv-cfg',
			array(
				'--tfv-cfg-top'          => Render::int( self::get( $a, 'stickyTop', 24 ), 0, 200, 24 ) . 'px',
				'--tfv-cfg-fit'          => Render::enum( self::get( $a, 'imageFit', 'cover' ), array( 'cover', 'contain' ), 'cover' ),
				'--tfv-cfg-ratio'        => Render::enum( self::get( $a, 'imageRatio', '16/9' ), array( '16/9', '3/2', '4/3' ), '16/9' ),
				'--tfv-cfg-mobile-ratio' => Render::enum( self::get( $a, 'mobileImageRatio', '16/8' ), array( '16/8', '16/9', '4/3' ), '16/8' ),
			),
			array( 'data-tfv-cfg' => wp_json_encode( $data ) )
		) . '>' . $visual . '<form class="tfv-cfg__panel" data-tfv-cfg-form onsubmit="return false">' . $head . '<div class="tfv-cfg__steps">' . $content . '</div>' . $summary . '</form></div>';
	}

	/** Configurator step: a fieldset of options. */
	public static function render_config_step( $a, $content ) {
		if ( '' === trim( $content ) ) {
			return '';
		}
		$multiple = (bool) self::get( $a, 'multiple', false );
		$uid      = wp_unique_id( 'tfv-cfg-step-' );
		$content  = str_replace( '__TFV_STEP__', $uid, $content );
		if ( $multiple ) {
			$content = str_replace( 'type="radio"', 'type="checkbox"', $content );
		} elseif ( false === strpos( $content, ' checked' ) ) {
			$content = preg_replace( '/data-tfv-cfg-input/', 'data-tfv-cfg-input checked', $content, 1 );
		}
		$display = Render::enum( self::get( $a, 'display' ), array( 'swatches', 'tiles', 'list' ), 'tiles' );
		$title   = Render::inline( self::get( $a, 'title' ) );
		return '<fieldset ' . self::wrap( 'tfv-cfg__step tfv-cfg__step--' . $display, array(), array( 'data-tfv-cfg-step' => $multiple ? 'multiple' : 'single' ) + ( self::get( $a, 'imageSource', false ) ? array( 'data-tfv-cfg-images' => '1' ) : array() ) ) . '><legend class="tfv-cfg__step-title">' . $title . ' <span class="tfv-cfg__step-value" data-tfv-cfg-value></span></legend><div class="tfv-cfg__options">' . $content . '</div></fieldset>';
	}


	/**
	 * Option and photo-rule code: a slug that does not depend on the site language
	 * (sanitize_title() turns "ß" into "s" on en_US but "ss" on de_DE).
	 *
	 * @param mixed $value Raw code or label.
	 * @return string Slug.
	 */
	public static function option_code( $value ) {
		return is_scalar( $value ) ? sanitize_title( str_replace( array( 'ß', 'ẞ' ), 'ss', (string) $value ) ) : '';
	}

	/**
	 * A content-editable media rule. Non-visual frontend data is scoped to its
	 * own configurator; a rule without images or codes can never show a photo.
	 *
	 * @param array $a Block attributes.
	 * @return string Safe inert HTML template.
	 */
	public static function render_config_photo( $a ) {
		$raw   = self::get( $a, 'match', array() );
		$match = array();
		foreach ( is_array( $raw ) ? $raw : array() as $code ) {
			if ( ! is_scalar( $code ) ) {
				continue;
			}
			$code = self::option_code( (string) $code );
			if ( '' !== $code && ! in_array( $code, $match, true ) ) {
				$match[] = $code;
			}
		}
		$images = self::config_images( self::get( $a, 'images', array() ), self::text( $a, 'title' ) );
		if ( ! $match || ! $images ) {
			return '';
		}
		return '<template data-tfv-cfg-photo data-match="' . esc_attr( implode( ' ', $match ) ) . '" data-images="' . esc_attr( wp_json_encode( $images ) ) . '"></template>';
	}

	/** Configurator option: a real radio button or checkbox with its data. */
	public static function render_config_option( $a ) {
		$label = Render::inline( self::get( $a, 'label' ) );
		$plain = trim( wp_strip_all_tags( $label ) );
		if ( '' === $plain ) {
			return '';
		}
		$code   = self::option_code( (string) self::get( $a, 'code' ) );
		$code   = '' !== $code ? $code : self::option_code( (string) $plain );
		$list   = static function ( $value ) {
			return implode( ' ', array_filter( array_map( array( __CLASS__, 'option_code' ), is_array( $value ) ? $value : array() ) ) );
		};
		$color  = (string) self::get( $a, 'color' );
		$color  = preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color ) ? $color : '';
		$images = self::config_images( self::get( $a, 'images', array() ), $plain );
		$extra  = array(
			'data-tfv-cfg-option' => $code,
			'data-label'          => $plain,
			'data-price'          => (string) (float) self::get( $a, 'price', 0 ),
			'data-excludes'       => $list( self::get( $a, 'excludes', array() ) ),
			'data-requires'       => $list( self::get( $a, 'requires', array() ) ),
		);
		if ( $images ) {
			$extra['data-images'] = wp_json_encode( $images );
		}
		$swatch = '' !== $color ? '<span class="tfv-cfg__swatch" style="--tfv-cfg-swatch:' . esc_attr( $color ) . '" aria-hidden="true"></span>' : '';
		$pic    = (int) self::get( $a, 'imageId', 0 ) || self::get( $a, 'imageUrl' ) ? Render::image(
			(int) self::get( $a, 'imageId', 0 ),
			self::get( $a, 'imageUrl' ),
			'',
			array(
				'size'  => 'medium',
				'class' => 'tfv-cfg__pic',
			)
		) : '';
		$desc   = self::text( $a, 'description' );
		$html   = '<label ' . self::wrap( 'tfv-cfg__option', array(), $extra ) . '>';
		$html  .= '<input class="tfv-cfg__input" type="radio" name="__TFV_STEP__" value="' . esc_attr( $code ) . '" data-tfv-cfg-input' . ( self::get( $a, 'isDefault', false ) ? ' checked' : '' ) . '>';
		$html  .= $swatch . $pic . '<span class="tfv-cfg__option-text"><span class="tfv-cfg__option-label">' . $label . '</span>';
		$html  .= '' !== $desc ? '<span class="tfv-cfg__option-desc">' . esc_html( $desc ) . '</span>' : '';
		$html  .= '<span class="tfv-cfg__option-note" data-tfv-cfg-note></span><span class="tfv-cfg__option-price" data-tfv-cfg-price></span></span></label>';
		return $html;
	}
}
