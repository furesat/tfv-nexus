<?php
/**
 * Serves the TFV skills through Easy MCP AI's own skill catalogue.
 *
 * Easy MCP AI lists its skills in the MCP server instructions and hands them
 * out with `wp_get_skill`. It reads them from one folder
 * (`easy_mcp_ai_skills_directory`), in the Agent Skills layout where the
 * folder name equals the skill name. The bridge builds that folder from:
 *
 * - the router skill (`mcp-skills/tfv-studio`), which tells every agent how
 *   to start a task on a TFV site,
 * - the TFV Dynamic Studio skills that the owner has not switched off,
 * - the skills Easy MCP AI ships itself, so nothing gets lost.
 *
 * A local folder replaces Easy MCP AI's own catalogue, which is why its
 * bundled skills are copied in. If another plugin already set the folder,
 * the bridge leaves it alone.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Mirror folder for Easy MCP AI skills.
 */
final class Skills_Bridge {

	const KEY_OPTION = 'tfv_studio_skills_mirror';

	/**
	 * Register the filter.
	 */
	public static function init() {
		add_filter( 'tfv_native_mcp_skills_directory', array( __CLASS__, 'directory' ), 20 );
		add_filter( 'easy_mcp_ai_skills_directory', array( __CLASS__, 'directory' ), 20 );
	}

	/**
	 * Filter callback.
	 *
	 * @param mixed $dir Folder set by someone else, or null.
	 * @return mixed
	 */
	public static function directory( $dir ) {
		if ( is_string( $dir ) && '' !== trim( $dir ) ) {
			return $dir;
		}
		$mirror = self::mirror();
		return $mirror ? $mirror : $dir;
	}

	/**
	 * Skills to serve: mirror path => list of { path, text }.
	 *
	 * @return array
	 */
	public static function sources() {
		$out = array();

		foreach ( self::folder_skills( TFV_STUDIO_DIR . 'mcp-skills/' ) as $name => $files ) {
			$out[ $name ] = $files;
		}

		if ( class_exists( '\\TFV\\Studio\\Skills' ) ) {
			$settings = \TFV\Studio\Skills::settings();
			$disabled = isset( $settings['disabled'] ) ? (array) $settings['disabled'] : array();
			foreach ( self::folder_skills( \TFV\Studio\Skills::dir(), $disabled ) as $name => $files ) {
				if ( ! isset( $out[ $name ] ) ) {
					$out[ $name ] = $files;
				}
			}
		}

		// Native-only installations must retain the verified upstream skills.
		// Do not fall back to a legacy copy if the native release is revoked.
		$native = class_exists( '\\TFV_Native_MCP\\Skills\\Skills' );
		if ( $native || class_exists( '\\Easy_MCP_AI\\Skills\\Skills' ) ) {
			try {
				$bundled = $native ? \TFV_Native_MCP\Skills\Skills::bundled() : \Easy_MCP_AI\Skills\Skills::bundled();
				foreach ( $bundled ? $bundled->skills() : array() as $skill ) {
					if ( $native && ! \TFV_Native_MCP\Skills\Skills::requirements_met( $skill ) ) {
						continue;
					}
					if ( empty( $skill['path'] ) || empty( $skill['files'] ) || isset( $out[ $skill['path'] ] ) ) {
						continue;
					}
					$files = array();
					foreach ( $skill['files'] as $file ) {
						$files[] = array(
							'path' => (string) $file['path'],
							'text' => (string) $file['text'],
						);
					}
					$out[ (string) $skill['path'] ] = $files;
				}
			} catch ( \Throwable $e ) {
				unset( $e ); // The TFV skills are still served.
			}
		}
		return $out;
	}

