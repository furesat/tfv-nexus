<?php
/**
 * Content Card – server render.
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

$tfv_c   = $block->context;
$tfv_ctx = array(
	'ratio'       => isset( $tfv_c['tfv/cards/ratio'] ) ? $tfv_c['tfv/cards/ratio'] : '4/3',
	'title_tag'   => isset( $tfv_c['tfv/cards/titleTag'] ) ? $tfv_c['tfv/cards/titleTag'] : 'h3',
	'show_image'  => ! isset( $tfv_c['tfv/cards/showImage'] ) || $tfv_c['tfv/cards/showImage'],
	'show_badge'  => ! isset( $tfv_c['tfv/cards/showBadge'] ) || $tfv_c['tfv/cards/showBadge'],
	'show_text'   => ! isset( $tfv_c['tfv/cards/showText'] ) || $tfv_c['tfv/cards/showText'],
	'show_price'  => ! isset( $tfv_c['tfv/cards/showPrice'] ) || $tfv_c['tfv/cards/showPrice'],
	'show_meta'   => ! isset( $tfv_c['tfv/cards/showMeta'] ) || $tfv_c['tfv/cards/showMeta'],
	'show_button' => ! isset( $tfv_c['tfv/cards/showButton'] ) || $tfv_c['tfv/cards/showButton'],
);

$tfv_title = isset( $attributes['title'] ) ? (string) $attributes['title'] : '';
$tfv_text  = isset( $attributes['text'] ) ? (string) $attributes['text'] : '';
$tfv_image = ! empty( $attributes['imageId'] ) || ! empty( $attributes['imageUrl'] );

// Opt-in, same-page estimator linkage: existing card links remain navigable without JS.
$tfv_wrapper_args = array( 'class' => 'tfv-card' );
if (
	! empty( $attributes['estimatorRoomName'] ) &&
	! empty( $attributes['buttonUrl'] ) &&
	empty( $attributes['newTab'] ) &&
	preg_match( '/^#[A-Za-z][A-Za-z0-9_-]*$/', (string) $attributes['buttonUrl'] )
) {
	$tfv_wrapper_args['data-tfv-estimator-room'] = sanitize_text_field( (string) $attributes['estimatorRoomName'] );
}

// A completely empty card (fresh from the inserter) renders nothing on the frontend.
if ( '' === trim( wp_strip_all_tags( $tfv_title . $tfv_text ) ) && ! $tfv_image ) {
	return;
}

echo Render::card( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	array(
		'image_id'     => isset( $attributes['imageId'] ) ? $attributes['imageId'] : 0,
		'image_url'    => isset( $attributes['imageUrl'] ) ? $attributes['imageUrl'] : '',
		'image_alt'    => isset( $attributes['imageAlt'] ) ? $attributes['imageAlt'] : '',
		'badge'        => isset( $attributes['badge'] ) ? $attributes['badge'] : '',
		'title'        => $tfv_title,
		'text'         => $tfv_text,
		'features'     => isset( $attributes['features'] ) && is_array( $attributes['features'] ) ? array_slice( $attributes['features'], 0, 6 ) : array(),
		'price'        => isset( $attributes['price'] ) ? $attributes['price'] : '',
		'price_prefix' => isset( $attributes['pricePrefix'] ) ? wp_strip_all_tags( (string) $attributes['pricePrefix'] ) : '',
		'price_suffix' => isset( $attributes['priceSuffix'] ) ? wp_strip_all_tags( (string) $attributes['priceSuffix'] ) : '',
		'button_text'  => isset( $attributes['buttonText'] ) ? $attributes['buttonText'] : '',
		'url'          => isset( $attributes['buttonUrl'] ) ? $attributes['buttonUrl'] : '',
		'new_tab'      => ! empty( $attributes['newTab'] ),
	),
	$tfv_ctx,
	get_block_wrapper_attributes( $tfv_wrapper_args )
);
