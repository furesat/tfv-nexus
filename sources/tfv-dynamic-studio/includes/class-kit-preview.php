<?php
/**
 * Public, read-only starter-site previews. No content is installed or saved.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Renders only bundled kit definitions, never database drafts. */
final class Kit_Preview {

	/**
	 * Current validated kit.
	 *
	 * @var array|null
	 */
	private static $kit;
	/**
	 * Current kit slug.
	 *
	 * @var string
	 */
	private static $slug = '';

	/** Register before language and canonical redirects. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'prepare' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'display' ), -100 );
	}

	/**
	 * Shareable link; deliberately needs no login or nonce.
	 *
	 * @param string $kit Kit slug.
	 * @param string $page Optional page slug.
	 * @return string
	 */
	public static function url( $kit, $page = '' ) {
		$args = array( 'tfv_kit_preview' => $kit );
		if ( $page ) {
			$args['tfv_kit_page'] = $page;
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Read a scalar query value. Arrays are rejected.
	 *
	 * @param string $key Query key.
	 * @return string
	 */
	private static function query( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public preview.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/** Prepare request-local design state without changing stored options. */
	public static function prepare() {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$slug = self::query( 'tfv_kit_preview' );
		if ( ! $slug ) {
			return;
		}
		$kits = Site_Kits::kits();
		if ( ! isset( $kits[ $slug ] ) ) {
			return;
		}
		self::$slug = $slug;
		self::$kit  = $kits[ $slug ];
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- page-cache plugin convention.
			define( 'DONOTCACHEPAGE', true );
		}
		add_filter( 'pre_option_' . Design_System::OPTION, array( __CLASS__, 'design' ) );
	}

	/**
	 * Override only this request's option reads.
	 *
	 * @return array
	 */
	public static function design() {
		return array(
			'preset'         => self::$kit['preset'],
			'overrides'      => array(),
			'apply_to_theme' => true,
		);
	}

	/**
	 * Supply kit navigation and identity; keep preview forms inert.
	 *
	 * @param mixed $result Pre-rendered block.
	 * @param array $block Parsed block.
	 * @return mixed
	 */
	public static function block( $result, $block ) {
		if ( 'core/site-title' === $block['blockName'] ) {
			return '<p class="wp-block-site-title"><a href="' . esc_url( self::url( self::$slug ) ) . '">' . esc_html( self::$kit['label'] ) . '</a></p>';
		}
		if ( in_array( $block['blockName'], array( 'core/site-logo', 'core/site-tagline' ), true ) ) {
			return '';
		}
		return $result;
	}

	/**
	 * Preserve inquiry layout while disabling every form control.
	 *
	 * @param string $html Form markup.
	 * @return string
	 */
	public static function form( $html ) {
		$tags = new \WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag() ) {
			if ( in_array( $tags->get_tag(), array( 'INPUT', 'BUTTON', 'SELECT', 'TEXTAREA' ), true ) ) {
				$tags->set_attribute( 'disabled', true );
			}
		}
		return $tags->get_updated_html() . '<p role="note">' . esc_html__( 'Preview only. Inquiry sending is disabled.', 'tfv-dynamic-studio' ) . '</p>';
	}

	/**
	 * Replace stored menu references with native, responsive kit links.
	 *
	 * @param array $block Parsed block.
	 * @return array
	 */
	public static function navigation( $block ) {
		if ( 'tfv/cards' === $block['blockName'] && isset( $block['attrs']['source'] ) && 'collection' === $block['attrs']['source'] ) {
			// Use bundled sample cards, never the host site's published inventory.
			$is_room = 'tfv_room' === ( $block['attrs']['collection'] ?? '' );
			$items   = $is_room ? array( 'Doppelzimmer', 'Panorama Suite', 'Chalet Suite' ) : array( 'Küste entdecken', 'Zeit in den Bergen', 'Eine besondere Auszeit' );
			$markup  = '';
			foreach ( $items as $title ) {
				$markup .= Markup::block(
					'tfv/card',
					array(
						'title'      => $title,
						'imageUrl'   => TFV_STUDIO_URL . 'assets/demo/' . ( $is_room ? 'alpen-chalet.jpg' : 'inselbucht.jpg' ),
						'buttonText' => 'Anfragen',
						'buttonUrl'  => self::url( self::$slug, 'kontakt' ),
					)
				);
			}
			$block['attrs']['source'] = 'manual';
			$block['innerBlocks']     = parse_blocks( $markup );
			$block['innerContent']    = array_fill( 0, count( $block['innerBlocks'] ), null );
			$block['innerHTML']       = '';
		}
		if ( 'core/navigation' !== $block['blockName'] ) {
			return $block;
		}
		unset( $block['attrs']['ref'] );
		$links = '';
		foreach ( self::$kit['pages'] as $page ) {
			if ( empty( $page['legal'] ) ) {
				$links .= Markup::block(
					'navigation-link',
					array(
						'label' => $page['title'],
						'url'   => self::url( self::$slug, $page['slug'] ),
						'kind'  => 'custom',
					)
				);
			}
		}
		$block['innerBlocks']  = parse_blocks( $links );
		$block['innerContent'] = array_fill( 0, count( $block['innerBlocks'] ), null );
		$block['innerHTML']    = '';
		return $block;
	}

	/**
	 * Keep internal links inside the selected kit, including subdirectory sites.
	 *
	 * @param string $html Rendered markup.
	 * @return string
	 */
	public static function links( $html ) {
		$tags = new \WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag( 'a' ) ) {
			$href = $tags->get_attribute( 'href' );
			if ( ! is_string( $href ) || '' === $href || '#' === $href[0] || preg_match( '~^(mailto:|tel:)~i', $href ) ) {
				continue;
			}
			$host = wp_parse_url( $href, PHP_URL_HOST );
			if ( $host && wp_parse_url( home_url( '/' ), PHP_URL_HOST ) !== $host ) {
				continue;
			}
			if ( false !== strpos( $href, 'tfv_kit_preview=' ) ) {
				continue;
			}
			$path   = trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' );
			$slug   = basename( $path );
			$target = '';
			foreach ( self::$kit['pages'] as $page ) {
				if ( $slug === $page['slug'] || ( '' !== $slug && substr( $page['slug'], -strlen( '-' . $slug ) ) === '-' . $slug ) ) {
					$target = $page['slug'];
					break;
				}
			}
			$tags->set_attribute( 'href', self::url( self::$slug, $target ) );
		}
		return $tags->get_updated_html();
	}

