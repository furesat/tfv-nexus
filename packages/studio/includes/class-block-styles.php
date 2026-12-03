<?php
/**
 * Site block styles: named style variations of core and TFV blocks.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * A block style is a named look for one or more block types, for example a
 * "Section" style for groups that also styles the headings, links and buttons
 * inside it. It is registered with WordPress (register_block_style with
 * style_data), so:
 *
 * - the editor offers it in the block sidebar (Styles);
 * - WordPress generates the CSS from theme.json-shaped data (colors,
 *   typography, spacing, border, shadow, nested elements and blocks);
 * - the customer edits it in Appearance → Editor → Styles → Blocks, and
 *   anything set on a single block still wins.
 *
 * Definitions are stored per site, so every project can have its own design
 * system without custom CSS. History allows rollback of every change.
 */
final class Block_Styles {

	const OPTION  = 'tfv_studio_block_styles';
	const HISTORY = 'tfv_studio_block_styles_history';
	const LIMIT   = 20;

	/** Theme.json style groups a style may use (WP_Theme_JSON::VALID_STYLES, without css). */
	const GROUPS = array( 'background', 'border', 'color', 'dimensions', 'filter', 'outline', 'shadow', 'spacing', 'typography' );

	/** Elements a style may target. */
	const ELEMENTS = array( 'link', 'heading', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'button', 'caption', 'cite' );

	/** Pseudo states for link and button elements. */
	const PSEUDO = array( ':hover', ':focus', ':focus-visible', ':active', ':visited' );

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Register the site's styles with WordPress.
	 *
	 * @return void
	 */
	public static function register() {
		// Native core/image style: caption remains editable in the standard
		// Gutenberg sidebar/canvas, while the overlay look is user-switchable.
		register_block_style(
			'core/image',
			array(
				'name'         => 'tfv-overlay-caption',
				'label'        => __( 'TFV Overlay Caption', 'tfv-dynamic-studio' ),
				'inline_style' => '.wp-block-image.is-style-tfv-overlay-caption{position:relative;overflow:hidden}.wp-block-image.is-style-tfv-overlay-caption img{display:block;width:100%;height:auto}.wp-block-image.is-style-tfv-overlay-caption figcaption{position:absolute;bottom:22px;left:30px;right:auto;width:auto;max-width:calc(100% - 60px);margin:0;padding:7px 11px;background:var(--wp--preset--color--tfv-surface,#f2eee4);color:var(--wp--preset--color--tfv-ink,#272927);font-size:10px;font-weight:600;letter-spacing:.15em;line-height:1.4}@media(max-width:580px){.wp-block-image.is-style-tfv-overlay-caption figcaption{bottom:14px;left:15px;max-width:calc(100% - 30px)}}',
			)
		);
		foreach ( self::all() as $style ) {
			foreach ( $style['blocks'] as $block ) {
				register_block_style(
					$block,
					array(
						'name'       => $style['name'],
						'label'      => $style['label'],
						'style_data' => $style['style'],
					)
				);
			}
		}
	}

	/**
	 * All stored styles, keyed by name.
	 *
	 * @return array
	 */
	public static function all() {
		$styles = get_option( self::OPTION, array() );
		return is_array( $styles ) ? $styles : array();
	}

	/**
	 * Styles with their use count on this site.
	 *
	 * @return array
	 */
	public static function describe() {
		$out = array();
		foreach ( self::all() as $name => $style ) {
			$style['class'] = 'is-style-' . $name;
			$out[]          = $style;
		}
		return array(
			'styles' => $out,
			'how'    => 'Apply a style to a block by adding the class is-style-<name> (the block sidebar Styles panel does this), or convert blocks with tfv-network/apply-block-style. The customer edits the look in Appearance → Editor → Styles → Blocks.',
		);
	}

