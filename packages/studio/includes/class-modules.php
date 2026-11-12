<?php
/**
 * Platform modules: each one can be switched off, and one whose dependency is
 * missing stays off and says why.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Module registry and switches.
 */
final class Modules {

	const OPTION = 'tfv_studio_modules';

	/**
	 * Module ids and the plugins they need. Kept apart from all() so nothing
	 * is translated before `init`.
	 */
	const NEEDS = array(
		'mcp-bridge'        => array( 'easy-mcp-ai' ),
		'skills-bridge'     => array( 'easy-mcp-ai' ),
		'editability-guard' => array(),
		'block-tree'        => array(),
	);

	/**
	 * All modules.
	 *
	 * @return array id => { label, description }
	 */
	public static function all() {
		return array(
			'mcp-bridge'        => array(
				'label'       => __( 'MCP bridge', 'tfv-dynamic-studio' ),
				'description' => __( 'Opens the TFV abilities in Easy MCP AI by profile (read, build, full).', 'tfv-dynamic-studio' ),
			),
			'skills-bridge'     => array(
				'label'       => __( 'Skills bridge', 'tfv-dynamic-studio' ),
				'description' => __( 'Serves the TFV skills through Easy MCP AI (server instructions and wp_get_skill).', 'tfv-dynamic-studio' ),
			),
			'editability-guard' => array(
				'label'       => __( 'Editability guard', 'tfv-dynamic-studio' ),
				'description' => __( 'Pauses MCP writes the customer could not edit by hand and records the editability score after every write.', 'tfv-dynamic-studio' ),
			),
			'block-tree'        => array(
				'label'       => __( 'Block tree editing', 'tfv-dynamic-studio' ),
				'description' => __( 'Structural block operations with dry run and revision check (from Block MCP).', 'tfv-dynamic-studio' ),
			),
		);
	}

	/**
	 * Is a dependency present?
	 *
	 * @param string $dependency Dependency id.
	 * @return bool
	 */
	public static function has( $dependency ) {
		switch ( $dependency ) {
			case 'easy-mcp-ai':
				return defined( 'EASY_MCP_AI_VERSION' );
		}
		return false;
	}

	/**
	 * Owner switches (all on by default).
	 *
	 * @return array id => bool
	 */
	public static function switches() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$out    = array();
		foreach ( array_keys( self::NEEDS ) as $id ) {
			$out[ $id ] = ! isset( $stored[ $id ] ) || ! empty( $stored[ $id ] );
		}
		return $out;
	}

	/**
	 * Save owner switches.
	 *
	 * @param array $on Module ids that stay on.
	 */
	public static function save( array $on ) {
		$out = array();
		foreach ( array_keys( self::NEEDS ) as $id ) {
			$out[ $id ] = in_array( $id, $on, true );
		}
		update_option( self::OPTION, $out );
	}

	/**
	 * Missing dependencies of a module.
	 *
	 * @param string $id Module id.
	 * @return string[]
	 */
	public static function missing( $id ) {
		if ( ! isset( self::NEEDS[ $id ] ) ) {
			return array();
		}
		return array_values(
			array_filter(
				self::NEEDS[ $id ],
				static function ( $dependency ) {
					return ! Modules::has( $dependency );
				}
			)
		);
	}

	/**
	 * Is a module switched on and able to run?
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public static function active( $id ) {
		$switches = self::switches();
		return ! empty( $switches[ $id ] ) && ! self::missing( $id );
	}
}
