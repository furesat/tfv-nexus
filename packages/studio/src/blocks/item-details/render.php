<?php
/**
 * Collection Item Details – server render.
 *
 * @package TFV\Studio
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use TFV\Studio\Collections;
use TFV\Studio\Render;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- TFV\Studio\Render returns fully escaped markup; see includes/class-render.php.

$tfv_post_id = isset( $attributes['postId'] ) ? (int) $attributes['postId'] : 0;
if ( ! $tfv_post_id && isset( $block->context['postId'] ) ) {
	$tfv_post_id = (int) $block->context['postId'];
}
if ( ! $tfv_post_id ) {
	$tfv_post_id = (int) get_the_ID();
}

$tfv_item = $tfv_post_id ? Collections::item_data( $tfv_post_id ) : null;
if ( ! $tfv_item ) {
	return;
}

$tfv_show = static function ( $key ) use ( $attributes ) {
	return ! isset( $attributes[ $key ] ) || $attributes[ $key ];
};

$tfv_html = '';
if ( $tfv_show( 'showFacts' ) && $tfv_item['facts'] ) {
	$tfv_html .= '<dl class="tfv-details__facts">';
	foreach ( $tfv_item['facts'] as $tfv_fact ) {
		$tfv_html .= '<div class="tfv-details__fact">' . Render::icon( $tfv_fact['icon'] ) . '<dt>' . esc_html( $tfv_fact['label'] ) . '</dt><dd>' . esc_html( $tfv_fact['value'] ) . '</dd></div>';
	}
	$tfv_html .= '</dl>';
}
if ( $tfv_show( 'showFeatures' ) && $tfv_item['features'] ) {
	$tfv_html .= '<ul class="tfv-details__features">';
	foreach ( $tfv_item['features'] as $tfv_feature ) {
		$tfv_html .= '<li>' . Render::icon( 'check' ) . '<span>' . esc_html( $tfv_feature ) . '</span></li>';
	}
	$tfv_html .= '</ul>';
}

$tfv_footer = '';
if ( $tfv_show( 'showPrice' ) && '' !== $tfv_item['price'] ) {
	$tfv_footer .= '<p class="tfv-details__price">';
	if ( '' !== $tfv_item['price_prefix'] ) {
		$tfv_footer .= '<span class="tfv-details__price-note">' . esc_html( $tfv_item['price_prefix'] ) . '</span> ';
	}
	$tfv_footer .= '<span class="tfv-details__price-value">' . esc_html( $tfv_item['price'] ) . '</span>';
	if ( '' !== $tfv_item['price_suffix'] ) {
		$tfv_footer .= ' <span class="tfv-details__price-note">' . esc_html( $tfv_item['price_suffix'] ) . '</span>';
	}
	$tfv_footer .= '</p>';
}
if ( $tfv_show( 'showButton' ) ) {
	$tfv_url   = isset( $attributes['buttonUrl'] ) && '' !== trim( (string) $attributes['buttonUrl'] ) ? $attributes['buttonUrl'] : (string) get_post_meta( $tfv_post_id, 'tfv_cta_url', true );
	$tfv_label = isset( $attributes['buttonLabel'] ) && '' !== trim( (string) $attributes['buttonLabel'] ) ? $attributes['buttonLabel'] : $tfv_item['cta_label'];
	if ( '' !== $tfv_url && '' !== trim( (string) $tfv_label ) ) {
		$tfv_footer .= Render::button(
			array(
				'text'    => esc_html( $tfv_label ),
				'url'     => $tfv_url,
				'variant' => 'primary',
			)
		);
	}
}
if ( '' !== $tfv_footer ) {
	$tfv_html .= '<div class="tfv-details__footer">' . $tfv_footer . '</div>';
}

if ( '' === $tfv_html ) {
	return;
}

echo '<div ' . get_block_wrapper_attributes( array( 'class' => 'tfv-details' ) ) . '>' . $tfv_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
