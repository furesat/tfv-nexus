<?php
/**
 * AI convenience layer: read any page, status report, navigation, site
 * settings, media, automatic translation links and one-call language cutover.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Network-wide helpers for AI agents. Writes are planned here and applied
 * through the confirmed Operations flow, each with a reversible backup.
 */
final class Assistant {
	const META_KEYS     = '/^(tfv_|_yoast_wpseo_(title|metadesc|focuskw|canonical)$|rank_math_(title|description|focus_keyword|canonical_url)$)/';
	const SITE_SETTINGS = array( 'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts', 'posts_per_page', 'blog_public', 'timezone_string', 'date_format', 'time_format', 'site_icon' );
	const NAV_OPS       = array( 'create', 'rename', 'add-link', 'remove-link', 'move-link', 'delete' );

	/**
	 * Read a page on any site, including content, SEO meta and translations.
	 *
	 * @param int   $site_id Site.
	 * @param int   $post_id Page.
	 * @param array $options block (path such as "2" or "2.1"), offset, length.
	 * @return array|\WP_Error
	 */
	public static function get_page( $site_id, $post_id, $options = array() ) {
		if ( ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown site.', array( 'status' => 404 ) );
		}
		$page = Core::on_site(
			$site_id,
			static function () use ( $post_id, $options ) {
				$post = get_post( $post_id );
				if ( ! $post || ! in_array( $post->post_type, Page_Admin::TYPES, true ) ) {
					return new \WP_Error( 'tfv_nm_page_missing', 'Page, post, template or template part not found on that site.', array( 'status' => 404 ) );
				}
				$meta = array();
				foreach ( get_post_meta( $post->ID ) as $key => $values ) {
					if ( preg_match( self::META_KEYS, $key ) ) {
						$meta[ $key ] = maybe_unserialize( $values[0] );
					}
				}
				$outline = array();
				foreach ( parse_blocks( $post->post_content ) as $index => $block ) {
					if ( $block['blockName'] ) {
						$outline[] = array(
							'index' => count( $outline ),
							'block' => $block['blockName'],
							'text'  => wp_trim_words( wp_strip_all_tags( render_block( $block ) ), 12 ),
						);
					}
				}
				$content = $post->post_content;
				$length  = strlen( $content );
				$extra   = array( 'content_length' => $length );
				$named   = static function ( $blocks_list ) {
					return array_values(
						array_filter(
							$blocks_list,
							static function ( $b ) {
								return ! empty( $b['blockName'] );
							}
						)
					);
				};
				if ( isset( $options['block'] ) && '' !== (string) $options['block'] ) {
					$list  = $named( parse_blocks( $content ) );
					$block = null;
					foreach ( explode( '.', (string) $options['block'] ) as $index ) {
						$block = isset( $list[ (int) $index ] ) ? $list[ (int) $index ] : null;
						$list  = $block ? $named( $block['innerBlocks'] ) : array();
					}
					if ( ! $block ) {
						return new \WP_Error( 'tfv_nm_block_missing', 'No block at path ' . $options['block'] . '; see outline.', array( 'status' => 404 ) );
					}
					$content        = serialize_block( $block );
					$extra['block'] = (string) $options['block'];
				} elseif ( isset( $options['offset'] ) || isset( $options['length'] ) ) {
					$offset               = isset( $options['offset'] ) ? max( 0, (int) $options['offset'] ) : 0;
					$size                 = isset( $options['length'] ) ? max( 1, min( 60000, (int) $options['length'] ) ) : 60000;
					$content              = substr( $content, $offset, $size );
					$extra['offset']      = $offset;
					$extra['next_offset'] = $offset + $size < $length ? $offset + $size : null;
				} elseif ( $length > 60000 ) {
					$content                    = '';
					$extra['content_truncated'] = true;
					$extra['next_action']       = 'Content is ' . $length . ' bytes: read one block with block (e.g. "0") using outline, or page through with offset/length.';
				}
				return $extra + array(
					'site_id'        => (int) get_current_blog_id(),
					'post_id'        => (int) $post->ID,
					'type'           => $post->post_type,
					'title'          => $post->post_title,
					'slug'           => $post->post_name,
					'status'         => $post->post_status,
					'parent'         => (int) $post->post_parent,
					'menu_order'     => (int) $post->menu_order,
					'template'       => (string) get_post_meta( $post->ID, '_wp_page_template', true ),
					'excerpt'        => $post->post_excerpt,
					'content'        => $content,
					'outline'        => $outline,
					'featured_image' => (int) get_post_thumbnail_id( $post ),
					'seo_meta'       => $meta,
					'link'           => get_permalink( $post ),
					'is_front'       => (int) get_option( 'page_on_front' ) === (int) $post->ID,
					'modified_gmt'   => $post->post_modified_gmt,
				);
			}
		);
		if ( is_wp_error( $page ) ) {
			return $page;
		}
		$group                = Links::group_for( $site_id, $post_id );
		$page['translations'] = $group ? $group['entries'] : array();
		return $page;
	}

