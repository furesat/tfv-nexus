<?php
/**
 * Opt-in, root-only, language-aware network entry point.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * The primary blog keeps serving its existing content until cutover is enabled.
 */
final class Root_Language {
	const OPTION    = 'tfv_root_language_redirect';
	const LANGUAGES = array( 'de', 'en', 'fr', 'hr' );

	/**
	 * Register opt-in request handling and the user's explicit preference.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'remember_choice' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_choice_query' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 1 );
	}

	/**
	 * Safely persist the language selected in a switcher link.
	 *
	 * @return void
	 */
	public static function remember_choice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only language preference from a public link; validated against a whitelist.
		if ( ! isset( $_GET['tfv_lang'] ) || is_array( $_GET['tfv_lang'] ) ) {
			return;
		}
		$lang = sanitize_key( wp_unslash( $_GET['tfv_lang'] ) );
		if ( ! in_array( $lang, self::LANGUAGES, true ) || is_main_site() ) {
			return;
		}
		$site = get_site( get_current_blog_id() );
		if ( ! $site || '/' . $lang . '/' !== $site->path || headers_sent() ) {
			return;
		}
		setcookie(
			'tfv_lang',
			$lang,
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE['tfv_lang'] = $lang;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Clean an explicit language switch without preserving tracking parameters.
	 *
	 * @return void
	 */
	public static function redirect_choice_query() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only language preference from a public link; validated against a whitelist.
		if ( ! isset( $_GET['tfv_lang'] ) || is_admin() || is_main_site() || is_preview() ) {
			return;
		}
		$lang = is_array( $_GET['tfv_lang'] ) ? '' : sanitize_key( wp_unslash( $_GET['tfv_lang'] ) );
		$site = get_site( get_current_blog_id() );
		if ( ! in_array( $lang, self::LANGUAGES, true ) || ! $site || '/' . $lang . '/' !== $site->path ) {
			return;
		}
		$permalink = is_singular() ? get_permalink() : ( is_front_page() ? home_url( '/' ) : '' );
		if ( $permalink ) {
			wp_safe_redirect( $permalink, 302, 'TFV Language Choice' );
			exit;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Prioritize q-values, preserve header order on ties and ignore q=0.
	 *
	 * @param string $header Accept-Language value.
	 * @return string Language code, or en for unrecognized languages.
	 */
	public static function parse_language( $header ) {
		$ranked = array();
		foreach ( explode( ',', strtolower( (string) $header ) ) as $index => $part ) {
			$part = trim( $part );
			if ( ! preg_match( '/^([a-z*]+(?:-[a-z0-9]+)*)(?:\s*;\s*q\s*=\s*(0(?:\.\d{1,3})?|1(?:\.0{1,3})?))?$/', $part, $match ) ) {
				continue;
			}
			$quality = isset( $match[2] ) ? (float) $match[2] : 1.0;
			if ( $quality <= 0 ) {
				continue;
			}
			$ranked[] = array(
				'tag' => $match[1],
				'q'   => $quality,
				'i'   => $index,
			);
		}
		usort(
			$ranked,
			static function ( $a, $b ) {
				return $a['q'] === $b['q'] ? $a['i'] - $b['i'] : ( $a['q'] > $b['q'] ? -1 : 1 );
			}
		);
		foreach ( $ranked as $entry ) {
			$tag = $entry['tag'];
			if ( preg_match( '/^de(?:-|$)/', $tag ) ) {
				return 'de';
			}
			if ( preg_match( '/^en(?:-|$)/', $tag ) ) {
				return 'en';
			}
			if ( preg_match( '/^fr(?:-|$)/', $tag ) ) {
				return 'fr';
			}
			if ( preg_match( '/^(hr|bs)(?:-|$)/', $tag ) || preg_match( '/^sr-latn(?:-|$)/', $tag ) ) {
				return 'hr';
			}
			if ( '*' !== $tag ) {
				return 'en';
			}
		}
		return 'en';
	}

	/**
	 * A live target must belong to this network and have the exact language path.
	 *
	 * @param string $language Two-character language.
	 * @return string Public destination, or empty when unavailable.
	 */
	public static function destination( $language ) {
		if ( ! in_array( $language, self::LANGUAGES, true ) ) {
			return '';
		}
		$main = get_site( get_main_site_id() );
		if ( ! $main ) {
			return '';
		}
		$sites = get_sites(
			array(
				'domain' => $main->domain,
				'path'   => '/' . $language . '/',
				'number' => 2,
			)
		);
		foreach ( $sites as $site ) {
			if ( $site->archived || $site->deleted || $site->spam || ! $site->public ) {
				continue;
			}
			$public = Core::on_site(
				(int) $site->blog_id,
				static function () {
					return (int) get_option( 'blog_public', 0 );
				}
			);
			if ( 1 === $public ) {
				return get_home_url( (int) $site->blog_id, '/' );
			}
		}
		return '';
	}

	/**
	 * Try requested language first, then safe supported fallbacks.
	 *
	 * @param string $preferred User's language.
	 * @return string
	 */
	public static function preferred_destination( $preferred ) {
		foreach ( array_unique( array_merge( array( $preferred ), array( 'en', 'de', 'fr', 'hr' ) ) ) as $lang ) {
			$url = self::destination( $lang );
			if ( $url ) {
				return $url;
			}
		}
		return '';
	}

	/**
	 * Root request only. Never touch administration, REST, cron or child paths.
	 *
	 * @return bool
	 */
	public static function is_root_request() {
		if ( ! is_main_site() || is_admin() || wp_doing_cron() || is_feed() || is_preview() ||
			( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			( function_exists( 'is_sitemap' ) && is_sitemap() ) ) {
			return false;
		}
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		$path   = wp_parse_url( $uri, PHP_URL_PATH );
		$root   = wp_parse_url( get_home_url( get_main_site_id(), '/' ), PHP_URL_PATH );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only checks for the presence of public query flags.
		return 'GET' === $method
			&& $path === $root
			&& ! isset( $_GET['preview'] )
			&& ! isset( $_GET['feed'] )
			&& ! isset( $_GET['rest_route'] )
			&& ! isset( $_GET['sitemap'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Emit root-only 302 with the correct cache variance, or a bot-safe chooser.
	 *
	 * @return void
	 */
	public static function maybe_redirect() {
		if ( ! get_site_option( self::OPTION, false ) || ! self::is_root_request() ) {
			return;
		}
		$cookie   = isset( $_COOKIE['tfv_lang'] ) && is_string( $_COOKIE['tfv_lang'] )
			? sanitize_key( wp_unslash( $_COOKIE['tfv_lang'] ) ) : '';
		$header   = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) ) : '';
		$selected = in_array( $cookie, self::LANGUAGES, true ) ? $cookie : self::parse_language( $header );
		$url      = self::preferred_destination( $selected );
		if ( ! $url ) {
			return;
		}
		header( 'Vary: Accept-Language', false );
		header( 'Cache-Control: private, no-store', true );
		if ( '' === $header && ! in_array( $cookie, self::LANGUAGES, true ) ) {
			self::chooser();
			exit;
		}
		// Destinations are same-host language sites, so the safe variant applies.
		wp_safe_redirect( $url, 302, 'TFV Language Redirect' );
		exit;
	}

	/**
	 * Small, accessible chooser for crawlers without Accept-Language.
	 *
	 * @return void
	 */
	private static function chooser() {
		status_header( 200 );
		header( 'Content-Type: text/html; charset=UTF-8' );
		$names = array(
			'de' => 'Deutsch',
			'en' => 'English',
			'fr' => 'Français',
			'hr' => 'Hrvatski',
		);
		echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="index,follow"><title>Choose your language | Croatia Classic Tours</title>';
		foreach ( $names as $lang => $name ) {
			$url = self::destination( $lang );
			if ( $url ) {
				echo '<link rel="alternate" hreflang="' . esc_attr( $lang ) . '" href="' . esc_url( $url ) . '">';
			}
		}
		echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( self::destination( 'en' ) ) . '"></head><body><main><h1>Choose your language</h1><nav aria-label="Languages"><ul>';
		foreach ( $names as $lang => $name ) {
			$url = self::destination( $lang );
			if ( $url ) {
				echo '<li><a lang="' . esc_attr( $lang ) . '" href="' . esc_url( add_query_arg( 'tfv_lang', $lang, $url ) ) . '">' . esc_html( $name ) . '</a></li>';
			}
		}
		echo '</ul></nav></main></body></html>';
	}
}
