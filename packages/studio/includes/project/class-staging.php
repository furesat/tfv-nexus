<?php
/**
 * Opt-in project ingress. Separate from plugin self-update.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Project;

defined( 'ABSPATH' ) || exit;

/** Private actor/site-bound staging and non-mutating plan inspection. */
final class Staging {
	const TTL = 1800;
	const MAX_PENDING = 8;

	public static function init() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'abilities' ), 20 );
	}

	public static function category() {
		wp_register_ability_category( 'tfv-project', array( 'label' => 'Project Deployment', 'description' => 'Checksum-bound project data packages, not plugin installations.' ) );
	}

	public static function permitted() {
		return is_multisite() && is_user_logged_in() && is_super_admin( get_current_user_id() )
			&& current_user_can( 'manage_network_options' ) && current_user_can( 'edit_pages' )
			&& \TFV\Studio\Modules::active( 'project-deployment' );
	}

	public static function abilities() {
		$id = array( 'type' => 'string', 'pattern' => '^[a-f0-9]{32}$' );
		$source = array(
			'download_url' => array( 'type' => 'string', 'maxLength' => 2048 ),
			'sha256' => array( 'type' => 'string', 'pattern' => '^[a-fA-F0-9]{64}$' ),
		);
		foreach ( array(
			'stage-project' => array( 'stage', $source, 'Fetch a checksum-pinned ZIP from an owner-approved HTTPS file handoff. No site content changes.', false ),
			'validate-project' => array( 'validate', array( 'stage_id' => $id ), 'Revalidate the actor/site-bound staged archive and return structural validation only.', true ),
			'preview-project' => array( 'preview', array( 'stage_id' => $id ), 'Return a dry-run inventory and unresolved deployment gates. This is not a rendered frontend preview.', true ),
		) as $name => $spec ) {
			wp_register_ability( 'tfv-project/' . $name, array(
				'label' => ucwords( str_replace( '-', ' ', $name ) ),
				'description' => $spec[2],
				'category' => 'tfv-project',
				'input_schema' => array( 'type' => 'object', 'properties' => $spec[1], 'required' => array_keys( $spec[1] ), 'additionalProperties' => false ),
				'output_schema' => array( 'type' => 'object', 'additionalProperties' => true ),
				'permission_callback' => array( __CLASS__, 'permitted' ),
				'execute_callback' => array( __CLASS__, $spec[0] ),
				'meta' => array( 'show_in_rest' => true, 'annotations' => array( 'readonly' => $spec[3], 'destructive' => false ), 'mcp' => array( 'public' => true, 'type' => 'tool' ) ),
			) );
		}
	}

	/** The owner may configure exact additional file-handoff hosts in wp-config.php. */
	public static function source_allowed( $url ) {
		if ( ! is_string( $url ) || strlen( $url ) > 2048 ) {
			return false;
		}
		$p = wp_parse_url( $url );
		if ( ! is_array( $p ) || 'https' !== strtolower( $p['scheme'] ?? '' ) || empty( $p['host'] )
			|| isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['port'] ) || isset( $p['fragment'] ) ) {
			return false;
		}
		$host = strtolower( $p['host'] );
		if ( preg_match( '/(?:^|\.)oaiusercontent\.com\z/D', $host ) ) {
			return true;
		}
		$extra = defined( 'TFV_PROJECT_HANDOFF_HOSTS' ) ? TFV_PROJECT_HANDOFF_HOSTS : array();
		return is_array( $extra ) && in_array( $host, $extra, true ) && ! filter_var( $host, FILTER_VALIDATE_IP );
	}

	private static function root() {
		$base = realpath( get_temp_dir() );
		if ( ! $base ) {
			return self::error( 'private_root' );
		}
		$root = $base . '/tfv-project-incoming-' . get_current_network_id();
		if ( is_link( $root ) || ! wp_mkdir_p( $root ) || ! chmod( $root, 0700 ) ) {
			return self::error( 'private_root' );
		}
		$real = realpath( $root );
		foreach ( array( ABSPATH, WP_CONTENT_DIR, $_SERVER['DOCUMENT_ROOT'] ?? '' ) as $web ) {
			$web = $web ? realpath( $web ) : false;
			if ( ! $real || ( $web && 0 === strpos( trailingslashit( $real ), trailingslashit( $web ) ) ) ) {
				return self::error( 'private_root' );
			}
		}
		return $real;
	}

	public static function stage( $input ) {
		if ( ! self::permitted() ) {
			return self::error( 'permission' );
		}
		$url = $input['download_url'] ?? '';
		$sha = $input['sha256'] ?? '';
		if ( ! self::source_allowed( $url ) || ! is_string( $sha ) || ! preg_match( '/\A[a-f0-9]{64}\z/iD', $sha ) ) {
			return self::error( 'source' );
		}
		$sha = strtolower( $sha );
		$root = self::root();
		if ( is_wp_error( $root ) ) {
			return $root;
		}
		if ( ! \TFV\Studio\Native\Deploy_Lock::acquire() ) {
			return self::error( 'locked' );
		}
		$file = null;
		$retained = false;
		try {
			foreach ( (array) glob( $root . '/*.zip' ) as $old ) {
				if ( ! is_link( $old ) && is_file( $old ) && filemtime( $old ) < time() - self::TTL ) {
					wp_delete_file( $old );
				}
			}
			if ( count( (array) glob( $root . '/*.zip' ) ) >= self::MAX_PENDING ) {
				return self::error( 'quota' );
			}
			$id = bin2hex( random_bytes( 16 ) );
			$file = $root . '/' . $id . '.zip';
			$handle = fopen( $file, 'xb' );
			if ( ! $handle ) {
				$file = null;
				return self::error( 'temporary_file' );
			}
			fclose( $handle );
			if ( ! chmod( $file, 0600 ) ) {
				return self::error( 'temporary_file' );
			}
			$response = wp_safe_remote_get( $url, array(
				'timeout' => 60,
				'redirection' => 0,
				'stream' => true,
				'filename' => $file,
				'limit_response_size' => Package::MAX_ZIP + 1,
				'reject_unsafe_urls' => true,
			) );
			clearstatcache( true, $file );
			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return self::error( 'download' );
			}
			$checked = Package::inspect( $file, $sha );
			if ( is_wp_error( $checked ) ) {
				return $checked;
			}
			$row = array( 'actor' => get_current_user_id(), 'site' => get_current_blog_id(), 'sha256' => $sha, 'expires' => time() + self::TTL );
			if ( ! set_transient( 'tfv_project_stage_' . $id, $row, self::TTL ) ) {
				return self::error( 'stage_metadata' );
			}
			$retained = true;
			\TFV\Studio\Network\Core::audit( 'project-stage', 'verified', array( 'site_id' => $row['site'], 'sha256' => $sha, 'stage_id' => $id ) );
			return array( 'stage_id' => $id, 'site_id' => $row['site'], 'sha256' => $sha, 'expires_in' => self::TTL, 'content_count' => $checked['content_count'], 'asset_count' => $checked['asset_count'], 'deployed' => false );
		} finally {
			if ( ! $retained && $file ) {
				wp_delete_file( $file );
			}
			\TFV\Studio\Native\Deploy_Lock::release();
		}
	}

	public static function validate( $input ) {
		if ( ! self::permitted() ) {
			return self::error( 'permission' );
		}
		$id = $input['stage_id'] ?? '';
		if ( ! is_string( $id ) || ! preg_match( '/\A[a-f0-9]{32}\z/D', $id ) ) {
			return self::error( 'stage_id' );
		}
		$row = get_transient( 'tfv_project_stage_' . $id );
		if ( ! is_array( $row ) || (int) $row['actor'] !== get_current_user_id() || (int) $row['site'] !== get_current_blog_id() || (int) $row['expires'] <= time() ) {
			return self::error( 'stage_expired_or_denied' );
		}
		$root = self::root();
		if ( is_wp_error( $root ) ) {
			return $root;
		}
		$checked = Package::inspect( $root . '/' . $id . '.zip', $row['sha256'] );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		// Avoid echoing raw customer content or a large file inventory to the agent.
		return array( 'stage_id' => $id, 'site_id' => get_current_blog_id(), 'sha256' => $row['sha256'], 'project_id' => $checked['manifest']['project_id'], 'version' => $checked['manifest']['version'], 'content_count' => $checked['content_count'], 'asset_count' => $checked['asset_count'], 'structure_valid' => true, 'note' => $checked['note'] );
	}

	public static function preview( $input ) {
		$checked = self::validate( $input );
		if ( is_wp_error( $checked ) ) {
			return $checked;
		}
		return array_merge( $checked, array(
			'preview_kind' => 'inventory-only',
			'ready_to_deploy' => false,
			'pending' => array( 'content and asset policy review', 'locale-to-site mapping', 'collision and revision plan', 'isolated frontend render', 'owner approval', 'backup and recovery test' ),
		) );
	}

	private static function error( $code ) {
		return new \WP_Error( 'tfv_project_' . $code, 'Project staging refused: ' . $code );
	}
}
