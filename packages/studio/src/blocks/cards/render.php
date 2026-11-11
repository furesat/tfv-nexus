<?php
/**
 * Smart Content Cards – server render.
 *
 * @package TFV\Studio
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Rendered inner blocks (manual cards).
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
		'collection'    => '',
		'count'         => 6,
		'orderBy'       => 'menu_order',
		'order'         => 'asc',
		'category'      => 0,
		'layout'        => 'grid',
		'cardStyle'     => 'elevated',
		'imageRatio'    => '4/3',
		'hover'         => 'zoom',
		'titleTag'      => 'h3',
		'showImage'     => true,
		'showBadge'     => true,
		'showText'      => true,
		'showPrice'     => true,
		'showMeta'      => true,
		'showButton'    => true,
		'buttonLabel'   => '',
		'emptyText'     => '',
		'showArrows'    => true,
		'showDots'      => true,
		'autoplay'      => false,
		'autoplayDelay' => 5000,
	)
);

$tfv_layout = Render::enum( $tfv_a['layout'], array( 'grid', 'carousel' ), 'grid' );
$tfv_items  = '';
$tfv_count  = 0;
$tfv_notice = '';

if ( 'collection' === $tfv_a['source'] ) {
	$tfv_type = sanitize_key( $tfv_a['collection'] );
	if ( '' === $tfv_type || ! Collections::is_collection( $tfv_type ) ) {
		$tfv_notice = Render::editor_notice( __( 'Cards: please choose an active content collection for this block.', 'tfv-dynamic-studio' ) );
	} else {
		$tfv_entries = Collections::query(
			$tfv_type,
			array(
				'count'    => $tfv_a['count'],
				'orderby'  => $tfv_a['orderBy'],
				'order'    => $tfv_a['order'],
				'category' => $tfv_a['category'],
			)
		);
		$tfv_ctx     = array(
			'ratio'        => $tfv_a['imageRatio'],
			'title_tag'    => $tfv_a['titleTag'],
			'show_image'   => (bool) $tfv_a['showImage'],
			'show_badge'   => (bool) $tfv_a['showBadge'],
			'show_text'    => (bool) $tfv_a['showText'],
			'show_price'   => (bool) $tfv_a['showPrice'],
			'show_meta'    => (bool) $tfv_a['showMeta'],
			'show_button'  => (bool) $tfv_a['showButton'],
			'button_label' => '' !== trim( (string) $tfv_a['buttonLabel'] ) ? $tfv_a['buttonLabel'] : __( 'Discover', 'tfv-dynamic-studio' ),
		);
		foreach ( $tfv_entries as $tfv_entry ) {
			$tfv_items .= Render::card(
				array(
					'image_id'     => $tfv_entry['image_id'],
					'badge'        => '' !== $tfv_entry['badge'] ? $tfv_entry['badge'] : $tfv_entry['category'],
					'kicker'       => $tfv_entry['subtitle'],
					'title'        => esc_html( $tfv_entry['title'] ),
					'text'         => esc_html( $tfv_entry['excerpt'] ),
					'price'        => $tfv_entry['price'],
					'price_prefix' => $tfv_entry['price_prefix'],
					'price_suffix' => $tfv_entry['price_suffix'],
					'facts'        => array_slice( $tfv_entry['facts'], 0, 3 ),
					'features'     => array_slice( $tfv_entry['features'], 0, 3 ),
					'button_text'  => esc_html( $tfv_entry['cta_label'] ),
					'url'          => $tfv_entry['url'],
				),
				$tfv_ctx
			);
			++$tfv_count;
		}
		if ( 0 === $tfv_count ) {
			$tfv_empty = trim( (string) $tfv_a['emptyText'] );
			if ( '' !== $tfv_empty ) {
				$tfv_notice = '<p class="tfv-cards__empty">' . esc_html( $tfv_empty ) . '</p>';
			} else {
				$tfv_notice = Render::editor_notice( __( 'Cards: this collection has no published entries yet. Visitors see nothing here.', 'tfv-dynamic-studio' ) );
			}
		}
	}
} else {
	$tfv_items = trim( $content );
	$tfv_count = count( $block->inner_blocks );
}

if ( '' === $tfv_items && '' === $tfv_notice ) {
	return;
}

$tfv_wrapper = get_block_wrapper_attributes(
	array(
		'class' => Render::classes(
			array(
				'tfv-cards',
				'tfv-cards--' . $tfv_layout,
				'tfv-cards--style-' . Render::enum( $tfv_a['cardStyle'], array( 'elevated', 'outline', 'minimal', 'overlay' ), 'elevated' ),
				'tfv-cards--hover-' . Render::enum( $tfv_a['hover'], array( 'none', 'lift', 'zoom', 'reveal' ), 'zoom' ),
			)
		),
		'style' => Render::style( Render::column_vars( $attributes, 3 ) ),
	)
);

if ( '' === $tfv_items ) {
	echo '<div ' . $tfv_wrapper . '>' . $tfv_notice . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

if ( 'carousel' === $tfv_layout ) {
	wp_enqueue_script_module( '@tfv-studio/slider' );
	$tfv_slider = Render::slider_attributes(
		array(
			'count'    => $tfv_count,
			'autoplay' => $tfv_a['autoplay'],
			'delay'    => $tfv_a['autoplayDelay'],
			'label'    => __( 'Content carousel', 'tfv-dynamic-studio' ),
		)
	);
	printf(
		'<div %1$s><div class="tfv-slider"%2$s><div class="tfv-cards__track tfv-slider__track" data-tfv-stagger-target%3$s>%4$s</div>%5$s</div></div>',
		$tfv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$tfv_slider, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
	'<div %1$s><div class="tfv-cards__track" data-tfv-stagger-target>%2$s</div></div>',
	$tfv_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$tfv_items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
