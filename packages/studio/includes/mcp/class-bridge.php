<?php
/**
 * Bridge to Easy MCP AI: the one MCP connection of the platform.
 *
 * Easy MCP AI turns WordPress abilities into MCP tools, but only the ones
 * ticked under Easy MCP AI → Tools → Abilities. The bridge manages that list
 * for the TFV abilities by profile, so the owner picks one level instead of
 * ticking dozens of boxes, and it removes only what it added itself.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Easy MCP AI detection and ability exposure profiles.
 */
final class Bridge {

	const ENABLED_OPTION = 'easy_mcp_ai_enabled_abilities';
	const MANAGED_OPTION = 'tfv_studio_managed_abilities';
	const PROFILE_OPTION = 'tfv_studio_ability_profile';
	const MIN_VERSION    = '2.4.0';
	const NETWORK_OPTION = 'tfv_studio_network_permissions';

	/**
	 * Ability namespaces the bridge manages. Guarded Files is left out on
	 * purpose: file changes are enabled by hand, one tool at a time.
	 */
	const NAMESPACES = array( 'tfv-studio/', 'tfv-network/' );

	const PROFILES = array( 'off', 'read', 'build', 'full' );

	/** Apply one network policy at read time; no per-site options are overwritten. */
	public static function init() {
		if ( ! is_multisite() ) {
			return;
		}
		add_filter( 'option_' . self::ENABLED_OPTION, array( __CLASS__, 'network_enabled' ) );
		add_filter( 'default_option_' . self::ENABLED_OPTION, array( __CLASS__, 'network_enabled' ) );
		add_filter( 'option_' . \TFV\Studio\Modules::OPTION, array( __CLASS__, 'network_modules' ) );
		add_filter( 'default_option_' . \TFV\Studio\Modules::OPTION, array( __CLASS__, 'network_modules' ) );
	}

	/**
	 * Read the network owner policy.
	 *
	 * @return array Valid central policy, or an empty array for local settings.
	 */
	public static function network_settings() {
		$settings = is_multisite() ? get_site_option( self::NETWORK_OPTION, array() ) : array();
		return is_array( $settings ) && isset( $settings['profile'] ) && in_array( $settings['profile'], self::PROFILES, true ) ? $settings : array();
	}

	/**
	 * Filter TFV exposure while preserving other plugins.
	 *
	 * @param mixed $value Stored option.
	 * @return mixed
	 */
	public static function network_enabled( $value ) {
		$settings = self::network_settings();
		if ( ! $settings ) {
			return $value;
		}
		$desired = ! empty( $settings['modules']['mcp-bridge'] ) ? self::desired( $settings['profile'] ) : array();
		return self::merge_policy( (array) $value, $desired );
	}

	/**
	 * Apply the policy to a stored list without reordering it: Easy MCP AI
	 * saves the list and reads it back to confirm the save, so an unchanged
	 * list must come back exactly as it was stored. TFV abilities outside the
	 * policy are dropped, missing ones are appended; other plugins' entries
	 * stay where they are.
	 *
	 * @param array    $stored  Stored ability names.
	 * @param string[] $desired TFV abilities the policy opens.
	 * @return string[]
	 */
	public static function merge_policy( array $stored, array $desired ) {
		$out  = array();
		$seen = array();
		foreach ( $stored as $name ) {
			if ( ! is_string( $name ) || isset( $seen[ $name ] ) ) {
				continue;
			}
			if ( self::is_managed_name( $name ) && ! in_array( $name, $desired, true ) ) {
				continue;
			}
			$out[]         = $name;
			$seen[ $name ] = true;
		}
		foreach ( $desired as $name ) {
			if ( ! isset( $seen[ $name ] ) ) {
				$out[]         = $name;
				$seen[ $name ] = true;
			}
		}
		return $out;
	}

	/**
	 * Resolve module switches without rewriting local options.
	 *
	 * @param mixed $value Stored switches.
	 * @return mixed
	 */
	public static function network_modules( $value ) {
		$settings = self::network_settings();
		return $settings && isset( $settings['modules'] ) ? $settings['modules'] : $value;
	}

	/**
	 * Only an authenticated network owner can save the central policy.
	 *
	 * @param string $profile Exposure profile or local.
	 * @param array  $modules Enabled module IDs.
	 * @param bool   $writes Allow confirmed network AI writes.
	 * @return array|\WP_Error
	 */
	public static function save_network_settings( $profile, array $modules, $writes ) {
		$guard = \TFV\Studio\Network\Core::guard( 'manage_network_options' );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		if ( 'local' !== $profile && ! in_array( $profile, self::PROFILES, true ) ) {
			return new \WP_Error( 'tfv_studio_unknown_profile', 'Unknown network profile.' );
		}
		if ( 'local' === $profile ) {
			delete_site_option( self::NETWORK_OPTION );
		} else {
			$switches = array();
			foreach ( array_keys( \TFV\Studio\Modules::NEEDS ) as $id ) {
				$switches[ $id ] = in_array( $id, $modules, true );
			}
			update_site_option(
				self::NETWORK_OPTION,
				array(
					'profile' => $profile,
					'modules' => $switches,
				)
			);
		}
		\TFV\Studio\Network\Operations::set_writes_enabled( $writes );
		\TFV\Studio\Network\Core::audit(
			'network-permissions',
			'ok',
			array(
				'profile' => $profile,
				'writes'  => (int) $writes,
			)
		);
		return array(
			'profile'        => $profile,
			'network_writes' => (bool) $writes,
		);
	}

	/**
	 * Is Easy MCP AI active?
	 *
	 * @return bool
	 */
	public static function available() {
		return defined( 'EASY_MCP_AI_VERSION' ) || \TFV\Studio\Native\Engine::enabled();
	}

