<?php
/**
 * Native Gutenberg editorial poster with photograph, index stamp and fact strip.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Registered block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a          = wp_parse_args(
	$attributes,
	array(
		'kickerLeft'    => '',
		'kickerRight'   => '',
		'eyebrow'       => '',
		'lineOne'       => '',
		'lineTwo'       => '',
		'accentLine'    => '',
		'description'   => '',
		'ctaText'       => '',
		'ctaHref'       => '',
		'facts'         => array(),
		'footnote'      => '',
		'imageId'       => 0,
		'imageUrl'      => '',
		'imageAlt'      => '',
		'imageFocus'    => 'center',
		'stampTop'      => '',
		'stampNumber'   => '',
		'stampBottom'   => '',
		'photoKicker'   => '',
		'photoCaption'  => '',
		'photoRegion'   => '',
		'minHeight'     => 740,
		'ratio'         => '47-53',
		'photoSide'     => 'right',
		'mobileOrder'   => 'story-first',
		'tone'          => 'almanac',
		'typography'    => 'heritage',
		'disclaimer'    => '',
	)
);
$tfv_focuses    = array(
	'center' => 'center',
	'top'    => 'center top',
	'bottom' => 'center bottom',
	'left'   => 'left center',
	'right'  => 'right center',
);
$tfv_focus      = isset( $tfv_focuses[ $tfv_a['imageFocus'] ] ) ? $tfv_focuses[ $tfv_a['imageFocus'] ] : 'center';
$tfv_ratio      = in_array( $tfv_a['ratio'], array( '47-53', '50-50', '42-58', '55-45' ), true ) ? $tfv_a['ratio'] : '47-53';
$tfv_side       = 'left' === $tfv_a['photoSide'] ? ' tfv-editorial-poster-stage--photo-left' : '';
$tfv_mobile     = 'photo-first' === $tfv_a['mobileOrder'] ? ' tfv-editorial-poster-stage--photo-first' : '';
$tfv_tone       = in_array( $tfv_a['tone'], array( 'almanac', 'neutral', 'night' ), true ) ? $tfv_a['tone'] : 'almanac';
$tfv_type       = in_array( $tfv_a['typography'], array( 'heritage', 'modern', 'technical' ), true ) ? $tfv_a['typography'] : 'heritage';
$tfv_height     = max( 440, min( 1000, (int) $tfv_a['minHeight'] ) );
$tfv_class      = 'tfv-editorial-poster-stage tfv-editorial-poster-stage--ratio-' . $tfv_ratio . ' tfv-editorial-poster-stage--' . $tfv_tone . ' tfv-editorial-poster-stage--type-' . $tfv_type . $tfv_side . $tfv_mobile;
$tfv_wrapper    = get_block_wrapper_attributes(
	array(
		'class' => $tfv_class,
		'style' => '--tfv-poster-min-height:' . $tfv_height . 'px;',
	)
);
$tfv_image_html = '';
if ( ! empty( $tfv_a['imageId'] ) && wp_attachment_is_image( (int) $tfv_a['imageId'] ) ) {
	$tfv_image_html = wp_get_attachment_image(
		(int) $tfv_a['imageId'],
		'full',
		false,
		array(
			'alt'            => sanitize_text_field( (string) $tfv_a['imageAlt'] ),
			'loading'        => 'eager',
			'fetchpriority'  => 'high',
			'style'          => 'object-position:' . $tfv_focus . ';',
		)
	);
} elseif ( ! empty( $tfv_a['imageUrl'] ) ) {
	$tfv_image_html = '<img src="' . esc_url( $tfv_a['imageUrl'] ) . '" alt="' . esc_attr( $tfv_a['imageAlt'] ) . '" loading="eager" style="object-position:' . esc_attr( $tfv_focus ) . ';" />';
}

echo '<section ' . $tfv_wrapper . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted WP block wrapper attributes.
echo '<div class="tfv-editorial-poster-stage__story">';
echo '<header class="tfv-editorial-poster-stage__top"><span>' . esc_html( $tfv_a['kickerLeft'] ) . '</span><span>' . esc_html( $tfv_a['kickerRight'] ) . '</span></header>';
echo '<div class="tfv-editorial-poster-stage__center">';
if ( $tfv_a['eyebrow'] ) {
	echo '<span class="tfv-editorial-poster-stage__eyebrow">' . esc_html( $tfv_a['eyebrow'] ) . '</span>';
}
echo '<h1 class="tfv-editorial-poster-stage__heading">';
foreach ( array( 'lineOne', 'lineTwo', 'accentLine' ) as $tfv_key ) {
	$tfv_tag = 'accentLine' === $tfv_key ? 'em' : 'span';
	echo '<' . $tfv_tag . '>' . esc_html( $tfv_a[ $tfv_key ] ) . '</' . $tfv_tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag set is internal, text escaped.
}
echo '</h1>';
if ( $tfv_a['description'] ) {
	echo '<p class="tfv-editorial-poster-stage__description">' . wp_kses_post( $tfv_a['description'] ) . '</p>';
}
if ( $tfv_a['ctaText'] && $tfv_a['ctaHref'] ) {
	echo '<a class="tfv-editorial-poster-stage__cta" href="' . esc_url( $tfv_a['ctaHref'] ) . '">' . esc_html( $tfv_a['ctaText'] ) . '</a>';
}
echo '</div><footer class="tfv-editorial-poster-stage__foot"><div class="tfv-editorial-poster-stage__facts">';
foreach ( array_slice( (array) $tfv_a['facts'], 0, 6 ) as $tfv_fact ) {
	if ( ! is_array( $tfv_fact ) ) {
		continue;
	}
	$tfv_number = isset( $tfv_fact['number'] ) ? $tfv_fact['number'] : '';
	$tfv_label  = isset( $tfv_fact['label'] ) ? $tfv_fact['label'] : '';
	echo '<div><strong>' . esc_html( $tfv_number ) . '</strong><small>' . esc_html( $tfv_label ) . '</small></div>';
}
echo '</div><span>' . esc_html( $tfv_a['footnote'] ) . '</span></footer></div>';
echo '<div class="tfv-editorial-poster-stage__art">';
if ( $tfv_image_html ) {
	echo $tfv_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress media API or fully escaped img markup.
}
echo '<div class="tfv-editorial-poster-stage__stamp"><span>' . esc_html( $tfv_a['stampTop'] ) . '</span><strong>' . esc_html( $tfv_a['stampNumber'] ) . '</strong><span>' . esc_html( $tfv_a['stampBottom'] ) . '</span></div>';
echo '<div class="tfv-editorial-poster-stage__caption"><div><small>' . esc_html( $tfv_a['photoKicker'] ) . '</small><strong>' . esc_html( $tfv_a['photoCaption'] ) . '</strong></div><span>' . esc_html( $tfv_a['photoRegion'] ) . '</span></div></div>';
if ( $tfv_a['disclaimer'] ) {
	echo '<small class="tfv-editorial-poster-stage__disclaimer">' . esc_html( $tfv_a['disclaimer'] ) . '</small>';
}
echo '</section>';
