<?php
/**
 * Bounded, private native PHP website capture for shared WordPress hosting.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/**
 * No public upload path, background daemon, shell, browser or source execution.
 * A snapshot is evidence for migration, not a published WordPress clone.
 */
final class Clone_Local {
	const SLOT_PREFIX  = 'tfv_studio_clone_snapshot_';
	const CAPTURE_LOCK = 'tfv_studio_clone_capture_lock';
	const LOCK         = 'tfv_studio_clone_snapshot_lock';
	const SLOTS        = 3;
	const TTL          = 86400;
	const MAX_BYTES    = 2621440;
	const MAX_ARCHIVE  = 2097152;
	const MAX_REQUESTS = 24;
	const MAX_SECONDS  = 22;
	const MAX_ITEMS    = 200;

	/**
	 * Capture deadline.
	 *
	 * @var float
	 */
	private $deadline;
	/**
	 * Remaining decoded bytes.
	 *
	 * @var int
	 */
	private $remaining = self::MAX_BYTES;
	/**
	 * Number of attempted resource fetches.
	 *
	 * @var int
	 */
	private $requests = 0;
	/**
	 * Bounded diagnostics.
	 *
	 * @var array
	 */
	private $issues = array();
	/**
	 * Captured ZIP members.
	 *
	 * @var array
	 */
	private $files = array();
	/**
	 * Assets keyed by source URL.
	 *
	 * @var array
	 */
	private $assets = array();
	/**
	 * Explicit page host allowlist.
	 *
	 * @var array
	 */
	private $page_hosts = array();
	/**
	 * Explicit asset host allowlist.
	 *
	 * @var array
	 */
	private $asset_hosts = array();
	/**
	 * Trusted internal transport (production always uses Clone_Http).
	 *
	 * @var callable
	 */
	private $transport;
	/**
	 * Total semantic items retained.
	 *
	 * @var int
	 */
	private $item_count = 0;

	/**
	 * Discovered public source URLs for the resumable project frontier.
	 *
	 * @var array
	 */
	private $discovered = array();

	/**
	 * Project captures checkpoint independently of the three legacy slots.
	 *
	 * @var bool
	 */
	private $project_batch = false;

	/**
	 * Active trusted internal project lease.
	 *
	 * @var bool
	 */
	private static $project_lease = false;

	/**
	 * Initialize a capture.
	 *
	 * @param callable $transport Internal transport, not a caller parameter.
	 */
	private function __construct( callable $transport ) {
		$this->transport = $transport;
		$this->deadline  = microtime( true ) + self::MAX_SECONDS;
	}

	/**
	 * Check that the selected site and actor own this operation.
	 *
	 * @param array $body Gateway-built identity and arguments.
	 * @throws \RuntimeException Invalid identity.
	 */
	private static function identity( array $body ) {
		if ( get_current_user_id() <= 0 || (int) get_current_blog_id() !== ( $body['site_id'] ?? 0 ) || (int) get_current_user_id() !== ( $body['actor_id'] ?? 0 ) || ! current_user_can( 'manage_options' ) || ! is_super_admin( get_current_user_id() ) ) {
			throw new \RuntimeException( 'Selected site and Network Owner required.' );
		}
	}

	/**
	 * Fixed local route dispatcher.
	 *
	 * @param string $route Operation.
	 * @param array  $body Validated gateway arguments.
	 * @return array
	 * @throws \RuntimeException Unknown route.
	 */
	public static function dispatch( $route, array $body ) {
		self::identity( $body );
		if ( 'capture' === $route ) {
			return self::capture( $body );
		}
		$job = self::load( $body );
		if ( 'report' === $route ) {
			return self::report( $job );
		}
		if ( 'verify' === $route ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Binary ZIP encoding in private database storage.
			$zip   = base64_decode( $job['archive_b64'], true );
			$valid = is_string( $zip ) && strlen( $zip ) === $job['archive_bytes'] && hash_equals( $job['archive_sha256'], hash( 'sha256', $zip ) );
			return array(
				'job_id' => $job['job_id'],
				'valid'  => $valid,
				'sha256' => $job['archive_sha256'],
				'scope'  => 'Private stored ZIP length and SHA-256 only; no visual verification or deployment.',
			);
		}
		if ( 'page' === $route ) {
			$index = $body['page_index'] ?? -1;
			if ( ! is_int( $index ) || ! isset( $job['pages'][ $index ] ) ) {
				throw new \RuntimeException( 'Invalid captured page index.' );
			}
			$page   = $job['pages'][ $index ];
			$offset = $body['offset'] ?? 0;
			$limit  = $body['limit'] ?? 25;
			if ( ! is_int( $offset ) || $offset < 0 || $offset > 200 || ! is_int( $limit ) || $limit < 1 || $limit > 25 ) {
				throw new \RuntimeException( 'Invalid content window.' );
			}
			return array(
				'job_id'      => $job['job_id'],
				'page_index'  => $index,
				'title'       => $page['title'],
				'path'        => $page['path'],
				'total_items' => count( $page['items'] ),
				'offset'      => $offset,
				'items'       => array_slice( $page['items'], $offset, $limit ),
			);
		}
		throw new \RuntimeException( 'Unknown native clone operation.' );
	}

