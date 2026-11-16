<?php
/**
 * Central delegation, isolation, audit and exact human approval.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Policy module. */
final class Policy {
	const OPTION = 'tfv_nexus_native_grants';
	const SCHEMA = '1';


	/**
	 * Prepare the central audit and issuer schemas.
	 *
	 * @return mixed
	 */
	public static function schema() {
		if ( get_site_option( 'tfv_nexus_native_schema' ) === self::SCHEMA ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = $wpdb->base_prefix . 'tfv_nexus_native_audit';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            network_id bigint(20) unsigned NOT NULL,
            site_id bigint(20) unsigned NOT NULL,
            actor_id bigint(20) unsigned NOT NULL,
            tool varchar(191) NOT NULL,
            status varchar(32) NOT NULL,
            request_hash varchar(64) NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY site_actor (network_id,site_id,actor_id)
        ) $charset;"
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Owner-scoped plugin tables; prepared values; fresh reads/CAS required for isolation.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
			update_site_option( 'tfv_nexus_native_schema', self::SCHEMA );
		}
	}

	/**
	 * Read the current network delegation for one actor.
	 *
	 * @param mixed $actor Operation actor.
	 * @return mixed
	 */
	public static function grant( $actor = 0 ) {
		$grants = get_site_option( self::OPTION, array() );
		$actor  = $actor ? (int) $actor : get_current_user_id();
		return isset( $grants[ $actor ] ) && is_array( $grants[ $actor ] ) ? $grants[ $actor ] : array();
	}

	/**
	 * Narrow an actor grant with optional site-specific policy.
	 *
	 * @param int $site Site ID.
	 * @return array
	 */
	public static function effective( $site ) {
		$g    = self::grant();
		$rule = isset( $g['site_rules'][ $site ] ) && is_array( $g['site_rules'][ $site ] ) ? $g['site_rules'][ $site ] : array();
		foreach ( array( 'denied_tools', 'denied_categories' ) as $key ) {
			$g[ $key ] = array_values( array_unique( array_merge( isset( $g[ $key ] ) ? (array) $g[ $key ] : array(), isset( $rule[ $key ] ) ? (array) $rule[ $key ] : array() ) ) ); }
		if ( isset( $rule['operations'] ) ) {
			$g['operations'] = array_values( array_intersect( (array) $g['operations'], (array) $rule['operations'] ) ); }
		if ( isset( $rule['enabled'] ) && ! $rule['enabled'] ) {
			$g['enabled'] = false; }
		return $g;
	}

	/**
	 * Check whether the current actor has an active Owner Autopilot grant.
	 *
	 * @return mixed
	 */
	public static function autopilot() {
		$g = self::grant();
		return ! empty( $g['enabled'] ) && 'owner-autopilot' === $g['mode'] && is_super_admin( get_current_user_id() );
	}

	/**
	 * Intersect delegation, network ownership and site membership.
	 *
	 * @param mixed $site_id Operation site id.
	 * @return mixed
	 */
	public static function site_allowed( $site_id ) {
		if ( ! is_int( $site_id ) || $site_id < 1 || ! get_current_user_id() ) {
			return false;
		}
		$g = self::effective( $site_id );
		if ( empty( $g['enabled'] ) || ( '*' !== $g['sites'] && ! in_array( $site_id, (array) $g['sites'], true ) ) ) {
			return false;
		}
		if ( is_multisite() ) {
			$site = get_site( $site_id );
			return $site && get_current_network_id() === (int) $site->network_id
				&& ! $site->deleted && ! $site->spam && ! $site->archived
				&& ( is_super_admin( get_current_user_id() ) || is_user_member_of_blog( get_current_user_id(), $site_id ) );
		}
		return get_current_blog_id() === $site_id;
	}

	/**
	 * Filter discovery against grants and capabilities on any authorised site.
	 *
	 * @param mixed $tool Candidate native tool.
	 * @param mixed $cap Required WordPress capability.
	 * @return bool
	 */
	public static function catalogue_permitted( $tool, $cap ) {
		$g = self::grant();
		if ( empty( $g['enabled'] ) || ! $tool || in_array( $tool->get_name(), (array) $g['denied_tools'], true ) || in_array( $tool->get_category(), (array) $g['denied_categories'], true ) ) {
			return false; }
		$operation = ! empty( $tool->get_annotations()['readOnlyHint'] ) ? 'read' : 'write';
		if ( ! in_array( $operation, (array) $g['operations'], true ) ) {
			return false; }
		$ids = '*' === $g['sites'] ? get_sites(
			array(
				'network_id' => get_current_network_id(),
				'fields'     => 'ids',
				'number'     => 0,
			)
		) : (array) $g['sites'];
		foreach ( $ids as $site ) {
			if ( ! self::site_allowed( (int) $site ) ) {
				continue; }
			switch_to_blog( (int) $site );
			try {
				if ( ! $cap || current_user_can( $cap ) ) {
					return true; }
			} finally {
				restore_current_blog(); }
		}
		return false;
	}

	/**
	 * Enforce module, tool, operation and exact human approval policies.
	 *
	 * @param mixed $site_id Operation site id.
	 * @param mixed $name Operation name.
	 * @param array $args Operation args.
	 * @param mixed $tool Operation tool.
	 * @return mixed
	 */
	public static function authorize( $site_id, $name, array $args, $tool ) {
		if ( ! Engine::enabled() ) {
			return new \WP_Error( 'tfv_native_module_disabled', 'Native MCP module is disabled.' ); }
		if ( ! self::site_allowed( $site_id ) ) {
			return new \WP_Error( 'tfv_native_site_denied', 'Site not authorised, unavailable, or outside this network.' );
		}
		$g         = self::effective( $site_id );
		$category  = $tool ? $tool->get_category() : 'unknown';
		$operation = $tool && $tool->is_read_only_call( $args ) ? 'read' : 'write';
		if ( in_array( $name, (array) $g['denied_tools'], true ) || in_array( $category, (array) $g['denied_categories'], true ) || ! in_array( $operation, (array) $g['operations'], true ) ) {
			return new \WP_Error( 'tfv_native_policy_denied', 'Tool, module or operation disabled by Network Admin.' );
		}
		if ( ! is_super_admin( get_current_user_id() ) && ( in_array( $category, array( 'users', 'plugins', 'themes', 'cli', 'privileged', 'settings' ), true ) || 0 === strpos( $name, 'wp_ability_tfv_network' ) || 0 === strpos( $name, 'wp_ability_tfv_nexus_deploy' ) ) ) {
			return new \WP_Error( 'tfv_native_owner_required', 'This operation requires the Network Owner.' );
		}
		if ( 'tfv_network_create_site' === $name && ( ! is_super_admin( get_current_user_id() ) || '*' !== $g['sites'] ) ) {
			return new \WP_Error( 'tfv_native_network_denied', 'Creating sites requires an unrestricted Network Owner grant.' ); }
		// Generic REST must not bypass delegation, approvals, code or network policy.
		if ( in_array( $name, array( 'wp_rest_write', 'wp_rest_delete', 'wp_rest_read' ), true ) ) {
			$route = isset( $args['route'] ) ? $args['route'] : ( isset( $args['path'] ) ? $args['path'] : '' );
			if ( ! is_string( $route ) || ! preg_match( '#^/wp/v2/(posts|pages|media|categories|tags)(?:/\d+)?$#D', $route ) ) {
				return new \WP_Error( 'tfv_native_rest_guard', 'Use dedicated tools. Generic REST is limited to core content routes.' );
			}
		}
		$unknown_write = 'write' === $operation && 0 === strpos( $name, 'wp_ability_' ) && 0 !== strpos( $name, 'wp_ability_tfv_studio_' ) && 0 !== strpos( $name, 'wp_ability_tfv_nexus_deploy_' );
		if ( ( self::critical( $name, $category, $args ) || $unknown_write ) && ! self::consume_approval( $site_id, $name, $args ) ) {
			$hash = self::request_hash( $site_id, $name, $args );
			set_site_transient(
				'tfv_native_request_' . $hash,
				array(
					'actor'   => get_current_user_id(),
					'site_id' => $site_id,
					'tool'    => $name,
					'hash'    => $hash,
					'summary' => self::summary( $args ),
					'preview' => \TFV_Native_MCP\Text_Redactor::redact_value( $args ),
				),
				600
			);
			return new \WP_Error( 'tfv_native_human_approval', 'Exact human approval required in Network Admin AI Control Center. Request ' . $hash );
		}
		return true;
	}

	/**
	 * Classify operations that need independent human approval.
	 *
	 * @param mixed $name Operation name.
	 * @param mixed $category Operation category.
	 * @param array $args Operation args.
	 * @return mixed
	 */
	public static function critical( $name, $category, array $args ) {
		if ( 'wp_cli_run' === $name ) {
			return (bool) \TFV_Native_MCP\Cli_Router\Router::classify( isset( $args['command'] ) && is_string( $args['command'] ) ? $args['command'] : '' )->write; }
		if ( in_array( $name, array( 'wp_ability_tfv_nexus_deploy_install_plugin', 'wp_ability_tfv_nexus_deploy_stage_package', 'wp_ability_tfv_nexus_deploy_stage_from_url', 'wp_ability_tfv_nexus_deploy_preview' ), true ) ) {
			return false; } // Staging creates a verified preview only; installer independently enforces exact production approval.
		if ( \TFV\Studio\Guard\Editability_Guard::flagged( $name, $args ) ) {
			return true; }
		if ( preg_match( '/delete|remove_user|execute_php|search_replace|history_apply|update_core|run_cron|send_email/', $name ) || in_array( $category, array( 'users', 'privileged', 'cli' ), true ) ) {
			return true;
		}
		if ( 'wp_cli_run' === $name || preg_match( '/install.plugin|update.plugin|install.theme|update.theme|activate.plugin|deactivate.plugin|switch.theme|nexus.deploy/', $name ) ) {
			return 'production' === wp_get_environment_type();
		}
		return ! empty( $args['force_delete'] ) || ! empty( $args['force'] ) || isset( $args['role'] ) || isset( $args['roles'] );
	}

	/**
	 * Bind each bundled content resource to all equivalent tool scopes.
	 *
	 * @param string $uri Resource URI.
	 * @return array|null Null denies an unknown unscoped resource.
	 */
	public static function resource_tools( $uri ) {
		$map = array(
			'wp://site/info'                => array( 'wp_get_site_settings' ),
			'wp://site/reading-settings'    => array( 'wp_get_site_settings' ),
			'wp://site/discussion-settings' => array( 'wp_get_site_settings' ),
			'wp://posts/recent'             => array( 'wp_list_posts' ),
			'wp://users/authors'            => array( 'wp_list_users' ),
			'wp://media/recent'             => array( 'wp_list_media' ),
			'wp://site/post-types'          => array( 'wp_get_post_types' ),
			'wp://taxonomies/all'           => array( 'wp_get_taxonomies' ),
			'wp://menus/all'                => array( 'wp_list_menus' ),
			'wp://site/theme-templates'     => array( 'wp_list_templates' ),
			'wp://site/stats'               => array( 'wp_count_posts', 'wp_list_comments', 'wp_list_users', 'wp_count_terms' ),
			// Static approval UI contains no site data or approval authority.
			'ui://tfv-nexus-mcp/approval'   => array(),
		);
		return array_key_exists( $uri, $map ) ? $map[ $uri ] : null;
	}

	/**
	 * Create a secret-free payload fingerprint for audit.
	 *
	 * @param array $args Operation args.
	 * @return mixed
	 */
	private static function summary( array $args ) {
		// Never put values, tokens, passwords or raw code in a review or audit.
		return array(
			'argument_names' => array_keys( $args ),
			'payload_sha256' => hash( 'sha256', wp_json_encode( $args ) ),
		);
	}

	/**
	 * Bind a request to the network, actor, grant revision and site.
	 *
	 * @param mixed $site Operation site.
	 * @param mixed $tool Operation tool.
	 * @param array $args Operation args.
	 * @return mixed
	 */
	public static function request_hash( $site, $tool, array $args ) {
		return hash( 'sha256', wp_json_encode( array( get_current_network_id(), get_current_user_id(), hash( 'sha256', wp_json_encode( self::grant() ) ), $site, $tool, self::canonical( $args ) ) ) );
	}

	/**
	 * Sort object keys recursively for stable request fingerprints.
	 *
	 * @param mixed $value Operation value.
	 * @return mixed
	 */
	private static function canonical( $value ) {
		if ( is_array( $value ) ) {
			if ( array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
				ksort( $value );
			}
			foreach ( $value as &$item ) {
				$item = self::canonical( $item );
			}
		}
		return $value;
	}

	/**
	 * Record an expiring approval from a verified owner browser.
	 *
	 * @param mixed $hash Operation hash.
	 * @return mixed
	 */
	public static function approve( $hash ) {
		if ( ! Control_Center::browser_owner() || ! preg_match( '/^[a-f0-9]{64}$/D', $hash ) ) {
			return false;
		}
		$request = get_site_transient( 'tfv_native_request_' . $hash );
		if ( ! is_array( $request ) || get_current_user_id() !== (int) $request['actor'] ) {
			return false;
		}
		// add_option is an atomic INSERT. Approval consumption uses DELETE CAS.
		return add_network_option(
			get_current_network_id(),
			'tfv_native_approval_' . $hash,
			array(
				'expires' => time() + 300,
				'request' => $hash,
			)
		);
	}

	/**
	 * Atomically consume the exact actor-bound approval once.
	 *
	 * @param mixed $site Operation site.
	 * @param mixed $tool Operation tool.
	 * @param array $args Operation args.
	 * @return mixed
	 */
	private static function consume_approval( $site, $tool, array $args ) {
		$hash = self::request_hash( $site, $tool, $args );
		$key  = 'tfv_native_approval_' . $hash;
		$row  = get_network_option( get_current_network_id(), $key );
		if ( ! is_array( $row ) || time() > $row['expires'] ) {
			return false;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Owner-scoped plugin tables; prepared values; fresh reads/CAS required for isolation.
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE site_id=%d AND meta_key=%s AND meta_value=%s", get_current_network_id(), $key, maybe_serialize( $row ) ) );
		wp_cache_delete( get_current_network_id() . ':' . $key, 'site-options' );
		return 1 === $deleted;
	}

	/**
	 * Append minimal operation metadata to the central audit.
	 *
	 * @param mixed $site Operation site.
	 * @param mixed $tool Operation tool.
	 * @param array $args Operation args.
	 * @param mixed $status Operation status.
	 * @return mixed
	 */
	public static function audit( $site, $tool, array $args, $status ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Owner-scoped plugin tables; prepared values; fresh reads/CAS required for isolation.
		return $wpdb->insert(
			$wpdb->base_prefix . 'tfv_nexus_native_audit',
			array(
				'network_id'   => get_current_network_id(),
				'site_id'      => (int) $site,
				'actor_id'     => get_current_user_id(),
				'tool'         => substr( $tool, 0, 191 ),
				'status'       => $status,
				'request_hash' => self::request_hash( $site, $tool, $args ),
				'created_at'   => gmdate( 'Y-m-d H:i:s' ),
			)
		);
	}

	/**
	 * Read recent central audit rows for the selected site.
	 *
	 * @param mixed $site Operation site.
	 * @return mixed
	 */
	public static function calls( $site = 0 ) {
		global $wpdb;
		$where = $site ? $wpdb->prepare( ' AND site_id=%d', $site ) : '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Owner-scoped plugin tables; prepared values; fresh reads/CAS required for isolation.
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->base_prefix}tfv_nexus_native_audit WHERE network_id=%d $where ORDER BY id DESC LIMIT 100", get_current_network_id() ), ARRAY_A );
	}
}
