<?php
/**
 * Checksum-pinned, preview-confirmed self-update for TFV Dynamic Studio.
 * The updater is bundled inside Studio, not a second WordPress plugin.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Network-only upgrader: confirms and backs up the current Studio before self-replacing. */
final class Plugin_Installer {
	const TARGET          = 'tfv-dynamic-studio/tfv-dynamic-studio.php';
	const ZIP_ROOT        = 'tfv-dynamic-studio/';
	const MAX_ZIP_BYTES   = 33554432;
	const MAX_ZIP_ENTRIES = 3000;
	const TOKEN_TTL       = 600;
	const BACKUP_SUBDIR   = 'tfv-studio-self-update';

	/**
	 * Start the bundled MCP and REST registrations.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest' ) );
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Require network Super Admin with plugin install and update privileges.
	 *
	 * @return bool
	 */
	public static function permitted() {
		return is_multisite() && is_super_admin( get_current_user_id() )
			&& current_user_can( 'manage_network_plugins' )
			&& current_user_can( 'install_plugins' )
			&& current_user_can( 'update_plugins' )
			&& ( ! \TFV\Studio\Native\Engine::enabled() || \TFV\Studio\Native\Policy::site_allowed( get_main_site_id() ) );
	}

	/**
	 * Return a permission error.
	 *
	 * @return \WP_Error
	 */
	private static function denied() {
		return new \WP_Error( 'tfv_deploy_forbidden', 'Network Super Admin with plugin install/update privileges required.', array( 'status' => 403 ) );
	}

