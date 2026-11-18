<?php
/**
 * Previewed section copies into separate language blogs.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Stages an entire page hierarchy without touching the source publication.
 */
final class Section_Migration {
	const REPORTS          = 'tfv_nm_section_reports_v1';
	const SOURCE_SITE_META = '_tfv_nm_source_site';
	const SOURCE_POST_META = '_tfv_nm_source_post';

	/**
	 * Build a stable, ordered inventory from the source blog.
	 *
	 * @param int $source Blog ID.
	 * @param int $root Parent page, or zero for the site's curated root section.
	 * @return array|\WP_Error
	 */
	public static function inventory( $source, $root ) {
		return Core::on_site(
			$source,
			static function () use ( $root ) {
				$found = array();
				if ( $root ) {
					$page = get_post( $root );
					if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
						return new \WP_Error( 'tfv_nm_missing_section', 'Section root is not an existing page.', array( 'status' => 404 ) );
					}
					$roots  = array( $page );
					$prefix = get_page_uri( $root );
				} else {
					$home_id = (int) get_option( 'page_on_front', 0 );
					$home    = $home_id ? get_post( $home_id ) : null;
					if ( ! $home || 'page' !== $home->post_type ) {
						return new \WP_Error( 'tfv_nm_missing_front_page', 'Static source front page is required.', array( 'status' => 409 ) );
					}
					$allowed = array( 'reisen', 'ueber-uns', 'reiseberichte', 'faq', 'kontakt', 'impressum', 'datenschutz' );
					$roots   = array( $home );
					foreach ( get_posts(
						array(
							'post_type'   => 'page',
							'post_parent' => 0,
							'post_status' => array( 'publish', 'draft', 'private' ),
							'numberposts' => -1,
						)
					) as $page ) {
						if ( in_array( $page->post_name, $allowed, true ) && (int) $page->ID !== $home_id ) {
							$roots[] = $page;
						}
					}
					if ( 8 !== count( $roots ) ) {
						return new \WP_Error( 'tfv_nm_root_inventory', 'Expected front page and seven named root sections; refusing to guess.', array( 'status' => 409 ) );
					}
					$prefix = '';
				}
				$walk = static function ( $post, $parent_id ) use ( &$walk, &$found, $root, $prefix ) {
					$uri      = get_page_uri( $post->ID );
					$relative = $root ? ( (int) $post->ID === $root ? '' : substr( $uri, strlen( $prefix ) + 1 ) ) :
						( 0 === $parent_id ? ( (int) get_option( 'page_on_front' ) === (int) $post->ID ? '' : $uri ) : $uri );
					$found[]  = array(
						'id'       => (int) $post->ID,
						'parent'   => (int) $parent_id,
						'slug'     => $post->post_name,
						'relative' => trim( $relative, '/' ),
						'title'    => $post->post_title,
						'content'  => $post->post_content,
						'excerpt'  => $post->post_excerpt,
						'order'    => (int) $post->menu_order,
						'template' => get_page_template_slug( $post->ID ),
						'featured' => (int) get_post_thumbnail_id( $post->ID ),
						'meta'     => get_post_meta( $post->ID ),
						'modified' => $post->post_modified_gmt,
					);
					$children = get_posts(
						array(
							'post_type'   => 'page',
							'post_status' => array( 'publish', 'draft', 'private' ),
							'post_parent' => $post->ID,
							'numberposts' => -1,
							'orderby'     => 'menu_order title',
							'order'       => 'ASC',
						)
					);
					foreach ( $children as $child ) {
						$walk( $child, (int) $post->ID );
					}
				};
				foreach ( $roots as $post ) {
					$walk( $post, (int) $post->post_parent );
				}
				return $found;
			}
		);
	}

	/**
	 * Deterministic change fingerprint for stale-preview detection.
	 *
	 * @param array $pages Page snapshots.
	 * @return string
	 */
	public static function fingerprint( $pages ) {
		return hash( 'sha256', wp_json_encode( $pages ) );
	}

	/**
	 * Validate an explicit section copy request.
	 *
	 * @param array $input Raw preview payload.
	 * @return array|\WP_Error
	 */
	public static function plan( $input ) {
		$source = isset( $input['source_site_id'] ) ? absint( $input['source_site_id'] ) : 0;
		$target = isset( $input['target_site_id'] ) ? absint( $input['target_site_id'] ) : 0;
		$root   = isset( $input['source_root_page_id'] ) ? absint( $input['source_root_page_id'] ) : 0;
		$mode   = isset( $input['mode'] ) ? sanitize_key( $input['mode'] ) : 'draft';
		$policy = isset( $input['overwrite_policy'] ) ? sanitize_key( $input['overwrite_policy'] ) : 'skip';
		if ( ! get_site( $source ) || ! get_site( $target ) || $source === $target ||
			! in_array( $mode, array( 'draft', 'publish' ), true ) ||
			! in_array( $policy, array( 'skip', 'replace' ), true ) ) {
			return new \WP_Error( 'tfv_nm_section_input', 'Distinct existing source and target sites, mode and overwrite_policy required.', array( 'status' => 400 ) );
		}
		if ( ! $root && (int) get_main_site_id() !== $source ) {
			return new \WP_Error( 'tfv_nm_root_source', 'Root-section mode is only supported on the network main site.', array( 'status' => 409 ) );
		}
		$pages = self::inventory( $source, $root );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}
		if ( ! $pages || count( $pages ) > 200 ) {
			return new \WP_Error( 'tfv_nm_section_size', 'Section empty or exceeds the 200-page safety limit.', array( 'status' => 409 ) );
		}
		return array(
			'source_site_id'      => $source,
			'source_root_page_id' => $root,
			'target_site_id'      => $target,
			'mode'                => $mode,
			'overwrite_policy'    => $policy,
			'fingerprint'         => self::fingerprint( $pages ),
			'page_count'          => count( $pages ),
		);
	}

	/**
	 * Rewrite known source URLs and JSON block attributes without touching external links.
	 *
	 * @param string $text Serialized source string.
	 * @param array  $mapping Old => new URLs.
	 * @param int    $source Origin blog.
	 * @param int    $target Target blog.
	 * @param array  $media Media IDs created.
	 * @param array  $missing Unmapped media.
	 * @return string
	 */
	private static function rewrite( $text, $mapping, $source, $target, &$media, &$missing ) {
		$source_home    = trailingslashit( get_home_url( $source, '/' ) );
		$target_home    = trailingslashit( get_home_url( $target, '/' ) );
		$source_uploads = Core::on_site(
			$source,
			static function () {
				return wp_get_upload_dir();
			}
		);
		$asset_prefix   = isset( $source_uploads['baseurl'] ) ? trailingslashit( $source_uploads['baseurl'] ) : '';
		if ( $asset_prefix && false !== strpos( $text, $asset_prefix ) ) {
			preg_match_all( '~' . preg_quote( $asset_prefix, '~' ) . '[^\\s"\'<>),]+~', $text, $matches );
			foreach ( array_unique( $matches[0] ) as $src ) {
				$src       = html_entity_decode( $src, ENT_QUOTES, 'UTF-8' );
				$source_id = Core::on_site(
					$source,
					static function () use ( $src ) {
						return attachment_url_to_postid( $src );
					}
				);
				if ( ! $source_id ) {
					$missing[] = $src;
					continue;
				}
				$new_id = Sync::clone_image( $source, $target, $source_id, $media );
				if ( is_wp_error( $new_id ) ) {
					$missing[] = $src;
					continue;
				}
				$new_url = Core::on_site(
					$target,
					static function () use ( $new_id ) {
						return wp_get_attachment_url( $new_id );
					}
				);
				$text    = str_replace( $src, $new_url, $text );
			}
		}
		uksort(
			$mapping,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		foreach ( $mapping as $old => $new ) {
			if ( $old === $source_home ) {
				// Never rewrite the root URL as a substring of uploads or unrelated paths.
				$text = str_replace( array( 'href="' . $old . '"', 'href=\'' . $old . '\'' ), array( 'href="' . $new . '"', 'href=\'' . $new . '\'' ), $text );
				continue;
			}
			$text     = str_replace( array( $old, str_replace( '/', '\\/', $old ) ), array( $new, str_replace( '/', '\\/', $new ) ), $text );
			$old_path = wp_parse_url( $old, PHP_URL_PATH );
			$new_path = wp_parse_url( $new, PHP_URL_PATH );
			if ( $old_path && $new_path && '/' !== $old_path ) {
				$text = str_replace( array( $old_path, str_replace( '/', '\\/', $old_path ) ), array( $new_path, str_replace( '/', '\\/', $new_path ) ), $text );
			}
		}
		return $text;
	}

	/**
	 * Recursively rewrite URL-bearing registered/TFV post metadata.
	 *
	 * @param mixed $value Value to copy.
	 * @param array $urls Known source-to-target mappings.
	 * @param int   $source Source blog.
	 * @param int   $target Target blog.
	 * @param array $media Fresh media IDs.
	 * @param array $missing Unresolved assets.
	 * @return mixed
	 */
	private static function meta_value( $value, $urls, $source, $target, &$media, &$missing ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $entry ) {
				$value[ $key ] = self::meta_value( $entry, $urls, $source, $target, $media, $missing );
			}
			return $value;
		}
		if ( is_string( $value ) ) {
			return self::rewrite( $value, $urls, $source, $target, $media, $missing );
		}
		return $value;
	}

	/**
	 * Remap ID-bearing blocks recursively without treating post IDs as images.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int   $source Source site.
	 * @param int   $target Target site.
	 * @param array $created Created media.
	 * @param array $missing Missing media.
	 * @return void
	 */
	private static function block_images( &$blocks, $source, $target, &$created, &$missing ) {
		foreach ( $blocks as &$block ) {
			$attrs = isset( $block['attrs'] ) ? $block['attrs'] : array();
			if ( is_array( $attrs ) ) {
				$result = Sync::remap_layout_attributes( $attrs, $source, $target, $created );
				if ( is_wp_error( $result ) ) {
					$missing[] = $result->get_error_message();
				} else {
					if ( in_array( $block['blockName'], array( 'core/image', 'core/cover', 'core/media-text' ), true ) && ! empty( $attrs['id'] ) ) {
						$new_id = Sync::clone_image( $source, $target, (int) $attrs['id'], $created );
						if ( is_wp_error( $new_id ) ) {
							$missing[] = $new_id->get_error_message();
						} else {
							$attrs['id'] = $new_id;
						}
					}
					$block['attrs'] = $attrs;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				self::block_images( $block['innerBlocks'], $source, $target, $created, $missing );
			}
		}
		unset( $block );
	}

	/**
	 * Stage or update the section in hierarchy order.
	 *
	 * @param array $data Confirmed preview data.
	 * @return array|\WP_Error
	 */
	public static function migrate( $data ) {
		$source = $data['source_site_id'];
		$target = $data['target_site_id'];
		$pages  = self::inventory( $source, $data['source_root_page_id'] );
		if ( is_wp_error( $pages ) ) {
			return $pages;
		}
		if ( ! hash_equals( $data['fingerprint'], self::fingerprint( $pages ) ) ) {
			return new \WP_Error( 'tfv_nm_stale_section', 'Source pages changed since preview.', array( 'status' => 409 ) );
		}
		$root_id       = $data['source_root_page_id'];
		$source_base   = trailingslashit( get_home_url( $source, '/' ) );
		$target_base   = trailingslashit( get_home_url( $target, '/' ) );
		$source_prefix = $root_id ? Core::on_site(
			$source,
			static function () use ( $root_id ) {
				return trailingslashit( get_page_uri( $root_id ) );
			}
		) : '';
		$url_map       = array();
		foreach ( $pages as $page ) {
			$old_url             = $source_base . $source_prefix . ( $page['relative'] ? trailingslashit( $page['relative'] ) : '' );
			$new_url             = $target_base . ( $page['relative'] ? trailingslashit( $page['relative'] ) : '' );
			$url_map[ $old_url ] = $new_url;
		}
		$existing_map      = (array) get_site_option( Sync::PAGE_MAP, array() );
		$report_before     = (array) get_site_option( self::REPORTS, array() );
		$options           = Core::on_site(
			$target,
			static function () {
				return array(
					'show_on_front' => get_option( 'show_on_front' ),
					'page_on_front' => get_option( 'page_on_front' ),
				);
			}
		);
		$state             = array(
			'created'            => array(),
			'modified'           => array(),
			'trashed'            => array(),
			'options'            => $options,
			'previous_map'       => $existing_map,
			'previous_media_map' => (array) get_site_option( Sync::MEDIA_MAP, array() ),
			'reports'            => $report_before,
			'created_media'      => array(),
		);
		$backup_id         = Operations::save_backup( 'migrate-section', $target, $state );
		$ids               = array();
		$report            = array();
		$media             = array();
		$missing           = array();
		$unresolved        = array();
		$rewrites          = 0;
		$templates_checked = array();
		$template_warnings = array();
		foreach ( $pages as $page ) {
			$source_id = $page['id'];
			$key       = $source . ':' . $source_id . ':' . $target;
			// The source language wrapper becomes the static front page, not the parent
			// of target section paths. /cct-en/reisen/ must become /en/reisen/.
			$parent    = $root_id && (int) $page['parent'] === (int) $root_id ? 0 :
				( isset( $ids[ $page['parent'] ] ) ? $ids[ $page['parent'] ] : 0 );
			$path      = $page['relative'];
			$target_id = Sync::mapped_page( $source, $target, $source_id );
			$result    = Core::on_site(
				$target,
				static function () use ( $path, $target_id, $source, $source_id, $page, $parent, $data, &$state ) {
					// get_post( 0 ) falls back to the global post in WordPress; it is NOT an empty-front-page lookup.
					$front_id = (int) get_option( 'page_on_front' );
					$existing = $path ? get_page_by_path( $path, OBJECT, 'page' ) : ( $front_id > 0 ? get_post( $front_id ) : null );
					if ( $target_id ) {
						$old = get_post( $target_id );
						if ( ! $old || 'page' !== $old->post_type || 'trash' === $old->post_status || ( 'publish' === $old->post_status && 'publish' !== $data['mode'] ) ) {
							return new \WP_Error( 'tfv_nm_mapped_page_conflict', 'Previously mapped target page is missing or public. Manual review is required.', array( 'status' => 409 ) );
						}
						if ( ! isset( $state['modified'][ $target_id ] ) ) {
							$state['modified'][ $target_id ] = array(
								'post' => get_post( $target_id, ARRAY_A ),
								'meta' => get_post_meta( $target_id ),
							);
						}
					} elseif ( $existing && 'trash' !== $existing->post_status ) {
						$owned = (int) get_post_meta( $existing->ID, self::SOURCE_SITE_META, true ) === $source &&
						(int) get_post_meta( $existing->ID, self::SOURCE_POST_META, true ) === $source_id;
						if ( $owned && ( 'publish' !== $existing->post_status || 'publish' === $data['mode'] ) ) {
							$target_id                       = (int) $existing->ID;
							$state['modified'][ $target_id ] = array(
								'post' => get_post( $target_id, ARRAY_A ),
								'meta' => get_post_meta( $target_id ),
							);
						} elseif ( 'replace' === $data['overwrite_policy'] ) {
							$state['trashed'][ $existing->ID ] = $existing->post_status;
							wp_trash_post( $existing->ID );
						} else {
							return new \WP_Error( 'tfv_nm_slug_collision', 'A target page already owns the path ' . $path . '; choose replace after review.', array( 'status' => 409 ) );
						}
					}
					return $target_id;
				}
			);
			if ( is_wp_error( $result ) ) {
				Operations::update_backup_state( $backup_id, $state );
				return $result;
			}
			$target_id = (int) $result;
			foreach ( array_keys( $url_map ) as $old_url ) {
				$rewrites += substr_count( $page['content'], $old_url );
			}
			$copy_meta = array();
			foreach ( $page['meta'] as $meta_key => $meta_values ) {
				$registered = Core::on_site(
					$source,
					static function () use ( $meta_key ) {
						$keys = function_exists( 'get_registered_meta_keys' ) ? get_registered_meta_keys( 'post', 'page' ) : array();
						return isset( $keys[ $meta_key ] ) && ! empty( $keys[ $meta_key ]['show_in_rest'] );
					}
				);
				if ( ! $registered && ! preg_match( '/^(tfv_|_tfv_|_yoast_wpseo_|rank_math_|_rank_math_)/', $meta_key ) ) {
					continue;
				}
				if ( in_array( $meta_key, array( self::SOURCE_SITE_META, self::SOURCE_POST_META, '_thumbnail_id', '_wp_page_template' ), true ) ) {
					continue;
				}
				$copy_meta[ $meta_key ] = array();
				foreach ( $meta_values as $value ) {
					$copy_meta[ $meta_key ][] = self::meta_value( maybe_unserialize( $value ), $url_map, $source, $target, $media, $missing );
				}
			}
			$blocks = parse_blocks( $page['content'] );
			self::block_images( $blocks, $source, $target, $media, $missing );
			$content = self::rewrite( serialize_blocks( $blocks ), $url_map, $source, $target, $media, $missing );
			$content = preg_replace_callback(
				'/wp-image-(\d+)/',
				static function ( $found ) use ( $source, $target, &$media, &$missing ) {
					$id = Sync::clone_image( $source, $target, (int) $found[1], $media );
					if ( is_wp_error( $id ) ) {
						$missing[] = $found[0];
						return $found[0];
					}
					return 'wp-image-' . $id;
				},
				$content
			);
			if ( preg_match_all( '~(?:https?://[^\s"\'<>]+)?/cct-(?:en|fr|hr)/[^\s"\'<>]*~', $content, $found ) ) {
				foreach ( array_unique( $found[0] ) as $url ) {
					$unresolved[] = array(
						'source_page_id' => $source_id,
						'location'       => 'post_content',
						'url'            => $url,
					);
				}
			}
			$attached_ids = Core::on_site(
				$source,
				static function () use ( $source_id ) {
					return get_posts(
						array(
							'post_type'   => 'attachment',
							'post_parent' => $source_id,
							'post_status' => 'inherit',
							'fields'      => 'ids',
							'numberposts' => -1,
						)
					);
				}
			);
			foreach ( $attached_ids as $attachment_id ) {
				$copy = Sync::clone_image( $source, $target, $attachment_id, $media );
				if ( is_wp_error( $copy ) ) {
					$missing[] = 'Attached media ID ' . $attachment_id . ' on source page ' . $source_id;
				}
			}
			$featured = $page['featured'] ? Sync::clone_image( $source, $target, $page['featured'], $media ) : 0;
			if ( is_wp_error( $featured ) ) {
				$missing[] = 'Featured image on page ' . $source_id;
				$featured  = 0;
			}
			if ( $page['template'] && ! isset( $templates_checked[ $page['template'] ] ) ) {
				$copied                                 = Layout_Sync::ensure_template( $source, $target, $page['template'] );
				$templates_checked[ $page['template'] ] = true;
				if ( is_wp_error( $copied ) ) {
					$template_warnings[] = 'Template ' . $page['template'] . ' could not be copied (' . $copied->get_error_message() . '); pages use the default template.';
				}
			}
			$saved = Core::on_site(
				$target,
				static function () use ( $page, $target_id, $parent, $content, $featured, $source, $source_id, $copy_meta ) {
					// A page that is already live stays live while its content is refreshed;
					// everything else is staged as a draft and published in a final pass.
					$status    = $target_id && 'publish' === get_post_status( $target_id ) ? 'publish' : 'draft';
					$post_data = array(
						'post_type'    => 'page',
						'post_status'  => $status,
						'post_title'   => $page['title'],
						'post_name'    => $page['slug'],
						'post_parent'  => $parent,
						'post_content' => $content,
						'post_excerpt' => $page['excerpt'],
						'menu_order'   => $page['order'],
					);
					if ( $target_id ) {
						$post_data['ID'] = $target_id;
					}
					$id = wp_insert_post( wp_slash( $post_data ), true );
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					if ( $page['template'] && Core::page_template_valid( $page['template'] ) ) {
						update_post_meta( $id, '_wp_page_template', $page['template'] );
					} elseif ( ! $page['template'] ) {
						delete_post_meta( $id, '_wp_page_template' );
					}
					if ( $featured ) {
						set_post_thumbnail( $id, $featured );
					}
					foreach ( $copy_meta as $key => $values ) {
						delete_post_meta( $id, $key );
						foreach ( $values as $value ) {
							add_post_meta( $id, $key, maybe_unserialize( $value ) );
						}
					}
					update_post_meta( $id, self::SOURCE_SITE_META, $source );
					update_post_meta( $id, self::SOURCE_POST_META, $source_id );
					return (int) $id;
				}
			);
			if ( is_wp_error( $saved ) ) {
				Operations::update_backup_state( $backup_id, $state );
				return $saved;
			}
			if ( ! $target_id ) {
				$state['created'][] = $saved;
			}
			$state['created_media'] = array_values( array_unique( $media ) );
			$ids[ $source_id ]      = $saved;
			$existing_map[ $key ]   = array(
				'target_id' => $saved,
				'hash'      => hash( 'sha256', $page['content'] . $page['title'] ),
			);
			$report[]               = array(
				'source_page_id' => $source_id,
				'target_page_id' => $saved,
				'source_url'     => $source_base . $source_prefix . ( $page['relative'] ? trailingslashit( $page['relative'] ) : '' ),
				'target_url'     => $target_base . ( $page['relative'] ? trailingslashit( $page['relative'] ) : '' ),
			);
			Operations::update_backup_state( $backup_id, $state );
		}
		$front_source = $root_id ? $root_id : (int) Core::on_site(
			$source,
			static function () {
				return get_option( 'page_on_front' );
			}
		);
		Core::on_site(
			$target,
			static function () use ( $ids, $front_source ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', (int) $ids[ $front_source ] );
			}
		);
		update_site_option( Sync::PAGE_MAP, $existing_map );
		$missing         = array_values( array_unique( $missing ) );
		$published       = false;
		$publish_blocked = array();
		if ( 'publish' === $data['mode'] ) {
			if ( $missing ) {
				$publish_blocked[] = count( $missing ) . ' media reference(s) could not be copied.';
			}
			if ( $unresolved ) {
				$publish_blocked[] = count( $unresolved ) . ' link(s) still point to the old language section.';
			}
			if ( ! $publish_blocked ) {
				$publish_ids = array_values( $ids );
				Core::on_site(
					$target,
					static function () use ( $publish_ids ) {
						// Inventory order is parent-first, so hierarchical permalinks resolve.
						foreach ( $publish_ids as $id ) {
							if ( 'publish' !== get_post_status( $id ) ) {
								Core::repair_page_template( $id );
								wp_update_post(
									array(
										'ID'          => (int) $id,
										'post_status' => 'publish',
									)
								);
							}
						}
					}
				);
				$published = true;
			}
		}
		$report_key                   = $source . ':' . $root_id . ':' . $target;
		$report_before[ $report_key ] = array(
			'pages'            => $report,
			'mode'             => $published ? 'publish' : 'draft',
			'backup_id'        => $backup_id,
			'links_rewritten'  => $rewrites,
			'missing_media'    => array_values( array_unique( $missing ) ),
			'unresolved_links' => $unresolved,
		);
		update_site_option( self::REPORTS, $report_before );
		Operations::update_backup_state( $backup_id, $state );
		return array(
			'source_site_id'    => $source,
			'target_site_id'    => $target,
			'pages'             => $report,
			'backup_id'         => $backup_id,
			'media_ids_created' => array_values( array_unique( $media ) ),
			'links_rewritten'   => $rewrites,
			'missing_media'     => $missing,
			'unresolved_links'  => $unresolved,
			'draft'             => ! $published,
			'published'         => $published,
			'publish_blocked'   => $publish_blocked,
			'template_warnings' => $template_warnings,
			'next_action'       => $publish_blocked ? 'Fix missing_media with upload-media and unresolved_links with manage-page (or migrate the linked section first), then run migrate-section mode publish again.' : '',
		);
	}

	/**
	 * Recover posts, front-page settings and network ID mappings; never hard-delete.
	 *
	 * @param int   $site_id Target site.
	 * @param array $state Backup.
	 * @return true|\WP_Error
	 */
	public static function restore( $site_id, $state ) {
		$result = Core::on_site(
			$site_id,
			static function () use ( $state ) {
				foreach ( $state['created'] as $id ) {
					if ( get_post( $id ) ) {
						wp_trash_post( $id );
					}
				}
				foreach ( isset( $state['created_media'] ) ? $state['created_media'] : array() as $attachment_id ) {
					if ( get_post( $attachment_id ) ) {
						wp_trash_post( $attachment_id );
					}
				}
				foreach ( $state['modified'] as $id => $before ) {
					if ( ! get_post( $id ) ) {
						return new \WP_Error( 'tfv_nm_restore_missing', 'Mapped page removed after migration; manual restore needed.', array( 'status' => 409 ) );
					}
					wp_update_post( wp_slash( $before['post'] ) );
					foreach ( array_keys( get_post_meta( $id ) ) as $key ) {
						delete_post_meta( $id, $key );
					}
					foreach ( $before['meta'] as $key => $values ) {
						foreach ( $values as $value ) {
							add_post_meta( $id, $key, maybe_unserialize( $value ) );
						}
					}
				}
				foreach ( $state['trashed'] as $id => $status ) {
					wp_untrash_post( $id );
					wp_update_post(
						array(
							'ID'          => (int) $id,
							'post_status' => $status,
						)
					);
				}
				update_option( 'show_on_front', $state['options']['show_on_front'] );
				update_option( 'page_on_front', $state['options']['page_on_front'] );
				return true;
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		update_site_option( Sync::PAGE_MAP, $state['previous_map'] );
		if ( isset( $state['previous_media_map'] ) ) {
			update_site_option( Sync::MEDIA_MAP, $state['previous_media_map'] );
		}
		update_site_option( self::REPORTS, $state['reports'] );
		return true;
	}
}
