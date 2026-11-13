<?php
/**
 * Alpine Atelier: an original, editable quiet-luxury hospitality site kit.
 *
 * Inspired by the principles of restrained alpine editorial design, not by
 * copying any third-party markup, media, brand, or proprietary templates.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

/**
 * The kit is assembled entirely from native and TFV blocks. The optional
 * stylesheet only refines its specific sections; text, images, colors and
 * spacing remain editable in Gutenberg.
 */
final class Alpine_Atelier {

	/**
	 * Register non-destructive extensions.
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
	 * Use the plugin's own licensed placeholder assets; no remote hotlinks.
	 *
	 * @param string $name Bundled asset.
	 * @return string
	 */
	private static function image( $name ) {
		return TFV_STUDIO_URL . 'assets/demo/' . $name . '.jpg';
	}

	/**
	 * An accessible editorial display heading using a native heading block.
	 *
	 * @param string $text Text (safe inline markup authored by this plugin).
	 * @param int    $level Heading level.
	 * @param bool   $light Light heading for a dark section.
	 * @return string
	 */
	private static function heading( $text, $level = 2, $light = false ) {
		$attrs = array(
			'level'    => $level,
			'fontSize' => 'tfv-display',
		);
		$class = 'wp-block-heading has-tfv-display-font-size';
		if ( $light ) {
			$attrs['textColor'] = 'tfv-on-primary';
			$class             .= ' has-tfv-on-primary-color has-text-color';
		}
		return M::block( 'heading', $attrs, '<h' . $level . ' class="' . $class . '">' . $text . '</h' . $level . '>' );
	}

	/**
	 * Editable full-width core group with palette-aware backgrounds.
	 *
	 * @param string $inner Inner Gutenberg blocks.
	 * @param string $name  Section-specific class suffix.
	 * @param string $tone  light, alt, or dark.
	 * @param string $anchor Optional in-page anchor.
	 * @return string
	 */
	private static function section( $inner, $name, $tone = 'light', $anchor = '' ) {
		$class = 'tfv-atelier-section tfv-atelier-' . $name;
		$attrs = array(
			'tagName'   => 'section',
			'align'     => 'full',
			'className' => $class,
			'layout'    => array( 'type' => 'constrained' ),
		);

		$html_class = 'wp-block-group alignfull ' . $class;
		if ( 'alt' === $tone || 'dark' === $tone ) {
			$background               = 'dark' === $tone ? 'tfv-primary' : 'tfv-surface-alt';
			$foreground               = 'dark' === $tone ? 'tfv-on-primary' : 'tfv-ink';
			$attrs['backgroundColor'] = $background;
			$attrs['textColor']       = $foreground;
			$html_class              .= ' has-' . $background . '-background-color has-background has-' . $foreground . '-color has-text-color';
		}
		if ( $anchor ) {
			$attrs['anchor'] = $anchor;
		}
		return M::block(
			'group',
			$attrs,
			'<section' . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . ' class="' . esc_attr( $html_class ) . '">' . $inner . '</section>'
		);
	}

	/**
	 * Original warm mineral palette with WCAG AA contrast for all named pairs.
	 *
	 * @param array $presets Existing design presets.
	 * @return array
	 */
	public static function preset( $presets ) {
		$presets['alpine-atelier'] = array(
			'label'       => __( 'Alpine Atelier · Quiet Luxury', 'tfv-dynamic-studio' ),
			'description' => __( 'Original alpine editorial design: forest ink, mineral ivory and aged copper.', 'tfv-dynamic-studio' ),
			'tokens'      => array(
				'primary'           => '#253b34',
				'on_primary'        => '#f6f3eb',
				'accent'            => '#805036',
				'surface'           => '#f6f3eb',
				'surface_alt'       => '#e9e4d8',
				'ink'               => '#252e2b',
				'muted'             => '#5a625c',
				'line'              => '#d2c9b9',
				'heading_font'      => 'newsreader',
				'body_font'         => 'dm-sans',
				'heading_weight'    => 400,
				'heading_tracking'  => -0.03,
				'heading_transform' => 'none',
				'radius'            => 3,
				'button_radius'     => 2,
				'button_transform'  => 'uppercase',
				'shadow'            => 'none',
				'content_width'     => 740,
				'wide_width'        => 1360,
				'section_spacing'   => 1.2,
				'heading_scale'     => 1.1,
			),
		);
		return $presets;
	}