	/**
	 * Read the skills of a folder, keyed by the name in their frontmatter.
	 *
	 * @param string   $dir  Folder with one sub-folder per skill.
	 * @param string[] $skip Sub-folders to leave out.
	 * @return array
	 */
	private static function folder_skills( $dir, array $skip = array() ) {
		$out = array();
		$dir = trailingslashit( $dir );
		if ( ! is_dir( $dir ) ) {
			return $out;
		}
		foreach ( (array) glob( $dir . '*/SKILL.md' ) as $skill_md ) {
			$folder = basename( dirname( $skill_md ) );
			if ( in_array( $folder, $skip, true ) ) {
				continue;
			}
			$text = (string) file_get_contents( $skill_md ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			if ( ! preg_match( '/\A---\r?\n.*?^name:[ \t]*["\']?([a-z0-9]+(?:-[a-z0-9]+)*)["\']?[ \t]*\r?$/ms', $text, $match ) ) {
				continue;
			}
			$files = array();
			foreach ( self::text_files( dirname( $skill_md ) ) as $relative => $path ) {
				$files[] = array(
					'path' => $relative,
					'text' => (string) file_get_contents( $path ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
				);
			}
			$out[ $match[1] ] = $files;
		}
		return $out;
	}

	/**
	 * Text files of a skill folder (the only kind Easy MCP AI accepts).
	 *
	 * @param string $dir    Skill folder.
	 * @param string $prefix Relative prefix.
	 * @return array relative path => absolute path
	 */
	private static function text_files( $dir, $prefix = '' ) {
		$out = array();
		foreach ( (array) scandir( $dir ) as $entry ) {
			if ( ! is_string( $entry ) || '' === $entry || '.' === $entry[0] ) {
				continue;
			}
			$path = $dir . '/' . $entry;
			if ( is_link( $path ) ) {
				continue;
			}
			if ( is_dir( $path ) ) {
				if ( preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $entry ) ) {
					$out += self::text_files( $path, $prefix . $entry . '/' );
				}
			} elseif ( in_array( strtolower( (string) pathinfo( $entry, PATHINFO_EXTENSION ) ), array( 'md', 'txt', 'json', 'yaml', 'yml', 'csv' ), true ) ) {
				$out[ $prefix . $entry ] = $path;
			}
		}
		return $out;
	}

	/**
	 * Path of the current mirror, built when the sources changed.
	 *
	 * @return string|null
	 */
	public static function mirror() {
		$sources = self::sources();
		if ( empty( $sources ) ) {
			return null;
		}
		$key     = substr( md5( (string) wp_json_encode( $sources ) ), 0, 12 );
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return null;
		}
		$base = trailingslashit( $uploads['basedir'] ) . 'tfv-dynamic-studio';
		$dir  = $base . '/skills-' . $key;
		if ( get_option( self::KEY_OPTION ) === $key && is_dir( $dir ) ) {
			return $dir;
		}
		if ( ! self::write( $dir, $sources ) ) {
			return null;
		}
		foreach ( (array) glob( $base . '/skills-*', GLOB_ONLYDIR ) as $old ) {
			if ( $old !== $dir ) {
				self::remove( $old );
			}
		}
		update_option( self::KEY_OPTION, $key, false );
		return $dir;
	}

	/**
	 * Write the mirror.
	 *
	 * @param string $dir     Target folder.
	 * @param array  $sources Result of sources().
	 * @return bool
	 */
	private static function write( $dir, array $sources ) {
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		// Skill texts are public (GPL, in the plugin), but nothing needs to browse them over HTTP.
		$base = dirname( $dir );
		if ( ! file_exists( $base . '/.htaccess' ) ) {
			file_put_contents( $base . '/.htaccess', "Require all denied\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- uploads folder.
		}
		foreach ( $sources as $name => $files ) {
			foreach ( $files as $file ) {
				$target = $dir . '/' . $name . '/' . $file['path'];
				if ( false !== strpos( $target, '..' ) || ! wp_mkdir_p( dirname( $target ) ) ) {
					return false;
				}
				if ( false === file_put_contents( $target, $file['text'] ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- uploads folder.
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Delete an old mirror folder.
	 *
	 * @param string $dir Folder inside uploads/tfv-studio.
	 */
	private static function remove( $dir ) {
		foreach ( (array) scandir( $dir ) as $entry ) {
			if ( '.' === $entry || '..' === $entry || ! is_string( $entry ) ) {
				continue;
			}
			$path = $dir . '/' . $entry;
			if ( is_dir( $path ) && ! is_link( $path ) ) {
				self::remove( $path );
			} else {
				unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- own mirror file.
			}
		}
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- own mirror folder.
	}

	/**
	 * Names served, for the status screen.
	 *
	 * @return string[]
	 */
	public static function names() {
		return array_keys( self::sources() );
	}
}
