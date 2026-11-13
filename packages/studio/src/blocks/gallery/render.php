<?php
/**
 * Interactive Gallery – server render.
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

$tfv_a = wp_parse_args(
	$attributes,
	array(
		'images'        => array(),
		'layout'        => 'grid',
		'ratio'         => '4/3',
		'lightbox'      => true,
		'captions'      => 'none',
		'hover'         => 'zoom',
		'transition'    => 'slide',
		'showArrows'    => true,
		'showDots'      => true,
		'autoplay'      => false,
		'autoplayDelay' => 5000,
	)
);

$tfv_layout   = Render::enum( $tfv_a['layout'], array( 'grid', 'masonry', 'slider', 'carousel' ), 'grid' );
$tfv_captions = Render::enum( $tfv_a['captions'], array( 'none', 'below', 'overlay' ), 'none' );
$tfv_is_slide = in_array( $tfv_layout, array( 'slider', 'carousel' ), true );
$tfv_fade     = 'slider' === $tfv_layout && 'fade' === $tfv_a['transition'];
$tfv_ratio    = 'auto' === $tfv_a['ratio'] ? '' : Render::ratio( $tfv_a['ratio'], '4/3' );
if ( 'masonry' === $tfv_layout ) {
	$tfv_ratio = '';
} elseif ( $tfv_is_slide && '' === $tfv_ratio ) {
	$tfv_ratio = 'slider' === $tfv_layout ? '16/9' : '4/3';
}
$tfv_sizes = 'slider' === $tfv_layout ? '100vw' : '(max-width: 600px) 100vw, (max-width: 1024px) 50vw, 33vw';

// ----- Normalize images; silently skip deleted attachments without a URL -----
$tfv_images = array();
foreach ( is_array( $tfv_a['images'] ) ? array_slice( $tfv_a['images'], 0, 120 ) : array() as $tfv_image ) {
	if ( ! is_array( $tfv_image ) ) {
		continue;
	}
	$tfv_id  = isset( $tfv_image['id'] ) ? (int) $tfv_image['id'] : 0;
	$tfv_url = isset( $tfv_image['url'] ) && is_string( $tfv_image['url'] ) ? $tfv_image['url'] : '';
	$tfv_alt = isset( $tfv_image['alt'] ) && is_string( $tfv_image['alt'] ) ? $tfv_image['alt'] : '';
	if ( $tfv_id && wp_attachment_is_image( $tfv_id ) && '' === $tfv_alt ) {
		$tfv_alt = (string) get_post_meta( $tfv_id, '_wp_attachment_image_alt', true );
	}
	$tfv_html = Render::image(
		$tfv_id,
		$tfv_url,
		$tfv_alt,
		array(
			'size'  => 'slider' === $tfv_layout ? 'full' : 'large',
			'sizes' => $tfv_sizes,
			'lazy'  => count( $tfv_images ) > 0 || ! $tfv_is_slide,
		)
	);
	if ( '' === $tfv_html ) {
		continue;
	}
	$tfv_full     = Render::full_image( $tfv_id, $tfv_url );
	$tfv_images[] = array(
		'html'    => $tfv_html,
		'alt'     => $tfv_alt,
		'caption' => isset( $tfv_image['caption'] ) ? trim( wp_strip_all_tags( (string) $tfv_image['caption'] ) ) : '',
		'src'     => $tfv_full['src'],
	);
}

if ( ! $tfv_images ) {
	echo Render::editor_notice( __( 'Gallery: no images selected yet.', 'tfv-dynamic-studio' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$tfv_count    = count( $tfv_images );
$tfv_lightbox = (bool) $tfv_a['lightbox'];

if ( $tfv_lightbox ) {
	wp_enqueue_script_module( '@tfv-studio/gallery' );
}
if ( $tfv_is_slide ) {
	wp_enqueue_script_module( '@tfv-studio/slider' );
}

// ----- Items ---------------------------------------------------------------------
$tfv_items = '';
foreach ( $tfv_images as $tfv_index => $tfv_image ) {
	$tfv_frame_style = $tfv_ratio ? ' style="aspect-ratio:' . esc_attr( $tfv_ratio ) . '"' : '';
	if ( $tfv_lightbox ) {
		/* translators: 1: image number, 2: image description. */
		$tfv_label = trim( sprintf( __( 'Enlarge image %1$d: %2$s', 'tfv-dynamic-studio' ), $tfv_index + 1, $tfv_image['alt'] ), ': ' );
		$tfv_frame = sprintf(
			'<button type="button" class="tfv-gallery__frame"%1$s data-wp-context=\'tfv/gallery::{"i":%2$d}\' data-wp-on--click="tfv/gallery::actions.open" aria-haspopup="dialog" aria-label="%3$s">%4$s<span class="tfv-gallery__zoom" aria-hidden="true">%5$s</span></button>',
			$tfv_frame_style,
			$tfv_index,
			esc_attr( $tfv_label ),
			$tfv_image['html'],
			Render::icon( 'expand' )
		);
	} else {
		$tfv_frame = '<div class="tfv-gallery__frame"' . $tfv_frame_style . '>' . $tfv_image['html'] . '</div>';
	}
	$tfv_caption = ( 'none' !== $tfv_captions && '' !== $tfv_image['caption'] ) ? '<figcaption class="tfv-gallery__caption">' . esc_html( $tfv_image['caption'] ) . '</figcaption>' : '';
	$tfv_slide   = '';
	if ( $tfv_fade ) {
		$tfv_slide = ' data-wp-context=\'{"slide":' . $tfv_index . '}\' data-wp-class--is-active="state.isActiveSlide"';
	}
	$tfv_items .= '<figure class="tfv-gallery__item' . ( $tfv_fade && 0 === $tfv_index ? ' is-active' : '' ) . '"' . $tfv_slide . '>' . $tfv_frame . $tfv_caption . '</figure>';
}

