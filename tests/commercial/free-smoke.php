<?php
// Isolated unit smoke test; not a WordPress integration test.
namespace {
	define( 'ABSPATH', __DIR__ );
	$GLOBALS['actions'] = array();
	function add_action( $hook, $callback ) { $GLOBALS['actions'][$hook] = $callback; }
	function current_user_can( $cap, ...$args ) {
		return 'edit_pages' === $cap ? $GLOBALS['editor'] : in_array( $args[0] ?? 0, $GLOBALS['allowed'], true );
	}
	function get_post( $id ) {
		return in_array( $id, array( 1, 2, 3 ), true ) ? (object) array( 'ID' => $id, 'post_type' => 3 === $id ? 'post' : 'page', 'post_title' => 'Page', 'post_status' => 'draft' ) : null;
	}
	function get_current_blog_id() { return 7; }
	function rest_ensure_response( $value ) { return $value; }
	class WP_Query {
		public $posts = array( 1, 2, 3 );
		public function __construct( $args ) {}
	}
	function check( $condition, $message ) {
		if ( ! $condition ) { fwrite( STDERR, $message . PHP_EOL ); exit( 1 ); }
	}
}
namespace TFV\Nexus\FreeEdition {
	require __DIR__ . '/../../packages/nexus-free/tfv-nexus-free.php';
	$GLOBALS['editor'] = false;
	$GLOBALS['allowed'] = array();
	\check( ! can_inventory(), 'Anonymous inventory denied' );
	\check( ! can_report( array( 'id' => 1 ) ), 'Unauthorized page denied' );
	$GLOBALS['editor'] = true;
	$GLOBALS['allowed'] = array( 1, 3 );
	\check( can_inventory(), 'Editor inventory allowed' );
	\check( can_report( array( 'id' => 1 ) ), 'Authorized page allowed' );
	\check( ! can_report( array( 'id' => 3 ) ), 'Non-page denied' );
	\check( ! can_report( array( 'id' => 99 ) ), 'Missing page denied' );
	$result = inventory( array( 'page' => 1 ) );
	\check( 7 === $result['site_id'] && array( 1 ) === array_column( $result['pages'], 'id' ), 'Per-page capability filter failed' );
	$counts = array( 'blocks' => 0, 'unstructured' => 0, 'manual_review' => 0, 'references_not_expanded' => 0 );
	summarize_blocks( array(
		array( 'blockName' => 'core/group', 'innerBlocks' => array(
			array( 'blockName' => 'core/html' ),
			array( 'blockName' => 'core/block' ),
			array( 'blockName' => null, 'innerHTML' => 'Legacy text' ),
			array( 'blockName' => null, 'innerHTML' => '  ' ),
		) ),
	), $counts );
	\check( array( 'blocks' => 3, 'unstructured' => 1, 'manual_review' => 1, 'references_not_expanded' => 1 ) === $counts, 'Nested structural counts failed' );
	echo "Free unit smoke: PASS\n";
}
