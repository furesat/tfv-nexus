<?php
/**
 * Design library: block pattern categories, patterns and block styles.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Patterns are native WordPress block patterns:
 *
 * - Inserted from the inserter they are independent copies (every instance
 *   can be edited separately).
 * - Any inserted section can be turned into a synced pattern with the
 *   editor's own "Create pattern" action when it should stay linked across
 *   pages (e.g. a call to action or footer).
 */
final class Patterns {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 12 );
	}

	/**
	 * Pattern categories (slug => label).
	 *
	 * @return array
	 */
	public static function categories() {
		return array(
			'tfv-pages'        => __( 'TFV · Full pages', 'tfv-dynamic-studio' ),
			'tfv-hero'         => __( 'TFV · Hero', 'tfv-dynamic-studio' ),
			'tfv-about'        => __( 'TFV · About', 'tfv-dynamic-studio' ),
			'tfv-services'     => __( 'TFV · Services', 'tfv-dynamic-studio' ),
			'tfv-tours'        => __( 'TFV · Tour cards', 'tfv-dynamic-studio' ),
			'tfv-rooms'        => __( 'TFV · Room listings', 'tfv-dynamic-studio' ),
			'tfv-gallery'      => __( 'TFV · Galleries', 'tfv-dynamic-studio' ),
			'tfv-testimonials' => __( 'TFV · Testimonials', 'tfv-dynamic-studio' ),
			'tfv-stats'        => __( 'TFV · Statistics', 'tfv-dynamic-studio' ),
			'tfv-pricing'      => __( 'TFV · Pricing', 'tfv-dynamic-studio' ),
			'tfv-faq'          => __( 'TFV · FAQ', 'tfv-dynamic-studio' ),
			'tfv-contact'      => __( 'TFV · Contact', 'tfv-dynamic-studio' ),
			'tfv-cta'          => __( 'TFV · Call to action', 'tfv-dynamic-studio' ),
			'tfv-footer'       => __( 'TFV · Footer', 'tfv-dynamic-studio' ),
		);
	}

	/**
	 * All library patterns keyed by short slug.
	 *
	 * @return array
	 */
	public static function library() {
		static $library = null;
		if ( null === $library ) {
			/**
			 * Filters the design library patterns.
			 *
			 * @param array $patterns Patterns keyed by slug (without the `tfv/` prefix).
			 */
			$library = apply_filters( 'tfv_studio_patterns', require TFV_STUDIO_DIR . 'patterns/library.php' );
		}
		return $library;
	}

	/**
	 * Registers block styles, categories and patterns.
	 */
	public static function register() {
		if ( ! wp_style_is( 'tfv-studio-base', 'registered' ) ) {
			return;
		}

		$styles = array(
			'core/group'     => array(
				'tfv-section'        => __( 'TFV Section', 'tfv-dynamic-studio' ),
				'tfv-section-alt'    => __( 'TFV Section (tinted)', 'tfv-dynamic-studio' ),
				'tfv-section-dark'   => __( 'TFV Section (dark)', 'tfv-dynamic-studio' ),
				'tfv-section-accent' => __( 'TFV Section (accent)', 'tfv-dynamic-studio' ),
				'tfv-stat'           => __( 'TFV Key figure', 'tfv-dynamic-studio' ),
				'tfv-price-card'     => __( 'TFV Price card', 'tfv-dynamic-studio' ),
			),
			'core/paragraph' => array(
				'tfv-eyebrow' => __( 'TFV Eyebrow', 'tfv-dynamic-studio' ),
				'tfv-lead'    => __( 'TFV Lead', 'tfv-dynamic-studio' ),
			),
			'core/heading'   => array(
				'tfv-display' => __( 'TFV Display', 'tfv-dynamic-studio' ),
			),
			'core/image'     => array(
				'tfv-frame' => __( 'TFV Frame', 'tfv-dynamic-studio' ),
			),
			'core/details'   => array(
				'tfv-faq' => __( 'TFV FAQ', 'tfv-dynamic-studio' ),
			),
		);
		foreach ( $styles as $block => $block_styles ) {
			foreach ( $block_styles as $name => $label ) {
				register_block_style(
					$block,
					array(
						'name'         => $name,
						'label'        => $label,
						// Loaded on demand, only on pages that use the style.
						'style_handle' => 'tfv-studio-base',
					)
				);
			}
		}

		foreach ( self::categories() as $slug => $label ) {
			register_block_pattern_category( $slug, array( 'label' => $label ) );
		}

		foreach ( self::library() as $slug => $pattern ) {
			$args = array(
				'title'         => $pattern['title'],
				'description'   => isset( $pattern['description'] ) ? $pattern['description'] : '',
				'categories'    => $pattern['categories'],
				'keywords'      => array( 'tfv' ),
				'content'       => $pattern['content'],
				'viewportWidth' => 1440,
			);
			if ( ! empty( $pattern['page'] ) ) {
				// Offer full pages as starter content when a new page is created.
				$args['blockTypes'] = array( 'core/post-content' );
				$args['postTypes']  = array( 'page' );
			}
			register_block_pattern( 'tfv/' . $slug, $args );
		}
	}
}
