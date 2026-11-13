<?php
/**
 * Riviera Editorial: original Mediterranean premium site kit.
 *
 * Built with editable core and TFV blocks. No third-party code, imagery or
 * licensed templates are copied or distributed.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

/**
 * Lightweight site kit, presets, patterns and template parts.
 */
final class Riviera_Editorial {

	/**
	 * Wire the kit into the existing non-destructive extension points.
	 */
	public static function init() {
		add_filter( 'tfv_studio_design_presets', array( __CLASS__, 'preset' ) );
		add_filter( 'tfv_studio_patterns', array( __CLASS__, 'patterns' ) );
		add_filter( 'tfv_studio_site_kits', array( __CLASS__, 'kit' ) );
		add_filter( 'tfv_studio_theme_headers', array( __CLASS__, 'headers' ) );
		add_filter( 'tfv_studio_theme_footers', array( __CLASS__, 'footers' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'styles' ), 12 );
	}

	/**
	 * Existing bundled, replaceable demonstration photo.
	 *
	 * @param string $name Licensed image filename.
	 * @return string
	 */
	private static function image( $name ) {
		return TFV_STUDIO_URL . 'assets/demo/' . $name . '.jpg';
	}

	/**
	 * Fully editable display heading.
	 *
	 * @param string $copy Heading markup.
	 * @param int    $level HTML heading level.
	 * @return string
	 */
	private static function heading( $copy, $level = 2 ) {
		return M::heading( $copy, $level, 'is-style-tfv-display' );
	}

	/**
	 * An editorial section using native Group markup.
	 *
	 * @param string $inner Native Gutenberg blocks.
	 * @param string $name  Unique section name.
	 * @param string $tone  light, sand or dark.
	 * @param string $anchor Optional page anchor.
	 * @return string
	 */
	private static function section( $inner, $name, $tone = 'light', $anchor = '' ) {
		$class = 'tfv-riviera-section tfv-riviera-' . $name;
		$attrs = array(
			'tagName'   => 'section',
			'align'     => 'full',
			'className' => $class,
			'layout'    => array( 'type' => 'constrained' ),
		);
		if ( $anchor ) {
			$attrs['anchor'] = $anchor;
		}
		$html_class = 'wp-block-group alignfull ' . $class;
		if ( 'sand' === $tone || 'dark' === $tone ) {
			$background               = 'dark' === $tone ? 'tfv-primary' : 'tfv-surface-alt';
			$foreground               = 'dark' === $tone ? 'tfv-on-primary' : 'tfv-ink';
			$attrs['backgroundColor'] = $background;
			$attrs['textColor']       = $foreground;
			$html_class              .= ' has-' . $background . '-background-color has-background has-' . $foreground . '-color has-text-color';
		}
		return M::block(
			'group',
			$attrs,
			'<section' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . ' class="' . esc_attr( $html_class ) . '">' . $inner . '</section>'
		);
	}

	/**
	 * Mediterranean palette designed for legible editorial type.
	 *
	 * @param array $presets Existing presets.
	 * @return array
	 */
	public static function preset( $presets ) {
		$presets['riviera-editorial'] = array(
			'label'       => __( 'Riviera Editorial · Mediterranean Escape', 'tfv-dynamic-studio' ),
			'description' => __( 'Original coastal editorial design: sea ink, warm parchment, oxidised clay and elegant typography.', 'tfv-dynamic-studio' ),
			'tokens'      => array(
				'primary'           => '#143740',
				'on_primary'        => '#fcf9f2',
				'accent'            => '#945039',
				'surface'           => '#fcf9f2',
				'surface_alt'       => '#e7eee8',
				'ink'               => '#143740',
				'muted'             => '#435961',
				'line'              => '#c6d1cf',
				'heading_font'      => 'cormorant-garamond',
				'body_font'         => 'manrope',
				'heading_weight'    => 400,
				'heading_tracking'  => -0.035,
				'heading_transform' => 'none',
				'radius'            => 2,
				'button_radius'     => 0,
				'button_transform'  => 'uppercase',
				'shadow'            => 'none',
				'content_width'     => 760,
				'wide_width'        => 1420,
				'section_spacing'   => 1.15,
				'heading_scale'     => 1.18,
			),
		);
		return $presets;
	}