	/** Render an isolated document using the kit's actual blocks and styles. */
	public static function display() {
		if ( ! self::query( 'tfv_kit_preview' ) ) {
			return;
		}
		if ( ! self::$kit || ! in_array( ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ), array( 'GET', 'HEAD' ), true ) ) {
			wp_die( esc_html__( 'Preview not found.', 'tfv-dynamic-studio' ), '', array( 'response' => 404 ) );
		}
		$bp   = Site_Kits::blueprint( self::$slug );
		$slug = self::query( 'tfv_kit_page' );
		$page = null;
		foreach ( $bp['pages'] as $candidate ) {
			if ( $slug === $candidate['slug'] || ( ! $slug && ! empty( $candidate['front'] ) ) ) {
				$page = $candidate;
				break;
			}
		}
		if ( ! $page ) {
			wp_die( esc_html__( 'Preview page not found.', 'tfv-dynamic-studio' ), '', array( 'response' => 404 ) );
		}
		status_header( 200 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		show_admin_bar( false );
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		add_filter(
			'pre_get_document_title',
			static function () use ( $page ) {
				return $page['title'] . ' · ' . self::$kit['label'];
			}
		);
		add_filter( 'pre_render_block', array( __CLASS__, 'block' ), 10, 2 );
		add_filter( 'render_block_tfv/inquiry-form', array( __CLASS__, 'form' ) );
		add_filter( 'render_block_data', array( __CLASS__, 'navigation' ) );
		$content = '';
		foreach ( $page['sections'] as $section ) {
			$blocks = Blueprint::section( $section );
			if ( ! is_wp_error( $blocks ) ) {
				$content .= serialize_blocks( $blocks );
			}
		}
		$headers = Theme_Builder::headers();
		$footers = Theme_Builder::footers();
		// Render before wp_head so block-specific styles and modules are enqueued.
		$html = do_blocks( $headers[ self::$kit['header'] ]['content'] ) . '<main id="main">' . do_blocks( $content ) . '</main>' . do_blocks( $footers[ self::$kit['footer'] ]['content'] );
		$html = self::links( $html );
		wp_enqueue_style( 'wp-block-library' );
		wp_enqueue_style( 'tfv-studio-base' );
		echo '<!doctype html><html ';
		language_attributes();
		echo '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1">';
		wp_head();
		echo '<style>body{margin:0}.wp-site-blocks{padding:0}.wp-site-blocks>*+*{margin-block-start:0}</style></head><body class="page page-template-tfv-landing tfv-kit-preview">';
		wp_body_open();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered registered blocks.
		echo '<div class="wp-site-blocks">' . $html . '</div>';
		wp_footer();
		echo '</body></html>';
		exit;
	}
}
