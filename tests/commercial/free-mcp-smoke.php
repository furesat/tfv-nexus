<?php
// Isolated transport tests: no real WordPress or OAuth claim.
namespace {
	define( 'ABSPATH', __DIR__ );
	$GLOBALS['actor'] = 7;
	$GLOBALS['editor'] = true;
	$GLOBALS['ssl'] = true;
	$GLOBALS['queries'] = 0;
	function add_action( ...$args ) {}
	function add_filter( ...$args ) {}
	function get_current_user_id() { return $GLOBALS['actor']; }
	function is_ssl() { return $GLOBALS['ssl']; }
	function current_user_can( $cap, ...$args ) { return 'edit_pages' === $cap ? $GLOBALS['editor'] : 1 === ( $args[0] ?? 0 ); }
	function get_current_blog_id() { return 12; }
	function get_post( $id ) {
		return in_array( $id, array( 1, 2 ), true ) ? (object) array( 'ID' => $id, 'post_type' => 'page', 'post_title' => 'Fixture', 'post_status' => 'draft', 'post_content' => 'fixture' ) : null;
	}
	function parse_blocks( $content ) { return array( array( 'blockName' => 'core/paragraph' ) ); }
	function wp_json_encode( $data ) { return json_encode( $data ); }
	function is_wp_error( $data ) { return $data instanceof WP_Error; }
	function rest_ensure_response( $data ) { return new WP_REST_Response( $data ); }
	class WP_Error {
		public $code;
		public function __construct( $code, ...$args ) { $this->code = $code; }
	}
	class WP_REST_Response {
		public $headers = array();
		private $data;
		private $status;
		public function __construct( $data, $status = 200 ) { $this->data = $data; $this->status = $status; }
		public function get_data() { return $this->data; }
		public function get_status() { return $this->status; }
		public function header( $name, $value ) { $this->headers[$name] = $value; }
	}
	class WP_Query {
		public $posts = array( 1, 2 );
		public function __construct( $args ) { ++$GLOBALS['queries']; }
	}
	class Request {
		public $headers = array( 'mcp-protocol-version' => '2025-11-25' );
		public $method = 'POST';
		public $body = '';
		public function get_header( $key ) { return $this->headers[$key] ?? ''; }
		public function get_method() { return $this->method; }
		public function get_body() { return $this->body; }
		public function get_route() { return '/tfv-nexus-free/v1/mcp'; }
	}
	function check( $condition, $message ) {
		if ( ! $condition ) { fwrite( STDERR, $message . PHP_EOL ); exit( 1 ); }
	}
}
namespace TFV\Nexus\FreeEdition {
	require __DIR__ . '/../../packages/nexus-free/tfv-nexus-free.php';
	$request = new \Request();
	\check( 'tfv_mcp_auth' === mcp_permission( $request )->code, 'Cookie or unknown auth must be denied' );
	mcp_authenticated( (object) array( 'ID' => 7 ) );
	\check( true === mcp_permission( $request ), 'Authenticated actor denied' );
	$GLOBALS['actor'] = 8;
	\check( 'tfv_mcp_auth' === mcp_permission( $request )->code, 'Actor mismatch must be denied' );
	$GLOBALS['actor'] = 7;
	$request->headers['origin'] = 'https://other.invalid';
	\check( 'tfv_mcp_transport' === mcp_permission( $request )->code, 'Origin denied' );
	unset( $request->headers['origin'] );
	$GLOBALS['ssl'] = false;
	\check( 'tfv_mcp_transport' === mcp_permission( $request )->code, 'HTTP denied' );
	$GLOBALS['ssl'] = true;
	$GLOBALS['editor'] = false;
	\check( false === mcp_permission( $request ), 'Insufficient capability denied' );
	$GLOBALS['editor'] = true;
	$dispatch = static function ( $json ) { return mcp_dispatch( json_decode( $json ) ); };
	$result = $dispatch( '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"fixture","version":"1"}}}' );
	\check( MCP_VERSION === $result['result']['protocolVersion'], 'Handshake version' );
	$result = $dispatch( '{"jsonrpc":"2.0","id":2,"method":"tools/list"}' );
	\check( array( 'nexus_list_pages', 'nexus_audit_editability' ) === array_column( $result['result']['tools'], 'name' ), 'Exact allowlist' );
	$result = $dispatch( '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"nexus_list_pages","arguments":{"page":1}}}' );
	\check( array( 1 ) === array_column( $result['result']['structuredContent']['pages'], 'id' ), 'Object capability filtering' );
	\check( 12 === $result['result']['structuredContent']['site_id'], 'Site boundary' );
	$result = $dispatch( '{"jsonrpc":"2.0","id":4,"method":"tools/call","params":{"name":"nexus_audit_editability","arguments":{"id":1}}}' );
	\check( 1 === $result['result']['structuredContent']['counts']['blocks'], 'Report result' );
	foreach ( array(
		'{"jsonrpc":"2.0","id":5,"method":"tools/call","params":{"name":"nexus_audit_editability","arguments":{"id":2}}}',
		'{"jsonrpc":"2.0","id":5,"method":"tools/call","params":{"name":"nexus_list_pages","arguments":{"site_id":99}}}',
		'{"jsonrpc":"2.0","id":5,"method":"tools/call","params":{"name":"nexus_list_pages","arguments":{"page":"1"}}}',
		'{"jsonrpc":"2.0","id":5,"method":"tools/call","params":{"name":"wp_delete_post","arguments":{"id":1}}}',
		'[{"jsonrpc":"2.0","id":5,"method":"tools/list"}]',
	) as $invalid ) {
		\check( isset( $dispatch( $invalid )['error'] ), 'Invalid or forbidden operation accepted' );
	}
	$before = $GLOBALS['queries'];
	\check( null === $dispatch( '{"jsonrpc":"2.0","method":"tools/call","params":{"name":"nexus_list_pages"}}' ), 'Notification must return no result' );
	\check( $before === $GLOBALS['queries'], 'Notification executed tool' );
	$request->body = '{"jsonrpc":"2.0","method":"notifications/initialized"}';
	$response = mcp_http( $request );
	\check( 202 === $response->get_status() && mcp_empty_response( false, $response, $request, null ), 'Empty notification response' );
	$request->body = '{bad';
	\check( 400 === mcp_http( $request )->get_status(), 'Malformed JSON denied' );
	$request->body = str_repeat( 'x', 65537 );
	\check( 413 === mcp_http( $request )->get_status(), 'Body bound' );
	$request->method = 'GET';
	\check( 405 === mcp_http( $request )->get_status(), 'GET must not open SSE' );
	echo "Free MCP smoke: PASS\n";
}