	/**
	 * One report: what is done per language and what to do next.
	 *
	 * @return array
	 */
	public static function status() {
		$main      = get_main_site_id();
		$reports   = (array) get_site_option( Section_Migration::REPORTS, array() );
		$layouts   = (array) get_site_option( Layout_Sync::MAP, array() );
		$groups    = Links::groups();
		$redirects = (array) get_site_option( Network_Cutover::REDIRECTS, array() );
		$out       = array();
		foreach ( Root_Language::LANGUAGES as $lang ) {
			$sites = get_sites(
				array(
					'path'   => '/' . $lang . '/',
					'number' => 1,
				)
			);
			if ( ! $sites ) {
				$out[ $lang ] = array(
					'site_id'   => 0,
					'next_step' => 'create-site {language:"' . $lang . '"}',
				);
				continue;
			}
			$site      = $sites[0];
			$id        = (int) $site->blog_id;
			$settings  = Core::on_site(
				$id,
				static function () {
					return array(
						'language'    => get_option( 'tfv_nm_language', '' ),
						'blog_public' => (int) get_option( 'blog_public', 0 ),
						'front'       => (int) get_option( 'page_on_front' ),
						'pages'       => (int) wp_count_posts( 'page' )->publish,
						'drafts'      => (int) wp_count_posts( 'page' )->draft,
						'theme'       => get_stylesheet(),
					);
				}
			);
			$migration = null;
			foreach ( $reports as $key => $report ) {
				$parts = explode( ':', (string) $key );
				if ( 3 === count( $parts ) && (int) $parts[2] === $id ) {
					$migration = array(
						'source_site_id'      => (int) $parts[0],
						'source_root_page_id' => (int) $parts[1],
						'mode'                => isset( $report['mode'] ) ? $report['mode'] : 'draft',
						'pages'               => isset( $report['pages'] ) ? count( $report['pages'] ) : 0,
						'missing_media'       => isset( $report['missing_media'] ) ? count( $report['missing_media'] ) : 0,
						'unresolved_links'    => isset( $report['unresolved_links'] ) ? count( $report['unresolved_links'] ) : 0,
					);
				}
			}
			$layout = 0;
			foreach ( array_keys( $layouts ) as $key ) {
				$parts = explode( ':', (string) $key );
				if ( (int) end( $parts ) === $id ) {
					++$layout;
				}
			}
			$linked = 0;
			foreach ( $groups as $group ) {
				if ( isset( $group[ $lang ] ) && (int) $group[ $lang ]['site_id'] === $id ) {
					++$linked;
				}
			}
			$legacy = 0;
			$home   = trailingslashit( get_home_url( $id, '/' ) );
			foreach ( $redirects as $destination ) {
				if ( is_string( $destination ) && 0 === strpos( $destination, $home ) ) {
					++$legacy;
				}
			}
			$live = ! $site->archived && ! $site->deleted && $site->public && 1 === $settings['blog_public'];
			if ( $settings['language'] !== $lang ) {
				$next = 'cutover-language {language:"' . $lang . '", target_site_id:' . $id . ', source_root_page_id:<section root>}';
			} elseif ( ! $migration ) {
				$next = 'cutover-language {language:"' . $lang . '", target_site_id:' . $id . ', source_root_page_id:<section root>} (prepare is done; migration missing)';
			} elseif ( 'publish' !== $migration['mode'] ) {
				$next = 'migrate-section with mode publish (fix ' . $migration['missing_media'] . ' media / ' . $migration['unresolved_links'] . ' links first)';
			} elseif ( ! $layout ) {
				$next = 'sync-site-layout {source_site_id:' . $migration['source_site_id'] . ', target_site_id:' . $id . '}';
			} elseif ( ! $linked ) {
				$next = 'link-translations-auto';
			} elseif ( ! $live ) {
				$next = 'verify-site {site_id:' . $id . '}, then update-site {site_id:' . $id . ', archived:0, public:1} and update-site-settings {site_id:' . $id . ', blog_public:1}';
			} elseif ( ! $legacy && $migration['source_site_id'] === $main && $migration['source_root_page_id'] ) {
				$next = 'redirect-section {source_site_id:' . $main . ', source_root_page_id:' . $migration['source_root_page_id'] . ', target_site_id:' . $id . '}';
			} else {
				$next = 'done';
			}
			$out[ $lang ] = array(
				'site_id'            => $id,
				'url'                => get_home_url( $id, '/' ),
				'archived'           => (int) $site->archived,
				'public'             => $live,
				'prepared'           => $settings['language'] === $lang,
				'theme'              => $settings['theme'],
				'published_pages'    => $settings['pages'],
				'draft_pages'        => $settings['drafts'],
				'front_page_id'      => $settings['front'],
				'migration'          => $migration,
				'layout_resources'   => $layout,
				'translation_groups' => $linked,
				'legacy_redirects'   => $legacy,
				'next_step'          => $next,
			);
		}
		$all_live = true;
		foreach ( $out as $row ) {
			$all_live = $all_live && ! empty( $row['public'] );
		}
		$root = (bool) get_site_option( Root_Language::OPTION, false );
		return array(
			'main_site_id'          => $main,
			'languages'             => $out,
			'root_redirect_enabled' => $root,
			'next_step'             => $root ? 'done' : ( $all_live ? 'configure-root-redirect {enabled:true}' : 'finish every language first' ),
		);
	}

