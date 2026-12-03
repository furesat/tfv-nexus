<?php
/**
 * Delivery report: the last step of the site factory. One read-only summary
 * an agent hands to the owner when a site is finished: every published page
 * with its editability, the site-wide verdict and a short guide for the
 * customer in the site language.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the delivery report.
 */
final class Delivery {

	/**
	 * Severity weights, as in Editability::audit().
	 */
	const WEIGHTS = array(
		'high'   => 10,
		'medium' => 4,
		'low'    => 1,
	);

	/**
	 * The report.
	 *
	 * @param array $input limit? (pages, default 100).
	 * @return array
	 */
	public static function report( $input = array() ) {
		$limit = isset( $input['limit'] ) ? max( 1, min( 300, (int) $input['limit'] ) ) : 100;
		$posts = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => $limit,
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);
		$front = (int) get_option( 'page_on_front' );
		$pages = array();
		$todo  = array();

		$site_language = get_option( 'WPLANG', '' );
		$site_language = is_string( $site_language ) && $site_language ? $site_language : get_locale();
		foreach ( $posts as $post ) {
			$findings = Editability::content_findings( $post->post_content );
			$score    = 100;
			foreach ( $findings as $finding ) {
				$score -= isset( self::WEIGHTS[ $finding['severity'] ] ) ? self::WEIGHTS[ $finding['severity'] ] : 0;
			}
			$score   = max( 0, $score );
			$pages[] = array(
				'id'       => (int) $post->ID,
				'title'    => get_the_title( $post ),
				'url'      => get_permalink( $post ),
				'edit_url' => get_edit_post_link( $post->ID, 'raw' ),
				'front'    => $front === (int) $post->ID,
				'score'    => $score,
				'findings' => array_map(
					static function ( $finding ) {
						return $finding['severity'] . ': ' . $finding['issue'];
					},
					$findings
				),
			);
			if ( $score < 100 ) {
				$todo[] = get_the_title( $post ) . ' (' . $score . ')';
			}
		}
		$site   = Editability::audit( array( 'limit' => $limit ) );
		$ready  = ! is_wp_error( $site ) && 100 === $site['score'] && ! $todo && $pages;
		$policy = Design_Priority::policy();
		return array(
			'site'            => array(
				'name'     => get_bloginfo( 'name' ),
				'url'      => home_url( '/' ),
				'language' => $site_language,
				'design'   => self::design_name(),
			),
			'design_priority' => $policy,
			'ready'           => $policy['full_audit_100_needed'] ? $ready : false,
			'verdict'         => ! $policy['full_audit_100_needed'] ? 'Design-first: full audit remains diagnostic. Review content ownership, actual customer-role save/reopen evidence in the skill run and browser tests separately; this static report cannot certify delivery.' : ( $ready ? 'Ready for delivery: every page scores 100 and the customer can edit everything in the editor.' : ( $pages ? 'Not ready yet: fix the findings below, then run this report again.' : 'No published pages yet.' ) ),
			'site_score'      => is_wp_error( $site ) ? null : $site['score'],
			'site_findings'   => is_wp_error( $site ) ? array() : array_slice( wp_list_pluck( $site['findings'], 'issue' ), 0, 20 ),
			'pages'           => $pages,
			'pages_to_fix'    => $todo,
			'customer_guide'  => self::guide( $site_language ),
			'still_to_check'  => array(
				'Look at every page on desktop and mobile (screenshots) before delivery; this report cannot see the design.',
				'Images: real photos from the media library with alt text in the page language.',
			),
		);
	}

	/**
	 * Name of the active design preset, if any.
	 *
	 * @return string
	 */
	private static function design_name() {
		$state = Design_System::state();
		return isset( $state['preset'] ) ? (string) $state['preset'] : '';
	}

	/**
	 * Short customer guide in the site language (German, Turkish or English).
	 *
	 * @param string $locale Site locale.
	 * @return array Title and steps.
	 */
	public static function guide( $locale ) {
		$lang   = strtolower( substr( (string) $locale, 0, 2 ) );
		$guides = array(
			'de' => array(
				'title' => 'So ändern Sie Ihre Website',
				'steps' => array(
					'Melden Sie sich an und öffnen Sie Seiten → die gewünschte Seite → Bearbeiten.',
					'Texte: in den Text klicken und schreiben. Bilder: Bild anklicken → Ersetzen → aus der Mediathek wählen; Alternativtext in der Seitenleiste ausfüllen.',
					'Abschnitte finden Sie mit ihrem Namen in der Listenansicht (Symbol oben links).',
					'Neuer Abschnitt: „+“ → Vorlagen → TFV-Kategorien oder „Meine Vorlagen“.',
					'Farben, Schriften und Abstände der ganzen Website: TFV Studio → Design.',
					'Bewegungen eines Blocks: Block auswählen → Seitenleiste → Animation.',
					'Ist ein Abschnitt gesperrt, wählen Sie ihn aus und klicken in der Seitenleiste auf „Muster bearbeiten“.',
					'Jede Änderung wird als Revision gespeichert und lässt sich über „Revisionen“ zurücksetzen.',
				),
			),
			'tr' => array(
				'title' => 'Sitenizi nasıl değiştirirsiniz',
				'steps' => array(
					'Giriş yapın ve Sayfalar → istediğiniz sayfa → Düzenle’yi açın.',
					'Metin: metne tıklayıp yazın. Görsel: görsele tıklayın → Değiştir → Ortam kütüphanesinden seçin; alternatif metni kenar çubuğunda doldurun.',
					'Bölümleri Liste görünümünde (sol üstteki simge) adlarıyla bulursunuz.',
					'Yeni bölüm: “+” → Desenler → TFV kategorileri veya “Desenlerim”.',
					'Tüm sitenin renkleri, yazı tipleri ve boşlukları: TFV Studio → Design.',
					'Bir bloğun hareketleri: bloğu seçin → kenar çubuğu → Animation.',
					'Bir bölüm kilitliyse seçin ve kenar çubuğunda “Deseni düzenle”ye tıklayın.',
					'Her değişiklik revizyon olarak kaydedilir ve “Revizyonlar”dan geri alınabilir.',
				),
			),
			'en' => array(
				'title' => 'How to change your website',
				'steps' => array(
					'Log in and open Pages → the page you want → Edit.',
					'Text: click into it and type. Images: click the image → Replace → choose from the Media Library; fill in the alternative text in the sidebar.',
					'Find sections by their name in the List View (icon at the top left).',
					'New section: “+” → Patterns → the TFV categories or “My patterns”.',
					'Colours, fonts and spacing of the whole site: TFV Studio → Design.',
					'Motion of a block: select the block → sidebar → Animation.',
					'If a section is locked, select it and click “Edit pattern” in the sidebar.',
					'Every change is saved as a revision and can be undone under “Revisions”.',
				),
			),
		);
		return isset( $guides[ $lang ] ) ? $guides[ $lang ] : $guides['en'];
	}
}
