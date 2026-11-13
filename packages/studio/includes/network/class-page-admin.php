<?php
/**
 * Page management on any blog of the network, for AI and Super Admins.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Create, edit, publish, unpublish, trash, restore pages (and edit, trash or
 * restore posts, templates and template parts) and set the front page on any
 * network site, with a reversible snapshot for every change.
 */
final class Page_Admin {
	const OPERATIONS = array( 'create', 'update', 'publish', 'unpublish', 'trash', 'restore', 'set-front' );
	const STATUSES   = array( 'draft', 'publish', 'pending', 'private' );
	const TYPES      = array( 'page', 'post', 'wp_template', 'wp_template_part' );
	const LAYOUT_OPS = array( 'update', 'trash', 'restore' );

	/**
	 * Validate a request and fingerprint the current target page.
	 *
	 * @param array $payload Request.
	 * @return array|\WP_Error
	 */
	public static function plan( $payload ) {
		// Execution re-validates the stored plan, whose fields are already nested.
		if ( isset( $payload['fields'] ) && is_array( $payload['fields'] ) ) {
			$payload = array_merge( $payload, $payload['fields'] );
		}
		$site_id   = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		$post_id   = isset( $payload['post_id'] ) ? absint( $payload['post_id'] ) : 0;
		$operation = isset( $payload['operation'] ) ? sanitize_key( $payload['operation'] ) : '';
		if ( ! $site_id || ! get_site( $site_id ) || ! in_array( $operation, self::OPERATIONS, true ) ) {
			return new \WP_Error( 'tfv_nm_page_input', 'Choose an existing site_id and an operation: ' . implode( ', ', self::OPERATIONS ) . '.', array( 'status' => 400 ) );
		}
		$fields = array();
		foreach ( array( 'title', 'slug', 'content', 'excerpt', 'status', 'parent', 'menu_order', 'template', 'meta', 'featured_image' ) as $field ) {
			if ( isset( $payload[ $field ] ) ) {
				$fields[ $field ] = $payload[ $field ];
			}
		}
		if ( isset( $fields['status'] ) && ! in_array( $fields['status'], self::STATUSES, true ) ) {
			return new \WP_Error( 'tfv_nm_page_status', 'status must be one of ' . implode( ', ', self::STATUSES ) . '.', array( 'status' => 400 ) );
		}
		if ( isset( $fields['meta'] ) ) {
			if ( ! is_array( $fields['meta'] ) ) {
				return new \WP_Error( 'tfv_nm_page_meta', 'meta must be an object.', array( 'status' => 400 ) );
			}
			foreach ( $fields['meta'] as $key => $value ) {
				if ( ! preg_match( Assistant::META_KEYS, (string) $key ) || ( null !== $value && ! is_scalar( $value ) ) ) {
					return new \WP_Error( 'tfv_nm_page_meta', 'Allowed meta: tfv_*, Yoast title/metadesc/focuskw/canonical, Rank Math title/description/focus_keyword/canonical_url; values must be text or null (delete).', array( 'status' => 400 ) );
				}
			}
		}
		if ( isset( $fields['featured_image'] ) ) {
			$fields['featured_image'] = absint( $fields['featured_image'] );
		}
		if ( 'create' === $operation ) {
			if ( empty( $fields['title'] ) ) {
				return new \WP_Error( 'tfv_nm_page_title', 'A title is required to create a page.', array( 'status' => 400 ) );
			}
			$post_id = 0;
		}
		if ( 'update' === $operation && ! $fields ) {
			return new \WP_Error( 'tfv_nm_page_fields', 'Nothing to update.', array( 'status' => 400 ) );
		}
		$current = 'create' === $operation ? 'absent' : Core::on_site(
			$site_id,
			static function () use ( $post_id ) {
				$post = get_post( $post_id );
				if ( ! $post || ! in_array( $post->post_type, self::TYPES, true ) ) {
					return new \WP_Error( 'tfv_nm_page_missing', 'Page, post, template or template part not found on that site.', array( 'status' => 404 ) );
				}
				return $post->post_type . '|' . hash( 'sha256', $post->post_status . '|' . $post->post_modified_gmt . '|' . $post->post_content );
			}
		);
		if ( is_wp_error( $current ) ) {
			return $current;
		}
		$type = 'create' === $operation ? 'page' : strstr( $current, '|', true );
		if ( in_array( $type, array( 'wp_template', 'wp_template_part' ), true ) ) {
			if ( ! in_array( $operation, self::LAYOUT_OPS, true ) ) {
				return new \WP_Error( 'tfv_nm_page_input', 'Templates and template parts support: ' . implode( ', ', self::LAYOUT_OPS ) . '.', array( 'status' => 400 ) );
			}
			if ( array_diff( array_keys( $fields ), array( 'title', 'content' ) ) ) {
				return new \WP_Error( 'tfv_nm_page_fields', 'Templates and template parts accept title and content only.', array( 'status' => 400 ) );
			}
		} elseif ( 'post' === $type && in_array( $operation, array( 'set-front' ), true ) ) {
			return new \WP_Error( 'tfv_nm_page_input', 'Only pages can be the front page.', array( 'status' => 400 ) );
		}
		return array(
			'site_id'   => $site_id,
			'post_id'   => $post_id,
			'operation' => $operation,
			'fields'    => $fields,
			'current'   => $current,
		);
	}

