<?php
/**
 * Durable, bounded native clone migration projects.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/**
 * One active project per staging site, up to 500 source URLs. Each call
 * checkpoints one page capture, one image import, or one draft verification.
 * Never overwrite an existing post, execute source code, or publish a page.
 */
final class Clone_Project {
	const OPTION    = 'tfv_studio_clone_project_v1';
	const MAX_PAGES = 500;
	const MAX_STATE = 4194304;

	/**
	 * Dispatch a project operation with gateway-selected identity.
	 *
	 * @param string        $operation Fixed route.
	 * @param array         $args Validated operation arguments.
	 * @param callable|null $fixture Trusted test transport, never an MCP argument.
	 * @return array
	 * @throws \RuntimeException Invalid identity or operation.
	 */
	public static function execute( $operation, array $args, $fixture = null ) {
		if ( ! is_multisite() || ! current_user_can( 'manage_options' ) || ! is_super_admin( get_current_user_id() ) || get_current_user_id() < 1 ) {
			throw new \RuntimeException( 'Network Owner required.' );
		}
		if ( in_array( $operation, array( 'status', 'verify' ), true ) ) {
			$state = self::load( $args['project_id'] ?? '', 'status' === $operation );
			return 'status' === $operation ? self::status( $state, $args ) : self::verify( $state, $args );
		}
		return Clone_Local::project_unit(
			static function () use ( $operation, $args, $fixture ) {
				if ( 'start' === $operation ) {
					return self::start( $args );
				}
				$state = self::load( $args['project_id'] ?? '' );
				if ( 'close' === $operation ) {
					if ( true !== ( $args['confirm'] ?? false ) ) {
						throw new \RuntimeException( 'Explicit project close confirmation required.' );
					}
					$report = self::status( $state, array() );
					if ( ! delete_option( self::OPTION ) ) {
						throw new \RuntimeException( 'Project cleanup failed.' );
					}
					$report['closed']          = true;
					$report['drafts_retained'] = true;
					return $report;
				}
				self::staging();
				if ( 'enqueue' === $operation ) {
					$urls = $args['seed_urls'] ?? array();
					if ( ! is_array( $urls ) || ! $urls || count( $urls ) > 100 || array_values( $urls ) !== $urls ) {
						throw new \RuntimeException( 'Supply between one and 100 additional approved page URLs.' );
					}
					foreach ( $urls as $url ) {
						self::enqueue( $state, $url, true );
					}
					self::save( $state );
					return self::status( $state, array() );
				}
				if ( 'retry' === $operation ) {
					return self::retry( $state, $args );
				}
				if ( 'step' === $operation ) {
					return self::run_units( $state, $args, $fixture );
				}
				throw new \RuntimeException( 'Unknown clone project operation.' );
			}
		);
	}

	/**
	 * Require a selected, explicitly noindex non-root staging site.
	 *
	 * @throws \RuntimeException Unsafe destination.
	 */
	private static function staging() {
		if ( is_main_site() || '0' !== (string) get_option( 'blog_public' ) ) {
			throw new \RuntimeException( 'Clone projects require a non-main site with search indexing disabled. No existing site settings are changed.' );
		}
	}

	/**
	 * Validate a bounded list of public hostnames.
	 *
	 * @param array $hosts Caller-approved host list.
	 * @return array
	 * @throws \RuntimeException Invalid list.
	 */
	private static function hosts( array $hosts ) {
		if ( count( $hosts ) > 15 || array_values( $hosts ) !== $hosts ) {
			throw new \RuntimeException( 'Invalid hostname allowlist.' );
		}
		$result = array();
		foreach ( $hosts as $host ) {
			if ( ! is_string( $host ) || ! preg_match( '/^[a-zA-Z0-9.-]+$/D', $host ) ) {
				throw new \RuntimeException( 'Expected hostnames, not URLs.' );
			}
			$result[] = Clone_Http::parse( 'https://' . $host . '/' )['host'];
		}
		return array_values( array_unique( $result ) );
	}

