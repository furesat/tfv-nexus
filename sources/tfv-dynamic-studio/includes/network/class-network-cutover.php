<?php
/**
 * Safe, explicitly confirmed destination-site preparation and legacy redirects.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Conservative network cutover operations; site paths and domains are immutable.
 */
final class Network_Cutover {
	const REDIRECTS = 'tfv_nm_legacy_redirects_v1';

	/**
	 * Register the built-in exact-match redirect handler (no plugin override).
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_legacy' ), 0 );
	}

	/**
	 * Return a validated, immutable preparation plan.
	 *
	 * @param array $input Request.
	 * @return array|\WP_Error
	 */
	public static function plan_prepare( $input ) {
		$source        = isset( $input['source_site_id'] ) ? absint( $input['source_site_id'] ) : get_main_site_id();
		$target        = isset( $input['target_site_id'] ) ? absint( $input['target_site_id'] ) : 0;
		$language      = isset( $input['language'] ) ? sanitize_key( $input['language'] ) : '';
		$title         = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : 'Croatia Classic Tours';
		$activate_site = ! empty( $input['activate_site'] );
		$target_site   = get_site( $target );
		if ( ! get_site( $source ) || ! $target_site || $source === $target || get_main_site_id() === $target ||
			! in_array( $language, Root_Language::LANGUAGES, true ) ||
			'/' . $language . '/' !== $target_site->path ) {
			return new \WP_Error( 'tfv_nm_prepare_input', 'Target must be an existing language blog with matching /de/, /en/, /fr/ or /hr/ path.', array( 'status' => 409 ) );
		}
		$theme        = Core::on_site(
			$source,
			static function () {
				return get_stylesheet();
			}
		);
		$target_theme = Core::on_site(
			$target,
			static function () {
				return get_stylesheet();
			}
		);
		if ( $theme !== $target_theme ) {
			return new \WP_Error( 'tfv_nm_theme_mismatch', 'Source and target must use the same installed block theme.', array( 'status' => 409 ) );
		}
		return array(
			'source_site_id' => $source,
			'target_site_id' => $target,
			'language'       => $language,
			'title'          => $title,
			'activate_site'  => $activate_site,
			'theme'          => $theme,
		);
	}