	/**
	 * State of the MCP layer.
	 *
	 * @return array
	 */
	public static function status() {
		$version = defined( 'EASY_MCP_AI_VERSION' ) ? (string) EASY_MCP_AI_VERSION : ( \TFV\Studio\Native\Engine::enabled() ? \TFV\Studio\Native\Engine::VERSION : null );
		$enabled = self::enabled();
		$ours    = array_values( array_filter( $enabled, array( __CLASS__, 'is_managed_name' ) ) );
		return array(
			'easy_mcp_ai'       => defined( 'EASY_MCP_AI_VERSION' ) ? (string) EASY_MCP_AI_VERSION : null,
			'native_mcp'        => \TFV\Studio\Native\Engine::enabled() ? \TFV\Studio\Native\Engine::VERSION : null,
			'engine_available'  => self::available(),
			'compatible'        => null !== $version && version_compare( $version, self::MIN_VERSION, '>=' ),
			'abilities_api'     => function_exists( 'wp_get_abilities' ),
			'profile'           => self::profile(),
			'profile_source'    => self::network_settings() ? 'network' : 'site',
			'tfv_abilities'     => count( self::catalogue() ),
			'tfv_enabled'       => count( $ours ),
			'tfv_enabled_names' => $ours,
		);
	}

	/**
	 * Current profile.
	 *
	 * @return string
	 */
	public static function profile() {
		$network = self::network_settings();
		$profile = $network ? $network['profile'] : (string) get_option( self::PROFILE_OPTION, 'off' );
		return in_array( $profile, self::PROFILES, true ) ? $profile : 'off';
	}

	/**
	 * Abilities ticked in Easy MCP AI.
	 *
	 * @return string[]
	 */
	public static function enabled() {
		return array_values( array_filter( array_map( 'strval', array_filter( (array) get_option( self::ENABLED_OPTION, array() ), 'is_scalar' ) ) ) );
	}

	/**
	 * Does the name belong to a managed namespace?
	 *
	 * @param string $name Ability name.
	 * @return bool
	 */
	public static function is_managed_name( $name ) {
		foreach ( self::NAMESPACES as $prefix ) {
			if ( 0 === strpos( (string) $name, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Registered TFV abilities with their annotations.
	 *
	 * @return array name => { readonly: bool, destructive: bool }
	 */
	public static function catalogue() {
		$out = array();
		if ( ! function_exists( 'wp_get_abilities' ) ) {
			return $out;
		}
		foreach ( wp_get_abilities() as $key => $ability ) {
			$name = is_object( $ability ) && method_exists( $ability, 'get_name' ) ? (string) $ability->get_name() : (string) $key;
			if ( ! self::is_managed_name( $name ) ) {
				continue;
			}
			$meta         = is_object( $ability ) && method_exists( $ability, 'get_meta' ) ? (array) $ability->get_meta() : array();
			$annotations  = isset( $meta['annotations'] ) && is_array( $meta['annotations'] ) ? $meta['annotations'] : array();
			$out[ $name ] = array(
				'readonly'    => ! empty( $annotations['readonly'] ),
				// Unknown counts as destructive, so it only opens with "full".
				'destructive' => ! array_key_exists( 'destructive', $annotations ) || ! empty( $annotations['destructive'] ),
			);
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Abilities a profile opens.
	 *
	 * - read:  everything read-only.
	 * - build: read + non-destructive changes on this site. Network
	 *          (cross-site) changes stay closed.
	 * - full:  every TFV ability; destructive ones still pass Easy MCP AI approvals.
	 *
	 * @param string     $profile   Profile.
	 * @param array|null $catalogue Catalogue (for tests).
	 * @return string[]
	 */
	public static function desired( $profile, $catalogue = null ) {
		$catalogue = null === $catalogue ? self::catalogue() : $catalogue;
		$out       = array();
		foreach ( $catalogue as $name => $flags ) {
			if ( 'full' === $profile
				|| ( 'read' === $profile && $flags['readonly'] )
				|| ( 'build' === $profile && ( $flags['readonly'] || ( ! $flags['destructive'] && 0 !== strpos( $name, 'tfv-network/' ) ) ) )
			) {
				$out[] = (string) $name;
			}
		}
		return $out;
	}

	/**
	 * Apply a profile to Easy MCP AI's list. Abilities the owner ticked by
	 * hand, and abilities of other plugins, are never removed.
	 *
	 * @param string $profile Profile.
	 * @return array|\WP_Error Status after the change.
	 */
	public static function apply_profile( $profile ) {
		if ( self::network_settings() ) {
			return new \WP_Error( 'tfv_studio_network_managed', 'TFV permissions are managed in Network Admin → TFV Network Manager → AI & MCP Permissions.' );
		}
		if ( ! in_array( $profile, self::PROFILES, true ) ) {
			return new \WP_Error( 'tfv_studio_unknown_profile', __( 'Unknown profile.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		if ( ! self::available() ) {
			return new \WP_Error( 'tfv_studio_no_mcp', __( 'Easy MCP AI is not active on this site.', 'tfv-dynamic-studio' ), array( 'status' => 409 ) );
		}
		$current = self::enabled();
		$managed = array_map( 'strval', (array) get_option( self::MANAGED_OPTION, array() ) );
		$kept    = array_values( array_diff( $current, $managed ) );
		$desired = self::desired( $profile );
		$added   = array_values( array_diff( $desired, $kept ) );
		update_option( self::ENABLED_OPTION, array_values( array_unique( array_merge( $kept, $added ) ) ) );
		update_option( self::MANAGED_OPTION, $added, false );
		update_option( self::PROFILE_OPTION, $profile, false );
		return self::status();
	}
}
