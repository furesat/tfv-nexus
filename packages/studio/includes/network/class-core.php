<?php
/**
 * Read-only network discovery, site context, permissions and audit trail.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Core operations for authorized network administrators.
 */
final class Core {
	const LOCALES = array(
		'de' => 'de_DE',
		'en' => 'en_US',
		'fr' => 'fr_FR',
		'hr' => 'hr',
		'tr' => 'tr_TR',
	);
	const AUDIT   = 'tfv_nm_audit_v1';

	/**
	 * Whether WordPress will accept this page template on the current site
	 * (the same check wp_insert_post applies).
	 *
	 * @param string $slug Template slug or file.
	 * @return bool
	 */
	public static function page_template_valid( $slug ) {
		if ( '' === (string) $slug || 'default' === $slug ) {
			return true;
		}
		$templates = wp_get_theme()->get_page_templates( null, 'page' );
		return isset( $templates[ $slug ] );
	}

	/**
	 * Drop a page template the current site cannot serve, so the page can be
	 * saved and published. Returns the removed template or an empty string.
	 *
	 * @param int $post_id Page.
	 * @return string
	 */
	public static function repair_page_template( $post_id ) {
		$template = (string) get_post_meta( $post_id, '_wp_page_template', true );
		if ( self::page_template_valid( $template ) ) {
			return '';
		}
		delete_post_meta( $post_id, '_wp_page_template' );
		return $template;
	}

	/**
	 * Handle permitted for the network.
	 *
	 * @param mixed $capability Parameter for permitted.
	 * @return mixed
	 */
	public static function permitted( $capability = 'manage_network_options' ) {
		return is_multisite() && is_user_logged_in() && is_super_admin() && current_user_can( $capability );
	}

