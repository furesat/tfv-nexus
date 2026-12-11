<?php
/**
 * Experimental, read-only MCP JSON transport for WordPress-authenticated clients.
 * No shared state, tokens, OAuth issuer, arbitrary tool dispatch or site switching.
 */
namespace TFV\Nexus\FreeEdition;

defined( 'ABSPATH' ) || exit;

const MCP_VERSION = '2025-11-25';
const MCP_ROUTE = '/tfv-nexus-free/v1/mcp';

/** Only expose the experimental endpoint after explicit operator opt-in. */
function mcp_register() {
	if ( ! defined( 'TFV_NEXUS_FREE_EXPERIMENTAL_MCP' ) || true !== TFV_NEXUS_FREE_EXPERIMENTAL_MCP ) {
		return;
	}
	register_rest_route(
		'tfv-nexus-free/v1', '/mcp',
		array(
			'methods' => array( 'POST', 'GET', 'DELETE' ),
			'permission_callback' => __NAMESPACE__ . '\\mcp_permission',
			'callback' => __NAMESPACE__ . '\\mcp_http',
		)
	);
	add_filter( 'rest_pre_serve_request', __NAMESPACE__ . '\\mcp_empty_response', 10, 4 );
}

// WordPress itself validates and revokes application passwords. Record only the actor ID.
function mcp_authenticated( $user ) {
	$GLOBALS['tfv_nexus_free_app_actor'] = (int) $user->ID;
}
add_action( 'application_password_did_authenticate', __NAMESPACE__ . '\\mcp_authenticated', 10, 1 );
add_action( 'rest_api_init', __NAMESPACE__ . '\\mcp_register' );

function mcp_permission( $request ) {
	// This alpha permits server-to-server clients only, not browser origins.
	if ( '' !== (string) $request->get_header( 'origin' ) || ! is_ssl() ) {
		return new \WP_Error( 'tfv_mcp_transport', 'HTTPS without a browser Origin is required.', array( 'status' => 403 ) );
	}
	if ( ! get_current_user_id() || (int) ( $GLOBALS['tfv_nexus_free_app_actor'] ?? 0 ) !== get_current_user_id() ) {
		return new \WP_Error( 'tfv_mcp_auth', 'WordPress Application Password authentication required.', array( 'status' => 401 ) );
	}
	return can_inventory();
}

function mcp_empty_response( $served, $result, $request, $server ) {
	if ( MCP_ROUTE === $request->get_route() && 202 === $result->get_status() ) {
		return true;
	}
	return $served;
}

function mcp_tools() {
	$readonly = array( 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false );
	return array(
		array(
			'name' => 'nexus_list_pages',
			'description' => 'List pages the current WordPress user can edit, on the current site only.',
			'inputSchema' => array( 'type' => 'object', 'properties' => array( 'page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 10000, 'default' => 1 ) ), 'additionalProperties' => false ),
			'annotations' => $readonly,
		),
		array(
			'name' => 'nexus_audit_editability',
			'description' => 'Inspect stored block structure of an authorized page. Does not certify visual or customer editability.',
			'inputSchema' => array( 'type' => 'object', 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ), 'required' => array( 'id' ), 'additionalProperties' => false ),
			'annotations' => $readonly,
		),
	);
}

function mcp_error( $id, $code, $message ) {
	return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $message ) );
}

function mcp_result( $id, $value ) {
	return array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $value );
}

