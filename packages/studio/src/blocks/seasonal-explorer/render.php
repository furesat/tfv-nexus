<?php
/**
 * Native year-season stories with accessible tabs and no-JS full-content fallback.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Registered block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a          = wp_parse_args(
	$attributes,
	array(
		'eyebrow'       => '',
		'heading'       => '',
		'intro'         => '',
		'winterLabel'   => 'Winter',
		'summerLabel'   => 'Sommer',
		'defaultSeason' => 'winter',
		'tone'          => 'paper',
		'winterItems'   => array(),
		'summerItems'   => array(),
		'imageId'       => 0,
		'imageUrl'      => '',
		'imageAlt'      => '',
		'imageCaption'  => '',
		'disclaimer'    => '',
	)
);
$tfv_season     = 'summer' === $tfv_a['defaultSeason'] ? 'summer' : 'winter';
$tfv_tone       = in_array( $tfv_a['tone'], array( 'paper', 'wine', 'night' ), true ) ? $tfv_a['tone'] : 'paper';
$tfv_uid        = wp_unique_id( 'tfv-season-' );
$tfv_wrapper    = get_block_wrapper_attributes( array( 'class' => 'tfv-seasonal-explorer tfv-seasonal-explorer--' . $tfv_tone ) );
$tfv_image_html = '';

if ( ! empty( $tfv_a['imageId'] ) && wp_attachment_is_image( (int) $tfv_a['imageId'] ) ) {
	$tfv_image_html = wp_get_attachment_image(
		(int) $tfv_a['imageId'],
		'full',
		false,
		array(
			'alt'     => sanitize_text_field( (string) $tfv_a['imageAlt'] ),
			'loading' => 'lazy',
		)
	);
} elseif ( ! empty( $tfv_a['imageUrl'] ) ) {
	$tfv_image_html = '<img src="' . esc_url( $tfv_a['imageUrl'] ) . '" alt="' . esc_attr( $tfv_a['imageAlt'] ) . '" loading="lazy" />';
}

echo '<section ' . $tfv_wrapper . ' data-tfv-seasonal-explorer data-tfv-default-season="' . esc_attr( $tfv_season ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress block wrapper and escaped state.
echo '<header class="tfv-seasonal-explorer__intro">';
echo '<small>' . esc_html( $tfv_a['eyebrow'] ) . '</small><h2>' . esc_html( $tfv_a['heading'] ) . '</h2><p>' . esc_html( $tfv_a['intro'] ) . '</p></header>';
echo '<div class="tfv-seasonal-explorer__switch" role="group" aria-label="' . esc_attr__( 'Select a season', 'tfv-dynamic-studio' ) . '">';
$tfv_season_labels = array(
	'winter' => 'winterLabel',
	'summer' => 'summerLabel',
);
foreach ( $tfv_season_labels as $tfv_key => $tfv_label ) {
	echo '<button type="button" data-tfv-season-btn="' . esc_attr( $tfv_key ) . '" aria-pressed="' . ( $tfv_key === $tfv_season ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $tfv_uid . $tfv_key ) . '">' . esc_html( $tfv_a[ $tfv_label ] ) . '</button>';
}
echo '</div>';
$tfv_season_items = array(
	'winter' => 'winterItems',
	'summer' => 'summerItems',
);
foreach ( $tfv_season_items as $tfv_key => $tfv_items_key ) {
	$tfv_label_key = 'winter' === $tfv_key ? 'winterLabel' : 'summerLabel';
	echo '<div class="tfv-seasonal-explorer__section" id="' . esc_attr( $tfv_uid . $tfv_key ) . '" data-tfv-season-panel="' . esc_attr( $tfv_key ) . '">';
	echo '<h3>' . esc_html( $tfv_a[ $tfv_label_key ] ) . '</h3><div class="tfv-seasonal-explorer__grid">';
	$tfv_items = array_slice( (array) $tfv_a[ $tfv_items_key ], 0, 12 );
	foreach ( $tfv_items as $tfv_i => $tfv_item ) {
		if ( ! is_array( $tfv_item ) ) {
			continue;
		}
		$tfv_title = isset( $tfv_item['title'] ) ? $tfv_item['title'] : '';
		$tfv_desc  = isset( $tfv_item['description'] ) ? $tfv_item['description'] : '';
		echo '<article><small>' . esc_html( sprintf( '%02d', $tfv_i + 1 ) ) . ' /</small>';
		echo '<h4>' . esc_html( $tfv_title ) . '</h4><p>' . esc_html( $tfv_desc ) . '</p></article>';
	}
	echo '</div></div>';
}
if ( $tfv_image_html ) {
	echo '<figure class="tfv-seasonal-explorer__photo">' . $tfv_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP Media API or safe image markup.
	echo '<figcaption>' . esc_html( $tfv_a['imageCaption'] ) . '</figcaption></figure>';
}
if ( $tfv_a['disclaimer'] ) {
	echo '<p class="tfv-seasonal-explorer__note">' . esc_html( $tfv_a['disclaimer'] ) . '</p>';
}
echo '</section>';