	/**
	 * Build a typed REST error.
	 *
	 * @param string $code code.
	 * @param string $message message.
	 * @param int    $status status.
	 * @return \WP_Error
	 */
	private static function error( $code, $message, $status = 400 ) {
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * Return the WordPress Ability input schema.
	 *
	 * @param string $kind kind.
	 * @return array
	 */
	private static function schema( $kind ) {
		if ( 'preview' === $kind ) {
			return array(
				'type'                 => 'object',
				'properties'           => array(
					'url'              => array( 'type' => 'string' ),
					'sha256'           => array( 'type' => 'string' ),
					'expected_version' => array( 'type' => 'string' ),
				),
				'required'             => array( 'url', 'sha256', 'expected_version' ),
				'additionalProperties' => false,
			);
		}
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'preview_token' => array( 'type' => 'string' ),
				'confirmation'  => array( 'type' => 'string' ),
				'force'         => array( 'type' => 'boolean' ),
			),
			'required'             => array( 'preview_token', 'confirmation', 'force' ),
			'additionalProperties' => false,
		);
	}

	/**
	 * Register the ability category.
	 *
	 * @return void
	 */
	public static function register_category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				'tfv-nexus-deploy',
				array(
					'label'       => 'TFV Nexus Deployment',
					'description' => 'Guarded network plugin deployment.',
				)
			);
		}
	}

	/**
	 * Expose the guarded tools through WordPress Abilities API.
	 *
	 * @return void
	 */
	public static function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( array(
			'preview'        => 'Read and validate a SHA-256-pinned Studio ZIP, issuing an actor-bound confirmation token. No installation.',
			'install-plugin' => 'Install the previewed Studio ZIP with force:true, backup, verification, and guarded rollback.',
		) as $name => $description ) {
			wp_register_ability(
				'tfv-nexus-deploy/' . $name,
				array(
					'label'               => 'TFV ' . ( 'preview' === $name ? 'Preview Plugin Install' : 'Install Plugin' ),
					'description'         => $description,
					'category'            => 'tfv-nexus-deploy',
					'input_schema'        => self::schema( $name ),
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'permission_callback' => array( __CLASS__, 'permitted' ),
					'execute_callback'    => static function ( $input = array() ) use ( $name ) {
						return 'preview' === $name ? self::preview( $input ) : self::install( $input );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => false,
							'destructive' => 'preview' !== $name,
							'idempotent'  => false,
						),
						'mcp'          => array(
							'public' => true,
							'type'   => 'tool',
						),
					),
				)
			);
		}
	}

	/**
	 * Expose the same guarded workflow as REST endpoints.
	 *
	 * @return void
	 */
	public static function register_rest() {
		register_rest_route(
			'tfv-nexus-deploy/v1',
			'/health',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function () {
					if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
						require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
					$response = new \WP_REST_Response(
						array(
							'version'        => TFV_STUDIO_VERSION,
							'network_active' => is_multisite() && is_plugin_active_for_network( self::TARGET ),
						),
						200
					);
					$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
					return $response;
				},
			)
		);
		foreach ( array( 'preview', 'install-plugin' ) as $name ) {
			register_rest_route(
				'tfv-nexus-deploy/v1',
				'/' . $name,
				array(
					'methods'             => 'POST',
					'permission_callback' => array( __CLASS__, 'permitted' ),
					'callback'            => static function ( $request ) use ( $name ) {
						$body = $request->get_json_params();
						return 'preview' === $name ? self::preview( $body ) : self::install( $body );
					},
				)
			);
		}
	}

		/**
		 * Validate the exact package parameters and trusted HTTPS host.
		 *
		 * @param array $input input.
		 * @return array|\WP_Error
		 */
	public static function validate_input( $input ) {
		if ( ! is_array( $input ) || ! isset( $input['url'], $input['sha256'], $input['expected_version'] ) ) {
			return self::error( 'tfv_deploy_input', 'url, sha256 and expected_version required.' );
		}
		$url     = $input['url'];
		$sha     = $input['sha256'];
		$version = $input['expected_version'];
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || ! is_string( $sha ) || ! preg_match( '/\A[a-f0-9]{64}\z/iD', $sha ) || ! is_string( $version ) || ! preg_match( '/\A[0-9]+\.[0-9]+\.[0-9]+(?:[-.][0-9A-Za-z.-]+)?\z/D', $version ) ) {
			return self::error( 'tfv_deploy_input', 'Invalid URL, SHA-256 or version.' );
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return self::error( 'tfv_deploy_url', 'Only credential-free HTTPS URLs without custom ports are supported.' );
		}
		$local_host = wp_parse_url( network_home_url(), PHP_URL_HOST );
		$host       = strtolower( $parts['host'] );
		$path       = isset( $parts['path'] ) ? (string) $parts['path'] : '';
		$allowed    = ( 0 === strcasecmp( $host, (string) $local_host ) && 0 === strpos( $path, '/wp-content/uploads/' ) )
			|| ( 'github.com' === $host && 0 === strpos( $path, '/furesat/tfv-nexus/releases/download/' ) )
			|| ( 'raw.githubusercontent.com' === $host && 0 === strpos( $path, '/furesat/tfv-nexus/' ) );
		if ( ! $allowed ) {
			return self::error( 'tfv_deploy_host', 'ZIP host is not allowed.' );
		}
		return array(
			'url'              => $url,
			'sha256'           => strtolower( $sha ),
			'expected_version' => $version,
		);
	}

	/**
	 * Read installed Studio version, requiring network activation.
	 *
	 * @return string|\WP_Error
	 */
	private static function current_state() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = get_plugins();
		if ( ! isset( $plugins[ self::TARGET ] ) ) {
			return self::error( 'tfv_deploy_missing', 'Existing Studio plugin not found; refusing arbitrary new installation.', 409 );
		}
		if ( ! is_plugin_active_for_network( self::TARGET ) ) {
			return self::error( 'tfv_deploy_not_network_active', 'Studio is not network-active. Stop and review its activation status.', 409 );
		}
		return (string) $plugins[ self::TARGET ]['Version'];
	}

	/**
	 * Fingerprint every runtime file, rejecting linked and special files.
	 *
	 * @return array|\WP_Error
	 */
	private static function tree_manifest() {
		$folder = WP_PLUGIN_DIR . '/tfv-dynamic-studio';
		if ( is_link( $folder ) || ! is_dir( $folder ) ) {
			return self::error( 'tfv_deploy_tree', 'Plugin root must be an ordinary directory.' ); }
		$out = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file->isLink() || ! $file->isFile() ) {
				return self::error( 'tfv_deploy_tree', 'Linked or special plugin files refused.' ); }
			$out[ str_replace( DIRECTORY_SEPARATOR, '/', substr( $file->getPathname(), strlen( $folder ) + 1 ) ) ] = hash_file( 'sha256', $file->getPathname() );
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Validate archive paths, hashes and plugin version before extraction.
	 *
	 * @param array $input Expected package identity.
	 * @return array|\WP_Error
	 */
	private static function validated_zip( $input ) {
		if ( ! class_exists( '\ZipArchive' ) ) {
			return self::error( 'tfv_deploy_zip_extension', 'PHP \ZipArchive extension required.', 500 );
		}
		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$tmp = wp_tempnam( 'tfv-studio-package.zip' );
		if ( ! $tmp ) {
			return self::error( 'tfv_deploy_temp', 'Cannot allocate temporary file.', 500 );
		}
		$staged = \TFV\Studio\Native\Package_Stager::resolve( $input );
		if ( is_wp_error( $staged ) ) {
			wp_delete_file( $tmp );
			return $staged; }
		if ( is_string( $staged ) ) {
			if ( ! copy( $staged, $tmp ) ) {
				wp_delete_file( $tmp );
				return self::error( 'tfv_deploy_stage_copy', 'Private package copy failed.', 500 ); }
			$response = array(
				'response' => array( 'code' => 200 ),
				'body'     => '',
				'headers'  => array(),
				'cookies'  => array(),
			);
		} else {
			$response = wp_safe_remote_get(
				$input['url'],
				array(
					'timeout'             => 60,
					'redirection'         => 3,
					'stream'              => true,
					'filename'            => $tmp,
					'limit_response_size' => self::MAX_ZIP_BYTES + 1,
					'reject_unsafe_urls'  => true,
				)
			);
		}
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			wp_delete_file( $tmp );
			return self::error( 'tfv_deploy_download', 'The HTTPS ZIP could not be downloaded.', 502 );
		}
		$size = filesize( $tmp );
		if ( false === $size || $size < 100 || $size > self::MAX_ZIP_BYTES ) {
			wp_delete_file( $tmp );
			return self::error( 'tfv_deploy_size', 'ZIP size is outside allowed limits.', 400 );
		}
		$sha = hash_file( 'sha256', $tmp );
		if ( ! hash_equals( $input['sha256'], $sha ) ) {
			wp_delete_file( $tmp );
			return self::error( 'tfv_deploy_checksum', 'ZIP SHA-256 mismatch; no files changed.', 409 );
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $tmp ) ) {
			wp_delete_file( $tmp );
			return self::error( 'tfv_deploy_invalid_zip', 'Not a valid ZIP file.' );
		}
		$entry_count        = $zip->count();
		$valid              = $entry_count >= 3 && $entry_count <= self::MAX_ZIP_ENTRIES;
		$total_uncompressed = 0;
		$seen_entries       = array();
		$package_manifest   = array();
		for ( $i = 0; $valid && $i < $entry_count; $i++ ) {
			$stat = $zip->statIndex( $i );
			if ( ! is_array( $stat ) || ! isset( $stat['name'], $stat['size'] ) ) {
				$valid = false;
				break;
			}
			$path      = $stat['name'];
			$canonical = strtolower( $path );
			if ( isset( $seen_entries[ $canonical ] ) ) {
				$valid = false;
				break;
			}
			$seen_entries[ $canonical ] = true;
			$total_uncompressed        += $stat['size'];
			$valid                      = $total_uncompressed <= 134217728 && strlen( $path ) <= 255 && strpos( $path, "\0" ) === false
				&& strpos( $path, '\\' ) === false && strpos( $path, self::ZIP_ROOT ) === 0
				&& ! preg_match( '~(?:^|/)\.\.(?:/|$)~', $path )
				&& ! preg_match( '~(?:^|/)\.(?:/|$)~', $path );
			// Reject Unix symlinks. WordPress core checks the remaining unzip/copy policy.
			if ( $zip->getExternalAttributesIndex( $i, $ops, $attributes ) && 3 === $ops ) {
				$valid = $valid && in_array( ( ( $attributes >> 16 ) & 0xF000 ), array( 0, 0x8000, 0x4000 ), true );
			}
		}
		if ( $valid ) {
			for ( $i = 0; $i < $entry_count; ++$i ) {
				$stat = $zip->statIndex( $i );
				if ( isset( $stat['encryption_method'] ) && 0 !== $stat['encryption_method'] ) {
					$valid = false;
					break; }
				if ( '/' === substr( $stat['name'], -1 ) ) {
					continue; }
				$bytes = $zip->getFromIndex( $i );
				if ( ! is_string( $bytes ) ) {
					$valid = false;
					break; }
				$package_manifest[ substr( $stat['name'], strlen( self::ZIP_ROOT ) ) ] = hash( 'sha256', $bytes );
			}
		}
		ksort( $package_manifest );
		$main = $valid ? $zip->getFromName( self::TARGET ) : false;
		$boot = $valid ? $zip->getFromName( self::ZIP_ROOT . 'includes/class-plugin.php' ) : false;
		$self = $valid ? $zip->getFromName( self::ZIP_ROOT . 'includes/network/class-plugin-installer.php' ) : false;
		if ( ! is_string( $main ) || ! is_string( $boot ) || ! is_string( $self )
			|| false === strpos( $boot, 'Network\\Plugin_Installer::init()' )
			|| ! preg_match( '/^\s*\*\s*Version:\s*([^\s]+)/mi', $main, $matches )
			|| $matches[1] !== $input['expected_version']
			|| ! preg_match( '/define\s*\(\s*[\'\"]TFV_STUDIO_VERSION[\'\"]\s*,\s*[\'\"]' . preg_quote( $input['expected_version'], '/' ) . '[\'\"]\s*\)/', $main ) ) {
			$valid = false;
		}
		$zip->close();
		if ( ! $valid ) {
			wp_delete_file( $tmp );
			return self::error( 'tfv_deploy_package', 'ZIP layout, contents or declared plugin version invalid.' );
		}
		return array(
			'path'     => $tmp,
			'size'     => $size,
			'sha256'   => $sha,
			'manifest' => $package_manifest,
		);
	}

	/**
	 * Validate a pinned package and issue a short-lived actor-bound token.
	 *
	 * @param array $input input.
	 * @return array|\WP_Error
	 */
	public static function preview( $input ) {
		if ( ! self::permitted() ) {
			return self::denied();
		}
		$input = self::validate_input( $input );
		if ( is_wp_error( $input ) ) {
			return $input;
		}
		$current = self::current_state();
		if ( is_wp_error( $current ) ) {
			return $current;
		}
		if ( version_compare( $input['expected_version'], $current, '<=' ) ) {
			return self::error( 'tfv_deploy_version', 'Expected version must be strictly newer than the installed version.', 409 );
		}
		$package = self::validated_zip( $input );
		if ( is_wp_error( $package ) ) {
			return $package;
		}
		wp_delete_file( $package['path'] );
		$token                    = bin2hex( random_bytes( 24 ) );
		$key                      = 'tfv_nexus_deploy_' . hash( 'sha256', $token );
		$input['actor']           = get_current_user_id();
		$input['current_version'] = $current;
		$tree                     = self::tree_manifest();
		if ( is_wp_error( $tree ) ) {
			return $tree; }
		$input['current_tree_sha256'] = hash( 'sha256', wp_json_encode( $tree ) );
		set_site_transient( $key, $input, self::TOKEN_TTL );
		return array(
			'ready'              => true,
			'plugin'             => self::TARGET,
			'current_version'    => $current,
			'expected_version'   => $input['expected_version'],
			'zip_sha256'         => $package['sha256'],
			'zip_bytes'          => $package['size'],
			'network_active'     => true,
			'preview_token'      => $token,
			'confirmation'       => 'INSTALL TFV STUDIO ' . $input['expected_version'],
			'expires_in_seconds' => self::TOKEN_TTL,
			'note'               => 'No installation was performed; complete tests and confirm explicitly.',
		);
	}

		/**
		 * Archive the currently installed Studio files before overwrite.
		 *
		 * @return array|\WP_Error
		 */
	private static function backup_current() {
		$folder = WP_PLUGIN_DIR . '/tfv-dynamic-studio';
		$root   = trailingslashit( get_temp_dir() ) . self::BACKUP_SUBDIR;
		if ( is_link( $folder ) || ! is_dir( $folder ) || ! wp_mkdir_p( $root ) ) {
			return self::error( 'tfv_deploy_backup_dir', 'Cannot create a private backup directory.', 500 );
		}
		$real_root = realpath( $root );
		$web_root  = realpath( ABSPATH );
		if ( ! $real_root || ! $web_root || 0 === strpos( trailingslashit( $real_root ), trailingslashit( $web_root ) ) ) {
			return self::error( 'tfv_deploy_backup_public', 'Backup directory must be outside the webroot and writable.', 500 );
		}
		if ( ! \WP_Filesystem() ) {
			return self::error( 'tfv_deploy_backup_filesystem', 'Filesystem is not writable for safe plugin backup.', 500 );
		}
		global $wp_filesystem;
		if ( ! $wp_filesystem->chmod( $root, 0700 ) ) {
			return self::error( 'tfv_deploy_backup_chmod', 'Cannot enforce private backup permissions.', 500 );
		}
		if ( ! $wp_filesystem->put_contents( $root . '/index.php', '<?php // no direct access', FS_CHMOD_FILE ) || ! $wp_filesystem->put_contents( $root . '/.htaccess', 'Deny from all' . "\n", FS_CHMOD_FILE ) ) {
			return self::error( 'tfv_deploy_backup_protection', 'Backup directory cannot be protected.', 500 );
		}
		$backup_id = bin2hex( random_bytes( 8 ) );
		$filename  = $root . '/studio-' . $backup_id . '.zip';
		$zip       = new \ZipArchive();
		if ( true !== $zip->open( $filename, \ZipArchive::CREATE | \ZipArchive::EXCL ) ) {
			return self::error( 'tfv_deploy_backup_zip', 'Cannot start rollback ZIP.', 500 );
		}
		$manifest = array();
		$files    = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ) );
		$count    = 0;
		$ok       = true;
		foreach ( $files as $file ) {
			if ( $file->isLink() || ! $file->isFile() || ++$count > self::MAX_ZIP_ENTRIES ) {
				$ok = false;
				break;
			}
			$relative = substr( $file->getPathname(), strlen( $folder ) + 1 );
			$manifest[ str_replace( DIRECTORY_SEPARATOR, '/', $relative ) ] = hash_file( 'sha256', $file->getPathname() );
			if ( ! $zip->addFile( $file->getPathname(), self::ZIP_ROOT . str_replace( DIRECTORY_SEPARATOR, '/', $relative ) ) ) {
				$ok = false;
				break;
			}
		}
		$ok     = $zip->close() && $ok;
		$verify = new \ZipArchive();
		if ( true !== $verify->open( $filename ) ) {
			$ok = false; } else {
			foreach ( $manifest as $relative => $hash ) {
				$bytes = $verify->getFromName( self::ZIP_ROOT . $relative );
				if ( ! is_string( $bytes ) || ! hash_equals( $hash, hash( 'sha256', $bytes ) ) ) {
					$ok = false;
					break; }
			}
			$verify->close();
			}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Private local recovery archive requires exact owner-only mode.
			$ok = chmod( $filename, 0600 ) && $ok;
			if ( ! $ok ) {
				wp_delete_file( $filename );
				return self::error( 'tfv_deploy_backup_failed', 'Complete rollback ZIP could not be created.', 500 );
			}
			return array(
				'id'               => $backup_id,
				'path'             => $filename,
				'sha256'           => hash_file( 'sha256', $filename ),
				'files'            => $count,
				'manifest'         => $manifest,
				'network_active'   => is_plugin_active_for_network( self::TARGET ),
				'activation_stamp' => get_site_option( 'active_sitewide_plugins', array() )[ self::TARGET ] ?? time(),
			);
	}

	/**
	 * Attempt to restore the previous code after a failed install.
	 *
	 * @param array $backup backup.
	 * @return bool
	 */
	private static function restore_backup( $backup ) {
		if ( ! is_array( $backup ) || ! is_file( $backup['path'] ) || ! hash_equals( $backup['sha256'], hash_file( 'sha256', $backup['path'] ) ) ) {
			return false;
		}
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() ) {
			return false;
		}
		global $wp_filesystem;
		$path = WP_PLUGIN_DIR . '/tfv-dynamic-studio';
		if ( $wp_filesystem->exists( $path ) && ! $wp_filesystem->delete( $path, true ) ) {
			return false;
		}
		$result = unzip_file( $backup['path'], WP_PLUGIN_DIR );
		wp_clean_plugins_cache( true );
		if ( is_wp_error( $result ) || empty( $backup['manifest'] ) ) {
			return false; }
		foreach ( $backup['manifest'] as $relative => $hash ) {
			$file = $path . '/' . $relative;
			if ( is_link( $file ) || ! is_file( $file ) || ! hash_equals( $hash, hash_file( 'sha256', $file ) ) ) {
				return false; }
		}
		$actual = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS ) );
		$count  = 0;
		foreach ( $actual as $file ) {
			if ( ! $file->isFile() || $file->isLink() ) {
				return false;
			} ++$count; }
		if ( $backup['network_active'] && ! is_plugin_active_for_network( self::TARGET ) ) {
			$active                 = get_site_option( 'active_sitewide_plugins', array() );
			$active[ self::TARGET ] = $backup['activation_stamp'];
			update_site_option( 'active_sitewide_plugins', $active ); }
		return count( $backup['manifest'] ) === $count && is_plugin_active_for_network( self::TARGET ) === $backup['network_active'];
	}

	/**
	 * Permit a separately opted-in, SHA-pinned GitHub release runner to install.
	 * Normal production installs still require independent browser approval.
	 * This does NOT authenticate the caller: permitted() still requires an
	 * authenticated Network Super Admin with install/update capabilities.
	 *
	 * @param array $plan  Actor-bound preview with verified package identity.
	 * @param array $input Installer confirmation containing the one-use token.
	 * @return bool
	 */
	private static function trusted_ci_release( array $plan, array $input ) {
		if ( ! defined( 'TFV_NEXUS_CI_AUTO_DEPLOY' ) || true !== TFV_NEXUS_CI_AUTO_DEPLOY
			|| ! defined( 'TFV_NEXUS_CI_SIGNING_KEY' ) || ! is_string( TFV_NEXUS_CI_SIGNING_KEY )
			|| strlen( TFV_NEXUS_CI_SIGNING_KEY ) < 32 ) {
			return false;
		}
		$path   = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( '/wp-json/tfv-nexus-deploy/v1/install-plugin' !== $path || 'POST' !== $method ) {
			return false;
		}
		$time = isset( $_SERVER['HTTP_X_TFV_DEPLOY_TIMESTAMP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_TFV_DEPLOY_TIMESTAMP'] ) ) : '';
		$sig  = isset( $_SERVER['HTTP_X_TFV_DEPLOY_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_TFV_DEPLOY_SIGNATURE'] ) ) : '';
		if ( ! preg_match( '/\A[0-9]{10}\z/D', $time ) || abs( time() - (int) $time ) > 300
			|| ! preg_match( '/\A[a-f0-9]{64}\z/iD', $sig )
			|| ! isset( $plan['sha256'], $plan['expected_version'], $input['preview_token'] ) ) {
			return false;
		}
		$message = implode(
			"\n",
			array(
				'tfv-nexus-ci-release-v1',
				$time,
				$plan['expected_version'],
				$plan['sha256'],
				$input['preview_token'],
			)
		);
		return hash_equals( hash_hmac( 'sha256', $message, TFV_NEXUS_CI_SIGNING_KEY ), strtolower( $sig ) );
	}

	/**
	 * Consume the confirmation token and apply the verified package.
	 *
	 * @param array $input input.
	 * @return array|\WP_Error
	 */
	public static function install( $input ) {
		if ( ! self::permitted() ) {
			return self::denied(); }
		if ( ! \TFV\Studio\Native\Deploy_Lock::acquire() ) {
			return self::error( 'tfv_deploy_locked', 'Another deployment owns the network lock. A crashed deployment requires owner recovery.', 409 ); }
		try {
			Core::audit( 'plugin-deploy', 'started', array( 'plugin' => self::TARGET ) );
			$result = self::install_locked( $input );
			Core::audit( 'plugin-deploy', is_wp_error( $result ) ? 'failed-or-rolled-back' : 'verified', array( 'plugin' => self::TARGET ) );
			return $result; } finally {
			\TFV\Studio\Native\Deploy_Lock::release(); }
	}

	/**
	 * Apply an actor-bound preview while holding the network lock.
	 *
	 * @param array $input Approved installation inputs.
	 * @return array|\WP_Error
	 */
	private static function install_locked( $input ) {
		if ( ! self::permitted() ) {
			return self::denied();
		}
		if ( ! is_array( $input ) || ! isset( $input['preview_token'], $input['confirmation'], $input['force'] ) || ! is_string( $input['preview_token'] ) || ! preg_match( '/\A[a-f0-9]{48}\z/D', $input['preview_token'] ) || true !== $input['force'] ) {
			return self::error( 'tfv_deploy_confirmation', 'Valid preview_token, confirmation, and force:true required.' );
		}
		$key  = 'tfv_nexus_deploy_' . hash( 'sha256', $input['preview_token'] );
		$plan = get_site_transient( $key );
		if ( ! is_array( $plan ) || get_current_user_id() !== (int) $plan['actor'] || ! is_string( $input['confirmation'] ) || ! hash_equals( 'INSTALL TFV STUDIO ' . $plan['expected_version'], $input['confirmation'] ) ) {
			return self::error( 'tfv_deploy_preview_expired', 'Preview is missing, expired, or belongs to another actor.', 409 );
		}
		if ( 'production' === wp_get_environment_type() && ! self::trusted_ci_release( $plan, $input ) ) {
			$guard = \TFV\Studio\Native\Policy::authorize( get_main_site_id(), 'tfv_nexus_deploy_install', $input, null );
			if ( is_wp_error( $guard ) ) {
				return $guard; }
		}
		$current = self::current_state();
		if ( is_wp_error( $current ) || $current !== $plan['current_version'] ) {
			return self::error( 'tfv_deploy_conflict', 'Installed plugin changed since preview; start again.', 409 );
		}
		$tree = self::tree_manifest();
		if ( is_wp_error( $tree ) || empty( $plan['current_tree_sha256'] ) || ! hash_equals( $plan['current_tree_sha256'], hash( 'sha256', wp_json_encode( $tree ) ) ) ) {
			return self::error( 'tfv_deploy_stale_tree', 'Installed files changed since preview; start again.', 409 ); }
		// Consume token before doing any downloads or writes, preventing replay.
		delete_site_transient( $key );
		$package = self::validated_zip( $plan );
		if ( is_wp_error( $package ) ) {
			return $package;
		}
		$backup = self::backup_current();
		if ( is_wp_error( $backup ) ) {
			wp_delete_file( $package['path'] );
			return $backup;
		}
		if ( ! class_exists( '\Plugin_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}
		if ( ! class_exists( '\Automatic_Upgrader_Skin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader-skins.php';
		}
		$recovery = $backup['path'] . '.json';
		// phpcs:ignore WordPress.WP.AlternativeFunctions -- Durable private recovery manifest uses a local lock and exact owner-only permissions.
		if ( false === file_put_contents( $recovery, wp_json_encode( $backup ), LOCK_EX ) || ! chmod( $recovery, 0600 ) ) {
			wp_delete_file( $package['path'] );
			return self::error( 'tfv_deploy_recovery_manifest', 'Cannot persist private recovery manifest.', 500 ); }
		$upgrader = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
		try {
			$result = $upgrader->install( $package['path'], array( 'overwrite_package' => true ) );
		} catch ( \Throwable $error ) {
			$result = self::error( 'tfv_deploy_exception', 'Upgrader interrupted.', 500 ); }
		wp_delete_file( $package['path'] );
		wp_clean_plugins_cache( true );
		$state              = self::current_state();
		$installed_manifest = self::tree_manifest();
		$healthy            = false;
		if ( true === $result && ! is_wp_error( $state ) && $state === $plan['expected_version'] ) {
			$health = wp_safe_remote_get(
				add_query_arg( 'tfv_probe', bin2hex( random_bytes( 12 ) ), get_rest_url( get_main_site_id(), 'tfv-nexus-deploy/v1/health' ) ),
				array(
					'timeout'     => 20,
					'redirection' => 0,
					'headers'     => array( 'Cache-Control' => 'no-cache' ),
				)
			);
			if ( ! is_wp_error( $health ) && 200 === wp_remote_retrieve_response_code( $health ) ) {
				$body    = json_decode( wp_remote_retrieve_body( $health ), true );
				$healthy = is_array( $body ) && isset( $body['version'], $body['network_active'] ) && $plan['expected_version'] === $body['version'] && true === $body['network_active'];
			}
		}
		if ( is_wp_error( $result ) || true !== $result || is_wp_error( $state ) || $state !== $plan['expected_version'] || ! $healthy || is_wp_error( $installed_manifest ) || $package['manifest'] !== $installed_manifest ) {
			$restored = self::restore_backup( $backup );
			return self::error( 'tfv_deploy_install_failed', 'Install or post-install verification failed. Rollback ' . ( $restored ? 'completed' : 'NEEDS MANUAL RECOVERY' ) . '. Backup ID ' . $backup['id'] . '.', 500 );
		}
		return array(
			'installed'      => true,
			'plugin'         => self::TARGET,
			'version'        => $state,
			'zip_sha256'     => $package['sha256'],
			'network_active' => is_plugin_active_for_network( self::TARGET ),
			'backup_id'      => $backup['id'],
			'backup_sha256'  => $backup['sha256'],
			'backup_files'   => $backup['files'],
			'note'           => 'Verify site health and other sites independently after installation. Backup retained for recovery.',
		);
	}
}
