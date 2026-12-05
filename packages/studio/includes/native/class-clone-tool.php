<?php
/**
 * Native client for the private authorized source capture worker.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Clone capture, inspection and editable-content preview. Never publishes a site. */
final class Clone_Tool extends \TFV_Native_MCP\Tools\Base_Tool {
	/**
	 * Supported operations.
	 *
	 * @var array
	 */
	const OPERATIONS = array(
		'clone_capture_site'      => 'Capture an authorized public URL into a private, sanitized, multi-page HTML/CSS/media snapshot using the native PHP engine (or an explicitly configured private worker). No WordPress content is modified; scripts and server-side behavior are not copied.',
		'clone_get_report'        => 'Read the capture report for your selected site and actor. Reports missing assets, unsupported features and archive hash.',
		'clone_inspect_page'      => 'Read a bounded window of extracted semantic page content from a capture owned by the selected site and actor.',
		'clone_verify_archive'    => 'Verify the stored snapshot archive byte length and SHA-256. Not a visual fidelity or deployment check.',
		'clone_preview_gutenberg' => 'Preview safe editable Gutenberg heading, paragraph, list and mapped image blocks in raw_content for captured content. Does not recreate the source layout or publish anything.',
	);

	/**
	 * Operation identifier.
	 *
	 * @var string
	 */
	private $operation;