	/**
	 * Create a project without consuming legacy snapshot slots.
	 *
	 * @param array $args Authorized source and project options.
	 * @return array
	 * @throws \RuntimeException Invalid source or existing project.
	 */
	private static function start( array $args ) {
		self::staging();
		if ( true !== ( $args['authorized'] ?? false ) || false !== get_option( self::OPTION, false ) ) {
			throw new \RuntimeException( 'Explicit source/asset authorization and an empty project slot are required. Close any prior project explicitly.' );
		}
		$source = Clone_Http::parse( $args['url'] ?? '' );
		$max    = $args['max_pages'] ?? self::MAX_PAGES;
		$seeds  = $args['seed_urls'] ?? array();
		if ( ! is_int( $max ) || $max < 1 || $max > self::MAX_PAGES || ! is_array( $seeds ) || count( $seeds ) > 100 ) {
			throw new \RuntimeException( 'Invalid project page or seed budget.' );
		}
		$state = array(
			'project_id'         => bin2hex( random_bytes( 16 ) ),
			'site_id'            => (int) get_current_blog_id(),
			'actor_id'           => (int) get_current_user_id(),
			'source'             => $source['url'],
			'alias_hosts'        => array_values( array_diff( self::hosts( $args['alias_hosts'] ?? array() ), array( $source['host'] ) ) ),
			'asset_hosts'        => self::hosts( $args['asset_hosts'] ?? array() ),
			'max_pages'          => $max,
			'created'            => time(),
			'revision'           => 0,
			'frontier_truncated' => false,
			'rows'               => array(),
			'active'             => null,
		);
		if ( count( $state['alias_hosts'] ) > 14 ) {
			throw new \RuntimeException( 'At most 14 alias hosts plus the source host may be used in a project.' );
		}
		foreach ( array_merge( array( $source['url'] ), $seeds ) as $url ) {
			self::enqueue( $state, $url, true );
		}
		self::save( $state );
		return self::status( $state, array() );
	}

	/**
	 * Add an approved, deduplicated source URL to the durable frontier.
	 *
	 * @param array  $state Project checkpoint.
	 * @param string $url Discovered or explicitly seeded URL.
	 * @param bool   $strict Reject invalid explicit seeds.
	 * @throws \RuntimeException Invalid explicit seed.
	 */
	private static function enqueue( array &$state, $url, $strict = false ) {
		try {
			$p     = Clone_Http::parse( $url );
			$hosts = array_merge( array( Clone_Http::parse( $state['source'] )['host'] ), $state['alias_hosts'] );
			if ( strlen( $p['url'] ) > 1024 || false !== strpos( $p['url'], '?' ) || ! in_array( $p['host'], $hosts, true ) ) {
				throw new \RuntimeException( 'Project URLs must be approved public pages without a query string, at most 1024 bytes.' );
			}
		} catch ( \RuntimeException $e ) {
			if ( $strict ) {
				throw $e;
			}
			return;
		}
		$key = hash( 'sha256', $p['url'] );
		if ( isset( $state['rows'][ $key ] ) ) {
			return;
		}
		if ( count( $state['rows'] ) >= $state['max_pages'] ) {
			$state['frontier_truncated'] = true;
			return;
		}
		$state['rows'][ $key ] = array(
			'url'      => $p['url'],
			'state'    => 'queued',
			'attempts' => 0,
		);
	}

