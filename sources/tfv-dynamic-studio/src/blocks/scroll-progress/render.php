<?php
/**
 * Scroll Progress Bar – server render.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Block attributes.
 */

use TFV\Studio\Render;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- TFV\Studio\Render returns fully escaped markup; see includes/class-render.php.

wp_enqueue_script( 'tfv-studio-animations' );

$tfv_color = isset( $attributes['color'] ) ? sanitize_hex_color( $attributes['color'] ) : '';
$tfv_style = Render::style(
	array(
		'--tfv-progress-h'     => Render::int( isset( $attributes['height'] ) ? $attributes['height'] : 3, 1, 10, 3 ) . 'px',
		'--tfv-progress-color' => $tfv_color ? $tfv_color : '',
	)
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'tfv-scroll-progress', 'style' => $tfv_style ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped,WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound ?> aria-hidden="true"><div class="tfv-scroll-progress__bar"></div></div>
