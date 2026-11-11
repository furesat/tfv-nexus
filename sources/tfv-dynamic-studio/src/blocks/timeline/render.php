<?php
/**
 * Dynamic Timeline – server render.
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
		'source'     => 'manual',
		'postId'     => 0,
		'layout'     => 'vertical',
		'marker'     => 'number',
		'expandable' => false,
		'exclusive'  => false,
		'titleTag'   => 'h3',
	)
);

$tfv_marker = Render::enum( $tfv_a['marker'], array( 'number', 'icon', 'dot' ), 'number' );
$tfv_items  = '';
$tfv_notice = '';

if ( 'itinerary' === $tfv_a['source'] ) {
	$tfv_post_id = (int) $tfv_a['postId'];
	if ( ! $tfv_post_id && isset( $block->context['postId'] ) ) {
		$tfv_post_id = (int) $block->context['postId'];
	}
	$tfv_data = $tfv_post_id ? Collections::item_data( $tfv_post_id ) : null;
	if ( ! $tfv_data ) {
		$tfv_notice = Render::editor_notice( __( 'Timeline: the connected tour was not found (deleted, unpublished or collection disabled).', 'tfv-dynamic-studio' ) );
	} elseif ( ! $tfv_data['itinerary'] ) {
		$tfv_notice = Render::editor_notice( __( 'Timeline: the connected tour has no itinerary steps yet.', 'tfv-dynamic-studio' ) );
	} else {
		$tfv_group = $tfv_a['exclusive'] ? wp_unique_id( 'tfv-timeline-' ) : '';
		foreach ( $tfv_data['itinerary'] as $tfv_index => $tfv_step ) {
			$tfv_items .= Render::timeline_item(
				array(
					'label'      => esc_html( $tfv_step['label'] ),
					'title'      => esc_html( $tfv_step['title'] ),
					'text'       => $tfv_step['text'],
					'plain_text' => true,
					'open'       => 0 === $tfv_index,
				),
				array(
					'expandable' => (bool) $tfv_a['expandable'],
					'marker'     => 'icon' === $tfv_marker ? 'number' : $tfv_marker,
					'group'      => $tfv_group,
					'title_tag'  => $tfv_a['titleTag'],
				)
			);
		}
		if ( 'icon' === $tfv_marker ) {
			$tfv_marker = 'number';
		}
	}
} else {
	$tfv_items = trim( $content );
}

if ( '' === $tfv_items && '' === $tfv_notice ) {
	return;
}

$tfv_wrapper = get_block_wrapper_attributes(
	array(
		'class' => Render::classes(
			array(
				'tfv-timeline',
				'tfv-timeline--' . Render::enum( $tfv_a['layout'], array( 'vertical', 'horizontal' ), 'vertical' ),
				'tfv-timeline--marker-' . $tfv_marker,
				$tfv_a['expandable'] ? 'tfv-timeline--expandable' : '',
			)
		),
	)
);

if ( '' === $tfv_items ) {
	echo '<div ' . $tfv_wrapper . '>' . $tfv_notice . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

printf(
	'<div %1$s><ol class="tfv-timeline__list" data-tfv-stagger-target>%2$s</ol></div>',
	$tfv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$tfv_items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
