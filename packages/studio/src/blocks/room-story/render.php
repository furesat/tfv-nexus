<?php
/**
 * Server-rendered, independently editable room editorial.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Gutenberg block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a          = wp_parse_args(
	$attributes,
	array(
		'name'            => 'Zimmer',
		'eyebrow'         => '',
		'description'     => '',
		'imageId'         => 0,
		'imageUrl'        => '',
		'imageAlt'        => '',
		'imageIndex'      => '',
		'imageFocus'      => 'center',
		'facts'           => array(),
		'priceLabel'      => '',
		'priceValue'      => '',
		'ctaLabel'        => '',
		'estimatorAnchor' => '',
		'reverse'         => false,
		'minHeight'       => 460,
		'disclaimer'      => '',
	)
);
$tfv_focal      = array(
	'center' => 'center',
	'top'    => 'center top',
	'bottom' => 'center bottom',
	'left'   => 'left center',
	'right'  => 'right center',
);
$tfv_focus      = isset( $tfv_focal[ $tfv_a['imageFocus'] ] ) ? $tfv_focal[ $tfv_a['imageFocus'] ] : 'center';
$tfv_height     = max( 280, min( 850, (int) $tfv_a['minHeight'] ) );
$tfv_reverse    = ! empty( $tfv_a['reverse'] ) ? ' tfv-room-story--reverse' : '';
$tfv_room_name  = wp_strip_all_tags( (string) $tfv_a['name'] );
$tfv_anchor     = sanitize_html_class( (string) $tfv_a['estimatorAnchor'] );
$tfv_wrapper    = get_block_wrapper_attributes(
	array(
		'class' => 'tfv-room-story' . $tfv_reverse,
		'style' => '--tfv-room-height:' . $tfv_height . 'px;',
	)
);
$tfv_image_html = '';
if ( ! empty( $tfv_a['imageId'] ) && wp_attachment_is_image( (int) $tfv_a['imageId'] ) ) {
	$tfv_image_html = wp_get_attachment_image(
		(int) $tfv_a['imageId'],
		'large',
		false,
		array(
			'alt'     => sanitize_text_field( (string) $tfv_a['imageAlt'] ),
			'loading' => 'lazy',
			'style'   => 'object-position:' . $tfv_focus . ';',
		)
	);
} elseif ( ! empty( $tfv_a['imageUrl'] ) ) {
	$tfv_image_html = '<img src="' . esc_url( $tfv_a['imageUrl'] ) . '" alt="' . esc_attr( $tfv_a['imageAlt'] ) . '" loading="lazy" style="object-position:' . esc_attr( $tfv_focus ) . ';" />';
}

echo '<article ' . $tfv_wrapper . ' data-tfv-room-story data-tfv-room-name="' . esc_attr( $tfv_room_name ) . '" data-tfv-estimator-anchor="' . esc_attr( $tfv_anchor ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress wrapper and escaped data.
echo '<div class="tfv-room-story__media">';
if ( $tfv_image_html ) {
	echo $tfv_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Media API or escaped image markup.
}
if ( $tfv_a['imageIndex'] ) {
	echo '<span class="tfv-room-story__index">' . esc_html( $tfv_a['imageIndex'] ) . '</span>';
}
echo '</div><div class="tfv-room-story__copy"><div>';
echo '<span class="tfv-room-story__eyebrow">' . esc_html( $tfv_a['eyebrow'] ) . '</span>';
echo '<h3>' . esc_html( $tfv_room_name ) . '</h3>';
echo '<p class="tfv-room-story__description">' . wp_kses_post( $tfv_a['description'] ) . '</p>';
echo '</div><dl>';
foreach ( array_slice( (array) $tfv_a['facts'], 0, 10 ) as $tfv_fact ) {
	if ( ! is_array( $tfv_fact ) ) {
		continue;
	}
	$tfv_key   = isset( $tfv_fact['label'] ) ? $tfv_fact['label'] : '';
	$tfv_value = isset( $tfv_fact['value'] ) ? $tfv_fact['value'] : '';
	echo '<div><dt>' . esc_html( $tfv_key ) . '</dt><dd>' . esc_html( $tfv_value ) . '</dd></div>';
}
echo '</dl><div class="tfv-room-story__bottom">';
echo '<div class="tfv-room-story__price"><small>' . esc_html( $tfv_a['priceLabel'] ) . '</small><strong>' . esc_html( $tfv_a['priceValue'] ) . '</strong></div>';
if ( $tfv_anchor && $tfv_a['ctaLabel'] ) {
	echo '<a class="tfv-room-story__cta" href="#' . esc_attr( $tfv_anchor ) . '" data-tfv-room-select>' . esc_html( $tfv_a['ctaLabel'] ) . '</a>';
}
echo '</div>';
if ( $tfv_a['disclaimer'] ) {
	echo '<small class="tfv-room-story__notice">' . esc_html( $tfv_a['disclaimer'] ) . '</small>';
}
echo '</div></article>';
