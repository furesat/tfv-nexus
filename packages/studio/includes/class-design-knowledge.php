<?php
/**
 * Optional, read-only design knowledge and computational helpers for all agents.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

final class Design_Knowledge {
	const RELEASE = 'mars-v1.0.3';
	const SOURCE_COMMIT = '56e79e6dccf9f6600666a4baa4672efb646459af';
	const COLLECTIONS = array(
		'evidence'          => array( 'references/evidence-library/SOURCE_REGISTER.json', 'records' ),
		'rules'             => array( 'references/evidence-library/RULES.json', 'rules' ),
		'research'          => array( 'references/research-library.json', 'cards' ),
		'fonts'             => array( 'references/font-universe/seed-104.json', '' ),
		'palettes'          => array( 'references/color-intelligence/catalog-9216.json', 'palettes' ),
		'font-pairs'        => array( 'archive/TYPOGRAPHY/fontpair_300_pairings_index.tsv', '' ),
		'fontpair-palettes' => array( 'archive/COLOR/fontpair_palettes_index.tsv', '' ),
		'colorhunt'         => array( 'archive/COLOR/colorhunt_lists_index.tsv', '' ),
	);

	public static function root() {
		return __DIR__ . '/design-knowledge/data';
	}

	public static function available() {
		foreach ( self::COLLECTIONS as $item ) {
			if ( ! is_readable( self::root() . '/' . $item[0] ) ) {
				return false;
			}
		}
		return is_readable( self::root() . '/PROVENANCE.md' );
	}

	private static function error( $message ) {
		return new \WP_Error( 'tfv_design_knowledge', $message, array( 'status' => 400 ) );
	}

	/** Only packaged, non-executable reference files; no arbitrary filesystem reads. */
	private static function path( $relative ) {
		if ( ! preg_match( '~\A[A-Za-z0-9_./-]+\z~D', $relative ) || preg_match( '~(?:^|/)\.{1,2}(?:/|$)~', $relative ) || ! preg_match( '~\.(?:md|json|txt|tsv)$~D', $relative ) ) {
			return false;
		}
		$root = realpath( self::root() );
		$file = realpath( self::root() . '/' . $relative );
		return $root && $file && 0 === strpos( $file, $root . DIRECTORY_SEPARATOR ) && is_file( $file ) && is_readable( $file ) ? $file : false;
	}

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

	private static function fold( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	private static function terms( $query ) {
		return array_slice( array_values( array_unique( preg_split( '/[\s,]+/u', self::fold( trim( $query ) ), -1, PREG_SPLIT_NO_EMPTY ) ?: array() ) ), 0, 10 );
	}

	private static function matches( $text, array $terms ) {
		$text = self::fold( $text );
		foreach ( $terms as $term ) {
			if ( false === strpos( $text, $term ) ) {
				return false;
			}
		}
		return true;
	}

	/** Keep response chunks valid UTF-8 even when a byte boundary cuts a character. */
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
		for ( $i = 0; $i < 3 && '' !== $raw && ! preg_match( '//u', $raw ); ++$i ) {
			$raw = substr( $raw, 0, -1 );
		}
		if ( ! preg_match( '//u', $raw ) ) {
			throw new \RuntimeException( 'Invalid UTF-8 reference.' );
		}
		return array( 'text' => $raw, 'next' => $offset + $leading + strlen( $raw ) );
	}

	/** Stream each object in the pinned, compact deterministic palette JSON separately.
	 * Avoid decoding 9,216 nested palettes into PHP arrays at once.
	 */
	private static function palette_rows( $path ) {
		$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Packaged data.
		$marker = '"palettes":[';
		$start = false === $raw ? false : strpos( $raw, $marker );
		if ( false === $start ) {
			throw new \RuntimeException( 'Invalid pinned palette catalog.' );
		}
		$start += strlen( $marker );
		$last = strrpos( $raw, ']' );
		$count = 0;
		while ( $start < $last ) {
			$end = strpos( $raw, '},{"id":', $start );
			$stop = false === $end ? $last : $end + 1;
			$row = json_decode( substr( $raw, $start, $stop - $start ), true );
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

	private static function rows( $collection ) {
		list( $relative, $key ) = self::COLLECTIONS[ $collection ];
		$path = self::path( $relative );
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

	private static function luminance( $hex ) {
		$values = array();
		for ( $i = 1; $i < 7; $i += 2 ) {
			$v = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$values[] = $v <= 0.04045 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $values[0] + 0.7152 * $values[1] + 0.0722 * $values[2];
	}

	private static function contrast( $fg, $bg ) {
		if ( ! preg_match( '/^#[0-9a-f]{6}$/iD', $fg ) || ! preg_match( '/^#[0-9a-f]{6}$/iD', $bg ) ) {
			return self::error( 'Both colors must be #RRGGBB.' );
		}
		$a = self::luminance( $fg );
		$b = self::luminance( $bg );
		$ratio = ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
		return array(
			'ratio'       => round( $ratio, 3 ),
			'aa_normal'   => $ratio >= 4.5,
			'aa_large_ui' => $ratio >= 3,
			'aaa_normal'  => $ratio >= 7,
			'limitations' => 'Solid color pair only; not a page or overlay accessibility audit.',
		);
	}

	public static function run( array $input ) {
		if ( ! self::available() || ! Modules::active( 'design-knowledge' ) ) {
			return self::error( 'Design knowledge is unavailable or switched off.' );
		}
		$mode = $input['mode'] ?? 'catalog';
		$offset = max( 0, min( 10000000, (int) ( $input['offset'] ?? 0 ) ) );
		$limit = max( 1, min( 25, (int) ( $input['limit'] ?? 8 ) ) );
		$query = substr( (string) ( $input['query'] ?? '' ), 0, 200 );
		$terms = self::terms( $query );
		$out = array(
			'source' => self::RELEASE,
			'commit' => self::SOURCE_COMMIT,
			'usage' => 'Optional design resources, not additional skill requirements or proof of design quality. Verify source strength, limitations, licensing and actual implementation.',
		);
		try {
			switch ( $mode ) {
				case 'catalog':
					$files = self::files();
					$out['collections'] = array_keys( self::COLLECTIONS );
					$out['total_files'] = count( $files );
					$out['files'] = array_slice( $files, $offset, $limit, true );
					$out['next_offset'] = $offset + $limit < count( $files ) ? $offset + $limit : null;
					break;
				case 'read':
					$relative = (string) ( $input['path'] ?? '' );
					$path = self::path( $relative );
					if ( ! $path || $offset > filesize( $path ) ) {
						return self::error( 'Unknown reference or invalid byte offset. Use catalog.' );
					}
					$chunk = self::chunk( $path, $offset, 12000 );
					$out['path'] = $relative;
					$out['content'] = $chunk['text'];
					$out['next_offset'] = $chunk['next'] < filesize( $path ) ? $chunk['next'] : null;
					break;
				case 'search':
					if ( ! $terms ) {
						return self::error( 'Search requires a query.' );
					}
					$hits = array();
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
							$hits[] = array( 'path' => $relative, 'bytes' => $size );
						}
						++$total;
					}
					$out['matches'] = $hits;
					$out['total_matches'] = $total;
					$out['next_offset'] = $offset + $limit < $total ? $offset + $limit : null;
					break;
				case 'records':
					$collection = (string) ( $input['collection'] ?? '' );
					if ( ! isset( self::COLLECTIONS[ $collection ] ) ) {
						return self::error( 'Unknown collection. Use catalog.' );
					}
					$out['collection'] = $collection;
					$out['path'] = self::COLLECTIONS[ $collection ][0];
					$out['records'] = array();
					$total = 0;
					foreach ( self::rows( $collection ) as $row ) {
						if ( ! self::matches( (string) wp_json_encode( $row, JSON_UNESCAPED_UNICODE ), $terms ) ) {
							continue;
						}
						if ( $total >= $offset && count( $out['records'] ) < $limit ) {
							$out['records'][] = $row;
						}
						++$total;
					}
					$out['total_matches'] = $total;
					$out['next_offset'] = $offset + $limit < $total ? $offset + $limit : null;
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
