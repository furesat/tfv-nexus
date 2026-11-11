<?php
/**
 * Optional Multisite Network Manager bootstrap.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/** Network tools are never loaded into single-site WordPress. */
/**
 * Manager operations for authorized network administrators.
 */
final class Manager {
	/**
	 * Handle init for the network.
	 *
	 * @return mixed
	 */
	public static function init() {
		if ( ! is_multisite() ) {
			return;
		}
		Abilities::init();
		Links::init();
		Root_Language::init();
		Site_Menu::init();
		Network_Cutover::init();
		if ( is_admin() ) {
			Admin::init();
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/**
	 * Handle styles for the network.
	 *
	 * @return mixed
	 */
	public static function styles() {
		wp_enqueue_style( 'tfv-nm-languages', TFV_STUDIO_URL . 'assets/css/network-manager.css', array(), TFV_STUDIO_VERSION );
	}
}
