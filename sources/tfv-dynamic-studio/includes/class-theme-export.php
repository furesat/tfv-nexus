<?php
/**
 * Export the current design as a standalone WordPress block theme.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Produces a normal block theme (style.css, theme.json, templates/, parts/,
 * assets/fonts/) from the design tokens, the site's header and footer and the
 * TFV page templates. The customer owns and edits it in the Site Editor like
 * any theme; nothing in it depends on TFV Dynamic Studio. Content that uses
 * TFV blocks still needs the plugin (see Core_Converter for a plugin-free copy).
 */
final class Theme_Export {

	/**
	 * Build the theme files in memory.
	 *
	 * @param array $args name, slug, author, description.
	 * @return array{slug: string, files: array<string, string>}|\WP_Error
	 */
	public static function files( $args = array() ) {
		$name = isset( $args['name'] ) && '' !== trim( (string) $args['name'] ) ? sanitize_text_field( $args['name'] ) : get_bloginfo( 'name' ) . ' Theme';
		$slug = isset( $args['slug'] ) && '' !== $args['slug'] ? sanitize_title( $args['slug'] ) : sanitize_title( $name );
		if ( ! $slug ) {
			return new \WP_Error( 'tfv_theme_slug', __( 'A theme name is required.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$tokens = Design_System::tokens();
		$fonts  = Design_System::fonts();
		$files  = array();

		$files['style.css'] = "/*\n" .
			'Theme Name: ' . $name . "\n" .
			'Author: ' . ( isset( $args['author'] ) ? sanitize_text_field( $args['author'] ) : get_bloginfo( 'name' ) ) . "\n" .
			'Description: ' . ( isset( $args['description'] ) ? sanitize_text_field( $args['description'] ) : 'Block theme exported from TFV Dynamic Studio. Edit colors, fonts, templates, header and footer under Appearance → Editor.' ) . "\n" .
			"Version: 1.0.0\nRequires at least: 6.7\nRequires PHP: 7.4\nLicense: GNU General Public License v2 or later\nText Domain: " . $slug . "\n*/\n";

		$families = array();
		foreach ( array(
			'tfv-heading' => $tokens['heading_font'],
			'tfv-body'    => $tokens['body_font'],
		) as $preset => $font ) {
			if ( ! isset( $fonts[ $font ] ) ) {
				continue;
			}
			$family = array(
				'slug'       => $preset,
				'name'       => 'tfv-heading' === $preset ? 'Heading' : 'Body',
				'fontFamily' => $fonts[ $font ]['stack'],
			);
			$faces  = array();
			$ranges = array(
				'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
				'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
			);
			foreach ( $ranges as $subset => $range ) {
				$base = $font . '-' . $subset . '-wght-normal.woff2';
				$path = TFV_STUDIO_DIR . 'assets/fonts/' . $base;
				if ( ! is_readable( $path ) ) {
					continue;
				}
				$files[ 'assets/fonts/' . $base ] = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled font file.
				$faces[]                          = array(
					'fontFamily'   => $fonts[ $font ]['name'],
					'fontStyle'    => 'normal',
					'fontWeight'   => $fonts[ $font ]['weight'],
					'fontDisplay'  => 'swap',
					'src'          => array( 'file:./assets/fonts/' . $base ),
					'unicodeRange' => $range,
				);
			}
			if ( $faces ) {
				$family['fontFace'] = $faces;
			}
			$families[] = $family;
		}

		$palette = array();
		foreach ( array(
			'primary'     => 'Primary',
			'on_primary'  => 'On primary',
			'accent'      => 'Accent',
			'surface'     => 'Surface',
			'surface_alt' => 'Surface alt',
			'ink'         => 'Ink',
			'muted'       => 'Muted',
			'line'        => 'Line',
		) as $key => $label ) {
			$palette[] = array(
				'slug'  => 'tfv-' . str_replace( '_', '-', $key ),
				'name'  => $label,
				'color' => $tokens[ $key ],
			);
		}
		$theme_json = array(
			'$schema'         => 'https://schemas.wp.org/trunk/theme.json',
			'version'         => 3,
			'settings'        => array(
				'appearanceTools'               => true,
				'useRootPaddingAwareAlignments' => true,
				'color'                         => array(
					'palette'        => $palette,
					'defaultPalette' => false,
				),
				'typography'                    => array(
					'fluid'        => true,
					'fontFamilies' => $families,
					'fontSizes'    => Design_System::font_sizes( $tokens ),
				),
				'spacing'                       => array(
					'spacingSizes' => Design_System::spacing_sizes( $tokens ),
					'units'        => array( 'px', 'em', 'rem', '%', 'vw', 'vh' ),
				),
				'layout'                        => array(
					'contentSize' => $tokens['content_width'] . 'px',
					'wideSize'    => $tokens['wide_width'] . 'px',
				),
			),
			'styles'          => array(
				'color'      => array(
					'background' => 'var(--wp--preset--color--tfv-surface)',
					'text'       => 'var(--wp--preset--color--tfv-ink)',
				),
				'typography' => array(
					'fontFamily' => 'var(--wp--preset--font-family--tfv-body)',
					'fontSize'   => 'var(--wp--preset--font-size--tfv-md)',
					'lineHeight' => '1.6',
				),
				'spacing'    => array(
					'padding'  => array(
						'left'  => 'var(--wp--preset--spacing--tfv-m)',
						'right' => 'var(--wp--preset--spacing--tfv-m)',
					),
					'blockGap' => 'var(--wp--preset--spacing--tfv-m)',
				),
				'elements'   => array(
					'heading' => array(
						'typography' => array(
							'fontFamily'    => 'var(--wp--preset--font-family--tfv-heading)',
							'fontWeight'    => (string) $tokens['heading_weight'],
							'letterSpacing' => $tokens['heading_tracking'] . 'em',
							'textTransform' => $tokens['heading_transform'],
						),
					),
					'h1'      => array( 'typography' => array( 'fontSize' => 'var(--wp--preset--font-size--tfv-display)' ) ),
					'h2'      => array( 'typography' => array( 'fontSize' => 'var(--wp--preset--font-size--tfv-3xl)' ) ),
					'h3'      => array( 'typography' => array( 'fontSize' => 'var(--wp--preset--font-size--tfv-xl)' ) ),
					'link'    => array( 'color' => array( 'text' => 'var(--wp--preset--color--tfv-accent)' ) ),
					'button'  => array(
						'color'      => array(
							'background' => 'var(--wp--preset--color--tfv-primary)',
							'text'       => 'var(--wp--preset--color--tfv-on-primary)',
						),
						'border'     => array( 'radius' => $tokens['button_radius'] . 'px' ),
						'typography' => array( 'textTransform' => $tokens['button_transform'] ),
					),
				),
			),
			'templateParts'   => array(
				array(
					'name'  => 'header',
					'title' => 'Header',
					'area'  => 'header',
				),
				array(
					'name'  => 'footer',
					'title' => 'Footer',
					'area'  => 'footer',
				),
			),
			'customTemplates' => array(),
		);

		$warnings                   = array();
		$part                       = static function ( $area ) use ( &$warnings ) {
			$template = wp_is_block_theme() ? get_block_template( get_stylesheet() . '//' . $area, 'wp_template_part' ) : null;
			if ( $template && '' !== trim( (string) $template->content ) ) {
				// The theme must work without the plugin: convert TFV blocks.
				$report  = array(
					'converted' => array(),
					'kept'      => array(),
				);
				$content = serialize_blocks( Core_Converter::convert( parse_blocks( $template->content ), $report ) );
				if ( $report['kept'] ) {
					$warnings[] = ucfirst( $area ) . ' still uses ' . implode( ', ', array_keys( $report['kept'] ) ) . ', which needs TFV Dynamic Studio. Replace it in the Site Editor or apply a header/footer design first.';
				}
				return $content;
			}
			$designs = 'header' === $area ? Theme_Builder::headers() : Theme_Builder::footers();
			return reset( $designs )['content'];
		};
		$files['parts/header.html'] = $part( 'header' );
		$files['parts/footer.html'] = $part( 'footer' );

		$templates                      = Theme_Builder::templates();
		$files['templates/index.html']  = $templates['tfv-page']['content'];
		$files['templates/page.html']   = $templates['tfv-page']['content'];
		$files['templates/single.html'] = $templates['tfv-detail']['content'];
		foreach ( $templates as $template_slug => $template ) {
			$files[ 'templates/' . $template_slug . '.html' ] = $template['content'];
			$theme_json['customTemplates'][]                  = array(
				'name'      => $template_slug,
				'title'     => wp_strip_all_tags( $template['title'] ),
				'postTypes' => array( 'page', 'post' ),
			);
		}
		$files['theme.json'] = wp_json_encode( $theme_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
		$files['readme.txt'] = '=== ' . $name . " ===\n\nA WordPress block theme. Change colors, fonts, spacing, templates, header and footer under Appearance → Editor.\nCreated from TFV Dynamic Studio; it works without the plugin.\n";
		return array(
			'slug'     => $slug,
			'files'    => $files,
			'warnings' => $warnings,
		);
	}

	/**
	 * Write the theme as a zip to the uploads folder (and optionally install it).
	 *
	 * @param array $args name, slug, author, description, install (bool, needs install_themes).
	 * @return array|\WP_Error
	 */
	public static function export( $args = array() ) {
		if ( ! class_exists( '\\ZipArchive' ) ) {
			return new \WP_Error( 'tfv_no_zip', __( 'The PHP zip extension is not available on this server.', 'tfv-dynamic-studio' ), array( 'status' => 500 ) );
		}
		$built = self::files( $args );
		if ( is_wp_error( $built ) ) {
			return $built;
		}
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'tfv-themes';
		wp_mkdir_p( $dir );
		$file = $dir . '/' . $built['slug'] . '-' . gmdate( 'Ymd-His' ) . '.zip';
		$zip  = new \ZipArchive();
		if ( true !== $zip->open( $file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			return new \WP_Error( 'tfv_zip_failed', __( 'Could not create the theme zip.', 'tfv-dynamic-studio' ), array( 'status' => 500 ) );
		}
		foreach ( $built['files'] as $path => $content ) {
			$zip->addFromString( $built['slug'] . '/' . $path, $content );
		}
		$zip->close();
		$result = array(
			'summary'  => 'Theme exported: ' . $built['slug'],
			'theme'    => $built['slug'],
			'files'    => array_keys( $built['files'] ),
			'warnings' => $built['warnings'],
			'zip_url'  => trailingslashit( $uploads['baseurl'] ) . 'tfv-themes/' . basename( $file ),
			'next'     => 'Download the zip and install it under Appearance → Themes → Add New → Upload, or pass install:true.',
		);
		if ( ! empty( $args['install'] ) ) {
			if ( ! current_user_can( 'install_themes' ) ) {
				return new \WP_Error( 'tfv_cannot_install', __( 'You are not allowed to install themes.', 'tfv-dynamic-studio' ), array( 'status' => 403 ) );
			}
			$target = get_theme_root() . '/' . $built['slug'];
			if ( file_exists( $target ) ) {
				return new \WP_Error( 'tfv_theme_exists', __( 'A theme with this folder name already exists. Choose another slug.', 'tfv-dynamic-studio' ), array( 'status' => 409 ) );
			}
			foreach ( $built['files'] as $path => $content ) {
				wp_mkdir_p( dirname( $target . '/' . $path ) );
				file_put_contents( $target . '/' . $path, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing a new theme folder.
			}
			wp_clean_themes_cache();
			$result['installed'] = true;
			$result['next']      = 'Activate it under Appearance → Themes. The current theme is unchanged until you do.';
		}
		return $result;
	}
}
