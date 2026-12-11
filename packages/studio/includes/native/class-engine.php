<?php
/**
 * Native MCP runtime, bundled and pinned inside Studio.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Engine module. */
final class Engine {
	const OPTION  = 'tfv_nexus_native_enabled';
	const VERSION = '2.4.1-tfv.1';

	/**
	 * Register the native module and control-plane hooks.
	 *
	 * @return mixed
	 */
	public static function init() {
		Control_Center::init();
		if ( ! self::enabled() ) {
			return;
		}
		self::register_network_tool_options();
		$subsite = is_multisite() && get_current_blog_id() !== get_main_site_id();
		// Approval records are site-local. Load the signed approval page on a
		// subsite only for that explicit request, without exposing another server.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Routing only; the approval page verifies the signed-in actor and POST nonce.
		if ( $subsite && ! isset( $_GET['tfv_native_mcp_approve'] ) && ! isset( $_POST['tfv_native_mcp_approve'] ) ) {
			return;
		}
		$dir = TFV_STUDIO_DIR . 'includes/native/vendor/';
		define( 'TFV_NATIVE_MCP_VERSION', self::VERSION );
		define( 'TFV_NATIVE_MCP_PLUGIN_DIR', $dir );
		define( 'TFV_NATIVE_MCP_PLUGIN_URL', TFV_STUDIO_URL . 'includes/native/vendor/' );
		define( 'TFV_NATIVE_MCP_PLUGIN_FILE', TFV_STUDIO_FILE );
		define( 'TFV_NATIVE_MCP_PLUGIN_BASENAME', \TFV\Studio\Plugin::basename() );
		require_once $dir . 'includes/class-autoloader.php';
		\TFV_Native_MCP\Autoloader::register();
		self::headers();
		require_once $dir . 'includes/functions.php';
		// The vendor bootstrap registers early plugins_loaded callbacks. Run it
		// before that hook, including on replacement upgrades without activation.
		\TFV_Native_MCP\Plugin::instance();
		if ( $subsite ) {
			return;
		}
		add_filter( 'tfv_native_mcp_oauth_enabled', '__return_true' );
		add_filter( 'tfv_native_mcp_user_can_connect', array( __CLASS__, 'can_connect' ), 20, 3 );
		add_filter( 'tfv_native_mcp_server_instructions', array( __CLASS__, 'instructions' ) );
		add_action( 'init', array( __CLASS__, 'schema' ), 2 );
		// Canonical path-specific discovery must precede legacy root discovery.
		add_action( 'init', array( __CLASS__, 'discovery' ), -10 );
	}

	/**
	 * Tool preferences belong to the network's canonical main site.
	 * Keep existing settings and approval choices without copying credentials,
	 * content, user grants or site-local options to any other blog.
	 *
	 * @return void
	 */
	private static function register_network_tool_options() {
		$options = array(
			'tfv_native_mcp_tool_policy'           => null,
			'tfv_native_mcp_disabled_tools'        => array(),
			'tfv_native_mcp_enabled_tools'         => array(),
			'tfv_native_mcp_allowed_tool_patterns' => array(),
			'tfv_native_mcp_enabled_plugin_groups' => array(),
			'tfv_native_mcp_disabled_plugin_tools' => array(),
			'tfv_native_mcp_approval_required'     => false,
			'tfv_native_mcp_approval_always'       => array(),
			'tfv_native_mcp_approval_never'        => array(),
		);
		foreach ( $options as $option => $default ) {
			$read = static function ( $value ) use ( $option, $default ) {
				$main = get_main_site_id();
				return get_current_blog_id() === $main ? $value : get_blog_option( $main, $option, $default );
			};
			add_filter( 'option_' . $option, $read, 20 );
			add_filter( 'default_option_' . $option, $read, 20 );
		}
	}

	/**
	 * Permit OAuth for enrolled subsite administrators without root membership.
	 *
	 * @param bool     $allowed Existing connection decision.
	 * @param \WP_User $user Candidate actor.
	 * @param string   $channel Authentication channel.
	 * @return bool
	 */
	public static function can_connect( $allowed, $user, $channel ) {
		if ( ! in_array( $channel, array( 'oauth', 'device', 'self_service_key', 'admin_key' ), true ) ) {
			return false; }
		if ( ! is_object( $user ) || empty( $user->ID ) ) {
			return false; }
		$g = Policy::grant( $user->ID );
		if ( empty( $g['enabled'] ) ) {
			return false; }
		$prior = get_current_user_id();
		wp_set_current_user( $user->ID );
		try {
			$ids = '*' === $g['sites'] ? get_sites(
				array(
					'network_id' => get_current_network_id(),
					'fields'     => 'ids',
					'number'     => 0,
				)
			) : (array) $g['sites'];
			foreach ( $ids as $id ) {
				if ( ! Policy::site_allowed( (int) $id ) ) {
					continue; }
				switch_to_blog( (int) $id );
				try {
					if ( current_user_can( \TFV_Native_MCP\Auth\Connect_Policy::floor_capability() ) ) {
						return true; }
				} finally {
					restore_current_blog(); }
			}
			return false;
		} finally {
			wp_set_current_user( $prior ); }
	}

