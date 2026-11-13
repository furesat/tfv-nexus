<?php
/**
 * Explicit, reversible publication of reviewed network page drafts.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Publishes exactly one existing page draft, never bulk-publishes or migrates URLs.
 */
final class Publication {

	/**
	 * Fingerprint all fields that affect a page's contents, identity or status.
	 *
	 * @param \WP_Post $post Page post.
	 * @return string
	 */
	private static function fingerprint( $post ) {
		return hash(
			'sha256',
			wp_json_encode(
				array(
					$post->post_title,
					$post->post_content,
					$post->post_excerpt,
					$post->post_name,
					(int) $post->post_parent,
					$post->post_status,
					$post->post_modified_gmt,
				)
			)
		);
	}

	/**
	 * Discover draft pages on one blog for the AI and Network Admin review flow.
	 *
	 * @param int $site_id Target blog ID.
	 * @param int $page Pagination page.
	 * @param int $per_page Number of rows.
	 * @return array|\WP_Error
	 */
	public static function list_drafts( $site_id, $page = 1, $per_page = 25 ) {
		return self::list_pages( $site_id, 'draft', $page, $per_page );
	}

	/**
	 * Read-only page inventory of any network site (all statuses except trash by default).
	 *
	 * @param int    $site_id  Blog ID.
	 * @param string $status   publish, draft, pending, private, future, trash or any.
	 * @param int    $page     Page number.
	 * @param int    $per_page Items per page (max 100).
	 * @return array|\WP_Error
	 */
	public static function list_pages( $site_id, $status = 'any', $page = 1, $per_page = 25 ) {
		$status = in_array( $status, array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'any' ), true ) ? $status : 'any';
		$guard  = Core::guard( 'manage_network' );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$site_id  = absint( $site_id );
		$page     = max( 1, absint( $page ) );
		$per_page = min( 100, max( 1, absint( $per_page ) ) );
		return Core::on_site(
			$site_id,
			static function () use ( $site_id, $status, $page, $per_page ) {
				if ( ! current_user_can( 'edit_pages' ) ) {
					return new \WP_Error( 'tfv_nm_draft_forbidden', 'Cannot list pages on this site.', array( 'status' => 403 ) );
				}
				$front = (int) get_option( 'page_on_front' );
				$query = new \WP_Query(
					array(
						'post_type'      => 'page',
						'post_status'    => $status,
						'posts_per_page' => $per_page,
						'paged'          => $page,
						'orderby'        => 'modified',
						'order'          => 'DESC',
						'no_found_rows'  => false,
					)
				);
				$pages = array();
				foreach ( $query->posts as $post ) {
					$pages[] = array(
						'id'       => (int) $post->ID,
						'title'    => $post->post_title,
						'slug'     => $post->post_name,
						'parent'   => (int) $post->post_parent,
						'status'   => $post->post_status,
						'is_front' => $front === (int) $post->ID,
						'link'     => 'publish' === $post->post_status ? get_permalink( $post ) : '',
						'modified' => $post->post_modified_gmt,
						'edit_url' => get_edit_post_link( $post->ID, 'raw' ),
					);
				}
				return array(
					'site_id'     => $site_id,
					'status'      => $status,
					'pages'       => $pages,
					'page'        => $page,
					'per_page'    => $per_page,
					'total'       => (int) $query->found_posts,
					'total_pages' => (int) $query->max_num_pages,
				);
			}
		);
	}

	/**
	 * Inspect a draft on its own site without changing it.
	 *
	 * @param int $site_id Target blog ID.
	 * @param int $post_id Target page ID.
	 * @return array|\WP_Error
	 */
	public static function inspect( $site_id, $post_id ) {
		$guard = Core::guard( 'manage_network_options' );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$site_id = absint( $site_id );
		$post_id = absint( $post_id );
		if ( ! $site_id || ! $post_id ) {
			return new \WP_Error( 'tfv_nm_publish_invalid_id', 'An existing target site and page ID are required.', array( 'status' => 400 ) );
		}

		return Core::on_site(
			$site_id,
			static function () use ( $site_id, $post_id ) {
				if ( ! current_user_can( 'publish_pages' ) || ! current_user_can( 'edit_post', $post_id ) ) {
					return new \WP_Error( 'tfv_nm_publish_forbidden', 'Publishing this page on this site requires publish_pages and edit_post.', array( 'status' => 403 ) );
				}
				$post = get_post( $post_id );
				if ( ! $post || 'page' !== $post->post_type ) {
					return new \WP_Error( 'tfv_nm_publish_not_page', 'Target must be an existing WordPress page.', array( 'status' => 404 ) );
				}
				if ( 'draft' !== $post->post_status ) {
					return new \WP_Error( 'tfv_nm_publish_not_draft', 'Only an unpublished draft page can be published. Existing published pages are never overwritten.', array( 'status' => 409 ) );
				}
				if ( get_main_site_id() === $site_id && ( (int) get_option( 'page_on_front' ) === $post_id || ( ! $post->post_parent && isset( Core::LOCALES[ $post->post_name ] ) ) ) ) {
					return new \WP_Error( 'tfv_nm_publish_reserved', 'Do not publish the main homepage or reserved language root via Network Manager.', array( 'status' => 409 ) );
				}
				if ( '' === trim( wp_strip_all_tags( $post->post_title ) ) || '' === $post->post_name ) {
					return new \WP_Error( 'tfv_nm_publish_incomplete', 'The draft needs a title and a URL slug before publication.', array( 'status' => 409 ) );
				}
				if ( $post->post_parent ) {
					$parent = get_post( (int) $post->post_parent );
					if ( ! $parent || 'page' !== $parent->post_type || 'publish' !== $parent->post_status ) {
						return new \WP_Error( 'tfv_nm_publish_parent', 'Publish the parent page first, or remove this draft from the unpublished parent.', array( 'status' => 409 ) );
					}
				}
				$unique_slug = wp_unique_post_slug( $post->post_name, $post_id, 'publish', 'page', (int) $post->post_parent );
				if ( $post->post_name !== $unique_slug ) {
					return new \WP_Error( 'tfv_nm_publish_slug_collision', 'The proposed live page slug conflicts with an existing URL. Rename the draft before publishing.', array( 'status' => 409 ) );
				}
				return array(
					'site_id'     => $site_id,
					'post_id'     => $post_id,
					'title'       => $post->post_title,
					'slug'        => $post->post_name,
					'fingerprint' => self::fingerprint( $post ),
				);
			}
		);
	}

	/**
	 * Publish a reviewed draft after the Network Manager's confirmed preview.
	 *
	 * @param array $data Sanitized preview data.
	 * @return array|\WP_Error
	 */
	public static function publish( $data ) {
		$site_id = absint( $data['site_id'] );
		$post_id = absint( $data['post_id'] );
		$draft   = self::inspect( $site_id, $post_id );
		if ( is_wp_error( $draft ) ) {
			return $draft;
		}
		if ( ! hash_equals( $data['fingerprint'], $draft['fingerprint'] ) ) {
			return new \WP_Error( 'tfv_nm_publish_stale', 'Draft changed after preview. Review the new version and request another preview.', array( 'status' => 409 ) );
		}

		return Core::on_site(
			$site_id,
			static function () use ( $site_id, $post_id, $draft ) {
				$backup_id = Operations::save_backup(
					'publish-page',
					$site_id,
					array(
						'post_id'        => $post_id,
						'draft_hash'     => $draft['fingerprint'],
						'published_hash' => '',
					)
				);
				$dropped   = Core::repair_page_template( $post_id );
				$result    = wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'publish',
					),
					true
				);
				if ( is_wp_error( $result ) || ! $result ) {
					return is_wp_error( $result ) ? $result : new \WP_Error( 'tfv_nm_publish_failed', 'WordPress could not publish this draft.', array( 'status' => 500 ) );
				}
				$published = get_post( $post_id );
				if ( ! $published || 'publish' !== $published->post_status ) {
					return new \WP_Error( 'tfv_nm_publish_failed', 'WordPress did not confirm a published page status.', array( 'status' => 500 ) );
				}
				Operations::mark_published_hash( $backup_id, self::fingerprint( $published ) );
				return array(
					'site_id'   => $site_id,
					'post_id'   => $post_id,
					'status'    => 'publish',
					'url'       => get_permalink( $post_id ),
					'backup_id' => $backup_id,
					'warnings'  => $dropped ? array( 'Page template "' . $dropped . '" does not exist on this site; the default template is used. Copy it with sync-layout kind template to restore the design.' ) : array(),
				);
			}
		);
	}

	/**
	 * Restore the previous draft state only if nobody edited the live page.
	 *
	 * @param int   $site_id Destination site.
	 * @param array $state   Saved publication snapshot.
	 * @return true|\WP_Error
	 */
	public static function restore( $site_id, $state ) {
		if ( empty( $state['post_id'] ) || empty( $state['published_hash'] ) ) {
			return new \WP_Error( 'tfv_nm_publish_backup_invalid', 'Publication backup is incomplete.', array( 'status' => 409 ) );
		}
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				$post_id = absint( $state['post_id'] );
				if ( ! current_user_can( 'publish_pages' ) || ! current_user_can( 'edit_post', $post_id ) ) {
					return new \WP_Error( 'tfv_nm_publish_forbidden', 'Publishing or reverting this page requires site publishing permissions.', array( 'status' => 403 ) );
				}
				$post = get_post( $post_id );
				if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status || ! hash_equals( $state['published_hash'], self::fingerprint( $post ) ) ) {
					return new \WP_Error( 'tfv_nm_publish_rollback_conflict', 'The published page has changed. Automatic rollback was blocked to preserve newer edits.', array( 'status' => 409 ) );
				}
				$result = wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'draft',
					),
					true
				);
				return is_wp_error( $result ) ? $result : ( $result ? true : new \WP_Error( 'tfv_nm_publish_rollback_failed', 'Unable to return the page to draft.', array( 'status' => 500 ) ) );
			}
		);
	}
}