	/**
	 * Copy existing theme and design options, leaving site unarchival gated.
	 *
	 * @param array $data Verified plan.
	 * @return array|\WP_Error
	 */
	public static function prepare( $data ) {
		$source = $data['source_site_id'];
		$target = $data['target_site_id'];
		if ( $data['activate_site'] ) {
			$verified = Section_Verification::run( $target );
			if ( is_wp_error( $verified ) || ! $verified['ready'] ) {
				return new \WP_Error( 'tfv_nm_activation_not_verified', 'Target must pass independent public URL verification before activation.', array( 'status' => 409 ) );
			}
		}
		$source_settings = Core::on_site(
			$source,
			static function () use ( $data ) {
				return array(
					'theme_mods' => get_option( 'theme_mods_' . $data['theme'], array() ),
					'design'     => get_option( \TFV\Studio\Design_System::OPTION, array() ),
				);
			}
		);
		$before          = Core::on_site(
			$target,
			static function () use ( $data ) {
				return array(
					'blogname'                        => get_option( 'blogname' ),
					'blog_public'                     => get_option( 'blog_public' ),
					'WPLANG'                          => get_option( 'WPLANG' ),
					'tfv_nm_language'                 => get_option( 'tfv_nm_language' ),
					'active_plugins'                  => get_option( 'active_plugins', array() ),
					'theme_mods_' . $data['theme']    => get_option( 'theme_mods_' . $data['theme'], array() ),
					\TFV\Studio\Design_System::OPTION => get_option( \TFV\Studio\Design_System::OPTION, array() ),
				);
			}
		);
		$site            = get_site( $target );
		$backup          = Operations::save_backup(
			'prepare-site',
			$target,
			array(
				'options'  => $before,
				'archived' => (int) $site->archived,
				'public'   => (int) $site->public,
			)
		);
		$changed         = Core::on_site(
			$target,
			static function () use ( $data, $source_settings ) {
				update_option( 'blogname', $data['title'] );
				update_option( 'WPLANG', Core::LOCALES[ $data['language'] ] );
				update_option( 'tfv_nm_language', $data['language'] );
				update_option( 'theme_mods_' . $data['theme'], $source_settings['theme_mods'] );
				update_option( \TFV\Studio\Design_System::OPTION, $source_settings['design'] );
				update_option( 'blog_public', 0 );
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
				$plugin = plugin_basename( TFV_STUDIO_FILE );
				if ( ! is_plugin_active( $plugin ) && ! is_plugin_active_for_network( $plugin ) ) {
					$result = activate_plugin( $plugin, '', false, false );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
				}
				return true;
			}
		);
		if ( is_wp_error( $changed ) ) {
			return $changed;
		}
		$activated = false;
		if ( $data['activate_site'] ) {
			$verified = Section_Verification::run( $target );
			if ( is_wp_error( $verified ) || ! $verified['ready'] ) {
				return new \WP_Error( 'tfv_nm_activation_not_verified', 'Target not yet fully HTTP verified; it remains non-public and archived.', array( 'status' => 409 ) );
			}
			update_blog_status( $target, 'archived', 0 );
			update_blog_status( $target, 'public', 1 );
			Core::on_site(
				$target,
				static function () {
					update_option( 'blog_public', 1 );
				}
			);
			$activated = true;
		}
		return array(
			'site_id'             => $target,
			'backup_id'           => $backup,
			'locale'              => Core::LOCALES[ $data['language'] ],
			'activated'           => $activated,
			'layout_sync_pending' => array( 'wp_navigation', 'wp_template_part', 'wp_global_styles' ),
			'message'             => 'Source design and theme mods copied. Run migrate-section (mode publish) and then sync-site-layout to copy menus, header/footer and Global Styles.',
		);
	}

	/**
	 * Existing report IDs must be explicit and never inferred by slug.
	 *
	 * @param array $input Request.
	 * @return array|\WP_Error
	 */
	public static function plan_redirect( $input ) {
		$source  = isset( $input['source_site_id'] ) ? absint( $input['source_site_id'] ) : 0;
		$target  = isset( $input['target_site_id'] ) ? absint( $input['target_site_id'] ) : 0;
		$root    = isset( $input['source_root_page_id'] ) ? absint( $input['source_root_page_id'] ) : 0;
		$key     = $source . ':' . $root . ':' . $target;
		$reports = (array) get_site_option( Section_Migration::REPORTS, array() );
		if ( (int) get_main_site_id() !== $source || empty( $reports[ $key ]['pages'] ) ) {
			return new \WP_Error( 'tfv_nm_redirect_manifest', 'Exact main-site migration manifest missing.', array( 'status' => 409 ) );
		}
		return array(
			'source_site_id'      => $source,
			'source_root_page_id' => $root,
			'target_site_id'      => $target,
			'manifest_hash'       => hash( 'sha256', wp_json_encode( $reports[ $key ] ) ),
		);
	}

