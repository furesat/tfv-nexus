<?php
/**
 * Link images to the media library and fill missing alt text on any network site.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Images that are only linked by URL cannot be replaced from the media library,
 * and images without alt text hurt accessibility and SEO. This walks the blocks
 * of pages, posts, templates and template parts and, for each image:
 *
 * - links it to the site's own attachment (core/image "id" + wp-image-N class,
 *   TFV "imageId"), copying the file from another network site when it lives
 *   there (for example a logo uploaded on the main site);
 * - fills an empty alt from the given alts map or the attachment's alt text.
 *
 * Only the image markup and block attributes change, the way the editor would
 * save them, so the blocks stay valid. Every run has a rollback backup.
 */
final class Media_Fix {

	const TYPES    = array( 'page', 'post', 'wp_template', 'wp_template_part', 'wp_block' );
	const STATUSES = array( 'publish', 'draft', 'private', 'pending', 'future' );
	const MAX_POST = 300;

	/**
	 * True while localize() runs: only the plugin's bundled images are handled.
	 *
	 * @var bool
	 */
	private static $assets_only = false;

	/**
	 * Validate a request and preview what would change.
	 *
	 * @param array $payload Request: site_id, post_ids?, alts?, import?.
	 * @return array|\WP_Error Clean data plus 'preview' changes.
	 */
	public static function plan( $payload ) {
		$site_id = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		if ( ! $site_id || ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_media_fix_input', 'Choose an existing site_id.', array( 'status' => 400 ) );
		}
		$alts = array();
		if ( isset( $payload['alts'] ) ) {
			if ( ! is_array( $payload['alts'] ) ) {
				return new \WP_Error( 'tfv_nm_media_fix_input', 'alts must be an object: {"<attachment ID or file name>": "alt text"}.', array( 'status' => 400 ) );
			}
			foreach ( $payload['alts'] as $key => $alt ) {
				if ( ! is_scalar( $alt ) || '' === trim( (string) $alt ) ) {
					continue;
				}
				$alts[ self::key( (string) $key ) ] = sanitize_text_field( (string) $alt );
			}
			ksort( $alts );
		}
		$import = ! isset( $payload['import'] ) || ! empty( $payload['import'] );
		$ids    = array();
		if ( isset( $payload['post_ids'] ) ) {
			$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $payload['post_ids'] ) ) ) );
			sort( $ids );
		}
		$scan = Core::on_site(
			$site_id,
			static function () use ( $ids, $alts, $import ) {
				$posts = self::posts( $ids );
				if ( is_wp_error( $posts ) ) {
					return $posts;
				}
				$changes = array();
				$hashes  = array();
				foreach ( $posts as $post ) {
					$hashes[ $post->ID ] = hash( 'sha256', $post->post_content );
					$found               = array();
					$created             = array();
					self::fix( $post->post_content, $alts, $import, false, $found, $created );
					foreach ( $found as $change ) {
						$changes[] = $post->post_type . ' ' . $post->ID . ' "' . wp_strip_all_tags( get_the_title( $post ) ) . '": ' . $change;
					}
				}
				ksort( $hashes );
				return array(
					'ids'     => array_map( 'intval', array_keys( $hashes ) ),
					'hash'    => hash( 'sha256', wp_json_encode( $hashes ) ),
					'changes' => $changes,
				);
			}
		);
		if ( is_wp_error( $scan ) ) {
			return $scan;
		}
		return array(
			'site_id'  => $site_id,
			'post_ids' => $scan['ids'],
			'alts'     => $alts,
			'import'   => $import,
			'current'  => $scan['hash'],
			'preview'  => $scan['changes'],
		);
	}

	/**
	 * Apply a confirmed run.
	 *
	 * @param array $data Plan.
	 * @return array|\WP_Error
	 */
	public static function apply( $data ) {
		$site_id = (int) $data['site_id'];
		$state   = array(
			'posts'   => array(),
			'created' => array(),
		);
		$backup  = Operations::save_backup( 'fix-media', $site_id, $state );
		$result  = Core::on_site(
			$site_id,
			static function () use ( $data, $backup, &$state ) {
				$posts = self::posts( $data['post_ids'] );
				if ( is_wp_error( $posts ) ) {
					return $posts;
				}
				$changes = array();
				$updated = array();
				foreach ( $posts as $post ) {
					$found   = array();
					$created = array();
					$content = self::fix( $post->post_content, $data['alts'], ! empty( $data['import'] ), true, $found, $created );
					if ( $created ) {
						$state['created'] = array_values( array_unique( array_merge( $state['created'], $created ) ) );
						Operations::update_backup_state( $backup, $state );
					}
					if ( $content === $post->post_content ) {
						continue;
					}
					$state['posts'][ $post->ID ] = $post->post_content;
					Operations::update_backup_state( $backup, $state );
					$saved = wp_update_post(
						wp_slash(
							array(
								'ID'           => $post->ID,
								'post_content' => $content,
							)
						),
						true
					);
					if ( is_wp_error( $saved ) ) {
						return $saved;
					}
					$updated[] = (int) $post->ID;
					foreach ( $found as $change ) {
						$changes[] = $post->post_type . ' ' . $post->ID . ': ' . $change;
					}
				}
				return array(
					'site_id'       => (int) get_current_blog_id(),
					'updated_posts' => $updated,
					'media_created' => $state['created'],
					'changes'       => $changes,
				);
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$result['backup_id'] = $backup;
		return $result;
	}

	/**
	 * Undo a run: restore the content and remove copied media.
	 *
	 * @param int   $site_id Site.
	 * @param array $state Snapshot.
	 * @return true
	 */
	public static function restore( $site_id, $state ) {
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				foreach ( isset( $state['posts'] ) ? (array) $state['posts'] : array() as $id => $content ) {
					wp_update_post(
						wp_slash(
							array(
								'ID'           => (int) $id,
								'post_content' => $content,
							)
						)
					);
				}
				foreach ( isset( $state['created'] ) ? (array) $state['created'] : array() as $id ) {
					wp_delete_attachment( (int) $id, true );
				}
				return true;
			}
		);
	}

	/**
	 * Pages, posts, templates, parts and patterns of the current site
	 * (shared with other content tools).
	 *
	 * @param int[] $ids Explicit IDs, or empty for every eligible post.
	 * @return \WP_Post[]|\WP_Error
	 */
	public static function target_posts( $ids ) {
		return self::posts( $ids );
	}

	/**
	 * Posts to inspect on the current site.
	 *
	 * @param int[] $ids Explicit IDs, or empty for every eligible post.
	 * @return \WP_Post[]|\WP_Error
	 */
	private static function posts( $ids ) {
		if ( $ids ) {
			$posts = array();
			foreach ( $ids as $id ) {
				$post = get_post( $id );
				if ( ! $post || ! in_array( $post->post_type, self::TYPES, true ) || 'trash' === $post->post_status ) {
					return new \WP_Error( 'tfv_nm_media_fix_post', 'Post ' . $id . ' is not a page, post, template, template part or pattern on that site.', array( 'status' => 404 ) );
				}
				$posts[] = $post;
			}
			return $posts;
		}
		return get_posts(
			array(
				'post_type'        => self::TYPES,
				'post_status'      => self::STATUSES,
				'numberposts'      => self::MAX_POST,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Fix the images in one post's content.
	 *
	 * @param string $content Block markup.
	 * @param array  $alts Alt map (normalized keys).
	 * @param bool   $import Copy files from other network sites.
	 * @param bool   $write Create attachments (false: dry run).
	 * @param array  $found Change descriptions.
	 * @param int[]  $created Attachments created.
	 * @return string New content (unchanged in a dry run).
	 */
	private static function fix( $content, $alts, $import, $write, &$found, &$created ) {
		if ( false === strpos( $content, '<!-- wp:' ) ) {
			return $content;
		}
		$blocks  = parse_blocks( $content );
		$changed = self::walk( $blocks, $alts, $import, $write, $found, $created );
		return ( $write && $changed ) ? serialize_blocks( $blocks ) : $content;
	}

	/**
	 * Walk blocks recursively.
	 *
	 * @param array $blocks Blocks (by reference).
	 * @param array $alts Alt map.
	 * @param bool  $import Copy from other sites.
	 * @param bool  $write Write mode.
	 * @param array $found Changes.
	 * @param int[] $created Created attachments.
	 * @return bool Whether anything changed.
	 */
	private static function walk( &$blocks, $alts, $import, $write, &$found, &$created ) {
		$changed = false;
		foreach ( $blocks as &$block ) {
			if ( 'core/image' === $block['blockName'] ) {
				$changed = self::core_image( $block, $alts, $import, $write, $found, $created ) || $changed;
			} elseif ( $block['blockName'] && 0 === strpos( $block['blockName'], 'tfv/' ) ) {
				$changed = self::tfv_image( $block, $alts, $import, $write, $found, $created ) || $changed;
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$changed = self::walk( $block['innerBlocks'], $alts, $import, $write, $found, $created ) || $changed;
			}
		}
		unset( $block );
		return $changed;
	}

	/**
	 * Fix one core/image block (attributes and saved markup).
	 *
	 * @param array $block Block (by reference).
	 * @param array $alts Alt map.
	 * @param bool  $import Copy from other sites.
	 * @param bool  $write Write mode.
	 * @param array $found Changes.
	 * @param int[] $created Created attachments.
	 * @return bool Changed.
	 */
	private static function core_image( &$block, $alts, $import, $write, &$found, &$created ) {
		$html = (string) $block['innerHTML'];
		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( ! $tags->next_tag( 'img' ) ) {
			return false;
		}
		$src  = (string) $tags->get_attribute( 'src' );
		$alt  = (string) $tags->get_attribute( 'alt' );
		$id   = isset( $block['attrs']['id'] ) ? absint( $block['attrs']['id'] ) : 0;
		$name = self::file_label( $src );
		$link = null;
		if ( $src && ( ! $id || 'attachment' !== get_post_type( $id ) ) ) {
			$link = self::resolve( $src, $import, $write, $created, $alt );
			if ( ! $link ) {
				return false;
			}
			$found[] = $name . ': ' . ( $link['imported'] ? 'copy into this media library and link by ID' : 'link to media ID ' . $link['id'] );
		}
		$target_id = $link ? $link['id'] : $id;
		$new_alt   = '' === trim( $alt ) ? self::alt_for( $target_id, $src, $alts ) : '';
		if ( '' !== $new_alt ) {
			$found[] = $name . ': alt "' . $new_alt . '"';
		}
		if ( ! $write || ( ! $link && '' === $new_alt ) ) {
			return false;
		}
		$replace            = static function ( $markup ) use ( $link, $new_alt ) {
			$p = new \WP_HTML_Tag_Processor( $markup );
			if ( ! $p->next_tag( 'img' ) ) {
				return $markup;
			}
			if ( $link ) {
				$p->set_attribute( 'src', $link['url'] );
				$class = (string) $p->get_attribute( 'class' );
				$class = trim( preg_replace( '~\bwp-image-\d+\b~', '', $class ) . ' wp-image-' . $link['id'] );
				$p->set_attribute( 'class', preg_replace( '~\s+~', ' ', $class ) );
			}
			if ( '' !== $new_alt ) {
				$p->set_attribute( 'alt', $new_alt );
			}
			return $p->get_updated_html();
		};
		$block['innerHTML'] = $replace( $html );
		foreach ( $block['innerContent'] as $i => $piece ) {
			if ( is_string( $piece ) && false !== stripos( $piece, '<img' ) ) {
				$block['innerContent'][ $i ] = $replace( $piece );
			}
		}
		if ( $link ) {
			$block['attrs']['id'] = $link['id'];
		}
		if ( '' !== $new_alt && isset( $block['attrs']['alt'] ) ) {
			$block['attrs']['alt'] = $new_alt;
		}
		return true;
	}

	/**
	 * Fix a TFV block's imageUrl/imageId/imageAlt and gallery images.
	 *
	 * @param array $block Block (by reference).
	 * @param array $alts Alt map.
	 * @param bool  $import Copy from other sites.
	 * @param bool  $write Write mode.
	 * @param array $found Changes.
	 * @param int[] $created Created attachments.
	 * @return bool Changed.
	 */
	private static function tfv_image( &$block, $alts, $import, $write, &$found, &$created ) {
		$attrs   = isset( $block['attrs'] ) ? $block['attrs'] : array();
		$changed = false;
		if ( ! empty( $attrs['imageUrl'] ) ) {
			$id   = isset( $attrs['imageId'] ) ? absint( $attrs['imageId'] ) : 0;
			$name = self::file_label( $attrs['imageUrl'] );
			if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
				$link = self::resolve( $attrs['imageUrl'], $import, $write, $created, isset( $attrs['imageAlt'] ) ? (string) $attrs['imageAlt'] : '' );
				if ( $link ) {
					$found[] = $name . ': ' . ( $link['imported'] ? 'copy into this media library and link by ID' : 'link to media ID ' . $link['id'] );
					if ( $write ) {
						$attrs['imageId']  = $link['id'];
						$attrs['imageUrl'] = $link['url'];
						$changed           = true;
					}
					$id = $link['id'];
				}
			}
			if ( array_key_exists( 'imageAlt', $attrs ) || isset( $block['attrs']['imageId'] ) ) {
				if ( '' === trim( isset( $attrs['imageAlt'] ) ? (string) $attrs['imageAlt'] : '' ) ) {
					$alt = self::alt_for( $id, $attrs['imageUrl'], $alts );
					if ( '' !== $alt ) {
						$found[] = $name . ': alt "' . $alt . '"';
						if ( $write ) {
							$attrs['imageAlt'] = $alt;
							$changed           = true;
						}
					}
				}
			}
		}
		if ( ! empty( $attrs['images'] ) && is_array( $attrs['images'] ) ) {
			foreach ( $attrs['images'] as $i => $image ) {
				if ( ! is_array( $image ) || empty( $image['url'] ) ) {
					continue;
				}
				$image_id = isset( $image['id'] ) ? absint( $image['id'] ) : 0;
				if ( ! $image_id || 'attachment' !== get_post_type( $image_id ) ) {
					$link = self::resolve( $image['url'], $import, $write, $created, isset( $image['alt'] ) ? (string) $image['alt'] : '' );
					if ( $link ) {
						$found[] = self::file_label( $image['url'] ) . ': ' . ( $link['imported'] ? 'copy into this media library and link by ID' : 'link to media ID ' . $link['id'] );
						if ( $write ) {
							$attrs['images'][ $i ]['id']  = $link['id'];
							$attrs['images'][ $i ]['url'] = $link['url'];
							$changed                      = true;
						}
					}
				}
				if ( '' !== trim( isset( $image['alt'] ) ? (string) $image['alt'] : '' ) ) {
					continue;
				}
				$alt = self::alt_for( isset( $image['id'] ) ? absint( $image['id'] ) : 0, $image['url'], $alts );
				if ( '' !== $alt ) {
					$found[] = self::file_label( $image['url'] ) . ': alt "' . $alt . '"';
					if ( $write ) {
						$attrs['images'][ $i ]['alt'] = $alt;
						$changed                      = true;
					}
				}
			}
		}
		if ( $changed ) {
			$block['attrs'] = $attrs;
		}
		return $changed;
	}

	/**
	 * Find (or copy) the attachment behind an image URL on the current site.
	 *
	 * @param string $url Image URL.
	 * @param bool   $import Copy from another network site.
	 * @param bool   $write Write mode (false: only report).
	 * @param int[]  $created Created attachments.
	 * @param string $alt Alt text for a newly imported bundled image.
	 * @return array|null { id, url, imported }.
	 */
	private static function resolve( $url, $import, $write, &$created, $alt = '' ) {
		$id = self::$assets_only ? 0 : self::local_id( $url );
		if ( $id ) {
			return array(
				'id'       => $id,
				'url'      => self::sized_url( $id, $url ),
				'imported' => false,
			);
		}
		$asset = self::plugin_asset( $url );
		if ( $asset ) {
			if ( ! $import ) {
				return null;
			}
			if ( ! $write ) {
				return array(
					'id'       => 0,
					'url'      => $url,
					'imported' => true,
				);
			}
			$id = self::import_asset( $asset, $alt, $created );
			return $id ? array(
				'id'       => $id,
				'url'      => (string) wp_get_attachment_url( $id ),
				'imported' => true,
			) : null;
		}
		if ( self::$assets_only || ! $import || ! is_multisite() ) {
			return null;
		}
		$here = (int) get_current_blog_id();
		foreach ( get_sites(
			array(
				'number'  => 200,
				'deleted' => 0,
			)
		) as $site ) {
			$from = (int) $site->blog_id;
			if ( $from === $here ) {
				continue;
			}
			$source_id = (int) Core::on_site(
				$from,
				static function () use ( $url ) {
					$uploads = wp_get_upload_dir();
					if ( empty( $uploads['baseurl'] ) || 0 !== strpos( set_url_scheme( $url ), set_url_scheme( trailingslashit( $uploads['baseurl'] ) ) ) ) {
						return 0;
					}
					// The main site's base URL is a prefix of every subsite's.
					if ( preg_match( '~/sites/\d+/~', substr( set_url_scheme( $url ), strlen( set_url_scheme( $uploads['baseurl'] ) ) ) ) ) {
						return 0;
					}
					return self::local_id( $url );
				}
			);
			if ( ! $source_id ) {
				continue;
			}
			if ( ! $write ) {
				return array(
					'id'       => 0,
					'url'      => $url,
					'imported' => true,
				);
			}
			// Reuses an earlier copy of the same file; only new copies land in $created.
			$new_id = Sync::clone_image( $from, $here, $source_id, $created );
			if ( is_wp_error( $new_id ) || ! $new_id ) {
				return null;
			}
			return array(
				'id'       => (int) $new_id,
				'url'      => self::sized_url( (int) $new_id, $url ),
				'imported' => true,
			);
		}
		return null;
	}

	/**
	 * Move the plugin's bundled images in a piece of block markup into the
	 * current site's media library and link them by ID (with their alt text).
	 * Used when content is saved, so patterns, kits, blueprints and AI output
	 * never leave images that the customer cannot replace.
	 *
	 * @param string $content Block markup.
	 * @return string
	 */
	public static function localize( $content ) {
		if ( ! is_string( $content ) || false === strpos( str_replace( '\\/', '/', $content ), wp_parse_url( TFV_STUDIO_URL, PHP_URL_PATH ) ) ) {
			return $content;
		}
		$found             = array();
		$created           = array();
		self::$assets_only = true;
		try {
			return self::fix( $content, array(), true, true, $found, $created );
		} finally {
			self::$assets_only = false;
		}
	}

	/**
	 * Hook: localize bundled images when a page, post, template or part is saved.
	 *
	 * @param array $data Slashed post data.
	 * @return array
	 */
	public static function on_save( $data ) {
		if ( empty( $data['post_type'] ) || ! in_array( $data['post_type'], self::TYPES, true ) || empty( $data['post_content'] ) ) {
			return $data;
		}
		/**
		 * Whether bundled TFV images are moved into the media library on save.
		 *
		 * @param bool  $enabled Default true.
		 * @param array $data    Post data.
		 */
		if ( ! apply_filters( 'tfv_studio_localize_media', true, $data ) ) {
			return $data;
		}
		$content = wp_unslash( $data['post_content'] );
		$fixed   = self::localize( $content );
		if ( $fixed !== $content ) {
			$data['post_content'] = wp_slash( $fixed );
		}
		return $data;
	}

	/**
	 * Local file of an image bundled with the plugin, for its URL.
	 *
	 * @param string $url URL.
	 * @return string Absolute path, or '' when the URL is not a bundled image.
	 */
	private static function plugin_asset( $url ) {
		$base = set_url_scheme( TFV_STUDIO_URL, 'https' );
		$url  = set_url_scheme( strtok( (string) $url, '?#' ), 'https' );
		if ( 0 !== strpos( $url, $base ) || ! preg_match( '~\.(jpe?g|png|webp|gif|avif)$~i', $url ) ) {
			return '';
		}
		$file = realpath( TFV_STUDIO_DIR . rawurldecode( substr( $url, strlen( $base ) ) ) );
		$root = realpath( TFV_STUDIO_DIR );
		return ( $file && $root && 0 === strpos( $file, $root . DIRECTORY_SEPARATOR ) && is_file( $file ) ) ? $file : '';
	}

	/**
	 * Import a bundled image once per site and return its attachment ID.
	 *
	 * @param string $file Absolute path inside the plugin.
	 * @param string $alt Alt text for the attachment.
	 * @param int[]  $created Created attachments.
	 * @return int
	 */
	private static function import_asset( $file, $alt, &$created ) {
		$key = substr( $file, strlen( realpath( TFV_STUDIO_DIR ) ) + 1 );
		$map = get_option( 'tfv_studio_asset_media', array() );
		$map = is_array( $map ) ? $map : array();
		if ( ! empty( $map[ $key ] ) && 'attachment' === get_post_type( (int) $map[ $key ] ) ) {
			return (int) $map[ $key ];
		}
		$bytes = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Verified local file inside the plugin.
		if ( false === $bytes ) {
			return 0;
		}
		$upload = wp_upload_bits( 'tfv-' . wp_basename( $file ), null, $bytes );
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$type = wp_check_filetype( $upload['file'] );
		$id   = wp_insert_attachment(
			array(
				'post_title'     => '' !== trim( $alt ) ? sanitize_text_field( $alt ) : sanitize_file_name( pathinfo( $file, PATHINFO_FILENAME ) ),
				'post_status'    => 'inherit',
				'post_mime_type' => $type['type'] ? $type['type'] : 'image/jpeg',
			),
			$upload['file']
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		// Video and audio metadata (wp_read_video_metadata) live in media.php.
		require_once ABSPATH . 'wp-admin/includes/media.php';
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		if ( '' !== trim( $alt ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		}
		$map[ $key ] = (int) $id;
		update_option( 'tfv_studio_asset_media', $map, false );
		$created[] = (int) $id;
		return (int) $id;
	}

	/**
	 * Attachment ID for a URL on the current site (also for resized copies).
	 *
	 * @param string $url URL.
	 * @return int
	 */
	private static function local_id( $url ) {
		$id = attachment_url_to_postid( $url );
		if ( ! $id ) {
			$full = preg_replace( '~-\d+x\d+(\.[a-z0-9]+)$~i', '$1', $url );
			$id   = $full !== $url ? attachment_url_to_postid( $full ) : 0;
		}
		if ( ! $id ) {
			$scaled = preg_replace( '~(\.[a-z0-9]+)$~i', '-scaled$1', preg_replace( '~-\d+x\d+(\.[a-z0-9]+)$~i', '$1', $url ) );
			$id     = attachment_url_to_postid( $scaled );
		}
		return (int) $id;
	}

	/**
	 * URL of the attachment in the same size as the original URL, if it has one.
	 *
	 * @param int    $id Attachment.
	 * @param string $url Original URL.
	 * @return string
	 */
	private static function sized_url( $id, $url ) {
		$full = (string) wp_get_attachment_url( $id );
		if ( preg_match( '~-(\d+)x(\d+)\.[a-z0-9]+$~i', $url, $size ) ) {
			$meta = wp_get_attachment_metadata( $id );
			foreach ( isset( $meta['sizes'] ) ? (array) $meta['sizes'] : array() as $name => $info ) {
				if ( isset( $info['width'], $info['height'] ) && (int) $info['width'] === (int) $size[1] && (int) $info['height'] === (int) $size[2] ) {
					$sized = wp_get_attachment_image_url( $id, $name );
					return $sized ? $sized : $full;
				}
			}
		}
		return $full;
	}

	/**
	 * Alt text for an image: from the alts map (ID or file name), then the
	 * attachment's own alt text.
	 *
	 * @param int    $id Attachment on this site (0 when unknown).
	 * @param string $url Image URL.
	 * @param array  $alts Alt map.
	 * @return string
	 */
	private static function alt_for( $id, $url, $alts ) {
		if ( self::$assets_only ) {
			return '';
		}
		if ( $id && isset( $alts[ (string) $id ] ) ) {
			return $alts[ (string) $id ];
		}
		$key = self::key( $url );
		if ( isset( $alts[ $key ] ) ) {
			return $alts[ $key ];
		}
		if ( $id ) {
			$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			if ( '' !== $alt ) {
				return $alt;
			}
		}
		return '';
	}

	/**
	 * Normalized alts key: an attachment ID, or a file name without folder,
	 * size suffix and extension.
	 *
	 * @param string $value ID, file name or URL.
	 * @return string
	 */
	private static function key( $value ) {
		$value = trim( $value );
		if ( ctype_digit( $value ) ) {
			return $value;
		}
		$path = (string) wp_parse_url( $value, PHP_URL_PATH );
		$base = strtolower( wp_basename( '' !== $path ? $path : $value ) );
		$base = preg_replace( '~\.[a-z0-9]+$~', '', $base );
		return preg_replace( '~-(\d+x\d+|scaled)$~', '', $base );
	}

	/**
	 * Short file label for change lists.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function file_label( $url ) {
		return wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}
}
