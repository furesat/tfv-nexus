<?php
/**
 * Plugin Name:       TFV Dynamic Studio
 * Plugin URI:        https://tfvtech.art
 * Description:       AI-native premium design engine for the block editor: cinematic heroes, smart content cards, interactive galleries, timelines, testimonials, an animation studio, dynamic content collections, design presets and an Abilities API layer for MCP/AI workflows.
 * Version:           0.24.0-rc12
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            TFV
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tfv-dynamic-studio
 * Domain Path:       /languages
 *
 * @package TFV\Studio
 */

defined( 'ABSPATH' ) || exit;

define( 'TFV_STUDIO_VERSION', '0.24.0-rc12' );
define( 'TFV_STUDIO_FILE', __FILE__ );
define( 'TFV_STUDIO_DIR', plugin_dir_path( __FILE__ ) );
define( 'TFV_STUDIO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Minimal PSR-4-like autoloader for the TFV\Studio namespace.
 *
 * `TFV\Studio\Design_System`      -> includes/class-design-system.php
 * `TFV\Studio\Admin\Admin`        -> includes/admin/class-admin.php
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'TFV\\Studio\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$class    = array_pop( $parts );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
		$sub_dir  = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$path     = TFV_STUDIO_DIR . 'includes/' . $sub_dir . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

TFV\Studio\Native\Engine::init();

register_activation_hook( __FILE__, array( 'TFV\\Studio\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TFV\\Studio\\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'TFV\\Studio\\Plugin', 'boot' ) );
