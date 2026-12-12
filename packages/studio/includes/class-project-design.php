<?php
/**
 * Owner-guided, source-based design selection before site implementation.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * A bounded, run-scoped planning state machine. No website writes.
 */
final class Project_Design {

	// Legacy default retained for callers. Only the submitted set determines valid choices.
	const COUNT     = 4;
	const MAX_BATCH = 32;
	const COLORS    = array( 'surface', 'surface_alt', 'ink', 'primary', 'on_primary', 'accent' );

	/**
	 * Start the project selection after the owner has chosen the priority.
	 *
	 * @param string $method Manual or delegated priority selection.
	 * @param string $priority Owner design priority.
	 * @return array
	 */
	public static function initial( $method, $priority = 'editability-first' ) {
		return array(
			'stage'            => 'PALETTES_REQUIRED',
			'revision'         => 0,
			'priority_method'  => $method,
			'creative_freedom' => 'design-first' === $priority && Modules::active( 'atelier' ),
			'instructions'     => 'Understand the brand, audience, objectives, assets and constraints. Offer a project-specific number of palettes. Do not pad the set. In design-first Atelier mode, research is optional; label each candidate research or intuition. Otherwise use actual Design Knowledge sources. Do not design or build the pages yet.',
		);
	}

	/**
	 * Validate plain, bounded proposal text.
	 *
	 * @param mixed $value Proposed text.
	 * @param int   $max   Maximum bytes.
	 * @return bool
	 */
	private static function valid_text( $value, $max = 600 ) {
		return is_string( $value ) && '' !== trim( $value ) && strlen( $value ) <= $max && wp_strip_all_tags( $value ) === $value;
	}

	/**
	 * Return an input error without changing the saved state.
	 *
	 * @param string $message Explanation.
	 * @return \WP_Error
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_project_design', $message, array( 'status' => 400 ) );
	}

	/**
	 * Check source paths against the actual installed knowledge corpus.
	 *
	 * @param array $option Candidate.
	 * @return true|\WP_Error
	 */
	private static function source( array $option ) {
		if ( ! self::valid_text( $option['source_path'] ?? '', 240 ) || ! self::valid_text( $option['source_application'] ?? '', 800 ) ) {
			return self::error( 'Each option needs a real Design Knowledge source_path and a specific source_application.' );
		}
		$result = Design_Knowledge::run(
			array(
				'mode' => 'read',
				'path' => $option['source_path'],
			)
		);
		if ( is_wp_error( $result ) ) {
			return self::error( 'Source not readable in installed Design Knowledge: ' . $option['source_path'] );
		}
		return true;
	}

