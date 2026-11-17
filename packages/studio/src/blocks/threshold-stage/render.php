<?php
/**
 * Editable two-corner architectural threshold. Inner blocks are Gutenberg content.
 *
 * @package TFV\Studio
 *
 * @var array  $attributes Block attributes.
 * @var string $content    Rendered nested Gutenberg blocks.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a = wp_parse_args(
    $attributes,
    array(
        'imageId'       => 0,
        'imageUrl'      => '',
        'imageAlt'      => '',
        'imageFocus'    => 'center',
        'overlayStyle'  => 'balanced',
        'overlayOpacity'=> 65,
        'minHeight'     => 760,
        'mobileOrder'   => 'story-first',
    )
);
$tfv_overlay = in_array( $tfv_a['overlayStyle'], array( 'balanced', 'bottom', 'left', 'none' ), true ) ? $tfv_a['overlayStyle'] : 'balanced';
$tfv_order   = in_array( $tfv_a['mobileOrder'], array( 'story-first', 'dock-first' ), true ) ? $tfv_a['mobileOrder'] : 'story-first';
$tfv_focus   = array(
    'center' => 'center',
    'top'    => 'center top',
    'bottom' => 'center bottom',
    'left'   => 'left center',
    'right'  => 'right center',
);
$tfv_image_focus = isset( $tfv_focus[ $tfv_a['imageFocus'] ] ) ? $tfv_focus[ $tfv_a['imageFocus'] ] : 'center';
$tfv_height      = max( 480, min( 1100, (int) $tfv_a['minHeight'] ) );
$tfv_opacity     = max( 0, min( 100, (int) $tfv_a['overlayOpacity'] ) ) / 100;
$tfv_wrapper     = get_block_wrapper_attributes(
    array(
        'class' => 'tfv-threshold-stage tfv-threshold-stage--overlay-' . $tfv_overlay . ' tfv-threshold-stage--mobile-' . $tfv_order,
        'style' => '--tfv-threshold-height:' . $tfv_height . 'px;--tfv-threshold-opacity:' . $tfv_opacity . ';',
    )
);
$tfv_img_args = array(
    'class'         => 'tfv-threshold-stage__photo',
    'alt'           => sanitize_text_field( (string) $tfv_a['imageAlt'] ),
    'loading'       => 'eager',
    'fetchpriority' => 'high',
    'style'         => 'object-position:' . $tfv_image_focus . ';',
);
$tfv_image_html = '';
if ( ! empty( $tfv_a['imageId'] ) && wp_attachment_is_image( (int) $tfv_a['imageId'] ) ) {
    $tfv_image_html = wp_get_attachment_image( (int) $tfv_a['imageId'], 'full', false, $tfv_img_args );
} elseif ( ! empty( $tfv_a['imageUrl'] ) ) {
    $tfv_image_html = '<img src="' . esc_url( $tfv_a['imageUrl'] ) . '" alt="' . esc_attr( $tfv_img_args['alt'] ) . '" loading="eager" fetchpriority="high" style="object-position:' . esc_attr( $tfv_image_focus ) . ';" />';
}

echo '<section ' . $tfv_wrapper . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress wrapper attributes.
echo '<div class="tfv-threshold-stage__media">' . $tfv_image_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image or escaped markup.
echo '<div class="tfv-threshold-stage__veil" aria-hidden="true"></div>';
echo '<div class="tfv-threshold-stage__regions">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered Gutenberg nested blocks.
echo '</section>';
