<?php
/**
 * Global design system: presets, tokens, fonts and Global Styles integration.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * The design system is non-destructive by construction:
 *
 * - Presets are injected into the *theme* layer of theme.json through the
 *   `wp_theme_json_data_theme` filter. Nothing is written to the user's
 *   Global Styles post, to templates or to content.
 * - Everything a customer changes in Site Editor → Styles lives in the *user*
 *   layer, which sits above the theme layer and therefore always wins.
 * - Switching a preset only changes one per-site option; the previous state
 *   is kept in a small history so it can be rolled back.
 */
final class Design_System {

	const OPTION         = 'tfv_studio_design';
	const HISTORY_OPTION = 'tfv_studio_design_history';
	const HISTORY_SIZE   = 10;
	const CUSTOM_OPTION  = 'tfv_studio_custom_presets';

	/**
	 * Neutral defaults for tokens that not every preset defines.
	 */
	const TOKEN_DEFAULTS = array( 'heading_scale' => 1 );

	/**
	 * Tokens every preset must define.
	 */
	const REQUIRED_TOKENS = array( 'primary', 'on_primary', 'accent', 'surface', 'surface_alt', 'ink', 'muted', 'line', 'heading_font', 'body_font', 'heading_weight', 'heading_tracking', 'heading_transform', 'radius', 'button_radius', 'button_transform', 'shadow', 'content_width', 'wide_width', 'section_spacing' );

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'wp_theme_json_data_theme', array( __CLASS__, 'filter_theme_json' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue_tokens' ), 5 );
		add_action( 'wp_head', array( __CLASS__, 'preload_fonts' ), 2 );
	}

	/**
	 * Bundled font families (all SIL OFL 1.1, self-hosted, no third-party requests).
	 *
	 * @return array
	 */
	public static function fonts() {
		return array(
			'cormorant-garamond' => array(
				'name'   => 'Cormorant Garamond',
				'stack'  => '"Cormorant Garamond", "Iowan Old Style", Georgia, serif',
				'weight' => '300 700',
			),
			'barlow-condensed'   => array(
				'name'   => 'Barlow Condensed',
				'stack'  => '"Barlow Condensed", "Arial Narrow", Impact, sans-serif',
				'weight' => '400 800',
			),
			'playfair-display'   => array(
				'name'   => 'Playfair Display',
				'stack'  => '"Playfair Display", "Iowan Old Style", Georgia, serif',
				'weight' => '400 900',
			),
			'bodoni-moda'        => array(
				'name'   => 'Bodoni Moda',
				'stack'  => '"Bodoni Moda", Didot, "Bodoni 72", Georgia, serif',
				'weight' => '400 900',
			),
			'fraunces'           => array(
				'name'   => 'Fraunces',
				'stack'  => 'Fraunces, "Iowan Old Style", Georgia, serif',
				'weight' => '100 900',
			),
			'inter'              => array(
				'name'   => 'Inter',
				'stack'  => 'Inter, "Helvetica Neue", Helvetica, Arial, sans-serif',
				'weight' => '100 900',
			),
			'dm-sans'            => array(
				'name'   => 'DM Sans',
				'stack'  => '"DM Sans", "Helvetica Neue", Helvetica, Arial, sans-serif',
				'weight' => '100 1000',
			),
			'manrope'            => array(
				'name'   => 'Manrope',
				'stack'  => 'Manrope, "Helvetica Neue", Helvetica, Arial, sans-serif',
				'weight' => '200 800',
			),
			'jost'               => array(
				'name'   => 'Jost',
				'stack'  => 'Jost, Futura, "Century Gothic", "Helvetica Neue", Arial, sans-serif',
				'weight' => '100 900',
			),
			'outfit'             => array(
				'name'   => 'Outfit',
				'stack'  => 'Outfit, "Avenir Next", "Helvetica Neue", Arial, sans-serif',
				'weight' => '100 900',
			),
			'space-grotesk'      => array(
				'name'   => 'Space Grotesk',
				'stack'  => '"Space Grotesk", "Helvetica Neue", Helvetica, Arial, sans-serif',
				'weight' => '300 700',
			),
			'newsreader'         => array(
				'name'   => 'Newsreader',
				'stack'  => 'Newsreader, "Iowan Old Style", Georgia, serif',
				'weight' => '200 800',
			),
		);
	}

