<?php
/**
 * Native central network tools.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Native central network tools. */
final class Network_Tool extends \TFV_Native_MCP\Tools\Base_Tool {
	/**
	 * Module state.
	 *
	 * @var mixed
	 */
	private $operation;
	/**
	 * Select the network operation served by this tool.
	 *
	 * @param mixed $operation Operation operation.
	 * @return mixed
	 */
	public function __construct( $operation ) {
		$this->operation = $operation; }
	/**
	 * Return the stable MCP tool name.
	 *
	 * @return mixed
	 */
	public function get_name() {
		if ( in_array( $this->operation, array( 'performance_analyze_autoload', 'security_audit_permissions', 'project_validate_manifest', 'seo_serp_preview' ), true ) ) {
			return $this->operation;
		}
		return 'tfv_network_' . $this->operation; }
	/**
	 * Return the network policy category.
	 *
	 * @return mixed
	 */
	public function get_category() {
		if ( in_array( $this->operation, array( 'performance_analyze_autoload', 'security_audit_permissions' ), true ) ) {
			return 'settings';
		}
		return 'network'; }
	/**
	 * Return the base WordPress capability.
	 *
	 * @return mixed
	 */
	public function get_required_capability() {
		if ( in_array( $this->operation, array( 'performance_analyze_autoload', 'security_audit_permissions' ), true ) ) {
			return 'manage_options';
		}
		return 'read'; }
	/**
	 * Describe the selected network operation.
	 *
	 * @return mixed
	 */
	public function get_description() {
		return array(
			'sites'                        => 'List only sites authorised by Network Admin and WordPress membership. New sites inherit the central policy automatically.',
			'create_site'                  => 'Create a site in the current network. Network Owner only. Domain is fixed to the network; path must be a new child path.',
			'status'                       => 'Read native engine, caller delegation and migration status. No credentials.',
			'tool_inventory'               => 'List the central native registry with groups and read/write classification. Network Owner only; registered does not mean permitted for every connection.',
			'performance_analyze_autoload' => 'Report aggregate count and stored bytes for autoloaded WordPress options on the selected site. Returns no option names or values and makes no changes.',
			'security_audit_permissions'   => 'Report which site roles grant selected sensitive WordPress capabilities. Does not list users or inspect custom capabilities.',
			'project_validate_manifest'    => 'Validate a bounded tfv.project-manifest.v1 document and report errors. No project is imported or changed.',
			'seo_serp_preview'             => 'Preview a supplied page title and description with approximate character counts. Does not query a search engine or predict actual display.',
		)[ $this->operation ];
	}
	/**
	 * Describe the native tool arguments.
	 *
	 * @return mixed
	 */
	public function get_input_schema() {
		return array(
			'type'                 => 'object',
			'properties'           => 'create_site' === $this->operation ? array(
				'slug'  => array(
					'type'    => 'string',
					'pattern' => '^[a-z0-9][a-z0-9-]{0,49}$',
				),
				'title' => array(
					'type'      => 'string',
					'maxLength' => 200,
				),
			) : ( 'seo_serp_preview' === $this->operation ? array(
				'title'       => array(
					'type'      => 'string',
					'minLength' => 1,
					'maxLength' => 500,
				),
				'description' => array(
					'type'      => 'string',
					'maxLength' => 2000,
				),
			) : ( 'project_validate_manifest' === $this->operation ? array(
				'manifest' => array(
					'type'        => 'object',
					'description' => 'A tfv.project-manifest.v1 document with schema and pages.',
				),
			) : ( 'tool_inventory' === $this->operation ? array(
				'offset' => array(
					'type'    => 'integer',
					'minimum' => 0,
				),
				'limit'  => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 200,
				),
			) : new \stdClass() ) ) ),
			'required'             => 'create_site' === $this->operation ? array( 'slug', 'title' ) : ( 'project_validate_manifest' === $this->operation ? array( 'manifest' ) : ( 'seo_serp_preview' === $this->operation ? array( 'title' ) : array() ) ),
			'additionalProperties' => false,
		);
	}
	/**
	 * Describe the operation effects to MCP clients.
	 *
	 * @return mixed
	 */
	public function get_annotations() {
		return array(
			'readOnlyHint'    => 'create_site' !== $this->operation,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}
	/**
	 * Run the network operation after gateway authorisation.
	 *
	 * @throws \RuntimeException When a network operation is refused.
	 * @throws \InvalidArgumentException When site arguments are invalid.
	 *
	 * @param array $arguments Operation arguments.
	 * @return mixed
	 */
	public function execute( array $arguments ) {
		if ( 'seo_serp_preview' === $this->operation ) {
			$title       = isset( $arguments['title'] ) && is_string( $arguments['title'] ) ? trim( wp_strip_all_tags( $arguments['title'] ) ) : '';
			$description = isset( $arguments['description'] ) && is_string( $arguments['description'] ) ? trim( wp_strip_all_tags( $arguments['description'] ) ) : '';
			if ( '' === $title || strlen( $title ) > 2000 || strlen( $description ) > 8000 ) {
				throw new \InvalidArgumentException( 'A non-empty, bounded title and description are required.' );
			}
			$title_count = preg_match_all( '/./us', $title );
			$desc_count  = preg_match_all( '/./us', $description );
			if ( false === $title_count || false === $desc_count ) {
				throw new \InvalidArgumentException( 'Title and description must be valid UTF-8.' );
			}
			return array(
				'title'                  => $title,
				'description'            => $description,
				'title_characters'       => $title_count,
				'description_characters' => $desc_count,
				'title_over_60'          => $title_count > 60,
				'description_over_160'   => $desc_count > 160,
				'note'                   => 'Character thresholds are rough guidance only. Search engines may rewrite text and use pixel width or other limits.',
			);
		}
		if ( 'project_validate_manifest' === $this->operation ) {
			$manifest = $arguments['manifest'] ?? null;
			$encoded  = wp_json_encode( $manifest );
			if ( ! is_array( $manifest ) || ! is_string( $encoded ) || strlen( $encoded ) > 262144 ) {
				throw new \InvalidArgumentException( 'Manifest must be an object no larger than 256 KiB.' );
			}
			$errors = array();
			if ( 'tfv.project-manifest.v1' !== ( $manifest['schema'] ?? '' ) ) {
				$errors[] = 'schema must be tfv.project-manifest.v1';
			}
			$pages = $manifest['pages'] ?? null;
			if ( ! is_array( $pages ) || array_values( $pages ) !== $pages || count( $pages ) > 1000 ) {
				$errors[] = 'pages must be a list of at most 1000 entries';
				$pages    = array();
			}
			$paths = array();
			foreach ( $pages as $index => $page ) {
				$path  = is_array( $page ) ? ( $page['path'] ?? null ) : null;
				$title = is_array( $page ) ? ( $page['title'] ?? null ) : null;
				if ( ! is_string( $path ) || strlen( $path ) > 200 || ! preg_match( '#^/(?:[a-z0-9][a-z0-9-]*/)*$#D', $path ) ) {
					$errors[] = "pages[$index].path must be an absolute, lowercase WordPress path with a trailing slash";
				} elseif ( isset( $paths[ $path ] ) ) {
					$errors[] = "pages[$index].path duplicates another page";
				} else {
					$paths[ $path ] = true;
				}
				if ( ! is_string( $title ) || '' === trim( $title ) || strlen( $title ) > 200 ) {
					$errors[] = "pages[$index].title must be a non-empty string of at most 200 bytes";
				}
			}
			return array(
				'valid'  => ! $errors,
				'schema' => 'tfv.project-manifest.v1',
				'pages'  => count( $pages ),
				'errors' => $errors,
				'scope'  => 'Validates schema and page identity only; assets, content, source safety and deploy readiness require separate checks.',
			);
		}
		if ( 'performance_analyze_autoload' === $this->operation ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				throw new \RuntimeException( 'Site administrator required.' );
			}
			global $wpdb;
			$values = function_exists( 'wp_autoload_values_to_autoload' ) ? wp_autoload_values_to_autoload() : array( 'yes', 'on', 'auto-on', 'auto' );
			if ( ! is_array( $values ) || ! $values ) {
				return array(
					'site_id'      => get_current_blog_id(),
					'option_count' => 0,
					'bytes'        => 0,
					'measurement'  => 'No autoload values are configured.',
				);
			}
			$placeholders = implode( ', ', array_fill( 0, count( $values ), '%s' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Table name and generated placeholders come from WordPress, not user input.
			$query = $wpdb->prepare( "SELECT COUNT(*) AS option_count, COALESCE(SUM(LENGTH(option_value)), 0) AS bytes FROM {$wpdb->options} WHERE autoload IN ($placeholders)", $values );
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh aggregate for the selected site's options; prepared immediately above.
			$row = $wpdb->get_row( $query, ARRAY_A );
			if ( ! is_array( $row ) ) {
				throw new \RuntimeException( 'Autoload totals are unavailable.' );
			}
			return array(
				'site_id'      => get_current_blog_id(),
				'option_count' => (int) $row['option_count'],
				'bytes'        => (int) $row['bytes'],
				'measurement'  => 'Stored option-value bytes, not runtime memory or query latency.',
			);
		}
		if ( 'security_audit_permissions' === $this->operation ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				throw new \RuntimeException( 'Site administrator required.' );
			}
			$caps  = array( 'manage_options', 'edit_users', 'create_users', 'delete_users', 'install_plugins', 'activate_plugins', 'edit_plugins', 'unfiltered_html' );
			$roles = array();
			foreach ( wp_roles()->roles as $slug => $role ) {
				$granted = array();
				foreach ( $caps as $cap ) {
					if ( ! empty( $role['capabilities'][ $cap ] ) ) {
						$granted[] = $cap;
					}
				}
				$roles[] = array(
					'role'                   => $slug,
					'sensitive_capabilities' => $granted,
				);
			}
			return array(
				'site_id' => get_current_blog_id(),
				'roles'   => $roles,
				'scope'   => 'Direct role grants only; user-specific grants, filters, Multisite super-admin rules and custom capabilities are not evaluated.',
			);
		}
		if ( 'sites' === $this->operation ) {
			$out = array();
			foreach ( get_sites(
				array(
					'network_id' => get_current_network_id(),
					'number'     => 0,
				)
			) as $site ) {
				if ( Policy::site_allowed( (int) $site->blog_id ) ) {
					$out[] = array(
						'site_id' => (int) $site->blog_id,
						'url'     => get_site_url( $site->blog_id ),
						'title'   => get_blog_option( $site->blog_id, 'blogname' ),
					);
				}
			}
			return array( 'sites' => $out );
		}
		if ( 'status' === $this->operation ) {
			if ( is_super_admin( get_current_user_id() ) ) {
				update_site_option(
					'tfv_nexus_native_probe',
					array(
						'time'    => time(),
						'version' => TFV_STUDIO_VERSION,
						'actor'   => get_current_user_id(),
					)
				); }
			return array(
				'engine'        => Engine::VERSION,
				'studio'        => TFV_STUDIO_VERSION,
				'endpoint'      => get_rest_url( get_main_site_id(), 'tfv-nexus-mcp/v1/mcp' ),
				'autopilot'     => Policy::autopilot(),
				'legacy_active' => defined( 'EASY_MCP_AI_VERSION' ),
				'migration'     => get_site_option( 'tfv_nexus_native_migration', 'parallel-validation' ),
			);
		}
		if ( 'tool_inventory' === $this->operation ) {
			if ( ! is_super_admin( get_current_user_id() ) || ! current_user_can( 'manage_network_options' ) ) {
				throw new \RuntimeException( 'Network Owner required.' );
			}
			$registry = \TFV_Native_MCP\Plugin::instance()->get_tool_registry();
			if ( ! $registry ) {
				throw new \RuntimeException( 'Central tool registry is unavailable.' );
			}
				$rows = array();
			foreach ( $registry->get_all_definitions() as $definition ) {
				$tool   = $registry->get_tool( $definition['name'] );
				$rows[] = array(
					'name'     => $definition['name'],
					'group'    => $tool->get_category(),
					'readOnly' => ! empty( $definition['annotations']['readOnlyHint'] ),
				);
			}
				usort(
					$rows,
					static function ( $a, $b ) {
						return strcmp( $a['name'], $b['name'] );
					}
				);
				$offset = isset( $arguments['offset'] ) ? max( 0, (int) $arguments['offset'] ) : 0;
				$limit  = isset( $arguments['limit'] ) ? min( 200, max( 1, (int) $arguments['limit'] ) ) : 100;
				return array(
					'total'  => count( $rows ),
					'offset' => $offset,
					'tools'  => array_slice( $rows, $offset, $limit ),
					'note'   => 'Registered tools still require their own policy, scope, site access and WordPress capability checks.',
				);
		}
		if ( ! is_super_admin( get_current_user_id() ) || ! current_user_can( 'manage_sites' ) ) {
			throw new \RuntimeException( 'Network Owner required.' );
		}
		$slug = isset( $arguments['slug'] ) ? $arguments['slug'] : '';
		if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9][a-z0-9-]{0,49}$/D', $slug ) || empty( $arguments['title'] ) ) {
			throw new \InvalidArgumentException( 'Valid slug and title required.' );
		}
		$network = get_network();
		$path    = trailingslashit( $network->path ) . $slug . '/';
		if ( domain_exists( $network->domain, $path, $network->id ) ) {
			throw new \RuntimeException( 'Site already exists; nothing changed.' );
		}
		$id = wp_insert_site(
			array(
				'domain'     => $network->domain,
				'path'       => $path,
				'network_id' => $network->id,
				'title'      => sanitize_text_field( $arguments['title'] ),
				'user_id'    => get_current_user_id(),
				'public'     => 0,
			)
		);
		if ( is_wp_error( $id ) ) {
			throw new \RuntimeException( esc_html( $id->get_error_message() ) );
		}
		return array(
			'site_id'           => (int) $id,
			'url'               => get_site_url( $id ),
			'centrally_managed' => true,
		);
	}
}
