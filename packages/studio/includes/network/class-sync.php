<?php
/**
 * Previewed, one-way content/design copies with site-aware media IDs.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Sync operations for authorized network administrators.
 */
final class Sync {
	const PAGE_MAP  = 'tfv_nm_page_sync_map_v1';
	const MEDIA_MAP = 'tfv_nm_media_sync_map_v1';


	/**
	 * Map an existing source page to the target site without guessing IDs.
	 *
	 * @param int $from Source site.
	 * @param int $to Destination site.
	 * @param int $post_id Source post ID.
	 * @return int Target post ID, or zero when not available.
	 */
	public static function mapped_page( $from, $to, $post_id ) {
		$map = (array) get_site_option( self::PAGE_MAP, array() );
		$key = absint( $from ) . ':' . absint( $post_id ) . ':' . absint( $to );
		$id  = isset( $map[ $key ]['target_id'] ) ? absint( $map[ $key ]['target_id'] ) : 0;
		if ( ! $id ) {
			return 0;
		}
		$exists = Core::on_site(
			$to,
			static function () use ( $id ) {
				$post = get_post( $id );
				return $post && 'page' === $post->post_type && 'trash' !== $post->post_status;
			}
		);
		return true === $exists ? $id : 0;
	}

	/**
	 * Copy an attachment with a new ID for a different blog.
	 *
	 * @param int   $from Source blog.
	 * @param int   $to Target blog.
	 * @param int   $id Source attachment ID.
	 * @param array $created IDs created on target.
	 * @return int|\WP_Error Target ID.
	 */
	public static function clone_image( $from, $to, $id, &$created ) {
		return self::attachment( $from, $to, $id, $created );
	}

	/**
	 * Apply the existing restricted image attribute mapper to Site Editor blocks.
	 *
	 * @param array $attrs Attributes to remap.
	 * @param int   $from Source blog.
	 * @param int   $to Target blog.
	 * @param array $created IDs created.
	 * @return true|\WP_Error Result.
	 */
	public static function remap_layout_attributes( &$attrs, $from, $to, &$created ) {
		return self::copy_attributes( $attrs, $from, $to, $created );
	}

	/**
	 * Handle design for the network.
	 *
	 * @param mixed $data Parameter for design.
	 * @return mixed
	 */
	public static function design( $data ) {
		$from   = (int) $data['source_site_id'];
		$to     = (int) $data['target_site_id'];
		$source = Core::on_site(
			$from,
			static function () {
				return get_option( \TFV\Studio\Design_System::OPTION, array() );
			}
		);
		if ( hash( 'sha256', wp_json_encode( $source ) ) !== $data['fingerprint'] ) {
			return new \WP_Error( 'tfv_nm_source_changed', 'Design changed since preview. Retry the preview.', array( 'status' => 409 ) );
		}
		return Core::on_site(
			$to,
			static function () use ( $source, $to, $data ) {
				$old = get_option( \TFV\Studio\Design_System::OPTION, array() );
				if ( ! empty( $old ) && empty( $data['overwrite'] ) ) {
					return new \WP_Error( 'tfv_nm_target_customized', 'Target design exists. It is preserved unless overwrite is explicitly confirmed.', array( 'status' => 409 ) );
				}
				$backup = Operations::save_backup( 'sync-design', $to, array( \TFV\Studio\Design_System::OPTION => $old ) );
				update_option( \TFV\Studio\Design_System::OPTION, $source );
				return array(
					'target_site_id' => $to,
					'backup_id'      => $backup,
				);
			}
		);
	}

