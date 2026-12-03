<?php
/**
 * Optional, read-only design knowledge and computational helpers for all agents.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only resource retrieval and native design token proposals.
 */
final class Design_Knowledge {
	const RELEASE       = 'mars-v1.0.3';
	const SOURCE_COMMIT = '56e79e6dccf9f6600666a4baa4672efb646459af';
	const COLLECTIONS   = array(
		'evidence'          => array( 'references/evidence-library/SOURCE_REGISTER.json', 'records' ),
		'rules'             => array( 'references/evidence-library/RULES.json', 'rules' ),
		'research'          => array( 'references/research-library.json', 'cards' ),
		'fonts'             => array( 'references/font-universe/seed-104.json', '' ),
		'palettes'          => array( 'references/color-intelligence/catalog-9216.json', 'palettes' ),
		'font-pairs'        => array( 'archive/TYPOGRAPHY/fontpair_300_pairings_index.tsv', '' ),
		'fontpair-palettes' => array( 'archive/COLOR/fontpair_palettes_index.tsv', '' ),
		'colorhunt'         => array( 'archive/COLOR/colorhunt_lists_index.tsv', '' ),
	);

	/**
	 * Return the packaged reference directory.
	 *
	 * @return string
	 */
	public static function root() {
		return __DIR__ . '/design-knowledge/data';
	}

	/**
	 * Check that the required collections are readable.
	 *
	 * @return bool
	 */
	public static function available() {
		foreach ( self::COLLECTIONS as $item ) {
			if ( ! is_readable( self::root() . '/' . $item[0] ) ) {
				return false;
			}
		}
		return is_readable( self::root() . '/PROVENANCE.md' );
	}

	/**
	 * Construct a bounded input or data error.
	 *
	 * @param string $message Error explanation.
	 * @return \WP_Error
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_design_knowledge', $message, array( 'status' => 400 ) );
	}

	/**
	 * Resolve only packaged, non-executable reference files.
	 *
	 * @param string $relative Relative reference path.
	 * @return string|false
	 */
	private static function path( $relative ) {
		if ( ! preg_match( '~\A[A-Za-z0-9_./-]+\z~D', $relative ) || preg_match( '~(?:^|/)\.{1,2}(?:/|$)~', $relative ) || ! preg_match( '~\.(?:md|json|txt|tsv)$~D', $relative ) ) {
			return false;
		}
		$root = realpath( self::root() );
		$file = realpath( self::root() . '/' . $relative );
		return $root && $file && 0 === strpos( $file, $root . DIRECTORY_SEPARATOR ) && is_file( $file ) && is_readable( $file ) ? $file : false;
	}

	/**
	 * List readable reference files and byte sizes.
	 *
	 * @return array
	 */
	private static function files() {
		$root = self::root();
		$list = array();
		$iter = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iter as $file ) {
			$relative = str_replace( DIRECTORY_SEPARATOR, '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
			if ( self::path( $relative ) ) {
				$list[ $relative ] = $file->getSize();
			}
		}
		ksort( $list );
		return $list;
	}

	/**
	 * Fold text for case-insensitive search.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	private static function fold( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * Split search text into bounded distinct terms.
	 *
	 * @param string $query Search text.
	 * @return array
	 */
	private static function terms( $query ) {
		$parts = preg_split( '/[\s,]+/u', self::fold( trim( $query ) ), -1, PREG_SPLIT_NO_EMPTY );
		return array_slice( array_values( array_unique( false === $parts ? array() : $parts ) ), 0, 10 );
	}