	/**
	 * Recover web-server auth headers only on native requests.
	 *
	 * @return void
	 */
	private static function headers() {
		$GLOBALS['tfv_native_mcp_ini_memory_limit'] = ini_get( 'memory_limit' );
		$uri                                        = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( false === strpos( $uri, '/tfv-nexus-mcp/' ) && false === strpos( $uri, 'tfv_native_mcp_oauth=' ) ) {
			return; }
        // phpcs:ignore WordPress.PHP.IniSet, WordPress.PHP.NoSilencedErrors -- Scoped display suppression prevents notices corrupting OAuth/MCP JSON; logging remains active.
		@ini_set( 'display_errors', '0' );
		$GLOBALS['tfv_native_mcp_server_had_auth_header'] = ! empty( $_SERVER['HTTP_AUTHORIZATION'] );
		if ( empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
			$headers = \TFV_Native_MCP\Auth_Header::request_headers();
			if ( null !== $headers ) {
				$bearer = \TFV_Native_MCP\Auth_Header::recover_bearer( $headers );
				if ( null !== $bearer ) {
					$_SERVER['HTTP_AUTHORIZATION'] = $bearer; }
			}
		}
	}

	/**
	 * Check the explicit engine opt-in and module switch.
	 *
	 * @return mixed
	 */
	public static function enabled() {
		if ( ! is_multisite() ) {
			return false; }
		$stored  = get_blog_option( get_main_site_id(), \TFV\Studio\Modules::OPTION, array() );
		$network = get_site_option( \TFV\Studio\MCP\Bridge::NETWORK_OPTION, array() );
		$switch  = isset( $network['modules']['native-mcp'] ) ? $network['modules']['native-mcp'] : ( isset( $stored['native-mcp'] ) ? $stored['native-mcp'] : true );
		return (bool) get_site_option( self::OPTION, false ) && (bool) $switch;
	}

	/**
	 * Prepare the central audit and issuer schemas.
	 *
	 * @return mixed
	 */
	public static function schema() {
		Policy::schema();
		\TFV_Native_MCP\Activator::maybe_upgrade();
		\TFV_Native_MCP\OAuth\OAuth_Schema::maybe_upgrade();
	}

	/**
	 * Append explicit network isolation instructions.
	 *
	 * @param mixed $text Operation text.
	 * @return mixed
	 */
	public static function instructions( $text ) {
		return $text . "\nFor a TFV Studio design, content or site-building task, first call wp_get_skill with name tfv-studio (the Studio router skill). Follow its order of work, then call the scoped TFV abilities. The design-elements catalogue contains Gutenberg-editable components, not scripts to inject. The native Design Compiler uses the registered tfv-studio/preview-design read-only ability for no-write fidelity checks; tfv-studio/compile-design is a write-scoped, new-draft-only ability. Both require explicit site_id via the Nexus gateway, and only appear after this Studio build is installed.\nTFV Native Network: site_id is mandatory on EVERY tool call. List authorised sites with tfv_network_sites first. Never infer a site from an object ID. Owner Autopilot runs authorised native calls without a separate human MCP approval unless hosting configuration enforces approval. WordPress capabilities, OAuth scopes, site delegation, tool availability and tool-specific validation still apply. Guarded file changes and deployment retain their independent safeguards. Never send credentials or secrets to model context.";
	}

	/**
	 * Serve path-specific native discovery before legacy root handlers.
	 *
	 * @return mixed
	 */
	public static function discovery() {
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
		if ( ! is_string( $path ) || false === strpos( $path, '/.well-known/' ) || false === strpos( $path, '/tfv-nexus-mcp/' ) ) {
			return;
		}
		\TFV_Native_MCP\Plugin::instance()->handle_well_known();
	}

	/**
	 * Register TFV network extensions in the native registry.
	 *
	 * @param mixed $registry Operation registry.
	 * @return mixed
	 */
	public static function register_tools( $registry ) {
		foreach ( array( 'sites', 'create_site', 'status', 'tool_inventory', 'performance_analyze_autoload', 'security_audit_permissions', 'project_validate_manifest', 'seo_serp_preview' ) as $operation ) {
			$registry->register( new Network_Tool( $operation ) );
		}
		foreach ( array_keys( Site_Diagnostic_Tool::OPERATIONS ) as $operation ) {
			$registry->register( new Site_Diagnostic_Tool( $operation ) );
		}
		foreach ( array_keys( Local_Analysis::catalogue() ) as $operation ) {
			$registry->register( new Local_Analysis_Tool( $operation ) );
		}
		foreach ( array_keys( Clone_Tool::OPERATIONS ) as $operation ) {
			$registry->register( new Clone_Tool( $operation ) );
		}
		foreach ( array_keys( Clone_Project_Tool::OPERATIONS ) as $operation ) {
			$registry->register( new Clone_Project_Tool( $operation ) );
		}
	}
}