	/**
	 * Perform a bounded capture and store a private ZIP.
	 *
	 * @param array         $body Gateway request.
	 * @param callable|null $fixture Trusted PHP-only test transport.
	 * @return array
	 * @throws \RuntimeException Missing dependencies, invalid request or empty capture.
	 */
	public static function capture( array $body, $fixture = null ) {
		self::identity( $body );
		if ( true !== ( $body['authorized'] ?? false ) ) {
			throw new \RuntimeException( 'Explicit source and asset authorization required.' );
		}
		if ( ! class_exists( '\DOMDocument' ) || ! class_exists( '\DOMXPath' ) || ! function_exists( 'getimagesizefromstring' ) || ! function_exists( 'gzdeflate' ) || ( null === $fixture && ( ! function_exists( 'curl_init' ) || ! function_exists( 'dns_get_record' ) ) ) ) {
			throw new \RuntimeException( 'Native clone requires DOM, cURL, DNS, image metadata and zlib PHP support.' );
		}
		// Check capacity before any external request. The network-wide lease
		// keeps simultaneous agents from overwhelming the shared PHP host.
		$lease = self::acquire_capture_lock();
		try {
			$has_room = false;
			for ( $slot = 0; $slot < self::SLOTS; ++$slot ) {
				$old = get_option( self::SLOT_PREFIX . $slot, null );
				if ( ! is_array( $old ) || (int) ( $old['created'] ?? 0 ) <= time() - self::TTL ) {
					$has_room = true;
					break;
				}
			}
			if ( ! $has_room ) {
				throw new \RuntimeException( 'Three recent snapshots already exist on this site; slots expire after 24 hours.' );
			}
			return self::capture_locked( $body, $fixture );
		} finally {
			self::release_capture_lock( $lease );
		}
	}

	/**
	 * Run one trusted project unit under the same network-wide resource lease.
	 *
	 * @param callable $work Internal project operation.
	 * @return mixed
	 * @throws \RuntimeException On nested lease use.
	 */
	public static function project_unit( callable $work ) {
		if ( self::$project_lease ) {
			throw new \RuntimeException( 'Nested clone project unit refused.' );
		}
		$lease               = self::acquire_capture_lock();
		self::$project_lease = true;
		try {
			return $work();
		} finally {
			self::$project_lease = false;
			self::release_capture_lock( $lease );
		}
	}

	/**
	 * Capture exactly one queued source page without consuming legacy slots.
	 * Only callable from a trusted project unit; no caller-supplied transport.
	 *
	 * @param array         $body Gateway-built source and identity.
	 * @param callable|null $fixture Trusted PHP-only test transport.
	 * @return array
	 * @throws \RuntimeException Invalid authorization or missing dependencies.
	 */
	public static function project_capture( array $body, $fixture = null ) {
		self::identity( $body );
		if ( ! self::$project_lease || true !== ( $body['authorized'] ?? false ) ) {
			throw new \RuntimeException( 'Authorized project capture lease required.' );
		}
		if ( ! class_exists( '\DOMDocument' ) || ! class_exists( '\DOMXPath' ) || ! function_exists( 'getimagesizefromstring' ) || ! function_exists( 'gzdeflate' ) || ( null === $fixture && ( ! function_exists( 'curl_init' ) || ! function_exists( 'dns_get_record' ) ) ) ) {
			throw new \RuntimeException( 'Native clone PHP dependencies are unavailable.' );
		}
		$body['max_pages'] = 1;
		return self::capture_locked( $body, $fixture, true );
	}