	/**
	 * Handle attachment for the network.
	 *
	 * @param mixed $source_site Parameter for attachment.
	 * @param mixed $target_site Parameter for attachment.
	 * @param mixed $source_id Parameter for attachment.
	 * @param mixed $created Parameter for attachment.
	 * @return mixed
	 */
	private static function attachment( $source_site, $target_site, $source_id, &$created ) {
		$source_id = absint( $source_id );
		$key       = $source_site . ':' . $source_id . ':' . $target_site;
		$map       = get_site_option( self::MEDIA_MAP, array() );
		if ( ! empty( $map[ $key ] ) ) {
			$existing = Core::on_site(
				$target_site,
				static function () use ( $map, $key ) {
					return 'attachment' === get_post_type( (int) $map[ $key ] );
				}
			);
			if ( $existing ) {
				return (int) $map[ $key ]; }
		}
		$source = Core::on_site(
			$source_site,
			static function () use ( $source_id ) {
				// Images, PDFs, video, audio and other library files the site allows.
				if ( 'attachment' !== get_post_type( $source_id ) ) {
					return null; }
				$path = get_attached_file( $source_id );
				if ( ! is_string( $path ) || ! is_readable( $path ) || ! is_file( $path ) || filesize( $path ) > 20 * 1024 * 1024 ) {
					return null; }
				return array(
					'path' => $path,
					'name' => basename( $path ),
					'mime' => get_post_mime_type( $source_id ),
					'alt'  => get_post_meta( $source_id, '_wp_attachment_image_alt', true ),
				);
			}
		);
		if ( ! $source ) {
			return new \WP_Error( 'tfv_nm_media_missing', 'Source file unavailable or exceeds 20 MiB. No cross-site media ID can be inferred.', array( 'status' => 409 ) ); }
		$bytes = file_get_contents( $source['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Verified local image file, not a URL.
		if ( false === $bytes ) {
			return new \WP_Error( 'tfv_nm_media_unreadable', 'Could not read the source image.', array( 'status' => 500 ) ); }
		$id = Core::on_site(
			$target_site,
			static function () use ( $source, $bytes ) {
				$upload = wp_upload_bits( $source['name'], null, $bytes );
				if ( ! empty( $upload['error'] ) ) {
					return new \WP_Error( 'tfv_nm_media_upload', $upload['error'], array( 'status' => 500 ) ); }
				$attachment_id = wp_insert_attachment(
					array(
						'post_title'     => sanitize_file_name( pathinfo( $source['name'], PATHINFO_FILENAME ) ),
						'post_status'    => 'inherit',
						'post_mime_type' => $source['mime'],
						'guid'           => $upload['url'],
					),
					$upload['file']
				);
				if ( is_wp_error( $attachment_id ) ) {
					return $attachment_id; }
				require_once ABSPATH . 'wp-admin/includes/image.php';
				// Video and audio metadata (wp_read_video_metadata) live in media.php.
				require_once ABSPATH . 'wp-admin/includes/media.php';
				wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
				if ( $source['alt'] ) {
					update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $source['alt'] ) ); }
				return (int) $attachment_id;
			}
		);
		if ( is_wp_error( $id ) ) {
			return $id; }
		$map[ $key ] = $id;
		update_site_option( self::MEDIA_MAP, $map );
		$created[] = $id;
		return $id;
	}

	/**
	 * Handle copy attributes for the network.
	 *
	 * @param mixed $attrs Parameter for copy_attributes.
	 * @param mixed $from Parameter for copy_attributes.
	 * @param mixed $to Parameter for copy_attributes.
	 * @param mixed $created Parameter for copy_attributes.
	 * @return mixed
	 */
	private static function copy_attributes( &$attrs, $from, $to, &$created ) {
		foreach ( $attrs as $key => &$value ) {
			if ( is_array( $value ) ) {
				if ( preg_match( '/^(imageIds|mediaIds)$/i', (string) $key ) ) {
					foreach ( $value as &$id ) {
						if ( is_numeric( $id ) && (int) $id > 0 ) {
							$new = self::attachment( $from, $to, $id, $created );
							if ( is_wp_error( $new ) ) {
								return $new; }
							$id = $new;
						}
					}
						unset( $id );
				} else {
					$check = self::copy_attributes( $value, $from, $to, $created );
					if ( is_wp_error( $check ) ) {
						return $check; }
				}
			} elseif ( is_numeric( $value ) && (int) $value > 0 && preg_match( '/^(imageId|image_id|mediaId|media_id|backgroundImageId|thumbnailId)$/i', (string) $key ) ) {
				$new = self::attachment( $from, $to, $value, $created );
				if ( is_wp_error( $new ) ) {
					return $new; }
				$value = $new;
			}
		}
		unset( $value );
		return true;
	}

