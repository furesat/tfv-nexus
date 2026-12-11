<?php
/**
 * Plugin Name: TFV Nexus Free
 * Description: Read-only page inventory, structural editability diagnostics and a native Gutenberg starter pattern.
 * Version: 0.1.0-alpha.2
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: TFV
 * License: GPL-2.0-or-later
 * Text Domain: tfv-nexus-free
 */

namespace TFV\Nexus\FreeEdition;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only diagnostics. Never call switch_to_blog() or accept a target site ID.
 * WordPress REST authentication and object capabilities apply on the current site.
 */
function register_routes() {
	register_rest_route(
		'tfv-nexus-free/v1',
		'/pages',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'permission_callback' => __NAMESPACE__ . '\\can_inventory',
			'callback'            => __NAMESPACE__ . '\\inventory',
			'args'                => array(
				'page' => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 10000,
					'default' => 1,
				),
			),
		)
	);
	register_rest_route(
		'tfv-nexus-free/v1',
		'/pages/(?P<id>[1-9][0-9]*)/editability',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'permission_callback' => __NAMESPACE__ . '\\can_report',
			'callback'            => __NAMESPACE__ . '\\report',
		)
	);
}

function can_inventory() {
	return current_user_can( 'edit_pages' );
}

function can_report( $request ) {
	$id   = (int) $request['id'];
	$post = get_post( $id );
	return $post && 'page' === $post->post_type && current_user_can( 'edit_post', $id );
}

function inventory( $request ) {
	$query = new \WP_Query(
		array(
			'post_type'              => 'page',
			'post_status'            => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			'posts_per_page'         => 25,
			'paged'                  => max( 1, (int) $request['page'] ),
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$pages = array();
	foreach ( $query->posts as $id ) {
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$post = get_post( $id );
		if ( ! $post || 'page' !== $post->post_type ) {
			continue;
		}
		$pages[] = array(
			'id'     => (int) $id,
			'title'  => $post->post_title,
			'status' => $post->post_status,
		);
	}
	return rest_ensure_response( array( 'site_id' => get_current_blog_id(), 'pages' => $pages ) );
}

/** Pure structural diagnostic; no numerical score or visual guarantee. */
function summarize_blocks( array $blocks, array &$counts ) {
	foreach ( $blocks as $block ) {
		$name = $block['blockName'] ?? null;
		if ( null === $name ) {
			if ( '' !== trim( $block['innerHTML'] ?? '' ) ) {
				++$counts['unstructured'];
			}
		} else {
			++$counts['blocks'];
			if ( in_array( $name, array( 'core/html', 'core/freeform', 'core/shortcode' ), true ) ) {
				++$counts['manual_review'];
			}
			if ( in_array( $name, array( 'core/block', 'core/template-part', 'core/pattern' ), true ) ) {
				++$counts['references_not_expanded'];
			}
		}
		summarize_blocks( $block['innerBlocks'] ?? array(), $counts );
	}
}

function report( $request ) {
	// Defense in depth: the same capability is checked before any content is read.
	if ( ! can_report( $request ) ) {
		return new \WP_Error( 'tfv_forbidden', __( 'Page unavailable.', 'tfv-nexus-free' ), array( 'status' => 403 ) );
	}
	$post   = get_post( (int) $request['id'] );
	$counts = array( 'blocks' => 0, 'unstructured' => 0, 'manual_review' => 0, 'references_not_expanded' => 0 );
	summarize_blocks( parse_blocks( $post->post_content ), $counts );
	return rest_ensure_response(
		array(
			'site_id' => get_current_blog_id(),
			'page_id' => (int) $post->ID,
			'counts'  => $counts,
			'scope'   => 'stored-block-structure-only',
		)
	);
}

function register_pattern() {
	register_block_pattern(
		'tfv-nexus-free/starter',
		array(
			'title'       => __( 'Nexus starter introduction', 'tfv-nexus-free' ),
			'description' => __( 'An editable heading and introduction using core blocks only.', 'tfv-nexus-free' ),
			'content'     => '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Your next idea', 'tfv-nexus-free' ) . '</h2><!-- /wp:heading -->' .
				'<!-- wp:paragraph --><p>' . esc_html__( 'Introduce your business, project or service here.', 'tfv-nexus-free' ) . '</p><!-- /wp:paragraph -->',
		)
	);
}

add_action( 'rest_api_init', __NAMESPACE__ . '\\register_routes' );
add_action( 'init', __NAMESPACE__ . '\\register_pattern' );

require_once __DIR__ . '/mcp.php';