	/**
	 * All presets.
	 *
	 * @return array
	 */
	public static function presets() {
		static $bundled = null;
		if ( null === $bundled || ! did_action( 'init' ) ) {
			/**
			 * Filters the available design presets.
			 *
			 * @param array $presets Presets keyed by slug.
			 */
			$bundled = apply_filters( 'tfv_studio_design_presets', require TFV_STUDIO_DIR . 'includes/presets.php' );
		}
		$presets = $bundled + self::custom_presets();
		foreach ( $presets as $slug => $preset ) {
			// Tokens added in later versions get their neutral default.
			$presets[ $slug ]['tokens'] = $preset['tokens'] + self::TOKEN_DEFAULTS;
		}
		return $presets;
	}

	/**
	 * Presets saved by the site owner ("My presets"), stored per site.
	 *
	 * @return array
	 */
	public static function custom_presets() {
		$stored = get_option( self::CUSTOM_OPTION, array() );
		$out    = array();
		if ( ! is_array( $stored ) ) {
			return $out;
		}
		foreach ( $stored as $slug => $preset ) {
			if ( 0 !== strpos( (string) $slug, 'custom-' ) || empty( $preset['tokens'] ) || ! is_array( $preset['tokens'] ) ) {
				continue;
			}
			$tokens = self::sanitize_tokens( $preset['tokens'] );
			// Only complete token sets are usable as a preset.
			if ( count( array_intersect_key( $tokens, array_flip( self::REQUIRED_TOKENS ) ) ) !== count( self::REQUIRED_TOKENS ) ) {
				continue;
			}
			$out[ $slug ] = array(
				'label'       => isset( $preset['label'] ) ? sanitize_text_field( $preset['label'] ) : $slug,
				'description' => __( 'Your own preset, saved on this site.', 'tfv-dynamic-studio' ),
				'tokens'      => $tokens,
				'custom'      => true,
			);
		}
		return $out;
	}

