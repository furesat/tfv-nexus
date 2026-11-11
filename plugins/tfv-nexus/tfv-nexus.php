<?php
/**
 * Plugin Name:       TFV Nexus
 * Plugin URI:        https://tfvtech.art
 * Description:       One platform for AI-built, customer-editable WordPress sites: connects TFV Dynamic Studio to the existing Easy MCP AI connection, guards editability on every MCP write and adds block tree editing.
 * Version:           0.6.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            TFV
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tfv-nexus
 *
 * @package TFV\Nexus
 */

defined( 'ABSPATH' ) || exit;

define( 'TFV_NEXUS_VERSION', '0.6.0' );
define( 'TFV_NEXUS_FILE', __FILE__ );
define( 'TFV_NEXUS_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Autoloader for the TFV\Nexus namespace.
 *
 * `TFV\Nexus\Modules`            -> includes/class-modules.php
 * `TFV\Nexus\MCP\Skills_Bridge`  -> includes/mcp/class-skills-bridge.php
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'TFV\\Nexus\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$parts   = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class   = array_pop( $parts );
		$file    = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
		$sub_dir = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$path    = TFV_NEXUS_DIR . 'includes/' . $sub_dir . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

// The bundled TFV Dynamic Studio (suite ZIP) loads here, like a plugin of its own, unless a separate one is active.
TFV\Nexus\Studio_Module::maybe_load();
register_activation_hook( __FILE__, array( 'TFV\\Nexus\\Studio_Module', 'on_activate' ) );
register_deactivation_hook( __FILE__, array( 'TFV\\Nexus\\Studio_Module', 'on_deactivate' ) );

// Priority 20: Easy MCP AI and TFV Dynamic Studio define their constants on plugins_loaded or earlier.
add_action( 'plugins_loaded', array( 'TFV\\Nexus\\Plugin', 'boot' ), 20 );
