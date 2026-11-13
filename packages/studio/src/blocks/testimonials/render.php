<?php
/**
 * Premium Testimonials – server render.
 *
 * @package TFV\Studio
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Rendered inner blocks.
 * @var WP_Block $block      Block instance.
 */

use TFV\Studio\Collections;
use TFV\Studio\Render;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- TFV\Studio\Render returns fully escaped markup; see includes/class-render.php.

$tfv_a = wp_parse_args(
	$attributes,
	array(
		'source'        => 'manual',
		'count'         => 6,
		'orderBy'       => 'menu_order',
		'order'         => 'asc',
		'category'      => 0,
		'layout'        => 'grid',
		'variant'       => 'card',
		'showRating'    => true,
		'showImage'     => true,
		'showArrows'    => true,
		'showDots'      => true,
		'autoplay'      => false,
		'autoplayDelay' => 7000,
	)
);

$tfv_layout = Render::enum( $tfv_a['layout'], array( 'grid', 'slider' ), 'grid' );
$tfv_items  = '';
$tfv_count  = 0;
$tfv_notice = '';

if ( 'collection' === $tfv_a['source'] ) {
	if ( ! Collections::is_collection( 'tfv_testimonial' ) ) {
		$tfv_notice = Render::editor_notice( __( 'Testimonials: the Testimonials collection is not enabled (TFV Studio → Settings).', 'tfv-dynamic-studio' ) );
	} else {
		$tfv_entries = Collections::query(
			'tfv_testimonial',
			array(
				'count'    => $tfv_a['count'],
				'orderby'  => $tfv_a['orderBy'],
				'order'    => $tfv_a['order'],
				'category' => $tfv_a['category'],
			)
		);
		foreach ( $tfv_entries as $tfv_entry ) {
			$tfv_html = Render::testimonial(
				array(
					'quote'    => wp_strip_all_tags( excerpt_remove_blocks( $tfv_entry['content'] ) ? excerpt_remove_blocks( $tfv_entry['content'] ) : $tfv_entry['content'] ),
					'plain'    => true,
					'name'     => $tfv_entry['title'],
					'role'     => $tfv_entry['author_role'],
					'image_id' => $tfv_entry['image_id'],
					'rating'   => $tfv_entry['rating'],
				),
				array(
					'show_rating' => (bool) $tfv_a['showRating'],
					'show_image'  => (bool) $tfv_a['showImage'],
				)
			);
			if ( '' !== $tfv_html ) {
				$tfv_items .= $tfv_html;
				++$tfv_count;
			}
		}
		if ( 0 === $tfv_count ) {
			$tfv_notice = Render::editor_notice( __( 'Testimonials: no published testimonials yet. Visitors see nothing here.', 'tfv-dynamic-studio' ) );
		}
	}
} else {
	$tfv_items = trim( $content );
	$tfv_count = substr_count( $tfv_items, '<figure ' );
	if ( 0 === $tfv_count ) {
		$tfv_notice = Render::editor_notice( __( 'Testimonials: add real guest quotes in the editor. Empty placeholders are not shown to visitors.', 'tfv-dynamic-studio' ) );
	}
}

if ( 0 === $tfv_count ) {
	$tfv_items = '';
	$tfv_empty = isset( $attributes['emptyText'] ) ? trim( wp_strip_all_tags( (string) $attributes['emptyText'] ) ) : '';
	if ( '' !== $tfv_empty ) {
		$tfv_notice = '<p class="tfv-testimonials__empty">' . esc_html( $tfv_empty ) . '</p>';
	}
}

if ( '' === $tfv_items && '' === $tfv_notice ) {
	return;
}

$tfv_wrapper = get_block_wrapper_attributes(
	array(
		'class' => Render::classes(
			array(
				'tfv-testimonials',
				'tfv-testimonials--' . $tfv_layout,
				'tfv-testimonials--variant-' . Render::enum( $tfv_a['variant'], array( 'card', 'plain', 'featured' ), 'card' ),
			)
		),
		'style' => Render::style( Render::column_vars( $attributes, 3 ) ),
	)
);

if ( '' === $tfv_items ) {
	echo '<div ' . $tfv_wrapper . '>' . $tfv_notice . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

if ( 'slider' === $tfv_layout && $tfv_count > 1 ) {
	wp_enqueue_script_module( '@tfv-studio/slider' );
	printf(
		'<div %1$s><div class="tfv-slider"%2$s><div class="tfv-testimonials__track tfv-slider__track" data-tfv-stagger-target%3$s>%4$s</div>%5$s</div></div>',
		$tfv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		Render::slider_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'count'    => $tfv_count,
				'autoplay' => $tfv_a['autoplay'],
				'delay'    => $tfv_a['autoplayDelay'],
				'label'    => __( 'Guest voices', 'tfv-dynamic-studio' ),
			)
		),
		Render::slider_track_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$tfv_items, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		Render::slider_controls( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'count'    => $tfv_count,
				'arrows'   => $tfv_a['showArrows'],
				'dots'     => $tfv_a['showDots'],
				'autoplay' => $tfv_a['autoplay'],
			)
		)
	);
	return;
}

printf(
	'<div %1$s><div class="tfv-testimonials__track" data-tfv-stagger-target>%2$s</div></div>',
	$tfv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$tfv_items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