	/**
	 * Build translation groups from migration manifests: pages with the same
	 * relative path on different language sites belong together.
	 *
	 * @param array $payload Optional site_ids filter.
	 * @return array|\WP_Error
	 */
	public static function plan_auto_links( $payload ) {
		$only    = isset( $payload['site_ids'] ) && is_array( $payload['site_ids'] ) ? array_map( 'absint', $payload['site_ids'] ) : array();
		$groups  = array();
		$reports = (array) get_site_option( Section_Migration::REPORTS, array() );
		ksort( $reports );
		foreach ( $reports as $key => $report ) {
			$parts  = explode( ':', (string) $key );
			$target = 3 === count( $parts ) ? (int) $parts[2] : 0;
			if ( ! $target || ( $only && ! in_array( $target, $only, true ) ) || empty( $report['pages'] ) ) {
				continue;
			}
			$lang = Core::language( $target );
			if ( ! in_array( $lang, Root_Language::LANGUAGES, true ) ) {
				continue;
			}
			$home = trailingslashit( get_home_url( $target, '/' ) );
			foreach ( $report['pages'] as $row ) {
				$relative                  = trim( substr( (string) $row['target_url'], strlen( $home ) ), '/' );
				$group                     = 'auto-' . ( '' === $relative ? 'home' : sanitize_key( str_replace( '/', '-', $relative ) ) );
				$groups[ $group ][ $lang ] = array(
					'site_id' => $target,
					'post_id' => (int) $row['target_page_id'],
				);
			}
		}
		$groups = array_filter(
			$groups,
			static function ( $entries ) {
				return count( $entries ) >= 2;
			}
		);
		if ( ! $groups ) {
			return new \WP_Error( 'tfv_nm_auto_links_empty', 'No page exists on at least two migrated language sites yet.', array( 'status' => 409 ) );
		}
		ksort( $groups );
		return array(
			'site_ids' => $only,
			'groups'   => $groups,
		);
	}

	/**
	 * Save planned groups (merging with existing ones) with a rollback backup.
	 *
	 * @param array $data Plan.
	 * @return array
	 */
	public static function apply_auto_links( $data ) {
		$before = Links::groups();
		$backup = Operations::save_backup( 'link-translations', 0, $before );
		update_site_option( Links::OPTION, array_merge( $before, $data['groups'] ) );
		return array(
			'groups'    => count( $data['groups'] ),
			'backup_id' => $backup,
		);
	}

	/**
	 * Menus of a site with their top-level links.
	 *
	 * @param int $site_id Site.
	 * @return array|\WP_Error
	 */
	public static function list_navigation( $site_id ) {
		if ( ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown site.', array( 'status' => 404 ) );
		}
		return Core::on_site(
			$site_id,
			static function () {
				$menus = array();
				foreach ( get_posts(
					array(
						'post_type'   => 'wp_navigation',
						'post_status' => array( 'publish', 'draft' ),
						'numberposts' => 50,
					)
				) as $post ) {
					$links = array();
					foreach ( self::top_blocks( $post->post_content ) as $index => $block ) {
						$links[] = array(
							'index' => $index,
							'block' => $block['blockName'],
							'label' => isset( $block['attrs']['label'] ) ? $block['attrs']['label'] : '',
							'url'   => isset( $block['attrs']['url'] ) ? $block['attrs']['url'] : '',
						);
					}
					$menus[] = array(
						'id'     => (int) $post->ID,
						'title'  => $post->post_title,
						'status' => $post->post_status,
						'links'  => $links,
					);
				}
				return array( 'menus' => $menus );
			}
		);
	}