	/**
	 * Handle remap blocks for the network.
	 *
	 * @param mixed $blocks Parameter for remap_blocks.
	 * @param mixed $from Parameter for remap_blocks.
	 * @param mixed $to Parameter for remap_blocks.
	 * @param mixed $created Parameter for remap_blocks.
	 * @return mixed
	 */
	private static function remap_blocks( &$blocks, $from, $to, &$created ) {
		foreach ( $blocks as &$block ) {
			if ( ! empty( $block['attrs'] ) && is_array( $block['attrs'] ) ) {
				$result = self::copy_attributes( $block['attrs'], $from, $to, $created );
				if ( is_wp_error( $result ) ) {
					return $result; }
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$result = self::remap_blocks( $block['innerBlocks'], $from, $to, $created );
				if ( is_wp_error( $result ) ) {
					return $result; }
			}
		}
		unset( $block );
		return true;
	}

	/**
	 * Handle page for the network.
	 *
	 * @param mixed $data Parameter for page.
	 * @return mixed
	 */
	public static function page( $data ) {
		$source    = (int) $data['source_site_id'];
		$target    = (int) $data['target_site_id'];
		$source_id = (int) $data['post_id'];
		$post      = Core::on_site(
			$source,
			static function () use ( $source_id ) {
				$p = get_post( $source_id );
				return $p && 'page' === $p->post_type ? array(
					'title'    => $p->post_title,
					'content'  => $p->post_content,
					'excerpt'  => $p->post_excerpt,
					'slug'     => $p->post_name,
					'featured' => get_post_thumbnail_id( $p->ID ),
				) : null;
			}
		);
		if ( ! $post || hash( 'sha256', $post['content'] . $post['title'] ) !== $data['fingerprint'] ) {
			return new \WP_Error( 'tfv_nm_stale_page', 'Source page changed after preview.', array( 'status' => 409 ) );
		}
		$key          = $source . ':' . $source_id . ':' . $target;
		$map          = get_site_option( self::PAGE_MAP, array() );
		$target_id    = isset( $map[ $key ]['target_id'] ) ? absint( $map[ $key ]['target_id'] ) : 0;
		$target_state = $target_id ? Core::on_site(
			$target,
			static function () use ( $target_id ) {
				$page = get_post( $target_id );
				if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
					return null;
				}
				return array(
					'status'      => $page->post_status,
					'fingerprint' => hash( 'sha256', $page->post_content . $page->post_title . $page->post_status . $page->post_excerpt ),
				);
			}
		) : null;
		$exists       = is_array( $target_state );
		if ( $target_id && ! $exists ) {
			return new \WP_Error( 'tfv_nm_invalid_target', 'Previously synchronized target page is missing or not a page. Do not replace it.', array( 'status' => 409 ) );
		}
		if ( $exists && 'draft' !== $target_state['status'] ) {
			return new \WP_Error( 'tfv_nm_published_preserved', 'A published or scheduled page can never be overwritten by draft synchronization.', array( 'status' => 409 ) );
		}
		if (
			$exists &&
			isset( $map[ $key ]['hash'], $map[ $key ]['target_fingerprint'] ) &&
			$map[ $key ]['hash'] === $data['fingerprint'] &&
			$map[ $key ]['target_fingerprint'] === $target_state['fingerprint']
		) {
			return array(
				'target_site_id' => $target,
				'post_id'        => $target_id,
				'unchanged'      => true,
				'idempotent'     => true,
			);
		}
		if ( $exists && empty( $data['overwrite'] ) ) {
			return new \WP_Error( 'tfv_nm_content_preserved', 'A synced target page already exists; customizations are preserved. Preview overwrite explicitly.', array( 'status' => 409 ) );
		}
		$old     = $exists ? Core::on_site(
			$target,
			static function () use ( $target_id ) {
				$p = get_post( $target_id );
				return array(
					'post_title'   => $p->post_title,
					'post_content' => $p->post_content,
					'post_excerpt' => $p->post_excerpt,
					'post_name'    => $p->post_name,
					'post_status'  => $p->post_status,
					'featured'     => get_post_thumbnail_id( $target_id ),
				);
			}
		) : array();
		$created = array();
		$blocks  = parse_blocks( $post['content'] );
		$result  = self::remap_blocks( $blocks, $source, $target, $created );
		if ( is_wp_error( $result ) ) {
			return $result; }
		$content  = serialize_blocks( $blocks );
		$featured = $post['featured'] ? self::attachment( $source, $target, $post['featured'], $created ) : 0;
		if ( is_wp_error( $featured ) ) {
			return $featured; }
		$previous_map = isset( $map[ $key ] ) ? $map[ $key ] : null;
		$backup       = Operations::save_backup(
			'sync-content',
			$target,
			array(
				'target_id'    => $target_id,
				'old'          => $old,
				'map_key'      => $key,
				'previous_map' => $previous_map,
			)
		);
		$saved        = Core::on_site(
			$target,
			static function () use ( $target_id, $post, $content, $featured ) {
				$data = array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $post['title'],
					'post_content' => $content,
					'post_excerpt' => $post['excerpt'],
				);
				if ( $target_id ) {
					$data['ID'] = $target_id;
				} else {
					// Never take an existing published URL on the target site.
					$slug = $post['slug'];
					$base = $slug;
					$n    = 2;
					while ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
						$slug = $base . '-tfv-' . $n;
						++$n;
					}
					$data['post_name'] = $slug;
				}
				$id = wp_insert_post( wp_slash( $data ), true );
				if ( ! is_wp_error( $id ) && $featured ) {
					set_post_thumbnail( $id, $featured ); }
				return $id;
			}
		);
		if ( is_wp_error( $saved ) ) {
			return $saved; }
		Operations::mark_created_post( $backup, $saved );
		$saved_hash  = Core::on_site(
			$target,
			static function () use ( $saved ) {
				$page = get_post( (int) $saved );
				return $page ? hash( 'sha256', $page->post_content . $page->post_title . $page->post_status . $page->post_excerpt ) : '';
			}
		);
		$map[ $key ] = array(
			'target_id'          => (int) $saved,
			'hash'               => $data['fingerprint'],
			'target_fingerprint' => $saved_hash,
		);
		update_site_option( self::PAGE_MAP, $map );
		return array(
			'target_site_id'    => $target,
			'post_id'           => (int) $saved,
			'backup_id'         => $backup,
			'draft'             => true,
			'media_ids_created' => $created,
		);
	}

	/**
	 * Handle restore page for the network.
	 *
	 * @param mixed $site_id Parameter for restore_page.
	 * @param mixed $state Parameter for restore_page.
	 * @return mixed
	 */
	public static function restore_page( $site_id, $state ) {
		$id     = absint( $state['target_id'] );
		$result = Core::on_site(
			$site_id,
			static function () use ( $id, $state ) {
				if ( ! $id ) {
					return true; }
				if ( empty( $state['old'] ) ) {
					return wp_delete_post( $id, true ) ? true : new \WP_Error( 'tfv_nm_rollback_failed', 'Could not remove newly created draft.' ); }
				$before = $state['old'];
				$update = wp_update_post(
					wp_slash(
						array(
							'ID'           => $id,
							'post_title'   => $before['post_title'],
							'post_content' => $before['post_content'],
							'post_excerpt' => $before['post_excerpt'],
							'post_name'    => $before['post_name'],
							'post_status'  => $before['post_status'],
						)
					),
					true
				);
				if ( ! is_wp_error( $update ) ) {
					if ( $before['featured'] ) {
						set_post_thumbnail( $id, $before['featured'] );
					} else {
								delete_post_thumbnail( $id ); }
				}
				return is_wp_error( $update ) ? $update : true;
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result; }
		$map = get_site_option( self::PAGE_MAP, array() );
		if ( isset( $state['previous_map'] ) && null !== $state['previous_map'] ) {
			$map[ $state['map_key'] ] = $state['previous_map'];
		} else {
			unset( $map[ $state['map_key'] ] );
		}
		update_site_option( self::PAGE_MAP, $map );
		return true;
	}
}
