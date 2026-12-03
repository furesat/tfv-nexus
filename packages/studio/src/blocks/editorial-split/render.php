<?php
/**
 * Editorial split layout. Inner blocks remain native, editable Gutenberg blocks.
 *
 * @package TFV\Studio
 *
 * @var array  $attributes Block attributes.
 * @var string $content    Serialized inner block output.
 */

defined( 'ABSPATH' ) || exit;

$tfv_ratio  = isset( $attributes['ratio'] ) && in_array( $attributes['ratio'], array( '50-50', '49-51', '55-45', '65-35', '40-60' ), true ) ? $attributes['ratio'] : '55-45';
$tfv_gap    = isset( $attributes['gap'] ) && in_array( $attributes['gap'], array( 'none', 'small', 'large' ), true ) ? $attributes['gap'] : 'none';
$tfv_height = isset( $attributes['minHeight'] ) ? max( 280, min( 900, (int) $attributes['minHeight'] ) ) : 560;
$tfv_class  = 'tfv-editorial-split tfv-editorial-split--ratio-' . $tfv_ratio . ' tfv-editorial-split--gap-' . $tfv_gap;
$tfv_class .= isset( $attributes['collapseAt'] ) && '860' === $attributes['collapseAt'] ? ' tfv-editorial-split--collapse-860' : '';
$tfv_class .= ! empty( $attributes['reverse'] ) ? ' tfv-editorial-split--reverse' : '';
$tfv_class .= isset( $attributes['mobileOrder'] ) && 'reverse' === $attributes['mobileOrder'] ? ' tfv-editorial-split--mobile-reverse' : '';
$tfv_attrs  = get_block_wrapper_attributes(
	array(
		'class' => $tfv_class,
		'style' => '--tfv-split-height:' . $tfv_height . 'px;',
	)
);
echo '<section ' . $tfv_attrs . '>' . $content . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Gutenberg inner blocks are already rendered via core; wrapper from WordPress.
