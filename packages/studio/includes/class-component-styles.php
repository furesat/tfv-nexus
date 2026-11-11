<?php
/**
 * Site-wide component design settings.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Component styles are named design settings for the inner parts of TFV
 * blocks (card title, accordion item, tab, timeline step, icon box, hero
 * heading) and for the site navigation and language switcher. WordPress
 * Global Styles cannot reach those inner parts, so without this the look ends
 * up in hand-written CSS that the customer cannot edit.
 *
 * Each setting becomes a CSS custom property (for example card.radius →
 * --tfv-card-radius) that the block stylesheets read with the current look as
 * fallback. A site without settings looks exactly as before. Settings can
 * differ on tablet and mobile. The customer edits them in TFV Studio →
 * Design → Components, agents with the component-styles abilities, and every
 * change is kept for rollback.
 */
final class Component_Styles {

	const OPTION  = 'tfv_studio_component_styles';
	const HISTORY = 'tfv_studio_component_styles_history';
	const LIMIT   = 20;
	const HANDLE  = 'tfv-studio-components';

	/** Default breakpoints (max-width in px) for tablet and mobile values. */
	const BREAKPOINTS = array(
		'tablet' => 1024,
		'mobile' => 600,
	);

	/**
	 * Components and their settings: name => type. Types: color, size,
	 * spacing, number, shadow, border, font, text, or a list of choices.
	 */
	const COMPONENTS = array(
		'card'      => array(
			'label' => 'Cards',
			'props' => array(
				'background'          => 'color',
				'border'              => 'border',
				'radius'              => 'size',
				'shadow'              => 'shadow',
				'hoverShadow'         => 'shadow',
				'hoverLift'           => 'size',
				'padding'             => 'spacing',
				'mediaRadius'         => 'size',
				'titleFont'           => 'font',
				'titleSize'           => 'size',
				'titleWeight'         => 'number',
				'titleTracking'       => 'size',
				'titleLineHeight'     => 'number',
				'titleColor'          => 'color',
				'titleMargin'         => 'spacing',
				'textSize'            => 'size',
				'textLineHeight'      => 'number',
				'textColor'           => 'color',
				'textMargin'          => 'spacing',
				'priceFont'           => 'font',
				'priceSize'           => 'size',
				'priceWeight'         => 'number',
				'priceColor'          => 'color',
				'linkBackground'      => 'color',
				'linkColor'           => 'color',
				'linkHoverBackground' => 'color',
				'linkRadius'          => 'size',
				'linkPadding'         => 'spacing',
				'linkSize'            => 'size',
				'linkWeight'          => 'number',
				'badgeBackground'     => 'color',
				'badgeColor'          => 'color',
				'badgeSize'           => 'size',
				'badgeWeight'         => 'number',
				'badgeRadius'         => 'size',
			),
		),
		'accordion' => array(
			'label' => 'Accordion',
			'props' => array(
				'gap'              => 'size',
				'itemBackground'   => 'color',
				'itemBorder'       => 'border',
				'itemRadius'       => 'size',
				'itemPadding'      => 'spacing',
				'summaryPadding'   => 'spacing',
				'summaryMinHeight' => 'size',
				'titleFont'        => 'font',
				'titleSize'        => 'size',
				'titleWeight'      => 'number',
				'titleLineHeight'  => 'number',
				'titleColor'       => 'color',
				'bodyPadding'      => 'spacing',
				'bodyLineHeight'   => 'number',
				'focusColor'       => 'color',
			),
		),
		'tabs'      => array(
			'label' => 'Tabs',
			'props' => array(
				'listGap'          => 'size',
				'listWrap'         => array( 'wrap', 'scroll' ),
				'listBorder'       => 'border',
				'listPadding'      => 'spacing',
				'tabBackground'    => 'color',
				'tabColor'         => 'color',
				'tabBorder'        => 'border',
				'tabRadius'        => 'size',
				'tabPadding'       => 'spacing',
				'tabSize'          => 'size',
				'tabWeight'        => 'number',
				'activeBackground' => 'color',
				'activeColor'      => 'color',
				'activeBorder'     => 'color',
				'panelPadding'     => 'spacing',
				'panelMinHeight'   => 'size',
				'panelLineHeight'  => 'number',
			),
		),
		'timeline'  => array(
			'label' => 'Timeline',
			'props' => array(
				'stepBackground'   => 'color',
				'stepBorder'       => 'border',
				'stepRadius'       => 'size',
				'stepMargin'       => 'spacing',
				'summaryPadding'   => 'spacing',
				'summaryMinHeight' => 'size',
				'titleFont'        => 'font',
				'titleSize'        => 'size',
				'titleWeight'      => 'number',
				'titleTracking'    => 'size',
				'titleLineHeight'  => 'number',
				'bodyLineHeight'   => 'number',
				'imageRadius'      => 'size',
			),
		),
		'iconbox'   => array(
			'label' => 'Icon box',
			'props' => array(
				'background'      => 'color',
				'border'          => 'border',
				'radius'          => 'size',
				'padding'         => 'spacing',
				'iconColor'       => 'color',
				'titleFont'       => 'font',
				'titleSize'       => 'size',
				'titleWeight'     => 'number',
				'titleLineHeight' => 'number',
				'textLineHeight'  => 'number',
			),
		),
		'map'       => array(
			'label' => 'Map',
			'props' => array(
				'radius'  => 'size',
				'padding' => 'spacing',
			),
		),
		'hero'      => array(
			'label' => 'Hero',
			'props' => array(
				'headingFont'       => 'font',
				'headingSize'       => 'size',
				'headingWeight'     => 'number',
				'headingTracking'   => 'size',
				'headingLineHeight' => 'number',
				'headingShadow'     => 'shadow',
				'headingMaxWidth'   => 'size',
				'textSize'          => 'size',
				'textLineHeight'    => 'number',
				'textMaxWidth'      => 'size',
				'contentPadding'    => 'spacing',
				'buttonRadius'      => 'size',
			),
		),
		'nav'       => array(
			'label' => 'Navigation',
			'props' => array(
				'linkSize'              => 'size',
				'linkWeight'            => 'number',
				'linkTracking'          => 'size',
				'itemGap'               => 'size',
				'rowGap'                => 'size',
				'linkPadding'           => 'spacing',
				'linkHoverColor'        => 'color',
				'overlayLinkSize'       => 'size',
				'overlayLinkLineHeight' => 'number',
				'overlayLinkPadding'    => 'spacing',
				'overlayGap'            => 'size',
				'overlayAlign'          => array( 'start', 'center', 'stretch' ),
				'focusColor'            => 'color',
				'buttonBackground'      => 'color',
				'buttonColor'           => 'color',
				'buttonRadius'          => 'size',
				'buttonPadding'         => 'spacing',
			),
		),
		'language'  => array(
			'label' => 'Language switcher',
			'props' => array(
				'gap'              => 'size',
				'size'             => 'size',
				'weight'           => 'number',
				'padding'          => 'spacing',
				'radius'           => 'size',
				'minWidth'         => 'size',
				'minHeight'        => 'size',
				'color'            => 'color',
				'borderColor'      => 'color',
				'activeBackground' => 'color',
				'activeColor'      => 'color',
				'activeBorder'     => 'color',
				'activeOutline'    => 'color',
				'desktopPlacement' => array( 'inline', 'row' ),
				'mobilePlacement'  => array( 'end', 'bottom' ),
			),
		),
	);

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'init', array( __CLASS__, 'register_link_styles' ), 20 );
	}

	/**
	 * Navigation link styles: show a link only in the mobile menu, or as a
	 * button there (for example "Enquire now" when the header button is
	 * hidden on phones).
	 *
	 * @return void
	 */
	public static function register_link_styles() {
		if ( ! function_exists( 'register_block_style' ) ) {
			return;
		}
		register_block_style(
			'core/navigation-link',
			array(
				'name'  => 'tfv-mobile-only',
				'label' => __( 'Only in mobile menu', 'tfv-dynamic-studio' ),
			)
		);
		register_block_style(
			'core/navigation-link',
			array(
				'name'  => 'tfv-mobile-button',
				'label' => __( 'Button in mobile menu only', 'tfv-dynamic-studio' ),
			)
		);
		register_block_style(
			'core/navigation-link',
			array(
				'name'  => 'tfv-desktop-only',
				'label' => __( 'Only in desktop menu', 'tfv-dynamic-studio' ),
			)
		);
	}

	/**
	 * Stored settings.
	 *
	 * @return array { components: {name: {prop: value, tablet: {}, mobile: {}}}, breakpoints: {} }
	 */
	public static function get() {
		$data = get_option( self::OPTION, array() );
		$data = is_array( $data ) ? $data : array();
		return array(
			'components'  => isset( $data['components'] ) && is_array( $data['components'] ) ? $data['components'] : array(),
			'breakpoints' => isset( $data['breakpoints'] ) && is_array( $data['breakpoints'] ) ? array_merge( self::BREAKPOINTS, $data['breakpoints'] ) : self::BREAKPOINTS,
		);
	}

	/**
	 * CSS custom property for a setting.
	 *
	 * @param string $component Component.
	 * @param string $prop Setting.
	 * @return string
	 */
	public static function var_name( $component, $prop ) {
		return '--tfv-' . $component . '-' . strtolower( preg_replace( '~([a-z])([A-Z])~', '$1-$2', $prop ) );
	}

	/**
	 * Settings, schema and how to use them (for agents and the admin screen).
	 *
	 * @return array
	 */
	public static function describe() {
		$schema = array();
		foreach ( self::COMPONENTS as $name => $component ) {
			$props = array();
			foreach ( $component['props'] as $prop => $type ) {
				$props[ $prop ] = array(
					'type' => is_array( $type ) ? 'choice' : $type,
					'var'  => self::var_name( $name, $prop ),
				) + ( is_array( $type ) ? array( 'choices' => $type ) : array() );
			}
			$schema[ $name ] = array(
				'label' => $component['label'],
				'props' => $props,
			);
		}
		return array(
			'settings' => self::get(),
			'schema'   => $schema,
			'how'      => 'Set the look of TFV block parts and the navigation site-wide instead of writing CSS: {"card": {"radius": "11px", "titleSize": "19px", "mobile": {"padding": "10px"}}}. Values are CSS values; "palette:<slug>" means the palette color, "font:<slug>" the font family preset. tablet/mobile hold values for max-width breakpoints (breakpoints: {"tablet": 1024, "mobile": 600}). Navigation links can use the styles is-style-tfv-mobile-only, is-style-tfv-mobile-button and is-style-tfv-desktop-only. The customer edits all of it in TFV Studio → Design → Components.',
		);
	}

	/**
	 * Merge new settings into the stored ones. A null or "" value removes a setting.
	 *
	 * @param array $input { components: {...}, breakpoints: {...}, replace: bool } or the components directly.
	 * @return array|\WP_Error
	 */
	public static function save( $input ) {
		$input = is_array( $input ) ? $input : array();
		if ( ! isset( $input['components'] ) && ! isset( $input['breakpoints'] ) ) {
			$input = array( 'components' => $input );
		}
		$clean = self::validate( $input );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$current = ! empty( $input['replace'] ) ? array(
			'components'  => array(),
			'breakpoints' => self::BREAKPOINTS,
		) : self::get();
		foreach ( $clean['components'] as $name => $values ) {
			$merged = isset( $current['components'][ $name ] ) ? $current['components'][ $name ] : array();
			foreach ( $values as $key => $value ) {
				if ( in_array( $key, array( 'tablet', 'mobile' ), true ) ) {
					$sub = isset( $merged[ $key ] ) ? $merged[ $key ] : array();
					foreach ( $value as $prop => $item ) {
						if ( null === $item ) {
							unset( $sub[ $prop ] );
						} else {
							$sub[ $prop ] = $item;
						}
					}
					if ( $sub ) {
						$merged[ $key ] = $sub;
					} else {
						unset( $merged[ $key ] );
					}
				} elseif ( null === $value ) {
					unset( $merged[ $key ] );
				} else {
					$merged[ $key ] = $value;
				}
			}
			if ( $merged ) {
				$current['components'][ $name ] = $merged;
			} else {
				unset( $current['components'][ $name ] );
			}
		}
		$current['breakpoints'] = array_merge( $current['breakpoints'], $clean['breakpoints'] );
		self::store( $current );
		$count = 0;
		foreach ( $current['components'] as $values ) {
			foreach ( $values as $key => $value ) {
				$count += is_array( $value ) ? count( $value ) : 1;
			}
		}
		return array(
			'settings' => self::get(),
			'summary'  => 'Component styles saved (' . $count . ' settings in ' . count( $current['components'] ) . ' components).',
		);
	}

	/**
	 * Undo the last change.
	 *
	 * @return array|\WP_Error
	 */
	public static function rollback() {
		$history = get_option( self::HISTORY, array() );
		if ( ! is_array( $history ) || ! $history ) {
			return new \WP_Error( 'tfv_component_styles_history', 'Nothing to roll back.', array( 'status' => 404 ) );
		}
		$previous = array_pop( $history );
		update_option( self::OPTION, $previous, false );
		update_option( self::HISTORY, $history, false );
		return array(
			'settings' => self::get(),
			'summary'  => 'Component styles restored to the previous version.',
		);
	}

	/**
	 * Save and keep the previous version.
	 *
	 * @param array $data Settings.
	 * @return void
	 */
	private static function store( $data ) {
		$history   = get_option( self::HISTORY, array() );
		$history   = is_array( $history ) ? $history : array();
		$history[] = get_option( self::OPTION, array() );
		update_option( self::HISTORY, array_slice( $history, -self::LIMIT ), false );
		ksort( $data['components'] );
		update_option( self::OPTION, $data, false );
	}

	/**
	 * Validate settings. Unknown components or settings and unsafe values are errors.
	 *
	 * @param array $input { components, breakpoints }.
	 * @return array|\WP_Error Clean { components, breakpoints } where null means "remove".
	 */
	public static function validate( $input ) {
		$errors     = array();
		$out        = array(
			'components'  => array(),
			'breakpoints' => array(),
		);
		$components = isset( $input['components'] ) && is_array( $input['components'] ) ? $input['components'] : array();
		foreach ( $components as $name => $values ) {
			$name = (string) $name;
			if ( ! isset( self::COMPONENTS[ $name ] ) ) {
				$errors[] = 'unknown component "' . $name . '" (use ' . implode( ', ', array_keys( self::COMPONENTS ) ) . ')';
				continue;
			}
			if ( ! is_array( $values ) ) {
				$errors[] = $name . ' must be an object';
				continue;
			}
			foreach ( $values as $prop => $value ) {
				$prop = (string) $prop;
				if ( in_array( $prop, array( 'tablet', 'mobile' ), true ) ) {
					if ( ! is_array( $value ) ) {
						$errors[] = $name . '.' . $prop . ' must be an object';
						continue;
					}
					foreach ( $value as $sub => $item ) {
						$clean = self::clean( $name, (string) $sub, $item, $errors, $name . '.' . $prop . '.' . $sub, true );
						if ( false !== $clean ) {
							$out['components'][ $name ][ $prop ][ (string) $sub ] = $clean;
						}
					}
					continue;
				}
				$clean = self::clean( $name, $prop, $value, $errors, $name . '.' . $prop, false );
				if ( false !== $clean ) {
					$out['components'][ $name ][ $prop ] = $clean;
				}
			}
		}
		if ( isset( $input['breakpoints'] ) && is_array( $input['breakpoints'] ) ) {
			foreach ( $input['breakpoints'] as $key => $value ) {
				if ( ! isset( self::BREAKPOINTS[ $key ] ) || ! is_numeric( $value ) || $value < 320 || $value > 1600 ) {
					$errors[] = 'breakpoints.' . $key . ': tablet or mobile, 320-1600 (px)';
					continue;
				}
				$out['breakpoints'][ $key ] = (int) $value;
			}
		}
		if ( $errors ) {
			return new \WP_Error( 'tfv_component_styles_invalid', 'Invalid component styles: ' . implode( '; ', array_slice( $errors, 0, 8 ) ) . '. See list-component-styles for the settings of each component.', array( 'status' => 400 ) );
		}
		return $out;
	}

	/**
	 * Clean one value.
	 *
	 * @param string $component Component.
	 * @param string $prop Setting.
	 * @param mixed  $value Value.
	 * @param array  $errors Errors.
	 * @param string $path Path for messages.
	 * @param bool   $responsive Whether this is a tablet/mobile value.
	 * @return string|null|false Clean value, null to remove, false when invalid.
	 */
	private static function clean( $component, $prop, $value, &$errors, $path, $responsive ) {
		$props = self::COMPONENTS[ $component ]['props'];
		if ( ! isset( $props[ $prop ] ) ) {
			$errors[] = $path . ' is not a setting of ' . $component;
			return false;
		}
		if ( null === $value || '' === $value ) {
			return null;
		}
		$type = $props[ $prop ];
		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}
		if ( ! is_string( $value ) ) {
			$errors[] = $path . ' must be a string';
			return false;
		}
		$value = trim( $value );
		if ( is_array( $type ) ) {
			if ( $responsive || ! in_array( $value, $type, true ) ) {
				$errors[] = $path . ( $responsive ? ' cannot differ per device' : ' must be one of ' . implode( ', ', $type ) );
				return false;
			}
			return $value;
		}
		if ( strlen( $value ) > 200 || preg_match( '~[<>{};\\\\@]|/\*|\*/|expression\s*\(|url\s*\(|javascript:|!important~i', $value ) ) {
			$errors[] = $path . ' has an unsafe value';
			return false;
		}
		$patterns = array(
			'color'  => '~^(palette:[a-z0-9-]+|#[0-9a-fA-F]{3,8}|[a-zA-Z]+|(rgb|rgba|hsl|hsla|color-mix|var)\([a-zA-Z0-9#%.,\s()-]+\))$~',
			'number' => '~^([0-9.]+|var\(--[a-z0-9-]+\)|normal)$~',
			'font'   => '~^(font:[a-z0-9-]+|[a-zA-Z0-9\s,"\'-]+|var\(--[a-z0-9-]+\))$~',
		);
		if ( isset( $patterns[ $type ] ) && ! preg_match( $patterns[ $type ], $value ) ) {
			$errors[] = $path . ' is not a valid ' . $type;
			return false;
		}
		if ( in_array( $type, array( 'size', 'spacing', 'shadow', 'border', 'text' ), true ) && ! preg_match( '~^[a-zA-Z0-9#%.,\s()+*/"\'_-]+$~', $value ) ) {
			$errors[] = $path . ' is not a valid ' . $type;
			return false;
		}
		return $value;
	}

	/**
	 * Resolve palette and font shorthands.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function resolve( $value ) {
		if ( 0 === strpos( $value, 'palette:' ) ) {
			return 'var(--wp--preset--color--' . substr( $value, 8 ) . ')';
		}
		if ( 0 === strpos( $value, 'font:' ) ) {
			return 'var(--wp--preset--font-family--' . substr( $value, 5 ) . ')';
		}
		return $value;
	}

	/**
	 * Generated CSS: custom properties, device values and the navigation rules
	 * for the settings in use.
	 *
	 * @param array|null $data Settings (default: stored).
	 * @return string
	 */
	public static function css( $data = null ) {
		$data   = null === $data ? self::get() : $data;
		$root   = '';
		$device = array(
			'tablet' => '',
			'mobile' => '',
		);
		$set    = array();
		$scope  = array(
			'tablet' => 1,
			'mobile' => 2,
		);
		foreach ( $data['components'] as $name => $values ) {
			if ( ! isset( self::COMPONENTS[ $name ] ) ) {
				continue;
			}
			foreach ( $values as $prop => $value ) {
				if ( isset( $device[ $prop ] ) && is_array( $value ) ) {
					foreach ( $value as $sub => $item ) {
						if ( isset( self::COMPONENTS[ $name ]['props'][ $sub ] ) && ! is_array( self::COMPONENTS[ $name ]['props'][ $sub ] ) ) {
							$device[ $prop ] .= self::var_name( $name, $sub ) . ':' . self::resolve( (string) $item ) . ';';
							$key              = $name . '.' . $sub;
							$set[ $key ]      = isset( $set[ $key ] ) ? min( $set[ $key ], $scope[ $prop ] ) : $scope[ $prop ];
						}
					}
				} elseif ( isset( self::COMPONENTS[ $name ]['props'][ $prop ] ) && is_string( $value ) ) {
					if ( is_array( self::COMPONENTS[ $name ]['props'][ $prop ] ) ) {
						$set[ $name . '.' . $prop . '=' . $value ] = 0;
					} else {
						$root .= self::var_name( $name, $prop ) . ':' . self::resolve( $value ) . ';';
					}
					$set[ $name . '.' . $prop ] = 0;
				}
			}
		}
		$css = '' !== $root ? ':root{' . $root . '}' : '';
		foreach ( array( 'tablet', 'mobile' ) as $key ) {
			if ( '' !== $device[ $key ] ) {
				$css .= '@media (max-width:' . (int) $data['breakpoints'][ $key ] . 'px){:root{' . $device[ $key ] . '}}';
			}
		}
		return $css . self::rules( $set, $data['breakpoints'] );
	}

	/**
	 * Rules that only exist while their setting is used: settings for core
	 * blocks and for parts whose default comes from the theme (headings), and
	 * choices. A setting used only on tablet or mobile gets its rule only there.
	 *
	 * @param array $set Settings in use: "component.prop" => 0 (all), 1 (tablet), 2 (mobile); choices as "component.prop=value".
	 * @param array $breakpoints Breakpoints.
	 * @return string
	 */
	private static function rules( $set, $breakpoints ) {
		$open  = '.wp-block-navigation__responsive-container.is-menu-open';
		$rules = array(
			'nav.linkSize'                    => ':root .wp-block-navigation{font-size:var(--tfv-nav-link-size)}',
			'nav.linkWeight'                  => ':root .wp-block-navigation{font-weight:var(--tfv-nav-link-weight)}',
			'nav.linkTracking'                => ':root .wp-block-navigation{letter-spacing:var(--tfv-nav-link-tracking)}',
			'nav.itemGap'                     => '.wp-block-navigation__responsive-container:not(.is-menu-open) .wp-block-navigation__container{column-gap:var(--tfv-nav-item-gap)}',
			'nav.rowGap'                      => '.wp-block-navigation__responsive-container:not(.is-menu-open) .wp-block-navigation__container{row-gap:var(--tfv-nav-row-gap)}',
			'nav.linkPadding'                 => '.wp-block-navigation .wp-block-navigation__container>.wp-block-navigation-item>.wp-block-navigation-item__content{padding:var(--tfv-nav-link-padding)}',
			'nav.linkHoverColor'              => '.wp-block-navigation .wp-block-navigation-item__content:hover,.wp-block-navigation .wp-block-navigation-item__content:focus-visible{color:var(--tfv-nav-link-hover-color)}',
			'nav.overlayLinkSize'             => $open . ' .wp-block-navigation-item__content{font-size:var(--tfv-nav-overlay-link-size)}',
			'nav.overlayLinkLineHeight'       => $open . ' .wp-block-navigation-item__content{line-height:var(--tfv-nav-overlay-link-line-height)}',
			'nav.overlayLinkPadding'          => $open . ' .wp-block-navigation__container>.wp-block-navigation-item>.wp-block-navigation-item__content{padding:var(--tfv-nav-overlay-link-padding)}',
			'nav.overlayGap'                  => $open . ' .wp-block-navigation__responsive-container-content .wp-block-navigation__container{row-gap:var(--tfv-nav-overlay-gap)}',
			'nav.overlayAlign=start'          => $open . ' .wp-block-navigation__responsive-container-content,' . $open . ' .wp-block-navigation__responsive-container-content .wp-block-navigation__container{align-items:flex-start}',
			'nav.overlayAlign=center'         => $open . ' .wp-block-navigation__responsive-container-content,' . $open . ' .wp-block-navigation__responsive-container-content .wp-block-navigation__container{align-items:center}',
			'nav.overlayAlign=stretch'        => $open . ' .wp-block-navigation__responsive-container-content,' . $open . ' .wp-block-navigation__responsive-container-content .wp-block-navigation__container{align-items:stretch}' . $open . ' .wp-block-navigation__responsive-container-content .wp-block-navigation__container{width:100%}',
			'nav.focusColor'                  => '.wp-block-navigation a:focus-visible,.wp-block-navigation button:focus-visible{outline:3px solid var(--tfv-nav-focus-color);outline-offset:4px}',
			'accordion.itemBorder'            => ':root .tfv-accordion .tfv-accordion__item{border:var(--tfv-accordion-item-border)}',
			'accordion.titleFont'             => ':root .tfv-accordion__title{font-family:var(--tfv-accordion-title-font)}',
			'accordion.titleLineHeight'       => ':root .tfv-accordion__title{line-height:var(--tfv-accordion-title-line-height)}',
			'accordion.titleColor'            => ':root .tfv-accordion__title{color:var(--tfv-accordion-title-color)}',
			'accordion.bodyLineHeight'        => '.tfv-accordion__body{line-height:var(--tfv-accordion-body-line-height)}',
			'accordion.focusColor'            => '.tfv-accordion__summary:focus-visible{outline:3px solid var(--tfv-accordion-focus-color);outline-offset:-4px}',
			'tabs.tabBorder'                  => ':root .tfv-tabs .tfv-tabs__tab{border:var(--tfv-tabs-tab-border)}',
			'tabs.panelLineHeight'            => '.tfv-tabs__panel{line-height:var(--tfv-tabs-panel-line-height)}',
			'tabs.listWrap=scroll'            => '.tfv-tabs__list{flex-wrap:nowrap;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:thin}.tfv-tabs__tab{flex:0 0 auto;white-space:nowrap}',
			'iconbox.titleFont'               => ':root .tfv-iconbox__title{font-family:var(--tfv-iconbox-title-font)}',
			'iconbox.titleSize'               => ':root .tfv-iconbox__title{font-size:var(--tfv-iconbox-title-size)}',
			'iconbox.titleWeight'             => ':root .tfv-iconbox__title{font-weight:var(--tfv-iconbox-title-weight)}',
			'iconbox.titleLineHeight'         => ':root .tfv-iconbox__title{line-height:var(--tfv-iconbox-title-line-height)}',
			'iconbox.textLineHeight'          => '.tfv-iconbox__text{line-height:var(--tfv-iconbox-text-line-height)}',
			'language.desktopPlacement=row'   => '@media (min-width:' . ( (int) $breakpoints['tablet'] + 1 ) . 'px){.wp-block-navigation__responsive-container:not(.is-menu-open) .wp-block-navigation__container:has(>.tfv-nm-language-item){flex-wrap:wrap}.wp-block-navigation__responsive-container:not(.is-menu-open) .tfv-nm-language-item{display:flex;flex-basis:100%;justify-content:center;margin-inline-start:0}}',
			'language.mobilePlacement=bottom' => $open . ' .wp-block-navigation__responsive-close,' . $open . ' .wp-block-navigation__responsive-dialog{display:flex;flex-direction:column;box-sizing:border-box;min-height:100%}' . $open . ' .wp-block-navigation__responsive-dialog,' . $open . ' .wp-block-navigation__responsive-container-content{flex:1 1 auto}' . $open . ' .wp-block-navigation__responsive-container-content>.wp-block-navigation__container{flex:1 1 auto;width:100%}' . $open . ' .tfv-nm-language-item{display:flex;justify-content:center;margin-top:auto}',
		);
		$out   = array( '', '', '' );
		foreach ( $rules as $key => $rule ) {
			if ( isset( $set[ $key ] ) ) {
				$out[ $set[ $key ] ] .= $rule;
			}
		}
		$css = $out[0];
		if ( '' !== $out[1] ) {
			$css .= '@media (max-width:' . (int) $breakpoints['tablet'] . 'px){' . $out[1] . '}';
		}
		if ( '' !== $out[2] ) {
			$css .= '@media (max-width:' . (int) $breakpoints['mobile'] . 'px){' . $out[2] . '}';
		}
		return $css;
	}

	/**
	 * Rules that use a setting, for tests and the documentation.
	 *
	 * @return array
	 */
	public static function conditional_vars() {
		preg_match_all( '~var\((--tfv-[a-z-]+)\)~', self::rules( array_fill_keys( array_keys( self::all_keys() ), 0 ), self::BREAKPOINTS ), $m );
		return array_unique( $m[1] );
	}

	/**
	 * Every "component.prop" key.
	 *
	 * @return array
	 */
	private static function all_keys() {
		$keys = array();
		foreach ( self::COMPONENTS as $name => $component ) {
			foreach ( array_keys( $component['props'] ) as $prop ) {
				$keys[ $name . '.' . $prop ] = true;
			}
		}
		return $keys;
	}

	/**
	 * Print the generated CSS on the front end and in the editor canvas.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$css = self::css();
		if ( wp_style_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		wp_register_style( self::HANDLE, false, array(), TFV_STUDIO_VERSION );
		wp_enqueue_style( self::HANDLE );
		wp_add_inline_style( self::HANDLE, self::static_css() . $css );
	}

	/**
	 * CSS for the navigation link styles (always available, the classes only
	 * appear when the customer chooses the style).
	 *
	 * @return string
	 */
	public static function static_css() {
		$open = '.wp-block-navigation__responsive-container.is-menu-open';
		return '.wp-block-navigation .is-style-tfv-mobile-only,.wp-block-navigation .is-style-tfv-mobile-button{display:none}'
			. $open . ' .is-style-tfv-mobile-only,' . $open . ' .is-style-tfv-mobile-button{display:flex}'
			. $open . ' .is-style-tfv-desktop-only{display:none}'
			. '.wp-block-navigation ' . $open . ' .wp-block-navigation__container>.is-style-tfv-mobile-button>.wp-block-navigation-item__content{background:var(--tfv-nav-button-background,var(--tfv-color-accent,currentColor));color:var(--tfv-nav-button-color,#fff);border-radius:var(--tfv-nav-button-radius,var(--tfv-radius-button,6px));padding:var(--tfv-nav-button-padding,12px 18px);text-decoration:none}'
			. '.editor-styles-wrapper .wp-block-navigation .is-style-tfv-mobile-only,.editor-styles-wrapper .wp-block-navigation .is-style-tfv-mobile-button{display:flex;opacity:.55}';
	}
}
