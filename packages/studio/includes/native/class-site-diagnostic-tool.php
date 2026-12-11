<?php
/**
 * Bounded, local, read-only site diagnostics.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Free diagnostics without external requests or persistent changes. */
final class Site_Diagnostic_Tool extends \TFV_Native_MCP\Tools\Base_Tool {
	/**
	 * Tool identifier.
	 *
	 * @var string
	 */
	private $operation;

	/**
	 * Supported operations and honest scope descriptions.
	 *
	 * @var array
	 */
	const OPERATIONS = array(
		'performance_analyze_database' => 'Inspect size and estimated rows of selected site core database tables. MySQL metadata only; no row values, shared user tables or optimization.',
		'performance_analyze_plugins'  => 'Inventory active site and network plugins, versions and activation scope. Does not measure runtime cost or query latency.',
		'performance_audit_cache'      => 'Report local WordPress cache configuration and drop-in presence. Does not test HTTP cache hits, CDN or eviction behavior.',
		'seo_audit_site'               => 'Check a bounded sample of published pages for missing or duplicate titles, empty content and site search visibility. Not a rendered crawl or search ranking assessment.',
	);

	/**
	 * Select a diagnostic.
	 *
	 * @param string $operation Tool name.
	 */
	public function __construct( $operation ) {
		$this->operation = $operation;
	}

	/** {@inheritdoc} */
	public function get_name() {
		return $this->operation;
	}

	/** {@inheritdoc} */
	public function get_description() {
		return self::OPERATIONS[ $this->operation ];
	}

	/** {@inheritdoc} */
	public function get_category() {
		return 'settings';
	}

	/** {@inheritdoc} */
	public function get_required_capability() {
		return 'manage_options';
	}

	/** {@inheritdoc} */
	public function get_annotations() {
		return array(
			'readOnlyHint'    => true,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	/** {@inheritdoc} */
	public function get_input_schema() {
		return array(
			'type'                 => 'object',
			'properties'           => 'seo_audit_site' === $this->operation ? array(
				'limit' => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 100,
					'default' => 50,
				),
			) : new \stdClass(),
			'additionalProperties' => false,
		);
	}

	/**
	 * Execute within the selected blog, after gateway authorization.
	 *
	 * @param array $arguments Input arguments.
	 * @return array
	 * @throws \RuntimeException If the caller is not a site administrator.
	 * @throws \InvalidArgumentException If arguments are invalid.
	 */
	public function execute( array $arguments ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			throw new \RuntimeException( 'Site administrator required.' );
		}
		$this->refuse_undeclared_arguments( $arguments );
		switch ( $this->operation ) {
			case 'performance_analyze_database':
				$result = self::database();
				break;
			case 'performance_analyze_plugins':
				$result = self::plugins();
				break;
			case 'performance_audit_cache':
				$result = self::cache();
				break;
			case 'seo_audit_site':
				$limit = $arguments['limit'] ?? 50;
				if ( ! is_int( $limit ) || $limit < 1 || $limit > 100 ) {
					throw new \InvalidArgumentException( 'limit must be an integer from 1 to 100.' );
				}
				$result = self::seo( $limit );
				break;
			default:
				throw new \InvalidArgumentException( 'Unknown diagnostic.' );
		}
		return array_merge( array( 'site_id' => get_current_blog_id() ), $result );
	}