	/**
	 * Apply a confirmed page change.
	 *
	 * @param array $data Plan.
	 * @return array|\WP_Error
	 */
	public static function apply( $data ) {
		$site_id = (int) $data['site_id'];
		$state   = Core::on_site(
			$site_id,
			static function () use ( $data ) {
				$meta = array();
				if ( $data['post_id'] && isset( $data['fields']['meta'] ) ) {
					foreach ( array_keys( $data['fields']['meta'] ) as $key ) {
						$meta[ $key ] = metadata_exists( 'post', $data['post_id'], $key ) ? get_post_meta( $data['post_id'], $key, true ) : null;
					}
				}
				return array(
					'meta'          => $meta,
					'thumbnail'     => $data['post_id'] ? (int) get_post_thumbnail_id( $data['post_id'] ) : 0,
					'post'          => $data['post_id'] ? get_post( $data['post_id'], ARRAY_A ) : null,
					'template'      => $data['post_id'] ? get_post_meta( $data['post_id'], '_wp_page_template', true ) : '',
					'show_on_front' => get_option( 'show_on_front' ),
					'page_on_front' => (int) get_option( 'page_on_front' ),
					'created'       => 0,
				);
			}
		);
		$backup  = Operations::save_backup( 'manage-page', $site_id, $state );
		$result  = Core::on_site(
			$site_id,
			static function () use ( $data, $backup, $state ) {
				$id     = (int) $data['post_id'];
				$fields = $data['fields'];
				$post   = array();
				$map    = array(
					'title'      => 'post_title',
					'slug'       => 'post_name',
					'content'    => 'post_content',
					'excerpt'    => 'post_excerpt',
					'status'     => 'post_status',
					'parent'     => 'post_parent',
					'menu_order' => 'menu_order',
				);
				foreach ( $map as $key => $column ) {
					if ( isset( $fields[ $key ] ) ) {
						$post[ $column ] = in_array( $key, array( 'parent', 'menu_order' ), true ) ? absint( $fields[ $key ] ) : $fields[ $key ];
					}
				}
				switch ( $data['operation'] ) {
					case 'create':
						$post['post_type']   = 'page';
						$post['post_status'] = isset( $post['post_status'] ) ? $post['post_status'] : 'draft';
						$id                  = wp_insert_post( wp_slash( $post ), true );
						if ( is_wp_error( $id ) ) {
							return $id;
						}
						$state['created'] = (int) $id;
						Operations::update_backup_state( $backup, $state );
						break;
					case 'update':
						if ( ! isset( $fields['template'] ) && 'page' === get_post_type( $id ) ) {
							Core::repair_page_template( $id );
						}
						$post['ID'] = $id;
						$saved      = wp_update_post( wp_slash( $post ), true );
						if ( is_wp_error( $saved ) ) {
							return $saved;
						}
						break;
					case 'publish':
					case 'unpublish':
						if ( 'page' === get_post_type( $id ) ) {
							Core::repair_page_template( $id );
						}
						wp_update_post(
							array(
								'ID'          => $id,
								'post_status' => 'publish' === $data['operation'] ? 'publish' : 'draft',
							)
						);
						break;
					case 'trash':
						if ( 'page' === get_post_type( $id ) && (int) get_option( 'page_on_front' ) === $id ) {
							return new \WP_Error( 'tfv_nm_front_page', 'Choose another front page before trashing this one.', array( 'status' => 409 ) );
						}
						wp_trash_post( $id );
						break;
					case 'restore':
						wp_untrash_post( $id );
						break;
					case 'set-front':
						update_option( 'show_on_front', 'page' );
						update_option( 'page_on_front', $id );
						break;
				}
				if ( isset( $fields['template'] ) ) {
					if ( ! Core::page_template_valid( $fields['template'] ) ) {
						return new \WP_Error( 'tfv_nm_template_missing', 'Template "' . $fields['template'] . '" does not exist on this site.', array( 'status' => 404 ) );
					}
					update_post_meta( $id, '_wp_page_template', sanitize_text_field( $fields['template'] ) );
				}
				if ( isset( $fields['meta'] ) ) {
					foreach ( $fields['meta'] as $key => $value ) {
						if ( null === $value ) {
							delete_post_meta( $id, $key );
						} else {
							update_post_meta( $id, $key, sanitize_text_field( (string) $value ) );
						}
					}
				}
				if ( isset( $fields['featured_image'] ) ) {
					if ( $fields['featured_image'] && wp_attachment_is_image( $fields['featured_image'] ) ) {
						set_post_thumbnail( $id, $fields['featured_image'] );
					} elseif ( ! $fields['featured_image'] ) {
						delete_post_thumbnail( $id );
					} else {
						return new \WP_Error( 'tfv_nm_media_missing', 'featured_image must be an image attachment ID on that site.', array( 'status' => 404 ) );
					}
				}
				$page = get_post( $id );
				return array(
					'site_id' => (int) get_current_blog_id(),
					'post_id' => (int) $id,
					'status'  => $page ? $page->post_status : '',
					'link'    => $page ? get_permalink( $page ) : '',
				);
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$result['backup_id'] = $backup;
		return $result;
	}

	/**
	 * Undo a change from its snapshot (created pages go to the trash).
	 *
	 * @param int   $site_id Site.
	 * @param array $state Snapshot.
	 * @return true|\WP_Error
	 */
	public static function restore( $site_id, $state ) {
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				if ( ! empty( $state['created'] ) && get_post( $state['created'] ) ) {
					wp_trash_post( (int) $state['created'] );
				}
				if ( ! empty( $state['post'] ) ) {
					$before = $state['post'];
					if ( 'trash' === get_post_status( $before['ID'] ) && 'trash' !== $before['post_status'] ) {
						wp_untrash_post( $before['ID'] );
					}
					wp_update_post( wp_slash( $before ) );
					if ( 'page' === $before['post_type'] ) {
						update_post_meta( $before['ID'], '_wp_page_template', $state['template'] );
					}
					foreach ( isset( $state['meta'] ) ? $state['meta'] : array() as $key => $value ) {
						if ( null === $value ) {
							delete_post_meta( $before['ID'], $key );
						} else {
							update_post_meta( $before['ID'], $key, $value );
						}
					}
					if ( isset( $state['thumbnail'] ) ) {
						if ( $state['thumbnail'] ) {
							set_post_thumbnail( $before['ID'], $state['thumbnail'] );
						} else {
							delete_post_thumbnail( $before['ID'] );
						}
					}
				}
				update_option( 'show_on_front', $state['show_on_front'] );
				update_option( 'page_on_front', (int) $state['page_on_front'] );
				return true;
			}
		);
	}
}
