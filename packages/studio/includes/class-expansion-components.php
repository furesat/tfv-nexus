<?php
/**
 * Native catalog, seasonal and cost-preview adapters for Atelier.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Explicit reviewed contracts rather than arbitrary native attribute passthrough. */
final class Expansion_Components {

	const NOTICES = array(
		'de' => 'Unverbindliche Preisvorschau. Keine Reservierung, Verfügbarkeitsprüfung, Zahlung oder Datenübertragung.',
		'en' => 'Illustrative price preview. No reservation, availability check, payment or data transmission.',
		'tr' => 'Bağlayıcı olmayan fiyat önizlemesi. Rezervasyon, müsaitlik kontrolü, ödeme veya veri aktarımı yapılmaz.',
		'fr' => 'Estimation non contractuelle. Aucune réservation, vérification de disponibilité, transaction ou transmission de données.',
		'hr' => 'Neobvezujuća procjena cijene. Nema rezervacije, provjere dostupnosti, plaćanja ni prijenosa podataka.',
	);

	/**
	 * Native mappings and editable field contracts.
	 *
	 * @return array
	 */
	private static function catalog() {
		return array(
			'collection-explorer.v1' => array(
				'block'        => 'tfv/collection-explorer',
				'source_ids'   => array( 'tfv.blau-stein.specimen-cabinet.v1', 'tfv.kanat.bird-collection.v1' ),
				'content'      => array( 'heading', 'intro', 'searchLabel', 'searchPlaceholder', 'categoryLabel', 'allLabel', 'detailLabel', 'emptyLabel', 'resultsLabel', 'disclaimer', 'items' ),
				'presentation' => array(),
				'checks'       => array( 'item_edit', 'item_reorder', 'image_replace', 'alt_edit', 'search', 'filter', 'empty_state', 'keyboard_details', 'no_js_content', 'mobile_readability' ),
				'contract'     => 'items: 1-40 objects {name,category,description,priceLabel,credit,imageId,imageAlt}; priceLabel, credit, imageAlt may be empty only where appropriate. imageId 0 means no image; never provide imageUrl. All visible labels and disclaimer are explicit. No checkout or inventory.',
			),
			'seasonal-explorer.v1'   => array(
				'block'        => 'tfv/seasonal-explorer',
				'source_ids'   => array( 'tfv.acht2800.seasonal-experience-switch.v1' ),
				'content'      => array( 'eyebrow', 'heading', 'intro', 'winterLabel', 'summerLabel', 'winterItems', 'summerItems', 'imageId', 'imageAlt', 'imageCaption', 'disclaimer' ),
				'presentation' => array( 'defaultSeason', 'tone' ),
				'checks'       => array( 'season_labels_edit', 'story_edit', 'image_replace', 'alt_edit', 'keyboard_switch', 'touch', 'no_js_both_seasons', 'mobile_readability' ),
				'contract'     => 'winterItems and summerItems: each 1-12 objects {title,description}. Labels may describe two different collections or periods. imageId 0 requires empty imageAlt and imageCaption. defaultSeason winter|summer; tone paper|wine|night.',
			),
			'stay-estimator.v1'      => array(
				'block'        => 'tfv/stay-estimator',
				'source_ids'   => array( 'tfv.golge.stay-estimator.v1', 'tfv.acht2800.seasonal-stay-controls.v1' ),
				'content'      => array( 'heading', 'intro', 'roomOptions', 'extraOptions', 'currency', 'locale', 'maxNights', 'arrivalLabel', 'departureLabel', 'guestsLabel', 'roomLabel', 'extrasLabel', 'totalLabel', 'nightsLabel', 'calculateLabel', 'invalidLabel', 'capacityLabel', 'disclaimer' ),
				'presentation' => array(),
				'checks'       => array( 'rates_edit', 'labels_edit', 'date_validation', 'capacity', 'extras_calculation', 'currency_format', 'keyboard', 'no_js_notice', 'no_network_submission', 'disclaimer_visible', 'mobile_readability' ),
				'contract'     => 'roomOptions: 1-15 {name,price,maxGuests,note}; price 0-100000, guests 1-12. extraOptions: 0-10 {name,price}; price 0-10000 per person/night. All prices are explicit non-negative numbers, max two decimals. maxNights 1-60. Locale ll-CC, uppercase currency code, use the fixed disclosure for the locale language. No booking or payment.',
				'notices'      => self::NOTICES,
			),
		);
	}

	/**
	 * Check adapter ownership.
	 *
	 * @param mixed $id Adapter ID.
	 * @return bool
	 */
	public static function supports( $id ) {
		return is_string( $id ) && isset( self::catalog()[ $id ] );
	}