	/**
	 * Named top-level blocks of navigation content.
	 *
	 * @param string $content Content.
	 * @return array
	 */
	private static function top_blocks( $content ) {
		return array_values(
			array_filter(
				parse_blocks( $content ),
				static function ( $block ) {
					return ! empty( $block['blockName'] );
				}
			)
		);
	}

	/**
	 * Validate a navigation edit.
	 *
	 * @param array $payload Request.
	 * @return array|\WP_Error
	 */
	public static function plan_navigation( $payload ) {
		$site_id   = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		$operation = isset( $payload['operation'] ) ? sanitize_key( $payload['operation'] ) : '';
		$nav_id    = isset( $payload['navigation_id'] ) ? absint( $payload['navigation_id'] ) : 0;
		if ( ! $site_id || ! get_site( $site_id ) || ! in_array( $operation, self::NAV_OPS, true ) ) {
			return new \WP_Error( 'tfv_nm_nav_input', 'Choose site_id and operation: ' . implode( ', ', self::NAV_OPS ) . '.', array( 'status' => 400 ) );
		}
		$clean = array(
			'site_id'       => $site_id,
			'operation'     => $operation,
			'navigation_id' => 'create' === $operation ? 0 : $nav_id,
			'title'         => isset( $payload['title'] ) ? sanitize_text_field( $payload['title'] ) : '',
			'label'         => isset( $payload['label'] ) ? sanitize_text_field( $payload['label'] ) : '',
			'url'           => isset( $payload['url'] ) ? esc_url_raw( $payload['url'] ) : '',
			'page_id'       => isset( $payload['page_id'] ) ? absint( $payload['page_id'] ) : 0,
			'index'         => isset( $payload['index'] ) ? (int) $payload['index'] : -1,
			'to'            => isset( $payload['to'] ) ? (int) $payload['to'] : -1,
		);
		if ( in_array( $operation, array( 'create', 'rename' ), true ) && '' === $clean['title'] ) {
			return new \WP_Error( 'tfv_nm_nav_title', 'A title is required.', array( 'status' => 400 ) );
		}
		if ( 'add-link' === $operation && ( '' === $clean['label'] || ( ! $clean['url'] && ! $clean['page_id'] ) ) ) {
			return new \WP_Error( 'tfv_nm_nav_link', 'add-link needs a label and a url or page_id.', array( 'status' => 400 ) );
		}
		$check = Core::on_site(
			$site_id,
			static function () use ( $clean ) {
				if ( $clean['navigation_id'] ) {
					$post = get_post( $clean['navigation_id'] );
					if ( ! $post || 'wp_navigation' !== $post->post_type ) {
						return new \WP_Error( 'tfv_nm_nav_missing', 'Navigation not found on that site; use list-navigation.', array( 'status' => 404 ) );
					}
					$count = count( self::top_blocks( $post->post_content ) );
					if ( in_array( $clean['operation'], array( 'remove-link', 'move-link' ), true ) && ( $clean['index'] < 0 || $clean['index'] >= $count ) ) {
						return new \WP_Error( 'tfv_nm_nav_index', 'index out of range (0–' . ( $count - 1 ) . ').', array( 'status' => 400 ) );
					}
					return hash( 'sha256', $post->post_content . '|' . $post->post_title . '|' . $post->post_status );
				}
				if ( 'create' !== $clean['operation'] ) {
					return new \WP_Error( 'tfv_nm_nav_missing', 'navigation_id is required.', array( 'status' => 400 ) );
				}
				if ( $clean['page_id'] && 'page' !== get_post_type( $clean['page_id'] ) ) {
					return new \WP_Error( 'tfv_nm_page_missing', 'page_id is not a page on that site.', array( 'status' => 404 ) );
				}
				return 'absent';
			}
		);
		if ( is_wp_error( $check ) ) {
			return $check;
		}
		$clean['current'] = $check;
		return $clean;
	}

