<?php
/**
 * Animation Studio: one `tfvAnimation` attribute for every block.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * The editor stores a small settings object in the `tfvAnimation` attribute
 * of any block (TFV, core or third-party such as Kadence). On render the
 * settings are translated into classes, data attributes and CSS custom
 * properties on the block's outermost element. A tiny dependency-free script
 * (assets/js/animations.js, ~2 kB) reveals elements on scroll.
 */
final class Animations {

	const ENTRANCES      = array( 'fade', 'slide-up', 'slide-left', 'slide-right', 'slide-down', 'scale', 'reveal', 'blur-in', 'wipe-left', 'wipe-right', 'zoom-out', 'flip-up', 'rotate-in', 'bounce-soft' );
	const HOVERS         = array( 'lift', 'scale', 'zoom', 'glow', 'float', 'tilt', 'brighten', 'desaturate', 'outline', 'image-pan' );
	const TEXTS          = array( 'words', 'lines', 'letters', 'typewriter', 'highlight', 'scramble' );
	const LOOPS          = array( 'float', 'pulse', 'spin', 'wiggle', 'bounce' );
	const SCROLL_EFFECTS = array( 'zoom', 'drift', 'rotate', 'fade', 'cinematic', 'custom' );
	const PRESSES        = array( 'shrink', 'push' );
	const EASINGS        = array(
		'smooth'      => 'cubic-bezier(.22,.61,.36,1)',
		'gentle'      => 'cubic-bezier(.4,0,.2,1)',
		'expo'        => 'cubic-bezier(.16,1,.3,1)',
		'linear'      => 'linear',
		// Springs as CSS linear() curves: browsers without linear() ignore
		// the value and fall back to the default easing.
		'spring'      => 'linear(0, 0.009, 0.035 2.1%, 0.141, 0.281 6.7%, 0.723 12.9%, 0.938 16.7%, 1.017, 1.077, 1.121, 1.149 24.3%, 1.159, 1.163, 1.161, 1.154 29.9%, 1.129 32.8%, 1.051 39.6%, 1.017 43.1%, 0.991, 0.977 51%, 0.974 53.8%, 0.975 57.1%, 0.997 69.8%, 1.003 76.9%, 1.004 83.8%, 1)',
		'soft-spring' => 'linear(0, 0.06 3%, 0.29 9%, 0.62 17%, 0.87 26%, 1.01 36%, 1.05 44%, 1.04 52%, 1.01 64%, 1)',
	);

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'page_transition' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'cursor' ), 20 );
		add_filter( 'register_block_type_args', array( __CLASS__, 'add_attribute' ), 10, 1 );
		add_filter( 'render_block', array( __CLASS__, 'render' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'register_script' ), 9 );
	}

	/**
	 * Registers the frontend script.
	 */
	public static function register_script() {
		wp_register_script(
			'tfv-studio-animations',
			TFV_STUDIO_URL . 'assets/js/animations.js',
			array(),
			TFV_STUDIO_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Adds the attribute to every block type so that server-rendered blocks
	 * accept it too.
	 *
	 * @param array $args Block type args.
	 * @return array
	 */
	public static function add_attribute( $args ) {
		if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
			$args['attributes'] = array();
		}
		if ( ! isset( $args['attributes']['tfvAnimation'] ) ) {
			$args['attributes']['tfvAnimation'] = array( 'type' => 'object' );
		}
		return $args;
	}

	/**
	 * Normalizes animation settings.
	 *
	 * @param mixed $raw Raw attribute value.
	 * @return array|null Null when nothing is animated.
	 */
	public static function normalize( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$out              = array(
			'entrance'        => isset( $raw['entrance'] ) && in_array( $raw['entrance'], self::ENTRANCES, true ) ? $raw['entrance'] : '',
			'hover'           => isset( $raw['hover'] ) && in_array( $raw['hover'], self::HOVERS, true ) ? $raw['hover'] : '',
			'duration'        => Render::int( isset( $raw['duration'] ) ? $raw['duration'] : 700, 100, 3000, 700 ),
			'delay'           => Render::int( isset( $raw['delay'] ) ? $raw['delay'] : 0, 0, 3000, 0 ),
			'easing'          => isset( $raw['easing'], self::EASINGS[ $raw['easing'] ] ) ? $raw['easing'] : 'smooth',
			'trigger'         => isset( $raw['trigger'] ) && 'load' === $raw['trigger'] ? 'load' : 'scroll',
			'replay'          => ! empty( $raw['replay'] ),
			'mobile'          => ! isset( $raw['mobile'] ) || (bool) $raw['mobile'],
			'stagger'         => Render::int( isset( $raw['stagger'] ) ? $raw['stagger'] : 0, 0, 600, 0 ),
			'parallax'        => Render::int( isset( $raw['parallax'] ) ? $raw['parallax'] : 0, 0, 40, 0 ),
			'distance'        => Render::int( isset( $raw['distance'] ) ? $raw['distance'] : 36, 0, 120, 36 ),
			'blur'            => Render::int( isset( $raw['blur'] ) ? $raw['blur'] : 12, 0, 24, 12 ),
			'hoverDuration'   => Render::int( isset( $raw['hoverDuration'] ) ? $raw['hoverDuration'] : 450, 100, 1500, 450 ),
			'hoverStrength'   => Render::int( isset( $raw['hoverStrength'] ) ? $raw['hoverStrength'] : 50, 0, 100, 50 ),
			'loop'            => isset( $raw['loop'] ) && in_array( $raw['loop'], self::LOOPS, true ) ? $raw['loop'] : '',
			'loopDuration'    => Render::int( isset( $raw['loopDuration'] ) ? $raw['loopDuration'] : 3000, 600, 12000, 3000 ),
			'loopStrength'    => Render::int( isset( $raw['loopStrength'] ) ? $raw['loopStrength'] : 50, 0, 100, 50 ),
			'text'            => isset( $raw['text'] ) && in_array( $raw['text'], self::TEXTS, true ) ? $raw['text'] : '',
			'textStagger'     => Render::int( isset( $raw['textStagger'] ) ? $raw['textStagger'] : 40, 10, 300, 40 ),
			'counter'         => ! empty( $raw['counter'] ),
			'counterDuration' => Render::int( isset( $raw['counterDuration'] ) ? $raw['counterDuration'] : 2000, 300, 6000, 2000 ),
			'press'           => isset( $raw['press'] ) && in_array( $raw['press'], self::PRESSES, true ) ? $raw['press'] : '',
			'scrollFrom'      => self::scroll_values( isset( $raw['scrollFrom'] ) ? $raw['scrollFrom'] : null ),
			'scrollTo'        => self::scroll_values( isset( $raw['scrollTo'] ) ? $raw['scrollTo'] : null ),
			'flip'            => isset( $raw['flip'] ) && in_array( $raw['flip'], array( 'hover', 'click' ), true ) ? $raw['flip'] : '',
			'hscroll'         => ! empty( $raw['hscroll'] ),
			'hscrollItem'     => Render::int( isset( $raw['hscrollItem'] ) ? $raw['hscrollItem'] : 420, 200, 1200, 420 ),
			'imageTrail'      => ! empty( $raw['imageTrail'] ),
			'drag'            => ! empty( $raw['drag'] ),
			'footerReveal'    => ! empty( $raw['footerReveal'] ),
			'countdown'       => isset( $raw['countdown'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $raw['countdown'] ) ? (string) $raw['countdown'] : '',
			'collapse'        => isset( $raw['collapse'] ) && in_array( $raw['collapse'], array( 'open', 'closed' ), true ) ? $raw['collapse'] : '',
			'stack'           => ! empty( $raw['stack'] ),
			'stackTop'        => Render::int( isset( $raw['stackTop'] ) ? $raw['stackTop'] : 96, 0, 400, 96 ),
			'stackOffset'     => Render::int( isset( $raw['stackOffset'] ) ? $raw['stackOffset'] : 16, 0, 80, 16 ),
			'videoScrub'      => ! empty( $raw['videoScrub'] ),
			'cursorLabel'     => isset( $raw['cursorLabel'] ) ? mb_substr( sanitize_text_field( (string) $raw['cursorLabel'] ), 0, 30 ) : '',
			'overlay'         => isset( $raw['overlay'] ) && in_array( $raw['overlay'], array( 'center', 'drawer' ), true ) ? $raw['overlay'] : '',
			'magnetic'        => Render::int( isset( $raw['magnetic'] ) ? $raw['magnetic'] : 0, 0, 100, 0 ),
			'ticker'          => isset( $raw['ticker'] ) && in_array( $raw['ticker'], array( 'left', 'right' ), true ) ? $raw['ticker'] : '',
			'tickerSpeed'     => Render::int( isset( $raw['tickerSpeed'] ) ? $raw['tickerSpeed'] : 60, 10, 300, 60 ),
			'tickerPause'     => ! isset( $raw['tickerPause'] ) || (bool) $raw['tickerPause'],
			'scrollEffect'    => isset( $raw['scrollEffect'] ) && in_array( $raw['scrollEffect'], self::SCROLL_EFFECTS, true ) ? $raw['scrollEffect'] : '',
			'scrollIntensity' => Render::int( isset( $raw['scrollIntensity'] ) ? $raw['scrollIntensity'] : 60, 0, 100, 60 ),
			'scrollStart'     => Render::int( isset( $raw['scrollStart'] ) ? $raw['scrollStart'] : 15, 0, 90, 15 ),
			'scrollEnd'       => Render::int( isset( $raw['scrollEnd'] ) ? $raw['scrollEnd'] : 85, 10, 100, 85 ),
		);
		$out['scrollEnd'] = max( $out['scrollStart'] + 10, $out['scrollEnd'] );
		if ( '' === $out['entrance'] && '' === $out['hover'] && '' === $out['loop'] && '' === $out['ticker'] && '' === $out['text'] && ! $out['counter'] && 0 === $out['magnetic'] && '' === $out['press'] && '' === $out['overlay'] && '' === $out['flip'] && ! $out['stack'] && ! $out['hscroll'] && ! $out['imageTrail'] && ! $out['drag'] && ! $out['footerReveal'] && '' === $out['collapse'] && '' === $out['countdown'] && ! $out['videoScrub'] && '' === $out['cursorLabel'] && 0 === $out['parallax'] && '' === $out['scrollEffect'] ) {
			return null;
		}
		return $out;
	}

	/**
	 * Applies animation settings to rendered block markup.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public static function render( $content, $block ) {
		if ( empty( $block['attrs']['tfvAnimation'] ) || '' === trim( (string) $content ) ) {
			return $content;
		}
		$anim = self::normalize( $block['attrs']['tfvAnimation'] );
		if ( $anim && ! Settings::get( 'animations_enabled' ) ) {
			// With animations off, only the pop-up (not a motion effect) stays.
			if ( '' === $anim['overlay'] ) {
				return $content;
			}
			$anim = array_merge( self::normalize( array( 'overlay' => $anim['overlay'] ) ), array( 'overlay' => $anim['overlay'] ) );
		}
		if ( ! $anim || ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $content;
		}

		$tags = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag() ) {
			return $content;
		}

		$style = (string) $tags->get_attribute( 'style' );
		if ( '' !== $style && ';' !== substr( rtrim( $style ), -1 ) ) {
			$style .= ';';
		}

		if ( '' !== $anim['entrance'] ) {
			$tags->set_attribute( 'data-tfv-anim', $anim['entrance'] );
			$tags->set_attribute( 'data-tfv-trigger', $anim['trigger'] );
			if ( $anim['replay'] ) {
				$tags->set_attribute( 'data-tfv-replay', '1' );
			}
			if ( $anim['stagger'] > 0 ) {
				$tags->set_attribute( 'data-tfv-stagger', (string) $anim['stagger'] );
			}
			$style .= '--tfv-anim-duration:' . $anim['duration'] . 'ms;--tfv-anim-delay:' . $anim['delay'] . 'ms;--tfv-anim-ease:' . self::EASINGS[ $anim['easing'] ] . ';--tfv-anim-distance:' . $anim['distance'] . 'px;--tfv-anim-blur:' . $anim['blur'] . 'px;';
		}
		if ( ! $anim['mobile'] ) {
			$tags->add_class( 'tfv-anim-no-mobile' );
		}
		if ( '' !== $anim['hover'] ) {
			$tags->add_class( 'tfv-hover-' . $anim['hover'] );
			$strength = $anim['hoverStrength'];
			$scale    = number_format( 1.01 + $strength * 0.0006, 3, '.', '' );
			$tilt     = number_format( 1 + $strength * 0.05, 2, '.', '' );
			$style   .= '--tfv-hover-duration:' . $anim['hoverDuration'] . 'ms;';
			$style   .= '--tfv-hover-y:' . ( 2 + round( $strength * 0.12 ) ) . 'px;';
			$style   .= '--tfv-hover-scale:' . $scale . ';--tfv-hover-tilt:' . $tilt . 'deg;';
			$style   .= '--tfv-hover-pan:' . ( 2 + round( $strength * 0.12 ) ) . '%;';
			$style   .= '--tfv-hover-ring:' . ( 1 + round( $strength * 0.04 ) ) . 'px;';
			$style   .= '--tfv-hover-brightness:' . number_format( 1.02 + $strength * 0.0018, 3, '.', '' ) . ';';
			$style   .= '--tfv-hover-gray:' . number_format( $strength / 100, 2, '.', '' ) . ';';
		}
		if ( '' !== $anim['loop'] ) {
			// Loops animate the individual translate/scale/rotate properties,
			// so they combine with hover effects, which use transform.
			$tags->add_class( 'tfv-loop-' . $anim['loop'] );
			$strength = $anim['loopStrength'];
			$style   .= '--tfv-loop-duration:' . $anim['loopDuration'] . 'ms;';
			$style   .= '--tfv-loop-y:' . ( 4 + round( $strength * 0.16 ) ) . 'px;';
			$style   .= '--tfv-loop-scale:' . number_format( 1.01 + $strength * 0.0008, 3, '.', '' ) . ';';
			$style   .= '--tfv-loop-rotate:' . number_format( 1 + $strength * 0.06, 2, '.', '' ) . 'deg;';
		}
		if ( '' !== $anim['text'] ) {
			$tags->set_attribute( 'data-tfv-text', $anim['text'] );
			$tags->add_class( 'tfv-text-' . $anim['text'] );
			$style .= '--tfv-text-stagger:' . $anim['textStagger'] . 'ms;--tfv-anim-duration:' . $anim['duration'] . 'ms;--tfv-anim-delay:' . $anim['delay'] . 'ms;--tfv-anim-ease:' . self::EASINGS[ $anim['easing'] ] . ';';
		}
		if ( $anim['hscroll'] ) {
			$tags->add_class( 'tfv-hscroll' );
			$tags->set_attribute( 'data-tfv-hscroll', '1' );
			$style .= '--tfv-hscroll-item:' . $anim['hscrollItem'] . 'px;';
		}
		if ( $anim['imageTrail'] ) {
			$tags->add_class( 'tfv-trail' );
			$tags->set_attribute( 'data-tfv-trail', '1' );
		}
		if ( '' !== $anim['countdown'] ) {
			$target = date_create_immutable_from_format( 'Y-m-d\TH:i', $anim['countdown'], wp_timezone() );
			if ( $target ) {
				$tags->add_class( 'tfv-countdown' );
				$tags->set_attribute( 'data-tfv-countdown', gmdate( 'c', $target->getTimestamp() ) );
			}
		}
		if ( '' !== $anim['collapse'] ) {
			$tags->add_class( 'tfv-collapse' );
			$tags->set_attribute( 'data-tfv-collapse', $anim['collapse'] );
		}
		if ( $anim['footerReveal'] ) {
			$tags->add_class( 'tfv-footer-reveal' );
			$tags->set_attribute( 'data-tfv-footer-reveal', '1' );
		}
		if ( $anim['drag'] ) {
			$tags->add_class( 'tfv-drag' );
			$tags->set_attribute( 'data-tfv-drag', '1' );
		}
		if ( $anim['stack'] ) {
			$tags->add_class( 'tfv-stack' );
			$tags->set_attribute( 'data-tfv-stack', '1' );
			$style .= '--tfv-stack-top:' . $anim['stackTop'] . 'px;--tfv-stack-offset:' . $anim['stackOffset'] . 'px;';
		}
		if ( $anim['videoScrub'] ) {
			$tags->set_attribute( 'data-tfv-video-scrub', '1' );
		}
		if ( '' !== $anim['cursorLabel'] ) {
			$tags->set_attribute( 'data-tfv-cursor-label', $anim['cursorLabel'] );
		}
		if ( '' !== $anim['flip'] ) {
			$tags->add_class( 'tfv-flip' );
			$tags->add_class( 'tfv-flip--' . $anim['flip'] );
			if ( 'click' === $anim['flip'] ) {
				$tags->set_attribute( 'data-tfv-flip', 'click' );
				$tags->set_attribute( 'tabindex', '0' );
				$tags->set_attribute( 'role', 'button' );
				$tags->set_attribute( 'aria-pressed', 'false' );
			}
		}
		if ( '' !== $anim['overlay'] ) {
			$tags->add_class( 'tfv-overlay' );
			$tags->add_class( 'tfv-overlay--' . $anim['overlay'] );
			$tags->set_attribute( 'data-tfv-close', __( 'Close', 'tfv-dynamic-studio' ) );
		}
		if ( '' !== $anim['press'] ) {
			$tags->add_class( 'tfv-press-' . $anim['press'] );
		}
		if ( $anim['magnetic'] > 0 ) {
			$tags->set_attribute( 'data-tfv-magnetic', (string) $anim['magnetic'] );
			$tags->add_class( 'tfv-magnetic' );
		}
		if ( $anim['counter'] ) {
			$tags->set_attribute( 'data-tfv-counter', (string) $anim['counterDuration'] );
			$tags->add_class( 'tfv-counter' );
		}
		if ( '' !== $anim['ticker'] ) {
			$tags->add_class( 'tfv-ticker' );
			$tags->add_class( 'tfv-ticker--' . $anim['ticker'] );
			if ( $anim['tickerPause'] ) {
				$tags->add_class( 'tfv-ticker--pause' );
			}
			$tags->set_attribute( 'data-tfv-ticker', $anim['ticker'] );
			$tags->set_attribute( 'data-tfv-ticker-speed', (string) $anim['tickerSpeed'] );
		}
		if ( '' !== $anim['scrollEffect'] ) {
			$tags->set_attribute( 'data-tfv-scroll-effect', $anim['scrollEffect'] );
			$tags->set_attribute( 'data-tfv-scroll-intensity', (string) $anim['scrollIntensity'] );
			$tags->set_attribute( 'data-tfv-scroll-start', (string) $anim['scrollStart'] );
			$tags->set_attribute( 'data-tfv-scroll-end', (string) $anim['scrollEnd'] );
			if ( 'custom' === $anim['scrollEffect'] ) {
				$tags->set_attribute( 'data-tfv-scroll-from', implode( ' ', $anim['scrollFrom'] ) );
				$tags->set_attribute( 'data-tfv-scroll-to', implode( ' ', $anim['scrollTo'] ) );
			}
		}
		if ( $anim['parallax'] > 0 ) {
			$tags->set_attribute( 'data-tfv-parallax', (string) $anim['parallax'] );
		}
		if ( '' !== $style ) {
			$tags->set_attribute( 'style', $style );
		}

		wp_enqueue_style( 'tfv-studio-base' );
		if ( ( '' !== $anim['entrance'] && 'scroll' === $anim['trigger'] ) || $anim['stagger'] > 0 || '' !== $anim['ticker'] || '' !== $anim['text'] || $anim['counter'] || $anim['magnetic'] > 0 || '' !== $anim['overlay'] || 'click' === $anim['flip'] || $anim['stack'] || $anim['hscroll'] || $anim['imageTrail'] || $anim['drag'] || $anim['footerReveal'] || '' !== $anim['collapse'] || '' !== $anim['countdown'] || $anim['videoScrub'] || '' !== $anim['cursorLabel'] || $anim['parallax'] > 0 || '' !== $anim['scrollEffect'] ) {
			wp_enqueue_script( 'tfv-studio-animations' );
		}

		return $tags->get_updated_html();
	}

	/**
	 * Cross-document view transitions between pages of the site, chosen in
	 * TFV Studio → Settings. Browsers without support load pages as usual.
	 */
	public static function page_transition() {
		$type = Settings::get( 'page_transition' );
		if ( ! $type || ! Settings::get( 'animations_enabled' ) || is_admin() ) {
			return;
		}
		$ms     = (int) Settings::get( 'page_transition_ms' );
		$frames = array(
			'fade'  => array( 'opacity:0', 'opacity:0' ),
			'slide' => array( 'opacity:0;translate:0 -24px', 'opacity:0;translate:0 24px' ),
			'zoom'  => array( 'opacity:0;scale:1.04', 'opacity:0;scale:.97' ),
		);
		$f      = $frames[ $type ];
		$css    = '<style id="tfv-page-transition">@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}'
			. '::view-transition-old(root){animation:tfv-vt-out ' . $ms . 'ms cubic-bezier(.4,0,.2,1) both}'
			. '::view-transition-new(root){animation:tfv-vt-in ' . $ms . 'ms cubic-bezier(.22,.61,.36,1) both}'
			. '@keyframes tfv-vt-out{to{' . $f[0] . '}}@keyframes tfv-vt-in{from{' . $f[1] . '}}}</style>' . "\n";
		echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed CSS from a whitelist and an integer.
	}

	/**
	 * Custom cursor chosen in TFV Studio → Settings.
	 */
	public static function cursor() {
		$type = Settings::get( 'cursor' );
		if ( ! $type || ! Settings::get( 'animations_enabled' ) ) {
			return;
		}
		wp_enqueue_style( 'tfv-studio-base' );
		wp_enqueue_script( 'tfv-studio-animations' );
		wp_add_inline_script( 'tfv-studio-animations', 'window.tfvCursor=' . wp_json_encode( $type ) . ';', 'before' );
	}

	/**
	 * Free scroll values: opacity 0-1, scale 0.5-1.5, y -400-400 px,
	 * rotate -180-180 deg.
	 *
	 * @param mixed $raw { opacity, scale, y, rotate }.
	 * @return array Four numbers.
	 */
	private static function scroll_values( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$clamp = static function ( $key, $min, $max, $fallback ) use ( $raw ) {
			$v = isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) ? (float) $raw[ $key ] : $fallback;
			return round( max( $min, min( $max, $v ) ), 3 );
		};
		return array( $clamp( 'opacity', 0, 1, 1 ), $clamp( 'scale', 0.5, 1.5, 1 ), $clamp( 'y', -400, 400, 0 ), $clamp( 'rotate', -180, 180, 0 ) );
	}
}