	/**
	 * Six distinct sections, also available individually in the pattern library.
	 *
	 * @param array $patterns Existing patterns.
	 * @return array
	 */
	public static function patterns( $patterns ) {
		$hero = M::block(
			'tfv/hero',
			array(
				'eyebrow'        => 'ALPINE ATELIER · EIN ORT FÜR RUHE',
				'heading'        => 'Weniger müssen. <em>Mehr sein.</em>',
				'text'           => 'Ein Rückzugsort in den Bergen. Raum für Natur, Zeit und die kleinen Dinge, die bleiben.',
				'mediaType'      => 'image',
				'imageUrl'       => self::image( 'alpen-chalet' ),
				'imageAlt'       => 'Chalet in alpiner Landschaft, austauschbares Beispielbild',
				'height'         => 'custom',
				'customHeight'   => '690px',
				'contentAlign'   => 'left',
				'verticalAlign'  => 'bottom',
				'overlayStyle'   => 'gradient-left',
				'overlayOpacity' => 48,
				'entrance'       => 'rise',
				'buttons'        => array(
					array(
						'text'    => 'Zimmer entdecken',
						'url'     => '#zimmer',
						'variant' => 'primary',
					),
					array(
						'text'    => 'Persönlich anfragen',
						'url'     => '#anfrage',
						'variant' => 'secondary',
					),
				),
			)
		);

		$patterns['atelier-hero'] = array(
			'title'       => __( 'Alpine Atelier · Cinematic hero', 'tfv-dynamic-studio' ),
			'description' => __( 'A mountain-image lead with an editorial headline and two clear calls to action.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-hero' ),
			'content'     => M::group(
				$hero,
				array(
					'align' => 'full',
					'class' => 'tfv-atelier-hero',
				)
			),
		);

		$identity = M::columns(
			array(
				array(
					'width'   => '43%',
					'content' => M::paragraph( '01 / DIE IDEE', 'is-style-tfv-eyebrow' ) .
						self::heading( 'Die Kunst, <em>einfach da</em> zu sein.' ) .
						M::paragraph( 'Die Berge geben den Rhythmus vor. Wir lassen Platz für das Wesentliche: Ruhe, Begegnung und eigene Entdeckungen.' ) .
						M::buttons(
							array(
								array(
									'text' => 'Unsere Haltung',
									'url'  => '#philosophie',
								),
							)
						),
				),
				array(
					'width'   => '57%',
					'content' => M::image( self::image( 'bergpass' ), 'Berglandschaft in den Alpen, austauschbares Beispielbild' ),
				),
			),
			array(
				'align'  => 'wide',
				'valign' => 'center',
			)
		);

		$patterns['atelier-identity'] = array(
			'title'       => __( 'Alpine Atelier · Editorial introduction', 'tfv-dynamic-studio' ),
			'description' => __( 'Asymmetrical typography and landscape composition.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-about' ),
			'content'     => self::section( $identity, 'identity' ),
		);

		$rooms = M::paragraph( '02 / WOHNEN', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Räume zum <em>Ankommen.</em>' ) .
			M::paragraph( 'Zeigen Sie hier Ihre tatsächlichen Zimmer, Ausstattung und Preise. Die Beispielbilder lassen sich im Editor ersetzen.' ) .
			M::block(
				'tfv/cards',
				array(
					'align'       => 'wide',
					'cardStyle'   => 'minimal',
					'imageRatio'  => '4/5',
					'showPrice'   => false,
					'hover'       => 'lift',
					'buttonLabel' => 'Zimmer anfragen',
				),
				M::block(
					'tfv/card',
					array(
						'imageUrl'   => self::image( 'alpen-chalet' ),
						'imageAlt'   => 'Chalet in alpiner Landschaft',
						'title'      => 'Zimmer mit Aussicht',
						'badge'      => 'KATEGORIE 01',
						'text'       => 'Ergänzen Sie Größe, Ausstattung und Zimmerdetails.',
						'buttonText' => 'Zimmer anfragen',
						'buttonUrl'  => '#anfrage',
					)
				) .
				M::block(
					'tfv/card',
					array(
						'imageUrl'   => self::image( 'bergpass' ),
						'imageAlt'   => 'Kurvige Passstraße in den Bergen',
						'title'      => 'Suite für freie Tage',
						'badge'      => 'KATEGORIE 02',
						'text'       => 'Ergänzen Sie die echten Merkmale dieser Kategorie.',
						'buttonText' => 'Suite anfragen',
						'buttonUrl'  => '#anfrage',
					)
				)
			);

		$patterns['atelier-rooms'] = array(
			'title'       => __( 'Alpine Atelier · Signature stays', 'tfv-dynamic-studio' ),
			'description' => __( 'Two oversized, fully editable accommodation cards without invented rates.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-rooms' ),
			'content'     => self::section( $rooms, 'rooms', 'alt', 'zimmer' ),
		);

		$experiences = M::paragraph( '03 / DRAUSSEN & DRINNEN', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Augenblicke ohne Eile.' ) .
			M::block(
				'tfv/cards',
				array(
					'align'      => 'wide',
					'cardStyle'  => 'overlay',
					'imageRatio' => '3/4',
					'hover'      => 'reveal',
					'showPrice'  => false,
				),
				M::block(
					'tfv/card',
					array(
						'imageUrl' => self::image( 'bergpass' ),
						'imageAlt' => 'Kurvige Passstraße in den Bergen',
						'badge'    => '01',
						'title'    => 'Bergluft',
						'text'     => 'Wege und Ausflüge aus Ihrer Region ergänzen.',
					)
				) .
				M::block(
					'tfv/card',
					array(
						'imageUrl' => self::image( 'wasserfaelle' ),
						'imageAlt' => 'Wasserfälle im grünen Wald',
						'badge'    => '02',
						'title'    => 'Naturzeit',
						'text'     => 'Ein besonderes Erlebnis Ihres Hauses beschreiben.',
					)
				) .
				M::block(
					'tfv/card',
					array(
						'imageUrl' => self::image( 'alpen-chalet' ),
						'imageAlt' => 'Chalet in alpiner Landschaft',
						'badge'    => '03',
						'title'    => 'Zur Ruhe kommen',
						'text'     => 'Ein Angebot oder einen Lieblingsplatz vorstellen.',
					)
				)
			);

		$patterns['atelier-experiences'] = array(
			'title'       => __( 'Alpine Atelier · Experience triptych', 'tfv-dynamic-studio' ),
			'description' => __( 'Three large photographic experiences with restrained overlays.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-services' ),
			'content'     => self::section( $experiences, 'experiences' ),
		);

		$manifesto = M::paragraph( '04 / UNSERE HALTUNG', 'is-style-tfv-eyebrow' ) .
			self::heading( 'Luxus ist, <em>Zeit zu haben.</em>', 2, true ) .
			M::paragraph( 'Hier erzählen Sie in Ihren eigenen Worten, was Ihr Haus besonders macht. Keine leeren Versprechen, nur Ihre Geschichte.' ) .
			M::buttons(
				array(
					array(
						'text'    => 'Kontakt aufnehmen',
						'url'     => '#anfrage',
						'outline' => true,
					),
				)
			);

		$patterns['atelier-manifesto'] = array(
			'title'       => __( 'Alpine Atelier · Quiet manifesto', 'tfv-dynamic-studio' ),
			'description' => __( 'A dark, spacious brand statement with editable typography.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-about', 'tfv-cta' ),
			'content'     => self::section( $manifesto, 'manifesto', 'dark', 'philosophie' ),
		);

		$contact = M::columns(
			array(
				array(
					'width'   => '42%',
					'content' => M::paragraph( '05 / KONTAKT', 'is-style-tfv-eyebrow' ) .
						self::heading( 'Ihre Auszeit <em>beginnt hier.</em>' ) .
						M::paragraph( 'Schreiben Sie uns, welche Reisezeit und Zimmerart Sie interessieren. Wir antworten persönlich.' ) .
						M::paragraph( 'Bitte ergänzen Sie Ihre echten Kontaktdaten und die Datenschutzinformationen.' ),
				),
				array(
					'width'   => '58%',
					'content' => M::block(
						'tfv/inquiry-form',
						array(
							'formName' => 'Alpine Atelier Anfrage',
							'variant'  => 'card',
						)
					),
				),
			),
			array(
				'align'  => 'wide',
				'valign' => 'center',
			)
		);

		$patterns['atelier-contact'] = array(
			'title'       => __( 'Alpine Atelier · Personal inquiry', 'tfv-dynamic-studio' ),
			'description' => __( 'Contact editorial paired with TFV inquiry form; no external booking provider.', 'tfv-dynamic-studio' ),
			'categories'  => array( 'tfv-contact' ),
			'content'     => self::section( $contact, 'contact', 'alt', 'anfrage' ),
		);

		return $patterns;
	}

	/**
	 * Add the new kit without changing or installing any existing kit.
	 *
	 * @param array $kits Current kit catalog.
	 * @return array
	 */
	public static function kit( $kits ) {
		$kits['alpine-atelier'] = array(
			'label'       => __( 'Alpine Atelier · Premium mountain retreat', 'tfv-dynamic-studio' ),
			'description' => __( 'Distinct quiet-luxury alpine site: original editorial sections, rooms, experiences, philosophy, and inquiry.', 'tfv-dynamic-studio' ),
			'safe_draft'  => true, // Admin preview must never replace a live site.
			'preset'      => 'alpine-atelier',
			'header'      => 'header-atelier',
			'footer'      => 'footer-atelier',
			'pages'       => array(
				array(
					'title'    => 'Startseite',
					'slug'     => 'atelier-startseite',
					'front'    => true,
					'sections' => array( 'atelier-hero', 'atelier-identity', 'atelier-rooms', 'atelier-experiences', 'atelier-manifesto', 'atelier-contact' ),
				),
				array(
					'title'    => 'Zimmer & Suiten',
					'slug'     => 'atelier-zimmer',
					'sections' => array( 'hero-page-header', 'atelier-rooms', 'atelier-contact' ),
				),
				array(
					'title'    => 'Erlebnisse',
					'slug'     => 'atelier-erlebnisse',
					'sections' => array( 'hero-page-header', 'atelier-experiences', 'atelier-contact' ),
				),
				array(
					'title'    => 'Philosophie',
					'slug'     => 'atelier-philosophie',
					'sections' => array( 'hero-page-header', 'atelier-identity', 'atelier-manifesto', 'atelier-contact' ),
				),
				array(
					'title'    => 'Kontakt',
					'slug'     => 'atelier-kontakt',
					'sections' => array( 'hero-page-header', 'atelier-contact' ),
				),
			),
		);
		return $kits;
	}

	/**
	 * Distinct site header. Uses the native mobile navigation overlay.
	 *
	 * @param array $headers Existing header designs.
	 * @return array
	 */
	public static function headers( $headers ) {
		$content = M::block( 'site-title', array( 'level' => 0 ) ) .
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
						'text' => 'Aufenthalt anfragen',
						'url'  => '#anfrage',
					),
				)
			);