	/**
	 * Select an operation.
	 *
	 * @param string $operation Tool name.
	 * @throws \InvalidArgumentException When the operation is not known.
	 */
	public function __construct( $operation ) {
		if ( ! isset( self::OPERATIONS[ $operation ] ) ) {
			throw new \InvalidArgumentException( 'Unknown clone operation.' );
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
	public function get_annotations() {
		return array(
			'readOnlyHint'    => 'clone_capture_site' !== $this->operation,
			'destructiveHint' => false,
			'openWorldHint'   => 'clone_capture_site' === $this->operation,
		);
	}

	/** {@inheritdoc} */
	public function is_disabled_by_default() {
		return true;
	}

	/**
	 * Return the legacy approval policy for the selected operation.
	 *
	 * @param array $arguments Operation arguments.
	 * @return string Policy name.
	 */
	public function get_approval_policy( array $arguments ) {
		return 'clone_capture_site' === $this->operation ? 'always' : 'inherit';
	}

	/** {@inheritdoc} */
	public function get_redacted_arguments() {
		return array( 'url', 'job_id', 'asset_hosts', 'alias_hosts', 'asset_map' );
	}

	/** {@inheritdoc} */
	public function get_input_schema() {
		if ( 'clone_capture_site' === $this->operation ) {
			$hosts      = array(
				'type'     => 'array',
				'maxItems' => 15,
				'items'    => array(
					'type'      => 'string',
					'maxLength' => 253,
				),
			);
			$properties = array(
				'url'         => array(
					'type'      => 'string',
					'maxLength' => 2048,
				),
				'authorized'  => array(
					'type'        => 'boolean',
					'description' => 'The owner explicitly confirms permission to reproduce the source and its assets.',
				),
				'asset_hosts' => $hosts,
				'alias_hosts' => $hosts,
				'max_pages'   => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 40,
					'default' => 12,
				),
			);
			$required   = array( 'url', 'authorized' );
		} else {
			$properties = array(
				'job_id' => array(
					'type'    => 'string',
					'pattern' => '^[a-f0-9]{32}$',
				),
			);
			$required   = array( 'job_id' );
			if ( in_array( $this->operation, array( 'clone_inspect_page', 'clone_preview_gutenberg' ), true ) ) {
				$properties['page_index'] = array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 39,
				);
				$properties['offset']     = array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 200,
				);
				$properties['limit']      = array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 25,
				);
				$required[]               = 'page_index';
			}
			if ( 'clone_preview_gutenberg' === $this->operation ) {
				$properties['asset_map'] = array(
					'type'                 => 'object',
					'description'          => 'Captured asset path to an existing image attachment ID in the selected WordPress site. No uploads are performed.',
					'additionalProperties' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				);
			}
		}
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * Validate and execute a clone operation in the selected site's gateway.
	 *
	 * @param array $arguments Operation arguments.
	 * @return array
	 * @throws \RuntimeException When permission or the worker is unavailable.
	 * @throws \InvalidArgumentException When arguments are invalid.
	 */
	public function execute( array $arguments ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_super_admin( get_current_user_id() ) ) {
			throw new \RuntimeException( 'Network Owner required.' );
		}
		$schema = $this->get_input_schema();
		if ( array_diff( array_keys( $arguments ), array_keys( $schema['properties'] ) ) || array_diff( $schema['required'], array_keys( $arguments ) ) ) {
			throw new \InvalidArgumentException( 'Missing or unexpected clone arguments.' );
		}
		$body = array(
			'site_id'  => get_current_blog_id(),
			'actor_id' => get_current_user_id(),
		);
		if ( 'clone_capture_site' === $this->operation ) {
			if ( true !== $arguments['authorized'] || ! is_string( $arguments['url'] ) || strlen( $arguments['url'] ) > 2048 ) {
				throw new \InvalidArgumentException( 'An authorized source URL is required.' );
			}
			$url = wp_parse_url( $arguments['url'] );
			if ( ! is_array( $url ) || ! in_array( $url['scheme'] ?? '', array( 'http', 'https' ), true ) || empty( $url['host'] ) || isset( $url['user'] ) || isset( $url['pass'] ) ) {
				throw new \InvalidArgumentException( 'Expected a public HTTP(S) URL without credentials.' );
			}
			$max_pages = $arguments['max_pages'] ?? 12;
			if ( ! is_int( $max_pages ) || $max_pages < 1 || $max_pages > 40 ) {
				throw new \InvalidArgumentException( 'max_pages must be between 1 and 40.' );
			}
			foreach ( array( 'asset_hosts', 'alias_hosts' ) as $key ) {
				$hosts = $arguments[ $key ] ?? array();
				if ( ! is_array( $hosts ) || array_values( $hosts ) !== $hosts || count( $hosts ) > 15 ) {
					throw new \InvalidArgumentException( 'Expected a bounded host allowlist.' );
				}
				foreach ( $hosts as $host ) {
					if ( ! is_string( $host ) || strlen( $host ) > 253 || ! preg_match( '/^[a-zA-Z0-9.-]+$/D', $host ) ) {
						throw new \InvalidArgumentException( 'Expected hostnames, not URLs.' );
					}
				}
				$body[ $key ] = $hosts;
			}
			$body['url']        = $arguments['url'];
			$body['authorized'] = true;
			$body['max_pages']  = $max_pages;
			return self::request( 'capture', $body );
		}
		if ( ! is_string( $arguments['job_id'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $arguments['job_id'] ) ) {
			throw new \InvalidArgumentException( 'Invalid capture identifier.' );
		}
		$body['job_id'] = $arguments['job_id'];
		if ( 'clone_get_report' === $this->operation ) {
			return self::request( 'report', $body );
		}
		if ( 'clone_verify_archive' === $this->operation ) {
			return self::request( 'verify', $body );
		}
		foreach ( array(
			'page_index' => array( null, 0, 39 ),
			'offset'     => array( 0, 0, 200 ),
			'limit'      => array( 25, 1, 25 ),
		) as $key => $rule ) {
			$value = $arguments[ $key ] ?? $rule[0];
			if ( ! is_int( $value ) || $value < $rule[1] || $value > $rule[2] ) {
				throw new \InvalidArgumentException( 'Invalid page content window.' );
			}
			$body[ $key ] = $value;
		}
		$page = self::request( 'page', $body );
		if ( 'clone_inspect_page' === $this->operation ) {
			return $page;
		}
		$map = $arguments['asset_map'] ?? array();
		if ( ! is_array( $map ) || count( $map ) > 200 ) {
			throw new \InvalidArgumentException( 'Invalid attachment mapping.' );
		}
		return self::blocks( $page, $map );
	}

	/**
	 * Dispatch to native PHP by default, or an explicitly configured worker. User input never selects a worker endpoint.
	 *
	 * @param string $route Fixed API operation.
	 * @param array  $body Request body.
	 * @return array
	 * @throws \RuntimeException When configuration or transport fails.
	 */
	private static function request( $route, array $body ) {
		if ( ! defined( 'TFV_NEXUS_CLONE_WORKER_URL' ) && ! defined( 'TFV_NEXUS_CLONE_WORKER_TOKEN' ) ) {
			return Clone_Local::dispatch( $route, $body );
		}
		if ( ! defined( 'TFV_NEXUS_CLONE_WORKER_URL' ) || ! defined( 'TFV_NEXUS_CLONE_WORKER_TOKEN' ) || ! is_string( TFV_NEXUS_CLONE_WORKER_TOKEN ) || strlen( TFV_NEXUS_CLONE_WORKER_TOKEN ) < 32 ) {
			throw new \RuntimeException( 'Incomplete explicit clone worker configuration. Configure both constants, or remove both to use native PHP.' );
		}
		$base = rtrim( TFV_NEXUS_CLONE_WORKER_URL, '/' );
		$url  = wp_parse_url( $base );
		if ( ! is_array( $url ) || empty( $url['host'] ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['query'] ) || isset( $url['fragment'] ) ) {
			throw new \RuntimeException( 'Invalid clone worker configuration.' );
		}
		$local = 'http' === ( $url['scheme'] ?? '' ) && '127.0.0.1' === $url['host'];
		if ( ! $local && 'https' !== ( $url['scheme'] ?? '' ) ) {
			throw new \RuntimeException( 'Clone worker requires HTTPS or explicit loopback HTTP.' );
		}
		$options = array(
			'timeout'             => 'capture' === $route ? 100 : 15,
			'redirection'         => 0,
			'sslverify'           => true,
			'limit_response_size' => 600 * 1024,
			'headers'             => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . TFV_NEXUS_CLONE_WORKER_TOKEN,
			),
			'body'                => wp_json_encode( $body ),
		);
		// The loopback URL is fixed by wp-config, never accepted from an MCP caller.
		$response = $local ? wp_remote_post( $base . '/v1/' . $route, $options ) : wp_safe_remote_post( $base . '/v1/' . $route, $options );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			throw new \RuntimeException( 'Clone worker refused the request or could not be reached. Inspect its private logs; no WordPress content was changed.' );
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true, 32 );
		if ( ! is_array( $data ) || isset( $data['error'] ) ) {
			throw new \RuntimeException( 'Invalid clone worker response.' );
		}
		return $data;
	}

	/**
	 * Create only safe core block previews from semantic worker output.
	 *
	 * @param array $page Extracted page window.
	 * @param array $map  Local attachment mapping.
	 * @return array
	 */
	private static function blocks( array $page, array $map ) {
		$blocks  = array();
		$missing = array();
		foreach ( array_slice( (array) ( $page['items'] ?? array() ), 0, 25 ) as $item ) {
			$kind = $item['kind'] ?? '';
			if ( 'heading' === $kind ) {
				$level    = max( 1, min( 6, (int) ( $item['level'] ?? 2 ) ) );
				$text     = esc_html( substr( (string) ( $item['text'] ?? '' ), 0, 16000 ) );
				$blocks[] = '<!-- wp:heading ' . wp_json_encode( array( 'level' => $level ) ) . ' --><h' . $level . ' class="wp-block-heading">' . $text . '</h' . $level . '><!-- /wp:heading -->';
			} elseif ( 'paragraph' === $kind ) {
				$blocks[] = '<!-- wp:paragraph --><p>' . esc_html( substr( (string) ( $item['text'] ?? '' ), 0, 16000 ) ) . '</p><!-- /wp:paragraph -->';
			} elseif ( 'list' === $kind ) {
				$ordered = true === ( $item['ordered'] ?? false );
				$tag     = $ordered ? 'ol' : 'ul';
				$list    = '<!-- wp:list' . ( $ordered ? ' {"ordered":true}' : '' ) . ' --><' . $tag . ' class="wp-block-list">';
				foreach ( array_slice( (array) ( $item['items'] ?? array() ), 0, 50 ) as $text ) {
					$list .= '<!-- wp:list-item --><li>' . esc_html( substr( (string) $text, 0, 16000 ) ) . '</li><!-- /wp:list-item -->';
				}
				$blocks[] = $list . '</' . $tag . '><!-- /wp:list -->';
			} elseif ( 'image' === $kind ) {
				$path = $item['asset_path'] ?? '';
				$id   = is_string( $path ) ? ( $map[ $path ] ?? 0 ) : 0;
				if ( ! is_int( $id ) || $id < 1 || ! is_string( $path ) || ! preg_match( '#^assets/[a-f0-9]{32}\.(?:png|jpg|webp|gif|avif|ico)$#D', $path ) || ! wp_attachment_is_image( $id ) ) {
					$missing[] = is_string( $path ) ? $path : '';
					continue;
				}
				$src = wp_get_attachment_url( $id );
				if ( ! $src ) {
					$missing[] = $path;
					continue;
				}
				$blocks[] = '<!-- wp:image ' . wp_json_encode( array( 'id' => $id ) ) . ' --><figure class="wp-block-image"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( (string) ( $item['alt'] ?? '' ) ) . '" class="wp-image-' . $id . '"/></figure><!-- /wp:image -->';
			}
		}
		return array(
			'site_id'        => get_current_blog_id(),
			'job_id'         => $page['job_id'] ?? '',
			'page_index'     => $page['page_index'] ?? 0,
			'offset'         => $page['offset'] ?? 0,
			'total_items'    => $page['total_items'] ?? 0,
			'raw_content'    => implode( "\n\n", $blocks ),
			'missing_assets' => array_values( array_unique( $missing ) ),
			'published'      => false,
			'scope'          => 'Safe semantic block preview only. Original CSS, layout, interactive behavior and visual parity require a separate deployment and browser verification workflow.',
		);
	}
}
