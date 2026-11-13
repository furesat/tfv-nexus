<?php
/**
 * Site kits: complete starter sites (design, header, footer, pages, menu).
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

/**
 * A kit combines library pieces into a ready site. Everything it creates is
 * ordinary WordPress content (pages from blocks, a wp_navigation menu,
 * header/footer template parts, the design preset), so the customer edits it
 * like any other site. Every install is recorded and can be removed again.
 */
final class Site_Kits {

	const INSTALLS = 'tfv_studio_kit_installs';
	const META     = '_tfv_site_kit';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_post_tfv_install_kit', array( __CLASS__, 'handle_admin_install' ) );
	}

	/**
	 * Kit definitions.
	 *
	 * @return array slug => kit
	 */
	public static function kits() {
		$legal = array(
			array(
				'title'    => 'Impressum',
				'slug'     => 'impressum',
				'template' => 'tfv-page',
				'legal'    => true,
			),
			array(
				'title'    => 'Datenschutz',
				'slug'     => 'datenschutz',
				'template' => 'tfv-page',
				'legal'    => true,
			),
		);
		$kits  = array(
			'boutique-hotel'    => array(
				'label'       => __( 'Boutique hotel', 'tfv-dynamic-studio' ),
				'description' => __( 'Home, rooms, experiences, about, FAQ and contact with an editorial look.', 'tfv-dynamic-studio' ),
				'preset'      => 'boutique-hotel',
				'header'      => 'header-centered',
				'footer'      => 'footer-cta',
				'pages'       => array(
					array(
						'title'    => 'Startseite',
						'slug'     => 'startseite',
						'sections' => array( 'page-hotel-home' ),
						'front'    => true,
					),
					array(
						'title'    => 'Zimmer',
						'slug'     => 'zimmer',
						'sections' => array( 'hero-page-header', 'rooms-collection', 'rooms-feature', 'cta-banner' ),
					),
					array(
						'title'    => 'Erlebnisse',
						'slug'     => 'erlebnisse',
						'sections' => array( 'hero-page-header', 'experiences-overlay', 'gallery-masonry', 'cta-accent' ),
					),
					array(
						'title'    => 'Über uns',
						'slug'     => 'ueber-uns',
						'sections' => array( 'hero-page-header', 'about-editorial', 'about-story', 'testimonials-grid' ),
					),
					array(
						'title'    => 'FAQ',
						'slug'     => 'faq',
						'sections' => array( 'hero-page-header', 'faq-accordion', 'cta-banner' ),
					),
					array(
						'title'    => 'Kontakt',
						'slug'     => 'kontakt',
						'sections' => array( 'hero-page-header', 'contact-inquiry' ),
					),
				),
			),
			'tour-operator'     => array(
				'label'       => __( 'Tour operator', 'tfv-dynamic-studio' ),
				'description' => __( 'Home, tours with itinerary, reviews, about, FAQ and contact.', 'tfv-dynamic-studio' ),
				'preset'      => 'mediterranean-travel',
				'header'      => 'header-classic',
				'footer'      => 'footer-columns-dark',
				'pages'       => array(
					array(
						'title'    => 'Startseite',
						'slug'     => 'startseite',
						'sections' => array( 'page-tour-operator-home' ),
						'front'    => true,
					),
					array(
						'title'    => 'Reisen',
						'slug'     => 'reisen',
						'sections' => array( 'hero-page-header', 'tours-collection', 'itinerary-timeline', 'cta-accent' ),
					),
					array(
						'title'    => 'Bewertungen',
						'slug'     => 'bewertungen',
						'sections' => array( 'hero-page-header', 'testimonials-featured', 'stats-row', 'testimonials-grid' ),
					),
					array(
						'title'    => 'Über uns',
						'slug'     => 'ueber-uns',
						'sections' => array( 'hero-page-header', 'about-editorial', 'about-stats' ),
					),
					array(
						'title'    => 'FAQ',
						'slug'     => 'faq',
						'sections' => array( 'hero-page-header', 'faq-accordion' ),
					),
					array(
						'title'    => 'Kontakt',
						'slug'     => 'kontakt',
						'sections' => array( 'hero-page-header', 'contact-inquiry' ),
					),
				),
			),
			'classic-car-tours' => array(
				'label'       => __( 'Classic car tours', 'tfv-dynamic-studio' ),
				'description' => __( 'Heritage look with a dark sticky header: tours, vehicles, about and contact.', 'tfv-dynamic-studio' ),
				'preset'      => 'classic-heritage',
				'header'      => 'header-sticky-dark',
				'footer'      => 'footer-columns-dark',
				'pages'       => array(
					array(
						'title'    => 'Startseite',
						'slug'     => 'startseite',
						'sections' => array( 'hero-cinematic', 'services-cards', 'tours-manual', 'about-stats', 'gallery-carousel', 'testimonials-grid', 'cta-dark' ),
						'front'    => true,
					),
					array(
						'title'    => 'Reisen',
						'slug'     => 'reisen',
						'sections' => array( 'hero-page-header', 'tours-collection', 'itinerary-timeline', 'faq-accordion' ),
					),
					array(
						'title'    => 'Fahrzeuge',
						'slug'     => 'fahrzeuge',
						'sections' => array( 'hero-page-header', 'experiences-overlay', 'gallery-masonry' ),
					),
					array(
						'title'    => 'Über uns',
						'slug'     => 'ueber-uns',
						'sections' => array( 'hero-page-header', 'about-story', 'testimonials-featured' ),
					),
					array(
						'title'    => 'Kontakt',
						'slug'     => 'kontakt',
						'sections' => array( 'hero-page-header', 'contact-inquiry' ),
					),
				),
			),
			'destination'       => array(
				'label'       => __( 'Destination / tourism board', 'tfv-dynamic-studio' ),
				'description' => __( 'Destination landing, experiences, offers and contact.', 'tfv-dynamic-studio' ),
				'preset'      => 'nordic-calm',
				'header'      => 'header-topbar',
				'footer'      => 'footer-centered',
				'pages'       => array(
					array(
						'title'    => 'Startseite',
						'slug'     => 'startseite',
						'sections' => array( 'page-destination-landing' ),
						'front'    => true,
					),
					array(
						'title'    => 'Erleben',
						'slug'     => 'erleben',
						'sections' => array( 'hero-page-header', 'experiences-overlay', 'gallery-slider', 'cta-accent' ),
					),
					array(
						'title'    => 'Angebote',
						'slug'     => 'angebote',
						'sections' => array( 'hero-page-header', 'offers-collection', 'pricing-three' ),
					),
					array(
						'title'    => 'Kontakt',
						'slug'     => 'kontakt',
						'sections' => array( 'hero-page-header', 'contact-inquiry' ),
					),
				),
			),
			'wellness-spa'      => array(
				'label'       => __( 'Wellness & spa', 'tfv-dynamic-studio' ),
				'description' => __( 'Calm look: treatments with prices, reviews, about and booking request.', 'tfv-dynamic-studio' ),
				'preset'      => 'wellness-spa',
				'header'      => 'header-minimal',
				'footer'      => 'footer-centered',
				'pages'       => array(
					array(
						'title'    => 'Startseite',
						'slug'     => 'startseite',
						'sections' => array( 'hero-centered', 'services-cards', 'pricing-three', 'testimonials-featured', 'cta-banner' ),
						'front'    => true,
					),
					array(
						'title'    => 'Behandlungen',
						'slug'     => 'behandlungen',
						'sections' => array( 'hero-page-header', 'services-cards', 'pricing-three', 'faq-accordion' ),
					),
					array(
						'title'    => 'Über uns',
						'slug'     => 'ueber-uns',
						'sections' => array( 'hero-page-header', 'about-editorial', 'gallery-masonry' ),
					),
					array(
						'title'    => 'Kontakt',
						'slug'     => 'kontakt',
						'sections' => array( 'hero-page-header', 'contact-inquiry' ),
					),
				),
			),
			'agency'            => array(
				'label'       => __( 'Agency / services', 'tfv-dynamic-studio' ),
				'description' => __( 'Modern minimal: services, key figures, references, pricing and contact.', 'tfv-dynamic-studio' ),
				'preset'      => 'modern-minimal',
				'header'      => 'header-classic',
				'footer'      => 'footer-minimal',
				'pages'       => array(
					array(
						'title'    => 'Startseite',
						'slug'     => 'startseite',
						'sections' => array( 'hero-centered', 'services-cards', 'stats-row', 'testimonials-grid', 'cta-accent' ),
						'front'    => true,
					),
					array(
						'title'    => 'Leistungen',
						'slug'     => 'leistungen',
						'sections' => array( 'hero-page-header', 'services-cards', 'pricing-three', 'faq-accordion' ),
					),
					array(
						'title'    => 'Referenzen',
						'slug'     => 'referenzen',
						'sections' => array( 'hero-page-header', 'gallery-masonry', 'testimonials-featured' ),
					),
					array(
						'title'    => 'Kontakt',
						'slug'     => 'kontakt',
						'sections' => array( 'hero-page-header', 'contact-inquiry' ),
					),
				),
			),
		);
		foreach ( $kits as &$kit ) {
			$kit['pages'] = array_merge( $kit['pages'], $legal );
		}
		unset( $kit );
		/**
		 * Filters the site kits.
		 *
		 * @param array $kits Kits keyed by slug.
		 */
		return apply_filters( 'tfv_studio_site_kits', $kits );
	}

	/**
	 * Kits for listings.
	 *
	 * @return array
	 */
	public static function catalog() {
		$out = array();
		foreach ( self::kits() as $slug => $kit ) {
			$pages = array();
			foreach ( $kit['pages'] as $page ) {
				$pages[] = $page['title'];
			}
			$out[] = array(
				'kit'         => $slug,
				'preview_url' => Kit_Preview::url( $slug ),
				'label'       => $kit['label'],
				'description' => $kit['description'],
				'preset'      => $kit['preset'],
				'header'      => $kit['header'],
				'footer'      => $kit['footer'],
				'pages'       => $pages,
			);
		}
		return $out;
	}

	/**
	 * A kit as a blueprint (the same format AI agents write).
	 *
	 * @param string $slug Kit.
	 * @return array|null
	 */
	public static function blueprint( $slug ) {
		$kits = self::kits();
		if ( ! isset( $kits[ $slug ] ) ) {
			return null;
		}
		$kit   = $kits[ $slug ];
		$pages = array();
		foreach ( $kit['pages'] as $page ) {
			$entry = array(
				'slug'  => $page['slug'],
				'title' => $page['title'],
			);
			if ( isset( $page['template'] ) ) {
				$entry['template'] = $page['template'];
			}
			if ( ! empty( $page['front'] ) ) {
				$entry['front'] = true;
			}
			if ( ! empty( $page['legal'] ) ) {
				$entry['menu']     = false;
				$entry['sections'] = array( array( 'blocks' => M::paragraph( 'Ersetzen Sie diesen Text durch Ihre rechtlich geprüften Angaben.' ) ) );
			} else {
				$entry['sections'] = array();
				foreach ( $page['sections'] as $index => $pattern ) {
					$section = array( 'pattern' => $pattern );
					if ( 0 === $index && 'hero-page-header' === $pattern ) {
						// Sub page heroes carry the page's own title.
						$section['content'] = array( '0' => array( 'heading' => $page['title'] ) );
					}
					$entry['sections'][] = $section;
				}
			}
			$pages[] = $entry;
		}
		return array(
			'version'     => Blueprint::VERSION,
			'name'        => $kit['label'],
			'description' => $kit['description'],
			'design'      => array( 'preset' => $kit['preset'] ),
			'header'      => array( 'design' => $kit['header'] ),
			'footer'      => array( 'design' => $kit['footer'] ),
			'pages'       => $pages,
		);
	}

	/**
	 * Install a kit on the current site.
	 *
	 * @param string $slug Kit.
	 * @param array  $args status (draft|publish), design (bool), parts (bool), front (bool).
	 * @return array|\WP_Error
	 */
	public static function install( $slug, $args = array() ) {
		$blueprint = self::blueprint( $slug );
		if ( ! $blueprint ) {
			return new \WP_Error( 'tfv_unknown_kit', __( 'Unknown site kit. Call list-site-kits.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$kit    = self::kits()[ $slug ];
		$args   = wp_parse_args(
			$args,
			array(
				'status' => 'draft',
				'design' => true,
				'parts'  => true,
				'front'  => true,
			)
		);
		$status = 'publish' === $args['status'] && current_user_can( 'publish_pages' ) ? 'publish' : 'draft';
		// A premium kit's draft preview must not alter the public homepage,
		// its header/footer or global palette. Production cutover is explicit.
		if ( 'draft' === $status && ! empty( $kit['safe_draft'] ) ) {
			$args['design'] = false;
			$args['parts']  = false;
			$args['front']  = false;
		}
		$args['status'] = $status;
		$args['source'] = $slug;
		$result         = Blueprint::apply( $blueprint, $args );
		if ( ! is_wp_error( $result ) ) {
			$result['summary'] = 'Site kit installed: ' . $slug . ' (' . count( $result['pages'] ) . ' pages)';
		}
		return $result;
	}

	/**
	 * Recorded installs.
	 *
	 * @return array
	 */
	public static function installs() {
		$saved = get_option( self::INSTALLS, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Remove an install: pages to the trash, menu deleted, header/footer and
	 * design restored, front page reset.
	 *
	 * @param string $id Install ID.
	 * @return array|\WP_Error
	 */
	public static function remove( $id ) {
		$installs = self::installs();
		if ( ! isset( $installs[ $id ] ) ) {
			return new \WP_Error( 'tfv_unknown_install', __( 'Unknown kit install.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$record = $installs[ $id ];
		foreach ( $record['created'] as $post_id ) {
			if ( get_post( $post_id ) ) {
				wp_trash_post( $post_id );
			}
		}
		if ( $record['menu'] && get_post( $record['menu'] ) ) {
			wp_delete_post( $record['menu'], true );
		}
		foreach ( $record['parts'] as $area ) {
			Theme_Builder::restore_part( $area );
		}
		if ( null === $record['design_before'] ) {
			delete_option( Design_System::OPTION );
		} else {
			update_option( Design_System::OPTION, $record['design_before'] );
		}
		update_option( 'show_on_front', $record['show_on_front'] );
		update_option( 'page_on_front', $record['page_on_front'] );
		unset( $installs[ $id ] );
		update_option( self::INSTALLS, $installs, false );
		return array(
			'summary'    => 'Site kit removed: ' . $record['kit'],
			'install_id' => $id,
			'trashed'    => $record['created'],
		);
	}

	/**
	 * Admin form handler (TFV Studio → Library).
	 */
	public static function handle_admin_install() {
		if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to install site kits.', 'tfv-dynamic-studio' ) );
		}
		check_admin_referer( 'tfv_install_kit' );
		$kit    = isset( $_POST['kit'] ) ? sanitize_key( wp_unslash( $_POST['kit'] ) ) : '';
		$result = self::install( $kit, array( 'status' => 'draft' ) );
		$url    = admin_url( 'admin.php?page=tfv-studio-library' );
		$url    = is_wp_error( $result ) ? add_query_arg( 'tfv_kit_error', rawurlencode( $result->get_error_message() ), $url ) : add_query_arg( 'tfv_kit_installed', rawurlencode( $kit ), $url );
		wp_safe_redirect( $url );
		exit;
	}
}
