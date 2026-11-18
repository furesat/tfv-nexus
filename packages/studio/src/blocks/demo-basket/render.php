<?php
/**
 * Local-only example basket for illustrative food and product menus.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Registered native Gutenberg block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a          = wp_parse_args(
	$attributes,
	array(
		'heading'      => 'Ausgewählte Stücke',
		'intro'        => '',
		'cartLabel'    => 'Merkliste öffnen',
		'addLabel'     => 'Hinzufügen',
		'removeLabel'  => 'Entfernen',
		'emptyLabel'   => 'Noch keine Auswahl.',
		'totalLabel'   => 'Beispielsumme',
		'closeLabel'   => 'Schließen',
		'disclaimer'   => 'Reine Design-Demo. Keine Bestellung, Bezahlung oder Datenübertragung.',
		'currency'     => 'EUR',
		'locale'       => 'de-AT',
		'items'        => array(),
	)
);
$tfv_items      = array();
$tfv_currency   = strtoupper( (string) $tfv_a['currency'] );
$tfv_locale     = (string) $tfv_a['locale'];
$tfv_labels     = array();

if ( ! preg_match( '/^[A-Z]{3}$/', $tfv_currency ) ) {
	$tfv_currency = 'EUR';
}
if ( ! preg_match( '/^[a-z]{2}-[A-Z]{2}$/', $tfv_locale ) ) {
	$tfv_locale = 'de-AT';
}

foreach ( array_slice( (array) $tfv_a['items'], 0, 40 ) as $tfv_item ) {
	if ( ! is_array( $tfv_item ) ) {
		continue;
	}
	$tfv_items[] = array(
		'name'        => sanitize_text_field( (string) ( isset( $tfv_item['name'] ) ? $tfv_item['name'] : '' ) ),
		'category'    => sanitize_text_field( (string) ( isset( $tfv_item['category'] ) ? $tfv_item['category'] : '' ) ),
		'description' => sanitize_textarea_field( (string) ( isset( $tfv_item['description'] ) ? $tfv_item['description'] : '' ) ),
		'price'       => max( 0, min( 100000, (float) ( isset( $tfv_item['price'] ) ? $tfv_item['price'] : 0 ) ) ),
		'imageId'     => absint( isset( $tfv_item['imageId'] ) ? $tfv_item['imageId'] : 0 ),
		'imageUrl'    => esc_url_raw( (string) ( isset( $tfv_item['imageUrl'] ) ? $tfv_item['imageUrl'] : '' ) ),
		'imageAlt'    => sanitize_text_field( (string) ( isset( $tfv_item['imageAlt'] ) ? $tfv_item['imageAlt'] : '' ) ),
	);
}
foreach ( array( 'cartLabel', 'addLabel', 'removeLabel', 'emptyLabel', 'totalLabel', 'closeLabel' ) as $tfv_key ) {
	$tfv_labels[ $tfv_key ] = sanitize_text_field( (string) $tfv_a[ $tfv_key ] );
}
$tfv_config     = array_merge(
	array(
		'items'    => $tfv_items,
		'currency' => $tfv_currency,
		'locale'   => $tfv_locale,
	),
	$tfv_labels
);
$tfv_uid        = wp_unique_id( 'tfv-demo-basket-' );
$tfv_wrapper    = get_block_wrapper_attributes( array( 'class' => 'tfv-demo-basket' ) );

echo '<section ' . $tfv_wrapper . ' data-tfv-demo-basket data-tfv-config="' . esc_attr( wp_json_encode( $tfv_config ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP wrapper and escaped JSON.
echo '<header class="tfv-demo-basket__header"><h2>' . esc_html( $tfv_a['heading'] ) . '</h2><p>' . esc_html( $tfv_a['intro'] ) . '</p></header>';
echo '<div class="tfv-demo-basket__toolbar"><button type="button" data-tfv-open aria-haspopup="dialog" aria-controls="' . esc_attr( $tfv_uid . 'dialog' ) . '">';
echo esc_html( $tfv_labels['cartLabel'] ) . ' (<span data-tfv-count>0</span>)</button></div>';
echo '<div class="tfv-demo-basket__grid">';
foreach ( $tfv_items as $tfv_i => $tfv_item ) {
	echo '<article class="tfv-demo-basket__item">';
	$tfv_image_html = '';
	if ( $tfv_item['imageId'] && wp_attachment_is_image( $tfv_item['imageId'] ) ) {
		$tfv_image_html = wp_get_attachment_image(
			$tfv_item['imageId'],
			'medium_large',
			false,
			array(
				'alt'     => $tfv_item['imageAlt'],
				'loading' => 'lazy',
			)
		);
	} elseif ( $tfv_item['imageUrl'] ) {
		$tfv_image_html = '<img src="' . esc_url( $tfv_item['imageUrl'] ) . '" alt="' . esc_attr( $tfv_item['imageAlt'] ) . '" loading="lazy" />';
	}
	if ( $tfv_image_html ) {
		echo '<div class="tfv-demo-basket__image">' . $tfv_image_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped image or WP media renderer.
	}
	echo '<p class="tfv-demo-basket__category">' . esc_html( $tfv_item['category'] ) . '</p>';
	echo '<h3>' . esc_html( $tfv_item['name'] ) . '</h3><p>' . esc_html( $tfv_item['description'] ) . '</p>';
	echo '<p><strong>' . esc_html( $tfv_item['price'] . ' ' . $tfv_currency ) . '</strong></p>';
	echo '<button type="button" data-tfv-add="' . esc_attr( $tfv_i ) . '" aria-label="' . esc_attr( $tfv_labels['addLabel'] . ' ' . $tfv_item['name'] ) . '">' . esc_html( $tfv_labels['addLabel'] ) . '</button>';
	echo '</article>';
}
echo '</div>';
echo '<dialog class="tfv-demo-basket__dialog" data-tfv-dialog id="' . esc_attr( $tfv_uid . 'dialog' ) . '" aria-labelledby="' . esc_attr( $tfv_uid . 'title' ) . '">';
echo '<div class="tfv-demo-basket__dialog-head"><h3 id="' . esc_attr( $tfv_uid . 'title' ) . '">' . esc_html( $tfv_labels['cartLabel'] ) . '</h3>';
echo '<button type="button" data-tfv-close>' . esc_html( $tfv_labels['closeLabel'] ) . '</button></div>';
echo '<div data-tfv-lines></div><p>' . esc_html( $tfv_labels['totalLabel'] ) . '</p><output class="tfv-demo-basket__total" data-tfv-total aria-live="polite">0</output>';
echo '<p>' . esc_html( $tfv_a['disclaimer'] ) . '</p></dialog>';
echo '<p class="tfv-demo-basket__notice">' . esc_html( $tfv_a['disclaimer'] ) . '</p>';
echo '<noscript><p>' . esc_html__( 'This illustrative selection requires JavaScript. No purchase or data transfer takes place.', 'tfv-dynamic-studio' ) . '</p></noscript>';
echo '</section>';