	/**
	 * Apply a navigation edit with a backup.
	 *
	 * @param array $data Plan.
	 * @return array|\WP_Error
	 */
	public static function apply_navigation( $data ) {
		$site_id = (int) $data['site_id'];
		$before  = Core::on_site(
			$site_id,
			static function () use ( $data ) {
				return $data['navigation_id'] ? get_post( $data['navigation_id'], ARRAY_A ) : null;
			}
		);
		$backup  = Operations::save_backup(
			'manage-navigation',
			$site_id,
			array(
				'post'    => $before,
				'created' => 0,
			)
		);
		$result  = Core::on_site(
			$site_id,
			static function () use ( $data, $backup, $before ) {
				if ( 'create' === $data['operation'] ) {
					$id = wp_insert_post(
						array(
							'post_type'    => 'wp_navigation',
							'post_status'  => 'publish',
							'post_title'   => $data['title'],
							'post_content' => '',
						),
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					Operations::update_backup_state(
						$backup,
						array(
							'post'    => null,
							'created' => (int) $id,
						)
					);
					return array( 'navigation_id' => (int) $id );
				}
				$id = (int) $data['navigation_id'];
				if ( 'delete' === $data['operation'] ) {
					wp_trash_post( $id );
					return array(
						'navigation_id' => $id,
						'status'        => 'trash',
					);
				}
				if ( 'rename' === $data['operation'] ) {
					wp_update_post(
						array(
							'ID'         => $id,
							'post_title' => $data['title'],
						)
					);
					return array( 'navigation_id' => $id );
				}
				$blocks = self::top_blocks( $before['post_content'] );
				if ( 'add-link' === $data['operation'] ) {
					$attrs = array(
						'label' => $data['label'],
						'url'   => $data['page_id'] ? get_permalink( $data['page_id'] ) : $data['url'],
						'kind'  => $data['page_id'] ? 'post-type' : 'custom',
					);
					if ( $data['page_id'] ) {
						$attrs['type'] = 'page';
						$attrs['id']   = (int) $data['page_id'];
					}
					$link     = array(
						'blockName'    => 'core/navigation-link',
						'attrs'        => $attrs,
						'innerBlocks'  => array(),
						'innerHTML'    => '',
						'innerContent' => array(),
					);
					$position = $data['index'] >= 0 && $data['index'] <= count( $blocks ) ? $data['index'] : count( $blocks );
					array_splice( $blocks, $position, 0, array( $link ) );
				} elseif ( 'remove-link' === $data['operation'] ) {
					array_splice( $blocks, $data['index'], 1 );
				} elseif ( 'move-link' === $data['operation'] ) {
					$moved = array_splice( $blocks, $data['index'], 1 );
					$to    = max( 0, min( $data['to'], count( $blocks ) ) );
					array_splice( $blocks, $to, 0, $moved );
				}
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $id,
							'post_content' => serialize_blocks( $blocks ),
						)
					)
				);
				return array(
					'navigation_id' => $id,
					'links'         => count( $blocks ),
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
	 * Undo a navigation edit.
	 *
	 * @param int   $site_id Site.
	 * @param array $state Snapshot.
	 * @return true
	 */
	public static function restore_navigation( $site_id, $state ) {
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				if ( ! empty( $state['created'] ) ) {
					wp_delete_post( (int) $state['created'], true );
				}
				if ( ! empty( $state['post'] ) ) {
					if ( 'trash' === get_post_status( $state['post']['ID'] ) ) {
						wp_untrash_post( $state['post']['ID'] );
					}
					wp_update_post( wp_slash( $state['post'] ) );
				}
				return true;
			}
		);
	}

	/**
	 * Validate site settings.
	 *
	 * @param array $payload Request.
	 * @return array|\WP_Error
	 */
	public static function plan_settings( $payload ) {
		$site_id  = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		$settings = isset( $payload['settings'] ) && is_array( $payload['settings'] ) ? $payload['settings'] : array_intersect_key( $payload, array_flip( self::SITE_SETTINGS ) );
		if ( ! $site_id || ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown site.', array( 'status' => 404 ) );
		}
		$clean = array();
		foreach ( $settings as $key => $value ) {
			if ( ! in_array( $key, self::SITE_SETTINGS, true ) || ! is_scalar( $value ) ) {
				return new \WP_Error( 'tfv_nm_setting', 'Allowed settings: ' . implode( ', ', self::SITE_SETTINGS ) . '.', array( 'status' => 400 ) );
			}
			$clean[ $key ] = in_array( $key, array( 'page_on_front', 'page_for_posts', 'posts_per_page', 'blog_public', 'site_icon' ), true ) ? absint( $value ) : sanitize_text_field( $value );
		}
		if ( isset( $clean['show_on_front'] ) && ! in_array( $clean['show_on_front'], array( 'page', 'posts' ), true ) ) {
			return new \WP_Error( 'tfv_nm_setting', 'show_on_front must be page or posts.', array( 'status' => 400 ) );
		}
		if ( ! $clean ) {
			return new \WP_Error( 'tfv_nm_setting', 'Nothing to change.', array( 'status' => 400 ) );
		}
		return array(
			'site_id'  => $site_id,
			'settings' => $clean,
		);
	}

