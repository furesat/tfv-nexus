<?php
/**
 * WordPress admin interface.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Admin;

use TFV\Studio\Abilities;
use TFV\Studio\Audit_Log;
use TFV\Studio\Collections;
use TFV\Studio\Component_Styles;
use TFV\Studio\Demo;
use TFV\Studio\Design_System;
use TFV\Studio\Patterns;
use TFV\Studio\Settings;
use TFV\Studio\Site_Kits;
use TFV\Studio\Skills;
use TFV\Studio\Kit_Preview;
use TFV\Studio\Theme_Builder;
use TFV\Studio\Theme_Export;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu and pages. Every state-changing action goes through
 * admin-post.php with a nonce and a capability check.
 */
final class Admin {

	const SLUG = 'tfv-studio';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'late_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_tfv_studio_design', array( __CLASS__, 'handle_design' ) );
		add_action( 'admin_post_tfv_studio_demo', array( __CLASS__, 'handle_demo' ) );
		add_action( 'admin_post_tfv_export_theme', array( __CLASS__, 'handle_export_theme' ) );
		add_action( 'admin_post_tfv_studio_clear_log', array( __CLASS__, 'handle_clear_log' ) );
		add_action( 'admin_post_tfv_studio_skills', array( __CLASS__, 'handle_skills' ) );
		add_filter( 'parent_file', array( __CLASS__, 'highlight_menu' ) );
		add_filter( 'plugin_action_links_' . \TFV\Studio\Plugin::basename(), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Top-level menu and first pages (before the collections attach themselves).
	 */
	public static function menu() {
		add_menu_page(
			__( 'TFV Studio', 'tfv-dynamic-studio' ),
			__( 'TFV Studio', 'tfv-dynamic-studio' ),
			'edit_posts',
			self::SLUG,
			array( __CLASS__, 'page_overview' ),
			'dashicons-art',
			26
		);
		add_submenu_page( self::SLUG, __( 'Overview', 'tfv-dynamic-studio' ), __( 'Overview', 'tfv-dynamic-studio' ), 'edit_posts', self::SLUG, array( __CLASS__, 'page_overview' ) );
		add_submenu_page( self::SLUG, __( 'Design', 'tfv-dynamic-studio' ), __( 'Design', 'tfv-dynamic-studio' ), 'edit_theme_options', self::SLUG . '-design', array( __CLASS__, 'page_design' ) );
		add_submenu_page( self::SLUG, __( 'Library & Theme', 'tfv-dynamic-studio' ), __( 'Library & Theme', 'tfv-dynamic-studio' ), 'edit_theme_options', self::SLUG . '-library', array( __CLASS__, 'page_library' ) );
	}

	/**
	 * Pages listed after the collections.
	 */
	public static function late_menu() {
		if ( taxonomy_exists( Collections::TAXONOMY ) ) {
			add_submenu_page( self::SLUG, __( 'Categories', 'tfv-dynamic-studio' ), __( 'Categories', 'tfv-dynamic-studio' ), 'manage_categories', 'edit-tags.php?taxonomy=' . Collections::TAXONOMY );
		}
		add_submenu_page( self::SLUG, __( 'AI & MCP', 'tfv-dynamic-studio' ), __( 'AI & MCP', 'tfv-dynamic-studio' ), 'manage_options', self::SLUG . '-ai', array( __CLASS__, 'page_ai' ) );
		add_submenu_page( self::SLUG, __( 'Demo', 'tfv-dynamic-studio' ), __( 'Demo', 'tfv-dynamic-studio' ), 'manage_options', self::SLUG . '-demo', array( __CLASS__, 'page_demo' ) );
		add_submenu_page( self::SLUG, __( 'Settings', 'tfv-dynamic-studio' ), __( 'Settings', 'tfv-dynamic-studio' ), 'manage_options', self::SLUG . '-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Keeps the TFV Studio menu open on the categories screen.
	 *
	 * @param string $parent_file Parent file.
	 * @return string
	 */
	public static function highlight_menu( $parent_file ) {
		$screen = get_current_screen();
		if ( $screen && Collections::TAXONOMY === $screen->taxonomy ) {
			return self::SLUG;
		}
		return $parent_file;
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Open', 'tfv-dynamic-studio' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin stylesheet and bundled fonts for the preset previews.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'tfv-studio-admin', TFV_STUDIO_URL . 'assets/css/admin.css', array(), TFV_STUDIO_VERSION );
		if ( false !== strpos( $hook, '-design' ) ) {
			$css = '';
			foreach ( Design_System::fonts() as $key => $font ) {
				$css .= sprintf(
					'@font-face{font-family:"%1$s";font-weight:%2$s;font-display:swap;src:url("%3$s") format("woff2");}',
					$font['name'],
					$font['weight'],
					esc_url_raw( TFV_STUDIO_URL . 'assets/fonts/' . $key . '-latin-wght-normal.woff2' )
				);
			}
			wp_add_inline_style( 'tfv-studio-admin', $css );
		}
	}

	/**
	 * Page header with notices.
	 *
	 * @param string $title Title.
	 * @param string $lead  Intro text.
	 */
	private static function header( $title, $lead = '' ) {
		echo '<div class="wrap tfv-admin"><h1>' . esc_html( $title ) . '</h1>';
		if ( $lead ) {
			echo '<p class="tfv-admin__lead">' . esc_html( $lead ) . '</p>';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$notice  = isset( $_GET['tfv_notice'] ) ? sanitize_key( wp_unslash( $_GET['tfv_notice'] ) ) : '';
		$notices = array(
			'preset'           => array( 'success', __( 'Design preset applied. Your content was not changed.', 'tfv-dynamic-studio' ) ),
			'tokens'           => array( 'success', __( 'Design adjustments saved.', 'tfv-dynamic-studio' ) ),
			'reset'            => array( 'success', __( 'Adjustments reset to the preset.', 'tfv-dynamic-studio' ) ),
			'rollback'         => array( 'success', __( 'Previous design restored.', 'tfv-dynamic-studio' ) ),
			'no_history'       => array( 'warning', __( 'There is no earlier design state to restore.', 'tfv-dynamic-studio' ) ),
			'demo_in'          => array( 'success', __( 'Demo installed.', 'tfv-dynamic-studio' ) ),
			'demo_out'         => array( 'success', __( 'Demo content removed.', 'tfv-dynamic-studio' ) ),
			'demo_error'       => array( 'error', __( 'The demo could not be installed.', 'tfv-dynamic-studio' ) ),
			'log_cleared'      => array( 'success', __( 'Activity log cleared.', 'tfv-dynamic-studio' ) ),
			'invalid_color'    => array( 'error', __( 'No valid values were submitted.', 'tfv-dynamic-studio' ) ),
			'preset_saved'     => array( 'success', __( 'Your design was saved as a preset.', 'tfv-dynamic-studio' ) ),
			'preset_gone'      => array( 'success', __( 'Preset deleted.', 'tfv-dynamic-studio' ) ),
			'preset_error'     => array( 'error', __( 'The preset could not be saved or deleted (name missing, or the preset is active).', 'tfv-dynamic-studio' ) ),
			'imported'         => array( 'success', __( 'Design imported. You can undo this under History and rollback.', 'tfv-dynamic-studio' ) ),
			'import_error'     => array( 'error', __( 'This is not a valid TFV design export.', 'tfv-dynamic-studio' ) ),
			'components'       => array( 'success', __( 'Component styles saved.', 'tfv-dynamic-studio' ) ),
			'skills'           => array( 'success', __( 'Agent skills saved.', 'tfv-dynamic-studio' ) ),
			'components_error' => array( 'error', __( 'Component styles not saved: a value is not a valid CSS value (no braces, semicolons or url()).', 'tfv-dynamic-studio' ) ),
		);
		if ( isset( $notices[ $notice ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $notices[ $notice ][0] ), esc_html( $notices[ $notice ][1] ) );
		}
	}

	/* -------------------------------------------------------------- Overview */

	/**
	 * Overview page.
	 */
	public static function page_overview() {
		self::header( __( 'TFV Dynamic Studio', 'tfv-dynamic-studio' ), __( 'Premium, visually editable sections for the block editor – with dynamic content, design presets and an AI-ready interface.', 'tfv-dynamic-studio' ) );

		$state   = Design_System::state();
		$presets = Design_System::presets();
		$active  = is_plugin_active_for_network( 'kadence-blocks/kadence-blocks.php' ) || is_plugin_active( 'kadence-blocks/kadence-blocks.php' );
		$mcp     = is_plugin_active_for_network( 'easy-mcp-ai/easy-mcp-ai.php' ) || is_plugin_active( 'easy-mcp-ai/easy-mcp-ai.php' );

		echo '<div class="tfv-admin__grid">';

		echo '<div class="tfv-admin__card"><h2>' . esc_html__( 'Start building', 'tfv-dynamic-studio' ) . '</h2><ol class="tfv-admin__steps">';
		echo '<li>' . wp_kses_post( sprintf( /* translators: %s: URL. */ __( '<a href="%s">Create a page</a> and choose a TFV full-page pattern, or open the inserter and browse the <strong>TFV</strong> pattern categories.', 'tfv-dynamic-studio' ), esc_url( admin_url( 'post-new.php?post_type=page' ) ) ) ) . '</li>';
		echo '<li>' . esc_html__( 'Click any text to edit it. Select a block to replace images, change layout, colors and animation in the sidebar.', 'tfv-dynamic-studio' ) . '</li>';
		echo '<li>' . wp_kses_post( sprintf( /* translators: %s: URL. */ __( 'Choose the look of the whole site under <a href="%s">Design</a>.', 'tfv-dynamic-studio' ), esc_url( admin_url( 'admin.php?page=' . self::SLUG . '-design' ) ) ) ) . '</li>';
		echo '<li>' . esc_html__( 'Manage rooms, tours and other collections in this menu. Connected listings update automatically.', 'tfv-dynamic-studio' ) . '</li>';
		echo '</ol></div>';

		echo '<div class="tfv-admin__card"><h2>' . esc_html__( 'This site', 'tfv-dynamic-studio' ) . '</h2><table class="tfv-admin__facts"><tbody>';
		$rows = array(
			__( 'Active design preset', 'tfv-dynamic-studio' ) => $presets[ $state['preset'] ]['label'] . ( $state['overrides'] ? ' ' . __( '(customized)', 'tfv-dynamic-studio' ) : '' ),
			__( 'Design library', 'tfv-dynamic-studio' ) => sprintf( /* translators: %d: number of patterns. */ _n( '%d pattern', '%d patterns', count( Patterns::library() ), 'tfv-dynamic-studio' ), count( Patterns::library() ) ),
			__( 'Plugin version', 'tfv-dynamic-studio' ) => TFV_STUDIO_VERSION,
			__( 'WordPress', 'tfv-dynamic-studio' )      => get_bloginfo( 'version' ) . ( is_multisite() ? ' · ' . __( 'Multisite (settings and content are per site)', 'tfv-dynamic-studio' ) : '' ),
			__( 'Abilities API (AI)', 'tfv-dynamic-studio' ) => function_exists( 'wp_register_ability' ) ? __( 'Available', 'tfv-dynamic-studio' ) : __( 'Not available (WordPress 6.9+ required); REST fallback active', 'tfv-dynamic-studio' ),
			'Kadence Blocks'                             => $active ? __( 'Active – works side by side', 'tfv-dynamic-studio' ) : __( 'Not active', 'tfv-dynamic-studio' ),
			'Easy MCP AI'                                => $mcp ? __( 'Active – enable the TFV abilities under Easy MCP AI → Tools → Abilities', 'tfv-dynamic-studio' ) : __( 'Not active', 'tfv-dynamic-studio' ),
		);
		foreach ( $rows as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		echo '</tbody></table></div>';

		echo '<div class="tfv-admin__card tfv-admin__card--wide"><h2>' . esc_html__( 'Content collections', 'tfv-dynamic-studio' ) . '</h2>';
		$enabled = Collections::enabled();
		if ( ! $enabled ) {
			echo '<p>' . esc_html__( 'No collections are enabled. Enable them under Settings.', 'tfv-dynamic-studio' ) . '</p>';
		} else {
			echo '<ul class="tfv-admin__collections">';
			foreach ( $enabled as $type => $def ) {
				$count = wp_count_posts( $type );
				printf(
					'<li><a href="%1$s"><strong>%2$s</strong><span>%3$s</span></a></li>',
					esc_url( admin_url( 'edit.php?post_type=' . $type ) ),
					esc_html( $def['plural'] ),
					/* translators: %d: number of published entries. */
					esc_html( sprintf( _n( '%d published', '%d published', (int) $count->publish, 'tfv-dynamic-studio' ), (int) $count->publish ) )
				);
			}
			echo '</ul>';
		}
		echo '</div></div></div>';
	}

	/* ---------------------------------------------------------------- Design */

	/**
	 * Renders a miniature preview of a token set.
	 *
	 * @param array $tokens Tokens.
	 */
	private static function preview( $tokens ) {
		$fonts = Design_System::fonts();
		printf(
			'<div class="tfv-preview" style="--p:%1$s;--op:%2$s;--a:%3$s;--s:%4$s;--sa:%5$s;--i:%6$s;--m:%7$s;--l:%8$s;--r:%9$dpx;--br:%10$dpx;--hf:%11$s;--bf:%12$s;--hw:%13$d;--bt:%14$s">',
			esc_attr( $tokens['primary'] ),
			esc_attr( $tokens['on_primary'] ),
			esc_attr( $tokens['accent'] ),
			esc_attr( $tokens['surface'] ),
			esc_attr( $tokens['surface_alt'] ),
			esc_attr( $tokens['ink'] ),
			esc_attr( $tokens['muted'] ),
			esc_attr( $tokens['line'] ),
			(int) $tokens['radius'],
			(int) min( 40, $tokens['button_radius'] ),
			esc_attr( $fonts[ $tokens['heading_font'] ]['stack'] ),
			esc_attr( $fonts[ $tokens['body_font'] ]['stack'] ),
			(int) $tokens['heading_weight'],
			esc_attr( $tokens['button_transform'] )
		);
		echo '<div class="tfv-preview__hero"><span class="tfv-preview__eyebrow">Eyebrow</span><span class="tfv-preview__heading">Ankommen. Durchatmen.</span></div>';
		echo '<div class="tfv-preview__body"><span class="tfv-preview__eyebrow">Zimmer &amp; Suiten</span><span class="tfv-preview__title">Ihr Zuhause auf Zeit</span><span class="tfv-preview__text">Ruhige Farben, klare Typografie und großzügiger Raum.</span><span class="tfv-preview__row"><span class="tfv-preview__button">Entdecken</span><span class="tfv-preview__card"></span></span></div>';
		echo '</div>';
	}

	/**
	 * Design page.
	 */
	public static function page_design() {
		self::header( __( 'Design', 'tfv-dynamic-studio' ), __( 'Choose a preset for the whole site, then fine-tune it. Presets never change your content; individual edits made in Site Editor → Styles keep priority.', 'tfv-dynamic-studio' ) );

		$state   = Design_System::state();
		$presets = Design_System::presets();
		$tokens  = array_merge( $presets[ $state['preset'] ]['tokens'], $state['overrides'] );
		$fonts   = Design_System::fonts();
		$action  = admin_url( 'admin-post.php' );
		$front   = home_url( '/' );
		$demo    = Demo::installed();
		if ( $demo ) {
			$front = get_permalink( $demo['page_id'] );
		}

		echo '<h2>' . esc_html__( 'Presets', 'tfv-dynamic-studio' ) . '</h2><div class="tfv-presets">';
		foreach ( $presets as $slug => $preset ) {
			$is_active = $slug === $state['preset'];
			echo '<div class="tfv-presets__item' . ( $is_active ? ' is-active' : '' ) . '">';
			self::preview( $preset['tokens'] );
			echo '<div class="tfv-presets__meta"><h3>' . esc_html( $preset['label'] ) . ( $is_active ? ' <span class="tfv-badge">' . esc_html__( 'Active', 'tfv-dynamic-studio' ) . '</span>' : '' ) . '</h3><p>' . esc_html( $preset['description'] ) . '</p>';
			echo '<div class="tfv-presets__actions">';
			printf(
				'<a class="button" target="_blank" rel="noopener" href="%s">%s</a>',
				esc_url(
					add_query_arg(
						array(
							'tfv_preview_preset' => $slug,
							'_tfv_nonce'         => wp_create_nonce( 'tfv_preview_preset' ),
						),
						$front
					)
				),
				esc_html__( 'Preview on site', 'tfv-dynamic-studio' )
			);
			if ( ! $is_active || $state['overrides'] ) {
				echo '<form method="post" action="' . esc_url( $action ) . '">';
				wp_nonce_field( 'tfv_studio_design' );
				echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="preset"><input type="hidden" name="preset" value="' . esc_attr( $slug ) . '">';
				echo '<button type="submit" class="button button-primary">' . esc_html( $is_active ? __( 'Reset to preset', 'tfv-dynamic-studio' ) : __( 'Apply', 'tfv-dynamic-studio' ) ) . '</button></form>';
			}
			if ( ! empty( $preset['custom'] ) && ! $is_active ) {
				echo '<form method="post" action="' . esc_url( $action ) . '">';
				wp_nonce_field( 'tfv_studio_design' );
				echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="delete_preset"><input type="hidden" name="preset" value="' . esc_attr( $slug ) . '">';
				echo '<button type="submit" class="button button-link-delete">' . esc_html__( 'Delete', 'tfv-dynamic-studio' ) . '</button></form>';
			}
			echo '</div></div></div>';
		}
		echo '</div>';

		echo '<h2>' . esc_html__( 'Fine-tune', 'tfv-dynamic-studio' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( $action ) . '" class="tfv-admin__card tfv-tokens">';
		wp_nonce_field( 'tfv_studio_design' );
		echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="tokens">';

		echo '<fieldset><legend>' . esc_html__( 'Brand colors', 'tfv-dynamic-studio' ) . '</legend><div class="tfv-tokens__grid">';
		$colors = array(
			'primary'     => __( 'Primary (buttons, dark sections)', 'tfv-dynamic-studio' ),
			'on_primary'  => __( 'Text on primary', 'tfv-dynamic-studio' ),
			'accent'      => __( 'Accent (labels, links, icons)', 'tfv-dynamic-studio' ),
			'surface'     => __( 'Page background', 'tfv-dynamic-studio' ),
			'surface_alt' => __( 'Tinted sections', 'tfv-dynamic-studio' ),
			'ink'         => __( 'Text', 'tfv-dynamic-studio' ),
			'muted'       => __( 'Secondary text', 'tfv-dynamic-studio' ),
			'line'        => __( 'Lines and borders', 'tfv-dynamic-studio' ),
		);
		foreach ( $colors as $key => $label ) {
			printf( '<label><span>%1$s</span><input type="color" name="tokens[%2$s]" value="%3$s"></label>', esc_html( $label ), esc_attr( $key ), esc_attr( $tokens[ $key ] ) );
		}
		echo '</div></fieldset>';

		echo '<fieldset><legend>' . esc_html__( 'Typography', 'tfv-dynamic-studio' ) . '</legend><div class="tfv-tokens__grid">';
		foreach ( array(
			'heading_font' => __( 'Heading font', 'tfv-dynamic-studio' ),
			'body_font'    => __( 'Body font', 'tfv-dynamic-studio' ),
		) as $key => $label ) {
			echo '<label><span>' . esc_html( $label ) . '</span><select name="tokens[' . esc_attr( $key ) . ']">';
			foreach ( $fonts as $font_key => $font ) {
				printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $font_key ), selected( $tokens[ $key ], $font_key, false ), esc_html( $font['name'] ) );
			}
			echo '</select></label>';
		}
		printf( '<label><span>%1$s</span><input type="number" name="tokens[heading_weight]" min="300" max="800" step="100" value="%2$d"></label>', esc_html__( 'Heading weight', 'tfv-dynamic-studio' ), (int) $tokens['heading_weight'] );
		echo '</div><p class="description">' . esc_html__( 'All fonts are bundled with the plugin and served from your own site (no requests to Google Fonts).', 'tfv-dynamic-studio' ) . '</p></fieldset>';

		echo '<fieldset><legend>' . esc_html__( 'Shapes, spacing and widths', 'tfv-dynamic-studio' ) . '</legend><div class="tfv-tokens__grid">';
		$numbers = array(
			'radius'          => array( __( 'Corner radius (px)', 'tfv-dynamic-studio' ), 0, 40, 1 ),
			'button_radius'   => array( __( 'Button radius (px, 999 = pill)', 'tfv-dynamic-studio' ), 0, 999, 1 ),
			'content_width'   => array( __( 'Text width (px)', 'tfv-dynamic-studio' ), 520, 960, 10 ),
			'wide_width'      => array( __( 'Wide width (px)', 'tfv-dynamic-studio' ), 960, 1680, 10 ),
			'section_spacing' => array( __( 'Section spacing (factor)', 'tfv-dynamic-studio' ), 0.6, 1.6, 0.05 ),
			'heading_scale'   => array( __( 'Heading size (factor)', 'tfv-dynamic-studio' ), 0.8, 1.3, 0.05 ),
		);
		foreach ( $numbers as $key => $def ) {
			printf( '<label><span>%1$s</span><input type="number" name="tokens[%2$s]" min="%3$s" max="%4$s" step="%5$s" value="%6$s"></label>', esc_html( $def[0] ), esc_attr( $key ), esc_attr( $def[1] ), esc_attr( $def[2] ), esc_attr( $def[3] ), esc_attr( $tokens[ $key ] ) );
		}
		$selects = array(
			'button_transform' => array(
				__( 'Button text', 'tfv-dynamic-studio' ),
				array(
					'none'      => __( 'Normal', 'tfv-dynamic-studio' ),
					'uppercase' => __( 'Uppercase, spaced', 'tfv-dynamic-studio' ),
				),
			),
			'shadow'           => array(
				__( 'Card shadow', 'tfv-dynamic-studio' ),
				array(
					'none'   => __( 'None', 'tfv-dynamic-studio' ),
					'soft'   => __( 'Soft', 'tfv-dynamic-studio' ),
					'lifted' => __( 'Lifted', 'tfv-dynamic-studio' ),
				),
			),
		);
		foreach ( $selects as $key => $def ) {
			echo '<label><span>' . esc_html( $def[0] ) . '</span><select name="tokens[' . esc_attr( $key ) . ']">';
			foreach ( $def[1] as $value => $label ) {
				printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $tokens[ $key ], $value, false ), esc_html( $label ) );
			}
			echo '</select></label>';
		}
		echo '</div></fieldset>';

		echo '<fieldset><legend>' . esc_html__( 'Scope', 'tfv-dynamic-studio' ) . '</legend><label class="tfv-tokens__check"><input type="checkbox" name="apply_to_theme" value="1"' . checked( $state['apply_to_theme'], true, false ) . '> ' . esc_html__( 'Also style the theme’s own elements (page background, text, headings, links and core buttons) with this design', 'tfv-dynamic-studio' ) . '</label><p class="description">' . esc_html__( 'Turn this off to limit the design to TFV blocks and keep the theme’s look everywhere else.', 'tfv-dynamic-studio' ) . '</p></fieldset>';

		submit_button( __( 'Save adjustments', 'tfv-dynamic-studio' ), 'primary', 'submit', false );
		echo '</form>';

		self::components_form( $action );

		echo '<h2>' . esc_html__( 'Your presets and design transfer', 'tfv-dynamic-studio' ) . '</h2><div class="tfv-admin__grid">';

		echo '<form method="post" action="' . esc_url( $action ) . '" class="tfv-admin__card">';
		wp_nonce_field( 'tfv_studio_design' );
		echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="save_preset">';
		echo '<h3>' . esc_html__( 'Save the current design as a preset', 'tfv-dynamic-studio' ) . '</h3><p class="description">' . esc_html__( 'Keeps the active preset including your adjustments under its own name, e.g. the brand design of this client. It then appears in the list above.', 'tfv-dynamic-studio' ) . '</p>';
		echo '<p><label for="tfv-preset-name" class="screen-reader-text">' . esc_html__( 'Preset name', 'tfv-dynamic-studio' ) . '</label><input id="tfv-preset-name" type="text" class="regular-text" name="label" maxlength="60" required placeholder="' . esc_attr__( 'Preset name', 'tfv-dynamic-studio' ) . '"></p>';
		submit_button( __( 'Save as preset', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
		echo '</form>';

		echo '<div class="tfv-admin__card"><h3>' . esc_html__( 'Export / import', 'tfv-dynamic-studio' ) . '</h3><p class="description">' . esc_html__( 'Copy this text to move the design to another site, or paste an export below. Only validated design values are imported; content is never touched.', 'tfv-dynamic-studio' ) . '</p>';
		echo '<p><label for="tfv-design-export" class="screen-reader-text">' . esc_html__( 'Design export', 'tfv-dynamic-studio' ) . '</label><textarea id="tfv-design-export" class="large-text code" rows="5" readonly onclick="this.select()">' . esc_textarea( Design_System::export() ) . '</textarea></p>';
		echo '<form method="post" action="' . esc_url( $action ) . '">';
		wp_nonce_field( 'tfv_studio_design' );
		echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="import">';
		echo '<p><label for="tfv-design-import" class="screen-reader-text">' . esc_html__( 'Design import', 'tfv-dynamic-studio' ) . '</label><textarea id="tfv-design-import" class="large-text code" rows="3" name="design" required placeholder="' . esc_attr__( 'Paste a design export here', 'tfv-dynamic-studio' ) . '"></textarea></p>';
		submit_button( __( 'Import design', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
		echo '</form></div></div>';

		echo '<h2>' . esc_html__( 'History and rollback', 'tfv-dynamic-studio' ) . '</h2><div class="tfv-admin__card">';
		$history = Design_System::history();
		if ( ! $history ) {
			echo '<p>' . esc_html__( 'No earlier design states yet. Every change is recorded here so it can be undone.', 'tfv-dynamic-studio' ) . '</p>';
		} else {
			echo '<ol class="tfv-history">';
			foreach ( array_slice( $history, 0, 5 ) as $entry ) {
				$user = get_userdata( (int) $entry['user'] );
				printf(
					'<li>%1$s – %2$s%3$s</li>',
					esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ),
					esc_html( isset( $presets[ $entry['state']['preset'] ] ) ? $presets[ $entry['state']['preset'] ]['label'] : $entry['state']['preset'] ),
					$user ? ' · ' . esc_html( $user->display_name ) : ''
				);
			}
			echo '</ol><form method="post" action="' . esc_url( $action ) . '">';
			wp_nonce_field( 'tfv_studio_design' );
			echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="rollback">';
			submit_button( __( 'Restore previous design', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
			echo '</form>';
		}
		echo '</div></div>';
	}

	/**
	 * Component styles: the look of card, accordion, tab, timeline, icon box,
	 * hero, navigation and language switcher parts, per device.
	 *
	 * @param string $action Form action URL.
	 */
	private static function components_form( $action ) {
		$data    = Component_Styles::get();
		$palette = wp_get_global_settings( array( 'color', 'palette' ) );
		$slugs   = array();
		foreach ( array( 'theme', 'custom' ) as $origin ) {
			if ( ! empty( $palette[ $origin ] ) && is_array( $palette[ $origin ] ) ) {
				foreach ( $palette[ $origin ] as $color ) {
					if ( ! empty( $color['slug'] ) ) {
						$slugs[ $color['slug'] ] = isset( $color['name'] ) ? $color['name'] : $color['slug'];
					}
				}
			}
		}
		echo '<h2>' . esc_html__( 'Components', 'tfv-dynamic-studio' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( $action ) . '" class="tfv-admin__card tfv-components">';
		wp_nonce_field( 'tfv_studio_design' );
		echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="components">';
		echo '<p class="description">' . esc_html__( 'The look of the parts inside cards, accordions, tabs, timelines, icon boxes, heroes, the menu and the language switcher. Leave a field empty to keep the default. Values are CSS values such as 12px, 1.4 or 0 4px 12px rgba(0,0,0,.1); for colors use palette:<name> to follow your palette. Tablet and mobile override the desktop value on smaller screens.', 'tfv-dynamic-studio' ) . '</p>';
		echo '<datalist id="tfv-palette-list">';
		foreach ( $slugs as $slug => $name ) {
			printf( '<option value="palette:%1$s">%2$s</option>', esc_attr( $slug ), esc_html( $name ) );
		}
		echo '</datalist>';
		printf(
			'<p><label>%1$s <input type="number" min="320" max="1600" name="breakpoints[tablet]" value="%2$d"></label> <label>%3$s <input type="number" min="320" max="1600" name="breakpoints[mobile]" value="%4$d"></label></p>',
			esc_html__( 'Tablet up to (px)', 'tfv-dynamic-studio' ),
			(int) $data['breakpoints']['tablet'],
			esc_html__( 'Mobile up to (px)', 'tfv-dynamic-studio' ),
			(int) $data['breakpoints']['mobile']
		);
		foreach ( Component_Styles::COMPONENTS as $name => $component ) {
			$values = isset( $data['components'][ $name ] ) ? $data['components'][ $name ] : array();
			$used   = count( array_filter( $values, 'is_string' ) ) + ( isset( $values['tablet'] ) ? count( $values['tablet'] ) : 0 ) + ( isset( $values['mobile'] ) ? count( $values['mobile'] ) : 0 );
			echo '<details class="tfv-components__group"' . ( $used ? ' open' : '' ) . '><summary><strong>' . esc_html( $component['label'] ) . '</strong>' . ( $used ? ' <span class="tfv-badge">' . esc_html( (string) $used ) . '</span>' : '' ) . '</summary>';
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Setting', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Desktop', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Tablet', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Mobile', 'tfv-dynamic-studio' ) . '</th></tr></thead><tbody>';
			foreach ( $component['props'] as $prop => $type ) {
				$label = ucfirst( strtolower( preg_replace( '~([a-z])([A-Z])~', '$1 $2', $prop ) ) );
				$field = 'components[' . $name . '][' . $prop . ']';
				echo '<tr><td><label for="' . esc_attr( 'tfv-c-' . $name . '-' . $prop ) . '">' . esc_html( $label ) . '</label></td><td>';
				$value = isset( $values[ $prop ] ) && is_string( $values[ $prop ] ) ? $values[ $prop ] : '';
				if ( is_array( $type ) ) {
					echo '<select id="' . esc_attr( 'tfv-c-' . $name . '-' . $prop ) . '" name="' . esc_attr( $field ) . '"><option value="">' . esc_html__( 'Default', 'tfv-dynamic-studio' ) . '</option>';
					foreach ( $type as $choice ) {
						printf( '<option value="%1$s"%2$s>%1$s</option>', esc_attr( $choice ), selected( $value, $choice, false ) );
					}
					echo '</select></td><td></td><td></td></tr>';
					continue;
				}
				$list = 'color' === $type ? ' list="tfv-palette-list"' : '';
				$hint = ' placeholder="' . esc_attr( false !== strpos( $prop, 'Weight' ) || 'weight' === $prop ? '700' : self::component_example( $type ) ) . '"';
				printf( '<input id="%1$s" type="text" class="regular-text code" name="%2$s" value="%3$s"%4$s></td>', esc_attr( 'tfv-c-' . $name . '-' . $prop ), esc_attr( $field ), esc_attr( $value ), $list . $hint ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $list holds fixed attributes and an esc_attr() value.
				foreach ( array( 'tablet', 'mobile' ) as $device ) {
					$item = isset( $values[ $device ][ $prop ] ) ? $values[ $device ][ $prop ] : '';
					printf( '<td><input type="text" class="code" aria-label="%1$s" name="%2$s" value="%3$s"%4$s></td>', esc_attr( $label . ' (' . $device . ')' ), esc_attr( 'components[' . $name . '][' . $device . '][' . $prop . ']' ), esc_attr( $item ), $list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $list holds fixed attributes and an esc_attr() value.
				}
				echo '</tr>';
			}
			echo '</tbody></table></details>';
		}
		submit_button( __( 'Save components', 'tfv-dynamic-studio' ), 'primary', 'submit', false );
		echo '</form>';
		echo '<form method="post" action="' . esc_url( $action ) . '" class="tfv-components__undo">';
		wp_nonce_field( 'tfv_studio_design' );
		echo '<input type="hidden" name="action" value="tfv_studio_design"><input type="hidden" name="task" value="components_rollback">';
		submit_button( __( 'Undo last component change', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Example value for a component setting type.
	 *
	 * @param string $type Setting type.
	 * @return string
	 */
	private static function component_example( $type ) {
		$examples = array(
			'color'   => 'palette:accent',
			'size'    => '12px',
			'spacing' => '10px 16px',
			'number'  => '1.4',
			'shadow'  => '0 4px 12px rgba(0,0,0,.08)',
			'border'  => '1px solid #e2e2e2',
			'font'    => 'font:heading',
		);
		return isset( $examples[ $type ] ) ? $examples[ $type ] : '';
	}

	/**
	 * Agent skills: which are always used, which are off.
	 */
	private static function skills_form() {
		$can = is_multisite() ? current_user_can( 'manage_network_options' ) : current_user_can( 'manage_options' );
		echo '<h2>' . esc_html__( 'Agent skills', 'tfv-dynamic-studio' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tfv-admin__card">';
		wp_nonce_field( 'tfv_studio_skills' );
		echo '<input type="hidden" name="action" value="tfv_studio_skills">';
		echo '<p class="description">' . esc_html__( 'AI agents call “Select the skills for a task” first. It picks these skills for the task in this order: the ones marked “Always” every time, the ones the user names (“use the art director skill”) and the ones that match the task. A skill never grants permissions; every write still checks the user’s role and asks for confirmation.', 'tfv-dynamic-studio' ) . ( is_multisite() ? ' ' . esc_html__( 'These settings apply to the whole network.', 'tfv-dynamic-studio' ) : '' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Skill', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'What it does', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Always', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Off', 'tfv-dynamic-studio' ) . '</th></tr></thead><tbody>';
		foreach ( Skills::describe()['skills'] as $skill ) {
			printf(
				'<tr><td><strong>%1$s</strong><br><code>%2$s</code></td><td>%3$s</td><td><label class="screen-reader-text" for="tfv-skill-on-%2$s">%4$s</label><input id="tfv-skill-on-%2$s" type="checkbox" name="always_on[]" value="%2$s"%5$s%7$s></td><td><label class="screen-reader-text" for="tfv-skill-off-%2$s">%8$s</label><input id="tfv-skill-off-%2$s" type="checkbox" name="disabled[]" value="%2$s"%6$s%7$s></td></tr>',
				esc_html( (string) $skill['stage'] . '. ' . ucwords( str_replace( '-', ' ', $skill['id'] ) ) ),
				esc_attr( $skill['id'] ),
				esc_html( $skill['role'] ),
				esc_html__( 'Always use', 'tfv-dynamic-studio' ),
				checked( $skill['always_on'], true, false ),
				checked( $skill['disabled'], true, false ),
				$can ? '' : ' disabled',
				esc_html__( 'Switch off', 'tfv-dynamic-studio' )
			);
		}
		echo '</tbody></table>';
		if ( $can ) {
			submit_button( __( 'Save skills', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
		}
		echo '</form>';
	}

	/**
	 * Saves the skill settings.
	 */
	public static function handle_skills() {
		if ( ! ( is_multisite() ? current_user_can( 'manage_network_options' ) : current_user_can( 'manage_options' ) ) ) {
			wp_die( esc_html__( 'You are not allowed to change the agent skills.', 'tfv-dynamic-studio' ), 403 );
		}
		check_admin_referer( 'tfv_studio_skills' );
		Skills::save_settings(
			array(
				'always_on' => isset( $_POST['always_on'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['always_on'] ) ) : array(),
				'disabled'  => isset( $_POST['disabled'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['disabled'] ) ) : array(),
			)
		);
		wp_safe_redirect( add_query_arg( 'tfv_notice', 'skills', admin_url( 'admin.php?page=' . self::SLUG . '-ai' ) ) );
		exit;
	}
	/**
	 * Handles design form submissions.
	 */
	public static function handle_design() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change the design.', 'tfv-dynamic-studio' ), 403 );
		}
		check_admin_referer( 'tfv_studio_design' );

		$task   = isset( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : '';
		$notice = 'invalid_color';

		if ( 'preset' === $task && isset( $_POST['preset'] ) ) {
			$result = Design_System::apply_preset( sanitize_key( wp_unslash( $_POST['preset'] ) ) );
			$notice = is_wp_error( $result ) ? 'invalid_color' : 'preset';
		} elseif ( 'tokens' === $task ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Design_System::sanitize_tokens().
			$raw     = isset( $_POST['tokens'] ) && is_array( $_POST['tokens'] ) ? wp_unslash( $_POST['tokens'] ) : array();
			$state   = Design_System::state();
			$presets = Design_System::presets();
			$clean   = Design_System::sanitize_tokens( $raw );
			// Only store values that differ from the preset, so later preset updates still apply.
			$diff = array();
			foreach ( $clean as $key => $value ) {
				if ( (string) $presets[ $state['preset'] ]['tokens'][ $key ] !== (string) $value ) {
					$diff[ $key ] = $value;
				}
			}
			Design_System::reset_overrides();
			if ( $diff ) {
				Design_System::update_tokens( $diff );
			}
			Design_System::set_apply_to_theme( ! empty( $_POST['apply_to_theme'] ) );
			$notice = 'tokens';
		} elseif ( 'save_preset' === $task ) {
			$result = Design_System::save_custom_preset( isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '' );
			$notice = is_wp_error( $result ) ? 'preset_error' : 'preset_saved';
		} elseif ( 'delete_preset' === $task ) {
			$result = Design_System::delete_custom_preset( isset( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '' );
			$notice = is_wp_error( $result ) ? 'preset_error' : 'preset_gone';
		} elseif ( 'import' === $task ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, validated token by token in Design_System::import().
			$result = Design_System::import( isset( $_POST['design'] ) ? wp_unslash( $_POST['design'] ) : '' );
			$notice = is_wp_error( $result ) ? 'import_error' : 'imported';
		} elseif ( 'components' === $task ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated value by value in Component_Styles::validate().
			$raw   = isset( $_POST['components'] ) && is_array( $_POST['components'] ) ? wp_unslash( $_POST['components'] ) : array();
			$clean = array();
			foreach ( $raw as $name => $values ) {
				foreach ( (array) $values as $prop => $value ) {
					if ( is_array( $value ) ) {
						$value = array_filter( array_map( 'trim', array_map( 'strval', $value ) ), 'strlen' );
						if ( $value ) {
							$clean[ $name ][ $prop ] = $value;
						}
					} elseif ( '' !== trim( (string) $value ) ) {
						$clean[ $name ][ $prop ] = trim( (string) $value );
					}
				}
			}
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- numbers, validated in Component_Styles::validate().
			$breakpoints = isset( $_POST['breakpoints'] ) && is_array( $_POST['breakpoints'] ) ? array_map( 'absint', wp_unslash( $_POST['breakpoints'] ) ) : array();
			$result      = Component_Styles::save(
				array(
					'components'  => $clean,
					'breakpoints' => $breakpoints,
					'replace'     => true,
				)
			);
			$notice      = is_wp_error( $result ) ? 'components_error' : 'components';
		} elseif ( 'components_rollback' === $task ) {
			$notice = is_wp_error( Component_Styles::rollback() ) ? 'no_history' : 'rollback';
		} elseif ( 'rollback' === $task ) {
			$notice = is_wp_error( Design_System::rollback() ) ? 'no_history' : 'rollback';
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-design&tfv_notice=' . $notice ) );
		exit;
	}

	/* -------------------------------------------------------------- Settings */

	/**
	 * Settings page (Settings API).
	 */
	public static function page_settings() {
		self::header( __( 'Settings', 'tfv-dynamic-studio' ), is_multisite() ? __( 'These settings apply to this site only.', 'tfv-dynamic-studio' ) : '' );
		settings_errors();
		$s      = Settings::all();
		$name   = Settings::OPTION;
		$groups = array(
			'hotel'   => __( 'Hotel & hospitality', 'tfv-dynamic-studio' ),
			'tour'    => __( 'Tours & travel', 'tfv-dynamic-studio' ),
			'general' => __( 'General', 'tfv-dynamic-studio' ),
		);

		echo '<form method="post" action="options.php" class="tfv-admin__card">';
		settings_fields( 'tfv_studio' );

		echo '<h2>' . esc_html__( 'Content collections', 'tfv-dynamic-studio' ) . '</h2><p class="description">' . esc_html__( 'Enable the collections this site needs. Disabling a collection hides it but never deletes its entries.', 'tfv-dynamic-studio' ) . '</p><div class="tfv-settings__groups">';
		foreach ( $groups as $group => $label ) {
			echo '<fieldset><legend>' . esc_html( $label ) . '</legend>';
			foreach ( Collections::definitions() as $type => $def ) {
				if ( $def['group'] !== $group ) {
					continue;
				}
				printf( '<label><input type="checkbox" name="%1$s[collections][]" value="%2$s"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( $type ), checked( in_array( $type, $s['collections'], true ), true, false ), esc_html( $def['plural'] ) );
			}
			echo '</fieldset>';
		}
		echo '</div>';

		echo '<h2>' . esc_html__( 'Prices', 'tfv-dynamic-studio' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		printf( '<tr><th scope="row"><label for="tfv-currency">%1$s</label></th><td><input id="tfv-currency" type="text" class="small-text" name="%2$s[currency_symbol]" value="%3$s"></td></tr>', esc_html__( 'Currency symbol', 'tfv-dynamic-studio' ), esc_attr( $name ), esc_attr( $s['currency_symbol'] ) );
		printf(
			'<tr><th scope="row"><label for="tfv-currency-pos">%1$s</label></th><td><select id="tfv-currency-pos" name="%2$s[currency_position]"><option value="after"%3$s>%4$s</option><option value="before"%5$s>%6$s</option></select></td></tr>',
			esc_html__( 'Symbol position', 'tfv-dynamic-studio' ),
			esc_attr( $name ),
			selected( $s['currency_position'], 'after', false ),
			esc_html__( 'After the amount (120 €)', 'tfv-dynamic-studio' ),
			selected( $s['currency_position'], 'before', false ),
			esc_html__( 'Before the amount (€ 120)', 'tfv-dynamic-studio' )
		);
		printf( '<tr><th scope="row"><label for="tfv-decimals">%1$s</label></th><td><input id="tfv-decimals" type="number" min="0" max="2" class="small-text" name="%2$s[price_decimals]" value="%3$d"></td></tr>', esc_html__( 'Decimals', 'tfv-dynamic-studio' ), esc_attr( $name ), (int) $s['price_decimals'] );
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Inquiry form', 'tfv-dynamic-studio' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		printf( '<tr><th scope="row"><label for="tfv-recipient">%1$s</label></th><td><input id="tfv-recipient" type="email" class="regular-text" name="%2$s[inquiry_recipient]" value="%3$s" placeholder="%4$s"><p class="description">%5$s</p></td></tr>', esc_html__( 'Send inquiries to', 'tfv-dynamic-studio' ), esc_attr( $name ), esc_attr( $s['inquiry_recipient'] ), esc_attr( get_option( 'admin_email' ) ), esc_html__( 'Leave empty to use the site administrator address. Inquiries are e-mailed and not stored in the database.', 'tfv-dynamic-studio' ) );
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Behaviour', 'tfv-dynamic-studio' ) . '</h2><fieldset class="tfv-settings__flags">';
		$flags = array(
			'animations_enabled' => __( 'Enable animations on the website', 'tfv-dynamic-studio' ),
			'append_details'     => __( 'Show price, facts and features automatically on collection detail pages', 'tfv-dynamic-studio' ),
			'audit_log'          => __( 'Record AI-triggered changes in the activity log', 'tfv-dynamic-studio' ),
			'lock_patterns'      => __( 'Content-only editing for inserted sections: editors change texts, images and links, while layout and design stay locked until “Edit pattern” is clicked (WordPress 7.0+)', 'tfv-dynamic-studio' ),
		);
		foreach ( $flags as $key => $label ) {
			printf( '<label><input type="checkbox" name="%1$s[%2$s]" value="1"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( $key ), checked( ! empty( $s[ $key ] ), true, false ), esc_html( $label ) );
		}
		echo '</fieldset>';

		echo '<h2>' . esc_html__( 'Page transitions', 'tfv-dynamic-studio' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		$transition = isset( $s['page_transition'] ) ? $s['page_transition'] : '';
		echo '<tr><th scope="row"><label for="tfv-transition">' . esc_html__( 'Between pages', 'tfv-dynamic-studio' ) . '</label></th><td><select id="tfv-transition" name="' . esc_attr( $name ) . '[page_transition]">';
		foreach ( array(
			''      => __( 'None (normal page load)', 'tfv-dynamic-studio' ),
			'fade'  => __( 'Fade', 'tfv-dynamic-studio' ),
			'slide' => __( 'Slide up', 'tfv-dynamic-studio' ),
			'zoom'  => __( 'Zoom', 'tfv-dynamic-studio' ),
		) as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $transition, $value, false ), esc_html( $label ) );
		}
		echo '</select><p class="description">' . esc_html__( 'Smooth change between pages of this site in browsers that support view transitions; others load pages as usual. Off for visitors who prefer reduced motion.', 'tfv-dynamic-studio' ) . '</p></td></tr>';
		printf( '<tr><th scope="row"><label for="tfv-transition-ms">%1$s</label></th><td><input id="tfv-transition-ms" type="number" min="150" max="1000" step="50" class="small-text" name="%2$s[page_transition_ms]" value="%3$d"> ms</td></tr>', esc_html__( 'Duration', 'tfv-dynamic-studio' ), esc_attr( $name ), (int) ( isset( $s['page_transition_ms'] ) ? $s['page_transition_ms'] : 350 ) );
		$cursor = isset( $s['cursor'] ) ? $s['cursor'] : '';
		echo '<tr><th scope="row"><label for="tfv-cursor">' . esc_html__( 'Cursor', 'tfv-dynamic-studio' ) . '</label></th><td><select id="tfv-cursor" name="' . esc_attr( $name ) . '[cursor]">';
		foreach ( array(
			''     => __( 'Normal', 'tfv-dynamic-studio' ),
			'dot'  => __( 'Dot that follows the pointer', 'tfv-dynamic-studio' ),
			'ring' => __( 'Ring that follows the pointer', 'tfv-dynamic-studio' ),
		) as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $cursor, $value, false ), esc_html( $label ) );
		}
		echo '</select><p class="description">' . esc_html__( 'Grows over links and buttons. Mouse and trackpad only; the normal pointer stays visible. Colour: the theme text colour.', 'tfv-dynamic-studio' ) . '</p></td></tr>';
		echo '</tbody></table>';

		submit_button();
		echo '</form></div>';
	}

	/* --------------------------------------------------------------- AI & MCP */

	/**
	 * AI page: abilities and activity log.
	 */
	public static function page_ai() {
		self::header( __( 'AI & MCP', 'tfv-dynamic-studio' ), __( 'TFV Dynamic Studio registers its AI operations with the WordPress Abilities API. It does not run its own MCP server: an MCP plugin such as Easy MCP AI exposes the abilities you select as tools.', 'tfv-dynamic-studio' ) );

		$has_api = function_exists( 'wp_register_ability' );
		$enabled = (array) get_option( 'easy_mcp_ai_enabled_abilities', array() );

		echo '<div class="tfv-admin__card"><h2>' . esc_html__( 'How to connect', 'tfv-dynamic-studio' ) . '</h2><ol class="tfv-admin__steps">';
		echo '<li>' . esc_html__( 'In Easy MCP AI, open Tools → Abilities.', 'tfv-dynamic-studio' ) . '</li>';
		echo '<li>' . esc_html__( 'Select the “tfv-studio/…” abilities the assistant may use and save.', 'tfv-dynamic-studio' ) . '</li>';
		echo '<li>' . esc_html__( 'Ask the assistant to call “Get TFV site context” first; it describes blocks, patterns, collections and rules.', 'tfv-dynamic-studio' ) . '</li>';
		echo '</ol><p class="description">' . esc_html__( 'Each ability runs with the permissions of the connected WordPress user. New pages are drafts unless publishing is explicitly requested and allowed.', 'tfv-dynamic-studio' ) . '</p></div>';

		if ( ! $has_api ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This WordPress version has no Abilities API (6.9+). The same operations are available over REST at /wp-json/tfv-studio/v1/run/<name>.', 'tfv-dynamic-studio' ) . '</p></div>';
		}

		self::skills_form();

		echo '<h2>' . esc_html__( 'Abilities', 'tfv-dynamic-studio' ) . '</h2><table class="widefat striped tfv-abilities"><thead><tr><th>' . esc_html__( 'Ability', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'What it does', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Required capability', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Type', 'tfv-dynamic-studio' ) . '</th><th>Easy MCP AI</th></tr></thead><tbody>';
		foreach ( Abilities::definitions() as $name => $def ) {
			$type = ! empty( $def['readonly'] ) ? __( 'Read', 'tfv-dynamic-studio' ) : ( ! empty( $def['destructive'] ) ? __( 'Remove', 'tfv-dynamic-studio' ) : __( 'Change', 'tfv-dynamic-studio' ) );
			printf(
				'<tr><td><code>tfv-studio/%1$s</code><br><strong>%2$s</strong></td><td>%3$s</td><td><code>%4$s</code></td><td>%5$s</td><td>%6$s</td></tr>',
				esc_html( $name ),
				esc_html( $def['label'] ),
				esc_html( $def['description'] ),
				esc_html( $def['capability'] ),
				esc_html( $type ),
				in_array( 'tfv-studio/' . $name, $enabled, true ) ? '<span class="tfv-badge">' . esc_html__( 'Enabled', 'tfv-dynamic-studio' ) . '</span>' : '—'
			);
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Activity log', 'tfv-dynamic-studio' ) . '</h2>';
		$log = Audit_Log::recent( 50 );
		if ( ! $log ) {
			echo '<p>' . esc_html__( 'No AI-triggered changes recorded yet.', 'tfv-dynamic-studio' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Time', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'User', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Ability', 'tfv-dynamic-studio' ) . '</th><th>' . esc_html__( 'Change', 'tfv-dynamic-studio' ) . '</th></tr></thead><tbody>';
			foreach ( $log as $entry ) {
				$user = get_userdata( (int) $entry['user'] );
				printf(
					'<tr><td>%1$s</td><td>%2$s</td><td><code>%3$s</code></td><td>%4$s</td></tr>',
					esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ),
					esc_html( $user ? $user->display_name : '—' ),
					esc_html( $entry['action'] ),
					esc_html( $entry['summary'] . ( ! empty( $entry['context']['post_id'] ) ? ' (#' . (int) $entry['context']['post_id'] . ')' : '' ) )
				);
			}
			echo '</tbody></table><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px">';
			wp_nonce_field( 'tfv_studio_clear_log' );
			echo '<input type="hidden" name="action" value="tfv_studio_clear_log">';
			submit_button( __( 'Clear log', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
			echo '</form>';
		}
		echo '</div>';
	}

	/**
	 * Clears the activity log.
	 */
	public static function handle_clear_log() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tfv-dynamic-studio' ), 403 );
		}
		check_admin_referer( 'tfv_studio_clear_log' );
		Audit_Log::clear();
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-ai&tfv_notice=log_cleared' ) );
		exit;
	}

	/* ------------------------------------------------------------------ Demo */

	/**
	 * Demo page.
	 */
	public static function page_library() {
		self::header( __( 'Library & Theme Builder', 'tfv-dynamic-studio' ), __( 'Ready-made sites, header and footer designs and page templates. Everything is created as normal WordPress content you can edit in the block editor and under Appearance → Editor.', 'tfv-dynamic-studio' ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display of a redirect notice only.
		if ( isset( $_GET['tfv_kit_installed'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Site kit installed. The new pages are drafts: review them under Pages and publish.', 'tfv-dynamic-studio' ) . '</p></div>';
		}
		if ( isset( $_GET['tfv_kit_error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['tfv_kit_error'] ) ) ) . '</p></div>';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		echo '<div class="tfv-admin__card"><h2>' . esc_html__( 'Site kits', 'tfv-dynamic-studio' ) . '</h2><p>' . esc_html__( 'A kit creates the pages, a main menu, the header and footer and switches the design preset. Pages that already exist with the same address are kept.', 'tfv-dynamic-studio' ) . '</p>';
		echo '<div class="tfv-kit-grid">';
		foreach ( Site_Kits::catalog() as $kit ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="border-top:1px solid #dcdcde;padding:12px 0">';
			wp_nonce_field( 'tfv_install_kit' );
			echo '<input type="hidden" name="action" value="tfv_install_kit"><input type="hidden" name="kit" value="' . esc_attr( $kit['kit'] ) . '">';
			echo '<a class="tfv-kit-thumbnail" target="_blank" rel="noopener" href="' . esc_url( Kit_Preview::url( $kit['kit'] ) ) . '" aria-label="' . esc_attr( $kit['label'] ) . '"><iframe loading="lazy" tabindex="-1" aria-hidden="true" title="' . esc_attr( $kit['label'] ) . '" src="' . esc_url( Kit_Preview::url( $kit['kit'] ) ) . '"></iframe></a>';
			echo '<strong>' . esc_html( $kit['label'] ) . '</strong> – ' . esc_html( $kit['description'] ) . '<br><span class="description">' . esc_html( implode( ' · ', $kit['pages'] ) ) . '</span><br>';
			submit_button( __( 'Install as drafts', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
			echo ' <a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( Kit_Preview::url( $kit['kit'] ) ) . '">' . esc_html__( 'Live preview', 'tfv-dynamic-studio' ) . '</a>';
			echo '</form>';
		}
		echo '</div></div>';
		$inventory = Theme_Builder::inventory();
		echo '<div class="tfv-admin__card"><h2>' . esc_html__( 'Header & footer designs', 'tfv-dynamic-studio' ) . '</h2>';
		if ( $inventory['block_theme'] ) {
			echo '<p>' . esc_html__( 'Open Appearance → Editor → Patterns → Header or Footer, select the part and choose “Replace” to use one of these designs:', 'tfv-dynamic-studio' ) . '</p><ul>';
			foreach ( array_merge( $inventory['headers'], $inventory['footers'] ) as $design ) {
				echo '<li><strong>' . esc_html( $design['title'] ) . '</strong> – ' . esc_html( $design['description'] ) . '</li>';
			}
			echo '</ul><p><a class="button" href="' . esc_url( admin_url( 'site-editor.php?postType=wp_template_part' ) ) . '">' . esc_html__( 'Open header & footer in the Site Editor', 'tfv-dynamic-studio' ) . '</a></p>';
		} else {
			echo '<p>' . esc_html__( 'Header and footer designs need a block theme such as Twenty Twenty-Five.', 'tfv-dynamic-studio' ) . '</p>';
		}
		echo '</div><div class="tfv-admin__card"><h2>' . esc_html__( 'Page templates', 'tfv-dynamic-studio' ) . '</h2><p>' . esc_html__( 'Choose them in the page sidebar under Template, or customize them in the Site Editor.', 'tfv-dynamic-studio' ) . '</p><ul>';
		foreach ( $inventory['templates'] as $template ) {
			echo '<li><strong>' . esc_html( $template['title'] ) . '</strong> – ' . esc_html( $template['description'] ) . '</li>';
		}
		echo '</ul></div>';
		echo '<div class="tfv-admin__card"><h2>' . esc_html__( 'Own your design: export a block theme', 'tfv-dynamic-studio' ) . '</h2><p>' . esc_html__( 'Creates a standard WordPress block theme from the current colors, fonts, spacing, header, footer and page templates. It works without TFV Dynamic Studio and is edited under Appearance → Editor. Your current theme is not changed.', 'tfv-dynamic-studio' ) . '</p>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display of a redirect notice only.
		if ( isset( $_GET['tfv_theme_zip'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			echo '<p><a class="button button-primary" href="' . esc_url( sanitize_text_field( wp_unslash( $_GET['tfv_theme_zip'] ) ) ) . '">' . esc_html__( 'Download theme zip', 'tfv-dynamic-studio' ) . '</a></p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tfv_export_theme' );
		echo '<input type="hidden" name="action" value="tfv_export_theme"><p><label>' . esc_html__( 'Theme name', 'tfv-dynamic-studio' ) . ' <input type="text" name="name" class="regular-text" value="' . esc_attr( get_bloginfo( 'name' ) . ' Theme' ) . '"></label></p>';
		submit_button( __( 'Export theme', 'tfv-dynamic-studio' ), 'secondary', 'submit', false );
		echo '</form></div></div>';
	}

	/**
	 * Theme export form handler.
	 */
	public static function handle_export_theme() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tfv-dynamic-studio' ), 403 );
		}
		check_admin_referer( 'tfv_export_theme' );
		$result = Theme_Export::export( array( 'name' => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '' ) );
		$url    = admin_url( 'admin.php?page=' . self::SLUG . '-library' );
		$url    = is_wp_error( $result ) ? add_query_arg( 'tfv_kit_error', rawurlencode( $result->get_error_message() ), $url ) : add_query_arg( 'tfv_theme_zip', rawurlencode( $result['zip_url'] ), $url );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Demo page.
	 */
	public static function page_demo() {
		self::header( __( 'Demo: Croatia Classic Tours', 'tfv-dynamic-studio' ), __( 'A German-language demo for classic car touring: homepage, three tours with itineraries, destinations and a gallery. It contains no prices, availability claims or testimonials.', 'tfv-dynamic-studio' ) );
		$demo = Demo::installed();

		echo '<div class="tfv-admin__card">';
		if ( $demo ) {
			echo '<p><strong>' . esc_html__( 'The demo is installed on this site.', 'tfv-dynamic-studio' ) . '</strong></p><p>';
			printf( '<a class="button button-primary" href="%s" target="_blank" rel="noopener">%s</a> ', esc_url( get_permalink( $demo['page_id'] ) ), esc_html__( 'View demo page', 'tfv-dynamic-studio' ) );
			printf( '<a class="button" href="%s">%s</a></p>', esc_url( admin_url( 'post.php?post=' . (int) $demo['page_id'] . '&action=edit' ) ), esc_html__( 'Edit demo page', 'tfv-dynamic-studio' ) );
		} else {
			echo '<p>' . esc_html__( 'Installing creates one page, a few collection entries and imports the bundled illustrations into the Media Library. Existing content is not touched and your front page setting is not changed.', 'tfv-dynamic-studio' ) . '</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tfv_studio_demo' );
		echo '<input type="hidden" name="action" value="tfv_studio_demo"><input type="hidden" name="task" value="' . ( $demo ? 'remove' : 'install' ) . '">';
		if ( ! $demo ) {
			echo '<p><label><input type="checkbox" name="apply_preset" value="1" checked> ' . esc_html__( 'Also switch the site design to “Classic Heritage” (can be rolled back under Design)', 'tfv-dynamic-studio' ) . '</label></p>';
			submit_button( __( 'Install demo', 'tfv-dynamic-studio' ), 'primary', 'submit', false );
		} else {
			echo '<p class="description">' . esc_html__( 'Removing deletes only the pages, entries and images created by the demo – including any edits you made to them.', 'tfv-dynamic-studio' ) . '</p>';
			submit_button( __( 'Remove demo content', 'tfv-dynamic-studio' ), 'delete', 'submit', false );
		}
		echo '</form><p class="description">' . esc_html__( 'The bundled images are illustrations created for this plugin. Replace them with your own photography.', 'tfv-dynamic-studio' ) . '</p></div></div>';
	}

	/**
	 * Handles demo install/remove.
	 */
	public static function handle_demo() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tfv-dynamic-studio' ), 403 );
		}
		check_admin_referer( 'tfv_studio_demo' );
		$task = isset( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : '';
		if ( 'remove' === $task ) {
			Demo::remove();
			$notice = 'demo_out';
		} else {
			$result = Demo::install( ! empty( $_POST['apply_preset'] ) );
			$notice = is_wp_error( $result ) ? 'demo_error' : 'demo_in';
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-demo&tfv_notice=' . $notice ) );
		exit;
	}
}
