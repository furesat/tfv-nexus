<?php
/**
 * Native MCP adapter for bounded local analyses.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Exposes each independent local algorithm through the existing network gateway. */
final class Local_Analysis_Tool extends \TFV_Native_MCP\Tools\Base_Tool {
	/**
	 * Stable tool identifier.
	 *
	 * @var string
	 */
	private $operation;

	/**
	 * Definition for the selected operation.
	 *
	 * @var array
	 */
	private $spec;

	/**
	 * Select an analysis operation.
	 *
	 * @param string $operation Stable tool identifier.
	 * @throws \InvalidArgumentException If the operation is not registered.
	 */
	public function __construct( $operation ) {
		$this->operation = $operation;
		$this->spec      = Local_Analysis::catalogue()[ $operation ] ?? null;
		if ( null === $this->spec ) {
			throw new \InvalidArgumentException( 'Unknown local analysis.' );
		}
	}

	/** {@inheritdoc} */
	public function get_name() {
		return $this->operation;
	}

	/** {@inheritdoc} */
	public function get_description() {
		return $this->spec['description'] . ' Caller-supplied data only. No live site content is read or changed.';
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
		$types      = array(
			's' => 'string',
			'i' => 'integer',
			'n' => 'number',
			'b' => 'boolean',
			'a' => 'array',
			'o' => 'object',
		);
		$properties = array();
		foreach ( $this->spec['fields'] as $name => $type ) {
			$properties[ $name ] = array( 'type' => $types[ $type ] );
			if ( 's' === $type ) {
				$properties[ $name ]['maxLength'] = 262144;
			} elseif ( 'a' === $type ) {
				$properties[ $name ]['maxItems'] = 1000;
				$properties[ $name ]['items']    = new \stdClass();
			} elseif ( 'o' === $type ) {
				$properties[ $name ]['maxProperties'] = 1000;
			}
		}
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => array_keys( $properties ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Require declared arguments even for read-only tools.
	 *
	 * @return array
	 */
	public function accepted_arguments(): ?array {
		return array_keys( $this->spec['fields'] );
	}

	/**
	 * Prevent caller-supplied payloads from appearing in argument logs.
	 *
	 * @return array
	 */
	public function get_redacted_arguments() {
		return array_keys( $this->spec['fields'] );
	}

	/**
	 * Record a bounded payload fingerprint, not customer data.
	 *
	 * @param array $arguments Supplied operation arguments.
	 * @return array
	 */
	public function redact_for_record( array $arguments ) {
		$encoded = wp_json_encode( $arguments );
		return array( 'payload_sha256' => hash( 'sha256', is_string( $encoded ) ? $encoded : '' ) );
	}

	/**
	 * Execute after the Native Gateway has authorized and switched site.
	 *
	 * @param array $arguments Supplied operation arguments.
	 * @return array
	 * @throws \RuntimeException When the actor lacks owner permissions.
	 */
	public function execute( array $arguments ) {
		if ( ! current_user_can( 'manage_options' ) || ( is_multisite() && ! is_super_admin( get_current_user_id() ) ) ) {
			throw new \RuntimeException( 'Network Owner required.' );
		}
		return array(
			'site_id' => get_current_blog_id(),
			'tool'    => $this->operation,
			'scope'   => 'Caller-supplied bounded data, no site changes or external requests.',
			'result'  => Local_Analysis::run( $this->operation, $arguments ),
		);
	}
}
