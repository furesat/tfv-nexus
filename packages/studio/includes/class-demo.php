<?php
/**
 * Croatia Classic Tours demo content.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Installs (and cleanly removes) a German-language demo for classic car
 * touring. Everything created is tagged with the `_tfv_demo` meta key, so
 * removal only ever touches demo content. The demo contains no prices, no
 * availability claims and no testimonials.
 */
final class Demo {

	const META   = '_tfv_demo';
	const OPTION = 'tfv_studio_demo';

	/**
	 * Whether the demo is installed on this site.
	 *
	 * @return array|false Stored info or false.
	 */
	public static function installed() {
		$info = get_option( self::OPTION );
		return is_array( $info ) && ! empty( $info['page_id'] ) && get_post( $info['page_id'] ) ? $info : false;
	}

	/**
	 * Imports a bundled image into the Media Library.
	 *
	 * @param string $name File name without extension.
	 * @param string $alt  Alt text.
	 * @return int Attachment ID or 0.
	 */
	private static function import_image( $name, $alt ) {
		$file = TFV_STUDIO_DIR . 'assets/demo/' . $name . '.jpg';
		if ( ! is_readable( $file ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_upload_bits( 'tfv-demo-' . $name . '.jpg', null, file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => $alt,
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		update_post_meta( $id, self::META, 1 );
		return (int) $id;
	}

	/**
	 * Creates a collection entry.
	 *
	 * @param string $type  Post type.
	 * @param array  $entry { title, excerpt, content, image, order, meta }.
	 * @param array  $media Image name => attachment ID.
	 * @return int
	 */
	private static function create_entry( $type, $entry, $media ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $type,
					'post_status'  => 'publish',
					'post_title'   => $entry['title'],
					'post_excerpt' => $entry['excerpt'],
					'post_content' => Markup::paragraph( esc_html( $entry['content'] ) ),
					'menu_order'   => $entry['order'],
				)
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, self::META, 1 );
		foreach ( $entry['meta'] as $key => $value ) {
			update_post_meta( $id, $key, is_string( $value ) ? wp_slash( $value ) : $value );
		}
		if ( ! empty( $media[ $entry['image'] ] ) ) {
			set_post_thumbnail( $id, $media[ $entry['image'] ] );
		}
		return (int) $id;
	}

	/**
	 * Installs the demo.
	 *
	 * @param bool $apply_preset Also switch to the Classic Heritage preset.
	 * @return array|\WP_Error { page_id }
	 */
	public static function install( $apply_preset = true ) {
		if ( self::installed() ) {
			return new \WP_Error( 'tfv_demo_exists', __( 'The demo is already installed.', 'tfv-dynamic-studio' ) );
		}

		// The demo needs these collections.
		$settings                = Settings::all();
		$settings['collections'] = array_values( array_unique( array_merge( $settings['collections'], array( 'tfv_tour', 'tfv_destination', 'tfv_vehicle' ) ) ) );
		update_option( Settings::OPTION, Settings::sanitize( $settings ) );
		Collections::register();

		$images = array(
			'adria-kuestenstrasse' => 'Illustration: Oldtimer auf einer Küstenstraße an der Adria',
			'altstadt-hafen'       => 'Illustration: Altstadt mit Hafen und Glockenturm',
			'inselbucht'           => 'Illustration: Bucht mit vorgelagerten Inseln',
			'weinberge'            => 'Illustration: Weinberge im Hinterland',
			'bergpass'             => 'Illustration: Serpentinen an einem Bergpass',
			'wasserfaelle'         => 'Illustration: Seen und Wasserfälle im Karst',
			'sonnenuntergang'      => 'Illustration: Sonnenuntergang über dem Meer',
			'oldtimer-cabrio'      => 'Illustration: Klassisches Cabriolet in Seitenansicht',
		);
		$media  = array();
		foreach ( $images as $name => $alt ) {
			$media[ $name ] = self::import_image( $name, $alt );
		}

		$tours    = array(
			array(
				'title'   => 'Dalmatinische Küstenstraße',
				'excerpt' => 'Von Split nach Dubrovnik: die legendäre Jadranska Magistrala, kleine Hafenstädte und lange Abende am Meer.',
				'content' => 'Eine Reise entlang einer der schönsten Küstenstraßen Europas – mit Zeit für Umwege, Hafenkaffee und den Blick aufs Meer.',
				'image'   => 'adria-kuestenstrasse',
				'order'   => 1,
				'meta'    => array(
					'tfv_subtitle'  => 'Split – Makarska – Dubrovnik',
					'tfv_badge'     => 'Küste',
					'tfv_duration'  => '7 Tage',
					'tfv_start'     => 'Split / Dubrovnik',
					'tfv_season'    => 'Mai bis Oktober',
					'tfv_features'  => array( 'Ausgewählte Boutique-Hotels', 'Roadbook und Begleitung', 'Klassiker inklusive' ),
					'tfv_cta_label' => 'Zur Tour',
					'tfv_itinerary' => array(
						array(
							'label' => 'Tag 1',
							'title' => 'Ankunft in Split',
							'text'  => 'Übergabe der Fahrzeuge, Einweisung und ein erster Abend in der Altstadt rund um den Diokletianpalast.',
						),
						array(
							'label' => 'Tag 2',
							'title' => 'Über Omiš an die Makarska Riviera',
							'text'  => 'Die Straße schmiegt sich zwischen Biokovo-Gebirge und Meer. Mittagspause mit Blick auf die Inseln.',
						),
						array(
							'label' => 'Tag 3',
							'title' => 'Neretva-Delta und Pelješac',
							'text'  => 'Mandarinenhaine, Salzgärten und die Weinberge der Halbinsel Pelješac.',
						),
						array(
							'label' => 'Tag 4',
							'title' => 'Ein Tag ohne Fahrplan',
							'text'  => 'Frei für Baden, Bootsausflug oder eine Runde auf eigene Faust.',
						),
						array(
							'label' => 'Tag 5–7',
							'title' => 'Dubrovnik und die Bucht von Cavtat',
							'text'  => 'Ankunft in Dubrovnik, Ausfahrt nach Cavtat und ein gemeinsamer Abschlussabend.',
						),
					),
				),
			),
			array(
				'title'   => 'Istrien für Genießer',
				'excerpt' => 'Hügelstädtchen, Olivenhaine und Trüffelwälder: Istrien im offenen Klassiker, entspannt und kurvenreich.',
				'content' => 'Kurze Etappen, lange Tafeln: Diese Tour verbindet die Küstenorte Istriens mit dem grünen Hinterland.',
				'image'   => 'weinberge',
				'order'   => 2,
				'meta'    => array(
					'tfv_subtitle'  => 'Rovinj – Motovun – Opatija',
					'tfv_badge'     => 'Kulinarik',
					'tfv_duration'  => '5 Tage',
					'tfv_start'     => 'Rovinj / Opatija',
					'tfv_season'    => 'April bis Oktober',
					'tfv_features'  => array( 'Weingut- und Ölmühlenbesuche', 'Kleine Gruppe', 'Klassiker inklusive' ),
					'tfv_cta_label' => 'Zur Tour',
					'tfv_itinerary' => array(
						array(
							'label' => 'Tag 1',
							'title' => 'Rovinj',
							'text'  => 'Ankommen, Fahrzeugübergabe und Abend am Hafen.',
						),
						array(
							'label' => 'Tag 2–3',
							'title' => 'Ins Hinterland nach Motovun',
							'text'  => 'Über schmale Landstraßen zu Hügelstädtchen, Weingütern und Trüffelwäldern.',
						),
						array(
							'label' => 'Tag 4–5',
							'title' => 'Opatija und die Kvarner Bucht',
							'text'  => 'Belle-Époque-Villen, Uferpromenade und eine Abschlussfahrt über den Učka.',
						),
					),
				),
			),
			array(
				'title'   => 'Velebit & Plitvicer Seen',
				'excerpt' => 'Vom Meer in die Berge: Passstraßen im Velebit, weite Hochebenen und die Seen von Plitvice.',
				'content' => 'Die Tour für alle, die Kurven lieben – und die Stille der Berge.',
				'image'   => 'bergpass',
				'order'   => 3,
				'meta'    => array(
					'tfv_subtitle'  => 'Zadar – Velebit – Plitvice',
					'tfv_badge'     => 'Berge',
					'tfv_duration'  => '6 Tage',
					'tfv_start'     => 'Zadar',
					'tfv_season'    => 'Juni bis September',
					'tfv_features'  => array( 'Passstraßen und Panoramarouten', 'Nationalpark-Besuch', 'Klassiker inklusive' ),
					'tfv_cta_label' => 'Zur Tour',
				),
			),
		);
		$tour_ids = array();
		foreach ( $tours as $tour ) {
			$tour_ids[] = self::create_entry( 'tfv_tour', $tour, $media );
		}

		$destinations = array(
			array( 'Dubrovnik', 'Die „Perle der Adria“ mit ihrer vollständig erhaltenen Stadtmauer.', 'altstadt-hafen', 'Süddalmatien', 'Mai, Juni, September' ),
			array( 'Insel Hvar', 'Lavendelfelder, stille Buchten und ein lebendiger Hafen.', 'inselbucht', 'Mitteldalmatien', 'Juni bis September' ),
			array( 'Plitvicer Seen', 'Sechzehn Seen, verbunden durch Kaskaden und Holzstege.', 'wasserfaelle', 'Lika', 'Mai bis Oktober' ),
		);
		foreach ( $destinations as $index => $d ) {
			self::create_entry(
				'tfv_destination',
				array(
					'title'   => $d[0],
					'excerpt' => $d[1],
					'content' => $d[1],
					'image'   => $d[2],
					'order'   => $index + 1,
					'meta'    => array(
						'tfv_region'    => $d[3],
						'tfv_best_time' => $d[4],
						'tfv_badge'     => $d[3],
					),
				),
				$media
			);
		}

		self::create_entry(
			'tfv_vehicle',
			array(
				'title'   => 'Klassisches Cabriolet',
				'excerpt' => 'Beispielfahrzeug der Demo. Ersetzen Sie diesen Eintrag durch Ihre tatsächliche Flotte.',
				'content' => 'Beispielfahrzeug der Demo. Ersetzen Sie diesen Eintrag durch Ihre tatsächliche Flotte.',
				'image'   => 'oldtimer-cabrio',
				'order'   => 1,
				'meta'    => array(
					'tfv_make'  => 'Marke / Modell',
					'tfv_seats' => '2 Sitze',
					'tfv_badge' => 'Beispiel',
				),
			),
			$media
		);

		$page_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Croatia Classic Tours',
					'post_name'    => 'croatia-classic-tours',
					'post_content' => self::page_content( $media, $tour_ids ),
				)
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}
		update_post_meta( $page_id, self::META, 1 );
		// Use the theme's title-less page template when it offers one (e.g. Twenty Twenty-Five).
		$templates = wp_get_theme()->get_page_templates( null, 'page' );
		if ( isset( $templates['page-no-title'] ) ) {
			update_post_meta( $page_id, '_wp_page_template', 'page-no-title' );
		}

