<?php
/**
 * Language-to-blog mapping, translated page links and navigation integration.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Links operations for authorized network administrators.
 */
final class Links {
	const OPTION = 'tfv_nm_translations_v1';

	/**
	 * Handle init for the network.
	 *
	 * @return mixed
	 */
	public static function init() {
		add_shortcode( 'tfv_network_languages', array( __CLASS__, 'shortcode' ) );
		add_filter( 'render_block', array( __CLASS__, 'navigation' ), 20, 2 );
		add_filter( 'wp_nav_menu_items', array( __CLASS__, 'classic_navigation' ), 20, 2 );
		add_action( 'wp_head', array( __CLASS__, 'seo' ), 3 );
	}

	/**
	 * Handle groups for the network.
	 *
	 * @return mixed
	 */
	public static function groups() {
		$groups = get_site_option( self::OPTION, array() );
		return is_array( $groups ) ? $groups : array();
	}

	/**
	 * Handle group for for the network.
	 *
	 * @param mixed $site_id Parameter for group_for.
	 * @param mixed $post_id Parameter for group_for.
	 * @return mixed
	 */
	public static function group_for( $site_id, $post_id ) {
		foreach ( self::groups() as $key => $group ) {
			foreach ( (array) $group as $record ) {
				if ( (int) $record['site_id'] === (int) $site_id && (int) $record['post_id'] === (int) $post_id ) {
					return array(
						'group_id' => $key,
						'entries'  => $group,
					);
				}
			}
		}
		return null;
	}

	/**
	 * Handle roots for the network.
	 *
	 * @return mixed
	 */
	public static function roots() {
		$sites = array();
		$page  = 1;
		do {
			$batch = get_sites(
				array(
					'number' => 100,
					'offset' => ( $page - 1 ) * 100,
				)
			);
			foreach ( $batch as $site ) {
				$code = Core::language( (int) $site->blog_id );
				if ( in_array( $code, Root_Language::LANGUAGES, true ) && '/' . $code . '/' === $site->path && ! isset( $sites[ $code ] ) && ! $site->deleted && ! $site->spam && ! $site->archived && $site->public && 1 === (int) Core::on_site(
					(int) $site->blog_id,
					static function () {
						return get_option( 'blog_public', 0 ); }
				) ) {
					$sites[ $code ] = array(
						'site_id' => (int) $site->blog_id,
						'url'     => get_home_url( (int) $site->blog_id, '/' ),
					);
				}
			}
			++$page;
			$batch_count = count( $batch );
		} while ( 100 === $batch_count );
		return $sites;
	}

	/**
	 * Handle urls for the network.
	 *
	 * @param mixed $site_id Parameter for urls.
	 * @param mixed $post_id Parameter for urls.
	 * @return mixed
	 */
	public static function urls( $site_id, $post_id ) {
		$group = self::group_for( $site_id, $post_id );
		$urls  = array();
		if ( ! $group ) {
			return $urls;
		}
		if ( $group ) {
			$roots = self::roots();
			foreach ( $group['entries'] as $code => $record ) {
				if ( ! in_array( $code, Root_Language::LANGUAGES, true ) || empty( $roots[ $code ] ) || (int) $roots[ $code ]['site_id'] !== (int) $record['site_id'] ) {
					continue;
				}
				$url = Core::on_site(
					(int) $record['site_id'],
					static function () use ( $record ) {
						$post = get_post( (int) $record['post_id'] );
						return $post && 'publish' === $post->post_status ? get_permalink( $post ) : '';
					}
				);
				if ( $url && ! is_wp_error( $url ) ) {
					$urls[ $code ] = array(
						'site_id' => (int) $record['site_id'],
						'url'     => $url,
					);
				}
			}
		}
		return $urls;
	}

	/**
	 * Handle markup for the network.
	 *
	 * @param mixed $list_item Parameter for markup.
	 * @return mixed
	 */
	public static function markup( $list_item = false ) {
		if ( ! is_multisite() ) {
			return '';
		}
		$current = Core::language( get_current_blog_id() );
		if ( ! $current ) {
			return '';
		}
		$links = self::urls( get_current_blog_id(), get_queried_object_id() );
		if ( count( $links ) < 2 ) {
			return '';
		}
		$html = '<span class="tfv-nm-languages" role="group" aria-label="' . esc_attr__( 'Languages', 'tfv-dynamic-studio' ) . '">';
		foreach ( Root_Language::LANGUAGES as $language ) {
			if ( empty( $links[ $language ]['url'] ) ) {
				continue;
			}
			$choice_url = add_query_arg( 'tfv_lang', $language, $links[ $language ]['url'] );
			$html      .= '<a class="tfv-nm-lang' . ( $current === $language ? ' is-active' : '' ) . '" href="' . esc_url( $choice_url ) . '" lang="' . esc_attr( $language ) . '" hreflang="' . esc_attr( $language ) . '"' . ( $current === $language ? ' aria-current="page"' : '' ) . '>' . esc_html( strtoupper( $language ) ) . '</a>';
		}
		$html .= '</span>';
		return $list_item ? '<li class="wp-block-navigation-item tfv-nm-language-item">' . $html . '</li>' : $html;
	}

	/**
	 * Handle shortcode for the network.
	 *
	 * @return mixed
	 */
	public static function shortcode() {
		return self::markup();
	}

	/**
	 * Handle navigation for the network.
	 *
	 * @param mixed $html Parameter for navigation.
	 * @param mixed $block Parameter for navigation.
	 * @return mixed
	 */
	public static function navigation( $html, $block ) {
		if ( ! is_multisite() || empty( $block['blockName'] ) || 'core/navigation' !== $block['blockName'] ) {
			return $html;
		}
		$language_markup = self::markup( true );
		if ( ! $language_markup ) {
			return $html;
		}
		$at = strpos( $html, 'wp-block-navigation__container' );
		if ( false === $at ) {
			return $html;
		}
		$start = strripos( substr( $html, 0, $at ), '<ul' );
		if ( false === $start || ! preg_match_all( '/<\/?ul\b[^>]*>/i', substr( $html, $start ), $matches, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$depth = 0;
		foreach ( $matches[0] as $item ) {
			$depth += 0 === stripos( $item[0], '</ul' ) ? -1 : 1;
			if ( 0 === $depth ) {
				return substr_replace( $html, $language_markup, $start + $item[1], 0 );
			}
		}
		return $html;
	}

	/**
	 * Handle classic navigation for the network.
	 *
	 * @param mixed $items Parameter for classic_navigation.
	 * @return mixed
	 */
	public static function classic_navigation( $items ) {
		return $items . self::markup( true );
	}

	/**
	 * Handle seo for the network.
	 *
	 * @return mixed
	 */
	public static function seo() {
		if ( is_admin() || ! is_multisite() || ! ( is_front_page() || is_singular() ) ) {
			return;
		}
		$links = self::urls( get_current_blog_id(), get_queried_object_id() );
		if ( count( $links ) < 2 ) {
			return;
		}
		foreach ( $links as $language => $row ) {
			printf( "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\">\n", esc_attr( $language ), esc_url( $row['url'] ) );
		}
		if ( isset( $links['en']['url'] ) ) {
			printf( "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\">\n", esc_url( $links['en']['url'] ) );
		}
	}
}
