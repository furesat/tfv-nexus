<?php
/**
 * Theme Builder: header and footer designs, page templates and tools to apply them.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

/**
 * Everything is native Site Editor content built from core blocks, so the
 * customer edits it under Appearance → Editor without TFV:
 * - Header and footer designs are block patterns for the header/footer
 *   template-part areas (shown in the Site Editor's "Replace" panel).
 * - Page templates are registered plugin templates the customer can pick in
 *   the page sidebar and customize in the Site Editor.
 * - apply_part() writes a database override of the theme's header/footer,
 *   keeping a backup for restore_part().
 */
final class Theme_Builder {

	const BACKUP = 'tfv_studio_theme_parts_backup';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_patterns' ), 13 );
		add_action( 'init', array( __CLASS__, 'register_templates' ), 13 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'template_styles' ), 20 );
	}

	/**
	 * Full-bleed templates: no theme gap between header, content and footer,
	 * so a hero sits directly under the header.
	 */
	public static function template_styles() {
		if ( wp_style_is( 'global-styles', 'enqueued' ) ) {
			// A sticky group inside the header part only sticks within the part's
			// own wrapper; make the wrapper sticky instead.
			wp_add_inline_style( 'global-styles', '.page-template-tfv-landing .wp-site-blocks>*+*,.page-template-tfv-canvas .wp-site-blocks>*+*{margin-block-start:0}.wp-site-blocks>header.wp-block-template-part:has(>.is-position-sticky){position:sticky;top:var(--wp-admin--admin-bar--height,0px);z-index:100}.wp-site-blocks>header.wp-block-template-part>.is-position-sticky{position:static}' );
		}
	}

	/**
	 * Palette-aware color attributes for a group.
	 *
	 * @param string $background Palette slug.
	 * @param string $text Palette slug.
	 * @return array{0: array, 1: string[]} Attributes and classes.
	 */
	private static function colors( $background, $text ) {
		$attrs   = array();
		$classes = array();
		if ( $text ) {
			$attrs['textColor'] = $text;
			$classes[]          = 'has-' . $text . '-color';
			$classes[]          = 'has-text-color';
		}
		if ( $background ) {
			$attrs['backgroundColor'] = $background;
			$classes[]                = 'has-' . $background . '-background-color';
			$classes[]                = 'has-background';
		}
		return array( $attrs, $classes );
	}

	/**
	 * A group with palette colors, padding and a layout.
	 *
	 * @param string $inner Inner markup.
	 * @param array  $args { tag, background, text, layout, padding (top/bottom px), align, class, sticky }.
	 * @return string
	 */
	public static function box( $inner, $args = array() ) {
		$args                    = wp_parse_args(
			$args,
			array(
				'tag'        => 'div',
				'background' => '',
				'text'       => '',
				'layout'     => array( 'type' => 'constrained' ),
				'padding'    => '',
				'align'      => '',
				'class'      => '',
				'sticky'     => false,
			)
		);
		list( $attrs, $classes ) = self::colors( $args['background'], $args['text'] );
		$style                   = '';
		$block                   = array();
		if ( 'div' !== $args['tag'] ) {
			$block['tagName'] = $args['tag'];
		}
		if ( $args['align'] ) {
			$block['align'] = $args['align'];
			$classes[]      = 'align' . $args['align'];
		}
		if ( $args['class'] ) {
			$block['className'] = $args['class'];
			$classes[]          = $args['class'];
		}
		$block  += $attrs;
		$spacing = array();
		if ( $args['padding'] ) {
			$spacing['padding'] = array(
				'top'    => $args['padding'],
				'bottom' => $args['padding'],
			);
			$style              = 'padding-top:' . $args['padding'] . ';padding-bottom:' . $args['padding'];
		}
		if ( $spacing || $args['sticky'] ) {
			$block['style'] = array();
			if ( $spacing ) {
				$block['style']['spacing'] = $spacing;
			}
			if ( $args['sticky'] ) {
				$block['style']['position'] = array(
					'type' => 'sticky',
					'top'  => '0px',
				);
			}
		}
		$block['layout'] = $args['layout'];
		array_unshift( $classes, 'wp-block-group' );
		return M::block(
			'group',
			$block,
			sprintf( '<%1$s class="%2$s"%3$s>%4$s</%1$s>', $args['tag'], esc_attr( implode( ' ', array_filter( $classes ) ) ), $style ? ' style="' . esc_attr( $style ) . '"' : '', $inner )
		);
	}

	/**
	 * Flex row.
	 *
	 * @param string $inner Inner markup.
	 * @param string $justify left, center, right or space-between.
	 * @param bool   $wrap Allow wrapping.
	 * @param string $align Optional wide alignment for top-level rows.
	 * @return string
	 */
	private static function row( $inner, $justify = 'space-between', $wrap = true, $align = '' ) {
		$layout = array(
			'type'           => 'flex',
			'justifyContent' => $justify,
		);
		if ( ! $wrap ) {
			$layout['flexWrap'] = 'nowrap';
		}
		return self::box(
			$inner,
			array(
				'layout' => $layout,
				'align'  => $align,
			)
		);
	}

	/**
	 * Site logo plus title.
	 *
	 * @return string
	 */
	private static function brand() {
		return self::row( M::block( 'site-logo', array( 'width' => 120 ) ) . M::block( 'site-title', array( 'level' => 0 ) ), 'left', false );
	}

	/**
	 * Main navigation. Without a ref WordPress shows the site's menu (or the
	 * page list), and the customer picks or edits the menu in the block.
	 *
	 * @param string $justify Alignment.
	 * @param string $orientation horizontal or vertical.
	 * @param string $overlay mobile or never.
	 * @return string
	 */
	private static function nav( $justify = 'right', $orientation = 'horizontal', $overlay = 'mobile' ) {
		$layout = array(
			'type'           => 'flex',
			'justifyContent' => $justify,
		);
		if ( 'vertical' === $orientation ) {
			$layout['orientation'] = 'vertical';
		}
		return M::block(
			'navigation',
			array(
				'overlayMenu' => $overlay,
				'layout'      => $layout,
			)
		);
	}

	/**
	 * Social icons.
	 *
	 * @return string
	 */
	private static function social() {
		$links = '';
		foreach ( array( 'instagram', 'facebook', 'youtube' ) as $service ) {
			$links .= M::block(
				'social-link',
				array(
					'url'     => '#',
					'service' => $service,
				)
			);
		}
		return M::block( 'social-links', array( 'className' => 'is-style-logos-only' ), '<ul class="wp-block-social-links is-style-logos-only">' . $links . '</ul>' );
	}

	/**
	 * Brand-centred header: notice line, three-part bar (menu button, logo
	 * and wordmark, one action) and a second, centred menu row. Core blocks
	 * only; sizes and spacing are block settings the customer can change.
	 *
	 * @return string
	 */
	private static function brand_center() {
		$small  = array(
			'typography' => array(
				'fontSize'      => '12px',
				'letterSpacing' => '0.08em',
			),
		);
		$notice = self::box(
			M::block(
				'paragraph',
				array(
					'align' => 'center',
					'style' => $small,
				),
				'<p class="has-text-align-center" style="font-size:12px;letter-spacing:0.08em">' . esc_html__( 'Notice line – e.g. opening hours or a short note', 'tfv-dynamic-studio' ) . '</p>'
			),
			array(
				'background' => 'tfv-primary',
				'text'       => 'tfv-on-primary',
				'padding'    => '6px',
				'align'      => 'full',
			)
		);
		$menu   = M::block(
			'navigation',
			array(
				'overlayMenu' => 'always',
				'hasIcon'     => false,
				'layout'      => array(
					'type'           => 'flex',
					'justifyContent' => 'left',
				),
			)
		);
		$mark   = M::block( 'site-logo', array( 'width' => 44 ) ) . M::block(
			'site-title',
			array(
				'level'     => 0,
				'textAlign' => 'center',
				'style'     => array(
					'typography' => array(
						'fontSize'      => '24px',
						'fontWeight'    => '700',
						'letterSpacing' => '0.3em',
						'textTransform' => 'uppercase',
					),
				),
			)
		);
		$center = self::box(
			$mark,
			array(
				'layout' => array(
					'type'           => 'flex',
					'orientation'    => 'vertical',
					'justifyContent' => 'center',
				),
			)
		);
		$action = M::block(
			'paragraph',
			array(
				'align' => 'right',
				'style' => array( 'typography' => array( 'fontSize' => '14px' ) ),
			),
			'<p class="has-text-align-right" style="font-size:14px"><a href="#kontakt">' . esc_html__( 'Contact', 'tfv-dynamic-studio' ) . '</a></p>'
		);
		$bar    = self::box(
			self::row( $menu, 'left', false ) . $center . self::row( $action, 'right', false ),
			array(
				'layout' => array(
					'type'        => 'grid',
					'columnCount' => 3,
				),
				'align'  => 'wide',
			)
		);
		$second = M::block(
			'navigation',
			array(
				'overlayMenu' => 'never',
				'style'       => array( 'typography' => array( 'fontSize' => '14px' ) ),
				'layout'      => array(
					'type'           => 'flex',
					'justifyContent' => 'center',
				),
			)
		);
		$main   = self::box(
			$bar . self::row( $second, 'center', true, 'wide' ),
			array(
				'background' => 'tfv-surface',
				'text'       => 'tfv-ink',
				'padding'    => '14px',
				'align'      => 'full',
			)
		);
		return self::box(
			$notice . $main,
			array(
				'align'  => 'full',
				'sticky' => true,
				'layout' => array( 'type' => 'default' ),
			)
		);
	}

	/**
	 * Header designs.
	 *
	 * @return array slug => { title, description, content }
	 */
	public static function headers() {
		$cta = M::buttons(
			array(
				array(
					'text' => 'Anfragen',
					'url'  => '#anfrage',
				),
			)
		);

		$headers = array(
			'header-classic'      => array(
				'title'       => __( 'Header – Classic (logo left, menu and button right)', 'tfv-dynamic-studio' ),
				'description' => __( 'Light bar with logo, site title, main menu and a call-to-action button.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( self::brand() . self::row( self::nav() . $cta, 'right' ), 'space-between', true, 'wide' ),
					array(
						'background' => 'tfv-surface',
						'text'       => 'tfv-ink',
						'padding'    => '18px',
						'align'      => 'full',
					)
				),
			),
			'header-sticky-dark'  => array(
				'title'       => __( 'Header – Dark and sticky', 'tfv-dynamic-studio' ),
				'description' => __( 'Dark bar that stays at the top while scrolling.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( self::brand() . self::row( self::nav() . $cta, 'right' ), 'space-between', true, 'wide' ),
					array(
						'background' => 'tfv-ink',
						'text'       => 'tfv-surface',
						'padding'    => '14px',
						'align'      => 'full',
						'sticky'     => true,
					)
				),
			),
			'header-centered'     => array(
				'title'       => __( 'Header – Centered logo, menu below', 'tfv-dynamic-studio' ),
				'description' => __( 'Editorial header for hotels and boutiques.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( M::block( 'site-logo', array( 'width' => 150 ) ), 'center' ) . self::row(
						M::block(
							'site-title',
							array(
								'level'     => 0,
								'textAlign' => 'center',
							)
						),
						'center'
					) . self::row( self::nav( 'center' ), 'center' ),
					array(
						'background' => 'tfv-surface',
						'text'       => 'tfv-ink',
						'padding'    => '22px',
						'align'      => 'full',
					)
				),
			),
			'header-topbar'       => array(
				'title'       => __( 'Header – With contact top bar', 'tfv-dynamic-studio' ),
				'description' => __( 'Accent top bar with phone, e-mail and social icons above the main bar.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( M::paragraph( 'Telefon +49 000 000 000 · info@example.com' ) . self::social(), 'space-between', true, 'wide' ),
					array(
						'background' => 'tfv-primary',
						'text'       => 'tfv-on-primary',
						'padding'    => '6px',
						'align'      => 'full',
					)
				) . self::box(
					self::row( self::brand() . self::row( self::nav() . $cta, 'right' ), 'space-between', true, 'wide' ),
					array(
						'background' => 'tfv-surface',
						'text'       => 'tfv-ink',
						'padding'    => '16px',
						'align'      => 'full',
					)
				),
			),
			'header-brand-center' => array(
				'title'       => __( 'Header – Brand in the centre, menu button, second menu row', 'tfv-dynamic-studio' ),
				'description' => __( 'Premium brand header as on car and fashion sites: notice line, menu button on the left, logo and wordmark in the centre, one action on the right, a centred menu row below. Stays at the top while scrolling.', 'tfv-dynamic-studio' ),
				'content'     => self::brand_center(),
			),
			'header-minimal'      => array(
				'title'       => __( 'Header – Minimal (title and menu)', 'tfv-dynamic-studio' ),
				'description' => __( 'Plain site title with an inline menu.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( M::block( 'site-title', array( 'level' => 0 ) ) . self::nav(), 'space-between', true, 'wide' ),
					array(
						'padding' => '20px',
						'align'   => 'full',
					)
				),
			),
		);
		return apply_filters( 'tfv_studio_theme_headers', $headers );
	}

	/**
	 * Footer designs.
	 *
	 * @return array slug => { title, description, content }
	 */
	public static function footers() {
		$legal = M::paragraph( '© ' . gmdate( 'Y' ) . ' Ihr Unternehmen · <a href="/impressum/">Impressum</a> · <a href="/datenschutz/">Datenschutz</a>' );
		$cols  = M::columns(
			array(
				array(
					'width'   => '40%',
					'content' => M::block( 'site-logo', array( 'width' => 110 ) ) . M::paragraph( 'Ein Satz, der Ihr Angebot auf den Punkt bringt.' ) . self::social(),
				),
				array(
					'width'   => '30%',
					'content' => M::heading( 'Entdecken', 3 ) . self::nav( 'left', 'vertical', 'never' ),
				),
				array(
					'width'   => '30%',
					'content' => M::heading( 'Kontakt', 3 ) . M::paragraph( 'Straße und Hausnummer<br>PLZ Ort<br>Telefon · E-Mail' ),
				),
			)
		);

		$footers = array(
			'footer-columns-dark' => array(
				'title'       => __( 'Footer – Three columns on dark', 'tfv-dynamic-studio' ),
				'description' => __( 'Logo and claim, menu, contact details and a legal line.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					$cols . M::block( 'separator', array(), '<hr class="wp-block-separator has-alpha-channel-opacity"/>' ) . $legal,
					array(
						'tag'        => 'footer',
						'background' => 'tfv-ink',
						'text'       => 'tfv-surface',
						'padding'    => '56px',
						'align'      => 'full',
					)
				),
			),
			'footer-cta'          => array(
				'title'       => __( 'Footer – Call to action band and columns', 'tfv-dynamic-studio' ),
				'description' => __( 'Accent band with a question and button, then columns and legal line.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row(
						M::heading( 'Bereit für Ihren Aufenthalt?', 2 ) . M::buttons(
							array(
								array(
									'text' => 'Jetzt anfragen',
									'url'  => '#anfrage',
								),
							)
						),
						'space-between',
						true,
						'wide'
					),
					array(
						'background' => 'tfv-primary',
						'text'       => 'tfv-on-primary',
						'padding'    => '40px',
						'align'      => 'full',
					)
				) . self::box(
					$cols . $legal,
					array(
						'tag'        => 'footer',
						'background' => 'tfv-surface-alt',
						'text'       => 'tfv-ink',
						'padding'    => '48px',
						'align'      => 'full',
					)
				),
			),
			'footer-centered'     => array(
				'title'       => __( 'Footer – Centered', 'tfv-dynamic-studio' ),
				'description' => __( 'Logo, menu, social icons and legal line, centered.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( M::block( 'site-logo', array( 'width' => 110 ) ), 'center' ) . self::row( self::nav( 'center', 'horizontal', 'never' ), 'center' ) . self::row( self::social(), 'center' ) . self::row( $legal, 'center' ),
					array(
						'tag'        => 'footer',
						'background' => 'tfv-surface-alt',
						'text'       => 'tfv-ink',
						'padding'    => '48px',
						'align'      => 'full',
					)
				),
			),
			'footer-minimal'      => array(
				'title'       => __( 'Footer – Minimal line', 'tfv-dynamic-studio' ),
				'description' => __( 'One row with legal line and social icons.', 'tfv-dynamic-studio' ),
				'content'     => self::box(
					self::row( $legal . self::social(), 'space-between', true, 'wide' ),
					array(
						'tag'     => 'footer',
						'padding' => '24px',
						'align'   => 'full',
					)
				),
			),
		);
		return apply_filters( 'tfv_studio_theme_footers', $footers );
	}

	/**
	 * Page templates offered by the plugin.
	 *
	 * @return array slug => { title, description, content }
	 */
	public static function templates() {
		$header = M::block(
			'template-part',
			array(
				'slug'    => 'header',
				'area'    => 'header',
				'tagName' => 'header',
			)
		);
		$footer = M::block(
			'template-part',
			array(
				'slug'    => 'footer',
				'area'    => 'footer',
				'tagName' => 'footer',
			)
		);
		$main   = static function ( $inner, $layout = 'constrained' ) {
			return M::group(
				$inner,
				array(
					'tag'    => 'main',
					'layout' => array( 'type' => $layout ),
				)
			);
		};
		return array(
			'tfv-landing' => array(
				'title'       => __( 'TFV Landing page (full width, no title)', 'tfv-dynamic-studio' ),
				'description' => __( 'Header, full-width content built from sections, footer. For home and landing pages.', 'tfv-dynamic-studio' ),
				'content'     => $header . $main( M::block( 'post-content', array( 'layout' => array( 'type' => 'default' ) ) ), 'default' ) . $footer,
			),
			'tfv-page'    => array(
				'title'       => __( 'TFV Content page (title and text)', 'tfv-dynamic-studio' ),
				'description' => __( 'Header, page title, readable text width, footer. For about, legal and FAQ pages.', 'tfv-dynamic-studio' ),
				'content'     => $header . $main( M::block( 'post-title', array( 'level' => 1 ) ) . M::block( 'post-content', array( 'layout' => array( 'type' => 'constrained' ) ) ) ) . $footer,
			),
			'tfv-detail'  => array(
				'title'       => __( 'TFV Detail page (featured image, title, content)', 'tfv-dynamic-studio' ),
				'description' => __( 'Header, large featured image, title, content, footer. For tours, rooms and offers.', 'tfv-dynamic-studio' ),
				'content'     => $header . $main( M::block( 'post-featured-image', array( 'align' => 'wide' ) ) . M::block( 'post-title', array( 'level' => 1 ) ) . M::block( 'post-content', array( 'layout' => array( 'type' => 'constrained' ) ) ) ) . $footer,
			),
			'tfv-canvas'  => array(
				'title'       => __( 'TFV Blank canvas (no header or footer)', 'tfv-dynamic-studio' ),
				'description' => __( 'Only the page content. For campaign pages and coming-soon screens.', 'tfv-dynamic-studio' ),
				'content'     => $main( M::block( 'post-content', array( 'layout' => array( 'type' => 'default' ) ) ), 'default' ),
			),
		);
	}

	/**
	 * Registers header/footer patterns for the Site Editor.
	 */
	public static function register_patterns() {
		register_block_pattern_category( 'tfv-theme', array( 'label' => __( 'TFV · Header & footer', 'tfv-dynamic-studio' ) ) );
		foreach ( array(
			'header' => self::headers(),
			'footer' => self::footers(),
		) as $area => $designs ) {
			foreach ( $designs as $slug => $design ) {
				register_block_pattern(
					'tfv/' . $slug,
					array(
						'title'         => $design['title'],
						'description'   => $design['description'],
						'categories'    => array( $area, 'tfv-theme' ),
						'blockTypes'    => array( 'core/template-part/' . $area ),
						'keywords'      => array( 'tfv', $area ),
						'content'       => $design['content'],
						'viewportWidth' => 1440,
					)
				);
			}
		}
	}

	/**
	 * Registers the page templates (WordPress 6.7+ and a block theme).
	 */
	public static function register_templates() {
		if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme() ) {
			return;
		}
		foreach ( self::templates() as $slug => $template ) {
			register_block_template(
				'tfv-dynamic-studio//' . $slug,
				array(
					'title'       => $template['title'],
					'description' => $template['description'],
					'content'     => $template['content'],
					'post_types'  => array( 'page', 'post', 'tfv_tour', 'tfv_room', 'tfv_offer' ),
				)
			);
		}
	}

	/**
	 * Designs, current parts and templates, for tools and the admin page.
	 *
	 * @return array
	 */
	public static function inventory() {
		$list  = static function ( $designs ) {
			$out = array();
			foreach ( $designs as $slug => $design ) {
				$out[] = array(
					'design'      => $slug,
					'title'       => $design['title'],
					'description' => $design['description'],
				);
			}
			return $out;
		};
		$parts = array();
		if ( wp_is_block_theme() ) {
			foreach ( array( 'header', 'footer' ) as $area ) {
				$part           = get_block_template( get_stylesheet() . '//' . $area, 'wp_template_part' );
				$parts[ $area ] = array(
					'exists'     => (bool) $part,
					'customized' => $part && ! empty( $part->wp_id ),
					'restorable' => isset( self::backups()[ $area ] ),
				);
			}
		}
		$templates = array();
		foreach ( self::templates() as $slug => $template ) {
			$templates[] = array(
				'template'    => $slug,
				'title'       => $template['title'],
				'description' => $template['description'],
			);
		}
		return array(
			'block_theme' => wp_is_block_theme(),
			'theme'       => get_stylesheet(),
			'headers'     => $list( self::headers() ),
			'footers'     => $list( self::footers() ),
			'parts'       => $parts,
			'templates'   => $templates,
		);
	}

	/**
	 * Saved backups.
	 *
	 * @return array
	 */
	private static function backups() {
		$saved = get_option( self::BACKUP, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Apply a header or footer design to the active theme's template part.
	 *
	 * @param string $area header or footer.
	 * @param string $design Design slug.
	 * @param int    $menu Optional wp_navigation ID for the navigation blocks.
	 * @return array|\WP_Error
	 */
	public static function apply_part( $area, $design, $menu = 0 ) {
		$designs = 'footer' === $area ? self::footers() : ( 'header' === $area ? self::headers() : array() );
		if ( ! isset( $designs[ $design ] ) ) {
			return new \WP_Error( 'tfv_unknown_design', __( 'Unknown design. Call list-theme-parts for valid designs.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$result = self::apply_markup( $area, $designs[ $design ]['content'], $menu );
		if ( ! is_wp_error( $result ) ) {
			$result['design']  = $design;
			$result['summary'] = ucfirst( $area ) . ' design applied: ' . $design;
		}
		return $result;
	}

	/**
	 * Write any block markup as the header or footer (backup kept).
	 *
	 * @param string $area header or footer.
	 * @param string $markup Block markup.
	 * @param int    $menu Optional wp_navigation ID for the navigation blocks.
	 * @return array|\WP_Error
	 */
	public static function apply_markup( $area, $markup, $menu = 0 ) {
		if ( ! wp_is_block_theme() ) {
			return new \WP_Error( 'tfv_not_block_theme', __( 'Header and footer designs need a block theme.', 'tfv-dynamic-studio' ), array( 'status' => 409 ) );
		}
		if ( ! in_array( $area, array( 'header', 'footer' ), true ) ) {
			return new \WP_Error( 'tfv_bad_area', __( 'area must be header or footer.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$theme   = get_stylesheet();
		$current = get_block_template( $theme . '//' . $area, 'wp_template_part' );
		$post    = $current && ! empty( $current->wp_id ) ? get_post( (int) $current->wp_id ) : null;
		$backups = self::backups();
		if ( ! isset( $backups[ $area ] ) ) {
			$backups[ $area ] = array(
				'post_id' => $post ? (int) $post->ID : 0,
				'content' => $post ? $post->post_content : null,
			);
			update_option( self::BACKUP, $backups, false );
		}
		$content = $markup;
		if ( $menu && 'wp_navigation' === get_post_type( $menu ) ) {
			$content = self::with_menu( parse_blocks( $content ), (int) $menu );
		}
		$data = array(
			'post_type'    => 'wp_template_part',
			'post_status'  => 'publish',
			'post_title'   => ucfirst( $area ),
			'post_content' => $content,
		);
		if ( $post ) {
			$data['ID'] = (int) $post->ID;
		} else {
			$data['post_name'] = $area;
		}
		$id = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		wp_set_object_terms( $id, $theme, 'wp_theme' );
		wp_set_object_terms( $id, $area, 'wp_template_part_area' );
		return array(
			'summary'  => ucfirst( $area ) . ' updated',
			'area'     => $area,
			'post_id'  => (int) $id,
			'edit_url' => admin_url( 'site-editor.php?postType=wp_template_part&postId=' . rawurlencode( $theme . '//' . $area ) . '&canvas=edit' ),
		);
	}

	/**
	 * Point every navigation block to one menu.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param int   $menu Menu ID.
	 * @return string Serialized blocks.
	 */
	private static function with_menu( $blocks, $menu ) {
		$walk = static function ( $blocks ) use ( &$walk, $menu ) {
			foreach ( $blocks as &$block ) {
				if ( 'core/navigation' === $block['blockName'] ) {
					$block['attrs']['ref'] = $menu;
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$block['innerBlocks'] = $walk( $block['innerBlocks'] );
				}
			}
			unset( $block );
			return $blocks;
		};
		return serialize_blocks( $walk( $blocks ) );
	}

	/**
	 * Restore the header or footer from before the first apply_part().
	 *
	 * @param string $area header or footer.
	 * @return array|\WP_Error
	 */
	public static function restore_part( $area ) {
		$backups = self::backups();
		if ( ! isset( $backups[ $area ] ) ) {
			return new \WP_Error( 'tfv_no_backup', __( 'Nothing to restore for this area.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$backup  = $backups[ $area ];
		$current = get_block_template( get_stylesheet() . '//' . $area, 'wp_template_part' );
		$post_id = $current && ! empty( $current->wp_id ) ? (int) $current->wp_id : 0;
		if ( null === $backup['content'] ) {
			if ( $post_id ) {
				wp_delete_post( $post_id, true );
			}
		} elseif ( $post_id ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post_id,
						'post_content' => $backup['content'],
					)
				)
			);
		}
		unset( $backups[ $area ] );
		update_option( self::BACKUP, $backups, false );
		return array(
			'summary' => ucfirst( $area ) . ' restored',
			'area'    => $area,
		);
	}

	/**
	 * Assign a page template.
	 *
	 * @param int    $post_id Page.
	 * @param string $template Template slug ('' or default for the theme default).
	 * @return array|\WP_Error
	 */
	public static function set_template( $post_id, $template ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'tfv_unknown_post', __( 'Unknown page.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$template = sanitize_title( $template );
		if ( '' === $template || 'default' === $template ) {
			delete_post_meta( $post->ID, '_wp_page_template' );
		} else {
			$valid = wp_get_theme()->get_page_templates( $post, $post->post_type );
			if ( ! isset( $valid[ $template ] ) ) {
				return new \WP_Error( 'tfv_unknown_template', __( 'Template not available. Valid: ', 'tfv-dynamic-studio' ) . implode( ', ', array_keys( $valid ) ), array( 'status' => 400 ) );
			}
			update_post_meta( $post->ID, '_wp_page_template', $template );
		}
		return array(
			'summary'  => 'Template set: ' . ( $template ? $template : 'default' ),
			'post_id'  => (int) $post->ID,
			'template' => $template ? $template : 'default',
		);
	}
}
