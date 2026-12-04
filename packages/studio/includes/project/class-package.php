<?php
/**
 * Project package contract. No extraction, execution or WordPress writes.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Project;

defined( 'ABSPATH' ) || exit;

/** Validate a checksum-pinned project archive before planning any mutation. */
final class Package {
	const MAX_ZIP = 33554432;
	const MAX_TOTAL = 134217728;
	const MAX_ENTRY = 16777216;
	const MAX_FILES = 3000;
	const MAX_CONTENT = 500;

	/** @return array|\WP_Error */
	public static function inspect( $file, $sha256 ) {
		if ( ! class_exists( '\ZipArchive' ) ) {
			return self::error( 'zip_dependency' );
		}
		if ( ! is_string( $file ) || is_link( $file ) || ! is_file( $file ) || ! is_readable( $file ) || filesize( $file ) > self::MAX_ZIP
			|| ! is_string( $sha256 ) || ! preg_match( '/\A[a-f0-9]{64}\z/iD', $sha256 )
			|| ! hash_equals( strtolower( $sha256 ), hash_file( 'sha256', $file ) ) ) {
			return self::error( 'checksum' );
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $file, \ZipArchive::CHECKCONS ) ) {
			return self::error( 'zip' );
		}
		try {
			if ( $zip->numFiles < 2 || $zip->numFiles > self::MAX_FILES ) {
				return self::error( 'entries' );
			}
			$files = array();
			$seen = array();
			$total = 0;
			for ( $i = 0; $i < $zip->numFiles; ++$i ) {
				$s = $zip->statIndex( $i );
				if ( ! is_array( $s ) || ! isset( $s['name'], $s['size'], $s['comp_size'] ) ) {
					return self::error( 'entry' );
				}
				$name = $s['name'];
				$key = strtolower( rtrim( $name, '/' ) );
				if ( ! self::path( $name ) || isset( $seen[ $key ] ) || $s['size'] < 0 || $s['size'] > self::MAX_ENTRY
					|| ! empty( $s['encryption_method'] ) ) {
					return self::error( 'unsafe_entry' );
				}
				$seen[ $key ] = true;
				$total += $s['size'];
				if ( $total > self::MAX_TOTAL || ( $s['size'] > 1048576 && $s['size'] > 200 * max( 1, $s['comp_size'] ) ) ) {
					return self::error( 'expansion' );
				}
				if ( $zip->getExternalAttributesIndex( $i, $os, $attr ) && 3 === $os ) {
					$mode = ( $attr >> 16 ) & 0xF000;
					if ( ! in_array( $mode, array( 0, 0x8000, 0x4000 ), true ) || ( 0x4000 === $mode && '/' !== substr( $name, -1 ) ) ) {
						return self::error( 'special_file' );
					}
				}
				if ( '/' === substr( $name, -1 ) ) {
					if ( 0 !== $s['size'] ) {
						return self::error( 'directory' );
					}
					continue;
				}
				if ( ! self::allowed_file( $name ) ) {
					return self::error( 'file_type' );
				}
				$bytes = $zip->getFromIndex( $i );
				if ( ! is_string( $bytes ) || strlen( $bytes ) !== $s['size'] ) {
					return self::error( 'entry_read' );
				}
				$files[ $name ] = array( 'sha256' => hash( 'sha256', $bytes ), 'bytes' => $s['size'] );
			}
			foreach ( $files as $name => $info ) {
				$parent = dirname( $name );
				while ( '.' !== $parent ) {
					if ( isset( $files[ $parent ] ) ) {
						return self::error( 'path_collision' );
					}
					$parent = dirname( $parent );
				}
			}
			if ( ! isset( $files['manifest.json'] ) || $files['manifest.json']['bytes'] > 524288 ) {
				return self::error( 'manifest' );
			}
			$manifest = json_decode( $zip->getFromName( 'manifest.json' ), true, 32 );
			if ( JSON_ERROR_NONE !== json_last_error() ) {
				return self::error( 'manifest_json' );
			}
			$checked = self::manifest( $manifest, $files );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			foreach ( $manifest['content'] as $entry ) {
				$bytes = $zip->getFromName( $entry['path'] );
				if ( ! is_string( $bytes ) || strlen( $bytes ) > 1048576 || ! preg_match( '//u', $bytes ) || false !== strpos( $bytes, "\0" ) ) {
					return self::error( 'content_encoding' );
				}
			}
			return array(
				'manifest' => $manifest,
				'files' => $files,
				'zip_sha256' => strtolower( $sha256 ),
				'content_count' => count( $manifest['content'] ),
				'asset_count' => count( $manifest['assets'] ),
				'note' => 'Archive structure verified; not content safety, visual parity, permission or deployment approval.',
			);
		} finally {
			$zip->close();
		}
	}

	/** ASCII portable relative paths only; no extraction takes place. */
	public static function path( $name ) {
		return is_string( $name ) && strlen( $name ) <= 240
			&& preg_match( '~\A[A-Za-z0-9_-][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*/?\z~D', $name )
			&& ! preg_match( '~(?:^|/)[^/]*\.(?:php[0-9]*|phtml|phar|cgi|pl|py|sh|exe|dll)(?:[./]|$)~i', $name )
			&& ! preg_match( '~(?:^|/)(?:con|prn|aux|nul|com[1-9]|lpt[1-9])(?:[./]|$)~i', $name )
			&& ! preg_match( '~\.(?:/|$)~', $name );
	}

	private static function allowed_file( $path ) {
		return in_array( $path, array( 'manifest.json', 'translations.json' ), true )
			|| preg_match( '~\A(?:pages|posts|projects)/[a-z]{2}(?:-[a-z]{2})?/[a-z0-9_-]+\.html\z~D', $path )
			|| preg_match( '~\Atemplates/[a-z0-9_-]+\.html\z~D', $path )
			|| preg_match( '~\Astyles/[a-z0-9_-]+\.css\z~D', $path )
			|| preg_match( '~\Ascripts/[a-z0-9_-]+\.js\z~D', $path )
			|| preg_match( '~\Aassets/[A-Za-z0-9_./-]+\.(?:png|jpe?g|webp|avif|gif|woff2?|mp4|pdf)\z~iD', $path );
	}

	/** Validate manifest references, stable identities and exact file digests. */
	public static function manifest( $m, array $files ) {
		if ( ! is_array( $m ) || ( $m['schema_version'] ?? null ) !== 1
			|| ! is_string( $m['project_id'] ?? null ) || ! preg_match( '/\A[a-z0-9][a-z0-9-]{0,62}\z/D', $m['project_id'] )
			|| ! is_string( $m['version'] ?? null ) || ! preg_match( '/\A[0-9]+\.[0-9]+\.[0-9]+(?:-[a-zA-Z0-9.-]+)?\z/D', $m['version'] )
			|| ! in_array( $m['design_priority'] ?? null, array( 'design-first', 'editability-first' ), true )
			|| ! is_array( $m['content'] ?? null ) || count( $m['content'] ) < 1 || count( $m['content'] ) > self::MAX_CONTENT
			|| ! is_array( $m['assets'] ?? null ) || ! is_array( $m['files'] ?? null ) ) {
			return self::error( 'manifest_schema' );
		}
		$declared = $m['files'];
		unset( $files['manifest.json'] );
		if ( count( $declared ) !== count( $files ) ) {
			return self::error( 'file_inventory' );
		}
		foreach ( $files as $path => $info ) {
			if ( ! isset( $declared[ $path ] ) || ! is_string( $declared[ $path ] ) || ! hash_equals( $info['sha256'], $declared[ $path ] ) ) {
				return self::error( 'file_digest' );
			}
		}
		$ids = array();
		$paths = array();
		$slugs = array();
		foreach ( $m['content'] as $c ) {
			if ( ! is_array( $c ) || ! is_string( $c['id'] ?? null ) || ! preg_match( '/\A[a-z0-9][a-z0-9_-]{0,95}\z/D', $c['id'] )
				|| ! is_string( $c['locale'] ?? null ) || ! preg_match( '/\A[a-z]{2}(?:-[a-z]{2})?\z/D', $c['locale'] )
				|| ! in_array( $c['type'] ?? null, array( 'page', 'post', 'project' ), true )
				|| ! is_string( $c['title'] ?? null ) || '' === trim( $c['title'] ) || strlen( $c['title'] ) > 500
				|| ! is_string( $c['slug'] ?? null ) || ! preg_match( '/\A[a-z0-9][a-z0-9-]{0,149}\z/D', $c['slug'] )
				|| ! is_string( $c['path'] ?? null ) || ! isset( $files[ $c['path'] ] ) ) {
				return self::error( 'content_schema' );
			}
			$folder = array( 'page' => 'pages', 'post' => 'posts', 'project' => 'projects' )[ $c['type'] ];
			$identity = $c['locale'] . ':' . $c['id'];
			$slug = $c['locale'] . ':' . $c['type'] . ':' . $c['slug'];
			if ( ! preg_match( '~\A' . $folder . '/' . preg_quote( $c['locale'], '~' ) . '/[a-z0-9_-]+\.html\z~D', $c['path'] )
				|| isset( $ids[ $identity ] ) || isset( $paths[ $c['path'] ] ) || isset( $slugs[ $slug ] ) ) {
				return self::error( 'content_identity' );
			}
			$ids[ $identity ] = true;
			$paths[ $c['path'] ] = true;
			$slugs[ $slug ] = true;
		}
		foreach ( $m['assets'] as $path ) {
			if ( ! is_string( $path ) || ! isset( $files[ $path ] ) || isset( $paths[ $path ] ) || ! preg_match( '~\A(?:assets|styles|scripts|templates)/~D', $path ) ) {
				return self::error( 'asset_reference' );
			}
			$paths[ $path ] = true;
		}
		foreach ( $files as $path => $info ) {
			if ( 'translations.json' !== $path && ! isset( $paths[ $path ] ) ) {
				return self::error( 'unreferenced_file' );
			}
		}
		return true;
	}

	private static function error( $code ) {
		return new \WP_Error( 'tfv_project_' . $code, 'Project package refused: ' . $code );
	}
}
