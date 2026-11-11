<?php
/**
 * Read and update the Global Styles (Styles panel) of any network site.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Works on the site's own user Global Styles record (the one the Site Editor
 * Styles panel edits), so every change stays visible and editable there and
 * WordPress keeps a revision. Each write has a network backup for rollback.
 */
final class Global_Styles {

	const MAX_CSS = 262144;

	/**
	 * The site's user Global Styles post, created when missing.
	 *
	 * @param bool $create Create when missing.
	 * @return \WP_Post|null
	 */
	private static function post( $create = false ) {
		if ( ! class_exists( '\\WP_Theme_JSON_Resolver' ) || ! wp_is_block_theme() ) {
			return null;
		}
		$data = \WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), $create );
		return ! empty( $data['ID'] ) ? get_post( (int) $data['ID'] ) : null;
	}

	/**
	 * Read Global Styles of a site.
	 *
	 * @param int  $site_id Site.
	 * @param bool $include_css Return the custom CSS text (default true).
	 * @return array|\WP_Error
	 */
	public static function read( $site_id, $include_css = true ) {
		if ( ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown site.', array( 'status' => 404 ) );
		}
		return Core::on_site(
			$site_id,
			static function () use ( $include_css ) {
				if ( ! wp_is_block_theme() ) {
					return new \WP_Error( 'tfv_nm_not_block_theme', 'The site does not use a block theme.', array( 'status' => 409 ) );
				}
				$post = self::post();
				$json = $post ? json_decode( $post->post_content, true ) : array();
				$json = is_array( $json ) ? $json : array();
				$css  = isset( $json['styles']['css'] ) ? (string) $json['styles']['css'] : '';
				$out  = array(
					'site_id'       => (int) get_current_blog_id(),
					'theme'         => get_stylesheet(),
					'post_id'       => $post ? (int) $post->ID : 0,
					'modified_gmt'  => $post ? $post->post_modified_gmt : '',
					'settings'      => isset( $json['settings'] ) ? $json['settings'] : new \stdClass(),
					'styles'        => isset( $json['styles'] ) ? array_diff_key( $json['styles'], array( 'css' => true ) ) : new \stdClass(),
					'css_length'    => strlen( $css ),
					'css_important' => substr_count( $css, '!important' ),
					'css_hash'      => hash( 'sha256', $css ),
				);
				if ( $include_css ) {
					$out['css'] = $css;
				}
				return $out;
			}
		);
	}

	/**
	 * Validate an update.
	 *
	 * @param array $payload site_id, css?, palette_add?, expected_css_hash?.
	 * @return array|\WP_Error
	 */
	public static function plan( $payload ) {
		$site_id = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		if ( ! $site_id || ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_site_missing', 'Unknown site.', array( 'status' => 404 ) );
		}
		$clean = array( 'site_id' => $site_id );
		if ( isset( $payload['css'] ) ) {
			$css = (string) $payload['css'];
			if ( strlen( $css ) > self::MAX_CSS ) {
				return new \WP_Error( 'tfv_nm_css_size', 'CSS exceeds 256 KiB.', array( 'status' => 413 ) );
			}
			if ( false !== stripos( $css, '</style' ) ) {
				return new \WP_Error( 'tfv_nm_css_invalid', 'CSS must not contain a closing style tag.', array( 'status' => 400 ) );
			}
			$clean['css'] = $css;
		}
		if ( isset( $payload['palette_add'] ) ) {
			if ( ! is_array( $payload['palette_add'] ) ) {
				return new \WP_Error( 'tfv_nm_palette', 'palette_add must be a list of {slug, name, color}.', array( 'status' => 400 ) );
			}
			$palette = array();
			foreach ( $payload['palette_add'] as $entry ) {
				$slug  = isset( $entry['slug'] ) ? sanitize_title( $entry['slug'] ) : '';
				$color = isset( $entry['color'] ) ? sanitize_hex_color( $entry['color'] ) : '';
				if ( ! $slug || ! $color ) {
					return new \WP_Error( 'tfv_nm_palette', 'Each palette entry needs a slug and a hex color.', array( 'status' => 400 ) );
				}
				$palette[] = array(
					'slug'  => $slug,
					'name'  => isset( $entry['name'] ) ? sanitize_text_field( $entry['name'] ) : $slug,
					'color' => $color,
				);
			}
			$clean['palette_add'] = $palette;
		}
		if ( ! isset( $clean['css'] ) && ! isset( $clean['palette_add'] ) ) {
			return new \WP_Error( 'tfv_nm_global_styles_empty', 'Give css and/or palette_add.', array( 'status' => 400 ) );
		}
		$current = self::read( $site_id, false );
		if ( is_wp_error( $current ) ) {
			return $current;
		}
		if ( ! empty( $payload['expected_css_hash'] ) && ! hash_equals( (string) $payload['expected_css_hash'], $current['css_hash'] ) ) {
			return new \WP_Error( 'tfv_nm_global_styles_changed', 'The site CSS changed since you read it; read it again with get-global-styles.', array( 'status' => 409 ) );
		}
		$clean['current_css_hash'] = $current['css_hash'];
		return $clean;
	}

	/**
	 * Apply an update with a backup.
	 *
	 * @param array $data Plan.
	 * @return array|\WP_Error
	 */
	public static function apply( $data ) {
		$site_id = (int) $data['site_id'];
		$result  = Core::on_site(
			$site_id,
			static function () use ( $data, $site_id ) {
				$post = self::post( true );
				if ( ! $post ) {
					return new \WP_Error( 'tfv_nm_not_block_theme', 'The site does not use a block theme.', array( 'status' => 409 ) );
				}
				$json = json_decode( $post->post_content, true );
				$json = is_array( $json ) ? $json : array(
					'version'                     => 3,
					'isGlobalStylesUserThemeJSON' => true,
				);
				$css  = isset( $json['styles']['css'] ) ? (string) $json['styles']['css'] : '';
				if ( ! hash_equals( $data['current_css_hash'], hash( 'sha256', $css ) ) ) {
					return new \WP_Error( 'tfv_nm_global_styles_changed', 'The site CSS changed since the preview.', array( 'status' => 409 ) );
				}
				$backup = Operations::save_backup(
					'update-global-styles',
					$site_id,
					array(
						'post_id' => (int) $post->ID,
						'content' => $post->post_content,
					)
				);
				if ( isset( $data['css'] ) ) {
					$json['styles']['css'] = $data['css'];
				}
				if ( isset( $data['palette_add'] ) ) {
					// User palettes are stored either as a plain list or keyed by origin ("custom").
					$stored = isset( $json['settings']['color']['palette'] ) && is_array( $json['settings']['color']['palette'] ) ? $json['settings']['color']['palette'] : array();
					$flat   = ! $stored || isset( $stored[0] );
					$custom = $flat ? $stored : ( isset( $stored['custom'] ) && is_array( $stored['custom'] ) ? $stored['custom'] : array() );
					$index  = array();
					foreach ( $custom as $i => $entry ) {
						if ( isset( $entry['slug'] ) ) {
							$index[ $entry['slug'] ] = $i;
						}
					}
					foreach ( $data['palette_add'] as $entry ) {
						if ( isset( $index[ $entry['slug'] ] ) ) {
							$custom[ $index[ $entry['slug'] ] ] = $entry;
						} else {
							$custom[] = $entry;
						}
					}
					if ( $flat ) {
						$json['settings']['color']['palette'] = array_values( $custom );
					} else {
						$json['settings']['color']['palette']['custom'] = array_values( $custom );
					}
				}
				$saved = wp_update_post(
					wp_slash(
						array(
							'ID'           => (int) $post->ID,
							'post_content' => wp_json_encode( $json ),
						)
					),
					true
				);
				if ( is_wp_error( $saved ) ) {
					return $saved;
				}
				self::flush();
				$after = json_decode( get_post( $post->ID )->post_content, true );
				$css   = isset( $after['styles']['css'] ) ? (string) $after['styles']['css'] : '';
				return array(
					'site_id'       => $site_id,
					'post_id'       => (int) $post->ID,
					'css_length'    => strlen( $css ),
					'css_important' => substr_count( $css, '!important' ),
					'css_hash'      => hash( 'sha256', $css ),
					'backup_id'     => $backup,
				);
			}
		);
		return $result;
	}

	/**
	 * Restore from a backup.
	 *
	 * @param int   $site_id Site.
	 * @param array $state Backup.
	 * @return true|\WP_Error
	 */
	public static function restore( $site_id, $state ) {
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				if ( ! get_post( (int) $state['post_id'] ) ) {
					return new \WP_Error( 'tfv_nm_restore_missing', 'Global Styles record missing.', array( 'status' => 409 ) );
				}
				wp_update_post(
					wp_slash(
						array(
							'ID'           => (int) $state['post_id'],
							'post_content' => $state['content'],
						)
					)
				);
				self::flush();
				return true;
			}
		);
	}

	/**
	 * Drop cached stylesheets so visitors get the new styles at once.
	 */
	private static function flush() {
		if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}
		delete_transient( 'global_styles' );
		delete_transient( 'global_styles_' . get_stylesheet() );
	}
}