	/**
	 * Create or update a style.
	 *
	 * @param array $input name, label, blocks, style.
	 * @return array|\WP_Error
	 */
	public static function save( $input ) {
		$clean = self::validate( $input );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$styles                   = self::all();
		$previous                 = isset( $styles[ $clean['name'] ] ) ? $styles[ $clean['name'] ] : null;
		$styles[ $clean['name'] ] = $clean;
		self::store( $styles );
		return array(
			'saved'    => $clean,
			'previous' => $previous,
			'summary'  => ( $previous ? 'Updated' : 'Created' ) . ' block style "' . $clean['label'] . '" (class is-style-' . $clean['name'] . ') for ' . implode( ', ', $clean['blocks'] ) . '.',
		);
	}

	/**
	 * Delete a style.
	 *
	 * @param string $name Style name.
	 * @return array|\WP_Error
	 */
	public static function delete( $name ) {
		$name   = sanitize_key( (string) $name );
		$styles = self::all();
		if ( ! isset( $styles[ $name ] ) ) {
			return new \WP_Error( 'tfv_block_style_missing', 'No block style named "' . $name . '".', array( 'status' => 404 ) );
		}
		$removed = $styles[ $name ];
		unset( $styles[ $name ] );
		self::store( $styles );
		return array(
			'deleted' => $removed,
			'summary' => 'Deleted block style "' . $removed['label'] . '". Blocks keep the class is-style-' . $name . ' but lose its look.',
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
			return new \WP_Error( 'tfv_block_style_history', 'Nothing to roll back.', array( 'status' => 404 ) );
		}
		$previous = array_pop( $history );
		update_option( self::OPTION, $previous, false );
		update_option( self::HISTORY, $history, false );
		return array(
			'styles'  => array_keys( $previous ),
			'summary' => 'Block styles restored to the previous version (' . count( $previous ) . ' styles).',
		);
	}

	/**
	 * Save a new set of styles and keep the old one in the history.
	 *
	 * @param array $styles Styles.
	 * @return void
	 */
	private static function store( $styles ) {
		$history   = get_option( self::HISTORY, array() );
		$history   = is_array( $history ) ? $history : array();
		$history[] = self::all();
		update_option( self::HISTORY, array_slice( $history, -self::LIMIT ), false );
		ksort( $styles );
		update_option( self::OPTION, $styles, false );
	}

	/**
	 * Validate a style definition.
	 *
	 * @param array $input Raw input.
	 * @return array|\WP_Error
	 */
	public static function validate( $input ) {
		$name = isset( $input['name'] ) ? trim( (string) $input['name'] ) : '';
		if ( ! preg_match( '~^[a-z][a-z0-9-]{1,40}$~', $name ) ) {
			return new \WP_Error( 'tfv_block_style_name', 'name: 2-41 characters, lowercase letters, digits and hyphens, starting with a letter (the block gets the class is-style-<name>).', array( 'status' => 400 ) );
		}
		$label  = isset( $input['label'] ) ? sanitize_text_field( (string) $input['label'] ) : '';
		$label  = '' !== $label ? $label : ucwords( str_replace( '-', ' ', $name ) );
		$blocks = isset( $input['blocks'] ) ? (array) $input['blocks'] : array();
		$blocks = array_values( array_unique( array_map( 'sanitize_text_field', array_map( 'strval', $blocks ) ) ) );
		if ( ! $blocks ) {
			return new \WP_Error( 'tfv_block_style_blocks', 'blocks: list the block types this style is for, e.g. ["core/group"].', array( 'status' => 400 ) );
		}
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( $blocks as $block ) {
			if ( ! $registry->is_registered( $block ) ) {
				return new \WP_Error( 'tfv_block_style_blocks', 'Unknown block type "' . $block . '".', array( 'status' => 400 ) );
			}
		}
		$errors = array();
		$style  = self::clean_style( isset( $input['style'] ) && is_array( $input['style'] ) ? $input['style'] : array(), 'style', $errors, 0 );
		if ( $errors ) {
			return new \WP_Error( 'tfv_block_style_invalid', 'Invalid style: ' . implode( '; ', array_slice( $errors, 0, 8 ) ) . '. Use theme.json style keys: ' . implode( ', ', self::GROUPS ) . ', elements {' . implode( ', ', self::ELEMENTS ) . '} and blocks {"core/heading": {...}}.', array( 'status' => 400 ) );
		}
		if ( ! $style ) {
			return new \WP_Error( 'tfv_block_style_invalid', 'style is empty.', array( 'status' => 400 ) );
		}
		return array(
			'name'   => $name,
			'label'  => $label,
			'blocks' => $blocks,
			'style'  => $style,
		);
	}