	/**
	 * Seven original, reusable native patterns.
	 *
	 * @param array $patterns Existing library.
	 * @return array
	 */
	public static function patterns( $patterns ) {
		$hero_copy                = M::paragraph( 'RIVIERA EDITORIAL · AM MEER ANKOMMEN', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Dort, wo die <em>Zeit weiter</em> wird.', 1 ) .
			M::paragraph( 'Salz auf der Haut. Licht auf den Wänden. Ein anderer Rhythmus, ganz nah am Meer.', 'is-style-tfv-lead' ) .
			M::buttons(
				array(
					array(
						'text' => 'Unsere Aufenthalte',
						'url'  => '#aufenthalte',
					),
					array(
						'text'    => 'Persönlich anfragen',
						'url'     => '#anfrage',
						'outline' => true,
					),
				)
			);
		$hero                     = M::columns(
			array(
				array(
					'width'   => '46%',
					'content' => M::group( $hero_copy, array( 'class' => 'tfv-riviera-hero-copy' ) ),
				),
				array(
					'width'   => '54%',
					'content' => M::image( self::image( 'inselbucht' ), 'Mediterrane Küstenbucht, austauschbares Demo-Reisemotiv' ),
				),
			),
			array(
				'align'  => 'wide',
				'valign' => 'center',
				'class'  => 'tfv-riviera-hero-grid',
			)
		);
		$patterns['riviera-hero'] = array(
			'title'       => __( 'Riviera · Split-screen coastal hero', 'tfv-dynamic-studio' ),
			'description' => __( 'Original typographic split hero, oversized portrait photo and dual inquiry navigation.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-hero' ),
			'content'     => self::section( $hero, 'hero' ),
		);

		$story                     = M::paragraph( '01 / EIN GEFÜHL FÜR DEN ORT', 'is-style-tfv-eyebrow' ) .
			M::columns(
				array(
					array(
						'width'   => '58%',
						'content' => self::heading( 'Ein stiller Luxus. <em>Ganz ohne Eile.</em>' ),
					),
					array(
						'width'   => '42%',
						'content' => M::paragraph( 'Hier beginnt Ihre eigene Geschichte: die Architektur, die Menschen und die kleinen Details, die einen Aufenthalt unverwechselbar machen.' ) .
							M::buttons(
								array(
									array(
										'text' => 'Mehr über uns',
										'url'  => '#haltung',
									),
								)
							),
					),
				),
				array(
					'align'  => 'wide',
					'valign' => 'center',
					'class'  => 'tfv-riviera-story-grid',
				)
			);
		$patterns['riviera-story'] = array(
			'title'       => __( 'Riviera · Editorial introduction', 'tfv-dynamic-studio' ),
			'description' => __( 'Magazine-like oversized quote on one side and concise introductory story on the other.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-about' ),
			'content'     => self::section( $story, 'story', 'sand' ),
		);

		$stays                     = M::paragraph( '02 / BLEIBEN', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Platz für <em>Meer.</em>' ) .
			M::paragraph( 'Tauschen Sie Bilder und Beispieltexte gegen Ihre echten Zimmer, Villen oder Suiten aus.' ) .
			M::block(
				'tfv/cards',
				array(
					'align'       => 'wide',
					'cardStyle'   => 'minimal',
					'columns'     => 2,
					'imageRatio'  => '4/5',
					'showPrice'   => false,
					'hover'       => 'lift',
					'buttonLabel' => 'Aufenthalt anfragen',
				),
				M::block(
					'tfv/card',
					array(
						'imageUrl'   => self::image( 'sonnenuntergang' ),
						'imageAlt'   => 'Sonnenuntergang über dem Meer an der Küste',
						'title'      => 'Zimmer voller Licht',
						'badge'      => 'KATEGORIE 01',
						'text'       => 'Beschreibung und Originalfotos Ihrer Unterkunft hier einfügen.',
						'buttonText' => 'Anfragen',
						'buttonUrl'  => '#anfrage',
					)
				) .
				M::block(
					'tfv/card',
					array(
						'imageUrl'   => self::image( 'inselbucht' ),
						'imageAlt'   => 'Bucht mit türkisfarbenem Wasser vor einer Insel',
						'title'      => 'Ein Rückzugsort für zwei',
						'badge'      => 'KATEGORIE 02',
						'text'       => 'Fläche, Ausstattung und echte Verfügbarkeit selbst ergänzen.',
						'buttonText' => 'Anfragen',
						'buttonUrl'  => '#anfrage',
					)
				)
			);
		$patterns['riviera-stays'] = array(
			'title'       => __( 'Riviera · Stays in two columns', 'tfv-dynamic-studio' ),
			'description' => __( 'Asymmetric coastal cards with editable content, no invented prices or room photos.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-rooms' ),
			'content'     => self::section( $stays, 'stays', 'light', 'aufenthalte' ),
		);

		$moments                     = M::paragraph( '03 / MOMENTE', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Was bleibt, <em>sind die Augenblicke.</em>' ) .
			M::block(
				'tfv/cards',
				array(
					'align'      => 'wide',
					'cardStyle'  => 'overlay',
					'imageRatio' => '3/4',
					'columns'    => 3,
					'showPrice'  => false,
					'hover'      => 'reveal',
				),
				M::block(
					'tfv/card',
					array(
						'imageUrl' => self::image( 'altstadt-hafen' ),
						'imageAlt' => 'Altstadt mit Hafen am Meer',
						'badge'    => '01',
						'title'    => 'Gassen & Geschichten',
						'text'     => 'Orte entdecken, die Sie Gästen persönlich empfehlen.',
					)
				) .
				M::block(
					'tfv/card',
					array(
						'imageUrl' => self::image( 'weinberge' ),
						'imageAlt' => 'Weinberge in sanfter Hügellandschaft',
						'badge'    => '02',
						'title'    => 'Genuss mit Aussicht',
						'text'     => 'Ihre kulinarischen Angebote und regionalen Partner ergänzen.',
					)
				) .
				M::block(
					'tfv/card',
					array(
						'imageUrl' => self::image( 'adria-kuestenstrasse' ),
						'imageAlt' => 'Küstenstraße entlang der Adria',
						'badge'    => '03',
						'title'    => 'Wege ans Wasser',
						'text'     => 'Erlebnisse mit echten Informationen und Bildern präsentieren.',
					)
				)
			);
		$patterns['riviera-moments'] = array(
			'title'       => __( 'Riviera · Three coastal experiences', 'tfv-dynamic-studio' ),
			'description' => __( 'Travel-editorial triptych with locally bundled images and editable text.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-services' ),
			'content'     => self::section( $moments, 'moments', 'sand', 'erlebnisse' ),
		);

		$journal                     = M::columns(
			array(
				array(
					'width'   => '57%',
					'content' => M::image( self::image( 'altstadt-hafen' ), 'Mediterrane Altstadt und Hafen, austauschbares Reisemotiv' ),
				),
				array(
					'width'   => '43%',
					'content' => M::paragraph( '04 / DAS JOURNAL', 'is-style-tfv-eyebrow' ) .
						self::heading( 'Geschichten mit <em>Meerblick.</em>' ) .
						M::paragraph( 'Der erste Kaffee am Hafen. Lieblingsplätze hinter der nächsten Ecke. Nutzen Sie diese Seite für Ihre echten Reisetipps und Geschichten.' ) .
						M::buttons(
							array(
								array(
									'text' => 'Erlebnisse entdecken',
									'url'  => '#erlebnisse',
								),
							)
						),
				),
			),
			array(
				'align'  => 'wide',
				'valign' => 'center',
				'class'  => 'tfv-riviera-journal-grid',
			)
		);
		$patterns['riviera-journal'] = array(
			'title'       => __( 'Riviera · Coastal journal feature', 'tfv-dynamic-studio' ),
			'description' => __( 'Large image and offset editorial text for destinations, articles or local knowledge.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-about', 'tfv-gallery' ),
			'content'     => self::section( $journal, 'journal' ),
		);

		$manifesto                     = M::paragraph( '05 / UNSERE HALTUNG', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Nicht mehr sehen. <em>Mehr fühlen.</em>' ) .
			M::paragraph( 'Eine Einladung, den Ort in Ihrem eigenen Tempo kennenzulernen. Erzählen Sie hier, was Ihre Marke wirklich besonders macht.' ) .
			M::buttons(
				array(
					array(
						'text'    => 'Mit uns sprechen',
						'url'     => '#anfrage',
						'outline' => true,
					),
				)
			);
		$patterns['riviera-manifesto'] = array(
			'title'       => __( 'Riviera · Full-bleed brand manifesto', 'tfv-dynamic-studio' ),
			'description' => __( 'Deep sea-ink contrast statement with a single inquiry action.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-about', 'tfv-cta' ),
			'content'     => self::section( $manifesto, 'manifesto', 'dark', 'haltung' ),
		);

		$inquiry                     = M::columns(
			array(
				array(
					'width'   => '43%',
					'content' => M::paragraph( '06 / IHRE ANFRAGE', 'is-style-tfv-eyebrow' ) .
						self::heading( 'Die Vorfreude <em>beginnt hier.</em>' ) .
						M::paragraph( 'Erzählen Sie uns Ihre Wünsche und den ungefähren Reisezeitraum. Wir melden uns persönlich.' ) .
						M::paragraph( 'Vor der Veröffentlichung bitte eigene Kontaktdaten, Datenschutz und Formularempfänger eintragen.' ),
				),
				array(
					'width'   => '57%',
					'content' => M::block(
						'tfv/inquiry-form',
						array(
							'formName' => 'Riviera Editorial Anfrage',
							'variant'  => 'card',
						)
					),
				),
			),
			array(
				'align'  => 'wide',
				'valign' => 'center',
				'class'  => 'tfv-riviera-inquiry-grid',
			)
		);
		$patterns['riviera-inquiry'] = array(
			'title'       => __( 'Riviera · Personal inquiry', 'tfv-dynamic-studio' ),
			'description' => __( 'Accessible native contact layout with TFV inquiry form and editable explanatory copy.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-contact' ),
			'content'     => self::section( $inquiry, 'inquiry', 'sand', 'anfrage' ),
		);

		return $patterns;
	}

	/**
	 * Six-page editable site kit with a safe draft-install mode.
	 *
	 * @param array $kits Existing kits.
	 * @return array
	 */
	public static function kit( $kits ) {
		$kits['riviera-editorial'] = array(
			'label'       => __( 'Riviera Editorial · Premium coastal escape', 'tfv-dynamic-studio' ),
			'description' => __( 'Original Mediterranean editorial site with six pages, seven reusable sections, custom header and footer.', 'tfv-dynamic-studio' ),
			'safe_draft'  => true,
			'preset'      => 'riviera-editorial',
			'header'      => 'header-riviera',
			'footer'      => 'footer-riviera',
			'pages'       => array(
				array(
					'title'    => 'Startseite',
					'slug'     => 'riviera-startseite',
					'front'    => true,
					'sections' => array( 'riviera-hero', 'riviera-story', 'riviera-stays', 'riviera-moments', 'riviera-journal', 'riviera-manifesto', 'riviera-inquiry' ),
				),
				array(
					'title'    => 'Aufenthalte',
					'slug'     => 'riviera-aufenthalte',
					'sections' => array( 'hero-page-header', 'riviera-stays', 'riviera-journal', 'riviera-inquiry' ),
				),
				array(
					'title'    => 'Erlebnisse',
					'slug'     => 'riviera-erlebnisse',
					'sections' => array( 'hero-page-header', 'riviera-moments', 'riviera-journal', 'riviera-inquiry' ),
				),
				array(
					'title'    => 'Journal',
					'slug'     => 'riviera-journal',
					'sections' => array( 'hero-page-header', 'riviera-journal', 'riviera-moments', 'riviera-inquiry' ),
				),
				array(
					'title'    => 'Über uns',
					'slug'     => 'riviera-ueber-uns',
					'sections' => array( 'hero-page-header', 'riviera-story', 'riviera-manifesto', 'riviera-inquiry' ),
				),
				array(
					'title'    => 'Kontakt',
					'slug'     => 'riviera-kontakt',
					'sections' => array( 'hero-page-header', 'riviera-inquiry' ),
				),
			),
		);
		return $kits;
	}

	/**
	 * Coastal masthead, with native WordPress mobile navigation.
	 *
	 * @param array $headers Existing headers.
	 * @return array
	 */
	public static function headers( $headers ) {
		$content                   = M::block( 'site-title', array( 'level' => 0 ) ) .
			M::block(
				'navigation',
				array(
					'overlayMenu' => 'mobile',
					'layout'      => array(
						'type'           => 'flex',
						'justifyContent' => 'center',
					),
				)
			) .
			M::buttons(
				array(
					array(
						'text' => 'Anfrage',
						'url'  => '#anfrage',
					),
				)
			);
		$headers['header-riviera'] = array(
			'title'       => __( 'Header · Riviera Editorial', 'tfv-dynamic-studio' ),
			'description' => __( 'Editorial coastal identity, native responsive navigation and inquiry action.', 'tfv-dynamic-studio' ),
			'content'     => Theme_Builder::box(
				M::group(
					$content,
					array(
						'align'  => 'wide',
						'class'  => 'tfv-riviera-header-row',
						'layout' => array(
							'type'           => 'flex',
							'justifyContent' => 'space-between',
							'flexWrap'       => 'wrap',
						),
					)
				),
				array(
					'align'      => 'full',
					'background' => 'tfv-surface',
					'text'       => 'tfv-ink',
					'class'      => 'tfv-riviera-header',
					'padding'    => '17px',
				)
			),
		);
		return $headers;
	}

	/**
	 * Sea-ink footer with editable columns and real WordPress navigation.
	 *
	 * @param array $footers Existing footers.
	 * @return array
	 */
	public static function footers( $footers ) {
		$nav                       = M::block(
			'navigation',
			array(
				'overlayMenu' => 'mobile',
				'layout'      => array(
					'type'           => 'flex',
					'justifyContent' => 'left',
				),
			)
		);
		$content                   = M::columns(
			array(
				array(
					'width'   => '57%',
					'content' => M::block( 'site-title', array( 'level' => 0 ) ) .
						M::heading( 'Das Meer bleibt.', 2 ) .
						M::paragraph( 'Ein Ort für leise Tage und schöne Entdeckungen. Ersetzen Sie diese Demo-Aussage durch Ihre eigene.' ),
				),
				array(
					'width'   => '43%',
					'content' => M::heading( 'Entdecken', 3 ) . $nav .
						M::paragraph( 'Impressum, Datenschutz und echte Kontaktdaten bitte ergänzen.' ),
				),
			),
			array(
				'align' => 'wide',
				'class' => 'tfv-riviera-footer-columns',
			)
		);
		$footers['footer-riviera'] = array(
			'title'       => __( 'Footer · Riviera Editorial', 'tfv-dynamic-studio' ),
			'description' => __( 'Full-width coastal editorial footer with adjustable native content and navigation.', 'tfv-dynamic-studio' ),
			'content'     => Theme_Builder::box(
				$content,
				array(
					'tag'        => 'footer',
					'align'      => 'full',
					'background' => 'tfv-primary',
					'text'       => 'tfv-on-primary',
					'class'      => 'tfv-riviera-footer',
					'padding'    => '72px',
				)
			),
		);
		return $footers;
	}

	/**
	 * Load a compact, fully scoped CSS file in the editor and on the site.
	 */
	public static function styles() {
		if ( ! wp_style_is( 'tfv-studio-base', 'registered' ) ) {
			return;
		}
		wp_enqueue_style(
			'tfv-riviera-editorial',
			TFV_STUDIO_URL . 'assets/css/riviera-editorial.css',
			array( 'tfv-studio-base' ),
			TFV_STUDIO_VERSION
		);
	}
}