/** Pure message boundary: null denotes an accepted notification, no execution. */
function mcp_dispatch( $message ) {
	if ( ! is_object( $message ) || '2.0' !== ( $message->jsonrpc ?? null ) || ! is_string( $message->method ?? null ) ) {
		return mcp_error( null, -32600, 'Invalid Request' );
	}
	$id = $message->id ?? null;
	$has_id = property_exists( $message, 'id' );
	if ( $has_id && ! is_int( $id ) && ! is_string( $id ) ) {
		return mcp_error( null, -32600, 'Invalid request ID' );
	}
	if ( ! $has_id ) {
		// Notifications must never invoke tools.
		return null;
	}
	if ( ! can_inventory() ) {
		return mcp_error( $id, -32001, 'Access denied' );
	}
	$params = $message->params ?? new \stdClass();
	if ( ! is_object( $params ) ) {
		return mcp_error( $id, -32602, 'Invalid params' );
	}
	switch ( $message->method ) {
		case 'initialize':
			if ( ! is_string( $params->protocolVersion ?? null ) || ! is_object( $params->capabilities ?? null ) || ! is_object( $params->clientInfo ?? null ) ) {
				return mcp_error( $id, -32602, 'Invalid initialize params' );
			}
			return mcp_result( $id, array(
				'protocolVersion' => MCP_VERSION,
				'capabilities' => array( 'tools' => array( 'listChanged' => false ) ),
				'serverInfo' => array( 'name' => 'tfv-nexus-free', 'version' => '0.1.0-alpha.2' ),
			) );
		case 'ping':
			return mcp_result( $id, new \stdClass() );
		case 'tools/list':
			if ( isset( $params->cursor ) ) {
				return mcp_error( $id, -32602, 'Unsupported cursor' );
			}
			return mcp_result( $id, array( 'tools' => mcp_tools() ) );
		case 'tools/call':
			$args = $params->arguments ?? new \stdClass();
			if ( ! is_object( $args ) || ! is_string( $params->name ?? null ) ) {
				return mcp_error( $id, -32602, 'Invalid tool parameters' );
			}
			$values = (array) $args;
			if ( 'nexus_list_pages' === $params->name ) {
				$page = $values['page'] ?? 1;
				if ( array_diff( array_keys( $values ), array( 'page' ) ) || ! is_int( $page ) || $page < 1 || $page > 10000 ) {
					return mcp_error( $id, -32602, 'Invalid page' );
				}
				$data = inventory( array( 'page' => $page ) );
			} elseif ( 'nexus_audit_editability' === $params->name ) {
				$page_id = $values['id'] ?? null;
				if ( array_diff( array_keys( $values ), array( 'id' ) ) || ! is_int( $page_id ) || $page_id < 1 ) {
					return mcp_error( $id, -32602, 'Invalid page ID' );
				}
				if ( ! can_report( array( 'id' => $page_id ) ) ) {
					return mcp_error( $id, -32001, 'Page unavailable' );
				}
				$data = report( array( 'id' => $page_id ) );
			} else {
				return mcp_error( $id, -32602, 'Unknown tool' );
			}
			if ( is_wp_error( $data ) ) {
				return mcp_error( $id, -32001, 'Page unavailable' );
			}
			$payload = $data->get_data();
			return mcp_result( $id, array( 'content' => array( array( 'type' => 'text', 'text' => wp_json_encode( $payload ) ) ), 'structuredContent' => $payload, 'isError' => false ) );
		default:
			return mcp_error( $id, -32601, 'Method not found' );
	}
}

function mcp_http( $request ) {
	if ( 'POST' !== $request->get_method() ) {
		$response = new \WP_REST_Response( null, 405 );
		$response->header( 'Allow', 'POST' );
		return $response;
	}
	$body = $request->get_body();
	if ( strlen( $body ) > 65536 ) {
		return new \WP_REST_Response( mcp_error( null, -32600, 'Request too large' ), 413 );
	}
	$message = json_decode( $body, false, 32 );
	if ( JSON_ERROR_NONE !== json_last_error() ) {
		return new \WP_REST_Response( mcp_error( null, -32700, 'Parse error' ), 400 );
	}
	$version = (string) $request->get_header( 'mcp-protocol-version' );
	if ( 'initialize' !== ( $message->method ?? null ) && MCP_VERSION !== $version ) {
		return new \WP_REST_Response( mcp_error( null, -32600, 'Unsupported or missing MCP protocol version' ), 400 );
	}
	$result = mcp_dispatch( $message );
	$response = new \WP_REST_Response( $result, null === $result ? 202 : 200 );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}