	/**
	 * Saves the current design (preset + adjustments) as a named preset.
	 *
	 * @param string $label Preset name.
	 * @return string|\WP_Error Slug of the new preset.
	 */
	public static function save_custom_preset( $label ) {
		$label = trim( sanitize_text_field( (string) $label ) );
		if ( '' === $label ) {
			return new \WP_Error( 'tfv_missing_label', __( 'Please enter a name for the preset.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$stored = get_option( self::CUSTOM_OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		if ( count( $stored ) >= 30 ) {
			return new \WP_Error( 'tfv_too_many', __( 'You can save up to 30 presets. Delete one first.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$slug = 'custom-' . sanitize_title( $label );
		$base = $slug;
		$n    = 2;
		$all  = self::presets();
		while ( isset( $all[ $slug ] ) ) {
			$slug = $base . '-' . $n;
			++$n;
		}
		$stored[ $slug ] = array(
			'label'  => mb_substr( $label, 0, 60 ),
			'tokens' => self::sanitize_tokens( self::tokens() ),
		);
		update_option( self::CUSTOM_OPTION, $stored, false );
		return $slug;
	}

	/**
	 * Deletes a custom preset. The active preset cannot be deleted.
	 *
	 * @param string $slug Preset slug.
	 * @return true|\WP_Error
	 */
	public static function delete_custom_preset( $slug ) {
		$stored = get_option( self::CUSTOM_OPTION, array() );
		if ( ! is_array( $stored ) || ! isset( $stored[ $slug ] ) ) {
			return new \WP_Error( 'tfv_unknown_preset', __( 'Unknown design preset.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$state = self::state();
		if ( $state['preset'] === $slug ) {
			return new \WP_Error( 'tfv_preset_in_use', __( 'This preset is active. Apply another preset before deleting it.', 'tfv-dynamic-studio' ), array( 'status' => 409 ) );
		}
		unset( $stored[ $slug ] );
		update_option( self::CUSTOM_OPTION, $stored, false );
		return true;
	}

	/**
	 * Exports the current design as JSON (for moving a design to another site).
	 *
	 * @return string
	 */
	public static function export() {
		$state = self::state();
		return (string) wp_json_encode(
			array(
				'tfv_design' => 1,
				'preset'     => $state['preset'],
				'tokens'     => self::sanitize_tokens( self::tokens() ),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		);
	}

	/**
	 * Imports a design exported with export(). Only validated tokens are
	 * taken over; they become adjustments on top of the closest known preset.
	 *
	 * @param string $json Exported JSON.
	 * @return array|\WP_Error New state.
	 */
	public static function import( $json ) {
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) || empty( $data['tfv_design'] ) || empty( $data['tokens'] ) || ! is_array( $data['tokens'] ) ) {
			return new \WP_Error( 'tfv_invalid_import', __( 'This is not a TFV design export.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$tokens = self::sanitize_tokens( $data['tokens'] );
		if ( ! $tokens ) {
			return new \WP_Error( 'tfv_invalid_import', __( 'The export contains no valid design tokens.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$presets = self::presets();
		$state   = self::state();
		if ( isset( $data['preset'] ) && is_string( $data['preset'] ) && isset( $presets[ $data['preset'] ] ) ) {
			$state['preset'] = $data['preset'];
		}
		$overrides = array();
		foreach ( $tokens as $key => $value ) {
			if ( (string) $presets[ $state['preset'] ]['tokens'][ $key ] !== (string) $value ) {
				$overrides[ $key ] = $value;
			}
		}
		$state['overrides'] = $overrides;
		return self::save_state( $state, 'import' );
	}

	/**
	 * Stored design state of the current site.
	 *
	 * @return array { preset, overrides, apply_to_theme }
	 */
	public static function state() {
		$stored  = get_option( self::OPTION, array() );
		$stored  = is_array( $stored ) ? $stored : array();
		$presets = self::presets();
		$preset  = isset( $stored['preset'], $presets[ $stored['preset'] ] ) ? $stored['preset'] : 'classic-heritage';

		return array(
			'preset'         => $preset,
			'overrides'      => isset( $stored['overrides'] ) && is_array( $stored['overrides'] ) ? self::sanitize_tokens( $stored['overrides'] ) : array(),
			'apply_to_theme' => ! isset( $stored['apply_to_theme'] ) || (bool) $stored['apply_to_theme'],
		);
	}

	/**
	 * Preset slug requested for a non-persistent preview, or ''.
	 *
	 * Requires a valid nonce and the `edit_theme_options` capability, so a
	 * preview can never be triggered for anonymous visitors.
	 *
	 * @return string
	 */
	public static function preview_preset() {
		if ( empty( $_GET['tfv_preview_preset'] ) || empty( $_GET['_tfv_nonce'] ) ) {
			return '';
		}
		$slug = sanitize_key( wp_unslash( $_GET['tfv_preview_preset'] ) );
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_tfv_nonce'] ) ), 'tfv_preview_preset' ) ) {
			return '';
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return '';
		}
		$presets = self::presets();
		return isset( $presets[ $slug ] ) ? $slug : '';
	}

	/**
	 * Resolved tokens (preset + per-site overrides, or the previewed preset).
	 *
	 * @return array
	 */
	public static function tokens() {
		$presets = self::presets();
		$preview = self::preview_preset();
		if ( '' !== $preview ) {
			return $presets[ $preview ]['tokens'];
		}
		$state = self::state();
		return array_merge( $presets[ $state['preset'] ]['tokens'], $state['overrides'] );
	}

	/**
	 * Sanitizes a (partial) token array. Unknown keys and invalid values are dropped.
	 *
	 * @param mixed $tokens Raw tokens.
	 * @return array
	 */
	public static function sanitize_tokens( $tokens ) {
		if ( ! is_array( $tokens ) ) {
			return array();
		}
		$out   = array();
		$fonts = self::fonts();

		foreach ( array( 'primary', 'on_primary', 'accent', 'surface', 'surface_alt', 'ink', 'muted', 'line' ) as $key ) {
			if ( isset( $tokens[ $key ] ) && is_string( $tokens[ $key ] ) ) {
				$color = sanitize_hex_color( $tokens[ $key ] );
				if ( $color ) {
					$out[ $key ] = strtolower( $color );
				}
			}
		}
		foreach ( array( 'heading_font', 'body_font' ) as $key ) {
			if ( isset( $tokens[ $key ] ) && is_string( $tokens[ $key ] ) && isset( $fonts[ $tokens[ $key ] ] ) ) {
				$out[ $key ] = $tokens[ $key ];
			}
		}
		$ranges = array(
			'heading_weight'   => array( 300, 800 ),
			'heading_tracking' => array( -0.06, 0.12 ),
			'radius'           => array( 0, 40 ),
			'button_radius'    => array( 0, 999 ),
			'content_width'    => array( 520, 960 ),
			'wide_width'       => array( 960, 1680 ),
			'section_spacing'  => array( 0.6, 1.6 ),
			'heading_scale'    => array( 0.8, 1.3 ),
		);
		foreach ( $ranges as $key => $range ) {
			if ( isset( $tokens[ $key ] ) && is_numeric( $tokens[ $key ] ) ) {
				$value       = (float) $tokens[ $key ];
				$value       = min( $range[1], max( $range[0], $value ) );
				$out[ $key ] = in_array( $key, array( 'heading_tracking', 'section_spacing', 'heading_scale' ), true ) ? round( $value, 3 ) : (int) round( $value );
			}
		}
		$enums = array(
			'heading_transform' => array( 'none', 'uppercase' ),
			'button_transform'  => array( 'none', 'uppercase' ),
			'shadow'            => array( 'none', 'soft', 'lifted' ),
		);
		foreach ( $enums as $key => $allowed ) {
			if ( isset( $tokens[ $key ] ) && in_array( $tokens[ $key ], $allowed, true ) ) {
				$out[ $key ] = $tokens[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Saves a new design state and records the previous one for rollback.
	 *
	 * @param array  $state  New state { preset, overrides, apply_to_theme }.
	 * @param string $reason Short machine-readable reason for the history.
	 * @return array The stored state.
	 */
	private static function save_state( $state, $reason ) {
		$previous = self::state();
		$history  = get_option( self::HISTORY_OPTION, array() );
		$history  = is_array( $history ) ? $history : array();

		array_unshift(
			$history,
			array(
				'state'  => $previous,
				'time'   => time(),
				'user'   => get_current_user_id(),
				'reason' => sanitize_key( $reason ),
			)
		);
		update_option( self::HISTORY_OPTION, array_slice( $history, 0, self::HISTORY_SIZE ), false );
		update_option( self::OPTION, $state, true );
		self::clean_cache();
		return self::state();
	}

	/**
	 * Applies a preset. Custom overrides are reset unless told otherwise.
	 *
	 * @param string $slug           Preset slug.
	 * @param bool   $keep_overrides Keep the current token overrides.
	 * @return array|\WP_Error New state.
	 */
	public static function apply_preset( $slug, $keep_overrides = false ) {
		$presets = self::presets();
		if ( ! is_string( $slug ) || ! isset( $presets[ $slug ] ) ) {
			return new \WP_Error( 'tfv_unknown_preset', __( 'Unknown design preset.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$state              = self::state();
		$state['preset']    = $slug;
		$state['overrides'] = $keep_overrides ? $state['overrides'] : array();
		return self::save_state( $state, 'apply_preset' );
	}

	/**
	 * Merges token overrides into the current state.
	 *
	 * @param array $tokens Partial tokens.
	 * @return array|\WP_Error New state.
	 */
	public static function update_tokens( $tokens ) {
		$clean = self::sanitize_tokens( $tokens );
		if ( ! $clean ) {
			return new \WP_Error( 'tfv_invalid_tokens', __( 'No valid design tokens were provided.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$state              = self::state();
		$state['overrides'] = array_merge( $state['overrides'], $clean );
		return self::save_state( $state, 'update_tokens' );
	}

	/**
	 * Removes all token overrides (back to the pure preset).
	 *
	 * @return array New state.
	 */
	public static function reset_overrides() {
		$state              = self::state();
		$state['overrides'] = array();
		return self::save_state( $state, 'reset_overrides' );
	}

	/**
	 * Toggles whether the preset also styles core/theme elements.
	 *
	 * @param bool $apply Whether to apply.
	 * @return array New state.
	 */
	public static function set_apply_to_theme( $apply ) {
		$state                   = self::state();
		$state['apply_to_theme'] = (bool) $apply;
		return self::save_state( $state, 'apply_to_theme' );
	}

	/**
	 * Restores the most recent previous design state.
	 *
	 * @return array|\WP_Error Restored state.
	 */
	public static function rollback() {
		$history = get_option( self::HISTORY_OPTION, array() );
		if ( ! is_array( $history ) || ! $history ) {
			return new \WP_Error( 'tfv_no_history', __( 'There is no earlier design state to restore.', 'tfv-dynamic-studio' ), array( 'status' => 409 ) );
		}
		$entry = array_shift( $history );
		update_option( self::HISTORY_OPTION, $history, false );
		update_option( self::OPTION, $entry['state'], true );
		self::clean_cache();
		return self::state();
	}

	/**
	 * Design history (most recent first).
	 *
	 * @return array
	 */
	public static function history() {
		$history = get_option( self::HISTORY_OPTION, array() );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * Clears theme.json caches after a design change.
	 */
	private static function clean_cache() {
		if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}
	}

	/**
	 * Palette entries derived from tokens.
	 *
	 * @param array $tokens Tokens.
	 * @return array
	 */
	private static function palette( $tokens ) {
		$labels  = array(
			'primary'     => __( 'TFV Primary', 'tfv-dynamic-studio' ),
			'on_primary'  => __( 'TFV On Primary', 'tfv-dynamic-studio' ),
			'accent'      => __( 'TFV Accent', 'tfv-dynamic-studio' ),
			'surface'     => __( 'TFV Surface', 'tfv-dynamic-studio' ),
			'surface_alt' => __( 'TFV Surface Alt', 'tfv-dynamic-studio' ),
			'ink'         => __( 'TFV Text', 'tfv-dynamic-studio' ),
			'muted'       => __( 'TFV Muted Text', 'tfv-dynamic-studio' ),
			'line'        => __( 'TFV Line', 'tfv-dynamic-studio' ),
		);
		$palette = array();
		foreach ( $labels as $key => $label ) {
			$palette[] = array(
				'slug'  => 'tfv-' . str_replace( '_', '-', $key ),
				'name'  => $label,
				'color' => $tokens[ $key ],
			);
		}
		return $palette;
	}

	/**
	 * Builds a theme.json font family entry.
	 *
	 * @param string $slug Preset slug (tfv-heading / tfv-body).
	 * @param string $name Display name.
	 * @param string $font Font key.
	 * @return array
	 */
	private static function font_family( $slug, $name, $font ) {
		$fonts = self::fonts();
		$def   = $fonts[ $font ];
		$faces = array();
		foreach ( array( 'latin', 'latin-ext' ) as $subset ) {
			// Barlow Condensed is distributed as licensed static weights; do
			// not claim a variable font weight range for those source files.
			$weights = 'barlow-condensed' === $font ? array( 400, 500, 600, 700, 800 ) : array( 0 );
			foreach ( $weights as $weight ) {
				$filename = $font . '-' . $subset . '-' . ( $weight ? $weight . '-' : 'wght-' ) . 'normal.woff2';
				$faces[]  = array(
					'fontFamily'   => $def['name'],
					'fontStyle'    => 'normal',
					'fontWeight'   => $weight ? (string) $weight : $def['weight'],
					'fontDisplay'  => 'swap',
					'src'          => array( TFV_STUDIO_URL . 'assets/fonts/' . $filename ),
					'unicodeRange' => 'latin' === $subset
						? 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD'
						: 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
				);
			}
		}

		return array(
			'slug'       => $slug,
			/* translators: 1: role (Heading/Body), 2: font name. */
			'name'       => sprintf( __( 'TFV %1$s (%2$s)', 'tfv-dynamic-studio' ), $name, $def['name'] ),
			'fontFamily' => $def['stack'],
			'fontFace'   => $faces,
		);
	}

	/**
	 * Reads a preset list from raw theme.json data regardless of its shape
	 * (flat list or keyed by origin).
	 *
	 * @param array $data Theme JSON data.
	 * @param array $path Path to the preset list.
	 * @return array
	 */
	private static function existing_presets( $data, $path ) {
		$list = _wp_array_get( $data, $path, array() );
		if ( ! is_array( $list ) ) {
			return array();
		}
		if ( isset( $list['theme'] ) && is_array( $list['theme'] ) ) {
			$list = $list['theme'];
		}
		return array_values(
			array_filter(
				$list,
				static function ( $item ) {
					return is_array( $item ) && isset( $item['slug'] ) && 0 !== strpos( $item['slug'], 'tfv-' );
				}
			)
		);
	}

	/**
	 * Fluid font sizes that scale between mobile and desktop, derived from the
	 * heading scale token. They appear in every block's typography panel.
	 *
	 * @param array $tokens Tokens.
	 * @return array
	 */
	public static function font_sizes( $tokens ) {
		$scale = max( 0.8, min( 1.4, (float) $tokens['heading_scale'] ) );
		$sizes = array(
			'tfv-sm'      => array( __( 'Small', 'tfv-dynamic-studio' ), 0.875, 0.9375 ),
			'tfv-md'      => array( __( 'Body', 'tfv-dynamic-studio' ), 1, 1.0625 ),
			'tfv-lg'      => array( __( 'Lead', 'tfv-dynamic-studio' ), 1.125, 1.3125 ),
			'tfv-xl'      => array( __( 'Heading S', 'tfv-dynamic-studio' ), 1.375, 1.75 * $scale ),
			'tfv-2xl'     => array( __( 'Heading M', 'tfv-dynamic-studio' ), 1.75, 2.5 * $scale ),
			'tfv-3xl'     => array( __( 'Heading L', 'tfv-dynamic-studio' ), 2.125, 3.5 * $scale ),
			'tfv-display' => array( __( 'Display', 'tfv-dynamic-studio' ), 2.5, 4.75 * $scale ),
		);
		$out   = array();
		foreach ( $sizes as $slug => $size ) {
			$max   = round( max( $size[1], $size[2] ), 3 );
			$out[] = array(
				'slug'  => $slug,
				'name'  => 'TFV ' . $size[0],
				'size'  => $max . 'rem',
				'fluid' => $max > $size[1] ? array(
					'min' => $size[1] . 'rem',
					'max' => $max . 'rem',
				) : false,
			);
		}
		return $out;
	}

	/**
	 * Spacing steps derived from the section spacing token, fluid between
	 * mobile and desktop. They appear in every block's padding/margin/gap control.
	 *
	 * @param array $tokens Tokens.
	 * @return array
	 */
	public static function spacing_sizes( $tokens ) {
		$scale = max( 0.5, min( 2, (float) $tokens['section_spacing'] ) );
		$steps = array(
			'tfv-xs'  => array( 'XS', 0.5, 0.75 ),
			'tfv-s'   => array( 'S', 0.75, 1.25 ),
			'tfv-m'   => array( 'M', 1.25, 2 ),
			'tfv-l'   => array( 'L', 2, 3.5 ),
			'tfv-xl'  => array( 'XL', 3, 5.5 ),
			'tfv-2xl' => array( '2XL', 4, 8 ),
		);
		$out   = array();
		foreach ( $steps as $slug => $step ) {
			$min   = round( $step[1] * $scale, 3 );
			$max   = round( $step[2] * $scale, 3 );
			$out[] = array(
				'slug' => $slug,
				'name' => 'TFV ' . $step[0],
				'size' => 'clamp(' . $min . 'rem, ' . round( ( $min + $max ) / 2, 3 ) . 'rem + 1.5vw, ' . $max . 'rem)',
			);
		}
		return $out;
	}

	/**
	 * Injects palette, font families and (optionally) element styles into the
	 * theme layer of theme.json.
	 *
	 * @param \WP_Theme_JSON_Data $theme_json Theme JSON data object.
	 * @return \WP_Theme_JSON_Data
	 */
	public static function filter_theme_json( $theme_json ) {
		if ( ! is_object( $theme_json ) || ! method_exists( $theme_json, 'update_with' ) ) {
			return $theme_json;
		}
		$tokens = self::tokens();
		$data   = $theme_json->get_data();
		$state  = self::state();

		$palette  = array_merge( self::existing_presets( $data, array( 'settings', 'color', 'palette' ) ), self::palette( $tokens ) );
		$families = array_merge(
			self::existing_presets( $data, array( 'settings', 'typography', 'fontFamilies' ) ),
			array(
				self::font_family( 'tfv-heading', __( 'Heading', 'tfv-dynamic-studio' ), $tokens['heading_font'] ),
				self::font_family( 'tfv-body', __( 'Body', 'tfv-dynamic-studio' ), $tokens['body_font'] ),
			)
		);
		// Expose verified, self-hosted families as native per-block Gutenberg
		// presets, independent of the site's global heading/body font choices.
		foreach ( self::fonts() as $font_slug => $font_definition ) {
			$families[] = self::font_family( 'tfv-font-' . $font_slug, $font_definition['name'], $font_slug );
		}

		$update = array(
			'version'  => isset( $data['version'] ) ? $data['version'] : 3,
			'settings' => array(
				'color'      => array( 'palette' => $palette ),
				'typography' => array(
					'fontFamilies' => $families,
					'fluid'        => true,
					'fontSizes'    => array_merge( self::existing_presets( $data, array( 'settings', 'typography', 'fontSizes' ) ), self::font_sizes( $tokens ) ),
				),
				'spacing'    => array(
					'spacingSizes' => array_merge( self::existing_presets( $data, array( 'settings', 'spacing', 'spacingSizes' ) ), self::spacing_sizes( $tokens ) ),
				),
			),
		);

		if ( $state['apply_to_theme'] || '' !== self::preview_preset() ) {
			$update['settings']['layout'] = array(
				'contentSize' => $tokens['content_width'] . 'px',
				'wideSize'    => $tokens['wide_width'] . 'px',
			);
			$update['styles']             = array(
				'color'      => array(
					'background' => 'var(--wp--preset--color--tfv-surface)',
					'text'       => 'var(--wp--preset--color--tfv-ink)',
				),
				'typography' => array(
					'fontFamily' => 'var(--wp--preset--font-family--tfv-body)',
				),
				'elements'   => array(
					'heading' => array(
						'typography' => array(
							'fontFamily'    => 'var(--wp--preset--font-family--tfv-heading)',
							'fontWeight'    => (string) $tokens['heading_weight'],
							'letterSpacing' => $tokens['heading_tracking'] . 'em',
							'textTransform' => $tokens['heading_transform'],
						),
						'color'      => array( 'text' => 'var(--wp--preset--color--tfv-ink)' ),
					),
					'link'    => array(
						'color' => array( 'text' => 'var(--wp--preset--color--tfv-accent)' ),
					),
					'button'  => array(
						'color'      => array(
							'background' => 'var(--wp--preset--color--tfv-primary)',
							'text'       => 'var(--wp--preset--color--tfv-on-primary)',
						),
						'border'     => array( 'radius' => $tokens['button_radius'] . 'px' ),
						'typography' => array(
							'fontFamily'    => 'var(--wp--preset--font-family--tfv-body)',
							'textTransform' => $tokens['button_transform'],
							'letterSpacing' => 'uppercase' === $tokens['button_transform'] ? '0.12em' : '0',
						),
					),
				),
			);
		}

		return $theme_json->update_with( $update );
	}

	/**
	 * CSS custom properties consumed by all TFV blocks.
	 *
	 * Colors and font families point at the Global Styles presets, so edits a
	 * customer makes in Site Editor → Styles propagate automatically.
	 *
	 * @return string
	 */
	public static function tokens_css() {
		$t       = self::tokens();
		$shadows = array(
			'none'   => 'none',
			'soft'   => '0 1px 2px rgba(20,20,20,.04), 0 12px 32px -12px rgba(20,20,20,.14)',
			'lifted' => '0 2px 4px rgba(20,20,20,.05), 0 24px 56px -20px rgba(20,20,20,.24)',
		);
		$vars    = array(
			'--tfv-color-primary'     => 'var(--wp--preset--color--tfv-primary, ' . $t['primary'] . ')',
			'--tfv-color-on-primary'  => 'var(--wp--preset--color--tfv-on-primary, ' . $t['on_primary'] . ')',
			'--tfv-color-accent'      => 'var(--wp--preset--color--tfv-accent, ' . $t['accent'] . ')',
			'--tfv-color-surface'     => 'var(--wp--preset--color--tfv-surface, ' . $t['surface'] . ')',
			'--tfv-color-surface-alt' => 'var(--wp--preset--color--tfv-surface-alt, ' . $t['surface_alt'] . ')',
			'--tfv-color-ink'         => 'var(--wp--preset--color--tfv-ink, ' . $t['ink'] . ')',
			'--tfv-color-muted'       => 'var(--wp--preset--color--tfv-muted, ' . $t['muted'] . ')',
			'--tfv-color-line'        => 'var(--wp--preset--color--tfv-line, ' . $t['line'] . ')',
			'--tfv-font-heading'      => 'var(--wp--preset--font-family--tfv-heading, Georgia, serif)',
			'--tfv-font-body'         => 'var(--wp--preset--font-family--tfv-body, system-ui, sans-serif)',
			'--tfv-heading-weight'    => (string) $t['heading_weight'],
			'--tfv-heading-tracking'  => $t['heading_tracking'] . 'em',
			'--tfv-heading-transform' => $t['heading_transform'],
			'--tfv-radius'            => $t['radius'] . 'px',
			'--tfv-radius-button'     => $t['button_radius'] . 'px',
			'--tfv-button-transform'  => $t['button_transform'],
			'--tfv-button-tracking'   => 'uppercase' === $t['button_transform'] ? '0.14em' : '0.01em',
			'--tfv-button-size'       => 'uppercase' === $t['button_transform'] ? '0.8125rem' : '0.9375rem',
			'--tfv-shadow'            => $shadows[ $t['shadow'] ],
			'--tfv-content-width'     => $t['content_width'] . 'px',
			'--tfv-wide-width'        => $t['wide_width'] . 'px',
			'--tfv-section-scale'     => (string) $t['section_spacing'],
			'--tfv-title-scale'       => (string) $t['heading_scale'],
		);
		$css     = ':root{';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}
		return $css . '}';
	}

	/**
	 * Attaches the token CSS to the shared base stylesheet (frontend + editor canvas).
	 */
	public static function enqueue_tokens() {
		if ( wp_style_is( 'tfv-studio-base', 'registered' ) ) {
			wp_add_inline_style( 'tfv-studio-base', self::tokens_css() );
		}
	}

	/**
	 * Preloads the latin subset of the heading font on pages that use TFV
	 * blocks, to avoid a late font swap on the hero heading.
	 */
	public static function preload_fonts() {
		if ( is_admin() || ! is_singular() || ! Blocks::post_uses_blocks( get_queried_object_id() ) ) {
			return;
		}
		$tokens = self::tokens();
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( TFV_STUDIO_URL . 'assets/fonts/' . $tokens['heading_font'] . '-latin-wght-normal.woff2' )
		);
	}
}