	/**
	 * Save settings; the backup restores old values (update-site rollback).
	 *
	 * @param array $data Plan.
	 * @return array
	 */
	public static function apply_settings( $data ) {
		$before = Core::on_site(
			$data['site_id'],
			static function () use ( $data ) {
				$old = array();
				foreach ( array_keys( $data['settings'] ) as $key ) {
					$old[ $key ] = get_option( $key );
				}
				return $old;
			}
		);
		$backup = Operations::save_backup( 'update-site-settings', $data['site_id'], $before );
		Core::on_site(
			$data['site_id'],
			static function () use ( $data ) {
				foreach ( $data['settings'] as $key => $value ) {
					update_option( $key, $value );
				}
			}
		);
		return array(
			'site_id'   => $data['site_id'],
			'settings'  => $data['settings'],
			'backup_id' => $backup,
		);
	}

	/**
	 * Validate a media upload from a public URL or base64 data.
	 *
	 * @param array $payload Request.
	 * @return array|\WP_Error
	 */
	public static function plan_media( $payload ) {
		$site_id = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		$url     = isset( $payload['url'] ) ? esc_url_raw( $payload['url'] ) : '';
		$data    = isset( $payload['data'] ) ? (string) $payload['data'] : '';
		$name    = isset( $payload['filename'] ) ? sanitize_file_name( $payload['filename'] ) : ( $url ? sanitize_file_name( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) : '' );
		if ( ! $site_id || ! get_site( $site_id ) || ( ! $url && ! $data ) || ! $name ) {
			return new \WP_Error( 'tfv_nm_media_input', 'site_id plus url or data (base64) and filename are required.', array( 'status' => 400 ) );
		}
		$type = wp_check_filetype( $name );
		if ( empty( $type['type'] ) ) {
			return new \WP_Error( 'tfv_nm_media_type', 'File type not allowed by WordPress.', array( 'status' => 400 ) );
		}
		if ( $data && strlen( $data ) > 10 * 1024 * 1024 * 4 / 3 ) {
			return new \WP_Error( 'tfv_nm_media_size', 'Base64 uploads are limited to 10 MiB; use url for larger files.', array( 'status' => 413 ) );
		}
		return array(
			'site_id'  => $site_id,
			'url'      => $url,
			'data'     => $data,
			'filename' => $name,
			'title'    => isset( $payload['title'] ) ? sanitize_text_field( $payload['title'] ) : '',
			'alt'      => isset( $payload['alt'] ) ? sanitize_text_field( $payload['alt'] ) : '',
		);
	}

