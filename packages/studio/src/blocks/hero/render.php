<?php
/**
 * Dynamic Hero – server render.
 *
 * @package TFV\Studio
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused).
 * @var WP_Block $block      Block instance.
 */

use TFV\Studio\Render;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- TFV\Studio\Render returns fully escaped markup; see includes/class-render.php.

$tfv_a = wp_parse_args(
	$attributes,
	array(
		'eyebrow'          => '',
		'heading'          => '',
		'headingLevel'     => 1,
		'headingSize'      => 'l',
		'text'             => '',
		'buttons'          => array(),
		'mediaType'        => 'image',
		'imageId'          => 0,
		'imageUrl'         => '',
		'imageAlt'         => '',
		'focalPoint'       => array(),
		'mobileImageId'    => 0,
		'mobileImageUrl'   => '',
		'videoUrl'         => '',
		'gradient'         => '',
		'overlayColor'     => '#0d0d0d',
		'overlayOpacity'   => 45,
		'overlayStyle'     => 'gradient-bottom',
		'height'           => 'full',
		'customHeight'     => '720px',
		'mobileHeight'     => '',
		'contentAlign'     => 'left',
		'verticalAlign'    => 'bottom',
		'mobileAlign'      => 'inherit',
		'contentWidth'     => 760,
		'textTone'         => 'light',
		'entrance'         => 'rise',
		'kenBurns'         => false,
		'parallax'         => false,
		'scrollHint'       => false,
		'hideTextOnMobile' => false,
	)
);

$tfv_media_type = Render::enum( $tfv_a['mediaType'], array( 'image', 'video', 'gradient', 'none' ), 'image' );
$tfv_height     = Render::enum( $tfv_a['height'], array( 'full', 'large', 'medium', 'custom' ), 'full' );
$tfv_level      = Render::int( $tfv_a['headingLevel'], 1, 3, 1 );
$tfv_focal_x    = isset( $tfv_a['focalPoint']['x'] ) && is_numeric( $tfv_a['focalPoint']['x'] ) ? min( 1, max( 0, (float) $tfv_a['focalPoint']['x'] ) ) : 0.5;
$tfv_focal_y    = isset( $tfv_a['focalPoint']['y'] ) && is_numeric( $tfv_a['focalPoint']['y'] ) ? min( 1, max( 0, (float) $tfv_a['focalPoint']['y'] ) ) : 0.5;
$tfv_position   = round( $tfv_focal_x * 100 ) . '% ' . round( $tfv_focal_y * 100 ) . '%';
$tfv_overlay    = sanitize_hex_color( $tfv_a['overlayColor'] );

$tfv_classes = array(
	'tfv-hero',
	'tfv-hero--h-' . $tfv_height,
	'tfv-hero--size-' . Render::enum( $tfv_a['headingSize'], array( 's', 'm', 'l', 'xl' ), 'l' ),
	'tfv-hero--overlay-' . Render::enum( $tfv_a['overlayStyle'], array( 'solid', 'gradient-bottom', 'gradient-left', 'vignette' ), 'gradient-bottom' ),
	'tfv-hero--entrance-' . Render::enum( $tfv_a['entrance'], array( 'none', 'fade', 'rise', 'reveal' ), 'rise' ),
	'is-align-' . Render::enum( $tfv_a['contentAlign'], array( 'left', 'center', 'right' ), 'left' ),
	'is-valign-' . Render::enum( $tfv_a['verticalAlign'], array( 'top', 'center', 'bottom' ), 'bottom' ),
	'dark' === $tfv_a['textTone'] ? 'is-text-dark' : 'is-text-light',
	in_array( $tfv_a['mobileAlign'], array( 'left', 'center' ), true ) ? 'is-malign-' . $tfv_a['mobileAlign'] : '',
	$tfv_a['kenBurns'] && 'image' === $tfv_media_type ? 'tfv-hero--kenburns' : '',
	$tfv_a['hideTextOnMobile'] ? 'is-hide-text-mobile' : '',
);

$tfv_style = array(
	'--tfv-hero-overlay'   => $tfv_overlay ? $tfv_overlay : '#0d0d0d',
	'--tfv-hero-overlay-o' => Render::int( $tfv_a['overlayOpacity'], 0, 100, 45 ) / 100,
	'--tfv-hero-content'   => Render::int( $tfv_a['contentWidth'], 320, 1400, 760 ) . 'px',
	'--tfv-hero-h'         => 'custom' === $tfv_height ? Render::css_length( $tfv_a['customHeight'], '720px' ) : '',
	'--tfv-hero-h-m'       => Render::css_length( $tfv_a['mobileHeight'] ),
);

