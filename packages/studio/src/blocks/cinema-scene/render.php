<?php
/**
 * Cinema Scene: fully editable photo storytelling with CSS-only progressive motion.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- All user content is escaped on output; media HTML comes from WordPress.

$tfv_min     = isset( $attributes['minHeight'] ) ? max( 450, min( 1000, (int) $attributes['minHeight'] ) ) : 720;
$tfv_opacity = isset( $attributes['overlayOpacity'] ) ? max( 0, min( 100, (int) $attributes['overlayOpacity'] ) ) : 82;
$tfv_color   = isset( $attributes['overlayColor'] ) ? sanitize_hex_color( $attributes['overlayColor'] ) : '#061e31';
$tfv_color   = $tfv_color ? $tfv_color : '#061e31';
$tfv_pos     = isset( $attributes['contentPosition'] ) && in_array( $attributes['contentPosition'], array( 'left', 'center', 'right' ), true ) ? $attributes['contentPosition'] : 'left';
$tfv_class   = 'tfv-cinema-scene tfv-cinema-scene--' . $tfv_pos . ( ! empty( $attributes['imageDrift'] ) ? ' tfv-cinema-scene--drift' : '' );
$tfv_style   = '--tfv-cinema-height:' . $tfv_min . 'px;--tfv-cinema-opacity:' . $tfv_opacity / 100 . ';--tfv-cinema-overlay:' . $tfv_color . ';';
$tfv_attrs   = get_block_wrapper_attributes(
	array(
		'class' => $tfv_class,
		'style' => $tfv_style,
	)
);
$tfv_alt     = isset( $attributes['imageAlt'] ) ? sanitize_text_field( $attributes['imageAlt'] ) : '';
$tfv_media   = '';
if ( ! empty( $attributes['imageId'] ) ) {
	if ( '' === $tfv_alt ) {
		$tfv_alt = (string) get_post_meta( (int) $attributes['imageId'], '_wp_attachment_image_alt', true );
	}
	$tfv_media = wp_get_attachment_image(
		(int) $attributes['imageId'],
		'full',
		false,
		array(
			'class'   => 'tfv-cinema-scene__image',
			'alt'     => $tfv_alt,
			'loading' => 'lazy',
		)
	);
} elseif ( ! empty( $attributes['imageUrl'] ) ) {
	$tfv_media = '<img class="tfv-cinema-scene__image" src="' . esc_url( $attributes['imageUrl'] ) . '" alt="' . esc_attr( $tfv_alt ) . '" loading="lazy" decoding="async">';
}
$tfv_eyebrow = isset( $attributes['eyebrow'] ) ? sanitize_text_field( $attributes['eyebrow'] ) : '';
$tfv_heading = isset( $attributes['heading'] ) ? sanitize_text_field( $attributes['heading'] ) : '';
$tfv_second  = isset( $attributes['highlight'] ) ? sanitize_text_field( $attributes['highlight'] ) : '';
$tfv_body    = isset( $attributes['body'] ) ? wp_kses_post( $attributes['body'] ) : '';
$tfv_mark    = isset( $attributes['watermark'] ) ? sanitize_text_field( $attributes['watermark'] ) : '';
$tfv_btn     = isset( $attributes['buttonText'] ) ? sanitize_text_field( $attributes['buttonText'] ) : '';
$tfv_url     = isset( $attributes['buttonUrl'] ) ? esc_url( $attributes['buttonUrl'] ) : '';

echo '<section ' . $tfv_attrs . '>' . $tfv_media . '<div class="tfv-cinema-scene__shade" aria-hidden="true"></div>';
if ( $tfv_mark ) {
	echo '<span class="tfv-cinema-scene__watermark" aria-hidden="true">' . esc_html( $tfv_mark ) . '</span>';
}
echo '<div class="tfv-cinema-scene__copy"><span class="tfv-cinema-scene__eyebrow">' . esc_html( $tfv_eyebrow ) . '</span><h2><span class="tfv-cinema-scene__heading">' . esc_html( $tfv_heading ) . '</span><em>' . esc_html( $tfv_second ) . '</em></h2><p>' . $tfv_body . '</p>';
if ( $tfv_btn && $tfv_url ) {
	echo '<a class="tfv-cinema-scene__action" href="' . $tfv_url . '">' . esc_html( $tfv_btn ) . ' <span aria-hidden="true">↗</span></a>';
}
echo '</div></section>';
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