	/**
	 * Acquire a network-wide capture lease using a fresh atomic SQL insert.
	 *
	 * @return array Lease table and exact token.
	 * @throws \RuntimeException Another capture is active.
	 */
	private static function acquire_capture_lock() {
		global $wpdb;
		$table = $wpdb->get_blog_prefix( is_multisite() ? get_main_site_id() : get_current_blog_id() ) . 'options';
		$token = time() . ':' . bin2hex( random_bytes( 16 ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal network lease; prepared values, no stale object-cache reads.
		$acquired = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (option_name, option_value, autoload) VALUES (%s,%s,'no')", self::CAPTURE_LOCK, $token ) );
		if ( 1 !== $acquired ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Read exact lease without cache.
			$old = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $table WHERE option_name=%s", self::CAPTURE_LOCK ) );
			if ( is_string( $old ) && preg_match( '/^([0-9]+):[a-f0-9]{32}$/D', $old, $m ) && (int) $m[1] < time() - 300 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Remove only an expired exact lease; next request may acquire.
				$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE option_name=%s AND option_value=%s", self::CAPTURE_LOCK, $old ) );
			}
			throw new \RuntimeException( 'Another capture is active on this network; retry later.' );
		}
		return array( $table, $token );
	}

	/**
	 * Release only this request's exact network lease.
	 *
	 * @param array $lease Lease table and token.
	 */
	private static function release_capture_lock( array $lease ) {
		global $wpdb;
		list( $table, $token ) = $lease;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Exact token comparison prevents releasing another request's lease.
		$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE option_name=%s AND option_value=%s", self::CAPTURE_LOCK, $token ) );
	}

	/**
	 * Capture while holding the network resource lease.
	 *
	 * @param array         $body Gateway request.
	 * @param callable|null $fixture Trusted test transport.
	 * @param bool          $project_batch Return a private batch record without using legacy slots.
	 * @return array
	 * @throws \RuntimeException Invalid capture or storage failure.
	 */
	private static function capture_locked( array $body, $fixture, $project_batch = false ) {
		$start = Clone_Http::parse( $body['url'] ?? '' );
		$max   = $body['max_pages'] ?? 12;
		if ( ! is_int( $max ) || $max < 1 || $max > 40 ) {
			throw new \RuntimeException( 'Invalid page budget.' );
		}
		$self                = new self( null === $fixture ? array( Clone_Http::class, 'fetch' ) : $fixture );
		$self->project_batch = $project_batch;
		$self->page_hosts    = self::hosts( $start, $body['alias_hosts'] ?? array() );
		$self->asset_hosts   = array_values( array_unique( array_merge( $self->page_hosts, self::hosts( $start, $body['asset_hosts'] ?? array() ) ) ) );
		$pages               = $self->crawl( $start['url'], $max );
		if ( ! $pages ) {
			throw new \RuntimeException( 'No authorized public HTML page could be captured. Check the URL, allowed redirect host and hosting transport.' );
		}
		$self->collect_assets( $pages );
		$metadata                     = $self->render_pages( $pages );
		$manifest                     = array(
			'format'      => 'tfv-native-php-snapshot-v1',
			'source'      => $start['url'],
			'pages'       => array_map(
				static function ( $page ) {
					unset( $page['items'] );
					return $page;
				},
				$metadata
			),
			'assets'      => array_values( $self->assets ),
			'issues'      => $self->issues,
			'limitations' => self::limitations(),
		);
		$self->files['manifest.json'] = wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $self->files['manifest.json'] ) ) {
			throw new \RuntimeException( 'Snapshot manifest encoding failed.' );
		}
		$zip = self::zip( $self->files );
		if ( strlen( $zip ) > self::MAX_ARCHIVE ) {
			throw new \RuntimeException( 'Snapshot exceeds private archive budget; reduce the page count.' );
		}
		$job = array(
			'job_id'         => bin2hex( random_bytes( 16 ) ),
			'site_id'        => (int) get_current_blog_id(),
			'actor_id'       => (int) get_current_user_id(),
			'created'        => time(),
			'source'         => $start['url'],
			'pages'          => $metadata,
			'assets'         => array_values( $self->assets ),
			'issues'         => $self->issues,
			'archive_bytes'  => strlen( $zip ),
			'archive_sha256' => hash( 'sha256', $zip ),
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Store binary ZIP in a non-autoloaded private DB option.
			'archive_b64'    => base64_encode( $zip ),
		);
		if ( $project_batch ) {
			$job['discovered'] = $self->discovered;
			return $job;
		}
		self::store( $job );
		return self::report( $job );
	}

	/**
	 * Exact, bounded hostname allowlist.
	 *
	 * @param array $start Parsed source.
	 * @param array $extra Additional approved hostnames.
	 * @return array
	 * @throws \RuntimeException Invalid host list.
	 */
	private static function hosts( array $start, array $extra ) {
		if ( count( $extra ) > 15 ) {
			throw new \RuntimeException( 'Too many approved hosts.' );
		}
		$hosts = array( $start['host'] );
		foreach ( $extra as $host ) {
			if ( ! is_string( $host ) || ! preg_match( '/^[a-zA-Z0-9.-]+$/D', $host ) ) {
				throw new \RuntimeException( 'Invalid approved hostname.' );
			}
			$p       = Clone_Http::parse( 'https://' . $host . '/' );
			$hosts[] = $p['host'];
		}
		return array_values( array_unique( $hosts ) );
	}

	/**
	 * Report a bounded, nonsecret issue.
	 *
	 * @param string $message Fixed diagnostic.
	 * @param string $url Resource URL.
	 */
	private function issue( $message, $url = '' ) {
		if ( count( $this->issues ) < 100 ) {
			$this->issues[] = array(
				'reason' => $message,
				'url'    => substr( $url, 0, 2048 ),
			);
		}
	}

