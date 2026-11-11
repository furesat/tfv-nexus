<?php
/**
 * Testimonial – server render.
 *
 * @package TFV\Studio
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use TFV\Studio\Render;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- TFV\Studio\Render returns fully escaped markup; see includes/class-render.php.

$tfv_c = $block->context;

echo Render::testimonial( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	array(
		'quote'     => isset( $attributes['quote'] ) ? $attributes['quote'] : '',
		'name'      => isset( $attributes['name'] ) ? $attributes['name'] : '',
		'role'      => isset( $attributes['role'] ) ? $attributes['role'] : '',
		'image_id'  => isset( $attributes['imageId'] ) ? $attributes['imageId'] : 0,
		'image_url' => isset( $attributes['imageUrl'] ) ? $attributes['imageUrl'] : '',
		'rating'    => isset( $attributes['rating'] ) ? $attributes['rating'] : 0,
	),
	array(
		'show_rating' => ! isset( $tfv_c['tfv/testimonials/showRating'] ) || $tfv_c['tfv/testimonials/showRating'],
		'show_image'  => ! isset( $tfv_c['tfv/testimonials/showImage'] ) || $tfv_c['tfv/testimonials/showImage'],
	),
	get_block_wrapper_attributes( array( 'class' => 'tfv-testimonial' ) )
);