	/**
	 * Require every search term to occur in text.
	 *
	 * @param string $text Searchable text.
	 * @param array  $terms Search terms.
	 * @return bool
	 */
	private static function matches( $text, array $terms ) {
		$text = self::fold( $text );
		foreach ( $terms as $term ) {
			if ( false === strpos( $text, $term ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Keep response chunks valid UTF-8 at byte boundaries.
	 *
	 * @param string $path Validated reference path.
	 * @param int    $offset Starting byte.
	 * @param int    $length Maximum chunk length.
	 * @return array
	 * @throws \RuntimeException If packaged data cannot be read or decoded.
	 */
	private static function chunk( $path, $offset, $length ) {
		$raw = file_get_contents( $path, false, null, $offset, $length ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Packaged data.
		if ( false === $raw ) {
			throw new \RuntimeException( 'Cannot read packaged data.' );
		}
		$leading = 0;
		while ( '' !== $raw && ( ord( $raw[0] ) & 0xC0 ) === 0x80 ) {
			$raw = substr( $raw, 1 );
			++$leading;
		}
		for ( $i = 0; $i < 3; ++$i ) {
			if ( '' === $raw || preg_match( '//u', $raw ) ) {
				break;
			}
			$raw = substr( $raw, 0, -1 );
		}
		if ( ! preg_match( '//u', $raw ) ) {
			throw new \RuntimeException( 'Invalid UTF-8 reference.' );
		}
		return array(
			'text' => $raw,
			'next' => $offset + $leading + strlen( $raw ),
		);
	}

	/**
	 * Yield each palette from the pinned compact JSON separately.
	 *
	 * @param string $path Validated palette file path.
	 * @return \Generator
	 * @throws \RuntimeException If the catalog is malformed.
	 */
	private static function palette_rows( $path ) {
		$raw    = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Packaged data.
		$marker = '"palettes":[';
		$start  = false === $raw ? false : strpos( $raw, $marker );
		if ( false === $start ) {
			throw new \RuntimeException( 'Invalid pinned palette catalog.' );
		}
		$start += strlen( $marker );
		$last   = strrpos( $raw, ']' );
		$count  = 0;
		while ( $start < $last ) {
			$end  = strpos( $raw, '},{"id":', $start );
			$stop = false === $end ? $last : $end + 1;
			$row  = json_decode( substr( $raw, $start, $stop - $start ), true );
			if ( ! is_array( $row ) || empty( $row['id'] ) || empty( $row['colors'] ) ) {
				throw new \RuntimeException( 'Invalid palette row.' );
			}
			++$count;
			yield $row;
			$start = $stop + 1;
		}
		if ( 9216 !== $count ) {
			throw new \RuntimeException( 'Unexpected palette count.' );
		}
	}

	/**
	 * Read records from a supported collection.
	 *
	 * @param string $collection Collection identifier.
	 * @return \Generator
	 * @throws \RuntimeException If the collection cannot be read or parsed.
	 */
	private static function rows( $collection ) {
		list( $relative, $key ) = self::COLLECTIONS[ $collection ];
		$path                   = self::path( $relative );
		if ( ! $path ) {
			throw new \RuntimeException( 'Collection is missing.' );
		}
		if ( 'palettes' === $collection ) {
			yield from self::palette_rows( $path );
			return;
		}
		if ( '.tsv' === substr( $relative, -4 ) ) {
			$lines = file( $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
			if ( ! $lines ) {
				throw new \RuntimeException( 'Invalid TSV index.' );
			}
			$header = explode( "\t", array_shift( $lines ) );
			foreach ( $lines as $line ) {
				$values = explode( "\t", $line );
				if ( count( $header ) !== count( $values ) ) {
					throw new \RuntimeException( 'Invalid TSV row.' );
				}
				yield array_combine( $header, $values );
			}
			return;
		}
		$data = json_decode( file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Packaged data.
		$data = '' === $key ? $data : ( $data[ $key ] ?? null );
		if ( ! is_array( $data ) ) {
			throw new \RuntimeException( 'Invalid JSON collection.' );
		}
		yield from $data;
	}

	/**
	 * Calculate WCAG relative luminance.
	 *
	 * @param string $hex Validated six-digit hex color.
	 * @return float
	 */
	private static function luminance( $hex ) {
		$values = array();
		for ( $i = 1; $i < 7; $i += 2 ) {
			$v        = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$values[] = $v <= 0.04045 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $values[0] + 0.7152 * $values[1] + 0.0722 * $values[2];
	}

	/**
	 * Calculate contrast of two solid colors.
	 *
	 * @param string $fg Foreground color.
	 * @param string $bg Background color.
	 * @return array|\WP_Error
	 */
	private static function contrast( $fg, $bg ) {
		if ( ! preg_match( '/^#[0-9a-f]{6}$/iD', $fg ) || ! preg_match( '/^#[0-9a-f]{6}$/iD', $bg ) ) {
			return self::error( 'Both colors must be #RRGGBB.' );
		}
		$a     = self::luminance( $fg );
		$b     = self::luminance( $bg );
		$ratio = ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
		return array(
			'ratio'       => round( $ratio, 3 ),
			'aa_normal'   => $ratio >= 4.5,
			'aa_large_ui' => $ratio >= 3,
			'aaa_normal'  => $ratio >= 7,
			'limitations' => 'Solid color pair only; not a page or overlay accessibility audit.',
		);
	}

	/**
	 * Map discovery candidates to registered TFV font tokens.
	 *
	 * @param array  $row Source record.
	 * @param string $collection Collection identifier.
	 * @return array
	 */
	private static function font_candidate( array $row, $collection ) {
		$roles      = 'fonts' === $collection ? array( 'family' ) : array( 'heading_font', 'body_font' );
		$registered = Design_System::fonts();
		foreach ( $roles as $role ) {
			$row['tfv_font_tokens'][ $role ] = null;
			foreach ( $registered as $slug => $font ) {
				if ( isset( $row[ $role ], $font['name'] ) && 0 === strcasecmp( $row[ $role ], $font['name'] ) ) {
					$row['tfv_font_tokens'][ $role ] = $slug;
					break;
				}
			}
		}
		$row['delivery_note'] = 'Null means no native TFV font token; verify installation, license and glyphs separately. No font files downloaded.';
		return $row;
	}

	/**
	 * Propose compatible tokens without changing the site.
	 *
	 * @param array  $row Source palette.
	 * @param string $brand Optional fixed brand primary.
	 * @return array
	 */
	private static function palette_proposal( array $row, $brand ) {
		$c      = $row['colors'];
		$tokens = array(
			'primary'     => $c['primary'],
			'on_primary'  => $c['on_primary'],
			'accent'      => $c['accent'],
			'surface'     => $c['background'],
			'surface_alt' => $c['surface_alt'],
			'ink'         => $c['text'],
			'muted'       => $c['muted_text'],
			'line'        => $c['border'],
		);
		if ( '' !== $brand ) {
			$tokens['primary']    = $brand;
			$dark                 = self::contrast( '#000000', $brand );
			$light                = self::contrast( '#FFFFFF', $brand );
			$tokens['on_primary'] = $dark['ratio'] >= $light['ratio'] ? '#000000' : '#FFFFFF';
		}
		$row['tfv_token_proposal'] = $tokens;
		$row['contrast_checks']    = array(
			'ink_on_surface'     => self::contrast( $tokens['ink'], $tokens['surface'] ),
			'ink_on_surface_alt' => self::contrast( $tokens['ink'], $tokens['surface_alt'] ),
			'muted_on_surface'   => self::contrast( $tokens['muted'], $tokens['surface'] ),
			'text_on_primary'    => self::contrast( $tokens['on_primary'], $tokens['primary'] ),
			'primary_on_surface' => self::contrast( $tokens['primary'], $tokens['surface'] ),
		);
		$row['brand_identity']     = '' !== $brand ? $brand : null;
		return $row;
	}

	/**
	 * Rank diverse candidates lexically, without claiming verified brand fit.
	 *
	 * @param array  $terms Search terms.
	 * @param string $theme Optional theme.
	 * @param string $brand Optional fixed brand primary.
	 * @param int    $limit Maximum candidates.
	 * @return array
	 */
	private static function recommend_palettes( array $terms, $theme, $brand, $limit ) {
		$groups = array();
		foreach ( self::rows( 'palettes' ) as $row ) {
			if ( '' !== $theme && $row['mode'] !== $theme ) {
				continue;
			}
			$score   = 0;
			$subject = self::fold( $row['subjects'] . ' ' . $row['material'] . ' ' . $row['anchor'] );
			$mood    = self::fold( $row['feelings'] . ' ' . $row['harmony'] . ' ' . $row['tone'] );
			foreach ( $terms as $term ) {
				$score += false !== strpos( $subject, $term ) ? 4 : 0;
				$score += false !== strpos( $mood, $term ) ? 2 : 0;
			}
			if ( $terms && 0 === $score ) {
				continue;
			}
			// Retain the best candidate per anchor/harmony, not thousands of arrays.
			$key      = $row['anchor'] . '/' . $row['harmony'];
			$tiebreak = hexdec( substr( hash( 'sha256', $row['id'] . implode( ' ', $terms ) ), 0, 6 ) ) / 16777215;
			$rank     = $score + $tiebreak / 1000;
			if ( ! isset( $groups[ $key ] ) || $groups[ $key ]['rank'] < $rank ) {
				$groups[ $key ] = array(
					'rank' => $rank,
					'row'  => $row,
				);
			}
		}
		uasort(
			$groups,
			static function ( $a, $b ) {
				return $b['rank'] <=> $a['rank'];
			}
		);
		$out       = array();
		$anchors   = array();
		$harmonies = array();
		foreach ( $groups as $entry ) {
			$row = $entry['row'];
			if ( isset( $anchors[ $row['anchor'] ] ) || isset( $harmonies[ $row['harmony'] ] ) ) {
				continue;
			}
			$out[]                        = self::palette_proposal( $row, $brand );
			$anchors[ $row['anchor'] ]    = true;
			$harmonies[ $row['harmony'] ] = true;
			if ( count( $out ) >= min( 8, $limit ) ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Execute an optional read-only design knowledge request.
	 *
	 * @param array $input Ability arguments.
	 * @return array|\WP_Error
	 */
	public static function run( array $input ) {
		if ( ! self::available() || ! Modules::active( 'design-knowledge' ) ) {
			return self::error( 'Design knowledge is unavailable or switched off.' );
		}
		$mode   = $input['mode'] ?? 'catalog';
		$offset = max( 0, min( 10000000, (int) ( $input['offset'] ?? 0 ) ) );
		$limit  = max( 1, min( 25, (int) ( $input['limit'] ?? 8 ) ) );
		$query  = substr( (string) ( $input['query'] ?? '' ), 0, 200 );
		$terms  = self::terms( $query );
		$out    = array(
			'source' => self::RELEASE,
			'commit' => self::SOURCE_COMMIT,
			'usage'  => 'Optional design resources, not additional skill requirements or proof of design quality. Verify source strength, limitations, licensing and actual implementation.',
		);
		try {
			switch ( $mode ) {
				case 'catalog':
					$files              = self::files();
					$out['collections'] = array_keys( self::COLLECTIONS );
					$out['total_files'] = count( $files );
					$out['files']       = array_slice( $files, $offset, $limit, true );
					$out['next_offset'] = $offset + $limit < count( $files ) ? $offset + $limit : null;
					break;
				case 'read':
					$relative = (string) ( $input['path'] ?? '' );
					$path     = self::path( $relative );
					if ( ! $path || $offset > filesize( $path ) ) {
						return self::error( 'Unknown reference or invalid byte offset. Use catalog.' );
					}
					$chunk              = self::chunk( $path, $offset, 12000 );
					$out['path']        = $relative;
					$out['content']     = $chunk['text'];
					$out['next_offset'] = $chunk['next'] < filesize( $path ) ? $chunk['next'] : null;
					break;
				case 'search':
					if ( ! $terms ) {
						return self::error( 'Search requires a query.' );
					}
					$hits  = array();
					$total = 0;
					foreach ( self::files() as $relative => $size ) {
						// Huge indexed datasets are queried in records mode, not free-text document search.
						if ( $size > 200000 || ! preg_match( '~\.(?:md|txt|json)$~D', $relative ) ) {
							continue;
						}
						$body = file_get_contents( self::path( $relative ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Packaged data.
						if ( false === $body || ! self::matches( $relative . "\n" . $body, $terms ) ) {
							continue;
						}
						if ( $total >= $offset && count( $hits ) < $limit ) {
							$hits[] = array(
								'path'  => $relative,
								'bytes' => $size,
							);
						}
						++$total;
					}
					$out['matches']       = $hits;
					$out['total_matches'] = $total;
					$out['next_offset']   = $offset + $limit < $total ? $offset + $limit : null;
					break;
				case 'records':
					$collection = (string) ( $input['collection'] ?? '' );
					if ( ! isset( self::COLLECTIONS[ $collection ] ) ) {
						return self::error( 'Unknown collection. Use catalog.' );
					}
					$out['collection'] = $collection;
					$out['path']       = self::COLLECTIONS[ $collection ][0];
					$out['records']    = array();
					$total             = 0;
					foreach ( self::rows( $collection ) as $row ) {
						if ( ! self::matches( (string) wp_json_encode( $row, JSON_UNESCAPED_UNICODE ), $terms ) ) {
							continue;
						}
						if ( $total >= $offset && count( $out['records'] ) < $limit ) {
							$out['records'][] = in_array( $collection, array( 'fonts', 'font-pairs' ), true ) ? self::font_candidate( $row, $collection ) : $row;
						}
						++$total;
					}
					$out['total_matches'] = $total;
					$out['next_offset']   = $offset + $limit < $total ? $offset + $limit : null;
					break;
				case 'recommend-palettes':
					$brand = (string) ( $input['brand_color'] ?? '' );
					$theme = (string) ( $input['theme'] ?? '' );
					if ( ( '' !== $brand && ! preg_match( '/^#[0-9a-f]{6}$/iD', $brand ) ) || ! in_array( $theme, array( '', 'light', 'dark' ), true ) ) {
						return self::error( 'Use a valid #RRGGBB brand color and light/dark theme.' );
					}
					if ( ! $terms ) {
						return self::error( 'Provide relevant search terms (e.g. hotel heritage warm).' );
					}
					$out['candidates'] = self::recommend_palettes( $terms, $theme, $brand, $limit );
					$out['method']     = 'Lexical ranking of source candidates with diverse anchors and harmonies. Query in English for the indexed palette tags. No visual or conversion validation. Token proposals are not applied; inspect contrast failures and preserve existing brand constraints before using update-design-tokens.';
					break;
				case 'contrast':
					$result = self::contrast( (string) ( $input['foreground'] ?? '' ), (string) ( $input['background'] ?? '' ) );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					$out['contrast'] = $result;
					break;
				default:
					return self::error( 'Unknown mode.' );
			}
		} catch ( \RuntimeException $error ) {
			return self::error( $error->getMessage() );
		}
		return $out;
	}
}
