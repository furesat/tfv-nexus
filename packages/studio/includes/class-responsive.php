<?php
/**
 * Responsive Design Studio and conditional display rules.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Two attributes are available on every block (TFV, core and third-party):
 *
 * - `tfvResponsive`: per-device visibility, spacing, alignment and text size.
 *   Rendered as one small, de-duplicated rule set per distinct setting.
 * - `tfvVisibility`: display rules (audience, location, time window),
 *   evaluated on the server so hidden content is never sent to the browser.
 */
final class Responsive {

	const DEVICES = array( 'desktop', 'tablet', 'mobile' );

	/**
	 * Media queries per device. Tablet and mobile cascade (max-width).
	 */
	const QUERIES = array(
		'desktop' => '',
		'tablet'  => '@media (max-width:1024px)',
		'mobile'  => '@media (max-width:600px)',
	);

	/**
	 * Media queries used for hiding on exactly one device class.
	 */
	const ONLY = array(
		'desktop' => '@media (min-width:1025px)',
		'tablet'  => '@media (min-width:601px) and (max-width:1024px)',
		'mobile'  => '@media (max-width:600px)',
	);

	/**
	 * Rule sets already printed in this request.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'register_block_type_args', array( __CLASS__, 'add_attributes' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_filter( 'render_block', array( __CLASS__, 'render' ), 8, 2 );
	}

	/** Enqueues responsive and conditional display controls in Gutenberg. */
	public static function editor_assets() {
		wp_enqueue_script( 'tfv-studio-responsive-editor', TFV_STUDIO_URL . 'assets/js/responsive-editor.js', array( 'wp-hooks', 'wp-compose', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), TFV_STUDIO_VERSION, true );
		wp_set_script_translations( 'tfv-studio-responsive-editor', 'tfv-dynamic-studio' );
	}

