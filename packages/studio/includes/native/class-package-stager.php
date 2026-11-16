<?php
/**
 * Private, checksum-bound package ingress without manual ZIP installation.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Actor-bound one-use package upload tickets. */
final class Package_Stager {
	/**
	 * Register ingress routes and the staging ability.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'ability' ), 20 );
	}

	/**
	 * Describe staging input.
	 *
	 * @return array
	 */
	private static function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'sha256'           => array(
					'type'    => 'string',
					'pattern' => '^[a-fA-F0-9]{64}$',
				),
				'expected_version' => array( 'type' => 'string' ),
			),
			'required'             => array( 'sha256', 'expected_version' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Register WordPress-native deployment staging.
	 *
	 * @return void
	 */
	public static function ability() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return; }
		wp_register_ability(
			'tfv-nexus-deploy/stage-package',
			array(
				'label'               => 'Stage private Studio package',
				'description'         => 'Issue a one-use, actor-bound upload URL for exact ZIP bytes pinned by SHA-256. Uploading returns the verified deployment preview. No code is installed.',
				'category'            => 'tfv-nexus-deploy',
				'input_schema'        => self::schema(),
				'output_schema'       => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
				'permission_callback' => array( '\TFV\Studio\Network\Plugin_Installer', 'permitted' ),
				'execute_callback'    => array( __CLASS__, 'issue' ),
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => false,
					),
					'mcp'          => array(
						'public' => true,
						'type'   => 'tool',
					),
				),
			)
		);

		wp_register_ability(
			'tfv-nexus-deploy/stage-from-url',
			array(
				'label'               => 'Stage checksum-pinned client ZIP from HTTPS',
				'description'         => 'Fetch a short-lived HTTPS ZIP from an approved file-handoff host; verify size and SHA-256 and return a guarded deployment preview. No plugin installation.',
				'category'            => 'tfv-nexus-deploy',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'download_url'     => array( 'type' => 'string' ),
						'sha256'           => array( 'type' => 'string', 'pattern' => '^[a-fA-F0-9]{64}
	 *
	 * @return void
	 */
	public static function routes() {
		register_rest_route(
			'tfv-nexus-deploy/v1',
			'/stage-package',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( '\TFV\Studio\Network\Plugin_Installer', 'permitted' ),
				'callback'            => static function ( $request ) {
					return self::issue( (array) $request->get_json_params() );
				},
			)
		);
		register_rest_route(
			'tfv-nexus-deploy/v1',
			'/upload/(?P<id>[a-f0-9]{32})',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'receive' ),
			)
		);
	}

	/**
	 * Issue one actor-bound ticket; bytes cannot change after authorisation.
	 *
	 * @param array $input Expected SHA-256 and version.
	 * @return array|\WP_Error
	 */
	public static function issue( $input ) {
		if ( ! \TFV\Studio\Network\Plugin_Installer::permitted() ) {
			return new \WP_Error( 'tfv_stage_denied', 'Network Owner required.', array( 'status' => 403 ) ); }
		$id        = bin2hex( random_bytes( 16 ) );
		$key       = bin2hex( random_bytes( 32 ) );
		$url       = 'https://' . wp_parse_url( network_home_url(), PHP_URL_HOST ) . '/wp-content/uploads/tfv-native-staged-' . $id . '.zip';
		$validated = \TFV\Studio\Network\Plugin_Installer::validate_input( array_merge( (array) $input, array( 'url' => $url ) ) );
		if ( is_wp_error( $validated ) ) {
			return $validated; }
		if ( ! version_compare( $validated['expected_version'], TFV_STUDIO_VERSION, '>' ) ) {
			return new \WP_Error( 'tfv_stage_version', 'A strictly newer Studio version is required.' ); }
		$plan = array(
			'id'       => $id,
			'actor'    => get_current_user_id(),
			'key_hash' => hash( 'sha256', $key ),
			'input'    => $validated,
		);
		// One pending ticket per actor; an unused earlier ticket is revoked.
		$actor_key = 'tfv_native_stage_actor_' . get_current_user_id();
		$old       = get_site_transient( $actor_key );
		if ( is_string( $old ) ) {
			delete_site_transient( 'tfv_native_upload_' . $old ); }
		set_site_transient( $actor_key, $id, 600 );
		set_site_transient( 'tfv_native_upload_' . $id, $plan, 600 );
		\TFV\Studio\Network\Core::audit(
			'package-upload-ticket',
			'issued',
			array(
				'sha256'  => $validated['sha256'],
				'version' => $validated['expected_version'],
			)
		);
		return array(
			'upload_url'       => add_query_arg( 'key', $key, get_rest_url( get_main_site_id(), 'tfv-nexus-deploy/v1/upload/' . $id ) ),
			'method'           => 'POST',
			'sha256'           => $validated['sha256'],
			'expected_version' => $validated['expected_version'],
			'max_bytes'        => \TFV\Studio\Network\Plugin_Installer::MAX_ZIP_BYTES,
			'expires_in'       => 600,
			'next'             => 'Send the exact ZIP as the raw request body. The response is the verified preview. Install only after tests and any required production approval.',
		);
	}

	/**
	 * Store an exact ticketed package privately and return its preview.
	 *
	 * @param \WP_REST_Request $request Raw ZIP transfer request.
	 * @return array|\WP_Error
	 */
	public static function receive( $request ) {
		$id   = (string) $request['id'];
		$key  = $request->get_param( 'key' );
		$plan = get_site_transient( 'tfv_native_upload_' . $id );
		if ( ! is_array( $plan ) || ! is_string( $key ) || ! hash_equals( $plan['key_hash'], hash( 'sha256', $key ) ) ) {
			return new \WP_Error( 'tfv_stage_ticket', 'Upload ticket unknown, expired or consumed.', array( 'status' => 403 ) ); }
		$bytes = $request->get_body();
		if ( ! is_string( $bytes ) || strlen( $bytes ) > \TFV\Studio\Network\Plugin_Installer::MAX_ZIP_BYTES || ! hash_equals( $plan['input']['sha256'], hash( 'sha256', $bytes ) ) ) {
			return new \WP_Error( 'tfv_stage_hash', 'ZIP size or SHA-256 mismatch.', array( 'status' => 400 ) ); }
		if ( ! Deploy_Lock::acquire() ) {
			return new \WP_Error( 'tfv_stage_locked', 'Network package operation in progress.', array( 'status' => 409 ) ); }
		$prior = get_current_user_id();
		try {
			$fresh = get_site_transient( 'tfv_native_upload_' . $id );
			if ( ! is_array( $fresh ) || $fresh !== $plan ) {
				return new \WP_Error( 'tfv_stage_consumed', 'Upload ticket consumed.', array( 'status' => 409 ) ); }
			wp_set_current_user( $plan['actor'] );
			if ( ! \TFV\Studio\Network\Plugin_Installer::permitted() ) {
				return new \WP_Error( 'tfv_stage_revoked', 'Upload authority revoked.', array( 'status' => 403 ) ); }
			delete_site_transient( 'tfv_native_upload_' . $id );
			$root = self::directory();
			if ( is_wp_error( $root ) ) {
				return $root; }
			$file = $root . '/' . $id . '.zip';
			if ( count( (array) glob( $root . '/*.zip' ) ) >= 8 ) {
				return new \WP_Error( 'tfv_stage_quota', 'At most eight pending private packages are retained per network.' ); }
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
			$handle = fopen( $file, 'xb' );
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
			$written = $handle ? fwrite( $handle, $bytes ) : false;
			if ( $handle ) {
				fflush( $handle );
				// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
				fclose( $handle ); }
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
			if ( strlen( $bytes ) !== $written || ! chmod( $file, 0600 ) ) {
				return new \WP_Error( 'tfv_stage_write', 'Private package storage failed.' ); }
			set_site_transient(
				'tfv_native_staged_' . $id,
				array(
					'actor'  => $plan['actor'],
					'path'   => $file,
					'sha256' => $plan['input']['sha256'],
				),
				600
			);
			$preview = \TFV\Studio\Network\Plugin_Installer::preview( $plan['input'] );
			\TFV\Studio\Network\Core::audit( 'package-upload', is_wp_error( $preview ) ? 'refused' : 'verified', array( 'sha256' => $plan['input']['sha256'] ) );
			if ( is_wp_error( $preview ) ) {
				wp_delete_file( $file );
				delete_site_transient( 'tfv_native_staged_' . $id ); }
			return $preview;
		} finally {
			wp_set_current_user( $prior );
			Deploy_Lock::release(); }
	}

	/**
	 * Stage a private client file without requiring the MCP client to send raw HTTP.
	 * The server fetches only from a narrowly allowed HTTPS handoff origin, pins
	 * the exact package checksum and uses the same private one-use staging path.
	 * Download URLs never appear in the returned preview or audit payload.
	 *
	 * @param array $input Source URL, SHA-256 and target Studio version.
	 * @return array|\\WP_Error
	 */
	public static function stage_from_url( $input ) {
		if ( ! \\TFV\\Studio\\Network\\Plugin_Installer::permitted() ) {
			return new \\WP_Error( 'tfv_stage_denied', 'Network Owner required.', array( 'status' => 403 ) );
		}
		if ( ! is_array( $input ) || ! isset( $input['download_url'], $input['sha256'], $input['expected_version'] )
			|| ! is_string( $input['download_url'] ) || strlen( $input['download_url'] ) > 2048
			|| ! is_string( $input['sha256'] ) || ! preg_match( '/\\A[a-f0-9]{64}\\z/iD', $input['sha256'] )
			|| ! is_string( $input['expected_version'] ) ) {
			return new \\WP_Error( 'tfv_stage_source_input', 'HTTPS source, SHA-256 and version required.', array( 'status' => 400 ) );
		}
		$parts = wp_parse_url( $input['download_url'] );
		$host  = is_array( $parts ) && isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] )
			|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) || isset( $parts['fragment'] )
			|| ! preg_match( '/(?:^|\\.)oaiusercontent\\.com\\z/D', $host ) ) {
			return new \\WP_Error( 'tfv_stage_source_host', 'Only signed HTTPS file handoffs from oaiusercontent.com are accepted.', array( 'status' => 400 ) );
		}
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = wp_tempnam( 'tfv-native-source.zip' );
		if ( ! $tmp ) {
			return new \\WP_Error( 'tfv_stage_source_temp', 'Cannot allocate transfer file.', array( 'status' => 500 ) );
		}
		$response = wp_safe_remote_get(
			$input['download_url'],
			array(
				'timeout'             => 60,
				'redirection'         => 0,
				'stream'              => true,
				'filename'            => $tmp,
				'limit_response_size' => \\TFV\\Studio\\Network\\Plugin_Installer::MAX_ZIP_BYTES + 1,
				'reject_unsafe_urls'  => true,
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response )
			|| ! is_file( $tmp ) || filesize( $tmp ) < 100
			|| filesize( $tmp ) > \\TFV\\Studio\\Network\\Plugin_Installer::MAX_ZIP_BYTES
			|| ! hash_equals( strtolower( $input['sha256'] ), hash_file( 'sha256', $tmp ) ) ) {
			wp_delete_file( $tmp );
			return new \\WP_Error( 'tfv_stage_source_hash', 'HTTPS transfer failed, exceeds size limit, or has a SHA-256 mismatch.', array( 'status' => 400 ) );
		}
		// Issue a normal actor-bound ticket only after download and checksum verification.
		$ticket = self::issue( array( 'sha256' => $input['sha256'], 'expected_version' => $input['expected_version'] ) );
		if ( is_wp_error( $ticket ) ) {
			wp_delete_file( $tmp );
			return $ticket;
		}
		$path = wp_parse_url( $ticket['upload_url'], PHP_URL_PATH );
		$query = wp_parse_url( $ticket['upload_url'], PHP_URL_QUERY );
		$matches = array();
		$parameters = array();
		if ( ! is_string( $path ) || ! preg_match( '#/upload/([a-f0-9]{32})$#D', $path, $matches ) || ! is_string( $query ) ) {
			wp_delete_file( $tmp );
			return new \\WP_Error( 'tfv_stage_source_ticket', 'Package ticket could not be resolved.', array( 'status' => 500 ) );
		}
		parse_str( $query, $parameters );
		if ( empty( $parameters['key'] ) ) {
			wp_delete_file( $tmp );
			return new \\WP_Error( 'tfv_stage_source_ticket', 'Package ticket key missing.', array( 'status' => 500 ) );
		}
		$body = file_get_contents( $tmp );
		wp_delete_file( $tmp );
		if ( ! is_string( $body ) ) {
			return new \\WP_Error( 'tfv_stage_source_read', 'Verified ZIP could not be read.', array( 'status' => 500 ) );
		}
		$request = new \\WP_REST_Request( 'POST' );
		$request->set_url_params( array( 'id' => $matches[1] ) );
		$request->set_query_params( array( 'key' => $parameters['key'] ) );
		$request->set_body( $body );
		return self::receive( $request );
	}

	/**
	 * Resolve an internal package marker without public HTTP or arbitrary paths.
	 *
	 * @param array $input Validated deployment identity.
	 * @return string|null|\WP_Error
	 */
	public static function resolve( array $input ) {
		$path = wp_parse_url( $input['url'], PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '#^/wp-content/uploads/tfv-native-staged-([a-f0-9]{32})\.zip$#D', $path, $match ) ) {
			return null; }
		$row  = get_site_transient( 'tfv_native_staged_' . $match[1] );
		$root = self::directory();
		if ( is_wp_error( $root ) ) {
			return $root; }
		$file = $root . '/' . $match[1] . '.zip';
		if ( ! is_array( $row ) || get_current_user_id() !== (int) $row['actor'] || $file !== $row['path'] || is_link( $file ) || ! is_file( $file ) || ! hash_equals( $row['sha256'], $input['sha256'] ) || ! hash_equals( $input['sha256'], hash_file( 'sha256', $file ) ) ) {
			return new \WP_Error( 'tfv_stage_expired', 'Private staged package expired or changed.' ); }
		return $file;
	}

	/**
	 * Return a private, bounded incoming package directory.
	 *
	 * @return string|\WP_Error
	 */
	private static function directory() {
		$root = trailingslashit( get_temp_dir() ) . 'tfv-native-incoming-' . get_current_network_id();
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
		if ( is_link( $root ) || ! wp_mkdir_p( $root ) || ! chmod( $root, 0700 ) || 0 === strpos( trailingslashit( realpath( $root ) ), trailingslashit( realpath( ABSPATH ) ) ) ) {
			return new \WP_Error( 'tfv_stage_private_dir', 'A private package directory outside the webroot is required.' ); }
		// Old tickets cannot keep accumulating unused code archives indefinitely.
		foreach ( (array) glob( $root . '/*.zip' ) as $file ) {
			if ( ! is_link( $file ) && is_file( $file ) && filemtime( $file ) < time() - 600 ) {
				wp_delete_file( $file ); }
		}
		return realpath( $root );
	}
}
 ),
						'expected_version' => array( 'type' => 'string' ),
					),
					'required'             => array( 'download_url', 'sha256', 'expected_version' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
				'permission_callback' => array( '\\TFV\\Studio\\Network\\Plugin_Installer', 'permitted' ),
				'execute_callback'    => array( __CLASS__, 'stage_from_url' ),
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array( 'readonly' => false, 'destructive' => false ),
					'mcp'          => array( 'public' => true, 'type' => 'tool' ),
				),
			)
		);
	}

	/**
	 * Register private package transfer routes.
	 *
	 * @return void
	 */
	public static function routes() {
		register_rest_route(
			'tfv-nexus-deploy/v1',
			'/stage-package',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( '\TFV\Studio\Network\Plugin_Installer', 'permitted' ),
				'callback'            => static function ( $request ) {
					return self::issue( (array) $request->get_json_params() );
				},
			)
		);
		register_rest_route(
			'tfv-nexus-deploy/v1',
			'/upload/(?P<id>[a-f0-9]{32})',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'receive' ),
			)
		);
	}

	/**
	 * Issue one actor-bound ticket; bytes cannot change after authorisation.
	 *
	 * @param array $input Expected SHA-256 and version.
	 * @return array|\WP_Error
	 */
	public static function issue( $input ) {
		if ( ! \TFV\Studio\Network\Plugin_Installer::permitted() ) {
			return new \WP_Error( 'tfv_stage_denied', 'Network Owner required.', array( 'status' => 403 ) ); }
		$id        = bin2hex( random_bytes( 16 ) );
		$key       = bin2hex( random_bytes( 32 ) );
		$url       = 'https://' . wp_parse_url( network_home_url(), PHP_URL_HOST ) . '/wp-content/uploads/tfv-native-staged-' . $id . '.zip';
		$validated = \TFV\Studio\Network\Plugin_Installer::validate_input( array_merge( (array) $input, array( 'url' => $url ) ) );
		if ( is_wp_error( $validated ) ) {
			return $validated; }
		if ( ! version_compare( $validated['expected_version'], TFV_STUDIO_VERSION, '>' ) ) {
			return new \WP_Error( 'tfv_stage_version', 'A strictly newer Studio version is required.' ); }
		$plan = array(
			'id'       => $id,
			'actor'    => get_current_user_id(),
			'key_hash' => hash( 'sha256', $key ),
			'input'    => $validated,
		);
		// One pending ticket per actor; an unused earlier ticket is revoked.
		$actor_key = 'tfv_native_stage_actor_' . get_current_user_id();
		$old       = get_site_transient( $actor_key );
		if ( is_string( $old ) ) {
			delete_site_transient( 'tfv_native_upload_' . $old ); }
		set_site_transient( $actor_key, $id, 600 );
		set_site_transient( 'tfv_native_upload_' . $id, $plan, 600 );
		\TFV\Studio\Network\Core::audit(
			'package-upload-ticket',
			'issued',
			array(
				'sha256'  => $validated['sha256'],
				'version' => $validated['expected_version'],
			)
		);
		return array(
			'upload_url'       => add_query_arg( 'key', $key, get_rest_url( get_main_site_id(), 'tfv-nexus-deploy/v1/upload/' . $id ) ),
			'method'           => 'POST',
			'sha256'           => $validated['sha256'],
			'expected_version' => $validated['expected_version'],
			'max_bytes'        => \TFV\Studio\Network\Plugin_Installer::MAX_ZIP_BYTES,
			'expires_in'       => 600,
			'next'             => 'Send the exact ZIP as the raw request body. The response is the verified preview. Install only after tests and any required production approval.',
		);
	}

	/**
	 * Store an exact ticketed package privately and return its preview.
	 *
	 * @param \WP_REST_Request $request Raw ZIP transfer request.
	 * @return array|\WP_Error
	 */
	public static function receive( $request ) {
		$id   = (string) $request['id'];
		$key  = $request->get_param( 'key' );
		$plan = get_site_transient( 'tfv_native_upload_' . $id );
		if ( ! is_array( $plan ) || ! is_string( $key ) || ! hash_equals( $plan['key_hash'], hash( 'sha256', $key ) ) ) {
			return new \WP_Error( 'tfv_stage_ticket', 'Upload ticket unknown, expired or consumed.', array( 'status' => 403 ) ); }
		$bytes = $request->get_body();
		if ( ! is_string( $bytes ) || strlen( $bytes ) > \TFV\Studio\Network\Plugin_Installer::MAX_ZIP_BYTES || ! hash_equals( $plan['input']['sha256'], hash( 'sha256', $bytes ) ) ) {
			return new \WP_Error( 'tfv_stage_hash', 'ZIP size or SHA-256 mismatch.', array( 'status' => 400 ) ); }
		if ( ! Deploy_Lock::acquire() ) {
			return new \WP_Error( 'tfv_stage_locked', 'Network package operation in progress.', array( 'status' => 409 ) ); }
		$prior = get_current_user_id();
		try {
			$fresh = get_site_transient( 'tfv_native_upload_' . $id );
			if ( ! is_array( $fresh ) || $fresh !== $plan ) {
				return new \WP_Error( 'tfv_stage_consumed', 'Upload ticket consumed.', array( 'status' => 409 ) ); }
			wp_set_current_user( $plan['actor'] );
			if ( ! \TFV\Studio\Network\Plugin_Installer::permitted() ) {
				return new \WP_Error( 'tfv_stage_revoked', 'Upload authority revoked.', array( 'status' => 403 ) ); }
			delete_site_transient( 'tfv_native_upload_' . $id );
			$root = self::directory();
			if ( is_wp_error( $root ) ) {
				return $root; }
			$file = $root . '/' . $id . '.zip';
			if ( count( (array) glob( $root . '/*.zip' ) ) >= 8 ) {
				return new \WP_Error( 'tfv_stage_quota', 'At most eight pending private packages are retained per network.' ); }
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
			$handle = fopen( $file, 'xb' );
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
			$written = $handle ? fwrite( $handle, $bytes ) : false;
			if ( $handle ) {
				fflush( $handle );
				// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
				fclose( $handle ); }
			// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
			if ( strlen( $bytes ) !== $written || ! chmod( $file, 0600 ) ) {
				return new \WP_Error( 'tfv_stage_write', 'Private package storage failed.' ); }
			set_site_transient(
				'tfv_native_staged_' . $id,
				array(
					'actor'  => $plan['actor'],
					'path'   => $file,
					'sha256' => $plan['input']['sha256'],
				),
				600
			);
			$preview = \TFV\Studio\Network\Plugin_Installer::preview( $plan['input'] );
			\TFV\Studio\Network\Core::audit( 'package-upload', is_wp_error( $preview ) ? 'refused' : 'verified', array( 'sha256' => $plan['input']['sha256'] ) );
			if ( is_wp_error( $preview ) ) {
				wp_delete_file( $file );
				delete_site_transient( 'tfv_native_staged_' . $id ); }
			return $preview;
		} finally {
			wp_set_current_user( $prior );
			Deploy_Lock::release(); }
	}

	/**
	 * Resolve an internal package marker without public HTTP or arbitrary paths.
	 *
	 * @param array $input Validated deployment identity.
	 * @return string|null|\WP_Error
	 */
	public static function resolve( array $input ) {
		$path = wp_parse_url( $input['url'], PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '#^/wp-content/uploads/tfv-native-staged-([a-f0-9]{32})\.zip$#D', $path, $match ) ) {
			return null; }
		$row  = get_site_transient( 'tfv_native_staged_' . $match[1] );
		$root = self::directory();
		if ( is_wp_error( $root ) ) {
			return $root; }
		$file = $root . '/' . $match[1] . '.zip';
		if ( ! is_array( $row ) || get_current_user_id() !== (int) $row['actor'] || $file !== $row['path'] || is_link( $file ) || ! is_file( $file ) || ! hash_equals( $row['sha256'], $input['sha256'] ) || ! hash_equals( $input['sha256'], hash_file( 'sha256', $file ) ) ) {
			return new \WP_Error( 'tfv_stage_expired', 'Private staged package expired or changed.' ); }
		return $file;
	}

	/**
	 * Return a private, bounded incoming package directory.
	 *
	 * @return string|\WP_Error
	 */
	private static function directory() {
		$root = trailingslashit( get_temp_dir() ) . 'tfv-native-incoming-' . get_current_network_id();
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Private local ingress requires exclusive create and exact owner-only file permissions.
		if ( is_link( $root ) || ! wp_mkdir_p( $root ) || ! chmod( $root, 0700 ) || 0 === strpos( trailingslashit( realpath( $root ) ), trailingslashit( realpath( ABSPATH ) ) ) ) {
			return new \WP_Error( 'tfv_stage_private_dir', 'A private package directory outside the webroot is required.' ); }
		// Old tickets cannot keep accumulating unused code archives indefinitely.
		foreach ( (array) glob( $root . '/*.zip' ) as $file ) {
			if ( ! is_link( $file ) && is_file( $file ) && filemtime( $file ) < time() - 600 ) {
				wp_delete_file( $file ); }
		}
		return realpath( $root );
	}
}