// ----- Wrapper --------------------------------------------------------------------
$tfv_wrapper_args = array(
	'class' => Render::classes(
		array(
			'tfv-gallery',
			'tfv-gallery--' . $tfv_layout,
			'tfv-gallery--captions-' . $tfv_captions,
			'tfv-gallery--hover-' . Render::enum( $tfv_a['hover'], array( 'none', 'zoom' ), 'zoom' ),
		)
	),
	'style' => Render::style( Render::column_vars( $attributes, 3 ) ),
);
if ( $tfv_lightbox ) {
	$tfv_wrapper_args['data-wp-interactive'] = 'tfv/gallery';
	$tfv_wrapper_args['data-wp-context']     = wp_json_encode(
		array(
			'open'    => false,
			'current' => 0,
			'items'   => array_map(
				static function ( $image ) {
					return array(
						'src'     => $image['src'],
						'alt'     => $image['alt'],
						'caption' => $image['caption'],
					);
				},
				$tfv_images
			),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);
}

echo '<div ' . get_block_wrapper_attributes( $tfv_wrapper_args ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( $tfv_is_slide ) {
	printf(
		'<div class="tfv-slider%1$s"%2$s><div class="tfv-gallery__list tfv-slider__track" data-tfv-stagger-target%3$s>%4$s</div>%5$s</div>',
		$tfv_fade ? ' tfv-slider--fade' : '',
		Render::slider_attributes( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				'count'    => $tfv_count,
				'autoplay' => $tfv_a['autoplay'],
				'delay'    => $tfv_a['autoplayDelay'],
				'fade'     => $tfv_fade,
				'label'    => __( 'Image gallery', 'tfv-dynamic-studio' ),
			)
		),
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
} else {
	echo '<div class="tfv-gallery__list" data-tfv-stagger-target>' . $tfv_items . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

if ( $tfv_lightbox ) :
	?>
	<dialog class="tfv-lightbox" aria-label="<?php esc_attr_e( 'Image viewer', 'tfv-dynamic-studio' ); ?>" data-wp-on--close="actions.onClose" data-wp-on--keydown="actions.onKey" data-wp-on--click="actions.backdrop" data-wp-on--touchstart="actions.touchStart" data-wp-on--touchend="actions.touchEnd">
		<div class="tfv-lightbox__bar">
			<span class="tfv-lightbox__counter" data-wp-text="state.counter" aria-live="polite"></span>
			<button type="button" class="tfv-lightbox__button" data-wp-on--click="actions.fullscreen" aria-label="<?php esc_attr_e( 'Toggle fullscreen', 'tfv-dynamic-studio' ); ?>"><?php echo Render::icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button type="button" class="tfv-lightbox__button" data-wp-on--click="actions.close" aria-label="<?php esc_attr_e( 'Close image viewer', 'tfv-dynamic-studio' ); ?>"><?php echo Render::icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
		<figure class="tfv-lightbox__figure">
			<img data-wp-bind--src="state.currentSrc" data-wp-bind--alt="state.currentAlt" alt="">
			<figcaption data-wp-text="state.currentCaption" data-wp-bind--hidden="state.noCaption"></figcaption>
		</figure>
		<?php if ( $tfv_count > 1 ) : ?>
			<button type="button" class="tfv-lightbox__button tfv-lightbox__nav tfv-lightbox__nav--prev" data-wp-on--click="actions.prev" aria-label="<?php esc_attr_e( 'Previous image', 'tfv-dynamic-studio' ); ?>"><?php echo Render::icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button type="button" class="tfv-lightbox__button tfv-lightbox__nav tfv-lightbox__nav--next" data-wp-on--click="actions.next" aria-label="<?php esc_attr_e( 'Next image', 'tfv-dynamic-studio' ); ?>"><?php echo Render::icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<?php endif; ?>
	</dialog>
	<?php
endif;

echo '</div>';
