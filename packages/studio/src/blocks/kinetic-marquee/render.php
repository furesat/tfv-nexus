<?php
/**
 * CSS-only editorial ticker with one accessible text instance.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_text      = isset( $attributes['text'] ) ? trim( wp_strip_all_tags( (string) $attributes['text'] ) ) : '';
$tfv_direction = isset( $attributes['direction'] ) && 'right' === $attributes['direction'] ? 'right' : 'left';
$tfv_size      = isset( $attributes['size'] ) && in_array( $attributes['size'], array( 'small', 'medium', 'large' ), true ) ? $attributes['size'] : 'large';
$tfv_separator = isset( $attributes['separator'] ) && in_array( $attributes['separator'], array( 'dot', 'line', 'none' ), true ) ? $attributes['separator'] : 'dot';
$tfv_duration  = isset( $attributes['duration'] ) ? max( 10, min( 90, (int) $attributes['duration'] ) ) : 32;
$tfv_pause     = ! isset( $attributes['pauseOnHover'] ) || (bool) $attributes['pauseOnHover'];
if ( '' === $tfv_text ) {
	return '';
}
$tfv_classes = 'tfv-kinetic-marquee tfv-kinetic-marquee--' . $tfv_size . ' tfv-kinetic-marquee--' . $tfv_direction . ( $tfv_pause ? ' tfv-kinetic-marquee--pause-hover' : '' );
$tfv_attrs   = get_block_wrapper_attributes(
	array(
		'class' => $tfv_classes,
		'style' => '--tfv-marquee-duration:' . $tfv_duration . 's;',
	)
);
$tfv_unit    = '<span class="tfv-kinetic-marquee__item">' . esc_html( $tfv_text ) . '</span><span class="tfv-kinetic-marquee__separator tfv-kinetic-marquee__separator--' . esc_attr( $tfv_separator ) . '"></span>';
$tfv_group   = '<span class="tfv-kinetic-marquee__group">' . str_repeat( $tfv_unit, 4 ) . '</span>';
echo '<div ' . $tfv_attrs . '><span class="screen-reader-text">' . esc_html( $tfv_text ) . '</span><div class="tfv-kinetic-marquee__track" aria-hidden="true">' . $tfv_group . $tfv_group . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute and content escaping above, Gutenberg wrapper API.
