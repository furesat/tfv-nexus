<?php
/**
 * Guarded creation of language and independent network sites.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/** Creates sites through core without changing existing blogs. */
final class Site_Creation {
	/**
	 * Validate again at execution; never accept a caller-supplied domain.
	 *
	 * @param array $payload Requested settings.
	 * @return array|\WP_Error
	 */
	public static function plan( $payload ) {
		$guard = Core::guard( 'manage_sites' );
		if ( is_wp_error( $guard ) ) {
			return $guard;
		}
		$independent = isset( $payload['slug'] ) || ( isset( $payload['path'] ) && ! isset( $payload['domain'] ) );
		// Normalized plans contain domain/path too; the slug preserves independent mode.
		$code = isset( $payload['language'] ) ? $payload['language'] : ( $independent ? 'en' : '' );
		if ( ! is_string( $code ) || ! isset( Core::LOCALES[ $code ] ) ) {
			return self::error( 'A supported language is required (de/en/fr/hr/tr). For an independent site send slug and title; language selects its locale only.' );
		}
		$network = get_network();
		$slug    = $code;
		if ( $independent ) {
			if ( isset( $payload['path'] ) && ! is_string( $payload['path'] ) ) {
				return self::error( 'path must be a string such as /innovation-lab/.' );
			}
			$slug = isset( $payload['slug'] ) ? $payload['slug'] : trim( $payload['path'], '/' );
			if ( ! is_string( $slug ) || ! preg_match( '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $slug ) || strlen( $slug ) > 63 ) {
				return self::error( 'Use one lowercase slug of at most 63 characters, e.g. innovation-lab. URLs, nested paths and encoded characters are not accepted.' );
			}
			if ( isset( $payload['path'] ) && '/' . $slug . '/' !== $payload['path'] && ! isset( $payload['domain'] ) ) {
				return self::error( 'path must be /slug/ and must match slug.' );
			}
			$reserved = array_merge( array_keys( Core::LOCALES ), array( 'www', 'web', 'root', 'admin', 'main', 'invite', 'administrator', 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'feed', 'files', 'blog' ), (array) get_site_option( 'illegal_names', array() ) );
			if ( function_exists( 'get_subdirectory_reserved_names' ) ) {
				$reserved = array_merge( $reserved, get_subdirectory_reserved_names() );
			}
			if ( in_array( $slug, $reserved, true ) ) {
				return self::error( 'This slug is reserved. Choose a separate test-site name.' );
			}
		}
		$base   = '/' . trim( $network->path, '/' );
		$base   = '/' === $base ? '/' : $base . '/';
		$domain = $network->domain;
		$path   = $base . $slug . '/';
		if ( $independent && is_subdomain_install() ) {
			$domain = $slug . '.' . $network->domain;
			$path   = $base;
		}
		if ( get_sites(
			array(
				'domain' => $domain,
				'path'   => $path,
				'number' => 1,
			)
		) ) {
			return self::error( 'A Multisite already occupies this address.', 'tfv_nm_site_exists', 409 );
		}
		if ( $domain === $network->domain ) {
			$collision = Core::on_site(
				get_main_site_id( $network->id ),
				static function () use ( $slug ) {
					return get_page_by_path( $slug, OBJECT, array( 'page', 'post', 'attachment' ) );
				}
			);
			if ( is_wp_error( $collision ) ) {
				return $collision;
			}
			if ( $collision ) {
				return self::error( 'Existing main-site content owns this URL. Choose another slug.', 'tfv_nm_url_collision', 409 );
			}
		}
		$admin = isset( $payload['admin_user_id'] ) ? $payload['admin_user_id'] : get_current_user_id();
		if ( ! is_scalar( $admin ) || ! preg_match( '/^[1-9][0-9]*$/D', (string) $admin ) ) {
			return self::error( 'admin_user_id must be an existing positive user ID.' );
		}
		$user = get_userdata( (int) $admin );
		if ( ! $user || ! empty( $user->spam ) || ! empty( $user->deleted ) ) {
			return self::error( 'The administrator user does not exist or is disabled.' );
		}
		$title = isset( $payload['title'] ) && is_string( $payload['title'] ) ? sanitize_text_field( $payload['title'] ) : ( $independent ? '' : 'TFV ' . strtoupper( $code ) );
		if ( '' === trim( $title ) ) {
			return self::error( 'A site title is required.' );
		}
		$public = isset( $payload['public'] ) ? $payload['public'] : 0;
		if ( ! in_array( $public, array( 0, 1, '0', '1' ), true ) ) {
			return self::error( 'public must be 0 or 1.' );
		}
		return array(
			'slug'          => $independent ? $slug : null,
			'language'      => $code,
			'title'         => $title,
			'domain'        => $domain,
			'path'          => $path,
			'network_id'    => (int) $network->id,
			'admin_user_id' => (int) $admin,
			'public'        => (int) $public,
		);
	}

	/**
	 * Create through core, assigning a site administrator, never a Super Admin.
	 *
	 * @param array $data Validated settings.
	 * @return array|\WP_Error
	 */
	public static function apply( $data ) {
		$checked = self::plan( $data );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		if ( $checked !== $data ) {
			return self::error( 'Network or target changed; request a new preview.', 'tfv_nm_stale_preview', 409 );
		}
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		$was_installing = wp_installing();
		try {
			$id = wpmu_create_blog(
				$data['domain'],
				$data['path'],
				$data['title'],
				$data['admin_user_id'],
				array(
					'WPLANG'      => Core::LOCALES[ $data['language'] ],
					'public'      => $data['public'],
					'blog_public' => $data['public'],
				),
				$data['network_id']
			);
		} finally {
			// Core enables install mode; restore it before backups, notices and audit writes.
			wp_installing( $was_installing );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		Core::on_site(
			$id,
			static function () use ( $data ) {
				if ( null !== $data['slug'] ) {
					update_option( 'tfv_nm_site_type', 'independent' );
				} else {
					update_option( 'tfv_nm_language', $data['language'] );
				}
			}
		);
		return array(
			'site_id'       => (int) $id,
			'url'           => get_home_url( $id, '/' ),
			'admin_url'     => get_admin_url( $id ),
			'admin_user_id' => $data['admin_user_id'],
			'public'        => $data['public'],
			'independent'   => null !== $data['slug'],
		);
	}

	/**
	 * Return a validation error.
	 *
	 * @param string $message Message.
	 * @param string $code Error code.
	 * @param int    $status HTTP status.
	 * @return \WP_Error
	 */
	private static function error( $message, $code = 'tfv_nm_invalid', $status = 400 ) {
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