	/**
	 * Adds both attributes to every block type.
	 *
	 * @param array $args Block type args.
	 * @return array
	 */
	public static function add_attributes( $args ) {
		if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
			$args['attributes'] = array();
		}
		$args['attributes'] += array(
			'tfvResponsive' => array( 'type' => 'object' ),
			'tfvVisibility' => array( 'type' => 'object' ),
		);
		return $args;
	}

	/**
	 * Normalizes responsive settings.
	 *
	 * @param mixed $raw Raw attribute.
	 * @return array
	 */
	public static function normalize( $raw ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( self::DEVICES as $device ) {
			if ( ! empty( $raw['hide'][ $device ] ) ) {
				$out['hide'][ $device ] = true;
			}
			if ( empty( $raw[ $device ] ) || ! is_array( $raw[ $device ] ) ) {
				continue;
			}
			$set = array();
			foreach ( array( 'paddingTop', 'paddingBottom', 'paddingLeft', 'paddingRight', 'marginTop', 'marginBottom', 'minHeight', 'maxWidth' ) as $key ) {
				if ( isset( $raw[ $device ][ $key ] ) ) {
					$length = Render::css_length( $raw[ $device ][ $key ] );
					if ( '' !== $length ) {
						$set[ $key ] = $length;
					}
				}
			}
			if ( isset( $raw[ $device ]['textAlign'] ) && in_array( $raw[ $device ]['textAlign'], array( 'left', 'center', 'right' ), true ) ) {
				$set['textAlign'] = $raw[ $device ]['textAlign'];
			}
			if ( isset( $raw[ $device ]['fontScale'] ) && is_numeric( $raw[ $device ]['fontScale'] ) && 100 !== (int) $raw[ $device ]['fontScale'] ) {
				$set['fontScale'] = min( 200, max( 50, (int) $raw[ $device ]['fontScale'] ) );
			}
			if ( isset( $raw[ $device ]['order'] ) && is_numeric( $raw[ $device ]['order'] ) && 0 !== (int) $raw[ $device ]['order'] ) {
				$set['order'] = min( 20, max( -20, (int) $raw[ $device ]['order'] ) );
			}
			if ( $set ) {
				ksort( $set );
				$out[ $device ] = $set;
			}
		}
		return $out;
	}

	/**
	 * Builds the CSS for normalized settings.
	 *
	 * @param array  $settings Normalized settings.
	 * @param string $selector CSS selector.
	 * @return string
	 */
	public static function css( $settings, $selector ) {
		$map = array(
			'paddingTop'    => 'padding-top',
			'paddingBottom' => 'padding-bottom',
			'paddingLeft'   => 'padding-left',
			'paddingRight'  => 'padding-right',
			'marginTop'     => 'margin-top',
			'marginBottom'  => 'margin-bottom',
			'minHeight'     => 'min-height',
			'maxWidth'      => 'max-width',
			'textAlign'     => 'text-align',
			'order'         => 'order',
		);
		$css = '';
		foreach ( self::DEVICES as $device ) {
			if ( empty( $settings[ $device ] ) ) {
				continue;
			}
			$rules = '';
			foreach ( $settings[ $device ] as $key => $value ) {
				if ( 'fontScale' === $key ) {
					$rules .= 'font-size:' . $value . '%;--tfv-title-scale:' . ( $value / 100 ) . ';';
				} elseif ( isset( $map[ $key ] ) ) {
					// !important so the setting wins over inline block-support styles of the same property.
					$rules .= $map[ $key ] . ':' . $value . '!important;';
				}
			}
			$rule = $selector . '{' . $rules . '}';
			$css .= self::QUERIES[ $device ] ? self::QUERIES[ $device ] . '{' . $rule . '}' : $rule;
		}
		if ( ! empty( $settings['hide'] ) ) {
			foreach ( array_keys( $settings['hide'] ) as $device ) {
				$css .= self::ONLY[ $device ] . '{' . $selector . '{display:none!important;}}';
			}
		}
		return $css;
	}

	/**
	 * Whether the display rules allow rendering right now.
	 *
	 * @param mixed $raw Raw `tfvVisibility` attribute.
	 * @return bool
	 */
	public static function is_visible( $raw ) {
		if ( ! is_array( $raw ) ) {
			return true;
		}
		$audience = isset( $raw['audience'] ) ? $raw['audience'] : 'all';
		if ( 'in' === $audience && ! is_user_logged_in() ) {
			return false;
		}
		if ( 'out' === $audience && is_user_logged_in() ) {
			return false;
		}
		$location = isset( $raw['location'] ) ? $raw['location'] : 'all';
		if ( 'front' === $location && ! is_front_page() ) {
			return false;
		}
		if ( 'not-front' === $location && is_front_page() ) {
			return false;
		}
		if ( 'type' === $location && ! empty( $raw['postType'] ) && ! is_singular( sanitize_key( $raw['postType'] ) ) && ! is_post_type_archive( sanitize_key( $raw['postType'] ) ) ) {
			return false;
		}
		if ( 'ids' === $location && ! empty( $raw['ids'] ) ) {
			$ids = array_filter( array_map( 'absint', is_array( $raw['ids'] ) ? $raw['ids'] : explode( ',', (string) $raw['ids'] ) ) );
			if ( $ids && ! in_array( (int) get_queried_object_id(), $ids, true ) ) {
				return false;
			}
		}
		$now = time();
		foreach ( array(
			'from'  => 1,
			'until' => -1,
		) as $key => $direction ) {
			if ( empty( $raw[ $key ] ) || ! is_string( $raw[ $key ] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2})?/', $raw[ $key ] ) ) {
				continue;
			}
			$date = date_create( $raw[ $key ], wp_timezone() );
			if ( $date && ( ( 1 === $direction && $now < $date->getTimestamp() ) || ( -1 === $direction && $now > $date->getTimestamp() ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Applies display rules and responsive settings to a rendered block.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public static function render( $content, $block ) {
		if ( ! empty( $block['attrs']['tfvVisibility'] ) && ! is_admin() && ! wp_is_serving_rest_request() && ! self::is_visible( $block['attrs']['tfvVisibility'] ) ) {
			return '';
		}
		if ( empty( $block['attrs']['tfvResponsive'] ) || '' === trim( (string) $content ) ) {
			return $content;
		}
		$settings = self::normalize( $block['attrs']['tfvResponsive'] );
		if ( ! $settings || ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $content;
		}
		$class = 'tfv-r-' . substr( md5( (string) wp_json_encode( $settings ) ), 0, 8 );
		$tags  = new \WP_HTML_Tag_Processor( $content );
		if ( ! $tags->next_tag() ) {
			return $content;
		}
		$tags->add_class( $class );
		if ( ! isset( self::$printed[ $class ] ) ) {
			self::$printed[ $class ] = true;
			wp_enqueue_style( 'tfv-studio-base' );
			// Identical settings share one rule set; the class is doubled for specificity over block styles.
			wp_add_inline_style( 'tfv-studio-base', self::css( $settings, '.' . $class . '.' . $class ) );
		}
		return $tags->get_updated_html();
	}
}
