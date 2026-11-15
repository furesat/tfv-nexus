<?php
/**
 * Confirmed network operations. All AI mutations require expiring previews.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Operations operations for authorized network administrators.
 */
final class Operations {
	const WRITE_OPTION = 'tfv_nm_ai_writes_enabled';
	const BACKUPS      = 'tfv_nm_backups_v1';
	const MAPPINGS     = 'tfv_nm_synced_posts_v1';
	const PREVIEW_TTL  = 600;
	const BACKUP_LIMIT = 80;

	/**
	 * Handle writes enabled for the network.
	 *
	 * @return mixed
	 */
	public static function writes_enabled() {
		return (bool) get_site_option( self::WRITE_OPTION, false );
	}

	/**
	 * Handle set writes enabled for the network.
	 *
	 * @param mixed $enabled Parameter for set_writes_enabled.
	 * @return mixed
	 */
	public static function set_writes_enabled( $enabled ) {
		if ( ! Core::permitted( 'manage_network_options' ) ) {
			return new \WP_Error( 'tfv_nm_forbidden', 'Only a Super Admin may enable AI writes.', array( 'status' => 403 ) );
		}
		update_site_option( self::WRITE_OPTION, (bool) $enabled );
		Core::audit( 'ai-write-access', 'ok', array( 'enabled' => (int) $enabled ) );
		return array( 'enabled' => (bool) $enabled );
	}

