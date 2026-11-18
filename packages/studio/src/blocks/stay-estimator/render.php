<?php
/**
 * Client-side illustrative price calculation, never a reservation system.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Registered native Gutenberg block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a      = wp_parse_args(
	$attributes,
	array(
		'heading'        => 'Unverbindliche Kostenvorschau',
		'intro'          => '',
		'roomOptions'    => array(),
		'extraOptions'   => array(),
		'currency'       => 'EUR',
		'locale'         => 'de-AT',
		'maxNights'      => 30,
		'arrivalLabel'   => 'Anreise',
		'departureLabel' => 'Abreise',
		'guestsLabel'    => 'Gäste',
		'roomLabel'      => 'Zimmer wählen',
		'extrasLabel'    => 'Zusatzleistungen pro Person/Nacht',
		'totalLabel'     => 'Beispielgesamtpreis',
		'nightsLabel'    => 'Nächte',
		'calculateLabel' => 'Preisvorschau berechnen',
		'invalidLabel'   => 'Bitte gültige Reisedaten wählen.',
		'capacityLabel'  => 'Für diese Gästezahl ist keine Zimmerkategorie geeignet.',
		'disclaimer'     => 'Nur eine Demo. Keine Reservierung, keine Verfügbarkeitsprüfung und keine Datenübertragung.',
	)
);
$tfv_rooms  = array();
$tfv_extras = array();
foreach ( array_slice( (array) $tfv_a['roomOptions'], 0, 15 ) as $tfv_room ) {
	if ( ! is_array( $tfv_room ) ) {
		continue;
	}
	$tfv_rooms[] = array(
		'name'           => sanitize_text_field( isset( $tfv_room['name'] ) ? (string) $tfv_room['name'] : '' ),
		'note'           => sanitize_text_field( isset( $tfv_room['note'] ) ? (string) $tfv_room['note'] : '' ),
		'price'          => max( 0, min( 100000, (float) ( isset( $tfv_room['price'] ) ? $tfv_room['price'] : 0 ) ) ),
		'maxGuests'      => max( 1, min( 12, (int) ( isset( $tfv_room['maxGuests'] ) ? $tfv_room['maxGuests'] : 1 ) ) ),
	);
}
foreach ( array_slice( (array) $tfv_a['extraOptions'], 0, 10 ) as $tfv_extra ) {
	if ( ! is_array( $tfv_extra ) ) {
		continue;
	}
	$tfv_extras[] = array(
		'name'           => sanitize_text_field( isset( $tfv_extra['name'] ) ? (string) $tfv_extra['name'] : '' ),
		'price'          => max( 0, min( 10000, (float) ( isset( $tfv_extra['price'] ) ? $tfv_extra['price'] : 0 ) ) ),
	);
}
$tfv_currency = strtoupper( (string) $tfv_a['currency'] );
if ( ! preg_match( '/^[A-Z]{3}$/', $tfv_currency ) ) {
	$tfv_currency = 'EUR';
}
$tfv_locale = (string) $tfv_a['locale'];
if ( ! preg_match( '/^[a-z]{2}-[A-Z]{2}$/', $tfv_locale ) ) {
	$tfv_locale = 'de-AT';
}
$tfv_labels = array();
foreach ( array( 'arrivalLabel', 'departureLabel', 'guestsLabel', 'roomLabel', 'extrasLabel', 'totalLabel', 'nightsLabel', 'calculateLabel', 'invalidLabel', 'capacityLabel' ) as $tfv_label_key ) {
	$tfv_labels[ $tfv_label_key ] = sanitize_text_field( (string) $tfv_a[ $tfv_label_key ] );
}
$tfv_config     = array_merge(
	array(
		'rooms'          => $tfv_rooms,
		'extras'         => $tfv_extras,
		'currency'       => $tfv_currency,
		'locale'         => $tfv_locale,
		'maxNights'      => max( 1, min( 60, (int) $tfv_a['maxNights'] ) ),
	),
	$tfv_labels
);
$tfv_uid        = wp_unique_id( 'tfv-estimator-' );
$tfv_wrapper    = get_block_wrapper_attributes( array( 'class' => 'tfv-stay-estimator' ) );
$tfv_max_guests = 1;
foreach ( $tfv_rooms as $tfv_room ) {
	$tfv_max_guests = max( $tfv_max_guests, $tfv_room['maxGuests'] );
}

echo '<section ' . $tfv_wrapper . ' data-tfv-stay-estimator data-tfv-config="' . esc_attr( wp_json_encode( $tfv_config ) ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress wrapper attributes, JSON escaped.
echo '<div class="tfv-stay-estimator__intro"><h2>' . esc_html( $tfv_a['heading'] ) . '</h2><p>' . esc_html( $tfv_a['intro'] ) . '</p></div>';
echo '<div class="tfv-stay-estimator__layout">';
echo '<form class="tfv-stay-estimator__form" novalidate>';
echo '<div class="tfv-stay-estimator__date-grid">';
echo '<label for="' . esc_attr( $tfv_uid . 'arrival' ) . '">' . esc_html( $tfv_labels['arrivalLabel'] ) . '<input type="date" id="' . esc_attr( $tfv_uid . 'arrival' ) . '" data-tfv-arrival required /></label>';
echo '<label for="' . esc_attr( $tfv_uid . 'departure' ) . '">' . esc_html( $tfv_labels['departureLabel'] ) . '<input type="date" id="' . esc_attr( $tfv_uid . 'departure' ) . '" data-tfv-departure required /></label>';
echo '<label for="' . esc_attr( $tfv_uid . 'guests' ) . '">' . esc_html( $tfv_labels['guestsLabel'] ) . '<select id="' . esc_attr( $tfv_uid . 'guests' ) . '" data-tfv-guests>';
for ( $tfv_guest = 1; $tfv_guest <= $tfv_max_guests; $tfv_guest++ ) {
	echo '<option value="' . esc_attr( $tfv_guest ) . '">' . esc_html( $tfv_guest ) . '</option>';
}
echo '</select></label></div>';
echo '<fieldset><legend>' . esc_html( $tfv_labels['roomLabel'] ) . '</legend>';
foreach ( $tfv_rooms as $tfv_i => $tfv_room ) {
	echo '<label class="tfv-stay-estimator__choice"><input type="radio" name="' . esc_attr( $tfv_uid . 'room' ) . '" data-tfv-room value="' . esc_attr( $tfv_i ) . '"' . checked( 0, $tfv_i, false ) . ' /><span>';
	echo esc_html( $tfv_room['name'] ) . ' · ' . esc_html( $tfv_room['price'] . ' ' . $tfv_currency );
	echo '<small>' . esc_html( $tfv_room['note'] ) . '</small></span></label>';
}
echo '</fieldset>';
if ( $tfv_extras ) {
	echo '<fieldset><legend>' . esc_html( $tfv_labels['extrasLabel'] ) . '</legend>';
	foreach ( $tfv_extras as $tfv_i => $tfv_extra ) {
		echo '<label class="tfv-stay-estimator__choice"><input type="checkbox" data-tfv-extra value="' . esc_attr( $tfv_i ) . '" />' . esc_html( $tfv_extra['name'] . ' · ' . $tfv_extra['price'] . ' ' . $tfv_currency ) . '</label>';
	}
	echo '</fieldset>';
}
echo '<button type="button" class="tfv-stay-estimator__calculate" data-tfv-calculate>' . esc_html( $tfv_labels['calculateLabel'] ) . '</button>';
echo '</form>';
echo '<div class="tfv-stay-estimator__summary" role="region" aria-label="' . esc_attr( $tfv_labels['totalLabel'] ) . '">';
echo '<strong>' . esc_html( $tfv_labels['totalLabel'] ) . '</strong><output class="tfv-stay-estimator__total" data-tfv-total aria-live="polite">—</output>';
echo '<p data-tfv-detail></p><p class="tfv-stay-estimator__message" data-tfv-message role="status" aria-live="polite"></p>';
echo '</div></div>';
echo '<p class="tfv-stay-estimator__notice">' . esc_html( $tfv_a['disclaimer'] ) . '</p>';
echo '<noscript><p>' . esc_html__( 'This demonstration calculation requires JavaScript. No booking or payment takes place.', 'tfv-dynamic-studio' ) . '</p></noscript>';
echo '</section>';
