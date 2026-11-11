<?php
/**
 * Cross-site Site Editor layout synchronization.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Only explicit, theme-compatible header/footer, navigation and Global Styles
 * resources can be copied. The source and target remain separate WordPress blogs.
 */
final class Layout_Sync {
	const MAP = 'tfv_nm_layout_map_v1';

	/**
	 * List resources the Super Admin can copy from an existing site.
	 *
	 * @param int $site_id Blog ID.
	 * @return array| \WP_Error Inventory.
	 */
	public static function inventory( $site_id ) {
		return Core::on_site(
			$site_id,
			static function () {
				$parts = array();
				if ( function_exists( 'get_block_templates' ) ) {
					foreach ( get_block_templates( array(), 'wp_template_part' ) as $part ) {
						if ( in_array( $part->area, array( 'header', 'footer' ), true ) ) {
							$parts[] = array(
								'slug'  => $part->slug,
								'area'  => $part->area,
								'title' => wp_strip_all_tags( $part->title ),
							);
						}
						if ( count( $parts ) >= 100 ) {
							break;
						}
					}
				}
				$menus = array();
				foreach ( get_posts(
					array(
						'post_type'      => 'wp_navigation',
						'post_status'    => 'publish',
						'posts_per_page' => 100,
					)
				) as $post ) {
					$menus[] = array(
						'id'    => (int) $post->ID,
						'title' => $post->post_title,
					);
				}
				$styles = self::styles_post();
				return array(
					'theme'            => get_stylesheet(),
					'template_parts'   => $parts,
					'navigation'       => $menus,
					'global_styles_id' => $styles ? (int) $styles->ID : 0,
					'limit'            => 100,
				);
			}
		);
	}