	/**
	 * Handle preview for the network.
	 *
	 * @param mixed $args Parameter for preview.
	 * @return mixed
	 */
	public static function preview( $args ) {
		$guard = Core::guard();
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$action  = isset( $args['action'] ) ? sanitize_key( $args['action'] ) : '';
		$allowed = array( 'create-site', 'update-site', 'configure-language', 'link-translations', 'sync-design', 'sync-content', 'migrate-content', 'sync-layout', 'publish-page', 'rollback-operation', 'migrate-section', 'prepare-site', 'redirect-section', 'configure-root-redirect', 'sync-site-layout', 'manage-page', 'create-synced-pattern', 'cutover-language', 'link-translations-auto', 'manage-navigation', 'update-site-settings', 'upload-media', 'update-global-styles', 'fix-media', 'apply-block-style', 'sync-block-styles' );
		if ( ! in_array( $action, $allowed, true ) ) {
			return new \WP_Error( 'tfv_nm_unknown_action', 'Unknown preview action.', array( 'status' => 400 ) );
		}
		$payload = isset( $args['payload'] ) && is_array( $args['payload'] ) ? $args['payload'] : array();
		$plan    = self::plan( $action, $payload );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}
		$token = wp_generate_password( 40, false, false );
		set_site_transient(
			'tfv_nm_prev_' . $token,
			array(
				'user'    => get_current_user_id(),
				'action'  => $action,
				'plan'    => $plan,
				'created' => time(),
			),
			self::PREVIEW_TTL
		);
		return array(
			'action'         => $action,
			'preview_token'  => $token,
			'confirmation'   => 'CONFIRM ' . strtoupper( $action ),
			'expires_in'     => self::PREVIEW_TTL,
			'summary'        => $plan['summary'],
			'warnings'       => $plan['warnings'],
			'changes'        => $plan['changes'],
			'live_migration' => false,
		);
	}

	/**
	 * Handle error for the network.
	 *
	 * @param mixed $message Parameter for error.
	 * @param mixed $code Parameter for error.
	 * @param mixed $status Parameter for error.
	 * @return mixed
	 */
	private static function error( $message, $code = 'tfv_nm_invalid', $status = 400 ) {
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * Handle site id for the network.
	 *
	 * @param mixed $value Parameter for site_id.
	 * @return mixed
	 */
	private static function site_id( $value ) {
		$id = absint( $value );
		return $id && get_site( $id ) ? $id : 0;
	}

	/**
	 * Accept the key names AI agents commonly guess, so a request is not
	 * refused only because of naming.
	 *
	 * @param string $action Action.
	 * @param mixed  $payload Raw payload.
	 * @return array
	 */
	public static function normalize( $action, $payload ) {
		$payload = is_array( $payload ) ? $payload : array();
		$alias   = static function ( &$data, $target, $names ) {
			if ( isset( $data[ $target ] ) ) {
				return;
			}
			foreach ( $names as $name ) {
				if ( isset( $data[ $name ] ) ) {
					$data[ $target ] = $data[ $name ];
					unset( $data[ $name ] );
					return;
				}
			}
		};
		$alias( $payload, 'source_site_id', array( 'from_site_id', 'source_site', 'from_site', 'source' ) );
		$alias( $payload, 'target_site_id', array( 'to_site_id', 'target_site', 'to_site', 'target' ) );
		$alias( $payload, 'site_id', array( 'site', 'blog_id' ) );
		if ( in_array( $action, array( 'sync-content', 'migrate-content', 'publish-page', 'manage-page' ), true ) ) {
			$alias( $payload, 'post_id', array( 'page_id', 'source_post_id', 'source_page_id', 'id' ) );
		}
		switch ( $action ) {
			case 'link-translations':
				$alias( $payload, 'group', array( 'group_key', 'key', 'translation_key', 'group_id', 'name' ) );
				$alias( $payload, 'entries', array( 'translations', 'mappings', 'pages', 'items', 'links' ) );
				if ( isset( $payload['entries'] ) && is_array( $payload['entries'] ) ) {
					foreach ( $payload['entries'] as &$entry ) {
						if ( is_array( $entry ) ) {
							$alias( $entry, 'post_id', array( 'page_id', 'id' ) );
							$alias( $entry, 'language', array( 'lang', 'code', 'locale' ) );
							if ( isset( $entry['site_id'] ) && empty( $entry['language'] ) ) {
								$entry['language'] = Core::language( (int) $entry['site_id'] );
							}
						}
					}
					unset( $entry );
					if ( empty( $payload['group'] ) ) {
						$first            = reset( $payload['entries'] );
						$payload['group'] = is_array( $first ) && isset( $first['site_id'], $first['post_id'] ) ? 'translation-' . absint( $first['site_id'] ) . '-' . absint( $first['post_id'] ) : '';
					}
				}
				break;
			case 'sync-layout':
				$alias( $payload, 'source_post_id', array( 'navigation_id', 'menu_id', 'post_id', 'nav_id' ) );
				$alias( $payload, 'slug', array( 'template_slug', 'part', 'name' ) );
				if ( isset( $payload['kind'] ) ) {
					$kind  = strtolower( str_replace( '_', '-', (string) $payload['kind'] ) );
					$kinds = array(
						'header'           => 'template-part',
						'footer'           => 'template-part',
						'template-parts'   => 'template-part',
						'templatepart'     => 'template-part',
						'part'             => 'template-part',
						'wp-template-part' => 'template-part',
						'menu'             => 'navigation',
						'nav'              => 'navigation',
						'wp-navigation'    => 'navigation',
						'styles'           => 'global-styles',
						'globalstyles'     => 'global-styles',
						'theme-styles'     => 'global-styles',
						'wp-global-styles' => 'global-styles',
						'wp-template'      => 'template',
						'page-template'    => 'template',
					);
					if ( in_array( $kind, array( 'header', 'footer' ), true ) && empty( $payload['slug'] ) ) {
						$payload['slug'] = $kind;
					}
					$payload['kind'] = isset( $kinds[ $kind ] ) ? $kinds[ $kind ] : $kind;
				}
				break;
			case 'update-site':
				$alias( $payload, 'title', array( 'name', 'blogname', 'site_title' ) );
				break;
			case 'migrate-section':
			case 'cutover-language':
			case 'redirect-section':
				$alias( $payload, 'source_root_page_id', array( 'root_page_id', 'source_root_id', 'section_root_id', 'root_id', 'source_page_id' ) );
				$alias( $payload, 'overwrite_policy', array( 'policy', 'on_conflict' ) );
				break;
			case 'manage-navigation':
				$alias( $payload, 'navigation_id', array( 'menu_id', 'nav_id', 'post_id' ) );
				break;
			case 'upload-media':
				$alias( $payload, 'data', array( 'content_base64', 'base64', 'file_base64' ) );
				$alias( $payload, 'alt', array( 'alt_text' ) );
				break;
			case 'apply-block-style':
				$alias( $payload, 'class', array( 'from_class', 'class_name', 'css_class' ) );
				$alias( $payload, 'style', array( 'block_style', 'style_name', 'to_style' ) );
				$alias( $payload, 'post_ids', array( 'ids', 'posts', 'page_ids' ) );
				break;
			case 'fix-media':
				$alias( $payload, 'post_ids', array( 'ids', 'posts', 'page_ids' ) );
				$alias( $payload, 'alts', array( 'alt_texts', 'alt', 'alt_map' ) );
				if ( isset( $payload['post_id'] ) && ! isset( $payload['post_ids'] ) ) {
					$payload['post_ids'] = array( $payload['post_id'] );
					unset( $payload['post_id'] );
				}
				break;
		}
		return $payload;
	}

	/**
	 * Handle plan for the network.
	 *
	 * @param mixed $action Parameter for plan.
	 * @param mixed $payload Parameter for plan.
	 * @return mixed
	 */
	private static function plan( $action, $payload ) {
		$payload  = self::normalize( $action, $payload );
		$changes  = array();
		$warnings = array();
		$clean    = array();
		switch ( $action ) {
			case 'create-site':
				$clean = Site_Creation::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[]  = 'Create a new site ' . $clean['domain'] . $clean['path'];
				$changes[]  = 'Assign existing user ' . $clean['admin_user_id'] . ' as administrator of the new site only';
				$warnings[] = 'LIVE CHANGE: a new site is created. No existing site content, roles or language mappings are changed.';
				$warnings[] = 'Creating sites is not automatically reversible. Remove the new site manually in Network Admin if needed.';
				if ( ! $clean['public'] ) {
					$warnings[] = 'Search engines are discouraged. This is not password protection: visitors can still open the site URL.';
				}
				break;
			case 'update-site':
			case 'configure-language':
				$id = self::site_id( isset( $payload['site_id'] ) ? $payload['site_id'] : 0 );
				if ( ! $id ) {
					return self::error( 'Target site does not exist.' );
				}
				if ( 'update-site' === $action ) {
					$title = sanitize_text_field( isset( $payload['title'] ) ? $payload['title'] : '' );
					$clean = array( 'site_id' => $id );
					if ( '' !== $title ) {
						$clean['title'] = $title;
						$changes[]      = 'Update site title for blog ' . $id;
					}
					// Optional status flags: archive/un-archive and search-engine visibility.
					foreach ( array( 'archived', 'public' ) as $flag ) {
						if ( isset( $payload[ $flag ] ) && '' !== $payload[ $flag ] ) {
							$clean[ $flag ] = rest_sanitize_boolean( $payload[ $flag ] ) ? 1 : 0;
						}
					}
					if ( isset( $clean['archived'] ) || isset( $clean['public'] ) ) {
						if ( get_main_site_id() === $id ) {
							return self::error( 'The main site cannot be archived or hidden through Network Manager.' );
						}
						if ( isset( $clean['archived'] ) ) {
							$changes[] = ( $clean['archived'] ? 'Archive' : 'Un-archive' ) . ' blog ' . $id;
						}
						if ( isset( $clean['public'] ) ) {
							$changes[] = ( $clean['public'] ? 'Allow' : 'Discourage' ) . ' search engines for blog ' . $id;
						}
					}
					if ( count( $clean ) < 2 ) {
						return self::error( 'Send at least one of: title, archived (0/1), public (0/1). Domain/path edits are disabled in v1 for URL safety.' );
					}
				} else {
					$lang = isset( $payload['language'] ) ? sanitize_key( $payload['language'] ) : '';
					if ( ! isset( Core::LOCALES[ $lang ] ) ) {
						return self::error( 'Unsupported language.' );
					}
					$clean     = array(
						'site_id'  => $id,
						'language' => $lang,
					);
					$changes[] = 'Configure locale for blog ' . $id . ' to ' . Core::LOCALES[ $lang ];
				}
				break;
			case 'link-translations':
				$group = sanitize_key( isset( $payload['group'] ) ? $payload['group'] : '' );
				$items = isset( $payload['entries'] ) ? $payload['entries'] : array();
				// Re-read an already normalized preview without losing its language keys.
				if ( is_array( $items ) ) {
					foreach ( $items as $key => &$item ) {
						if ( is_string( $key ) && is_array( $item ) && ! isset( $item['language'] ) ) {
							$item['language'] = $key; }
					}
					unset( $item );
				}
				if ( ! $group ) {
					return self::error( 'Provide group (a key such as "home" or "reisen-istrien-classic").' );
				}
				if ( ! is_array( $items ) || count( $items ) < 2 || count( $items ) > 5 ) {
					return self::error( 'Provide entries: 2–5 items {language, site_id, post_id}, one per language site. Or use link-translations-auto.' );
				}
				$entries = array();
				foreach ( $items as $item ) {
					if ( ! is_array( $item ) ) {
						return self::error( 'Invalid entry.' ); }
					$lang = sanitize_key( isset( $item['language'] ) ? $item['language'] : '' );
					$id   = self::site_id( isset( $item['site_id'] ) ? $item['site_id'] : 0 );
					$post = isset( $item['post_id'] ) ? absint( $item['post_id'] ) : 0;
					if ( ! isset( Core::LOCALES[ $lang ] ) || ! $id || ! $post || isset( $entries[ $lang ] ) ) {
						return self::error( 'Each entry must have a distinct language, existing site and positive post ID.' );
					}
					if ( Core::language( $id ) !== $lang ) {
						return self::error( 'Site locale does not match the translation language.', 'tfv_nm_language_mismatch', 409 );
					}
					$valid = Core::on_site(
						$id,
						static function () use ( $post ) {
							$item = get_post( $post );
							return $item && 'page' === $item->post_type && 'trash' !== $item->post_status;
						}
					);
					if ( ! $valid ) {
						return self::error( 'Translation page missing or invalid.', 'tfv_nm_invalid_page', 404 ); }
					$entries[ $lang ] = array(
						'site_id' => $id,
						'post_id' => $post,
					);
				}
				$clean     = array(
					'group'   => $group,
					'entries' => $entries,
				);
				$changes[] = 'Link ' . count( $entries ) . ' translations in group ' . $group;
				break;
			case 'sync-content':
			case 'migrate-content':
				$source  = self::site_id( isset( $payload['source_site_id'] ) ? $payload['source_site_id'] : 0 );
				$target  = self::site_id( isset( $payload['target_site_id'] ) ? $payload['target_site_id'] : 0 );
				$post_id = absint( isset( $payload['post_id'] ) ? $payload['post_id'] : 0 );
				if ( ! $source || ! $target || $source === $target || ! $post_id ) {
					return self::error( 'Choose two distinct existing sites and a source page.' ); }
				$source_page = Core::on_site(
					$source,
					static function () use ( $post_id ) {
						$p = get_post( $post_id );
						return $p && 'page' === $p->post_type && 'trash' !== $p->post_status ? array(
							'id'       => $p->ID,
							'title'    => $p->post_title,
							'slug'     => $p->post_name,
							'modified' => $p->post_modified_gmt,
							'hash'     => hash( 'sha256', $p->post_content . $p->post_title ),
						) : null;
					}
				);
				if ( ! $source_page ) {
					return self::error( 'Source page not found.', 'tfv_nm_missing_page', 404 ); }
				$clean      = array(
					'source_site_id' => $source,
					'target_site_id' => $target,
					'post_id'        => $post_id,
					'fingerprint'    => $source_page['hash'],
					'overwrite'      => 'sync-content' === $action && ! empty( $payload['overwrite'] ),
				);
				$changes[]  = 'Copy page ' . $post_id . ' as a draft to site ' . $target . ' with attachment remapping';
				$warnings[] = 'Never publishes or changes the live URL. Target customizations are preserved unless explicitly overwritten.';
				$warnings[] = 'Embedded non-block raw HTML URLs and third-party metadata are not automatically rewritten.';
				break;
			case 'sync-design':
				$source = self::site_id( isset( $payload['source_site_id'] ) ? $payload['source_site_id'] : 0 );
				$target = self::site_id( isset( $payload['target_site_id'] ) ? $payload['target_site_id'] : 0 );
				if ( ! $source || ! $target || $source === $target ) {
					return self::error( 'Choose two distinct network sites.' ); }
				$design     = Core::on_site(
					$source,
					static function () {
						return get_option( \TFV\Studio\Design_System::OPTION, array() );
					}
				);
				$clean      = array(
					'source_site_id' => $source,
					'target_site_id' => $target,
					'fingerprint'    => hash( 'sha256', wp_json_encode( $design ) ),
					'overwrite'      => ! empty( $payload['overwrite'] ),
				);
				$changes[]  = 'Copy TFV design preset and tokens from site ' . $source . ' to site ' . $target;
				$warnings[] = 'Global Styles, menus, template parts and theme-specific customizations are excluded from the safe v1 synchronization scope.';
				break;
			case 'sync-layout':
				$from = self::site_id( isset( $payload['source_site_id'] ) ? $payload['source_site_id'] : 0 );
				$to   = self::site_id( isset( $payload['target_site_id'] ) ? $payload['target_site_id'] : 0 );
				$kind = isset( $payload['kind'] ) ? sanitize_key( $payload['kind'] ) : '';
				if ( ! $from || ! $to || $from === $to || ! in_array( $kind, array( 'template-part', 'template', 'navigation', 'global-styles' ), true ) ) {
					return self::error( 'Choose distinct source and target sites and kind: header, footer (or template-part with slug), template (with slug), navigation (with source_post_id) or global-styles. To copy everything at once use sync-site-layout.' );
				}
				if ( 'template' === $kind && empty( $payload['slug'] ) ) {
					return self::error( 'Enter the template slug (see get-layout-inventory).' );
				}
				$slug           = isset( $payload['slug'] ) ? sanitize_title( $payload['slug'] ) : '';
				$source_post_id = isset( $payload['source_post_id'] ) ? absint( $payload['source_post_id'] ) : 0;
				if ( 'template-part' === $kind && ! $slug ) {
					return self::error( 'Enter a source header/footer template part slug.' );
				}
				if ( 'navigation' === $kind && ! $source_post_id ) {
					return self::error( 'Enter the source navigation post ID (source_post_id, see get-layout-inventory or list-navigation), or use sync-site-layout to copy every menu.' );
				}
				$resource = Layout_Sync::inspect( $from, $kind, $slug, $source_post_id );
				if ( is_wp_error( $resource ) ) {
					return $resource;
				}
				$clean        = array(
					'source_site_id' => $from,
					'target_site_id' => $to,
					'kind'           => $kind,
					'slug'           => $resource['slug'],
					'source_post_id' => $resource['post_id'],
					'theme'          => $resource['theme'],
					'fingerprint'    => $resource['fingerprint'],
					'overwrite'      => ! empty( $payload['overwrite'] ),
				);
				$target_state = Layout_Sync::target_snapshot( $clean );
				if ( is_wp_error( $target_state ) ) {
					return $target_state;
				}
				$clean['target_hash'] = $target_state['hash'];
				$changes[]            = 'Copy ' . $kind . ' ' . $resource['slug'] . ' from blog ' . $from . ' to blog ' . $to;
				$warnings[]           = 'Both sites must use the same active block theme. Existing target customizations require explicit overwrite.';
				$warnings[]           = 'Sync navigation menus and linked pages before header/footer template parts. Automatic language translation is not performed.';
				$warnings[]           = 'Global Styles containing site-specific upload paths are blocked. This operation changes Site Editor records but never theme files.';
				if ( $target_state['id'] ) {
					$warnings[] = 'A target database override already exists (post ID ' . $target_state['id'] . ').';
				}
				break;
			case 'publish-page':
				$id      = self::site_id( isset( $payload['site_id'] ) ? $payload['site_id'] : 0 );
				$post_id = absint( isset( $payload['post_id'] ) ? $payload['post_id'] : 0 );
				if ( ! $id || ! $post_id ) {
					return self::error( 'Choose an existing target site and a draft page ID.' );
				}
				$draft = Publication::inspect( $id, $post_id );
				if ( is_wp_error( $draft ) ) {
					return $draft;
				}
				$clean      = array(
					'site_id'     => $id,
					'post_id'     => $post_id,
					'fingerprint' => $draft['fingerprint'],
				);
				$changes[]  = 'Publish page ' . $post_id . ' on site ' . $id . ' (slug: ' . $draft['slug'] . ')';
				$warnings[] = 'LIVE CHANGE: This immediately makes the target draft public. Review the translation, images, menu links and SEO before confirming.';
				$warnings[] = 'Publication does not change the homepage, link translations or menus. Rollback returns the page to draft only while it is unchanged; search/cache exposure cannot be undone.';
				break;
			case 'migrate-section':
				$clean = Section_Migration::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[] = ( 'publish' === $clean['mode'] ? 'Copy and publish ' : 'Stage ' ) . $clean['page_count'] . ' pages from site ' . $clean['source_site_id'] . ' to site ' . $clean['target_site_id'];
				if ( 'publish' === $clean['mode'] ) {
					$warnings[] = 'LIVE CHANGE: pages are copied as drafts first and published together only when every image was copied and no link still points to the old section; otherwise they stay drafts and the result lists what blocked publication.';
				}
				$warnings[] = 'Existing target pages on the same path require overwrite_policy replace. Rollback trashes created pages and restores previous ones.';
				break;
			case 'prepare-site':
				$clean = Network_Cutover::plan_prepare( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[]  = 'Prepare language site ' . $clean['target_site_id'] . ' without changing domain/path';
				$warnings[] = 'Run sync-site-layout after migrate-section to copy menus, header/footer and Global Styles in one step.';
				$warnings[] = 'Site remains archived/non-indexed until an explicitly requested and successful activation check.';
				break;
			case 'sync-site-layout':
				$clean = Layout_Sync::plan_site( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				foreach ( $clean['items'] as $item ) {
					$changes[] = 'Copy ' . $item['kind'] . ' "' . $item['label'] . '" from site ' . $clean['source_site_id'] . ' to site ' . $clean['target_site_id'];
				}
				$warnings[] = 'Menus are copied first, then header/footer, then Global Styles. Links are remapped to the published target pages; a resource whose links cannot be mapped is skipped and reported.';
				if ( ! $clean['overwrite'] ) {
					$warnings[] = 'Existing target customizations are kept; pass overwrite true to replace them.';
				}
				break;
			case 'cutover-language':
				$clean = Assistant::plan_cutover( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$target     = $clean['migrate']['target_site_id'];
				$changes[]  = 'Prepare site ' . $target . ' as ' . $clean['prepare']['language'] . ' (locale, theme mods, TFV design)';
				$changes[]  = ( 'publish' === $clean['migrate']['mode'] ? 'Copy and publish ' : 'Stage ' ) . $clean['migrate']['page_count'] . ' pages from site ' . $clean['migrate']['source_site_id'];
				$changes[]  = $clean['layout'] ? 'Copy menus, header/footer and Global Styles' : 'Skip layout copy';
				$changes[]  = $clean['link'] ? 'Link translations automatically from migration manifests' : 'Skip translation links';
				$warnings[] = 'LIVE CHANGE when mode is publish: pages go live on the language site (the site itself stays non-indexed until you make it public). Steps stop at the first failure; one rollback undoes every completed step.';
				break;
			case 'link-translations-auto':
				$clean = Assistant::plan_auto_links( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[]  = 'Create or update ' . count( $clean['groups'] ) . ' translation groups from migration manifests';
				$warnings[] = 'Pages with the same path on different language sites are linked; existing groups with the same key are replaced.';
				break;
			case 'manage-navigation':
				$clean = Assistant::plan_navigation( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[]  = ucfirst( $clean['operation'] ) . ' navigation ' . ( $clean['navigation_id'] ? $clean['navigation_id'] . ' ' : '' ) . 'on site ' . $clean['site_id'];
				$warnings[] = 'LIVE CHANGE: menus are public immediately. Rollback restores the previous menu.';
				break;
			case 'update-site-settings':
				$clean = Assistant::plan_settings( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				foreach ( $clean['settings'] as $key => $value ) {
					$changes[] = 'Set ' . $key . ' = ' . $value . ' on site ' . $clean['site_id'];
				}
				$warnings[] = 'LIVE CHANGE: settings apply immediately. Rollback restores the previous values.';
				break;
			case 'update-global-styles':
				$clean = Global_Styles::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				if ( isset( $clean['css'] ) ) {
					$changes[] = 'Replace the Global Styles CSS of site ' . $clean['site_id'] . ' (' . strlen( $clean['css'] ) . ' bytes, ' . substr_count( $clean['css'], '!important' ) . ' !important)';
				}
				if ( isset( $clean['palette_add'] ) ) {
					$changes[] = 'Add or update ' . count( $clean['palette_add'] ) . ' palette colors on site ' . $clean['site_id'];
				}
				$warnings[] = 'LIVE CHANGE: the site styles change at once. WordPress keeps a revision (Styles → Revisions); rollback-operation restores the previous version.';
				break;
			case 'sync-block-styles':
				$clean = Style_Migration::plan_sync( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[]  = 'Copy ' . count( $clean['styles'] ) . ' block styles (' . implode( ', ', array_keys( $clean['styles'] ) ) . ') from site ' . $clean['source_site_id'] . ' to site ' . $clean['target_site_id'];
				$warnings[] = 'LIVE CHANGE: blocks on the target that use these styles change look at once. Styles with the same name are replaced; others on the target stay. Rollback restores the previous styles.';
				break;
			case 'apply-block-style':
				$clean = Style_Migration::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes = $clean['preview'] ? $clean['preview'] : array( 'No block on site ' . $clean['site_id'] . ' has the classes ' . implode( ', ', wp_list_pluck( $clean['map'], 'class' ) ) . '.' );
				foreach ( array_slice( $clean['skipped'], 0, 50 ) as $skip ) {
					$warnings[] = 'Skipped ' . $skip;
				}
				unset( $clean['preview'], $clean['skipped'] );
				foreach ( $clean['map'] as $rule ) {
					$warnings[] = 'LIVE CHANGE: blocks with ' . $rule['class'] . ( $rule['block'] ? ' (' . $rule['block'] . ')' : '' ) . ( $rule['style'] ? ' get is-style-' . $rule['style'] : '' ) . ( $rule['remove_class'] ? ' and lose the class' : '' ) . '.';
				}
				$warnings[] = 'Rollback restores the content.';
				break;
			case 'fix-media':
				$clean = Media_Fix::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$preview = $clean['preview'];
				unset( $clean['preview'] );
				$changes    = $preview ? array_slice( $preview, 0, 200 ) : array( 'No image on site ' . $clean['site_id'] . ' needs a media link or alt text (images without a known source or alt are left as they are).' );
				$warnings[] = 'LIVE CHANGE: the image markup of ' . count( $clean['post_ids'] ) . ' checked posts may change. Files from other network sites are copied into this media library. Rollback restores the content and removes the copies.';
				break;
			case 'upload-media':
				$clean = Assistant::plan_media( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[] = 'Upload ' . $clean['filename'] . ' to the media library of site ' . $clean['site_id'];
				break;
			case 'create-synced-pattern':
				$clean = Pattern_Sync::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[] = 'Create a reusable native Gutenberg wp_block on blog ' . $clean['site_id'] . ' from page ' . $clean['source_post_id'] . ' (class ' . $clean['group_class'] . '). Existing pages are unchanged.';
				break;
			case 'manage-page':
				$clean = Page_Admin::plan( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[] = ucfirst( $clean['operation'] ) . ' page ' . ( $clean['post_id'] ? $clean['post_id'] . ' ' : '' ) . 'on site ' . $clean['site_id'];
				if ( in_array( $clean['operation'], array( 'publish', 'unpublish', 'trash', 'set-front' ), true ) || ( isset( $clean['fields']['status'] ) && 'publish' === $clean['fields']['status'] ) ) {
					$warnings[] = 'LIVE CHANGE: visitors see this immediately. Rollback restores the previous page and front-page setting.';
				}
				break;
			case 'redirect-section':
				$clean = Network_Cutover::plan_redirect( $payload );
				if ( is_wp_error( $clean ) ) {
					return $clean;
				}
				$changes[]  = 'Create HTTP-verified legacy 301 mappings for source site ' . $clean['source_site_id'];
				$warnings[] = 'LIVE CHANGE: legacy pages are kept as drafts; the network root is reserved for the independent 302 redirect.';
				break;
			case 'configure-root-redirect':
				$clean      = array( 'enabled' => ! empty( $payload['enabled'] ) );
				$changes[]  = ( $clean['enabled'] ? 'Enable' : 'Disable' ) . ' browser-language redirect on the network root';
				$warnings[] = 'Live root route changes only after exact confirmation. Target subsite eligibility is checked at request time.';
				break;
			case 'rollback-operation':
				$backup_id = isset( $payload['backup_id'] ) ? sanitize_key( $payload['backup_id'] ) : '';
				$backups   = self::backups();
				if ( ! isset( $backups[ $backup_id ] ) || empty( $backups[ $backup_id ]['reversible'] ) ) {
					return self::error( 'Backup not found or operation requires manual recovery.', 'tfv_nm_no_backup', 404 );
				}
				$clean     = array( 'backup_id' => $backup_id );
				$changes[] = 'Restore snapshot ' . $backup_id;
				break;
		}
		return array(
			'action'   => $action,
			'data'     => $clean,
			'changes'  => $changes,
			'warnings' => $warnings,
			'summary'  => implode( '; ', $changes ),
		);
	}

	/**
	 * Handle backups for the network.
	 *
	 * @return mixed
	 */
	public static function backups() {
		$backups = get_site_option( self::BACKUPS, array() );
		return is_array( $backups ) ? $backups : array();
	}

	/**
	 * Handle backup for the network.
	 *
	 * @param mixed $action Parameter for backup.
	 * @param mixed $site_id Parameter for backup.
	 * @param mixed $state Parameter for backup.
	 * @param mixed $reversible Parameter for backup.
	 * @return mixed
	 */
	private static function backup( $action, $site_id, $state, $reversible = true ) {
		$all        = self::backups();
		$id         = 'op' . gmdate( 'YmdHis' ) . strtolower( wp_generate_password( 6, false, false ) );
		$all[ $id ] = array(
			'action'     => $action,
			'site_id'    => $site_id,
			'state'      => $state,
			'reversible' => $reversible,
			'created'    => time(),
			'actor'      => get_current_user_id(),
		);
		if ( count( $all ) > self::BACKUP_LIMIT ) {
			$all = array_slice( $all, -self::BACKUP_LIMIT, null, true ); }
		update_site_option( self::BACKUPS, $all );
		return $id;
	}

	/**
	 * Handle execute for the network.
	 *
	 * @param mixed $args Parameter for execute.
	 * @param mixed $expected_action Parameter for execute.
	 * @param mixed $admin_direct Parameter for execute.
	 * @return mixed
	 */
	public static function execute( $args, $expected_action = '', $admin_direct = false ) {
		$guard = Core::guard( 'manage_network_options' );
		if ( is_wp_error( $guard ) ) {
			return $guard; }
		if ( ! self::writes_enabled() && ! $admin_direct ) {
			return self::error( 'AI writes are disabled in Network Admin → AI & MCP Permissions.', 'tfv_nm_writes_disabled', 403 );
		}
		$token   = isset( $args['preview_token'] ) ? sanitize_text_field( $args['preview_token'] ) : '';
		$preview = get_site_transient( 'tfv_nm_prev_' . $token );
		if ( ! is_array( $preview ) || get_current_user_id() !== (int) $preview['user'] ) {
			return self::error( 'Preview expired or belongs to another user.', 'tfv_nm_preview_expired', 409 );
		}
		$action = $preview['action'];
		if ( $expected_action && $expected_action !== $action ) {
			return self::error( 'Preview token was issued for a different operation.', 'tfv_nm_action_mismatch', 403 ); }
		if ( ! isset( $args['confirmation'] ) || 'CONFIRM ' . strtoupper( $action ) !== $args['confirmation'] ) {
			return self::error( 'Type the exact confirmation phrase returned by get-sync-preview.', 'tfv_nm_confirmation_required', 403 );
		}
		$plan    = $preview['plan'];
		$checked = self::plan( $action, $plan['data'] );
		if ( is_wp_error( $checked ) ) {
			return $checked; }
		if ( $checked['data'] !== $plan['data'] ) {
			return self::error( 'Source/target changed since preview; create a new preview.', 'tfv_nm_stale_preview', 409 );
		}
		// One-time token. Concurrent retries cannot duplicate the same request.
		delete_site_transient( 'tfv_nm_prev_' . $token );
		$result = self::apply( $action, $plan['data'] );
		Core::audit(
			$action,
			is_wp_error( $result ) ? 'failed' : 'ok',
			array(
				'site_id' => is_array( $result ) && isset( $result['site_id'] ) ? (int) $result['site_id'] : ( isset( $plan['data']['site_id'] ) ? $plan['data']['site_id'] : 0 ),
				'backup'  => is_array( $result ) && isset( $result['backup_id'] ) ? $result['backup_id'] : '',
			)
		);
		return $result;
	}

	/**
	 * Handle apply for the network.
	 *
	 * @param mixed $action Parameter for apply.
	 * @param mixed $data Parameter for apply.
	 * @return mixed
	 */
	private static function apply( $action, $data ) {
		switch ( $action ) {
			case 'create-site':
				$result = Site_Creation::apply( $data );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$result['backup_id']       = self::backup( $action, $result['site_id'], array( 'created_site_id' => $result['site_id'] ), false );
				$result['manual_rollback'] = true;
				return $result;
			case 'update-site':
				return Core::on_site(
					$data['site_id'],
					static function () use ( $data ) {
						$site  = get_site( $data['site_id'] );
						$state = array( 'blogname' => get_option( 'blogname' ) );
						if ( $site ) {
							// Status flags live in the network sites table, not in options.
							$state['__site_flags'] = array(
								'archived' => (int) $site->archived,
								'public'   => (int) $site->public,
							);
						}
						$backup = self::backup( 'update-site', $data['site_id'], $state );
						if ( isset( $data['title'] ) ) {
							update_option( 'blogname', $data['title'] );
						}
						$flags = array_intersect_key( $data, array_flip( array( 'archived', 'public' ) ) );
						if ( $flags ) {
							wp_update_site( $data['site_id'], $flags );
						}
						return array(
							'site_id'   => $data['site_id'],
							'backup_id' => $backup,
						);
					}
				);
			case 'configure-language':
				return Core::on_site(
					$data['site_id'],
					static function () use ( $data ) {
						$expected = Core::LOCALES[ $data['language'] ];
						$before   = array(
							'WPLANG'          => get_option( 'WPLANG', '' ),
							'tfv_nm_language' => get_option( 'tfv_nm_language', '' ),
						);
						$backup   = self::backup( 'configure-language', $data['site_id'], $before );
						// update_option() returning false can mean "unchanged" or an error.
						// Read the effective locale after writing: filters can silently
						// override an update and previously produced false success logs.
						update_option( 'WPLANG', $expected );
						$actual = (string) get_option( 'WPLANG', '' );
						if ( $expected !== $actual ) {
							return new \WP_Error(
								'tfv_nm_locale_not_persisted',
								'The effective locale differs from the requested value. Inspect get-locale-diagnostics; a partial database change is possible.',
								array(
									'status'    => 409,
									'site_id'   => $data['site_id'],
									'expected'  => $expected,
									'observed'  => $actual,
									'backup_id' => $backup,
								)
							);
						}
						update_option( 'tfv_nm_language', $data['language'] );
						if ( (string) get_option( 'tfv_nm_language', '' ) !== $data['language'] ) {
							return new \WP_Error(
								'tfv_nm_language_not_persisted',
								'The language marker did not persist. Inspect the state before requesting a backup rollback.',
								array(
									'status'    => 409,
									'site_id'   => $data['site_id'],
									'backup_id' => $backup,
								)
							);
						}
						return array(
							'site_id'   => $data['site_id'],
							'language'  => $data['language'],
							'locale'    => $actual,
							'backup_id' => $backup,
						);
					}
				);
			case 'link-translations':
				$before                   = Links::groups();
				$backup                   = self::backup( 'link-translations', 0, $before );
				$before[ $data['group'] ] = $data['entries'];
				update_site_option( Links::OPTION, $before );
				return array(
					'group'     => $data['group'],
					'backup_id' => $backup,
				);
			case 'sync-design':
				return Sync::design( $data );
			case 'sync-content':
			case 'migrate-content':
				return Sync::page( $data );
			case 'sync-layout':
				return Layout_Sync::apply( $data );
			case 'publish-page':
				return Publication::publish( $data );
			case 'migrate-section':
				return Section_Migration::migrate( $data );
			case 'prepare-site':
				return Network_Cutover::prepare( $data );
			case 'redirect-section':
				return Network_Cutover::redirects( $data );
			case 'sync-site-layout':
				return Layout_Sync::apply_site( $data );
			case 'create-synced-pattern':
				return Pattern_Sync::apply( $data );
			case 'manage-page':
				return Page_Admin::apply( $data );
			case 'cutover-language':
				return Assistant::apply_cutover( $data );
			case 'link-translations-auto':
				return Assistant::apply_auto_links( $data );
			case 'manage-navigation':
				return Assistant::apply_navigation( $data );
			case 'update-site-settings':
				return Assistant::apply_settings( $data );
			case 'upload-media':
				return Assistant::apply_media( $data );
			case 'update-global-styles':
				return Global_Styles::apply( $data );
			case 'fix-media':
				return Media_Fix::apply( $data );
			case 'apply-block-style':
				return Style_Migration::apply( $data );
			case 'sync-block-styles':
				return Style_Migration::apply_sync( $data );
			case 'configure-root-redirect':
				$old    = (bool) get_site_option( Root_Language::OPTION, false );
				$backup = self::backup( 'configure-root-redirect', 0, array( 'enabled' => $old ) );
				update_site_option( Root_Language::OPTION, (bool) $data['enabled'] );
				return array(
					'enabled'   => (bool) $data['enabled'],
					'backup_id' => $backup,
				);
			case 'rollback-operation':
				return self::rollback( $data['backup_id'] );
		}
		return self::error( 'Unsupported operation.' );
	}

	/**
	 * Handle save backup for the network.
	 *
	 * @param mixed $action Parameter for save_backup.
	 * @param mixed $site_id Parameter for save_backup.
	 * @param mixed $snapshot Parameter for save_backup.
	 * @return mixed
	 */
	public static function save_backup( $action, $site_id, $snapshot ) {
		return self::backup( $action, $site_id, $snapshot );
	}

	/**
	 * Update an in-progress operation backup after each staged page.
	 *
	 * @param string $backup_id Stored backup ID.
	 * @param array  $state Updated reversible snapshot.
	 * @return void
	 */
	public static function update_backup_state( $backup_id, $state ) {
		$backups = self::backups();
		if ( isset( $backups[ $backup_id ] ) ) {
			$backups[ $backup_id ]['state'] = $state;
			update_site_option( self::BACKUPS, $backups );
		}
	}

	/**
	 * Handle mark created post for the network.
	 *
	 * @param mixed $backup_id Parameter for mark_created_post.
	 * @param mixed $post_id Parameter for mark_created_post.
	 * @return mixed
	 */
	public static function mark_created_post( $backup_id, $post_id ) {
		$backups = self::backups();
		if ( isset( $backups[ $backup_id ] ) ) {
			$backups[ $backup_id ]['state']['target_id'] = (int) $post_id;
			update_site_option( self::BACKUPS, $backups );
		}
	}

	/**
	 * Record the published fingerprint in its pre-publication backup.
	 *
	 * @param string $backup_id Network backup ID.
	 * @param string $hash      Live page fingerprint.
	 * @return void
	 */
	public static function mark_published_hash( $backup_id, $hash ) {
		$backups = self::backups();
		if ( isset( $backups[ $backup_id ] ) && 'publish-page' === $backups[ $backup_id ]['action'] ) {
			$backups[ $backup_id ]['state']['published_hash'] = $hash;
			update_site_option( self::BACKUPS, $backups );
		}
	}

	/**
	 * Handle rollback for the network.
	 *
	 * @param mixed $backup_id Parameter for rollback.
	 * @return mixed
	 */
	private static function rollback( $backup_id ) {
		$all = self::backups();
		if ( empty( $all[ $backup_id ]['reversible'] ) ) {
			return self::error( 'Manual restoration required.' ); }
		$entry   = $all[ $backup_id ];
		$state   = $entry['state'];
		$site_id = $entry['site_id'];
		$result  = true;
		switch ( $entry['action'] ) {
			case 'update-site':
			case 'update-site-settings':
			case 'configure-language':
			case 'sync-design':
				$result = Core::on_site(
					$site_id,
					static function () use ( $state, $site_id ) {
						foreach ( $state as $option => $value ) {
							if ( '__site_flags' === $option ) {
								if ( is_array( $value ) ) {
									wp_update_site( $site_id, array_map( 'intval', array_intersect_key( $value, array_flip( array( 'archived', 'public' ) ) ) ) );
								}
								continue;
							}
							update_option( $option, $value );
						}
						return true;
					}
				);
				break;
			case 'sync-layout':
				$result = Layout_Sync::restore( $site_id, $state );
				break;
			case 'publish-page':
				$result = Publication::restore( $site_id, $state );
				break;
			case 'migrate-section':
				$result = Section_Migration::restore( $site_id, $state );
				break;
			case 'prepare-site':
				$result = Network_Cutover::restore_prepare( $site_id, $state );
				break;
			case 'redirect-section':
				$result = Network_Cutover::restore_redirects( $site_id, $state );
				break;
			case 'create-synced-pattern':
				$result = Pattern_Sync::restore( $site_id, $state );
				break;
			case 'manage-page':
				$result = Page_Admin::restore( $site_id, $state );
				break;
			case 'manage-navigation':
				$result = Assistant::restore_navigation( $site_id, $state );
				break;
			case 'update-global-styles':
				$result = Global_Styles::restore( $site_id, $state );
				break;
			case 'fix-media':
				$result = Media_Fix::restore( $site_id, $state );
				break;
			case 'apply-block-style':
				$result = Style_Migration::restore( $site_id, $state );
				break;
			case 'sync-block-styles':
				$result = Style_Migration::restore_sync( $site_id, $state );
				break;
			case 'upload-media':
				$result = Core::on_site(
					$site_id,
					static function () use ( $state ) {
						return wp_delete_attachment( (int) $state['created'], true ) ? true : self::error( 'Attachment already removed.' );
					}
				);
				break;
			case 'cutover-language':
			case 'sync-site-layout':
				foreach ( array_reverse( isset( $state['children'] ) ? (array) $state['children'] : array() ) as $child ) {
					if ( isset( $all[ $child ] ) ) {
						$undone = self::rollback( $child );
						if ( is_wp_error( $undone ) ) {
							return $undone;
						}
					}
				}
				$all = self::backups();
				break;
			case 'configure-root-redirect':
				update_site_option( Root_Language::OPTION, (bool) $state['enabled'] );
				break;
			case 'link-translations':
				update_site_option( Links::OPTION, $state );
				break;
			case 'sync-content':
			case 'migrate-content':
				$result = Sync::restore_page( $site_id, $state );
				break;
			default:
				return self::error( 'Operation is not reversible.' );
		}
		if ( is_wp_error( $result ) ) {
			return $result; }
		unset( $all[ $backup_id ] );
		update_site_option( self::BACKUPS, $all );
		return array( 'rolled_back' => $backup_id );
	}
}