	/**
	 * Check two colors using the existing contrast calculator.
	 *
	 * @param string $foreground Foreground color.
	 * @param string $background Background color.
	 * @return bool
	 */
	private static function legible( $foreground, $background ) {
		// WCAG sRGB contrast is a computation, not a required research source.
		$luminance = static function ( $color ) {
			$rgb = array_map( 'hexdec', str_split( substr( $color, 1 ), 2 ) );
			foreach ( $rgb as &$channel ) {
				$channel = $channel / 255;
				$channel = $channel <= 0.04045 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
			}
			unset( $channel );
			return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
		};
		$a         = $luminance( $foreground );
		$b         = $luminance( $background );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 ) >= 4.5;
	}

	/**
	 * Verify four options, sources, contrast and structural diversity.
	 *
	 * @param array $options    Numbered candidates.
	 * @param bool  $directions Whether these are design routes.
	 * @param bool  $freedom Whether Atelier creative freedom applies.
	 * @return array|\WP_Error
	 */
	private static function options( array $options, $directions, $freedom = false ) {
		$size = count( $options );
		if ( ! $size || $size > self::MAX_BATCH || array_keys( $options ) !== range( 0, $size - 1 ) || strlen( (string) wp_json_encode( $options ) ) > 32000 ) {
			return self::error( 'Submit a nonempty numbered set within the planning budget (32 entries and 32 KB per batch).' );
		}
		$names   = array();
		$sources = array();
		$schema  = Skills::schema( 'design-architecture-director' );
		$fields  = $schema['else']['properties']['directions']['items']['properties'];
		foreach ( $options as $i => $option ) {
			if ( ! is_array( $option ) || ( $i + 1 ) !== ( $option['number'] ?? null ) || ! self::valid_text( $option['name'] ?? '', 100 ) || ! self::valid_text( $option['rationale'] ?? '', 800 ) ) {
				return self::error( 'Each option requires its sequential number, name and project-specific rationale.' );
			}
			$name = strtolower( trim( $option['name'] ) );
			if ( isset( $names[ $name ] ) ) {
				return self::error( 'Option names must be distinct.' );
			}
			$names[ $name ] = true;

			$basis = $option['creative_basis'] ?? 'research';
			if ( ! in_array( $basis, array( 'research', 'intuition' ), true ) ) {
				return self::error( 'Creative basis must be research or intuition.' );
			}
			if ( 'intuition' === $basis ) {
				if ( ! $freedom || ! empty( $option['source_path'] ) || ! empty( $option['source_application'] ) ) {
					return self::error( 'Source-free intuition is available only in the owner-selected design-first Atelier mode; do not attach invented sources.' );
				}
			} else {
				$source = self::source( $option );
				if ( is_wp_error( $source ) ) {
					return $source;
				}
				if ( $directions && isset( $sources[ $option['source_path'] ] ) ) {
					return self::error( 'Each researched direction needs a different primary research source; shared secondary research is welcome.' );
				}
				$sources[ $option['source_path'] ] = true;
			}
			$options[ $i ]['creative_basis'] = $basis;
			if ( $directions ) {
				foreach ( array( 'composition', 'typography', 'imagery', 'interaction', 'tradeoff', 'wireframe', 'palette_application' ) as $key ) {
					if ( ! self::valid_text( $option[ $key ] ?? '', 800 ) ) {
						return self::error( 'Direction ' . ( $i + 1 ) . ' needs ' . $key . '.' );
					}
				}
				foreach ( array( 'signature', 'visual_dna' ) as $key ) {
					if ( ! isset( $option[ $key ] ) || Json_Schema::validate( json_decode( wp_json_encode( $option[ $key ] ) ), $fields[ $key ] ) ) {
						return self::error( 'Direction ' . ( $i + 1 ) . ' needs a valid architecture ' . $key . ' (see get-skill schema).' );
					}
				}
			} else {
				$colors = $option['colors'] ?? array();
				if ( ! is_array( $colors ) || array_diff( self::COLORS, array_keys( $colors ) ) || array_diff( array_keys( $colors ), self::COLORS ) ) {
					return self::error( 'Palette colors must contain surface, surface_alt, ink, primary, on_primary and accent.' );
				}
				foreach ( $colors as $key => $color ) {
					if ( ! is_string( $color ) || ! preg_match( '/^#[a-f0-9]{6}$/iD', $color ) ) {
						return self::error( 'Use six-digit hex colors for all palette roles.' );
					}
					$options[ $i ]['colors'][ $key ] = strtoupper( $color );
				}
				if ( ! self::legible( $colors['ink'], $colors['surface'] ) || ! self::legible( $colors['ink'], $colors['surface_alt'] ) || ! self::legible( $colors['on_primary'], $colors['primary'] ) ) {
					return self::error( 'Palette ' . ( $i + 1 ) . ' fails the normal-text 4.5:1 contrast check on a proposed text/background pair.' );
				}
			}
		}
		foreach ( $options as $i => $first ) {
			foreach ( $options as $j => $second ) {
				if ( $j <= $i ) {
					continue;
				}
				if ( $directions ) {
					$structure = array( 'hero_geometry', 'product_layout', 'section_flow' );
					$delta     = 0;
					foreach ( $structure as $key ) {
						if ( $first['signature'][ $key ] !== $second['signature'][ $key ] ) {
							++$delta;
						}
					}
					if ( ( ! $freedom && ( $delta < 2 || count( array_diff_assoc( $first['signature'], $second['signature'] ) ) < 4 || count( array_diff_assoc( $first['visual_dna'], $second['visual_dna'] ) ) < 3 ) ) || ( $freedom && 0 === $delta && $first['composition'] === $second['composition'] && $first['interaction'] === $second['interaction'] ) ) {
						return self::error( 'Directions ' . ( $i + 1 ) . ' and ' . ( $j + 1 ) . ' repeat the composition. Vary the visitor path or spatial structure. Strict mode also checks signature and visual DNA diversity.' );
					}
				} elseif ( count( array_diff_assoc( $first['colors'], $second['colors'] ) ) < 2 ) {
					return self::error( 'Palettes ' . ( $i + 1 ) . ' and ' . ( $j + 1 ) . ' are too similar.' );
				}
			}
		}
		return $options;
	}

	/**
	 * Advance one stage. The caller stores only successful transitions.
	 *
	 * @param array $state Current run state.
	 * @param array $input User-authorized choice or proposal.
	 * @return array|\WP_Error
	 */
	public static function advance( array $state, array $input ) {
		$action = $input['action'] ?? 'status';
		if ( 'status' === $action ) {
			return $state;
		}
		if ( ! isset( $input['revision'] ) || $state['revision'] !== $input['revision'] ) {
			return self::error( 'Stale or missing revision. Read status first.' );
		}
		$propose = array(
			'propose-palettes'   => array( 'PALETTES_REQUIRED', 'PALETTE_CHOICE_REQUIRED', 'palettes' ),
			'propose-directions' => array( 'DIRECTIONS_REQUIRED', 'DIRECTION_CHOICE_REQUIRED', 'directions' ),
		);
		$choose  = array(
			'choose-palette'   => array( 'PALETTE_CHOICE_REQUIRED', 'DIRECTIONS_REQUIRED', 'palettes', 'palette' ),
			'choose-direction' => array( 'DIRECTION_CHOICE_REQUIRED', 'SELECTED', 'directions', 'direction' ),
		);
		if ( isset( $propose[ $action ] ) ) {
			list( $from, $to, $key ) = $propose[ $action ];
			if ( $from !== $state['stage'] ) {
				return self::error( 'Finish the previous selection before proposing the next set.' );
			}
			$recommended = $input['recommended'] ?? 0;
			if ( ! is_int( $recommended ) || $recommended < 1 || ! is_array( $input['options'] ?? null ) || $recommended > count( $input['options'] ) || ! self::valid_text( $input['recommendation_reason'] ?? '', 800 ) ) {
				return self::error( 'Recommend an offered option and explain the choice.' );
			}
			if ( 'directions' === $key ) {
				foreach ( $input['options'] as $candidate ) {
					if ( ! is_array( $candidate ) || ( $candidate['palette_number'] ?? null ) !== $state['selected_palette']['number'] ) {
						return self::error( 'Every direction must use the owner-selected palette number and explain its application.' );
					}
				}
			}
			$options = self::options( $input['options'], 'directions' === $key, ! empty( $state['creative_freedom'] ) && Modules::active( 'atelier' ) );
			if ( is_wp_error( $options ) ) {
				return $options;
			}
			$state[ $key ]         = array(
				'options'               => $options,
				'recommended'           => $recommended,
				'recommendation_reason' => $input['recommendation_reason'],
			);
			$state['stage']        = $to;
			$state['instructions'] = 'Show all numbered candidates in the owner’s language. For palettes show labeled swatches/hex colors and usage; for directions show distinct concept thumbnails or wireframes if available, typography, media, composition, interactions, tradeoffs and actual source applications or clearly labeled creative intuition. Clearly label conceptual previews. Show the recommendation and 0 = automatic. Wait for an offered number or explicit delegation; do not infer consent.';
		} elseif ( isset( $choose[ $action ] ) ) {
			list( $from, $to, $key, $singular ) = $choose[ $action ];

			$choice = $input['choice'] ?? -1;
			if ( $from !== $state['stage'] || ! is_int( $choice ) || $choice < 0 || $choice > count( $state[ $key ]['options'] ) || ( 'CHOOSE ' . strtoupper( $singular ) . ' ' . $choice ) !== ( $input['confirmation'] ?? '' ) ) {
				return self::error( 'Wait for the owner’s numbered choice and pass exact CHOOSE PALETTE n or CHOOSE DIRECTION n confirmation. 0 requires explicit delegation.' );
			}
			$number = 0 === $choice ? $state[ $key ]['recommended'] : $choice;

			$state[ 'selected_' . $singular ] = array(
				'number' => $number,
				'method' => 0 === $choice ? 'automatic' : 'manual',
				'option' => $state[ $key ]['options'][ $number - 1 ],
			);
			$state['stage']                   = $to;
			$state['instructions']            = 'SELECTED' === $to ? 'Build only the selected direction and palette; use direction-N IDs matching the offered numbers in the architecture handoff. Preserve all customer content editing. Check actual responsive/functional/editor evidence and existing permissions before release.' : 'Explore as many genuinely different design directions as the brief warrants using the chosen palette as the brand foundation. Keep that palette; vary layout, typography, media grammar, rhythm and interactions, not just colors. Each researched direction must cite a different primary source and concrete application. In design-first Atelier mode a direction may instead declare intuition without a source; preserve real structural differences.';
		} else {
			return self::error( 'Unknown project design action.' );
		}
		++$state['revision'];
		return $state;
	}
}