	/**
	 * Read a project only for its selected site and actor.
	 *
	 * @param string $id Project identifier.
	 * @param bool   $allow_current Allow the owning actor to recover the current ID via status.
	 * @return array
	 * @throws \RuntimeException Missing or foreign project.
	 */
	private static function load( $id, $allow_current = false ) {
		$state = get_option( self::OPTION, false );
		if ( $allow_current && '' === $id && is_array( $state ) ) {
			$id = $state['project_id'] ?? '';
		}
		if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $id ) || ! is_array( $state ) ) {
			throw new \RuntimeException( 'Project not found.' );
		}
		$stored_id = $state['project_id'] ?? '';
		$site_id   = $state['site_id'] ?? 0;
		$actor_id  = $state['actor_id'] ?? 0;
		if ( $id !== $stored_id || (int) get_current_blog_id() !== $site_id || (int) get_current_user_id() !== $actor_id ) {
			throw new \RuntimeException( 'Project not found.' );
		}
		return $state;
	}

	/**
	 * Persist one complete atomic option checkpoint, never autoloaded.
	 *
	 * @param array $state Project checkpoint.
	 * @throws \RuntimeException Budget or database failure.
	 */
	private static function save( array &$state ) {
		++$state['revision'];
		$state['updated'] = time();
		$encoded          = wp_json_encode( $state );
		if ( ! is_string( $encoded ) || strlen( $encoded ) > self::MAX_STATE || ! update_option( self::OPTION, $state, false ) ) {
			throw new \RuntimeException( 'Project checkpoint could not be saved within the database budget. Prior checkpoint retained; retry safely.' );
		}
	}

	/**
	 * Batch several small units of the same page while keeping one capture
	 * maximum per request and checkpointing after every unit. PHP/media hooks
	 * may still hit the host's own hard timeout; no new work starts late.
	 *
	 * @param array         $state Project checkpoint.
	 * @param array         $args Bounded batch size.
	 * @param callable|null $fixture Trusted test transport.
	 * @return array
	 * @throws \RuntimeException Invalid unit budget.
	 */
	private static function run_units( array $state, array $args, $fixture ) {
		$max = $args['max_units'] ?? 1;
		if ( ! is_int( $max ) || $max < 1 || $max > 5 ) {
			throw new \RuntimeException( 'max_units must be between 1 and 5.' );
		}
		$deadline = microtime( true ) + Clone_Local::MAX_SECONDS;
		$units    = 0;
		while ( $units < $max ) {
			if ( $units && ( ! is_array( $state['active'] ) || microtime( true ) + 8 > $deadline ) ) {
				break;
			}
			if ( is_array( $state['active'] ) && 'blocked' === $state['rows'][ $state['active']['key'] ]['state'] ) {
				break;
			}
			$before = $state['revision'];
			$result = self::step( $state, $fixture );
			$after  = $result['revision'];
			if ( $before === $after ) {
				break;
			}
			++$units;
			$state = self::load( $state['project_id'] );
		}
		return self::status( $state, array() ) + array(
			'units_run' => $units,
			'max_units' => $max,
		);
	}

	/**
	 * Advance one bounded unit. Capture, media and draft verification are
	 * separate calls; unfinished work remains in the previous checkpoint.
	 *
	 * @param array         $state Project checkpoint.
	 * @param callable|null $fixture Trusted test transport.
	 * @return array
	 * @throws \RuntimeException Transfer failure requiring review.
	 */
	private static function step( array $state, $fixture ) {
		if ( is_array( $state['active'] ) ) {
			$key = $state['active']['key'];
			try {
				self::advance( $state );
			} catch ( \RuntimeException $e ) {
				$state['rows'][ $key ]['state'] = 'blocked';
				$state['rows'][ $key ]['error'] = 'Transfer or verification blocked; retry after checking the destination, or explicitly skip.';
				self::save( $state );
				return self::status( $state, array() );
			}
			self::save( $state );
			return self::status( $state, array() );
		}
		$key = '';
		foreach ( $state['rows'] as $candidate => $row ) {
			if ( 'queued' === $row['state'] ) {
				$key = $candidate;
				break;
			}
		}
		if ( '' === $key ) {
			return self::status( $state, array() );
		}
		$row = $state['rows'][ $key ];
		++$row['attempts'];
		try {
			$record = Clone_Local::project_capture(
				array(
					'site_id'     => $state['site_id'],
					'actor_id'    => $state['actor_id'],
					'url'         => $row['url'],
					'authorized'  => true,
					'alias_hosts' => array_values( array_unique( array_merge( array( Clone_Http::parse( $state['source'] )['host'] ), $state['alias_hosts'] ) ) ),
					'asset_hosts' => $state['asset_hosts'],
				),
				$fixture
			);
			foreach ( $record['discovered'] as $url ) {
				self::enqueue( $state, $url );
			}
			$page             = $record['pages'][0];
			$final            = $page['url'];
			$row['final_url'] = $final;
			foreach ( $state['rows'] as $other_key => $other ) {
				$other_url = $other['final_url'] ?? '';
				if ( $key !== $other_key && in_array( $other['state'], array( 'verified', 'partial', 'alias' ), true ) && $final === $other_url ) {
					$row['state']          = 'alias';
					$row['post_id']        = $other['post_id'];
					$row['draft_sha256']   = $other['draft_sha256'];
					$row['draft_title']    = $other['draft_title'];
					$row['marker']         = $other['marker'];
					$state['rows'][ $key ] = $row;
					self::save( $state );
					return self::status( $state, array() );
				}
			}
			$assets = array();
			$paths  = array();
			foreach ( $page['items'] as $item ) {
				if ( 'image' === ( $item['kind'] ?? '' ) && ! empty( $item['asset_path'] ) ) {
					$paths[ $item['asset_path'] ] = true;
				}
			}
			foreach ( $record['assets'] as $asset ) {
				if ( 'image' === $asset['kind'] && isset( $paths[ $asset['path'] ] ) ) {
					$assets[ $asset['path'] ] = $asset;
				}
			}
			unset( $record['discovered'] );
			$row['state']          = 'captured';
			$row['archive_sha256'] = $record['archive_sha256'];
			$row['issue_count']    = count( $record['issues'] );
			unset( $row['error'] );
			$state['active'] = array(
				'key'            => $key,
				'record'         => $record,
				'assets'         => array_values( $assets ),
				'cursor'         => 0,
				'map'            => array(),
				'asset_failures' => 0,
			);
		} catch ( \RuntimeException $e ) {
			$row['state'] = $row['attempts'] >= 3 ? 'failed' : 'queued';
			$row['error'] = 'Source capture failed or exceeded its bounded transport budget.';
			// Move transient failures behind other queued pages.
			unset( $state['rows'][ $key ] );
		}
		$state['rows'][ $key ] = $row;
		self::save( $state );
		return self::status( $state, array() );
	}

	/**
	 * Verify the private snapshot, transfer one image or verify one draft.
	 *
	 * @param array $state Project checkpoint.
	 * @throws \RuntimeException Blocked or corrupt checkpoint.
	 */
	private static function advance( array &$state ) {
		$active = &$state['active'];
		$key    = $active['key'];
		if ( 'blocked' === $state['rows'][ $key ]['state'] ) {
			throw new \RuntimeException( 'Explicit retry or skip required.' );
		}
		$record = $active['record'];
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Private ZIP bytes stored as base64.
		$zip = base64_decode( $record['archive_b64'], true );
		if ( ! is_string( $zip ) || strlen( $zip ) !== $record['archive_bytes'] || ! hash_equals( $record['archive_sha256'], hash( 'sha256', $zip ) ) ) {
			throw new \RuntimeException( 'Private snapshot integrity verification failed.' );
		}
		if ( isset( $active['assets'][ $active['cursor'] ] ) ) {
			$asset = $active['assets'][ $active['cursor'] ];
			try {
				$active['map'][ $asset['path'] ] = self::image( $zip, $asset );
			} catch ( \RuntimeException $e ) {
				++$active['asset_failures'];
			}
			++$active['cursor'];
			return;
		}
		// Recheck previously imported images before building the draft, in case
		// a separate editor deleted or changed them after their checkpoint.
		foreach ( $active['assets'] as $asset ) {
			$path = $asset['path'];
			if ( isset( $active['map'][ $path ] ) && ! self::image_matches( $active['map'][ $path ], $asset['sha256'] ) ) {
				unset( $active['map'][ $path ] );
				++$active['asset_failures'];
			}
		}
		$page    = $record['pages'][0];
		$parts   = array();
		$missing = 0;
		foreach ( array_chunk( $page['items'], 25 ) as $items ) {
			$preview = Clone_Tool::blocks( array( 'items' => $items ), $active['map'] );
			$parts[] = $preview['raw_content'];
			foreach ( $items as $item ) {
				if ( 'image' === ( $item['kind'] ?? '' ) && empty( $active['map'][ $item['asset_path'] ?? '' ] ) ) {
					++$missing;
				}
			}
		}
		$markup = trim( implode( "\n\n", array_filter( $parts ) ) );
		if ( '' === $markup ) {
			throw new \RuntimeException( 'No editable semantic content was captured.' );
		}
		$title = sanitize_text_field( $page['title'] );
		if ( '' === $title ) {
			$title = 'Captured page ' . substr( $key, 0, 12 );
		}
		$marker = 'tfv-clone-page:' . $state['project_id'] . ':' . $key;
		$slug   = 'tfv-clone-' . substr( hash( 'sha256', $marker ), 0, 32 );
		$id     = self::existing( $slug, 'page', $marker );
		if ( ! $id ) {
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'             => 'page',
						'post_status'           => 'draft',
						'post_title'            => $title,
						'post_name'             => $slug,
						'post_content'          => $markup,
						'post_content_filtered' => $marker,
					)
				),
				true
			);
			if ( is_wp_error( $id ) || ! $id ) {
				throw new \RuntimeException( 'Draft insert failed.' );
			}
		}
		$row                 = &$state['rows'][ $key ];
		$row['post_id']      = (int) $id;
		$row['draft_title']  = $title;
		$row['draft_sha256'] = hash( 'sha256', $markup );
		$row['marker']       = $marker;
		if ( ! self::check_draft( $row ) ) {
			throw new \RuntimeException( 'Draft changed or failed stored-content verification. No existing draft is overwritten.' );
		}
		$row['missing_images'] = $missing;
		$row['asset_failures'] = $active['asset_failures'];
		$row['state']          = $missing || $row['issue_count'] || $active['asset_failures'] ? 'partial' : 'verified';
		unset( $row['error'] );
		$state['active'] = null; // Release the large batch after durable transfer and verification.
	}

	/**
	 * Find a deterministic target object after an interrupted request.
	 * Unrelated objects with the same slug are never adopted or modified.
	 *
	 * @param string $slug Generated slug.
	 * @param string $type Exact WordPress post type.
	 * @param string $marker Atomic ownership marker.
	 * @return int
	 * @throws \RuntimeException Conflicting object.
	 */
	private static function existing( $slug, $type, $marker ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Exact site-local ownership/slug lookup includes trash and manually renamed objects. All values prepared.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND (post_name = %s OR post_content_filtered = %s) LIMIT 3", $type, $slug, $marker ) );
		if ( ! is_array( $ids ) || ! empty( $wpdb->last_error ) ) {
			throw new \RuntimeException( 'Destination ownership lookup failed.' );
		}
		if ( ! $ids ) {
			return 0;
		}
		$post = get_post( $ids[0] );
		if ( 1 !== count( $ids ) || ! $post || $marker !== $post->post_content_filtered ) {
			throw new \RuntimeException( 'Existing destination slug is not an unambiguous project-owned object.' );
		}
		return (int) $post->ID;
	}

	/**
	 * Verify an attachment using its original uploaded bytes, not a thumbnail.
	 *
	 * @param int    $id Attachment identifier.
	 * @param string $sha Expected SHA-256.
	 * @return bool
	 */
	private static function image_matches( $id, $sha ) {
		$file = wp_get_original_image_path( $id );
		if ( ! $file ) {
			$file = get_attached_file( $id );
		}
		$upload = wp_get_upload_dir();
		$base   = ! empty( $upload['basedir'] ) ? realpath( $upload['basedir'] ) : false;
		$real   = is_string( $file ) ? realpath( $file ) : false;
		return wp_attachment_is_image( $id ) && is_string( $base ) && is_string( $real ) && 0 === strpos( $real, rtrim( $base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) && is_file( $real ) && is_readable( $real ) && hash_equals( $sha, (string) hash_file( 'sha256', $real ) );
	}

	/**
	 * Import one verified raster member through WordPress's media API.
	 * No ZIP extraction to a directory, no remote request, no active SVG.
	 *
	 * @param string $zip Verified ZIP bytes.
	 * @param array  $asset Captured asset metadata.
	 * @return int
	 * @throws \RuntimeException Invalid member, unsupported image, or upload failure.
	 */
	private static function image( $zip, array $asset ) {
		$path = $asset['path'];
		$sha  = $asset['sha256'];
		if ( ! class_exists( '\ZipArchive' ) || ! preg_match( '#^assets/[a-f0-9]{32}\.(?:png|jpg|webp|gif|avif)$#D', $path ) || ! preg_match( '/^[a-f0-9]{64}$/D', $sha ) || $asset['bytes'] > 262144 ) {
			throw new \RuntimeException( 'Unsupported private image member.' );
		}
		$marker = 'tfv-clone-image:' . $sha;
		$slug   = 'tfv-clone-img-' . substr( $sha, 0, 32 );
		$id     = self::existing( $slug, 'attachment', $marker );
		if ( $id ) {
			if ( ! self::image_matches( $id, $sha ) ) {
				throw new \RuntimeException( 'Existing image bytes changed.' );
			}
			return $id;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_tmpfile -- OS-private transient archive, never a public upload.
		$temp = tmpfile();
		if ( false === $temp ) {
			throw new \RuntimeException( 'Private temporary archive unavailable.' );
		}
		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write only verified archive to private temporary handle.
			if ( strlen( $zip ) !== fwrite( $temp, $zip ) ) {
				throw new \RuntimeException( 'Temporary archive write failed.' );
			}
			$meta    = stream_get_meta_data( $temp );
			$archive = new \ZipArchive();
			if ( true !== $archive->open( $meta['uri'] ) ) {
				throw new \RuntimeException( 'Private archive cannot be opened.' );
			}
			try {
				$bytes = $archive->getFromName( $path, 262145 );
			} finally {
				$archive->close();
			}
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Removes private temp file.
			fclose( $temp );
		}
		if ( ! is_string( $bytes ) || strlen( $bytes ) !== $asset['bytes'] || ! hash_equals( $sha, hash( 'sha256', $bytes ) ) ) {
			throw new \RuntimeException( 'Image member hash mismatch.' );
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Untrusted image metadata failure is explicitly checked.
		$info = @getimagesizefromstring( $bytes );
		$mime = is_array( $info ) ? ( $info['mime'] ?? '' ) : '';
		if ( ! is_array( $info ) || $asset['mime'] !== $mime || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 8000000 ) {
			throw new \RuntimeException( 'Image exceeds the bounded media processing budget.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_tmpfile -- OS-private source for WordPress media sideload.
		$temp = tmpfile();
		if ( false === $temp ) {
			throw new \RuntimeException( 'Private image temporary file unavailable.' );
		}
		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write only bounded verified raster bytes.
			if ( strlen( $bytes ) !== fwrite( $temp, $bytes ) ) {
				throw new \RuntimeException( 'Temporary image write failed.' );
			}
			$meta = stream_get_meta_data( $temp );
			$id   = media_handle_sideload(
				array(
					'name'     => basename( $path ),
					'tmp_name' => $meta['uri'],
				),
				0,
				'Clone image ' . substr( $sha, 0, 12 ),
				array(
					'post_name'             => $slug,
					'post_title'            => 'Clone image ' . substr( $sha, 0, 12 ),
					'post_content'          => '',
					'post_excerpt'          => '',
					'post_content_filtered' => $marker,
				)
			);
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close and remove private temp handle.
			fclose( $temp );
		}
		if ( is_wp_error( $id ) || ! $id || ! self::image_matches( $id, $sha ) || self::existing( $slug, 'attachment', $marker ) !== (int) $id ) {
			throw new \RuntimeException( 'Media import or original-byte verification failed.' );
		}
		return (int) $id;
	}

	/**
	 * Check stored page type, draft status, ownership and exact title/content.
	 *
	 * @param array $row Expected draft metadata.
	 * @return bool
	 */
	private static function check_draft( array $row ) {
		$id   = (int) ( $row['post_id'] ?? 0 );
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post || 'page' !== $post->post_type || 'draft' !== $post->post_status ) {
			return false;
		}
		$marker = $row['marker'] ?? '';
		$title  = $row['draft_title'] ?? '';
		$sha    = $row['draft_sha256'] ?? '';
		return $marker === $post->post_content_filtered && $title === $post->post_title && hash_equals( $sha, hash( 'sha256', $post->post_content ) );
	}

	/**
	 * Retry a failed capture, retry a blocked transfer, or skip a blocked unit.
	 *
	 * @param array $state Project checkpoint.
	 * @param array $args Selected source key and explicit skip flag.
	 * @return array
	 * @throws \RuntimeException Invalid retry target.
	 */
	private static function retry( array $state, array $args ) {
		$key = $args['page_key'] ?? '';
		if ( ! is_string( $key ) || ! isset( $state['rows'][ $key ] ) ) {
			throw new \RuntimeException( 'Unknown project page key.' );
		}
		$row        = &$state['rows'][ $key ];
		$active_key = $state['active']['key'] ?? '';
		if ( 'failed' === $row['state'] ) {
			$row['state']    = 'queued';
			$row['attempts'] = 0;
		} elseif ( 'blocked' === $row['state'] && $key === $active_key ) {
			if ( true === ( $args['skip'] ?? false ) ) {
				$row['state']    = 'failed';
				$state['active'] = null;
			} else {
				$row['state'] = 'captured';
			}
		} else {
			throw new \RuntimeException( 'Only failed or blocked units may be retried. Existing verified/partial drafts are never overwritten.' );
		}
		unset( $row['error'] );
		self::save( $state );
		return self::status( $state, array() );
	}

	/**
	 * Return a bounded status page, never the active archive or raw data.
	 *
	 * @param array $state Project checkpoint.
	 * @param array $args Pagination.
	 * @return array
	 */
	private static function status( array $state, array $args ) {
		$counts = array_fill_keys( array( 'queued', 'captured', 'verified', 'partial', 'failed', 'blocked', 'alias' ), 0 );
		foreach ( $state['rows'] as $row ) {
			++$counts[ $row['state'] ];
		}
		$offset = max( 0, min( self::MAX_PAGES, (int) ( $args['offset'] ?? 0 ) ) );
		$limit  = max( 1, min( 25, (int) ( $args['limit'] ?? 10 ) ) );
		$rows   = array();
		foreach ( array_slice( $state['rows'], $offset, $limit, true ) as $key => $row ) {
			unset( $row['marker'] );
			$rows[] = array( 'page_key' => $key ) + $row;
		}
		$active = $state['active'];
		$done   = ! $counts['queued'] && ! $counts['captured'] && ! $counts['blocked'];
		return array(
			'project_id'         => $state['project_id'],
			'site_id'            => $state['site_id'],
			'source'             => $state['source'],
			'revision'           => $state['revision'],
			'max_pages'          => $state['max_pages'],
			'discovered'         => count( $state['rows'] ),
			'counts'             => $counts,
			'frontier_truncated' => $state['frontier_truncated'],
			'queue_drained'      => $done,
			'active'             => is_array( $active ) ? array(
				'page_key'         => $active['key'],
				'images_processed' => $active['cursor'],
				'images_total'     => count( $active['assets'] ),
			) : null,
			'offset'             => $offset,
			'rows'               => $rows,
			'published'          => false,
			'fidelity_verified'  => false,
			'scope'              => 'Resumable semantic draft migration only; one page maximum per step and up to five checkpointed units. Missing images, layout, CSS application, link/menu reconstruction and JS behavior are not certified. Uploaded public-source images use normal WordPress media URLs. No background scheduler.',
		);
	}

	/**
	 * Recheck bounded completed draft records independently of step.
	 *
	 * @param array $state Project checkpoint.
	 * @param array $args Pagination.
	 * @return array
	 */
	private static function verify( array $state, array $args ) {
		$offset = max( 0, min( self::MAX_PAGES, (int) ( $args['offset'] ?? 0 ) ) );
		$limit  = max( 1, min( 25, (int) ( $args['limit'] ?? 10 ) ) );
		$checks = array();
		foreach ( array_slice( $state['rows'], $offset, $limit, true ) as $key => $row ) {
			if ( in_array( $row['state'], array( 'verified', 'partial', 'alias' ), true ) ) {
				$checks[] = array(
					'page_key'    => $key,
					'post_id'     => $row['post_id'],
					'draft_valid' => self::check_draft( $row ),
				);
			}
		}
		return array(
			'project_id'  => $state['project_id'],
			'offset'      => $offset,
			'next_offset' => $offset + $limit < count( $state['rows'] ) ? $offset + $limit : null,
			'checks'      => $checks,
			'scope'       => 'Stored draft title, content hash, ownership and unpublished status; not a visual or complete media integrity check.',
		);
	}
}