	/**
	 * Inspect metadata for core blog tables, excluding global tables.
	 *
	 * @return array
	 */
	private static function database() {
		global $wpdb;
		$rows = array();
		foreach ( $wpdb->tables( 'blog', true ) as $logical => $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh metadata only; exact escaped WordPress-owned table name.
			$row = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table ) ), ARRAY_A );
			if ( ! is_array( $row ) || ( $row['Name'] ?? '' ) !== $table ) {
				$rows[] = array(
					'table'     => $logical,
					'available' => false,
				);
				continue;
			}
			$rows[] = array(
				'table'          => $logical,
				'available'      => true,
				'estimated_rows' => isset( $row['Rows'] ) ? (int) $row['Rows'] : null,
				'data_bytes'     => isset( $row['Data_length'] ) ? (int) $row['Data_length'] : null,
				'index_bytes'    => isset( $row['Index_length'] ) ? (int) $row['Index_length'] : null,
			);
		}
		return array(
			'tables' => $rows,
			'scope'  => 'Core blog table metadata only. InnoDB row counts and allocated bytes are estimates; unavailable metadata is not zero. No shared tables, queries, row content or cleanup.',
		);
	}

	/**
	 * Report active plugins for the selected blog.
	 *
	 * @return array
	 */
	private static function plugins() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$local   = (array) get_option( 'active_plugins', array() );
		$network = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
		$active  = array_values( array_unique( array_merge( $local, $network ) ) );
		sort( $active, SORT_STRING );
		$rows = array();
		foreach ( array_slice( $active, 0, 200 ) as $file ) {
			if ( ! is_string( $file ) || validate_file( $file ) || ! is_file( WP_PLUGIN_DIR . '/' . $file ) ) {
				continue;
			}
			$data   = get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false );
			$rows[] = array(
				'plugin'  => $file,
				'name'    => sanitize_text_field( $data['Name'] ),
				'version' => sanitize_text_field( $data['Version'] ),
				'scope'   => in_array( $file, $network, true ) ? 'network' : 'site',
			);
		}
		return array(
			'active_count' => count( $active ),
			'plugins'      => $rows,
			'truncated'    => count( $active ) > 200,
			'scope'        => 'Activation inventory only, limited to 200 plugin files. Must-use plugins, drop-ins and runtime cost are not measured.',
		);
	}

	/**
	 * Report cache indicators without attempting a flush or probe.
	 *
	 * @return array
	 */
	private static function cache() {
		return array(
			'wp_cache_constant'     => defined( 'WP_CACHE' ) && WP_CACHE,
			'external_object_cache' => (bool) wp_using_ext_object_cache(),
			'object_cache_dropin'   => is_file( WP_CONTENT_DIR . '/object-cache.php' ),
			'advanced_cache_dropin' => is_file( WP_CONTENT_DIR . '/advanced-cache.php' ),
			'runtime_scope'         => 'Current PHP process; switch_to_blog does not reload cache implementations.',
			'behavior_tested'       => false,
			'scope'                 => 'Configuration indicators only. Page caching, CDN, hit rate and latency have not been tested.',
		);
	}

	/**
	 * Check published pages without rendering or disclosing their contents.
	 *
	 * @param int $limit Maximum sampled pages.
	 * @return array
	 */
	private static function seo( $limit ) {
		$posts     = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'publish',
				'has_password'     => false,
				'posts_per_page'   => $limit + 1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		$truncated = count( $posts ) > $limit;
		$posts     = array_slice( $posts, 0, $limit );
		$seen      = array();
		$findings  = array();
		foreach ( $posts as $post ) {
			$title = trim( wp_strip_all_tags( $post->post_title ) );
			if ( '' === $title ) {
				$findings[] = array(
					'post_id' => (int) $post->ID,
					'issue'   => 'empty_title',
				);
			} else {
				$key = strtolower( $title );
				if ( isset( $seen[ $key ] ) ) {
					$findings[] = array(
						'post_id'       => (int) $post->ID,
						'issue'         => 'duplicate_title_in_sample',
						'other_post_id' => $seen[ $key ],
					);
				} else {
					$seen[ $key ] = (int) $post->ID;
				}
			}
			if ( '' === trim( $post->post_content ) ) {
				$findings[] = array(
					'post_id' => (int) $post->ID,
					'issue'   => 'empty_stored_content',
				);
			}
		}
		return array(
			'search_visibility_enabled' => (bool) get_option( 'blog_public' ),
			'sampled_pages'             => count( $posts ),
			'truncated'                 => $truncated,
			'findings'                  => $findings,
			'scope'                     => 'Published non-password-protected pages in ID order only. Stored title/content checks; no HTML rendering, SEO metadata, link crawl or index verification.',
		);
	}
}
