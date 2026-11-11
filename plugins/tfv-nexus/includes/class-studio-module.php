<?php
/**
 * Bundled TFV Dynamic Studio.
 *
 * The suite ZIP carries Studio under `modules/studio/`, so one plugin installs
 * the whole platform. The copy is the unchanged Studio plugin: same blocks,
 * options, post types and abilities, so nothing has to be migrated.
 *
 * The bundled copy is loaded only when no separate TFV Dynamic Studio plugin
 * is active on the site or the network. While the separate plugin is active
 * it stays in charge; once the owner deactivates it, the bundled copy takes
 * over on the next request.
 *
 * @package TFV\Nexus
 */

namespace TFV\Nexus;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the bundled Studio when it is the only one.
 */
final class Studio_Module {

	const MAIN_FILE = 'modules/studio/tfv-dynamic-studio.php';

	/**
	 * Whether this request runs the bundled copy.
	 *
	 * @var bool
	 */
	private static $loaded = false;

	/**
	 * Is a Studio copy part of this installation of Nexus?
	 *
	 * @return bool
	 */
	public static function bundled() {
		return is_readable( TFV_NEXUS_DIR . self::MAIN_FILE );
	}

	/**
	 * Is a separate TFV Dynamic Studio plugin active here (site or network)?
	 *
	 * @return bool
	 */
	public static function standalone_active() {
		$files = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$files = array_merge( $files, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		foreach ( $files as $file ) {
			if ( is_string( $file ) && 'tfv-dynamic-studio.php' === basename( $file ) && 0 !== strpos( $file, dirname( plugin_basename( TFV_NEXUS_FILE ) ) . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Load the bundled copy when nothing else provides Studio. Runs while
	 * plugins are being included, before `plugins_loaded`.
	 */
	public static function maybe_load() {
		if ( defined( 'TFV_STUDIO_VERSION' ) || ! self::bundled() || self::standalone_active() ) {
			return;
		}
		$switches = Modules::switches();
		if ( empty( $switches['studio'] ) ) {
			return;
		}
		// Studio names this plugin to WordPress wherever it would name itself (activation on a new network site, network status).
		if ( ! defined( 'TFV_STUDIO_HOST_PLUGIN' ) ) {
			define( 'TFV_STUDIO_HOST_PLUGIN', plugin_basename( TFV_NEXUS_FILE ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- contract constant of TFV Dynamic Studio.
		}
		require_once TFV_NEXUS_DIR . self::MAIN_FILE;
		self::$loaded = true;
	}

	/**
	 * Where Studio comes from on this request.
	 *
	 * @return string bundled, standalone or none.
	 */
	public static function source() {
		if ( self::$loaded ) {
			return 'bundled';
		}
		return defined( 'TFV_STUDIO_VERSION' ) ? 'standalone' : 'none';
	}

	/**
	 * Version of the bundled copy, read from its plugin header.
	 *
	 * @return string|null
	 */
	public static function bundled_version() {
		if ( ! self::bundled() ) {
			return null;
		}
		$data = get_file_data( TFV_NEXUS_DIR . self::MAIN_FILE, array( 'version' => 'Version' ) );
		return '' !== $data['version'] ? $data['version'] : null;
	}

	/**
	 * Nexus activation and deactivation stand in for Studio's own hooks, which
	 * WordPress only runs for a plugin's main file.
	 *
	 * @param bool $network_wide Network activation.
	 */
	public static function on_activate( $network_wide = false ) {
		if ( self::$loaded && class_exists( '\\TFV\\Studio\\Plugin' ) ) {
			\TFV\Studio\Plugin::activate( $network_wide );
		}
	}

	/**
	 * See on_activate().
	 */
	public static function on_deactivate() {
		if ( self::$loaded && class_exists( '\\TFV\\Studio\\Plugin' ) ) {
			\TFV\Studio\Plugin::deactivate();
		}
	}
}
