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
		'native-mcp'        => array(),
		'mcp-bridge'        => array( 'easy-mcp-ai' ),
		'skills-bridge'     => array( 'easy-mcp-ai' ),
		'editability-guard' => array(),
		'block-tree'        => array(),
		'design-knowledge'  => array( 'design-knowledge-data' ),
		'guarded-files'     => array(),
		'atelier'           => array(),
		'project-deployment' => array( 'zip-extension', 'wp-abilities' ),
	);

	/**
	 * Modules that stay off until the owner switches them on.
	 */
	const DEFAULT_OFF = array( 'guarded-files', 'project-deployment' );

	/**
	 * All modules.
	 *
	 * @return array id => { label, description }
	 */
	public static function all() {
		return array(
			'native-mcp'        => array(
				'label'       => 'Native MCP Engine',
				'description' => 'Pinned independent network MCP runtime; enabled separately in Network AI Control Center.',
			),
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
			'design-knowledge'  => array(
				'label'       => __( 'Design knowledge', 'tfv-dynamic-studio' ),
				'description' => __( 'Optional research, font and palette resources and contrast calculation for agents.', 'tfv-dynamic-studio' ),
			),
			'atelier'           => array(
				'label'       => __( 'Nexus Atelier', 'tfv-dynamic-studio' ),
				'description' => __( 'Creative exploration protocol and advisory design fingerprint comparison.', 'tfv-dynamic-studio' ),
			),
			'project-deployment' => array(
				'label' => __( 'Project Deployment (experimental)', 'tfv-dynamic-studio' ),
				'description' => __( 'Opt-in private project ZIP staging and structural validation. Does not deploy site content yet.', 'tfv-dynamic-studio' ),
			),
			'guarded-files'     => array(
				'label'       => __( 'Guarded Files (opt-in)', 'tfv-dynamic-studio' ),
				'description' => __( 'Read allowlisted code in bounded chunks; preview, approve and roll back protected edits. Off by default. File writes require wp-config.php opt-in, and production additionally requires TFV_GUARDED_FILES_ALLOW_PRODUCTION. See Tools → TFV Nexus.', 'tfv-dynamic-studio' ),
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
			case 'zip-extension':
				return class_exists( '\\ZipArchive' );
			case 'wp-abilities':
				return function_exists( 'wp_register_ability' );
			case 'design-knowledge-data':
				return class_exists( Design_Knowledge::class ) && Design_Knowledge::available();
			case 'easy-mcp-ai':
				return defined( 'EASY_MCP_AI_VERSION' ) || \TFV\Studio\Native\Engine::enabled();
		}
		return false;
	}

	/**
	 * Owner switches (on by default, except DEFAULT_OFF).
	 *
	 * @return array id => bool
	 */
	public static function switches() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$out    = array();
		foreach ( array_keys( self::NEEDS ) as $id ) {
			$out[ $id ] = isset( $stored[ $id ] ) ? ! empty( $stored[ $id ] ) : ! in_array( $id, self::DEFAULT_OFF, true );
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
