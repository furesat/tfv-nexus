<?php
/**
 * Site-scoped native WordPress synced patterns for Network Manager.
 *
 * Creates a real wp_block from one existing editable core/group block.
 * Never rewrites the source page, changes a theme template, or adds CSS.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/** Guarded, site-local reusable block creation. */
final class Pattern_Sync {
	/** Maximum serialized pattern size, to keep preview/backups bounded. */
	const MAX_CONTENT = 20000;

	/**
	 * Ensure every nested node is a registered editor block. Reject Classic,
	 * HTML, Shortcode and nested reusable references, even when deeply nested.
	 *
	 * @param array $blocks Parsed Gutenberg block tree.
	 * @return bool True only for fully editor-owned block structures.
	 */
	private static function editor_safe_blocks( $blocks ) {
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( $blocks as $block ) {
			$name = isset( $block['blockName'] ) ? $block['blockName'] : null;
			if ( ! is_string( $name ) || '' === $name ||
				in_array( $name, array( 'core/html', 'core/freeform', 'core/shortcode', 'core/block', 'core/legacy-widget' ), true ) ||
				! $registry->is_registered( $name ) ) {
				return false;
			}
			if ( ! empty( $block['innerBlocks'] ) && ! self::editor_safe_blocks( $block['innerBlocks'] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Find the one named top-level core/group in a page. No Custom HTML.
	 *
	 * @param string $content Gutenberg document.
	 * @param string $class_name Exact class token.
	 * @return string|\WP_Error Serialized group block.
	 */
	private static function group_from_page( $content, $class_name ) {
		$found = array();
		foreach ( parse_blocks( $content ) as $block ) {
			if ( 'core/group' !== $block['blockName'] ) {
				continue;
			}
			$classes = preg_split( '/\s+/', trim( (string) ( isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '' ) ) );
			if ( ! in_array( $class_name, $classes, true ) ) {
				continue;
			}
			$found[] = serialize_block( $block );
		}
		if ( 1 !== count( $found ) ) {
			return new \WP_Error( 'tfv_nm_pattern_group', 'The source page must contain exactly one matching top-level core/group.', array( 'status' => 409 ) );
		}
		$serialized = $found[0];
		if ( strlen( $serialized ) < 80 || strlen( $serialized ) > self::MAX_CONTENT ||
			! self::editor_safe_blocks( parse_blocks( $serialized ) ) ||
			preg_match( '/<\s*(script|iframe)\b|\son[a-z]+\s*=|javascript\s*:/i', $serialized ) ) {
			return new \WP_Error( 'tfv_nm_pattern_markup', 'The group must be bounded, made of native editable Gutenberg blocks and contain no unsafe markup.', array( 'status' => 400 ) );
		}
		return $serialized;
	}

	/**
	 * Read-only pattern inventory from one authorized Multisite blog.
	 *
	 * @param int $site_id WordPress blog ID.
	 * @return array|\WP_Error Pattern metadata.
	 */
	public static function inventory( $site_id ) {
		if ( ! Core::permitted( 'manage_network' ) ) {
			return Core::guard( 'manage_network' );
		}
		return Core::on_site(
			$site_id,
			static function () {
				$records = array();
				foreach ( get_posts(
					array(
						'post_type'      => 'wp_block',
						'post_status'    => array( 'publish', 'draft', 'private' ),
						'posts_per_page' => 60,
						'orderby'        => 'ID',
						'order'          => 'DESC',
					)
				) as $post ) {
					$records[] = array(
						'id'             => (int) $post->ID,
						'title'          => $post->post_title,
						'slug'           => $post->post_name,
						'status'         => $post->post_status,
						'content_sha256' => hash( 'sha256', $post->post_content ),
					);
				}
				return array(
					'site_id'  => (int) get_current_blog_id(),
					'patterns' => $records,
				);
			}
		);
	}

	/**
	 * Plan a standalone native synced pattern from an existing page group.
	 *
	 * @param array $payload Site, source_post_id, title, slug, group_class.
	 * @return array|\WP_Error Stable preview data.
	 */
	public static function plan( $payload ) {
		$site_id   = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		$source_id = isset( $payload['source_post_id'] ) ? absint( $payload['source_post_id'] ) : 0;
		$title     = isset( $payload['title'] ) && is_string( $payload['title'] ) ? trim( sanitize_text_field( $payload['title'] ) ) : '';
		$slug      = isset( $payload['slug'] ) && is_string( $payload['slug'] ) ? sanitize_title( $payload['slug'] ) : '';
		$class     = isset( $payload['group_class'] ) && is_string( $payload['group_class'] ) ? sanitize_html_class( $payload['group_class'] ) : '';
		if ( ! $site_id || ! get_site( $site_id ) || ! $source_id ||
			'' === $title || strlen( $title ) > 120 || '' === $slug || strlen( $slug ) > 100 ||
			'' === $class || strlen( $class ) > 80 ) {
			return new \WP_Error( 'tfv_nm_pattern_input', 'Choose an existing site and page, a short pattern title and slug, and one class token.', array( 'status' => 400 ) );
		}
		return Core::on_site(
			$site_id,
			static function () use ( $site_id, $source_id, $title, $slug, $class ) {
				$page = get_post( $source_id );
				if ( ! $page || 'page' !== $page->post_type || ! in_array( $page->post_status, array( 'draft', 'publish', 'private' ), true ) ) {
					return new \WP_Error( 'tfv_nm_pattern_source', 'The source must be a page in the selected blog.', array( 'status' => 404 ) );
				}
				if ( get_posts(
					array(
						'post_type'      => 'wp_block',
						'post_status'    => array( 'publish', 'draft', 'private', 'trash' ),
						'name'           => $slug,
						'posts_per_page' => 1,
					)
				) ) {
					return new \WP_Error( 'tfv_nm_pattern_exists', 'A synced pattern with this slug already exists on the target blog.', array( 'status' => 409 ) );
				}
				$serialized = self::group_from_page( $page->post_content, $class );
				if ( is_wp_error( $serialized ) ) {
					return $serialized;
				}
				return array(
					'site_id'        => $site_id,
					'source_post_id' => $source_id,
					'title'          => $title,
					'slug'           => $slug,
					'group_class'    => $class,
					'source_sha256'  => hash( 'sha256', $page->post_content ),
					'content_sha256' => hash( 'sha256', $serialized ),
				);
			}
		);
	}

	/**
	 * Create the WP-native wp_block only after the guarded preview step.
	 * Does not insert the pattern into a published page.
	 *
	 * @param array $data Exact saved plan.
	 * @return array|\WP_Error Created pattern ID and rollback backup.
	 */
	public static function apply( $data ) {
		return Core::on_site(
			$data['site_id'],
			static function () use ( $data ) {
				$page = get_post( $data['source_post_id'] );
				if ( ! $page || ! in_array( $page->post_status, array( 'draft', 'publish', 'private' ), true ) ||
					hash( 'sha256', $page->post_content ) !== $data['source_sha256'] ) {
					return new \WP_Error( 'tfv_nm_pattern_stale', 'The source page changed since the preview.', array( 'status' => 409 ) );
				}
				$content = self::group_from_page( $page->post_content, $data['group_class'] );
				if ( is_wp_error( $content ) ) {
					return $content;
				}
				if ( hash( 'sha256', $content ) !== $data['content_sha256'] ) {
					return new \WP_Error( 'tfv_nm_pattern_stale', 'The selected footer block changed since the preview.', array( 'status' => 409 ) );
				}
				if ( get_posts(
					array(
						'post_type'      => 'wp_block',
						'post_status'    => array( 'publish', 'draft', 'private', 'trash' ),
						'name'           => $data['slug'],
						'posts_per_page' => 1,
					)
				) ) {
					return new \WP_Error( 'tfv_nm_pattern_exists', 'The pattern slug is already in use.', array( 'status' => 409 ) );
				}
				$id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => 'wp_block',
							'post_status'  => 'publish',
							'post_title'   => $data['title'],
							'post_name'    => $data['slug'],
							'post_content' => $content,
						)
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$created = $id ? get_post( (int) $id ) : null;
				if ( ! $created || 'wp_block' !== $created->post_type || 'publish' !== $created->post_status ) {
					return new \WP_Error( 'tfv_nm_pattern_create_failed', 'WordPress did not create a published native synced pattern.', array( 'status' => 409 ) );
				}
				// Content-transforming plugins or a concurrent slug allocation can
				// silently change a newly inserted pattern. Refuse a misleading
				// success and trash only this freshly created unused wp_block.
				if ( $created->post_content !== $content || $created->post_title !== $data['title'] ||
					$created->post_name !== $data['slug'] ) {
					$cleaned = wp_trash_post( (int) $id );
					return new \WP_Error(
						'tfv_nm_pattern_insert_changed',
						'WordPress modified the new pattern during insertion. Creation was rejected; inspect the pattern and cleanup status before retrying.',
						array(
							'status'         => 409,
							'site_id'        => (int) $data['site_id'],
							'pattern_id'     => (int) $id,
							'moved_to_trash' => (bool) $cleaned,
						)
					);
				}
				// Record the exact customer-editable version. Rollback must never
				// delete content that has been edited after this creation.
				$snapshot = array(
					'created'        => (int) $id,
					'content_sha256' => hash( 'sha256', $created->post_content ),
					'title'          => $created->post_title,
					'slug'           => $created->post_name,
					'status'         => $created->post_status,
				);
				$backup   = Operations::save_backup( 'create-synced-pattern', $data['site_id'], $snapshot );
				return array(
					'site_id'     => $data['site_id'],
					'pattern_id'  => (int) $id,
					'pattern_ref' => '<!-- wp:block {"ref":' . (int) $id . '} /-->',
					'backup_id'   => $backup,
				);
			}
		);
	}

	/**
	 * Restore a creation by trashing only its own wp_block post.
	 *
	 * @param int   $site_id Blog where pattern was created.
	 * @param array $state Backup state.
	 * @return bool|\WP_Error Rollback result.
	 */
	public static function restore( $site_id, $state ) {
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				$id   = isset( $state['created'] ) ? absint( $state['created'] ) : 0;
				$post = $id ? get_post( $id ) : null;
				if ( ! $post || 'wp_block' !== $post->post_type ) {
					return new \WP_Error( 'tfv_nm_pattern_missing', 'Only the created synced pattern can be rolled back.', array( 'status' => 409 ) );
				}
				// Refuse to destroy a pattern that the editor changed after the backup.
				// In particular, do not accept older backups without a complete
				// snapshot: those cannot prove the post is still untouched.
				if ( empty( $state['content_sha256'] ) || ! isset( $state['title'], $state['slug'], $state['status'] ) ||
					hash( 'sha256', $post->post_content ) !== $state['content_sha256'] ||
					$post->post_title !== $state['title'] ||
					$post->post_name !== $state['slug'] ||
					$post->post_status !== $state['status'] ) {
					return new \WP_Error( 'tfv_nm_pattern_edited', 'The pattern has changed since creation. Restore manually after reviewing customer edits.', array( 'status' => 409 ) );
				}
				// Do not break pages or patterns already referencing this block.
				global $wpdb;
				$compact = '%' . $wpdb->esc_like( '"ref":' . $id ) . '%';
				$spaced  = '%' . $wpdb->esc_like( '"ref": ' . $id ) . '%';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Live reference check before rollback; a cached answer could trash a pattern in use.
				$linked = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE ID <> %d AND post_type IN ('page', 'post', 'wp_template', 'wp_template_part', 'wp_block') AND post_status NOT IN ('trash', 'auto-draft') AND (post_content LIKE %s OR post_content LIKE %s) LIMIT 1",
						$id,
						$compact,
						$spaced
					)
				);
				if ( $linked ) {
					return new \WP_Error(
						'tfv_nm_pattern_in_use',
						'Pattern is already referenced in another page or pattern. Remove the references before rollback.',
						array(
							'status'         => 409,
							'linked_post_id' => (int) $linked,
						)
					);
				}
				$trashed = wp_trash_post( $id );
				if ( ! $trashed || is_wp_error( $trashed ) ) {
					return new \WP_Error( 'tfv_nm_pattern_rollback_failed', 'WordPress could not move the untouched synced pattern to Trash.', array( 'status' => 409 ) );
				}
				return true;
			}
		);
	}
}
