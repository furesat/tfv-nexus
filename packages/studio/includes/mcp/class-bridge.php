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

	/**
	 * Ability namespaces the bridge manages. Guarded Files is left out on
	 * purpose: file changes are enabled by hand, one tool at a time.
	 */
	const NAMESPACES = array( 'tfv-studio/', 'tfv-network/' );

	const PROFILES = array( 'off', 'read', 'build', 'full' );

	/**
	 * Is Easy MCP AI active?
	 *
	 * @return bool
	 */
	public static function available() {
		return defined( 'EASY_MCP_AI_VERSION' );
	}

	/**
	 * State of the MCP layer.
	 *
	 * @return array
	 */
	public static function status() {
		$version = self::available() ? (string) EASY_MCP_AI_VERSION : null;
		$enabled = self::enabled();
		$ours    = array_values( array_filter( $enabled, array( __CLASS__, 'is_managed_name' ) ) );
		return array(
			'easy_mcp_ai'       => $version,
			'compatible'        => null !== $version && version_compare( $version, self::MIN_VERSION, '>=' ),
			'abilities_api'     => function_exists( 'wp_get_abilities' ),
			'profile'           => self::profile(),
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
		$profile = (string) get_option( self::PROFILE_OPTION, 'off' );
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