	/**
	 * Fetch a resource within the global request, byte and time budgets.
	 *
	 * @param string $url Resource URL.
	 * @param array  $hosts Allowed hosts.
	 * @param int    $cap Per-resource byte limit.
	 * @return array
	 * @throws \RuntimeException Budget or transport failure.
	 */
	private function get( $url, array $hosts, $cap ) {
		if ( $this->requests >= self::MAX_REQUESTS || $this->remaining < 1024 || microtime( true ) >= $this->deadline ) {
			throw new \RuntimeException( 'Capture budget exhausted.' );
		}
		$p = Clone_Http::parse( $url );
		if ( ! in_array( $p['host'], $hosts, true ) ) {
			throw new \RuntimeException( 'Resource host not approved.' );
		}
		++$this->requests;
		$limit = min( $cap, $this->remaining );
		$r     = call_user_func( $this->transport, $p['url'], $hosts, $limit, $this->deadline );
		if ( ! is_array( $r ) || ! isset( $r['body'], $r['type'], $r['url'] ) || ! is_string( $r['body'] ) || strlen( $r['body'] ) > $limit || ! in_array( Clone_Http::parse( $r['url'] )['host'], $hosts, true ) ) {
			throw new \RuntimeException( 'Resource exceeds the validated transport contract.' );
		}
		$this->remaining -= strlen( $r['body'] );
		return $r;
	}

