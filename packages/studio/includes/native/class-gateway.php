<?php
/**
 * Every native tool call enters exactly one authorised site context.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Gateway module. */
final class Gateway {
	/**
	 * Module state.
	 *
	 * @var mixed
	 */
	private static $sites = array();

	/**
	 * Require an explicit target site in the MCP tool schema.
	 *
	 * @param array $definition Operation definition.
	 * @return mixed
	 */
	public static function definition( array $definition ) {
		$schema                          = isset( $definition['inputSchema'] ) ? $definition['inputSchema'] : array( 'type' => 'object' );
		$schema['properties']            = (array) ( isset( $schema['properties'] ) ? $schema['properties'] : array() );
		$schema['properties']['site_id'] = array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => 'Explicit authorised WordPress site ID. Object IDs are local to this site.',
		);
		$schema['required']              = array_values( array_unique( array_merge( isset( $schema['required'] ) ? $schema['required'] : array(), array( 'site_id' ) ) ) );
		$definition['inputSchema']       = $schema;
		return $definition;
	}

	/**
	 * Execute a tool in an authorised site context and always restore it.
	 *
	 * @param mixed    $id Operation id.
	 * @param mixed    $params Operation params.
	 * @param mixed    $tool Operation tool.
	 * @param callable $execute Operation execute.
	 * @return mixed
	 */
	public static function run( $id, $params, $tool, callable $execute ) {
		$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
		$name = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';
		$site = isset( $args['site_id'] ) ? $args['site_id'] : ( self::$sites ? end( self::$sites ) : null );
		if ( ! is_int( $site ) || $site < 1 || ( self::$sites && end( self::$sites ) !== $site ) ) {
			return self::refused( $id, 'Explicit positive integer site_id required. Nested calls cannot change site.' );
		}
		// site_id is the gateway selector, but some registered Abilities also
		// require it as their own input. Preserve it only when the tool's
		// original input schema explicitly declares that property.
		$tool_schema     = method_exists( $tool, 'get_input_schema' ) ? (array) $tool->get_input_schema() : array();
		$tool_properties = isset( $tool_schema['properties'] ) ? (array) $tool_schema['properties'] : array();
		if ( ! array_key_exists( 'site_id', $tool_properties ) ) {
			unset( $args['site_id'] );
		}
		$guard = Policy::authorize( $site, $name, $args, $tool );
		if ( is_wp_error( $guard ) ) {
			Policy::audit( $site, $name, $args, $guard->get_error_code() );
			return self::refused( $id, $guard->get_error_message() );
		}
		// Audit must be durable before any action. Do not run if storage fails.
		if ( false === Policy::audit( $site, $name, $args, 'started' ) ) {
			return self::refused( $id, 'Audit unavailable; operation not run.' );
		}
		$origin        = get_current_blog_id();
		$stack         = isset( $GLOBALS['_wp_switched_stack'] ) ? $GLOBALS['_wp_switched_stack'] : array();
		$was_switched  = ! empty( $GLOBALS['switched'] );
		$depth         = count( $stack );
		self::$sites[] = $site;
		switch_to_blog( $site );
		try {
			\TFV_Native_MCP\Activator::maybe_upgrade_core_tables();
			\TFV_Native_MCP\History\Change_Log_Schema::maybe_upgrade();
			\TFV_Native_MCP\Approvals\Approval_Schema::maybe_upgrade();
			\TFV_Native_MCP\Tasks\Task_Schema::maybe_upgrade();
			$params['arguments'] = $args;
			$result              = $execute( $params );
			Policy::audit( $site, $name, $args, isset( $result['error'] ) || ! empty( $result['result']['isError'] ) ? 'failed' : 'completed' );
			return $result;
		} catch ( \Throwable $error ) {
			Policy::audit( $site, $name, $args, 'exception' );
			return self::refused( $id, 'Tool failed; site context restored. Inspect the private server error log.' );
		} finally {
			// Restore every nested switch left by a third-party handler, including exceptions.
// phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops.Found -- The stack depth intentionally changes on every restoration.
			while ( isset( $GLOBALS['_wp_switched_stack'] ) && count( $GLOBALS['_wp_switched_stack'] ) > $depth ) {
				restore_current_blog();
			}
			if ( get_current_blog_id() !== $origin ) {
				switch_to_blog( $origin );
			}
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restore WordPress-owned context, not a plugin global.
			$GLOBALS['_wp_switched_stack'] = $stack;
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restore the original WordPress switch flag.
			$GLOBALS['switched'] = $was_switched;
			array_pop( self::$sites );
		}
	}

	/**
	 * Return a protocol refusal without disclosing sensitive details.
	 *
	 * @param mixed $id Operation id.
	 * @param mixed $message Operation message.
	 * @return mixed
	 */
	private static function refused( $id, $message ) {
		return \TFV_Native_MCP\MCP\JSON_RPC::error_response( $id, -32003, $message );
	}
}