	/**
	 * Inspect actual registered native fields.
	 *
	 * @param array $entry Adapter definition.
	 * @return mixed
	 */
	private static function runtime( array $entry ) {
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $entry['block'] );
		if ( ! $type || ! $type->is_dynamic() || array_diff( array_merge( $entry['content'], $entry['presentation'] ), array_keys( (array) $type->attributes ) ) ) {
			return false;
		}
		return $type;
	}

	/**
	 * Discover native contracts, not claimed browser evidence.
	 *
	 * @return array
	 */
	public static function discover() {
		$out = array();
		foreach ( self::catalog() as $id => $entry ) {
			$type                       = self::runtime( $entry );
			$entry['id']                = $id;
			$entry['status']            = $type ? 'RUNTIME_REGISTERED_UNVERIFIED' : 'MISSING_OR_SCHEMA_DRIFT';
			$entry['attributes']        = $type ? array_intersect_key( $type->attributes, array_flip( array_merge( $entry['content'], $entry['presentation'] ) ) ) : array();
			// Do not return demo defaults as proposed project content.
			foreach ( $entry['attributes'] as &$schema ) {
				unset( $schema['default'] );
			}
			unset( $schema );
			$entry['editor_status']     = 'NOT_RUN';
			$entry['functional_status'] = 'NOT_RUN';
			$out[]                      = $entry;
		}
		return $out;
	}

	/**
	 * Return invalid contract.
	 *
	 * @param string $message Explanation.
	 * @return \WP_Error
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_expansion_component', $message, array( 'status' => 400 ) );
	}

	/**
	 * Strict bounded text, independent of unfiltered_html.
	 *
	 * @param mixed $value Text.
	 * @param int   $max Byte limit.
	 * @param bool  $optional Whether empty text is permitted.
	 * @return bool
	 */
	private static function text( $value, $max = 200, $optional = false ) {
		return is_string( $value ) && strlen( $value ) <= $max && ( $optional || '' !== trim( $value ) ) && sanitize_text_field( $value ) === $value && ! preg_match( Skill_Runs::INJECTION, $value );
	}

	/**
	 * Bounded ordered list.
	 *
	 * @param mixed $value List.
	 * @param int   $min Minimum.
	 * @param int   $max Maximum.
	 * @return bool
	 */
	private static function list_valid( $value, $min, $max ) {
		return is_array( $value ) && count( $value ) >= $min && count( $value ) <= $max && ( ! $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) );
	}

	/**
	 * Require exact declared fields.
	 *
	 * @param mixed $value Object.
	 * @param array $fields Keys.
	 * @return bool
	 */
	private static function fields( $value, array $fields ) {
		return is_array( $value ) && ! array_diff( array_keys( $value ), $fields ) && ! array_diff( $fields, array_keys( $value ) );
	}

	/**
	 * Optional site-local image and explicit ALT.
	 *
	 * @param mixed $id Attachment ID.
	 * @param mixed $alt Alternate text.
	 * @return bool
	 */
	private static function media( $id, $alt ) {
		if ( 0 === $id ) {
			return '' === $alt;
		}
		return is_int( $id ) && $id > 0 && current_user_can( 'read_post', $id ) && wp_attachment_is_image( $id ) && (bool) wp_get_attachment_image_url( $id, 'large' ) && self::text( $alt, 300 );
	}

	/**
	 * Validate local collection items.
	 *
	 * @param array $content Component content.
	 * @return bool
	 */
	private static function collection( array $content ) {
		if ( ! self::list_valid( $content['items'], 1, 40 ) ) {
			return false;
		}
		foreach ( $content['items'] as $item ) {
			if ( ! self::fields( $item, array( 'name', 'category', 'description', 'priceLabel', 'credit', 'imageId', 'imageAlt' ) ) || ! self::media( $item['imageId'], $item['imageAlt'] ) ) {
				return false;
			}
			foreach ( array( 'name', 'category', 'description', 'priceLabel', 'credit' ) as $field ) {
				if ( ! self::text( $item[ $field ], 'description' === $field ? 1600 : 200, in_array( $field, array( 'priceLabel', 'credit' ), true ) ) ) {
					return false;
				}
			}
			if ( 0 === $item['imageId'] && '' !== $item['credit'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Validate both collections of seasonal stories.
	 *
	 * @param array $content Component content.
	 * @param array $style Presentation.
	 * @return bool
	 */
	private static function seasonal( array $content, array $style ) {
		if ( ! self::media( $content['imageId'], $content['imageAlt'] ) || ( 0 === $content['imageId'] && '' !== $content['imageCaption'] ) || strtolower( remove_accents( $content['winterLabel'] ) ) === strtolower( remove_accents( $content['summerLabel'] ) ) ) {
			return false;
		}
		foreach ( array( 'winterItems', 'summerItems' ) as $key ) {
			if ( ! self::list_valid( $content[ $key ], 1, 12 ) ) {
				return false;
			}
			foreach ( $content[ $key ] as $item ) {
				if ( ! self::fields( $item, array( 'title', 'description' ) ) || ! self::text( $item['title'] ) || ! self::text( $item['description'], 1600 ) ) {
					return false;
				}
			}
		}
		return in_array( $style['defaultSeason'] ?? 'winter', array( 'winter', 'summer' ), true ) && in_array( $style['tone'] ?? 'paper', array( 'paper', 'wine', 'night' ), true );
	}

	/**
	 * Validate a non-negative rate without silently clamping or rounding.
	 *
	 * @param mixed $price Rate.
	 * @param int   $max Maximum rate.
	 * @return bool
	 */
	private static function price( $price, $max ) {
		return ( is_int( $price ) || is_float( $price ) ) && is_finite( (float) $price ) && $price >= 0 && $price <= $max && abs( $price * 100 - round( $price * 100 ) ) < 0.000001;
	}

	/**
	 * Validate explicit demo estimator values and nonbooking disclosure.
	 *
	 * @param array $content Component content.
	 * @return bool
	 */
	private static function estimator( array $content ) {
		if ( ! is_string( $content['locale'] ) || ! preg_match( '/^[a-z]{2}-[A-Z]{2}$/D', $content['locale'] ) || ! is_string( $content['currency'] ) || ! preg_match( '/^[A-Z]{3}$/D', $content['currency'] ) || ! is_int( $content['maxNights'] ) || $content['maxNights'] < 1 || $content['maxNights'] > 60 || ! self::list_valid( $content['roomOptions'], 1, 15 ) || ! self::list_valid( $content['extraOptions'], 0, 10 ) ) {
			return false;
		}
		$language = substr( $content['locale'], 0, 2 );
		if ( ! isset( self::NOTICES[ $language ] ) || self::NOTICES[ $language ] !== $content['disclaimer'] ) {
			return false;
		}
		foreach ( array( 'roomOptions', 'extraOptions' ) as $key ) {
			$names = array();
			$room  = 'roomOptions' === $key;
			foreach ( $content[ $key ] as $item ) {
				if ( ! self::fields( $item, $room ? array( 'name', 'price', 'maxGuests', 'note' ) : array( 'name', 'price' ) ) || ! self::text( $item['name'] ) || ! self::price( $item['price'], $room ? 100000 : 10000 ) || ( $room && ( ! is_int( $item['maxGuests'] ) || $item['maxGuests'] < 1 || $item['maxGuests'] > 12 || ! self::text( $item['note'], 500, true ) ) ) ) {
					return false;
				}
				$name = strtolower( remove_accents( $item['name'] ) );
				if ( isset( $names[ $name ] ) ) {
					return false;
				}
				$names[ $name ] = true;
			}
		}
		return true;
	}

	/**
	 * Compile only a named, schema-checked native adapter.
	 *
	 * @param array $spec Component spec.
	 * @return array|\WP_Error
	 */
	public static function compile( array $spec ) {
		$id = $spec['id'] ?? '';
		if ( ! self::supports( $id ) || ! Modules::active( 'atelier' ) || ! current_user_can( 'edit_pages' ) || ! self::fields( $spec, array( 'id', 'content', 'presentation' ) ) || strlen( (string) wp_json_encode( $spec ) ) > 48000 || ! is_array( $spec['presentation'] ) ) {
			return self::error( 'Invalid or unauthorized expansion component contract.' );
		}
		$entry   = self::catalog()[ $id ];
		$content = $spec['content'];
		$style   = $spec['presentation'];
		if ( ! self::fields( $content, $entry['content'] ) || array_diff( array_keys( $style ), $entry['presentation'] ) ) {
			return self::error( 'Provide explicit content fields and only reviewed presentation controls.' );
		}
		foreach ( $content as $field => $value ) {
			if ( in_array( $field, array( 'items', 'winterItems', 'summerItems', 'roomOptions', 'extraOptions', 'imageId', 'imageAlt', 'maxNights' ), true ) ) {
				continue;
			}
			if ( ! self::text( $value, 1600, in_array( $field, array( 'eyebrow', 'intro', 'imageCaption' ), true ) ) ) {
				return self::error( 'Invalid or missing editable text: ' . $field );
			}
		}
		if ( ( 'collection-explorer.v1' === $id && ! self::collection( $content ) ) || ( 'seasonal-explorer.v1' === $id && ! self::seasonal( $content, $style ) ) || ( 'stay-estimator.v1' === $id && ! self::estimator( $content ) ) ) {
			return self::error( 'Invalid item, media, presentation, rate or disclosure contract.' );
		}
		if ( ! self::runtime( $entry ) ) {
			return array(
				'markup'          => '',
				'ready_for_draft' => false,
				'blockers'        => array(
					array(
						'code'      => 'COMPONENT_UNAVAILABLE',
						'component' => $id,
					),
				),
			);
		}
		$prepared = Page_Builder::prepare_attributes( $entry['block'], array_merge( $content, $style ) );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}
		foreach ( $content as $field => $value ) {
			if ( ! array_key_exists( $field, $prepared ) || wp_json_encode( $value ) !== wp_json_encode( $prepared[ $field ] ) ) {
				return self::error( 'Native preparation changed editable content: ' . $field );
			}
		}
		return array(
			'markup'            => Markup::block( $entry['block'], $prepared ),
			'blockers'          => array(),
			'ready_for_draft'   => true,
			'component'         => $id,
			'block'             => $entry['block'],
			'content_fields'    => array_keys( $content ),
			'required_checks'   => $entry['checks'],
			'editor_status'     => 'NOT_RUN',
			'functional_status' => 'NOT_RUN',
		);
	}
}