	/**
	 * Parse HTML without external entities, external DTDs or network access.
	 *
	 * @param string $html Source bytes.
	 * @return \DOMDocument
	 * @throws \RuntimeException Invalid HTML.
	 */
	private static function document( $html ) {
		$doc = new \DOMDocument();
		$old = libxml_use_internal_errors( true );
		try {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			$doc->resolveExternals = false;
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			$doc->substituteEntities = false;
			if ( ! $doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT ) ) {
				throw new \RuntimeException( 'HTML parsing failed.' );
			}
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors( $old );
		}
		return $doc;
	}

	/**
	 * Bound a list of DOM nodes; detach the iteration from live DOM lists.
	 *
	 * @param \DOMDocument $doc Source document.
	 * @param string       $query Fixed XPath.
	 * @param int          $limit Maximum nodes.
	 * @return array
	 */
	private static function nodes( \DOMDocument $doc, $query, $limit = 4000 ) {
		$found = ( new \DOMXPath( $doc ) )->query( $query );
		$nodes = array();
		if ( false !== $found ) {
			foreach ( $found as $node ) {
				$nodes[] = $node;
				if ( count( $nodes ) >= $limit ) {
					break;
				}
			}
		}
		return $nodes;
	}

	/**
	 * Extract bounded text, keeping valid UTF-8.
	 *
	 * @param string $text Source text.
	 * @param int    $limit Byte cap.
	 * @return string
	 */
	private static function short_text( $text, $limit = 1500 ) {
		$text = trim( preg_replace( '/\s+/u', ' ', wp_check_invalid_utf8( (string) $text ) ) ?? '' );
		return function_exists( 'mb_strcut' ) ? mb_strcut( $text, 0, $limit, 'UTF-8' ) : wp_check_invalid_utf8( substr( $text, 0, $limit ), true );
	}

	/**
	 * Capture same-host/explicit-alias HTML pages first, breadth-first.
	 *
	 * @param string $start Entry URL.
	 * @param int    $max Maximum pages.
	 * @return array
	 * @throws \RuntimeException If source parsing fails.
	 */
	private function crawl( $start, $max ) {
		$queue = array( $start );
		$seen  = array( $start => true );
		$pages = array();
		$final = array();
		$bytes = 0;
		while ( $queue && $bytes < 1048576 && $this->requests < 16 && microtime( true ) < $this->deadline ) {
			if ( count( $pages ) >= $max ) {
				break;
			}
			$url = array_shift( $queue );
			try {
				$r = $this->get( $url, $this->page_hosts, min( 393216, 1048576 - $bytes ) );
				if ( ! in_array( $r['type'], array( 'text/html', 'application/xhtml+xml' ), true ) ) {
					throw new \RuntimeException( 'Source is not HTML.' );
				}
				if ( isset( $final[ $r['url'] ] ) ) {
					continue;
				}
				$final[ $r['url'] ] = true;
				$bytes             += strlen( $r['body'] );
				$doc                = self::document( $r['body'] );
				$pages[]            = array(
					'request' => $url,
					'url'     => $r['url'],
					'doc'     => $doc,
					'path'    => 'pages/p-' . substr( hash( 'sha256', $url ), 0, 32 ) . '.html',
				);
				foreach ( self::nodes( $doc, '//body//a[@href]', $this->project_batch ? 800 : 400 ) as $link ) {
					$next = Clone_Http::relative( $r['url'], $link->getAttribute( 'href' ) );
					if ( '' === $next || isset( $seen[ $next ] ) || count( $seen ) >= ( $this->project_batch ? 501 : 200 ) ) {
						continue;
					}
					$p = Clone_Http::parse( $next );
					// Skip query-driven pagination/actions and obvious downloads.
					if ( ! in_array( $p['host'], $this->page_hosts, true ) || false !== strpos( $next, '?' ) || preg_match( '/\.(?:zip|pdf|jpg|jpeg|png|gif|webp|svg|mp4|css|js|xml|json|woff2?)$/i', $p['path'] ) ) {
						continue;
					}
					$seen[ $next ] = true;
					$queue[]       = $next;
				}
			} catch ( \RuntimeException $e ) {
				$this->issue( 'Page refused or unavailable within the capture limits.', $url );
			}
		}
		$this->discovered = array_keys( $seen );
		if ( $queue && ! $this->project_batch ) {
			$this->issue( 'Some discovered pages were not captured; page, request, byte or time limit reached.' );
		}
		return $pages;
	}

	/**
	 * Source image URL, including a common lazy-load fallback.
	 *
	 * @param \DOMElement $node Image.
	 * @param string      $base Page URL.
	 * @return string
	 */
	private static function image_url( \DOMElement $node, $base ) {
		foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
			$url = Clone_Http::relative( $base, $node->getAttribute( $attr ) );
			if ( '' !== $url ) {
				return $url;
			}
		}
		return '';
	}

	/**
	 * Collect linked CSS as inert evidence and bounded raster images.
	 *
	 * @param array $pages Captured documents.
	 * @throws \RuntimeException If a resource cannot be validated.
	 */
	private function collect_assets( array $pages ) {
		$pending = array();
		foreach ( $pages as $page ) {
			foreach ( self::nodes( $page['doc'], '//link[@href]|//style', 50 ) as $node ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
				if ( 'style' === $node->tagName ) {
					// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
					$css = substr( (string) $node->textContent, 0, 65536 );
					if ( '' !== $css && count( $this->files ) < 60 ) {
						$path                 = 'styles/inline-' . substr( hash( 'sha256', $css ), 0, 32 ) . '.css.txt';
						$this->files[ $path ] = $css;
					}
				} elseif ( in_array( 'stylesheet', preg_split( '/\s+/', strtolower( $node->getAttribute( 'rel' ) ) ), true ) ) {
					$url = Clone_Http::relative( $page['url'], $node->getAttribute( 'href' ) );
					if ( '' !== $url && count( $pending ) < 100 ) {
						$pending[ $url ] = 'css';
					}
				}
			}
			foreach ( self::nodes( $page['doc'], '//body//img', 100 ) as $img ) {
				$url = self::image_url( $img, $page['url'] );
				if ( '' !== $url && count( $pending ) < 100 && ! isset( $pending[ $url ] ) ) {
					$pending[ $url ] = 'image';
				}
			}
		}
		foreach ( $pending as $url => $kind ) {
			if ( $this->requests >= self::MAX_REQUESTS || microtime( true ) >= $this->deadline || $this->remaining < 1024 ) {
				$this->issue( 'Additional assets omitted by the shared-hosting capture budget.' );
				break;
			}
			try {
				$r = $this->get( $url, $this->asset_hosts, 'css' === $kind ? 131072 : 262144 );
				if ( 'css' === $kind ) {
					if ( 'text/css' !== $r['type'] ) {
						throw new \RuntimeException( 'CSS MIME mismatch.' );
					}
					$path = 'styles/' . substr( hash( 'sha256', $r['body'] ), 0, 32 ) . '.css.txt';
				} else {
					$exts = array(
						'image/jpeg' => 'jpg',
						'image/png'  => 'png',
						'image/gif'  => 'gif',
						'image/webp' => 'webp',
						'image/avif' => 'avif',
					);
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Untrusted image metadata failure is handled explicitly.
					$info = @getimagesizefromstring( $r['body'] );
					$mime = is_array( $info ) ? ( $info['mime'] ?? '' ) : '';
					if ( ! isset( $exts[ $mime ] ) || $mime !== $r['type'] || $info[0] < 1 || $info[1] < 1 || $info[0] > 10000 || $info[1] > 10000 || $info[0] * $info[1] > 25000000 ) {
						throw new \RuntimeException( 'Unsupported or oversized raster image.' );
					}
					$path = 'assets/' . substr( hash( 'sha256', $r['body'] ), 0, 32 ) . '.' . $exts[ $mime ];
				}
				$this->files[ $path ] = $r['body'];
				$this->assets[ $url ] = array(
					'url'    => $url,
					'path'   => $path,
					'kind'   => $kind,
					'mime'   => $r['type'],
					'bytes'  => strlen( $r['body'] ),
					'sha256' => hash( 'sha256', $r['body'] ),
				);
			} catch ( \RuntimeException $e ) {
				$this->issue( 'Asset refused, unsupported, unapproved or outside budget.', $url );
			}
		}
	}

	/**
	 * Build an inert structural HTML snapshot and semantic block inventory.
	 *
	 * @param array $pages Captured documents.
	 * @return array
	 */
	private function render_pages( array $pages ) {
		$links = array();
		foreach ( $pages as $page ) {
			$links[ $page['request'] ] = basename( $page['path'] );
			$links[ $page['url'] ]     = basename( $page['path'] );
		}
		$result = array();
		foreach ( $pages as $page ) {
			$doc        = $page['doc'];
			$title_node = $doc->getElementsByTagName( 'title' )->item( 0 );
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			$title = $title_node ? self::short_text( $title_node->textContent, 300 ) : '';
			$this->sanitize( $doc, $page['url'], $links );
			$body                         = $doc->getElementsByTagName( 'body' )->item( 0 );
			$html                         = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src ' . "'none'; img-src 'self'; base-uri 'none'; form-action 'none'" . '"><title>' . esc_html( $title ) . '</title></head>';
			$html                        .= $body ? self::inert_markup( $body ) : '<body></body>';
			$html                        .= '</html>';
			$this->files[ $page['path'] ] = $html;
			$result[]                     = array(
				'path'   => $page['path'],
				'url'    => $page['url'],
				'title'  => $title,
				'sha256' => hash( 'sha256', $html ),
				'bytes'  => strlen( $html ),
				'items'  => $this->items( $doc ),
			);
		}
		return $result;
	}

	/**
	 * Keep only inert elements and explicitly reconstructed local references.
	 *
	 * @param \DOMDocument $doc Document.
	 * @param string       $base Source URL.
	 * @param array        $links Captured page paths.
	 */
	private function sanitize( \DOMDocument $doc, $base, array $links ) {
		$allowed = array_fill_keys( explode( ' ', 'body div section article header footer main nav aside h1 h2 h3 h4 h5 h6 p span strong b em i u s small sub sup br hr ul ol li dl dt dd blockquote pre code figure figcaption table thead tbody tfoot tr th td caption a img time address details summary' ), true );
		$drop    = array_fill_keys( explode( ' ', 'script style iframe frame frameset object embed applet svg math template noscript form input button select textarea canvas video audio source track link meta base' ), true );
		// If DOM is unusually large, fail closed instead of leaving unsanitized nodes.
		$nodes = self::nodes( $doc, '//body/descendant-or-self::node()', 12001 );
		if ( count( $nodes ) > 12000 ) {
			$body = $doc->getElementsByTagName( 'body' )->item( 0 );
			while ( $body && $body->attributes->length ) {
				$body->removeAttributeNode( $body->attributes->item( 0 ) );
			}
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			while ( $body && $body->firstChild ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
				$body->removeChild( $body->firstChild );
			}
			$this->issue( 'An oversized HTML tree was omitted from the sanitized snapshot.', $base );
			return;
		}
		foreach ( $nodes as $node ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			if ( ! $node->parentNode ) {
				continue;
			}
			if ( ! $node instanceof \DOMElement ) {
				if ( ! $node instanceof \DOMText ) {
					// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
					$node->parentNode->removeChild( $node );
				}
				continue;
			}
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			$tag = strtolower( $node->tagName );
			if ( isset( $drop[ $tag ] ) ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
				$node->parentNode->removeChild( $node );
				continue;
			}
			if ( ! isset( $allowed[ $tag ] ) ) {
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
				$parent = $node->parentNode;
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
				while ( $node->firstChild ) {
					// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
					$parent->insertBefore( $node->firstChild, $node );
				}
				$parent->removeChild( $node );
				continue;
			}
			$href  = 'a' === $tag ? Clone_Http::relative( $base, $node->getAttribute( 'href' ) ) : '';
			$img   = 'img' === $tag ? self::image_url( $node, $base ) : '';
			$alt   = 'img' === $tag ? self::short_text( $node->getAttribute( 'alt' ), 300 ) : '';
			$class = $node->getAttribute( 'class' );
			$id    = $node->getAttribute( 'id' );
			while ( $node->attributes->length ) {
				$node->removeAttributeNode( $node->attributes->item( 0 ) );
			}
			if ( strlen( $class ) <= 300 && preg_match( '/^[a-zA-Z0-9_\- :]+$/D', $class ) ) {
				$node->setAttribute( 'class', $class );
			}
			if ( strlen( $id ) <= 100 && preg_match( '/^[a-zA-Z0-9_-]+$/D', $id ) ) {
				$node->setAttribute( 'id', $id );
			}
			if ( isset( $links[ $href ] ) ) {
				$node->setAttribute( 'href', $links[ $href ] );
			}
			if ( 'img' === $tag ) {
				$node->setAttribute( 'alt', $alt );
				if ( isset( $this->assets[ $img ] ) && 'image' === $this->assets[ $img ]['kind'] ) {
					$node->setAttribute( 'src', '../' . $this->assets[ $img ]['path'] );
				}
			}
		}
	}

	/**
	 * Reconstruct markup from the sanitized tree. Do not serialize arbitrary
	 * source DOM nodes, CDATA, comments or special HTML parsing contexts.
	 *
	 * @param \DOMNode $node Sanitized DOM node.
	 * @return string
	 */
	private static function inert_markup( \DOMNode $node ) {
		if ( $node instanceof \DOMText ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			return esc_html( $node->textContent );
		}
		if ( ! $node instanceof \DOMElement ) {
			return '';
		}
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
		$tag     = strtolower( $node->tagName );
		$allowed = explode( ' ', 'body div section article header footer main nav aside h1 h2 h3 h4 h5 h6 p span strong b em i u s small sub sup br hr ul ol li dl dt dd blockquote pre code figure figcaption table thead tbody tfoot tr th td caption a img time address details summary' );
		if ( ! in_array( $tag, $allowed, true ) ) {
			return '';
		}
		$out = '<' . $tag;
		foreach ( array( 'id', 'class', 'alt', 'href', 'src' ) as $attr ) {
			if ( $node->hasAttribute( $attr ) ) {
				$value = $node->getAttribute( $attr );
				if ( 'href' === $attr && ! preg_match( '/^p-[a-f0-9]{32}\.html$/D', $value ) ) {
					continue;
				}
				if ( 'src' === $attr && ! preg_match( '#^\.\./assets/[a-f0-9]{32}\.(?:jpg|png|gif|webp|avif)$#D', $value ) ) {
					continue;
				}
				$out .= ' ' . $attr . '="' . esc_attr( $value ) . '"';
			}
		}
		$out .= '>';
		if ( in_array( $tag, array( 'br', 'hr', 'img' ), true ) ) {
			return $out;
		}
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
		foreach ( $node->childNodes as $child ) {
			$out .= self::inert_markup( $child );
		}
		return $out . '</' . $tag . '>';
	}

	/**
	 * Semantic content items for Gutenberg preview. Source markup never becomes executable.
	 *
	 * @param \DOMDocument $doc Sanitized document.
	 * @return array
	 */
	private function items( \DOMDocument $doc ) {
		$out = array();
		foreach ( self::nodes( $doc, '//body//h1|//body//h2|//body//h3|//body//h4|//body//h5|//body//h6|//body//p[not(ancestor::li)]|//body//ul[not(ancestor::li)]|//body//ol[not(ancestor::li)]|//body//img', 500 ) as $node ) {
			if ( count( $out ) >= self::MAX_ITEMS || $this->item_count >= 500 ) {
				$this->issue( 'Semantic content item limit reached.' );
				break;
			}
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			$tag = strtolower( $node->tagName );
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
			$text = self::short_text( $node->textContent );
			if ( 'img' === $tag ) {
				$src  = $node->getAttribute( 'src' );
				$item = array(
					'kind'       => 'image',
					'asset_path' => 0 === strpos( $src, '../assets/' ) ? substr( $src, 3 ) : '',
					'alt'        => self::short_text( $node->getAttribute( 'alt' ), 300 ),
				);
			} elseif ( in_array( $tag, array( 'ul', 'ol' ), true ) ) {
				$list = array();
				// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
				foreach ( $node->childNodes as $child ) {
					// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
					if ( $child instanceof \DOMElement && 'li' === strtolower( $child->tagName ) && count( $list ) < 20 ) {
						// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM extension property name.
						$list[] = self::short_text( $child->textContent, 300 );
					}
				}
				$item = array(
					'kind'    => 'list',
					'ordered' => 'ol' === $tag,
					'items'   => $list,
				);
			} elseif ( '' === $text ) {
				continue;
			} elseif ( 'p' === $tag ) {
				$item = array(
					'kind' => 'paragraph',
					'text' => $text,
				);
			} else {
				$item = array(
					'kind'  => 'heading',
					'level' => (int) substr( $tag, 1 ),
					'text'  => $text,
				);
			}
			$out[] = $item;
			++$this->item_count;
		}
		return $out;
	}

	/**
	 * Write a small standard ZIP entirely in memory. All filenames are generated.
	 *
	 * @param array $files Relative path => bytes.
	 * @return string
	 * @throws \RuntimeException Invalid ZIP members.
	 */
	public static function zip( array $files ) {
		$local   = '';
		$central = '';
		foreach ( $files as $name => $bytes ) {
			if ( ! is_string( $bytes ) || ! preg_match( '#^(?:manifest\.json|pages/p-[a-f0-9]{32}\.html|styles/(?:inline-)?[a-f0-9]{32}\.css\.txt|assets/[a-f0-9]{32}\.(?:jpg|png|webp|gif|avif))$#D', $name ) ) {
				throw new \RuntimeException( 'Invalid generated snapshot member.' );
			}
			$compressed = gzdeflate( $bytes, 4 );
			$method     = is_string( $compressed ) && strlen( $compressed ) < strlen( $bytes ) ? 8 : 0;
			$data       = 8 === $method ? $compressed : $bytes;
			$crc        = crc32( $bytes );
			$length     = strlen( $name );
			$offset     = strlen( $local );
			$local     .= pack( 'VvvvvvVVVvv', 0x04034b50, 20, 0, $method, 0, 33, $crc, strlen( $data ), strlen( $bytes ), $length, 0 ) . $name . $data;
			$central   .= pack( 'VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, $method, 0, 33, $crc, strlen( $data ), strlen( $bytes ), $length, 0, 0, 0, 0, 0, $offset ) . $name;
			if ( strlen( $local ) + strlen( $central ) + 22 > self::MAX_ARCHIVE ) {
				throw new \RuntimeException( 'Snapshot archive budget exceeded; reduce the page count.' );
			}
		}
		return $local . $central . pack( 'VvvvvVVv', 0x06054b50, 0, 0, count( $files ), count( $files ), strlen( $central ), strlen( $local ), 0 );
	}

	/**
	 * Save in three bounded, non-autoloaded database slots. No publicly served
	 * archive or writable PHP file is created. Expired slots can be reused.
	 *
	 * @param array $job Snapshot record.
	 * @throws \RuntimeException Busy/full storage or failed write.
	 */
	private static function store( array $job ) {
		global $wpdb;
		$lock = time() . ':' . bin2hex( random_bytes( 16 ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Atomic site-local option lock; all values prepared.
		$acquired = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s,%s,'no')", self::LOCK, $lock ) );
		if ( 1 !== $acquired ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Read lock directly, without a stale options cache.
			$old = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", self::LOCK ) );
			if ( is_string( $old ) && preg_match( '/^([0-9]+):[a-f0-9]{32}$/D', $old, $m ) && (int) $m[1] < time() - 300 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Expired exact-owner lock only.
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s", self::LOCK, $old ) );
			}
			throw new \RuntimeException( 'Snapshot storage is busy; retry the capture later.' );
		}
		try {
			for ( $slot = 0; $slot < self::SLOTS; ++$slot ) {
				$key = self::SLOT_PREFIX . $slot;
				$old = get_option( $key, null );
				if ( is_array( $old ) && (int) ( $old['created'] ?? 0 ) > time() - self::TTL ) {
					continue;
				}
				if ( strlen( (string) wp_json_encode( $job ) ) > 4194304 || ! update_option( $key, $job, false ) ) {
					throw new \RuntimeException( 'Private snapshot database write failed or exceeded its size budget.' );
				}
				return;
			}
			throw new \RuntimeException( 'Three recent snapshots already exist on this site; slots expire after 24 hours.' );
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Release only the lock owned by this request.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s", self::LOCK, $lock ) );
		}
	}

	/**
	 * Retrieve only a fresh site-and-actor owned job. Never return archive bytes.
	 *
	 * @param array $body Gateway identity and job ID.
	 * @return array
	 * @throws \RuntimeException Capture unavailable.
	 */
	private static function load( array $body ) {
		$id = $body['job_id'] ?? '';
		if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $id ) ) {
			throw new \RuntimeException( 'Capture not found.' );
		}
		for ( $slot = 0; $slot < self::SLOTS; ++$slot ) {
			$job = get_option( self::SLOT_PREFIX . $slot, null );
			if ( ! is_array( $job ) ) {
				continue;
			}
			$job_id   = $job['job_id'] ?? '';
			$site_id  = $job['site_id'] ?? 0;
			$actor_id = $job['actor_id'] ?? 0;
			if ( $id === $job_id && $body['site_id'] === $site_id && $body['actor_id'] === $actor_id && (int) $job['created'] > time() - self::TTL ) {
				return $job;
			}
		}
		throw new \RuntimeException( 'Capture not found.' );
	}

	/**
	 * Truthful, bounded report; no archive bytes, storage path or visual claim.
	 *
	 * @param array $job Snapshot record.
	 * @return array
	 */
	private static function report( array $job ) {
		return array(
			'job_id'            => $job['job_id'],
			'backend'           => 'native-php',
			'source'            => $job['source'],
			'mode'              => 'inert-structural-snapshot',
			'pages'             => array_map(
				static function ( $page ) {
					unset( $page['items'] );
					return $page;
				},
				$job['pages']
			),
			'asset_count'       => count( $job['assets'] ),
			'assets'            => array_slice( $job['assets'], 0, 30 ),
			'issue_count'       => count( $job['issues'] ),
			'issues'            => array_slice( $job['issues'], 0, 30 ),
			'archive_bytes'     => $job['archive_bytes'],
			'archive_sha256'    => $job['archive_sha256'],
			'expires_at'        => gmdate( 'c', $job['created'] + self::TTL ),
			'fidelity_verified' => false,
			'limitations'       => self::limitations(),
		);
	}

	/**
	 * Explicit boundaries of this shared-hosting backend.
	 *
	 * @return array
	 */
	private static function limitations() {
		return array(
			'Bounded public static HTML crawl; no source cookies, JavaScript execution, login, payment or server-side code.',
			'Linked and inline CSS are inert .css.txt evidence, not applied to snapshots; CSS imports, CSS URLs, fonts and srcset variants are not recursively fetched.',
			'Only verified, bounded raster images and links between captured pages are referenced; forms and active content are stripped.',
			'One capture at a time per network; up to 24 resource fetch attempts, 22-second application deadline, 2.5 MiB decoded data and 2 MiB ZIP; the host DNS resolver and PHP time limits still apply.',
			'Three private database snapshots per site; readable for 24 hours by the same site and actor, then eligible for slot reuse. No public archive URL.',
			'No automatic media upload, editable layout reconstruction, preview publication or fidelity verification.',
		);
	}
}
