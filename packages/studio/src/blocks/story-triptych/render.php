<?php
/**
 * Reusable native three-plane editorial story grid.
 *
 * @package TFV\Studio
 * @var array  $attributes Block attributes.
 * @var string $content Rendered Gutenberg inner blocks.
 */
defined( 'ABSPATH' ) || exit;

$tfv_bias  = isset( $attributes['columnBias'] ) && in_array( $attributes['columnBias'], array( 'courtyard', 'photo-wide', 'balanced' ), true ) ? $attributes['columnBias'] : 'courtyard';
$tfv_gap   = isset( $attributes['gap'] ) && in_array( $attributes['gap'], array( 'small', 'medium', 'large' ), true ) ? $attributes['gap'] : 'medium';
$tfv_order = isset( $attributes['mobileOrder'] ) && 'photo-first' === $attributes['mobileOrder'] ? 'photo-first' : 'story-first';
$tfv_ratio = isset( $attributes['photoRatio'] ) ? max( 1, min( 2.4, (float) $attributes['photoRatio'] ) ) : 1.48;
$tfv_attr = get_block_wrapper_attributes(
    array(
        'class' => 'tfv-story-triptych tfv-story-triptych--' . $tfv_bias . ' tfv-story-triptych--gap-' . $tfv_gap . ' tfv-story-triptych--mobile-' . $tfv_order,
        'style' => '--tfv-triptych-photo-ratio:' . $tfv_ratio . ';',
    )
);
echo '<section ' . $tfv_attr . '><div class="tfv-story-triptych__planes">' . $content . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress wrapper attributes and rendered Gutenberg inner blocks.
