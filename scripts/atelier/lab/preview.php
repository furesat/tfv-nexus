<?php
/** Disposable WordPress CLI adapter for the seven synthetic briefs. Never load from HTTP. */
use TFV\Studio\Creative_Compiler;
use TFV\Studio\Editability;
use TFV\Studio\Markup;

if ( 'cli' !== PHP_SAPI || 'disposable' !== getenv( 'TFV_LAB' ) || ! getenv( 'WP_ROOT' ) ) {
	exit( 2 );
}
$_SERVER['HTTP_HOST'] = getenv( 'WP_HOST' );
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require getenv( 'WP_ROOT' ) . '/wp-load.php';
if ( ! in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true ) ||
	! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ||
	is_multisite() || ! class_exists( Creative_Compiler::class ) ) {
	throw new RuntimeException( 'Only a disposable local Studio single-site fixture is supported.' );
}
wp_set_current_user( 1 );
if ( ! current_user_can( 'edit_pages' ) || ! current_user_can( 'upload_files' ) ) {
	exit( 3 );
}
$request = json_decode( stream_get_contents( STDIN, 262144 ), true, 32, JSON_THROW_ON_ERROR );
$asset = $request['asset'];
if ( ! preg_match( '/^[a-z-]+$/D', $asset ) ) {
	exit( 4 );
}
$file = TFV_STUDIO_DIR . 'assets/demo/' . $asset . '.jpg';
$upload = wp_upload_bits( $asset . '.jpg', null, file_get_contents( $file ) );
if ( $upload['error'] ) {
	throw new RuntimeException( $upload['error'] );
}
$attachment = wp_insert_attachment( array( 'post_title' => $asset, 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), $upload['file'], 0, true );
if ( is_wp_error( $attachment ) ) {
	throw new RuntimeException( $attachment->get_error_message() );
}
$page_id = 0;
try {
	$document = $request['document'];
	foreach ( $document['content'] as &$region ) {
		if ( 'image' === $region['document']['nodes'][0]['type'] ) {
			$region['document']['nodes'][0]['media_id'] = $attachment;
		}
	}
	unset( $region );
	$result = Creative_Compiler::compile( $document );
	if ( is_wp_error( $result ) || empty( $result['ready_for_guarded_draft_preview'] ) ) {
		throw new RuntimeException( is_wp_error( $result ) ? $result->get_error_message() : wp_json_encode( $result['blockers'] ) );
	}
	$content = $result['markup'] . Markup::group(
		Markup::heading( esc_html( $request['task'] ), 2 ) . Markup::paragraph( esc_html( $request['details'] ) ),
		array( 'anchor' => 'details', 'tag' => 'section' )
	);
	$page_id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_title' => sanitize_text_field( $request['brand'] ), 'post_status' => 'draft', 'post_content' => $content ) ), true );
	if ( is_wp_error( $page_id ) ) {
		throw new RuntimeException( $page_id->get_error_message() );
	}
	$stored = get_post_field( 'post_content', $page_id, 'raw' );
	if ( $stored !== $content || 'draft' !== get_post_status( $page_id ) ) {
		throw new RuntimeException( 'Draft failed to round-trip.' );
	}
	$audit = Editability::audit( array( 'post_id' => $page_id ) );
	$html = do_blocks( $stored );
	// Freeze the single fixture image before removing this private media object.
	$html = str_replace( wp_get_attachment_url( $attachment ), 'data:image/jpeg;base64,' . base64_encode( file_get_contents( $file ) ), $html );
	echo wp_json_encode( array(
		'html' => $html,
		'markup' => $stored,
		'css' => $result['scoped_css'],
		'audit' => $audit['score'],
		'sha' => $result['document_sha256'],
		'version' => get_bloginfo( 'version' ),
		'style' => get_stylesheet(),
	) );
} finally {
	if ( is_int( $page_id ) && $page_id ) {
		wp_delete_post( $page_id, true );
	}
	wp_delete_attachment( $attachment, true );
}
