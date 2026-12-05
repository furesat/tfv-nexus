<?php
/**
 * Owner-scoped resumable native clone project tools.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Explicit project lifecycle through the existing Native MCP gateway. */
final class Clone_Project_Tool extends \TFV_Native_MCP\Tools\Base_Tool {
	const OPERATIONS = array(
		'clone_project_start'   => 'Start an authorized resumable migration to the selected non-main noindex site, up to 500 public page URLs. One active project per site, no daily snapshot count limit. Does not publish.',
		'clone_project_step'    => 'Advance one to five checkpointed units of one page: capture, verified raster import, or editable draft transfer and verification. Call repeatedly until the queue drains; no background scheduler. Does not overwrite or publish pages.',
		'clone_project_enqueue' => 'Add up to 100 further explicitly authorized same-source/alias page URLs to the existing project frontier, deduplicated and within its 500-URL capacity.',
		'clone_project_status'  => 'Read the selected site and actor owned clone project checkpoint, queue counts and paginated source rows. Does not expose private archive bytes.',
		'clone_project_verify'  => 'Recheck saved draft ownership, title, content hash and draft status for a bounded window of project pages. Not a visual parity check.',
		'clone_project_retry'   => 'Retry a failed source capture or blocked transfer; optionally skip the blocked unit and continue. Never overwrites verified drafts.',
		'clone_project_close'   => 'Explicitly discard the private queue and any active snapshot. All imported drafts and attachments remain. Never deletes WordPress content.',
	);

	/**
	 * Selected operation.
	 *
	 * @var string
	 */
	private $operation;

	/**
	 * Set a fixed supported route.
	 *
	 * @param string $operation Tool name.
	 * @throws \InvalidArgumentException Unknown tool.
	 */
	public function __construct( $operation ) {
		if ( ! isset( self::OPERATIONS[ $operation ] ) ) {
			throw new \InvalidArgumentException( 'Unknown clone project tool.' );
		}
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
	public function is_disabled_by_default() {
		return true;
	}

	/** {@inheritdoc} */
	public function get_annotations() {
		return array(
			'readOnlyHint'    => in_array( $this->operation, array( 'clone_project_status', 'clone_project_verify' ), true ),
			'destructiveHint' => 'clone_project_close' === $this->operation,
			'openWorldHint'   => 'clone_project_step' === $this->operation,
		);
	}

	/**
	 * Keep gateway policy, owner grant, OAuth scope and close confirmation.
	 *
	 * @param array $arguments Validated arguments.
	 * @return string
	 */
	public function get_approval_policy( array $arguments ) {
		return in_array( $this->operation, array( 'clone_project_start', 'clone_project_step', 'clone_project_close' ), true ) ? 'always' : 'inherit';
	}

	/** {@inheritdoc} */
	public function get_redacted_arguments() {
		return array( 'url', 'seed_urls', 'alias_hosts', 'asset_hosts', 'project_id', 'page_key' );
	}

	/** {@inheritdoc} */
	public function get_input_schema() {
		$id       = array(
			'type'    => 'string',
			'pattern' => '^[a-f0-9]{32}$',
		);
		$hosts    = array(
			'type'     => 'array',
			'maxItems' => 15,
			'items'    => array(
				'type'      => 'string',
				'maxLength' => 253,
			),
		);
		$p        = array( 'project_id' => $id );
		$required = array( 'project_id' );
		if ( 'clone_project_start' === $this->operation ) {
			$p        = array(
				'url'         => array(
					'type'      => 'string',
					'maxLength' => 1024,
				),
				'authorized'  => array(
					'type'        => 'boolean',
					'description' => 'Explicit permission to reproduce public source pages and assets in the selected staging site.',
				),
				'max_pages'   => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 500,
					'default' => 500,
				),
				'alias_hosts' => $hosts,
				'asset_hosts' => $hosts,
				'seed_urls'   => array(
					'type'     => 'array',
					'maxItems' => 100,
					'items'    => array(
						'type'      => 'string',
						'maxLength' => 1024,
					),
				),
			);
			$required = array( 'url', 'authorized' );
		} elseif ( 'clone_project_enqueue' === $this->operation ) {
			$p['seed_urls'] = array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => 100,
				'items'    => array(
					'type'      => 'string',
					'maxLength' => 1024,
				),
			);
			$required[]     = 'seed_urls';
		} elseif ( 'clone_project_step' === $this->operation ) {
			$p['max_units'] = array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 5,
				'default' => 1,
			);
		} elseif ( in_array( $this->operation, array( 'clone_project_status', 'clone_project_verify' ), true ) ) {
			if ( 'clone_project_status' === $this->operation ) {
				$required = array();
			}
			$p['offset'] = array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 500,
			);
			$p['limit']  = array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 25,
			);
		} elseif ( 'clone_project_retry' === $this->operation ) {
			$p['page_key'] = array(
				'type'    => 'string',
				'pattern' => '^[a-f0-9]{64}$',
			);
			$p['skip']     = array( 'type' => 'boolean' );
			$required[]    = 'page_key';
		} elseif ( 'clone_project_close' === $this->operation ) {
			$p['confirm'] = array(
				'type'        => 'boolean',
				'description' => 'True explicitly discards the project checkpoint, while retaining drafts and uploaded media.',
			);
			$required[]   = 'confirm';
		}
		return array(
			'type'                 => 'object',
			'properties'           => $p,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * Execute the selected project operation through the native gateway.
	 *
	 * @param array $arguments Validated tool arguments.
	 * @return array
	 * @throws \InvalidArgumentException Missing or unexpected arguments.
	 */
	public function execute( array $arguments ) {
		$schema = $this->get_input_schema();
		if ( array_diff( array_keys( $arguments ), array_keys( $schema['properties'] ) ) || array_diff( $schema['required'], array_keys( $arguments ) ) ) {
			throw new \InvalidArgumentException( 'Missing or unexpected clone project arguments.' );
		}
		foreach ( array( 'alias_hosts', 'asset_hosts', 'seed_urls' ) as $key ) {
			if ( isset( $arguments[ $key ] ) && ! is_array( $arguments[ $key ] ) ) {
				throw new \InvalidArgumentException( 'Expected clone project list argument.' );
			}
		}
		return Clone_Project::execute( substr( $this->operation, strlen( 'clone_project_' ) ), $arguments );
	}
}