	/**
	 * User Global Styles post belonging to the active theme.
	 *
	 * @return \WP_Post|null Styles.
	 */
	private static function styles_post() {
		$posts = get_posts(
			array(
				'post_type'      => 'wp_global_styles',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Same wp_theme lookup as WP core Global Styles resolver.
				'tax_query'      => array(
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => get_stylesheet(),
					),
				),
			)
		);
		return $posts ? $posts[0] : null;
	}

	/**
	 * Get a normalized, size-limited record, without changing anything.
	 *
	 * @param string $kind template-part, navigation or global-styles.
	 * @param string $slug Part slug.
	 * @param int    $post_id Navigation ID.
	 * @return array|\WP_Error Record.
	 */
	private static function inspect_here( $kind, $slug, $post_id ) {
		$theme = get_stylesheet();
		$area  = '';
		if ( 'template-part' === $kind ) {
			if ( ! $slug || sanitize_title( $slug ) !== $slug || ! function_exists( 'get_block_template' ) ) {
				return new \WP_Error( 'tfv_nm_layout_slug', 'Valid header/footer slug required.', array( 'status' => 400 ) );
			}
			$part = get_block_template( $theme . '//' . $slug, 'wp_template_part' );
			if ( ! $part || ! in_array( $part->area, array( 'header', 'footer' ), true ) ) {
				return new \WP_Error( 'tfv_nm_layout_missing', 'Header/footer not found in source theme.', array( 'status' => 404 ) );
			}
			$area    = $part->area;
			$title   = wp_strip_all_tags( $part->title );
			$content = (string) $part->content;
			$post_id = isset( $part->wp_id ) ? (int) $part->wp_id : 0;
		} elseif ( 'template' === $kind ) {
			if ( ! $slug || sanitize_title( $slug ) !== $slug || ! function_exists( 'get_block_template' ) ) {
				return new \WP_Error( 'tfv_nm_layout_slug', 'Valid template slug required (e.g. page-no-title, single, home).', array( 'status' => 400 ) );
			}
			$template = get_block_template( $theme . '//' . $slug, 'wp_template' );
			if ( ! $template ) {
				return new \WP_Error( 'tfv_nm_layout_missing', 'Template not found in source theme.', array( 'status' => 404 ) );
			}
			$title   = wp_strip_all_tags( $template->title );
			$content = (string) $template->content;
			$post_id = isset( $template->wp_id ) ? (int) $template->wp_id : 0;
			$area    = (string) $template->description;
		} elseif ( 'navigation' === $kind ) {
			$post = $post_id > 0 ? get_post( $post_id ) : null;
			if ( ! $post || 'wp_navigation' !== $post->post_type || 'publish' !== $post->post_status ) {
				return new \WP_Error( 'tfv_nm_layout_missing', 'Published source navigation ID required.', array( 'status' => 404 ) );
			}
			$slug    = $post->post_name;
			$title   = $post->post_title;
			$content = $post->post_content;
		} elseif ( 'global-styles' === $kind ) {
			$post = self::styles_post();
			if ( ! $post ) {
				return new \WP_Error( 'tfv_nm_layout_missing', 'No saved user Global Styles for this theme.', array( 'status' => 404 ) );
			}
			$slug    = $post->post_name;
			$post_id = (int) $post->ID;
			$title   = $post->post_title;
			$content = $post->post_content;
			$json    = json_decode( $content, true );
			if ( ! is_array( $json ) || ! isset( $json['version'] ) || ! in_array( (int) $json['version'], array( 2, 3 ), true ) ) {
				return new \WP_Error( 'tfv_nm_styles_invalid', 'Unsupported Global Styles JSON.', array( 'status' => 409 ) );
			}
		} else {
			return new \WP_Error( 'tfv_nm_layout_type', 'Unsupported layout type.', array( 'status' => 400 ) );
		}
		if ( strlen( $content ) > 524288 ) {
			return new \WP_Error( 'tfv_nm_layout_size', 'Layout exceeds the 512 KiB safety limit.', array( 'status' => 413 ) );
		}
		return array(
			'kind'        => $kind,
			'slug'        => $slug,
			'post_id'     => (int) $post_id,
			'theme'       => $theme,
			'area'        => $area,
			'title'       => $title,
			'content'     => $content,
			'fingerprint' => hash( 'sha256', $kind . '|' . $theme . '|' . $slug . '|' . $content ),
		);
	}

	/**
	 * Inspect one source asset in its real blog context.
	 *
	 * @param int    $site_id Blog ID.
	 * @param string $kind Resource type.
	 * @param string $slug Template slug.
	 * @param int    $post_id Navigation ID.
	 * @return array|\WP_Error Resource.
	 */
	public static function inspect( $site_id, $kind, $slug = '', $post_id = 0 ) {
		return Core::on_site(
			$site_id,
			static function () use ( $kind, $slug, $post_id ) {
				return self::inspect_here( $kind, $slug, $post_id );
			}
		);
	}

	/**
	 * Network mapping key with source, kind, source ID and target.
	 *
	 * @param array $data Normalized plan.
	 * @return string Key.
	 */
	private static function key( $data ) {
		return $data['source_site_id'] . ':' . $data['kind'] . ':' .
			( 'navigation' === $data['kind'] ? $data['source_post_id'] : $data['slug'] ) . ':' . $data['target_site_id'];
	}

	/**
	 * Find a target DB override, never accidentally overwrite a theme file.
	 *
	 * @param array $data Plan.
	 * @param array $map Network map.
	 * @return \WP_Post|null Existing target DB post.
	 */
	private static function target_post( $data, $map ) {
		if ( 'template-part' === $data['kind'] || 'template' === $data['kind'] ) {
			$part = get_block_template( get_stylesheet() . '//' . $data['slug'], 'template' === $data['kind'] ? 'wp_template' : 'wp_template_part' );
			return $part && ! empty( $part->wp_id ) ? get_post( (int) $part->wp_id ) : null;
		}
		if ( 'global-styles' === $data['kind'] ) {
			return self::styles_post();
		}
		$key  = self::key( $data );
		$id   = isset( $map[ $key ]['target_id'] ) ? absint( $map[ $key ]['target_id'] ) : 0;
		$post = $id ? get_post( $id ) : null;
		return $post && 'wp_navigation' === $post->post_type ? $post : null;
	}

	/**
	 * Fingerprint a target including its last modification to catch changes.
	 *
	 * @param \WP_Post|null $post Target.
	 * @return string Fingerprint.
	 */
	private static function target_hash( $post ) {
		return $post ? hash( 'sha256', $post->ID . '|' . $post->post_content . '|' . $post->post_modified_gmt ) : 'absent';
	}

	/**
	 * Read target state and verify theme compatibility.
	 *
	 * @param array $data Normalized plan.
	 * @return array|\WP_Error Target snapshot.
	 */
	public static function target_snapshot( $data ) {
		return Core::on_site(
			(int) $data['target_site_id'],
			static function () use ( $data ) {
				if ( get_stylesheet() !== $data['theme'] ) {
					return new \WP_Error( 'tfv_nm_theme_mismatch', 'The source and target must run the same block theme.', array( 'status' => 409 ) );
				}
				$map  = (array) get_site_option( self::MAP, array() );
				$post = self::target_post( $data, $map );
				return array(
					'id'   => $post ? (int) $post->ID : 0,
					'hash' => self::target_hash( $post ),
				);
			}
		);
	}

	/**
	 * Find a navigation ID already mapped to the target blog.
	 *
	 * @param int $from Source site.
	 * @param int $to Target site.
	 * @param int $id Source menu ID.
	 * @return int Target menu ID or zero.
	 */
	public static function mapped_navigation( $from, $to, $id ) {
		$map    = (array) get_site_option( self::MAP, array() );
		$key    = $from . ':navigation:' . absint( $id ) . ':' . $to;
		$target = isset( $map[ $key ]['target_id'] ) ? absint( $map[ $key ]['target_id'] ) : 0;
		if ( ! $target ) {
			return 0;
		}
		$valid = Core::on_site(
			$to,
			static function () use ( $target ) {
				$post = get_post( $target );
				return $post && 'wp_navigation' === $post->post_type && 'trash' !== $post->post_status;
			}
		);
		return true === $valid ? $target : 0;
	}

	/**
	 * Rewrite exact stored link URLs in both Gutenberg's block preview and
	 * serialized innerContent fragments, not only in the block attributes.
	 *
	 * @param array  $block Parsed block, modified by reference.
	 * @param string $from_url Old URL.
	 * @param string $to_url New target URL.
	 * @return void
	 */
	private static function rewrite_href( &$block, $from_url, $to_url ) {
		if ( ! $from_url || ! $to_url || ! class_exists( '\\WP_HTML_Tag_Processor' ) ) {
			return;
		}
		$rewrite = static function ( $markup ) use ( $from_url, $to_url ) {
			$tag = new \WP_HTML_Tag_Processor( $markup );
			while ( $tag->next_tag( 'a' ) ) {
				if ( $from_url === $tag->get_attribute( 'href' ) ) {
					$tag->set_attribute( 'href', $to_url );
				}
			}
			return $tag->get_updated_html();
		};
		if ( isset( $block['innerHTML'] ) && is_string( $block['innerHTML'] ) ) {
			$block['innerHTML'] = $rewrite( $block['innerHTML'] );
		}
		if ( isset( $block['innerContent'] ) && is_array( $block['innerContent'] ) ) {
			foreach ( $block['innerContent'] as &$fragment ) {
				if ( is_string( $fragment ) ) {
					$fragment = $rewrite( $fragment );
				}
			}
			unset( $fragment );
		}
	}

	/**
	 * Rewrite only known blog-specific IDs; never guess a page or menu ID.
	 *
	 * @param array $blocks Parsed Gutenberg blocks.
	 * @param int   $from Source site.
	 * @param int   $to Target site.
	 * @param array $created Created media.
	 * @return true|\WP_Error Result.
	 */
	private static function remap( &$blocks, $from, $to, &$created ) {
		foreach ( $blocks as &$block ) {
			$name  = isset( $block['blockName'] ) ? $block['blockName'] : '';
			$attrs = isset( $block['attrs'] ) ? (array) $block['attrs'] : array();
			if ( 'core/navigation' === $name && ! empty( $attrs['ref'] ) ) {
				$mapped = self::mapped_navigation( $from, $to, (int) $attrs['ref'] );
				if ( ! $mapped ) {
					return new \WP_Error( 'tfv_nm_navigation_dependency', 'Sync referenced navigation first, then retry this header/footer.', array( 'status' => 409 ) );
				}
				$block['attrs']['ref'] = $mapped;
			}
			if ( 'core/site-logo' === $name ) {
				// The site logo should navigate to the current language blog home.
				self::rewrite_href( $block, get_home_url( $from, '/' ), get_home_url( $to, '/' ) );
			}
			if ( 'core/site-logo' === $name && ! empty( $attrs['id'] ) ) {
				$id = Sync::clone_image( $from, $to, (int) $attrs['id'], $created );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$block['attrs']['id'] = $id;
			}
			if ( in_array( $name, array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
				if ( ! empty( $attrs['id'] ) && isset( $attrs['kind'] ) && 'post-type' === $attrs['kind'] ) {
					$page = Sync::mapped_page( $from, $to, (int) $attrs['id'] );
					if ( ! $page ) {
						return new \WP_Error( 'tfv_nm_page_dependency', 'Sync linked pages first. Source page IDs cannot be reused.', array( 'status' => 409 ) );
					}
					$page_link = Core::on_site(
						$to,
						static function () use ( $page ) {
							$post = get_post( $page );
							if ( ! $post || 'publish' !== $post->post_status ) {
								return new \WP_Error( 'tfv_nm_unpublished_nav_target', 'Publish and review the mapped target page before linking it in a public navigation.', array( 'status' => 409 ) );
							}
							return get_permalink( $page );
						}
					);
					if ( is_wp_error( $page_link ) ) {
						return $page_link;
					}
					$original_link = ! empty( $attrs['url'] ) ? (string) $attrs['url'] : Core::on_site(
						$from,
						static function () use ( $attrs ) {
							return get_permalink( (int) $attrs['id'] );
						}
					);

					$block['attrs']['id']  = $page;
					$block['attrs']['url'] = $page_link;
					self::rewrite_href( $block, $original_link, $page_link );
				} elseif ( ! empty( $attrs['url'] ) ) {
					$link = (string) $attrs['url'];
					if ( self::is_source_url( $link, $from ) ) {
						$mapped_url = self::map_url( $from, $to, $link );
						if ( ! $mapped_url ) {
							return new \WP_Error( 'tfv_nm_internal_url', 'Navigation link ' . $link . ' has no published counterpart on the target site. Migrate and publish that page first.', array( 'status' => 409 ) );
						}
						$block['attrs']['url'] = $mapped_url;
						self::rewrite_href( $block, $link, $mapped_url );
					}
				}
			}
			if ( ! empty( $block['attrs'] ) ) {
				$check = Sync::remap_layout_attributes( $block['attrs'], $from, $to, $created );
				if ( is_wp_error( $check ) ) {
					return $check;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$check = self::remap( $block['innerBlocks'], $from, $to, $created );
				if ( is_wp_error( $check ) ) {
					return $check;
				}
			}
		}
		unset( $block );
		return true;
	}

	/**
	 * Execute a previewed, actor-authorized copy of one Site Editor asset.
	 *
	 * @param array $data Verified preview data.
	 * @return array|\WP_Error Result.
	 */
	public static function apply( $data ) {
		$source = self::inspect( (int) $data['source_site_id'], $data['kind'], $data['slug'], (int) $data['source_post_id'] );
		if ( is_wp_error( $source ) ) {
			return $source;
		}
		if ( ! hash_equals( $data['fingerprint'], $source['fingerprint'] ) ) {
			return new \WP_Error( 'tfv_nm_layout_stale', 'Source changed since preview.', array( 'status' => 409 ) );
		}
		$target = self::target_snapshot( $data );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		if ( ! hash_equals( $data['target_hash'], $target['hash'] ) ) {
			return new \WP_Error( 'tfv_nm_target_changed', 'Target changed since preview.', array( 'status' => 409 ) );
		}
		$map    = (array) get_site_option( self::MAP, array() );
		$key    = self::key( $data );
		$record = isset( $map[ $key ] ) ? $map[ $key ] : array();
		if ( $target['id'] && isset( $record['source_hash'], $record['target_hash'] ) &&
			$record['source_hash'] === $source['fingerprint'] && $record['target_hash'] === $target['hash'] ) {
			return array(
				'unchanged'      => true,
				'idempotent'     => true,
				'target_post_id' => (int) $target['id'],
			);
		}
		if ( $target['id'] && empty( $data['overwrite'] ) ) {
			return new \WP_Error( 'tfv_nm_layout_preserved', 'Target customization protected; explicitly approve overwrite.', array( 'status' => 409 ) );
		}
		$content    = $source['content'];
		$created    = array();
		$unresolved = array();
		$missing    = array();
		$content    = self::copy_media_urls( $content, (int) $data['source_site_id'], (int) $data['target_site_id'], $created, $missing );
		if ( $missing ) {
			return new \WP_Error( 'tfv_nm_embedded_media', 'Could not copy these source files: ' . implode( ', ', array_slice( $missing, 0, 5 ) ), array( 'status' => 409 ) );
		}
		if ( 'global-styles' !== $data['kind'] ) {
			$blocks = parse_blocks( $content );
			$result = self::remap( $blocks, (int) $data['source_site_id'], (int) $data['target_site_id'], $created );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$content = serialize_blocks( $blocks );
			$uploads = Core::on_site(
				(int) $data['source_site_id'],
				static function () {
					return wp_get_upload_dir();
				}
			);
			// Main-site uploads are a prefix of subsite uploads (/uploads/sites/N/), so exclude those.
			if ( ! empty( $uploads['baseurl'] ) && preg_match( '~' . preg_quote( untrailingslashit( $uploads['baseurl'] ), '~' ) . '/(?!sites/\d+/)~', $content ) ) {
				return new \WP_Error( 'tfv_nm_embedded_media', 'Saved HTML still contains source-site media URLs. No cross-site references are copied.', array( 'status' => 409 ) );
			}
			$content = self::rewrite_links( $content, (int) $data['source_site_id'], (int) $data['target_site_id'], $unresolved );
			if ( $unresolved ) {
				return new \WP_Error( 'tfv_nm_embedded_link', 'Stored layout markup links to source pages without a published target counterpart: ' . implode( ', ', array_slice( $unresolved, 0, 5 ) ), array( 'status' => 409 ) );
			}
		}
		$saved = Core::on_site(
			(int) $data['target_site_id'],
			static function () use ( $data, $source, $target, $content, $map, $key ) {
				$old       = $target['id'] ? get_post( (int) $target['id'] ) : null;
				$before    = $old ? array(
					'post_title'   => $old->post_title,
					'post_content' => $old->post_content,
					'post_name'    => $old->post_name,
					'post_status'  => $old->post_status,
					'post_excerpt' => $old->post_excerpt,
					'area'         => 'template-part' === $data['kind'] ? wp_get_object_terms( $old->ID, 'wp_template_part_area', array( 'fields' => 'slugs' ) ) : array(),
				) : null;
				$backup    = Operations::save_backup(
					'sync-layout',
					(int) $data['target_site_id'],
					array(
						'kind'         => $data['kind'],
						'target_id'    => (int) $target['id'],
						'old'          => $before,
						'map_key'      => $key,
						'previous_map' => isset( $map[ $key ] ) ? $map[ $key ] : null,
					)
				);
				$types     = array(
					'template'      => 'wp_template',
					'template-part' => 'wp_template_part',
					'navigation'    => 'wp_navigation',
					'global-styles' => 'wp_global_styles',
				);
				$post_data = array(
					'post_type'    => $types[ $data['kind'] ],
					'post_status'  => 'publish',
					'post_title'   => $source['title'],
					'post_content' => $content,
				);
				if ( $target['id'] ) {
					$post_data['ID'] = (int) $target['id'];
				} elseif ( 'navigation' !== $data['kind'] ) {
					// A template-part post stores the plain slug; its wp_theme taxonomy defines the theme.
					$post_data['post_name'] = in_array( $data['kind'], array( 'template-part', 'template' ), true ) ? $source['slug'] : 'wp-global-styles-' . rawurlencode( get_stylesheet() );
					if ( 'template' === $data['kind'] && $source['area'] ) {
						$post_data['post_excerpt'] = $source['area'];
					}
				}
				$id = wp_insert_post( wp_slash( $post_data ), true );
				if ( is_wp_error( $id ) || ! $id ) {
					return is_wp_error( $id ) ? $id : new \WP_Error( 'tfv_nm_layout_failed', 'WordPress did not save resource.', array( 'status' => 500 ) );
				}
				if ( in_array( $data['kind'], array( 'template-part', 'template', 'global-styles' ), true ) ) {
					$theme_terms = wp_set_object_terms( (int) $id, get_stylesheet(), 'wp_theme' );
					if ( is_wp_error( $theme_terms ) ) {
						return $theme_terms;
					}
				}
				if ( 'template-part' === $data['kind'] ) {
					$area_terms = wp_set_object_terms( (int) $id, $source['area'], 'wp_template_part_area' );
					if ( is_wp_error( $area_terms ) ) {
						return $area_terms;
					}
				}
				Operations::mark_created_post( $backup, (int) $id );
				return array(
					'target_post_id' => (int) $id,
					'backup_id'      => $backup,
				);
			}
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$hash        = Core::on_site(
			(int) $data['target_site_id'],
			static function () use ( $saved ) {
				return self::target_hash( get_post( (int) $saved['target_post_id'] ) );
			}
		);
		$map[ $key ] = array(
			'target_id'   => (int) $saved['target_post_id'],
			'source_hash' => $source['fingerprint'],
			'target_hash' => $hash,
		);
		update_site_option( self::MAP, $map );
		return array(
			'target_site_id'     => (int) $data['target_site_id'],
			'target_post_id'     => (int) $saved['target_post_id'],
			'resource'           => $data['kind'],
			'backup_id'          => $saved['backup_id'],
			'media_ids_created'  => $created,
			'published_resource' => true,
		);
	}

	/**
	 * Whether a URL belongs to the source blog rather than to another blog of the
	 * network. The main site's home is a prefix of every subdirectory site.
	 *
	 * @param string $url URL.
	 * @param int    $from Source site.
	 * @return bool
	 */
	public static function is_source_url( $url, $from ) {
		$url  = (string) $url;
		$home = trailingslashit( get_home_url( $from, '/' ) );
		if ( untrailingslashit( $url ) === untrailingslashit( $home ) ) {
			return true;
		}
		if ( 0 !== strpos( $url, $home ) ) {
			return false;
		}
		foreach ( get_sites(
			array(
				'number'       => 500,
				'site__not_in' => array( (int) $from ),
				'fields'       => 'ids',
			)
		) as $other ) {
			$other_home = trailingslashit( get_home_url( (int) $other, '/' ) );
			if ( strlen( $other_home ) > strlen( $home ) && ( 0 === strpos( trailingslashit( $url ), $other_home ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Resolve a source-site URL to its published counterpart on the target site.
	 * Uses section-migration manifests first, then the page mapping table.
	 *
	 * @param int    $from Source site.
	 * @param int    $to Target site.
	 * @param string $url Source URL.
	 * @return string Target URL, or empty when no published counterpart exists.
	 */
	public static function map_url( $from, $to, $url ) {
		$parts  = explode( '#', (string) $url, 2 );
		$anchor = isset( $parts[1] ) ? '#' . $parts[1] : '';
		$base   = $parts[0];
		if ( untrailingslashit( $base ) === untrailingslashit( get_home_url( $from, '/' ) ) ) {
			return get_home_url( $to, '/' ) . $anchor;
		}
		$target_id = 0;
		foreach ( (array) get_site_option( Section_Migration::REPORTS, array() ) as $key => $report ) {
			$ids = explode( ':', (string) $key );
			if ( 3 !== count( $ids ) || (int) $ids[0] !== (int) $from || (int) $ids[2] !== (int) $to || empty( $report['pages'] ) ) {
				continue;
			}
			foreach ( $report['pages'] as $row ) {
				if ( isset( $row['source_url'], $row['target_page_id'] ) && untrailingslashit( $row['source_url'] ) === untrailingslashit( $base ) ) {
					$target_id = (int) $row['target_page_id'];
					break 2;
				}
			}
		}
		if ( ! $target_id ) {
			$source_id = (int) Core::on_site(
				$from,
				static function () use ( $base ) {
					return url_to_postid( $base );
				}
			);
			$target_id = $source_id ? Sync::mapped_page( $from, $to, $source_id ) : 0;
		}
		if ( ! $target_id ) {
			return '';
		}
		$link = Core::on_site(
			$to,
			static function () use ( $target_id ) {
				$post = get_post( $target_id );
				return $post && 'publish' === $post->post_status ? get_permalink( $post ) : '';
			}
		);
		return $link && ! is_wp_error( $link ) ? $link . $anchor : '';
	}

	/**
	 * Rewrite every remaining source-site URL in serialized markup.
	 *
	 * @param string $content Serialized blocks.
	 * @param int    $from Source site.
	 * @param int    $to Target site.
	 * @param array  $unresolved Collects URLs without a published counterpart.
	 * @return string
	 */
	private static function rewrite_links( $content, $from, $to, &$unresolved ) {
		if ( ! preg_match_all( '~https?://[^\s"\'<>\\\\]+~', $content, $found ) ) {
			return $content;
		}
		$replace = array();
		foreach ( array_unique( $found[0] ) as $url ) {
			if ( ! self::is_source_url( $url, $from ) || preg_match( '~/wp-(?:content|includes|json)/~', $url ) ) {
				continue;
			}
			$mapped = self::map_url( $from, $to, $url );
			if ( $mapped ) {
				$replace[ $url ] = $mapped;
			} else {
				$unresolved[] = $url;
			}
		}
		uksort(
			$replace,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		foreach ( $replace as $old => $new ) {
			$content = preg_replace( '~' . preg_quote( $old, '~' ) . '(?=["\'<\s\\\\]|$)~', str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $new ), $content );
		}
		return $content;
	}

	/**
	 * Plan a whole-site layout copy: all published menus, customized header and
	 * footer template parts and the saved Global Styles, in dependency order.
	 *
	 * @param array $payload Request.
	 * @return array|\WP_Error
	 */
	public static function plan_site( $payload ) {
		$from    = isset( $payload['source_site_id'] ) ? absint( $payload['source_site_id'] ) : 0;
		$to      = isset( $payload['target_site_id'] ) ? absint( $payload['target_site_id'] ) : 0;
		$include = isset( $payload['include'] ) && is_array( $payload['include'] ) ? array_map( 'sanitize_key', $payload['include'] ) : array( 'navigation', 'template-part', 'template', 'global-styles' );
		if ( ! $from || ! $to || $from === $to || ! get_site( $from ) || ! get_site( $to ) ) {
			return new \WP_Error( 'tfv_nm_layout_sites', 'Choose distinct existing source and target sites.', array( 'status' => 400 ) );
		}
		$inventory = self::inventory( $from );
		$theme     = Core::on_site(
			$to,
			static function () {
				return get_stylesheet();
			}
		);
		if ( $theme !== $inventory['theme'] ) {
			return new \WP_Error( 'tfv_nm_theme_mismatch', 'The source and target must run the same block theme.', array( 'status' => 409 ) );
		}
		$items = array();
		if ( in_array( 'navigation', $include, true ) ) {
			foreach ( $inventory['navigation'] as $menu ) {
				$items[] = array(
					'kind'           => 'navigation',
					'slug'           => '',
					'source_post_id' => (int) $menu['id'],
					'label'          => $menu['title'],
				);
			}
		}
		if ( in_array( 'template-part', $include, true ) ) {
			$custom = Core::on_site(
				$from,
				static function () {
					$slugs = array();
					foreach ( get_block_templates( array(), 'wp_template_part' ) as $part ) {
						// Untouched theme files already exist on the target theme.
						if ( ! empty( $part->wp_id ) && in_array( $part->area, array( 'header', 'footer' ), true ) ) {
							$slugs[] = $part->slug;
						}
					}
					return $slugs;
				}
			);
			foreach ( $custom as $slug ) {
				$items[] = array(
					'kind'           => 'template-part',
					'slug'           => $slug,
					'source_post_id' => 0,
					'label'          => $slug,
				);
			}
		}
		if ( in_array( 'template', $include, true ) ) {
			foreach ( self::custom_templates( $from ) as $slug ) {
				$items[] = array(
					'kind'           => 'template',
					'slug'           => $slug,
					'source_post_id' => 0,
					'label'          => $slug,
				);
			}
		}
		if ( in_array( 'global-styles', $include, true ) && $inventory['global_styles_id'] ) {
			$items[] = array(
				'kind'           => 'global-styles',
				'slug'           => '',
				'source_post_id' => 0,
				'label'          => 'Global Styles',
			);
		}
		if ( ! $items ) {
			return new \WP_Error( 'tfv_nm_layout_empty', 'The source site has no menus, customized header/footer or saved Global Styles to copy.', array( 'status' => 404 ) );
		}
		return array(
			'source_site_id' => $from,
			'target_site_id' => $to,
			'theme'          => $theme,
			'overwrite'      => ! empty( $payload['overwrite'] ),
			'include'        => array_values( $include ),
			'items'          => $items,
		);
	}

	/**
	 * Copy every planned resource. Each copy keeps its own backup; failures are
	 * reported per resource instead of aborting the rest.
	 *
	 * @param array $data Confirmed plan.
	 * @return array
	 */
	public static function apply_site( $data ) {
		$results  = array();
		$children = array();
		foreach ( $data['items'] as $item ) {
			$resource = self::inspect( (int) $data['source_site_id'], $item['kind'], $item['slug'], (int) $item['source_post_id'] );
			if ( is_wp_error( $resource ) ) {
				$results[] = array(
					'resource' => $item['kind'] . ' ' . $item['label'],
					'ok'       => false,
					'error'    => $resource->get_error_message(),
				);
				continue;
			}
			$plan   = array(
				'source_site_id' => (int) $data['source_site_id'],
				'target_site_id' => (int) $data['target_site_id'],
				'kind'           => $item['kind'],
				'slug'           => $resource['slug'],
				'source_post_id' => $resource['post_id'],
				'theme'          => $resource['theme'],
				'fingerprint'    => $resource['fingerprint'],
				'overwrite'      => ! empty( $data['overwrite'] ),
			);
			$target = self::target_snapshot( $plan );
			if ( is_wp_error( $target ) ) {
				$results[] = array(
					'resource' => $item['kind'] . ' ' . $item['label'],
					'ok'       => false,
					'error'    => $target->get_error_message(),
				);
				continue;
			}
			$plan['target_hash'] = $target['hash'];
			$done                = self::apply( $plan );
			if ( is_wp_error( $done ) ) {
				$results[] = array(
					'resource' => $item['kind'] . ' ' . $item['label'],
					'ok'       => false,
					'error'    => $done->get_error_message(),
				);
				continue;
			}
			if ( ! empty( $done['backup_id'] ) ) {
				$children[] = $done['backup_id'];
			}
			$results[] = array(
				'resource'       => $item['kind'] . ' ' . $item['label'],
				'ok'             => true,
				'unchanged'      => ! empty( $done['unchanged'] ),
				'target_post_id' => (int) $done['target_post_id'],
			);
		}
		$backup = Operations::save_backup( 'sync-site-layout', (int) $data['target_site_id'], array( 'children' => $children ) );
		$failed = count(
			array_filter(
				$results,
				static function ( $row ) {
					return ! $row['ok'];
				}
			)
		);
		return array(
			'target_site_id' => (int) $data['target_site_id'],
			'backup_id'      => $backup,
			'copied'         => count( $results ) - $failed,
			'failed'         => $failed,
			'results'        => $results,
		);
	}

	/**
	 * Slugs of page templates saved in the database (customized or user-made).
	 *
	 * @param int $site_id Site.
	 * @return string[]
	 */
	public static function custom_templates( $site_id ) {
		return (array) Core::on_site(
			$site_id,
			static function () {
				$slugs = array();
				if ( function_exists( 'get_block_templates' ) ) {
					foreach ( get_block_templates( array(), 'wp_template' ) as $template ) {
						if ( ! empty( $template->wp_id ) ) {
							$slugs[] = $template->slug;
						}
					}
				}
				return $slugs;
			}
		);
	}

	/**
	 * Copy one database template to the target when it is missing there, so
	 * pages using it can be published.
	 *
	 * @param int    $from Source site.
	 * @param int    $to Target site.
	 * @param string $slug Template slug.
	 * @return true|\WP_Error
	 */
	public static function ensure_template( $from, $to, $slug ) {
		$slug = sanitize_title( $slug );
		if ( ! $slug || 'default' === $slug || self::template_available( $to, $slug ) ) {
			return true;
		}
		$resource = self::inspect( $from, 'template', $slug );
		if ( is_wp_error( $resource ) ) {
			return $resource;
		}
		$plan   = array(
			'source_site_id' => (int) $from,
			'target_site_id' => (int) $to,
			'kind'           => 'template',
			'slug'           => $resource['slug'],
			'source_post_id' => $resource['post_id'],
			'theme'          => $resource['theme'],
			'fingerprint'    => $resource['fingerprint'],
			'overwrite'      => false,
		);
		$target = self::target_snapshot( $plan );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$plan['target_hash'] = $target['hash'];
		$done                = self::apply( $plan );
		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * Whether a page template slug can be assigned on a site.
	 *
	 * @param int    $site_id Site.
	 * @param string $slug Template.
	 * @return bool
	 */
	public static function template_available( $site_id, $slug ) {
		return (bool) Core::on_site(
			$site_id,
			static function () use ( $slug ) {
				return Core::page_template_valid( $slug );
			}
		);
	}

	/**
	 * Copy source-site upload URLs (plain or JSON-escaped, incl. resized
	 * variants) to the target media library and rewrite them.
	 *
	 * @param string $content Markup or JSON.
	 * @param int    $from Source site.
	 * @param int    $to Target site.
	 * @param array  $created Created attachment IDs.
	 * @param array  $missing Files that could not be copied.
	 * @return string
	 */
	public static function copy_media_urls( $content, $from, $to, &$created, &$missing ) {
		$uploads = Core::on_site(
			$from,
			static function () {
				return wp_get_upload_dir();
			}
		);
		if ( empty( $uploads['baseurl'] ) ) {
			return $content;
		}
		$base    = untrailingslashit( $uploads['baseurl'] );
		$plain   = str_replace( '\\/', '/', $content );
		$pattern = '~' . preg_quote( $base, '~' ) . '/(?!sites/\d+/)[^\s"\'<>()\\\\]+~';
		if ( ! preg_match_all( $pattern, $plain, $found ) ) {
			return $content;
		}
		foreach ( array_unique( $found[0] ) as $url ) {
			$full = preg_replace( '~-\d+x\d+(\.[a-z0-9]+)$~i', '$1', $url );
			$id   = (int) Core::on_site(
				$from,
				static function () use ( $url, $full ) {
					$id = attachment_url_to_postid( $url );
					return $id ? $id : attachment_url_to_postid( $full );
				}
			);
			if ( ! $id ) {
				$missing[] = $url;
				continue;
			}
			$new_id = Sync::clone_image( $from, $to, $id, $created );
			if ( is_wp_error( $new_id ) ) {
				$missing[] = $url;
				continue;
			}
			$new_url = Core::on_site(
				$to,
				static function () use ( $new_id ) {
					return wp_get_attachment_url( $new_id );
				}
			);
			$content = str_replace( array( $url, str_replace( '/', '\\/', $url ) ), array( $new_url, str_replace( '/', '\\/', $new_url ) ), $content );
		}
		return $content;
	}

	/**
	 * Restore the previous target state and ID mapping.
	 *
	 * @param int   $site_id Target site.
	 * @param array $state Snapshot.
	 * @return true|\WP_Error Result.
	 */
	public static function restore( $site_id, $state ) {
		$id          = isset( $state['target_id'] ) ? absint( $state['target_id'] ) : 0;
		$current_map = (array) get_site_option( self::MAP, array() );
		$mapped      = isset( $state['map_key'], $current_map[ $state['map_key'] ] ) ? $current_map[ $state['map_key'] ] : null;
		if ( $mapped && isset( $mapped['target_hash'] ) ) {
			$current_hash = Core::on_site(
				$site_id,
				static function () use ( $id ) {
					return self::target_hash( get_post( $id ) );
				}
			);
			if ( ! hash_equals( (string) $mapped['target_hash'], (string) $current_hash ) ) {
				return new \WP_Error( 'tfv_nm_layout_rollback_conflict', 'The target changed since sync. Refusing to overwrite newer edits; use manual recovery.', array( 'status' => 409 ) );
			}
		}
		$result = Core::on_site(
			$site_id,
			static function () use ( $id, $state ) {
				if ( ! $id ) {
					return new \WP_Error( 'tfv_nm_layout_rollback_missing', 'Missing backup target ID.', array( 'status' => 409 ) );
				}
				if ( empty( $state['old'] ) ) {
					return wp_delete_post( $id, true ) ? true : new \WP_Error( 'tfv_nm_layout_rollback_failed', 'Could not remove newly copied asset.', array( 'status' => 500 ) );
				}
				$old     = $state['old'];
				$updated = wp_update_post(
					wp_slash(
						array(
							'ID'           => $id,
							'post_title'   => $old['post_title'],
							'post_content' => $old['post_content'],
							'post_name'    => $old['post_name'],
							'post_status'  => $old['post_status'],
							'post_excerpt' => $old['post_excerpt'],
						)
					),
					true
				);
				if ( ! is_wp_error( $updated ) && 'template-part' === $state['kind'] && ! empty( $old['area'] ) && ! is_wp_error( $old['area'] ) ) {
					wp_set_object_terms( $id, $old['area'], 'wp_template_part_area' );
				}
				return is_wp_error( $updated ) ? $updated : true;
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$map = (array) get_site_option( self::MAP, array() );
		if ( isset( $state['previous_map'] ) && null !== $state['previous_map'] ) {
			$map[ $state['map_key'] ] = $state['previous_map'];
		} else {
			unset( $map[ $state['map_key'] ] );
		}
		update_site_option( self::MAP, $map );
		return true;
	}
}
