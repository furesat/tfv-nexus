<?php
/**
 * AI Designer: turn a written brief into an editable block page.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic planner: it reads the brief (German, English or Turkish
 * keywords), picks an industry, a design preset and library sections, and
 * builds the page from normal blocks. The calling AI then writes the real
 * texts into the returned text slots with update-block. No external service
 * is called and nothing is generated that the customer cannot edit.
 */
final class Ai_Designer {

	/**
	 * Industry keywords.
	 */
	const INDUSTRIES = array(
		'classic-car-tours' => array( 'oldtimer', 'classic car', 'klassik', 'klasik araba', 'vintage car', 'sternfahrt', 'automobil' ),
		'boutique-hotel'    => array( 'hotel', 'zimmer', 'otel', 'room', 'suite', 'pension', 'resort', 'unterkunft', 'konaklama' ),
		'tour-operator'     => array( 'tour', 'reise', 'tur', 'travel', 'trip', 'urlaub', 'seyahat', 'gezi', 'itinerary' ),
		'wellness-spa'      => array( 'spa', 'wellness', 'massage', 'masaj', 'beauty', 'kosmetik', 'yoga', 'therapie' ),
		'destination'       => array( 'destination', 'region', 'tourismus', 'stadt', 'city guide', 'turizm', 'bölge', 'gemeinde' ),
		'agency'            => array( 'agentur', 'agency', 'ajans', 'consult', 'beratung', 'studio', 'service', 'hizmet', 'kanzlei' ),
	);

	/**
	 * Tone keywords mapped to presets.
	 */
	const TONES = array(
		'alpine-luxury'        => array( 'alpin', 'alpine', 'mountain', 'berg', 'dağ', 'chalet', 'ski' ),
		'mediterranean-travel' => array( 'mediterran', 'mediterranean', 'akdeniz', 'meer', 'sea', 'deniz', 'adria', 'küste', 'coast', 'beach' ),
		'classic-heritage'     => array( 'heritage', 'tradition', 'klassisch', 'nostalg', 'historic', 'tarihi' ),
		'modern-minimal'       => array( 'minimal', 'modern', 'clean', 'sade', 'tech' ),
		'city-night'           => array( 'dark', 'night', 'nacht', 'gece', 'club', 'bar' ),
		'nordic-calm'          => array( 'nordic', 'skandinav', 'calm', 'ruhig', 'sakin', 'natur', 'nature' ),
		'desert-oasis'         => array( 'desert', 'wüste', 'çöl', 'oasis', 'oase' ),
		'riviera-deco'         => array( 'riviera', 'deco', 'glamour', 'retro' ),
		'wellness-spa'         => array( 'zen', 'relax', 'entspann', 'rahat' ),
		'boutique-hotel'       => array( 'boutique', 'luxury', 'luxus', 'lüks', 'premium', 'elegant' ),
	);

	/**
	 * Section keywords: a section is added when the brief asks for it.
	 */
	const WANTS = array(
		'faq-accordion'       => array( 'faq', 'fragen', 'soru', 'questions' ),
		'pricing-three'       => array( 'preis', 'price', 'pricing', 'fiyat', 'paket', 'package', 'tarif' ),
		'gallery-masonry'     => array( 'galerie', 'gallery', 'galeri', 'fotos', 'photos', 'bilder' ),
		'testimonials-grid'   => array( 'bewertung', 'testimonial', 'review', 'yorum', 'referenz', 'kunden sagen' ),
		'stats-row'           => array( 'zahlen', 'stats', 'statist', 'rakam', 'kennzahl', 'figures' ),
		'about-story'         => array( 'geschichte', 'story', 'hikaye', 'tarihçe', 'history', 'team', 'ekip' ),
		'itinerary-timeline'  => array( 'ablauf', 'itinerary', 'program', 'reiseverlauf', 'tag für tag', 'day by day', 'gün gün' ),
		'tours-collection'    => array( 'touren', 'tours', 'turlar', 'reisen', 'trips' ),
		'rooms-collection'    => array( 'zimmer', 'rooms', 'odalar', 'suiten' ),
		'offers-collection'   => array( 'angebot', 'offer', 'kampanya', 'deals', 'arrangement' ),
		'contact-inquiry'     => array( 'kontakt', 'contact', 'iletişim', 'anfrage', 'inquiry', 'booking', 'buchung', 'rezervasyon', 'form' ),
		'experiences-overlay' => array( 'erlebnis', 'experience', 'deneyim', 'aktivität', 'activities' ),
	);

