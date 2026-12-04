<?php
/**
 * Plugin bootstrap.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Wires all modules together. Every module is independent: a failing or
 * unavailable optional integration (Abilities API, block bindings) never
 * prevents the rest of the plugin from loading.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boots all modules.
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		Alpine_Atelier::init();
		Riviera_Editorial::init();
		Settings::init();
		Design_System::init();
		Collections::init();
		Blocks::init();
		Library::init();
		Animations::init();
		Style_Overrides::init();
		Block_Styles::init();
		Component_Styles::init();
		// Bundled pattern/kit images become media library items when content is saved.
		add_filter( 'wp_insert_post_data', array( Network\Media_Fix::class, 'on_save' ), 20 );
		Responsive::init();
		Bindings::init();
		Patterns::init();
		Theme_Builder::init();
		Site_Kits::init();
		Kit_Preview::init();
		Inquiry::init();
		Abilities::init();
		Platform::init();
		Network\Manager::init();
		Network\Plugin_Installer::init();
		Native\Package_Stager::init();
		if ( function_exists( 'wp_register_ability' ) ) {
			Project\Staging::init();
		}

		if ( is_admin() ) {
			Admin\Admin::init();
			Admin\Platform_Admin::init();
		}

		add_action( 'init', array( __CLASS__, 'load_textdomain' ), 1 );
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 99 );
	}

	/**
	 * The plugin WordPress activates for Studio: this plugin, or the plugin
	 * that carries Studio as a bundled module (it sets TFV_STUDIO_HOST_PLUGIN
	 * to its own basename before loading Studio).
	 *
	 * @return string Plugin basename, e.g. "tfv-dynamic-studio/tfv-dynamic-studio.php".
	 */
	public static function basename() {
		return defined( 'TFV_STUDIO_HOST_PLUGIN' ) && is_string( TFV_STUDIO_HOST_PLUGIN ) && '' !== TFV_STUDIO_HOST_PLUGIN ? TFV_STUDIO_HOST_PLUGIN : plugin_basename( TFV_STUDIO_FILE );
	}

	/**
	 * Loads translations.
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'tfv-dynamic-studio', false, dirname( plugin_basename( TFV_STUDIO_FILE ) ) . '/languages' );
	}

	/**
	 * Per-site lazy upgrade routine.
	 *
	 * Runs on every site individually (also on Multisite network activation,
	 * where activation hooks do not run per site). Only flushes rewrite rules;
	 * never touches content.
	 */
	public static function maybe_upgrade() {
		$stored = get_option( 'tfv_studio_version' );
		if ( TFV_STUDIO_VERSION === $stored ) {
			return;
		}
		update_option( 'tfv_studio_version', TFV_STUDIO_VERSION, true );
		flush_rewrite_rules( false );
	}

	/**
	 * Activation: nothing destructive. Rewrite rules are flushed lazily in
	 * maybe_upgrade() once post types are registered.
	 *
	 * @param bool $network_wide Whether the plugin is network activated.
	 */
	public static function activate( $network_wide = false ) {
		unset( $network_wide );
		delete_option( 'tfv_studio_version' );
	}

	/**
	 * Deactivation: keep all content and settings, only flush rewrite rules.
	 */
	public static function deactivate() {
		delete_option( 'tfv_studio_version' );
		flush_rewrite_rules( false );
	}
}