		$headers['header-atelier'] = array(
			'title'       => __( 'Header · Alpine Atelier', 'tfv-dynamic-studio' ),
			'description' => __( 'Quiet luxury: title, mobile-ready navigation and a single inquiry action.', 'tfv-dynamic-studio' ),
			'content'     => Theme_Builder::box(
				M::group(
					$content,
					array(
						'align'  => 'wide',
						'class'  => 'tfv-atelier-header-row',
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
					'class'      => 'tfv-atelier-header',
					'padding'    => '18px',
				)
			),
		);
		return $headers;
	}

	/**
	 * A calm, fully editable footer.
	 *
	 * @param array $footers Existing footer designs.
	 * @return array
	 */
	public static function footers( $footers ) {
		$nav = M::block(
			'navigation',
			array(
				'overlayMenu' => 'mobile',
				'layout'      => array(
					'type'           => 'flex',
					'justifyContent' => 'left',
				),
			)
		);

		$cols = M::columns(
			array(
				array(
					'width'   => '48%',
					'content' => M::block( 'site-title', array( 'level' => 0 ) ) .
						M::paragraph( 'Ein Ort für Ruhe und besondere Tage. Ersetzen Sie diesen Text mit Ihrer eigenen Geschichte.' ),
				),
				array(
					'width'   => '52%',
					'content' => M::heading( 'Entdecken', 3 ) . $nav .
						M::paragraph( 'Bitte Impressum, Datenschutz und echte Kontaktdaten ergänzen.' ),
				),
			),
			array( 'align' => 'wide' )
		);

		$footers['footer-atelier'] = array(
			'title'       => __( 'Footer · Alpine Atelier', 'tfv-dynamic-studio' ),
			'description' => __( 'Spacious editorial footer with editable identity and a real navigation block.', 'tfv-dynamic-studio' ),
			'content'     => Theme_Builder::box(
				$cols,
				array(
					'tag'        => 'footer',
					'align'      => 'full',
					'background' => 'tfv-primary',
					'text'       => 'tfv-on-primary',
					'class'      => 'tfv-atelier-footer',
					'padding'    => '70px',
				)
			),
		);
		return $footers;
	}

	/**
	 * Editor + frontend styles; narrowly scoped to Alpine Atelier only.
	 */
	public static function styles() {
		if ( ! wp_style_is( 'tfv-studio-base', 'registered' ) ) {
			return;
		}
		// This stylesheet is small and fully scoped. Load it on every page
		// so a separately applied Alpine header/footer is also styled on
		// legal, blog and contact pages with no Alpine section in the body.
		wp_enqueue_style(
			'tfv-alpine-atelier',
			TFV_STUDIO_URL . 'assets/css/alpine-atelier.css',
			array( 'tfv-studio-base' ),
			TFV_STUDIO_VERSION
		);
	}
}
