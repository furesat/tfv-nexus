<?php
/**
 * Timeline Step – server render.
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

echo Render::timeline_item( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	array(
		'label'     => isset( $attributes['label'] ) ? $attributes['label'] : '',
		'title'     => isset( $attributes['title'] ) ? $attributes['title'] : '',
		'text'      => isset( $attributes['text'] ) ? $attributes['text'] : '',
		'image_id'  => isset( $attributes['imageId'] ) ? $attributes['imageId'] : 0,
		'image_url' => isset( $attributes['imageUrl'] ) ? $attributes['imageUrl'] : '',
		'image_alt' => isset( $attributes['imageAlt'] ) ? $attributes['imageAlt'] : '',
		'icon'      => isset( $attributes['icon'] ) ? $attributes['icon'] : 'pin',
		'open'      => ! empty( $attributes['open'] ),
	),
	array(
		'expandable' => ! empty( $tfv_c['tfv/timeline/expandable'] ),
		'marker'     => isset( $tfv_c['tfv/timeline/marker'] ) ? $tfv_c['tfv/timeline/marker'] : 'number',
		// One shared name per page is enough to make native <details> exclusive within a timeline.
		'group'      => ! empty( $tfv_c['tfv/timeline/exclusive'] ) ? 'tfv-timeline-group' : '',
		'title_tag'  => isset( $tfv_c['tfv/timeline/titleTag'] ) ? $tfv_c['tfv/timeline/titleTag'] : 'h3',
	),
	get_block_wrapper_attributes( array( 'class' => 'tfv-timeline__item' ) )
);