		if ( $apply_preset ) {
			Design_System::apply_preset( 'classic-heritage' );
		}
		update_option(
			self::OPTION,
			array(
				'page_id' => (int) $page_id,
				'time'    => time(),
			),
			false
		);
		flush_rewrite_rules( false );

		return array( 'page_id' => (int) $page_id );
	}

	/**
	 * Builds the demo homepage.
	 *
	 * @param array $media    Image name => attachment ID.
	 * @param array $tour_ids Tour IDs.
	 * @return string
	 */
	private static function page_content( $media, $tour_ids ) {
		$url     = static function ( $name ) use ( $media ) {
			return ! empty( $media[ $name ] ) ? (string) wp_get_attachment_image_url( $media[ $name ], 'full' ) : TFV_STUDIO_URL . 'assets/demo/' . $name . '.jpg';
		};
		$id      = static function ( $name ) use ( $media ) {
			return ! empty( $media[ $name ] ) ? (int) $media[ $name ] : 0;
		};
		$stagger = array(
			'entrance' => 'slide-up',
			'trigger'  => 'scroll',
			'duration' => 800,
			'stagger'  => 120,
		);
		$reveal  = array(
			'entrance' => 'slide-up',
			'trigger'  => 'scroll',
			'duration' => 900,
		);

		$gallery = array();
		foreach ( array( 'altstadt-hafen', 'inselbucht', 'weinberge', 'wasserfaelle', 'bergpass', 'sonnenuntergang' ) as $name ) {
			$gallery[] = array(
				'id'      => $id( $name ),
				'url'     => $url( $name ),
				'alt'     => $id( $name ) ? (string) get_post_meta( $id( $name ), '_wp_attachment_image_alt', true ) : '',
				'caption' => array(
					'altstadt-hafen'  => 'Hafenstädte entlang der Küste',
					'inselbucht'      => 'Buchten vor den dalmatinischen Inseln',
					'weinberge'       => 'Weinberge im Hinterland',
					'wasserfaelle'    => 'Seen und Kaskaden im Karst',
					'bergpass'        => 'Passstraßen im Velebit',
					'sonnenuntergang' => 'Abendlicht über der Adria',
				)[ $name ],
			);
		}

		$sections = array(
			Markup::block( 'tfv/scroll-progress' ),

			Markup::block(
				'tfv/hero',
				array(
					'eyebrow'        => 'Croatia Classic Tours',
					'heading'        => 'Kroatien im Takt der <em>Klassiker</em>',
					'text'           => 'Kuratierte Oldtimer-Reisen entlang der Adria – auf Küstenstraßen, über Pässe und durch stille Hafenstädte.',
					'buttons'        => array(
						array(
							'text'    => 'Touren entdecken',
							'url'     => '#touren',
							'variant' => 'primary',
						),
						array(
							'text'    => 'Reise anfragen',
							'url'     => '#anfrage',
							'variant' => 'secondary',
						),
					),
					'imageId'        => $id( 'adria-kuestenstrasse' ),
					'imageUrl'       => $url( 'adria-kuestenstrasse' ),
					'imageAlt'       => 'Küstenstraße an der Adria über dem Meer',
					'focalPoint'     => array(
						'x' => 0.5,
						'y' => 0.6,
					),
					'overlayOpacity' => 42,
					'headingSize'    => 'xl',
					'entrance'       => 'reveal',
					'scrollHint'     => true,
				)
			),

			Markup::section(
				Markup::columns(
					array(
						array(
							'width'   => '54%',
							'content' => Markup::intro( 'Die Idee', 'Reisen wie in der großen Zeit des <em>Automobils</em>', 'Offenes Verdeck, der Duft von Pinien, das Meer immer in Sichtweite.' ) . "\n\n" .
								Markup::paragraph( 'Croatia Classic Tours ist eine Demo für Oldtimer-Reisen in Kroatien. Die Routen folgen kleinen Straßen statt Autobahnen, die Etappen lassen Zeit für Umwege – und abends wartet ein Haus mit Charakter.' ) . "\n\n" .
								Markup::buttons(
									array(
										array(
											'text' => 'So reisen wir',
											'url'  => '#ablauf',
										),
									)
								),
						),
						array(
							'width'   => '46%',
							'content' => Markup::image( $url( 'oldtimer-cabrio' ), 'Illustration: Klassisches Cabriolet in Seitenansicht', $id( 'oldtimer-cabrio' ) ),
						),
					),
					array( 'valign' => 'center' )
				)
			),

			Markup::section(
				Markup::intro( 'Unsere Touren', 'Drei Routen, ein Versprechen', 'Diese Übersicht ist mit der Sammlung „Touren“ verbunden: Neue Touren erscheinen automatisch.' ) . "\n\n" . Markup::spacer( '32px' ) . "\n\n" .
				Markup::block(
					'tfv/cards',
					array(
						'align'        => 'wide',
						'source'       => 'collection',
						'collection'   => 'tfv_tour',
						'cardStyle'    => 'elevated',
						'imageRatio'   => '4/3',
						'hover'        => 'zoom',
						'buttonLabel'  => 'Zur Tour',
						'tfvAnimation' => $stagger,
					)
				),
				'alt',
				'touren'
			),

			Markup::section(
				Markup::intro( 'Reiseziele', 'Orte, die man nicht vergisst' ) . "\n\n" . Markup::spacer( '32px' ) . "\n\n" .
				Markup::block(
					'tfv/cards',
					array(
						'align'        => 'wide',
						'source'       => 'collection',
						'collection'   => 'tfv_destination',
						'cardStyle'    => 'overlay',
						'imageRatio'   => '3/4',
						'hover'        => 'reveal',
						'showButton'   => false,
						'tfvAnimation' => $stagger,
					)
				)
			),

			Markup::section(
				Markup::intro( 'Beispielroute', 'Dalmatinische Küstenstraße, Tag für Tag', 'Der Reiseverlauf stammt direkt aus dem Feld „Reiseverlauf“ der Tour.' ) . "\n\n" . Markup::spacer( '32px' ) . "\n\n" .
				Markup::block(
					'tfv/timeline',
					array(
						'align'      => 'wide',
						'source'     => 'itinerary',
						'postId'     => isset( $tour_ids[0] ) ? (int) $tour_ids[0] : 0,
						'expandable' => true,
						'exclusive'  => true,
					)
				),
				'dark',
				'ablauf'
			),

			Markup::section(
				Markup::intro( 'Impressionen', 'Unterwegs' ) . "\n\n" . Markup::spacer( '32px' ) . "\n\n" .
				Markup::block(
					'tfv/gallery',
					array(
						'align'        => 'wide',
						'layout'       => 'masonry',
						'images'       => $gallery,
						'captions'     => 'overlay',
						'tfvAnimation' => array(
							'entrance' => 'fade',
							'trigger'  => 'scroll',
							'duration' => 900,
							'stagger'  => 80,
						),
					)
				)
			),

			Markup::section(
				Markup::intro( 'Gästestimmen', 'Was unsere Gäste sagen' ) . "\n\n" . Markup::spacer( '32px' ) . "\n\n" .
				Markup::block(
					'tfv/testimonials',
					array(
						'align'     => 'wide',
						'emptyText' => 'Hier lesen Sie bald, was unsere Gäste über ihre Reise erzählen.',
					),
					Markup::block( 'tfv/testimonial' ) . "\n" . Markup::block( 'tfv/testimonial' ) . "\n" . Markup::block( 'tfv/testimonial' )
				),
				'alt'
			),

			Markup::section(
				Markup::columns(
					array(
						array(
							'width'   => '40%',
							'content' => Markup::intro( 'Anfrage', 'Erzählen Sie uns von Ihrer Wunschreise', 'Wir melden uns persönlich bei Ihnen – unverbindlich.' ),
						),
						array(
							'width'   => '60%',
							'content' => Markup::block(
								'tfv/inquiry-form',
								array(
									'formName'        => 'Reiseanfrage',
									'variant'         => 'card',
									'showInterest'    => true,
									'interestLabel'   => 'Welche Tour interessiert Sie?',
									'interestOptions' => array( 'Dalmatinische Küstenstraße', 'Istrien für Genießer', 'Velebit & Plitvicer Seen', 'Individuelle Reise' ),
									'labels'          => array(
										'name'     => 'Name',
										'email'    => 'E-Mail',
										'phone'    => 'Telefon',
										'guests'   => 'Personen',
										'dateFrom' => 'Reisezeitraum von',
										'dateTo'   => 'bis',
										'message'  => 'Ihre Nachricht',
										'submit'   => 'Anfrage senden',
									),
									'consentText'     => 'Ich bin einverstanden, dass meine Angaben zur Beantwortung meiner Anfrage verarbeitet werden.',
									'successMessage'  => 'Vielen Dank! Ihre Anfrage ist bei uns eingegangen.',
									'tfvAnimation'    => $reveal,
								)
							),
						),
					)
				),
				'',
				'anfrage'
			),
		);

		return implode( "\n\n", $sections );
	}

	/**
	 * Removes all demo content (only items tagged as demo).
	 *
	 * @return int Number of removed posts.
	 */
	public static function remove() {
		$ids   = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- one-off admin action on a handful of demo items.
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off admin action.
			)
		);
		$count = 0;
		foreach ( $ids as $id ) {
			if ( 'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true ) ) {
				++$count;
			}
		}
		delete_option( self::OPTION );
		return $count;
	}
}