	/**
	 * Upload a file to a site's media library.
	 *
	 * @param array $data Plan.
	 * @return array|\WP_Error
	 */
	public static function apply_media( $data ) {
		if ( $data['url'] ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$tmp = download_url( $data['url'], 60 );
			if ( is_wp_error( $tmp ) ) {
				return $tmp;
			}
			$bytes = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temporary download.
			wp_delete_file( $tmp );
		} else {
			$bytes = base64_decode( $data['data'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- File upload payload.
			if ( false === $bytes ) {
				return new \WP_Error( 'tfv_nm_media_data', 'Invalid base64 data.', array( 'status' => 400 ) );
			}
		}
		if ( ! $bytes || strlen( $bytes ) > 20 * 1024 * 1024 ) {
			return new \WP_Error( 'tfv_nm_media_size', 'Empty file or over 20 MiB.', array( 'status' => 413 ) );
		}
		$id = Core::on_site(
			$data['site_id'],
			static function () use ( $data, $bytes ) {
				$upload = wp_upload_bits( $data['filename'], null, $bytes );
				if ( ! empty( $upload['error'] ) ) {
					return new \WP_Error( 'tfv_nm_media_upload', $upload['error'], array( 'status' => 500 ) );
				}
				$type = wp_check_filetype_and_ext( $upload['file'], $data['filename'] );
				if ( empty( $type['type'] ) ) {
					wp_delete_file( $upload['file'] );
					return new \WP_Error( 'tfv_nm_media_type', 'File content does not match an allowed type.', array( 'status' => 400 ) );
				}
				$id = wp_insert_attachment(
					array(
						'post_title'     => $data['title'] ? $data['title'] : sanitize_file_name( pathinfo( $data['filename'], PATHINFO_FILENAME ) ),
						'post_status'    => 'inherit',
						'post_mime_type' => $type['type'],
						'guid'           => $upload['url'],
					),
					$upload['file'],
					0,
					true
				);
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				require_once ABSPATH . 'wp-admin/includes/image.php';
				// Video and audio metadata (wp_read_video_metadata) live in media.php.
				require_once ABSPATH . 'wp-admin/includes/media.php';
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
				if ( $data['alt'] ) {
					update_post_meta( $id, '_wp_attachment_image_alt', $data['alt'] );
				}
				return array(
					'attachment_id' => (int) $id,
					'url'           => wp_get_attachment_url( $id ),
					'mime'          => $type['type'],
				);
			}
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$id['backup_id'] = Operations::save_backup( 'upload-media', $data['site_id'], array( 'created' => $id['attachment_id'] ) );
		return $id;
	}

	/**
	 * Plan a full language cutover: prepare, migrate and publish, layout,
	 * translation links. Validates every step that can be checked up front.
	 *
	 * @param array $payload Request.
	 * @return array|\WP_Error
	 */
	public static function plan_cutover( $payload ) {
		// Execution re-validates the stored plan: turn it back into a request.
		if ( isset( $payload['prepare'], $payload['migrate'] ) ) {
			$payload = array(
				'source_site_id'      => $payload['migrate']['source_site_id'],
				'target_site_id'      => $payload['migrate']['target_site_id'],
				'source_root_page_id' => $payload['migrate']['source_root_page_id'],
				'mode'                => $payload['migrate']['mode'],
				'overwrite_policy'    => $payload['migrate']['overwrite_policy'],
				'language'            => $payload['prepare']['language'],
				'title'               => $payload['prepare']['title'],
				'sync_layout'         => $payload['layout'],
				'layout_overwrite'    => $payload['layout_overwrite'],
				'link_translations'   => $payload['link'],
			);
		}
		$source   = isset( $payload['source_site_id'] ) ? absint( $payload['source_site_id'] ) : get_main_site_id();
		$target   = isset( $payload['target_site_id'] ) ? absint( $payload['target_site_id'] ) : 0;
		$language = isset( $payload['language'] ) ? sanitize_key( $payload['language'] ) : '';
		$prepare  = Network_Cutover::plan_prepare(
			array(
				'source_site_id' => $source,
				'target_site_id' => $target,
				'language'       => $language,
				'title'          => isset( $payload['title'] ) ? $payload['title'] : 'Croatia Classic Tours',
				'activate_site'  => false,
			)
		);
		if ( is_wp_error( $prepare ) ) {
			return $prepare;
		}
		$migrate = Section_Migration::plan(
			array(
				'source_site_id'      => $source,
				'source_root_page_id' => isset( $payload['source_root_page_id'] ) ? absint( $payload['source_root_page_id'] ) : 0,
				'target_site_id'      => $target,
				'mode'                => isset( $payload['mode'] ) && 'draft' === $payload['mode'] ? 'draft' : 'publish',
				'overwrite_policy'    => isset( $payload['overwrite_policy'] ) ? $payload['overwrite_policy'] : 'skip',
			)
		);
		if ( is_wp_error( $migrate ) ) {
			return $migrate;
		}
		return array(
			'prepare'          => $prepare,
			'migrate'          => $migrate,
			'layout'           => ! isset( $payload['sync_layout'] ) || ! empty( $payload['sync_layout'] ),
			'layout_overwrite' => ! empty( $payload['layout_overwrite'] ),
			'link'             => ! isset( $payload['link_translations'] ) || ! empty( $payload['link_translations'] ),
		);
	}

	/**
	 * Run the cutover steps in order and stop at the first failure. Every
	 * step keeps its backup; the returned backup_id undoes all of them.
	 *
	 * @param array $data Plan.
	 * @return array
	 */
	public static function apply_cutover( $data ) {
		$steps    = array();
		$children = array();
		$target   = (int) $data['migrate']['target_site_id'];
		$record   = static function ( $name, $result ) use ( &$steps, &$children ) {
			if ( is_wp_error( $result ) ) {
				$steps[] = array(
					'step'  => $name,
					'ok'    => false,
					'error' => $result->get_error_message(),
					'code'  => $result->get_error_code(),
				);
				return false;
			}
			if ( ! empty( $result['backup_id'] ) ) {
				$children[] = $result['backup_id'];
			}
			$steps[] = array(
				'step'   => $name,
				'ok'     => true,
				'result' => $result,
			);
			return true;
		};
		$ok       = $record( 'prepare-site', Network_Cutover::prepare( $data['prepare'] ) );
		if ( $ok ) {
			$migrated = Section_Migration::migrate( $data['migrate'] );
			$ok       = $record( 'migrate-section', $migrated );
			if ( $ok && 'publish' === $data['migrate']['mode'] && empty( $migrated['published'] ) ) {
				$steps[ count( $steps ) - 1 ]['ok'] = false;
				$ok                                 = false;
			}
		}
		if ( $ok && $data['layout'] ) {
			$plan = Layout_Sync::plan_site(
				array(
					'source_site_id' => $data['migrate']['source_site_id'],
					'target_site_id' => $target,
					'overwrite'      => $data['layout_overwrite'],
				)
			);
			if ( is_wp_error( $plan ) && 'tfv_nm_layout_empty' === $plan->get_error_code() ) {
				$steps[] = array(
					'step'    => 'sync-site-layout',
					'ok'      => true,
					'skipped' => 'nothing to copy',
				);
			} else {
				$ok = $record( 'sync-site-layout', is_wp_error( $plan ) ? $plan : Layout_Sync::apply_site( $plan ) );
			}
		}
		if ( $ok && $data['link'] ) {
			$plan = self::plan_auto_links( array() );
			if ( is_wp_error( $plan ) ) {
				$steps[] = array(
					'step'    => 'link-translations-auto',
					'ok'      => true,
					'skipped' => $plan->get_error_message(),
				);
			} else {
				$ok = $record( 'link-translations-auto', self::apply_auto_links( $plan ) );
			}
		}
		$backup = Operations::save_backup( 'cutover-language', $target, array( 'children' => $children ) );
		$status = self::status();
		$lang   = $data['prepare']['language'];
		return array(
			'target_site_id' => $target,
			'completed'      => $ok,
			'steps'          => $steps,
			'backup_id'      => $backup,
			'next_step'      => isset( $status['languages'][ $lang ]['next_step'] ) ? $status['languages'][ $lang ]['next_step'] : '',
		);
	}

	/**
	 * Machine-readable next action for common refusals.
	 *
	 * @param \WP_Error $error Error.
	 * @return \WP_Error
	 */
	public static function hint( $error ) {
		$hints = array(
			'tfv_nm_writes_disabled'         => 'Ask a Super Admin to enable Network Admin > TFV Network Manager > AI & MCP Permissions.',
			'tfv_nm_preview_expired'         => 'Call get-sync-preview again with the same action and payload, then retry with the new token.',
			'tfv_nm_stale_preview'           => 'Call get-sync-preview again; the source or target changed.',
			'tfv_nm_stale_section'           => 'Call get-sync-preview again; source pages changed.',
			'tfv_nm_confirmation_required'   => 'Send the exact confirmation string returned by get-sync-preview.',
			'tfv_nm_action_mismatch'         => 'Call the ability named in the preview action.',
			'tfv_nm_slug_collision'          => 'Check the target page with get-page, then re-run with overwrite_policy replace.',
			'tfv_nm_mapped_page_conflict'    => 'Use mode publish, or inspect the target page with get-page / manage-page.',
			'tfv_nm_layout_preserved'        => 'Re-run sync-site-layout (or sync-layout) with overwrite true.',
			'tfv_nm_internal_url'            => 'Migrate and publish the linked section with migrate-section mode publish, or fix the link with manage-navigation.',
			'tfv_nm_embedded_link'           => 'Migrate and publish the linked pages first, then retry.',
			'tfv_nm_page_dependency'         => 'Migrate the linked pages with migrate-section first.',
			'tfv_nm_unpublished_nav_target'  => 'Publish the target page with manage-page operation publish, then retry.',
			'tfv_nm_navigation_dependency'   => 'Run sync-site-layout; it copies menus before headers.',
			'tfv_nm_theme_mismatch'          => 'Activate the same block theme on the target site first.',
			'tfv_nm_prepare_input'           => 'Create the language site with create-site (path /de/, /en/, /fr/ or /hr/) and use its site_id.',
			'tfv_nm_media_missing'           => 'Upload the file to the target with upload-media, then update the page with manage-page.',
			'tfv_nm_styles_media'            => 'Upload the referenced images to the target with upload-media, or remove them from Global Styles.',
			'tfv_nm_front_page'              => 'Use manage-page set-front on another page first.',
			'tfv_nm_root_inventory'          => 'Pass source_root_page_id of the language section root (see list-pages on the main site).',
			'tfv_nm_redirect_manifest'       => 'Run migrate-section for that section first.',
			'tfv_nm_activation_not_verified' => 'Run verify-site and fix the reported errors.',
			'tfv_nm_auto_links_empty'        => 'Migrate at least two language sites first.',
			'tfv_nm_forbidden'               => 'Log in as a network Super Admin.',
			'tfv_nm_publish_not_draft'       => 'This page is already live; change it with manage-page operation update.',
			'tfv_nm_template_missing'        => 'Copy the template with sync-layout kind template (or sync-site-layout), or omit template to use the default.',
			'tfv_nm_invalid'                 => 'Check the payload keys for this action in tfv-studio/get-ai-guide (or the get-sync-preview description).',
			'tfv_nm_invalid_input'           => 'Send only the documented keys; see tfv-studio/get-ai-guide.',
			'tfv_nm_block_missing'           => 'Use the outline paths returned by get-page.',
		);
		$code  = $error->get_error_code();
		if ( isset( $hints[ $code ] ) ) {
			$data = $error->get_error_data();
			$data = is_array( $data ) ? $data : array();
			$error->add_data( array_merge( $data, array( 'next_action' => $hints[ $code ] ) ) );
		}
		return $error;
	}
}