	/**
	 * Only create 301 rules after every destination returns 200.
	 *
	 * @param array $data Confirmed plan.
	 * @return array|\WP_Error
	 */
	public static function redirects( $data ) {
		$key     = $data['source_site_id'] . ':' . $data['source_root_page_id'] . ':' . $data['target_site_id'];
		$reports = (array) get_site_option( Section_Migration::REPORTS, array() );
		if ( ! isset( $reports[ $key ] ) || ! hash_equals( $data['manifest_hash'], hash( 'sha256', wp_json_encode( $reports[ $key ] ) ) ) ) {
			return new \WP_Error( 'tfv_nm_redirect_stale', 'Migration report changed; renew preview.', array( 'status' => 409 ) );
		}
		$root = trailingslashit( get_home_url( get_main_site_id(), '/' ) );
		foreach ( $reports[ $key ]['pages'] as $page ) {
			$res = wp_remote_get(
				$page['target_url'],
				array(
					'timeout'             => 12,
					'redirection'         => 0,
					'limit_response_size' => 4096,
				)
			);
			if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
				return new \WP_Error( 'tfv_nm_redirect_target_unverified', 'Every target must return HTTP 200 before adding any redirect. Blocked: ' . $page['target_url'], array( 'status' => 409 ) );
			}
		}
		$before   = (array) get_site_option( self::REDIRECTS, array() );
		$statuses = array();
		$to_add   = array();
		foreach ( $reports[ $key ]['pages'] as $page ) {
			$path = wp_parse_url( $page['source_url'], PHP_URL_PATH );
			if ( ! $path || '/' === $path ) {
				// Root must retain 302 language negotiation precedence.
				continue;
			}
			if ( isset( $before[ $path ] ) && $before[ $path ] !== $page['target_url'] ) {
				return new \WP_Error( 'tfv_nm_redirect_conflict', 'Existing redirect points somewhere else: ' . $path, array( 'status' => 409 ) );
			}
			$to_add[ $path ]                           = $page['target_url'];
			$statuses[ (int) $page['source_page_id'] ] = Core::on_site(
				$data['source_site_id'],
				static function () use ( $page ) {
					$post = get_post( (int) $page['source_page_id'] );
					return $post ? $post->post_status : '';
				}
			);
		}
		$backup = Operations::save_backup(
			'redirect-section',
			$data['source_site_id'],
			array(
				'redirects' => $before,
				'statuses'  => $statuses,
			)
		);
		update_site_option( self::REDIRECTS, array_merge( $before, $to_add ) );
		Core::on_site(
			$data['source_site_id'],
			static function () use ( $statuses ) {
				foreach ( $statuses as $id => $status ) {
					if ( 'publish' === $status ) {
						wp_update_post(
							array(
								'ID'          => $id,
								'post_status' => 'draft',
							)
						);
					}
				}
			}
		);
		return array(
			'backup_id'             => $backup,
			'redirects_created'     => count( $to_add ),
			'root_reserved_for_302' => true,
			'source_kept_as_drafts' => true,
		);
	}

	/**
	 * Early match with a closed, exact path map (never deletes older rules).
	 *
	 * @return void
	 */
	public static function handle_legacy() {
		if ( ! is_main_site() || is_admin() || is_preview() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			wp_doing_cron() || is_feed() ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		$map  = (array) get_site_option( self::REDIRECTS, array() );
		if ( $path && '/' !== $path && isset( $map[ $path ] ) ) {
			// Targets are same-host language sites, so the safe variant applies.
			wp_safe_redirect( esc_url_raw( $map[ $path ] ), 301, 'TFV Legacy Section' );
			exit;
		}
	}

	/**
	 * Restore only changes made by the same operation.
	 *
	 * @param int   $site_id Source blog.
	 * @param array $state Saved snapshot.
	 * @return true|\WP_Error
	 */
	public static function restore_redirects( $site_id, $state ) {
		update_site_option( self::REDIRECTS, $state['redirects'] );
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				foreach ( $state['statuses'] as $id => $status ) {
					if ( $status && get_post( $id ) ) {
						wp_update_post(
							array(
								'ID'          => (int) $id,
								'post_status' => $status,
							)
						);
					}
				}
				return true;
			}
		);
	}

	/**
	 * Return old site settings, including network archive status.
	 *
	 * @param int   $site_id Target blog.
	 * @param array $state Snapshot.
	 * @return true|\WP_Error
	 */
	public static function restore_prepare( $site_id, $state ) {
		$result = Core::on_site(
			$site_id,
			static function () use ( $state ) {
				foreach ( $state['options'] as $name => $value ) {
					update_option( $name, $value );
				}
				return true;
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		update_blog_status( $site_id, 'archived', $state['archived'] );
		update_blog_status( $site_id, 'public', $state['public'] );
		return true;
	}
}
