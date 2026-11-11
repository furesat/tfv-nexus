<?php
/**
 * Block Bindings source for collection fields.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Lets core blocks (paragraph, heading, button, image) display live values
 * of a collection entry:
 *
 *     <!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"tfv/field","args":{"key":"price"}}}}} -->
 *
 * Supported keys: title, excerpt, url, image, image_alt, price (formatted,
 * including prefix/suffix), price_raw and every registered field without its
 * `tfv_` prefix (subtitle, badge, duration, size, …). An optional `id`
 * argument reads from a specific entry instead of the current post.
 */
final class Bindings {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
	}

	/**
	 * Registers the source when the Block Bindings API is available.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'tfv/field',
			array(
				'label'              => __( 'TFV collection field', 'tfv-dynamic-studio' ),
				'get_value_callback' => array( __CLASS__, 'get_value' ),
				'uses_context'       => array( 'postId', 'postType' ),
			)
		);
	}

	/**
	 * Resolves a bound value.
	 *
	 * @param array     $args     Source args { key, id }.
	 * @param \WP_Block $block    Block instance.
	 * @param string    $attribute Bound attribute name.
	 * @return string|null Null leaves the block's own content untouched.
	 */
	public static function get_value( $args, $block, $attribute ) {
		unset( $attribute );
		$key = isset( $args['key'] ) ? sanitize_key( $args['key'] ) : '';
		if ( '' === $key ) {
			return null;
		}
		$post_id = isset( $args['id'] ) ? absint( $args['id'] ) : 0;
		if ( ! $post_id && isset( $block->context['postId'] ) ) {
			$post_id = (int) $block->context['postId'];
		}
		$item = $post_id ? Collections::item_data( $post_id ) : null;
		if ( ! $item ) {
			return null;
		}

		switch ( $key ) {
			case 'title':
				return $item['title'];
			case 'excerpt':
				return $item['excerpt'];
			case 'url':
				return $item['url'];
			case 'image':
				return $item['image_id'] ? (string) wp_get_attachment_image_url( $item['image_id'], 'large' ) : null;
			case 'image_alt':
				return $item['image_id'] ? (string) get_post_meta( $item['image_id'], '_wp_attachment_image_alt', true ) : '';
			case 'price':
				return '' === $item['price'] ? '' : trim( $item['price_prefix'] . ' ' . $item['price'] . ' ' . $item['price_suffix'] );
			case 'price_raw':
				return (string) get_post_meta( $post_id, 'tfv_price', true );
		}

		$definitions = Collections::definitions();
		$meta_key    = 'tfv_' . $key;
		if ( ! isset( $definitions[ $item['type'] ]['fields'][ $meta_key ] ) ) {
			return null;
		}
		$value = get_post_meta( $post_id, $meta_key, true );
		if ( is_array( $value ) ) {
			$value = implode( ', ', array_filter( $value, 'is_scalar' ) );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}
}