	/**
	 * Lower-case haystack matching.
	 *
	 * @param string $text Brief.
	 * @param array  $words Keywords.
	 * @return int Number of hits.
	 */
	private static function hits( $text, $words ) {
		$count = 0;
		foreach ( $words as $word ) {
			if ( false !== mb_strpos( $text, $word ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Best match of a keyword table.
	 *
	 * @param string $text Brief.
	 * @param array  $table slug => keywords.
	 * @return string Slug or empty.
	 */
	private static function best( $text, $table ) {
		$best  = '';
		$score = 0;
		foreach ( $table as $slug => $words ) {
			$hits = self::hits( $text, $words );
			if ( $hits > $score ) {
				$best  = $slug;
				$score = $hits;
			}
		}
		return $best;
	}

	/**
	 * Plan a page from a brief.
	 *
	 * @param array $input brief, industry?, preset?, sections?, title?, headline?, tagline?.
	 * @return array|\WP_Error
	 */
	public static function plan( $input ) {
		$brief = isset( $input['brief'] ) ? trim( wp_strip_all_tags( (string) $input['brief'] ) ) : '';
		if ( '' === $brief && empty( $input['sections'] ) ) {
			return new \WP_Error( 'tfv_brief_required', __( 'Describe the page in brief (or pass sections).', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$text     = mb_strtolower( $brief );
		$kits     = Site_Kits::kits();
		$library  = Patterns::library();
		$presets  = Design_System::presets();
		$reasons  = array();
		$industry = isset( $input['industry'] ) ? sanitize_key( $input['industry'] ) : '';
		if ( ! isset( $kits[ $industry ] ) ) {
			$industry  = self::best( $text, self::INDUSTRIES );
			$reasons[] = $industry ? 'Industry "' . $industry . '" recognised in the brief.' : 'No industry recognised; using a general service page.';
		}
		$industry = $industry ? $industry : 'agency';
		$preset   = isset( $input['preset'] ) ? sanitize_key( $input['preset'] ) : '';
		if ( ! isset( $presets[ $preset ] ) ) {
			$tone      = self::best( $text, self::TONES );
			$preset    = $tone ? $tone : $kits[ $industry ]['preset'];
			$reasons[] = $tone ? 'Design "' . $preset . '" matches the tone of the brief.' : 'Design "' . $preset . '" is the default for this industry.';
		}
		if ( ! empty( $input['sections'] ) && is_array( $input['sections'] ) ) {
			$sections  = array_values(
				array_filter(
					array_map( 'sanitize_title', $input['sections'] ),
					static function ( $slug ) use ( $library ) {
						return isset( $library[ $slug ] );
					}
				)
			);
			$reasons[] = 'Sections given explicitly.';
		} else {
			$home     = $kits[ $industry ]['pages'][0]['sections'];
			$sections = array();
			foreach ( $home as $slug ) {
				if ( isset( $library[ $slug ] ) && empty( $library[ $slug ]['page'] ) ) {
					$sections[] = $slug;
				}
			}
			if ( ! $sections ) {
				$sections = array( 'hero-cinematic', 'services-cards', 'testimonials-grid', 'cta-banner' );
			}
			$wanted = array();
			foreach ( self::WANTS as $slug => $words ) {
				if ( self::hits( $text, $words ) && ! in_array( $slug, $sections, true ) ) {
					$wanted[] = $slug;
				}
			}
			if ( $wanted ) {
				$reasons[] = 'Added because the brief asks for it: ' . implode( ', ', $wanted ) . '.';
			}
			$contact = in_array( 'contact-inquiry', $wanted, true );
			$wanted  = array_diff( $wanted, array( 'contact-inquiry' ) );
			$cta     = array();
			$body    = array();
			foreach ( $sections as $slug ) {
				if ( 0 === strpos( $slug, 'cta-' ) ) {
					$cta[] = $slug;
				} else {
					$body[] = $slug;
				}
			}
			$sections = array_merge( $body, $wanted, $cta, $contact ? array( 'contact-inquiry' ) : array() );
		}
		if ( ! $sections || 0 !== strpos( $sections[0], 'hero-' ) ) {
			array_unshift( $sections, 'hero-cinematic' );
		}
		$title = isset( $input['title'] ) && '' !== trim( (string) $input['title'] ) ? sanitize_text_field( $input['title'] ) : wp_trim_words( $brief, 6, '' );
		return array(
			'industry' => $industry,
			'preset'   => $preset,
			'sections' => array_values( array_unique( $sections ) ),
			'title'    => $title ? $title : __( 'New page', 'tfv-dynamic-studio' ),
			'headline' => isset( $input['headline'] ) ? sanitize_text_field( $input['headline'] ) : '',
			'tagline'  => isset( $input['tagline'] ) ? sanitize_text_field( $input['tagline'] ) : '',
			'reasons'  => $reasons,
		);
	}

	/**
	 * Build the page (or only return the plan with dry_run).
	 *
	 * @param array $input Plan input plus status, apply_design, brand {primary, accent, heading_font, body_font}, dry_run.
	 * @return array|\WP_Error
	 */
	public static function design( $input ) {
		$plan = self::plan( $input );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}
		if ( ! empty( $input['dry_run'] ) ) {
			return array(
				'summary' => 'Plan only (dry_run)',
				'plan'    => $plan,
			);
		}
		$design_changed = false;
		if ( ! empty( $input['apply_design'] ) && current_user_can( 'edit_theme_options' ) ) {
			$applied = Design_System::apply_preset( $plan['preset'] );
			if ( is_wp_error( $applied ) ) {
				return $applied;
			}
			$design_changed = true;
		}
		if ( ! empty( $input['brand'] ) && is_array( $input['brand'] ) && current_user_can( 'edit_theme_options' ) ) {
			$tokens = array_intersect_key( $input['brand'], array_flip( array( 'primary', 'on_primary', 'accent', 'surface', 'ink', 'heading_font', 'body_font' ) ) );
			if ( $tokens ) {
				$updated = Design_System::update_tokens( $tokens );
				if ( is_wp_error( $updated ) ) {
					return $updated;
				}
				$design_changed = true;
			}
		}
		$library = Patterns::library();
		$parts   = array();
		foreach ( $plan['sections'] as $slug ) {
			$parts[] = $library[ $slug ]['content'];
		}
		$blocks = Page_Builder::parse( implode( "\n\n", $parts ) );
		if ( $plan['headline'] || $plan['tagline'] ) {
			$changes = array();
			if ( $plan['headline'] ) {
				$changes['heading'] = $plan['headline'];
			}
			if ( $plan['tagline'] ) {
				$changes['text'] = $plan['tagline'];
			}
			$updated = Page_Builder::update( $blocks, '0', $changes );
			if ( ! is_wp_error( $updated ) ) {
				$blocks = $updated;
			}
		}
		$status  = isset( $input['status'] ) && 'publish' === $input['status'] && current_user_can( 'publish_pages' ) ? 'publish' : 'draft';
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => $status,
					'post_title'   => $plan['title'],
					'post_content' => Page_Builder::serialize( $blocks ),
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		$templates = wp_get_theme()->get_page_templates( get_post( $post_id ), 'page' );
		if ( isset( $templates['tfv-landing'] ) ) {
			update_post_meta( $post_id, '_wp_page_template', 'tfv-landing' );
		}
		$outline = Page_Builder::outline( $blocks );
		return array(
			'summary'        => 'Page designed from brief: ' . $plan['title'] . ' (' . count( $plan['sections'] ) . ' sections)',
			'post_id'        => (int) $post_id,
			'status'         => $status,
			'edit_url'       => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
			'view_url'       => 'publish' === $status ? get_permalink( $post_id ) : get_preview_post_link( $post_id ),
			'plan'           => $plan,
			'design_changed' => $design_changed,
			'outline'        => $outline,
			'next'           => 'Write the real texts into each section with update-block (paths from outline), replace images (upload-media / imageId), set mobile tweaks with set-responsive, then run audit-editability.',
		);
	}
}