	/**
	 * Handle guard for the network.
	 *
	 * @param mixed $capability Parameter for guard.
	 * @return mixed
	 */
	public static function guard( $capability = 'manage_network_options' ) {
		if ( ! is_multisite() ) {
			return new \WP_Error( 'tfv_nm_not_multisite', 'Network Manager requires WordPress Multisite.', array( 'status' => 409 ) );
		}
		if ( ! self::permitted( $capability ) ) {
			return new \WP_Error( 'tfv_nm_forbidden', 'Super Admin and the required network capability are necessary.', array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Handle on site for the network.
	 *
	 * @param mixed $id Parameter for on_site.
	 * @param mixed $callback Parameter for on_site.
	 * @return mixed
	 */
	public static function on_site( $id, $callback ) {
		$id = absint( $id );
		if ( ! $id || ! get_site( $id ) ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown network site ID.', array( 'status' => 404 ) );
		}
		$switched = get_current_blog_id() !== $id;
		if ( $switched ) {
			switch_to_blog( $id );
		}
		try {
			return call_user_func( $callback );
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Handle language for the network.
	 *
	 * @param mixed $site_id Parameter for language.
	 * @return mixed
	 */
	public static function language( $site_id ) {
		return self::on_site(
			$site_id,
			static function () {
				if ( 'independent' === get_option( 'tfv_nm_site_type', '' ) ) {
					return '';
				}
				$stored = get_option( 'tfv_nm_language', '' );
				if ( isset( self::LOCALES[ $stored ] ) ) {
					return $stored;
				}
				$locale = get_option( 'WPLANG', '' );
				$locale = $locale ? $locale : get_locale();
				foreach ( self::LOCALES as $language => $code ) {
					if ( strtolower( str_replace( '_', '-', $locale ) ) === strtolower( str_replace( '_', '-', $code ) ) ) {
						return $language;
					}
				}
				return '';
			}
		);
	}

	/**
	 * Handle site info for the network.
	 *
	 * @param mixed $id Parameter for site_info.
	 * @return mixed
	 */
	public static function site_info( $id ) {
		$site = get_site( absint( $id ) );
		if ( ! $site ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown network site ID.', array( 'status' => 404 ) );
		}
		return self::on_site(
			(int) $site->blog_id,
			static function () use ( $site ) {
				return array(
					'id'             => (int) $site->blog_id,
					'domain'         => (string) $site->domain,
					'path'           => (string) $site->path,
					'url'            => get_home_url(),
					'title'          => get_bloginfo( 'name' ),
					'locale'         => '' !== (string) get_option( 'WPLANG', '' ) ? (string) get_option( 'WPLANG', '' ) : get_locale(),
					'language'       => self::language( (int) $site->blog_id ),
					'public'         => (int) $site->public,
					'archived'       => (int) $site->archived,
					'deleted'        => (int) $site->deleted,
					'spam'           => (int) $site->spam,
					'theme'          => get_stylesheet(),
					'active_plugins' => count( (array) get_option( 'active_plugins', array() ) ),
					'user_count'     => (int) count_users()['total_users'],
				);
			}
		);
	}


	/**
	 * Read target-blog locale data without writing or revealing other options.
	 *
	 * Effective WPLANG can be changed by option filters. WordPress's cached
	 * get_locale() can also describe the initiating REST request rather than
	 * the blog currently selected by switch_to_blog(). Compare all three.
	 *
	 * @param int $site_id Site to inspect.
	 * @return array|\\WP_Error Whitelisted locale data or a permission error.
	 */
	public static function locale_diagnostics( $site_id ) {
		if ( ! self::permitted() ) {
			return self::guard( 'manage_network' );
		}
		return self::on_site(
			$site_id,
			static function () {
				global $wpdb;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Diagnostics must read the raw stored value, bypassing option filters and caches.
				$stored = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
						'WPLANG'
					)
				);
				return array(
					'site_id'              => (int) get_current_blog_id(),
					'stored_wplang'        => null === $stored ? null : (string) $stored,
					'effective_wplang'     => (string) get_option( 'WPLANG', '' ),
					'get_locale'           => (string) get_locale(),
					'network_wplang'       => (string) get_site_option( 'WPLANG', '' ),
					'is_independent'       => 'independent' === get_option( 'tfv_nm_site_type', '' ),
					'option_filter_active' => false !== has_filter( 'option_WPLANG' ),
					'pre_option_active'    => false !== has_filter( 'pre_option_WPLANG' ),
					'pre_update_active'    => false !== has_filter( 'pre_update_option_WPLANG' ),
				);
			}
		);
	}

	/**
	 * Handle list sites for the network.
	 *
	 * @param mixed $page Parameter for list_sites.
	 * @param mixed $per_page Parameter for list_sites.
	 * @return mixed
	 */
	public static function list_sites( $page = 1, $per_page = 25 ) {
		$page     = max( 1, (int) $page );
		$per_page = min( 100, max( 1, (int) $per_page ) );
		$ids      = get_sites(
			array(
				'number'  => $per_page,
				'offset'  => ( $page - 1 ) * $per_page,
				'fields'  => 'ids',
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);
		$sites    = array();
		foreach ( $ids as $id ) {
			$sites[] = self::site_info( (int) $id );
		}
		return array(
			'sites'    => $sites,
			'page'     => $page,
			'per_page' => $per_page,
			'total'    => (int) get_sites(
				array(
					'count'  => true,
					'number' => 0,
				)
			),
		);
	}

	/**
	 * Handle collisions for the network.
	 *
	 * @param mixed $site_id Parameter for collisions.
	 * @return mixed
	 */
	public static function collisions( $site_id = 0 ) {
		$main_id = function_exists( 'get_main_site_id' ) ? get_main_site_id() : 1;
		$id      = $site_id ? absint( $site_id ) : $main_id;
		return self::on_site(
			$id,
			static function () use ( $id ) {
				$out = array();
				foreach ( array_keys( self::LOCALES ) as $code ) {
					$page         = get_page_by_path( $code, OBJECT, 'page' );
					$claimed      = get_sites(
						array(
							'domain' => get_site( $id )->domain,
							'path'   => '/' . $code . '/',
							'number' => 2,
						)
					);
					$out[ $code ] = array(
						'page_id'     => $page ? (int) $page->ID : 0,
						'page_status' => $page ? $page->post_status : '',
						'page_url'    => $page ? get_permalink( $page ) : '',
						'site_ids'    => array_map(
							static function ( $s ) {
								return (int) $s->blog_id; },
							$claimed
						),
						'conflict'    => (bool) $page && (bool) $claimed,
						'risk'        => $page ? 'Existing page path would be shadowed by a new network site.' : '',
					);
				}
				return $out;
			}
		);
	}

	/**
	 * Handle health for the network.
	 *
	 * @return mixed
	 */
	public static function health() {
		$sites = self::list_sites( 1, 25 );
		return array(
			'multisite'      => is_multisite(),
			'network_id'     => get_current_network_id(),
			'site_count'     => $sites['total'],
			'wp_version'     => get_bloginfo( 'version' ),
			'php_version'    => PHP_VERSION,
			'abilities'      => function_exists( 'wp_register_ability' ),
			'network_active' => function_exists( 'is_plugin_active_for_network' ) ? is_plugin_active_for_network( \TFV\Studio\Plugin::basename() ) : array_key_exists( \TFV\Studio\Plugin::basename(), (array) get_site_option( 'active_sitewide_plugins', array() ) ),
			'collisions'     => self::collisions(),
			'checked_at'     => gmdate( 'c' ),
		);
	}

	/**
	 * Handle audit for the network.
	 *
	 * @param mixed $action Parameter for audit.
	 * @param mixed $result Parameter for audit.
	 * @param mixed $data Parameter for audit.
	 * @return mixed
	 */
	public static function audit( $action, $result, $data = array() ) {
		$log   = get_site_option( self::AUDIT, array() );
		$log   = is_array( $log ) ? $log : array();
		$clean = array();
		foreach ( $data as $key => $value ) {
			if ( is_scalar( $value ) && ! preg_match( '/token|secret|pass|key/i', (string) $key ) ) {
				$clean[ sanitize_key( $key ) ] = mb_substr( sanitize_text_field( (string) $value ), 0, 120 );
			}
		}
		array_unshift(
			$log,
			array(
				'timestamp' => time(),
				'user_id'   => get_current_user_id(),
				'action'    => sanitize_key( $action ),
				'result'    => sanitize_key( $result ),
				'data'      => $clean,
			)
		);
		update_site_option( self::AUDIT, array_slice( $log, 0, 250 ) );
	}

	/**
	 * Handle logs for the network.
	 *
	 * @param mixed $limit Parameter for logs.
	 * @return mixed
	 */
	public static function logs( $limit = 50 ) {
		return array_slice( (array) get_site_option( self::AUDIT, array() ), 0, min( 200, max( 1, (int) $limit ) ) );
	}
}
