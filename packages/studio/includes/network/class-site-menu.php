<?php
/**
 * Language labels for the WordPress Multisite "My Sites" admin-bar menu.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Decorates site names in the admin toolbar without changing stored titles.
 */
final class Site_Menu {

	/**
	 * Register after core has added its Multisite site nodes (priority 20).
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'label_sites' ), 999 );
	}

	/**
	 * Resolve the language from the actual site path first, avoiding stale
	 * WordPress UI locale settings on migrated sites. The main site's root
	 * is a language router, not a translation, unless explicitly configured.
	 *
	 * @param int $site_id Multisite blog ID.
	 * @return string Language label, ROOT, or empty for unknown sites.
	 */
	public static function language_for_site( $site_id ) {
		$site_id = absint( $site_id );
		$site    = $site_id ? get_site( $site_id ) : null;
		if ( ! $site ) {
			return '';
		}

		$path = strtolower( trim( (string) $site->path, '/' ) );
		if ( isset( Core::LOCALES[ $path ] ) ) {
			return strtoupper( $path );
		}

		$configured = strtolower( (string) get_blog_option( $site_id, 'tfv_nm_language', '' ) );
		if ( isset( Core::LOCALES[ $configured ] ) ) {
			return strtoupper( $configured );
		}

		if ( (int) get_main_site_id( (int) $site->site_id ) === $site_id ) {
			return 'ROOT';
		}

		$locale = strtolower( str_replace( '-', '_', (string) get_blog_option( $site_id, 'WPLANG', '' ) ) );
		foreach ( Core::LOCALES as $language => $code ) {
			if ( $locale && strtolower( $code ) === $locale ) {
				return strtoupper( $language );
			}
		}

		return '';
	}

	/**
	 * Append a short badge only to existing site nodes and preserve all links.
	 *
	 * @param \WP_Admin_Bar $admin_bar Current toolbar.
	 * @return void
	 */
	public static function label_sites( $admin_bar ) {
		if ( ! is_multisite() || ! is_user_logged_in() ||
			! $admin_bar instanceof \WP_Admin_Bar ||
			empty( $admin_bar->user->blogs ) ) {
			return;
		}

		foreach ( (array) $admin_bar->user->blogs as $blog ) {
			if ( empty( $blog->userblog_id ) ) {
				continue;
			}
			$site_id = absint( $blog->userblog_id );
			$node    = $admin_bar->get_node( 'blog-' . $site_id );
			if ( ! $node || false !== strpos( (string) $node->title, 'tfv-nm-site-language' ) ) {
				continue;
			}

			$language = self::language_for_site( $site_id );
			if ( '' === $language ) {
				continue;
			}

			$admin_bar->add_node(
				array(
					'id'     => $node->id,
					'parent' => $node->parent,
					'title'  => $node->title . ' <span class="tfv-nm-site-language">(' . esc_html( $language ) . ')</span>',
					'href'   => $node->href,
					'group'  => $node->group,
					'meta'   => (array) $node->meta,
				)
			);
		}
	}
}
