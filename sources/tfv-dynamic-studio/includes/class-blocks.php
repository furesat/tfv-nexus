<?php
/**
 * Block registration and shared assets.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every block found in build/blocks. Adding a new block is a matter
 * of adding a folder with a block.json to src/blocks – no PHP changes needed.
 */
final class Blocks {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 10 );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'js_flag' ), 1 );
		add_filter( 'block_editor_settings_all', array( __CLASS__, 'editor_settings' ) );
	}

	/**
	 * Keeps inserted design sections fully editable.
	 *
	 * Since WordPress 7.0 the editor treats inserted patterns as "content
	 * only": layout, color and animation controls are hidden until the user
	 * clicks "Edit pattern". TFV sections are meant to be fully editable by
	 * the customer, so this is turned off unless the site owner opts in to
	 * content-only editing under TFV Studio → Settings.
	 *
	 * @param array $settings Block editor settings.
	 * @return array
	 */
	public static function editor_settings( $settings ) {
		if ( ! Settings::get( 'lock_patterns' ) ) {
			$settings['disableContentOnlyForUnsyncedPatterns'] = true;
		}
		return $settings;
	}

	/**
	 * Registers shared styles and all block types.
	 */
	public static function register() {
		$base = TFV_STUDIO_DIR . 'build/base/index.asset.php';
		if ( ! is_readable( $base ) ) {
			// Build assets are missing (development checkout without `npm run build`).
			add_action( 'admin_notices', array( __CLASS__, 'missing_build_notice' ) );
			return;
		}
		$asset = require $base;
		wp_register_style( 'tfv-studio-base', TFV_STUDIO_URL . 'build/base/index.css', array(), $asset['version'] );
		wp_style_add_data( 'tfv-studio-base', 'path', TFV_STUDIO_DIR . 'build/base/index.css' );

		foreach ( glob( TFV_STUDIO_DIR . 'build/blocks/*/block.json' ) as $file ) {
			register_block_type( dirname( $file ) );
		}
	}

	/**
	 * Admin notice shown when the plugin runs without compiled assets.
	 */
	public static function missing_build_notice() {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TFV Dynamic Studio: compiled assets are missing. Install the release ZIP or run “npm install && npm run build”.', 'tfv-dynamic-studio' ) . '</p></div>';
		}
	}

	/**
	 * Adds the block category.
	 *
	 * @param array $categories Categories.
	 * @return array
	 */
	public static function category( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'tfv-studio',
				'title' => __( 'TFV Studio', 'tfv-dynamic-studio' ),
				'icon'  => null,
			)
		);
		return $categories;
	}

	/**
	 * Editor-only script (animation panel, collection fields, bindings).
	 */
	public static function editor_assets() {
		$file = TFV_STUDIO_DIR . 'build/editor/index.asset.php';
		if ( ! is_readable( $file ) ) {
			return;
		}
		$asset = require $file;
		wp_enqueue_script( 'tfv-studio-editor', TFV_STUDIO_URL . 'build/editor/index.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'tfv-studio-editor', 'tfv-dynamic-studio' );
		if ( is_readable( TFV_STUDIO_DIR . 'build/editor/index.css' ) ) {
			wp_enqueue_style( 'tfv-studio-editor', TFV_STUDIO_URL . 'build/editor/index.css', array( 'wp-components' ), $asset['version'] );
		}

		$terms = array();
		if ( taxonomy_exists( Collections::TAXONOMY ) ) {
			$found = get_terms(
				array(
					'taxonomy'   => Collections::TAXONOMY,
					'hide_empty' => false,
					'number'     => 200,
				)
			);
			if ( is_array( $found ) ) {
				foreach ( $found as $term ) {
					$terms[] = array(
						'id'   => $term->term_id,
						'name' => $term->name,
					);
				}
			}
		}

		wp_add_inline_script(
			'tfv-studio-editor',
			'window.tfvStudio = ' . wp_json_encode(
				array(
					'collections'       => Collections::editor_data(),
					'categories'        => $terms,
					'icons'             => array_keys( Render::icons() ),
					'animationsEnabled' => (bool) Settings::get( 'animations_enabled' ),
					'designUrl'         => admin_url( 'admin.php?page=tfv-studio-design' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Marks the document as JS-capable as early as possible, so that
	 * scroll-triggered elements are only hidden when the script that reveals
	 * them can actually run (no hidden content without JavaScript).
	 */
	public static function js_flag() {
		if ( Settings::get( 'animations_enabled' ) ) {
			// The timeout is a safety net: if the animation script never runs, hidden start states are lifted again.
			echo "<script>document.documentElement.classList.add('tfv-js');setTimeout(function(){if(!window.tfvAnimReady){document.documentElement.classList.remove('tfv-js');}},4000);</script>\n";
		}
	}

	/**
	 * Whether a post's content uses TFV blocks or animations.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function post_uses_blocks( $post_id ) {
		$post = get_post( $post_id );
		return $post && ( false !== strpos( $post->post_content, '<!-- wp:tfv/' ) || false !== strpos( $post->post_content, '"tfvAnimation"' ) );
	}

	/**
	 * Machine-readable schema of all TFV blocks (used by the AI layer and docs).
	 *
	 * @return array
	 */
	public static function schema() {
		$out      = array();
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( $registry->get_all_registered() as $name => $type ) {
			if ( 0 !== strpos( $name, 'tfv/' ) ) {
				continue;
			}
			$attributes = array();
			foreach ( (array) $type->attributes as $key => $schema ) {
				if ( in_array( $key, array( 'lock', 'metadata', 'className', 'style', 'backgroundColor', 'textColor', 'gradient', 'fontSize', 'fontFamily', 'borderColor' ), true ) ) {
					continue;
				}
				$attributes[ $key ] = array_intersect_key( $schema, array_flip( array( 'type', 'default', 'enum', 'items', 'description' ) ) );
			}
			$out[ $name ] = array(
				'name'        => $name,
				'title'       => $type->title,
				'description' => $type->description,
				'parent'      => $type->parent ? $type->parent : array(),
				'children'    => isset( $type->allowed_blocks ) && $type->allowed_blocks ? $type->allowed_blocks : array(),
				'attributes'  => $attributes,
			);
		}
		ksort( $out );
		return $out;
	}
}