// ----- Background media -----------------------------------------------------
$tfv_media = '';
if ( 'image' === $tfv_media_type || 'video' === $tfv_media_type ) {
	$tfv_img = Render::image(
		$tfv_a['imageId'],
		$tfv_a['imageUrl'],
		$tfv_a['imageAlt'],
		array(
			'size'          => 'full',
			'sizes'         => '100vw',
			'lazy'          => false,
			'fetchpriority' => 'high',
			'style'         => 'object-position:' . $tfv_position,
		)
	);

	if ( 'video' === $tfv_media_type && is_string( $tfv_a['videoUrl'] ) && '' !== $tfv_a['videoUrl'] ) {
		$tfv_poster = '';
		if ( $tfv_a['imageId'] && wp_attachment_is_image( (int) $tfv_a['imageId'] ) ) {
			$tfv_poster = (string) wp_get_attachment_image_url( (int) $tfv_a['imageId'], 'large' );
		} elseif ( is_string( $tfv_a['imageUrl'] ) ) {
			$tfv_poster = $tfv_a['imageUrl'];
		}
		$tfv_media = sprintf(
			'<video class="tfv-hero__video" src="%1$s"%2$s autoplay muted loop playsinline preload="metadata" aria-hidden="true" tabindex="-1" style="object-position:%3$s"></video>',
			esc_url( $tfv_a['videoUrl'] ),
			$tfv_poster ? ' poster="' . esc_url( $tfv_poster ) . '"' : '',
			esc_attr( $tfv_position )
		);
	} elseif ( $tfv_img ) {
		$tfv_mobile_src = '';
		if ( $tfv_a['mobileImageId'] && wp_attachment_is_image( (int) $tfv_a['mobileImageId'] ) ) {
			$tfv_mobile_src = (string) wp_get_attachment_image_url( (int) $tfv_a['mobileImageId'], 'large' );
		} elseif ( is_string( $tfv_a['mobileImageUrl'] ) && '' !== $tfv_a['mobileImageUrl'] ) {
			$tfv_mobile_src = $tfv_a['mobileImageUrl'];
		}
		$tfv_media = $tfv_mobile_src
			? '<picture><source media="(max-width: 781px)" srcset="' . esc_url( $tfv_mobile_src ) . '">' . $tfv_img . '</picture>'
			: $tfv_img;
	}
}

$tfv_media_style = '';
if ( 'gradient' === $tfv_media_type && is_string( $tfv_a['gradient'] ) && preg_match( '/^(linear|radial|conic)-gradient\([^;{}<>]+\)$/', $tfv_a['gradient'] ) ) {
	$tfv_media_style = ' style="background:' . esc_attr( $tfv_a['gradient'] ) . '"';
}

// ----- Content ----------------------------------------------------------------
$tfv_content = '';
if ( '' !== trim( wp_strip_all_tags( (string) $tfv_a['eyebrow'] ) ) ) {
	$tfv_content .= '<p class="tfv-eyebrow">' . Render::inline( $tfv_a['eyebrow'] ) . '</p>';
}
if ( '' !== trim( wp_strip_all_tags( (string) $tfv_a['heading'] ) ) ) {
	$tfv_content .= sprintf( '<h%1$d class="tfv-hero__heading">%2$s</h%1$d>', $tfv_level, Render::inline( $tfv_a['heading'] ) );
}
if ( '' !== trim( wp_strip_all_tags( (string) $tfv_a['text'] ) ) ) {
	$tfv_content .= '<p class="tfv-hero__text">' . Render::inline( $tfv_a['text'] ) . '</p>';
}
$tfv_buttons = '';
foreach ( is_array( $tfv_a['buttons'] ) ? array_slice( $tfv_a['buttons'], 0, 4 ) : array() as $tfv_button ) {
	$tfv_buttons .= Render::button( $tfv_button );
}
if ( '' !== $tfv_buttons ) {
	$tfv_content .= '<div class="tfv-buttons">' . $tfv_buttons . '</div>';
}

$tfv_needs_script = ( 'video' === $tfv_media_type && '' !== $tfv_media ) || $tfv_a['parallax'];
if ( $tfv_needs_script ) {
	wp_enqueue_script( 'tfv-studio-animations' );
}

$tfv_wrapper_args = array(
	'class' => Render::classes( $tfv_classes ),
	'style' => Render::style( $tfv_style ),
);
if ( $tfv_a['parallax'] && 'none' !== $tfv_media_type ) {
	$tfv_wrapper_args['data-tfv-parallax'] = '12';
}
?>
<section <?php echo get_block_wrapper_attributes( $tfv_wrapper_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( 'none' !== $tfv_media_type ) : ?>
		<div class="tfv-hero__media"<?php echo $tfv_media_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $tfv_a['parallax'] ? ' data-tfv-parallax-target' : ''; ?>><?php echo $tfv_media; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<div class="tfv-hero__overlay" aria-hidden="true"></div>
	<?php endif; ?>
	<div class="tfv-hero__inner">
		<div class="tfv-hero__content"><?php echo $tfv_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	</div>
	<?php if ( 'video' === $tfv_media_type && '' !== $tfv_media ) : ?>
		<button type="button" class="tfv-hero__video-toggle" hidden aria-pressed="false" aria-label="<?php esc_attr_e( 'Pause background video', 'tfv-dynamic-studio' ); ?>"><?php echo Render::icon( 'pause', 'tfv-icon--pause' ) . Render::icon( 'play', 'tfv-icon--play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	<?php endif; ?>
	<?php if ( $tfv_a['scrollHint'] ) : ?>
		<span class="tfv-hero__scroll" aria-hidden="true"><?php esc_html_e( 'Scroll', 'tfv-dynamic-studio' ); ?></span>
	<?php endif; ?>
</section>
