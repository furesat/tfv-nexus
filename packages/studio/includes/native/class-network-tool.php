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
		return 'tfv_network_' . $this->operation; }
	/**
	 * Return the network policy category.
	 *
	 * @return mixed
	 */
	public function get_category() {
		return 'network'; }
	/**
	 * Return the base WordPress capability.
	 *
	 * @return mixed
	 */
	public function get_required_capability() {
		return 'read'; }
	/**
	 * Describe the selected network operation.
	 *
	 * @return mixed
	 */
	public function get_description() {
		return array(
			'sites'       => 'List only sites authorised by Network Admin and WordPress membership. New sites inherit the central policy automatically.',
			'create_site' => 'Create a site in the current network. Network Owner only. Domain is fixed to the network; path must be a new child path.',
			'status'      => 'Read native engine, caller delegation and migration status. No credentials.',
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
			) : new \stdClass(),
			'required'             => 'create_site' === $this->operation ? array( 'slug', 'title' ) : array(),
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
