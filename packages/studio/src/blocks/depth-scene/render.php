<?php
/**
 * Depth Scene – bounded server renderer. Image is taken by attachment ID only.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_depth_headline = isset( $attributes['headline'] ) && is_scalar( $attributes['headline'] )
	? trim( wp_strip_all_tags( (string) $attributes['headline'] ) ) : '';
$tfv_depth_poster   = isset( $attributes['poster'] ) && is_numeric( $attributes['poster'] ) && (int) $attributes['poster'] > 0 ? (int) $attributes['poster'] : 0;
$tfv_depth_alt      = isset( $attributes['poster_alt'] ) && is_scalar( $attributes['poster_alt'] )
	? sanitize_text_field( (string) $attributes['poster_alt'] ) : '';
$tfv_depth_tilt     = isset( $attributes['tilt'] ) && is_numeric( $attributes['tilt'] )
	? min( 100, max( 0, (float) $attributes['tilt'] ) ) : 20;
$tfv_depth_motion   = ! empty( $attributes['motion_enabled'] );
$tfv_depth_image    = '';
if ( $tfv_depth_poster && wp_attachment_is_image( $tfv_depth_poster ) ) {
	$tfv_depth_image = wp_get_attachment_image(
		$tfv_depth_poster,
		'large',
		false,
		array(
			'class'    => 'tfv-depth-scene__image',
			'alt'      => $tfv_depth_alt,
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
}
$tfv_depth_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'tfv-depth-scene' . ( $tfv_depth_motion ? ' is-motion-enabled' : '' ),
		'style' => '--tfv-depth-tilt:' . ( $tfv_depth_tilt / 10 ) . 'deg',
	)
);
?>
<section <?php echo $tfv_depth_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes. ?>>
	<div class="tfv-depth-scene__surface">
		<?php echo $tfv_depth_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image. ?>
		<div class="tfv-depth-scene__shade" aria-hidden="true"></div>
		<div class="tfv-depth-scene__content">
			<?php if ( '' !== $tfv_depth_headline ) : ?>
				<h2 class="tfv-depth-scene__headline"><?php echo esc_html( $tfv_depth_headline ); ?></h2>
			<?php endif; ?>
		</div>
	</div>
</section>