	/**
	 * Keep only theme.json style data with safe values.
	 *
	 * @param array  $data Style data.
	 * @param string $path Path for error messages.
	 * @param array  $errors Errors.
	 * @param int    $depth Nesting depth.
	 * @return array
	 */
	private static function clean_style( $data, $path, &$errors, $depth ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			$key = (string) $key;
			if ( in_array( $key, self::GROUPS, true ) ) {
				$clean = self::clean_values( $value, $path . '.' . $key, $errors );
				if ( null !== $clean && array() !== $clean ) {
					$out[ $key ] = $clean;
				}
			} elseif ( 'elements' === $key && is_array( $value ) && $depth < 2 ) {
				foreach ( $value as $element => $element_style ) {
					if ( ! in_array( (string) $element, self::ELEMENTS, true ) || ! is_array( $element_style ) ) {
						$errors[] = $path . '.elements.' . $element . ' is not an element';
						continue;
					}
					$clean = array();
					foreach ( $element_style as $sub => $sub_value ) {
						if ( in_array( (string) $sub, self::PSEUDO, true ) && is_array( $sub_value ) ) {
							$pseudo = self::clean_style( $sub_value, $path . '.elements.' . $element . '.' . $sub, $errors, 3 );
							if ( $pseudo ) {
								$clean[ $sub ] = $pseudo;
							}
						} else {
							$clean = array_merge( $clean, self::clean_style( array( $sub => $sub_value ), $path . '.elements.' . $element, $errors, 3 ) );
						}
					}
					if ( $clean ) {
						$out['elements'][ $element ] = $clean;
					}
				}
			} elseif ( 'blocks' === $key && is_array( $value ) && $depth < 1 ) {
				$registry = \WP_Block_Type_Registry::get_instance();
				foreach ( $value as $block => $block_style ) {
					if ( ! $registry->is_registered( (string) $block ) || ! is_array( $block_style ) ) {
						$errors[] = $path . '.blocks.' . $block . ' is not a registered block';
						continue;
					}
					$clean = self::clean_style( $block_style, $path . '.blocks.' . $block, $errors, 1 );
					if ( $clean ) {
						$out['blocks'][ $block ] = $clean;
					}
				}
			} else {
				$errors[] = $path . '.' . $key . ' is not allowed';
			}
		}
		return $out;
	}

	/**
	 * Clean the values of one style group (strings, or nested sides).
	 *
	 * @param mixed  $value Value.
	 * @param string $path Path.
	 * @param array  $errors Errors.
	 * @return mixed
	 */
	private static function clean_values( $value, $path, &$errors ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $key => $item ) {
				if ( ! preg_match( '~^[a-zA-Z]{1,30}$~', (string) $key ) ) {
					$errors[] = $path . '.' . $key . ' is not a style property';
					continue;
				}
				$clean = self::clean_values( $item, $path . '.' . $key, $errors );
				if ( null !== $clean && array() !== $clean ) {
					$out[ $key ] = $clean;
				}
			}
			return $out;
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return (string) $value;
		}
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return null;
		}
		$value = trim( $value );
		if ( strlen( $value ) > 300 || preg_match( '~[<>{};]|/\*|\\\\|expression\s*\(|url\s*\(\s*[\'"]?\s*javascript:~i', $value ) ) {
			$errors[] = $path . ' has an unsafe value';
			return null;
		}
		return $value;
	}
}
