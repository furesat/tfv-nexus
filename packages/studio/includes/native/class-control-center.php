<?php
/**
 * Network Owner control plane. Never authorisable with an OAuth bearer.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Control Center module. */
final class Control_Center {
	/**
	 * Register the native module and control-plane hooks.
	 *
	 * @return mixed
	 */
	public static function init() {
		add_action( 'network_admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_tfv_native_control', array( __CLASS__, 'save' ) );
	}

	/**
	 * Register the central Network Admin screen.
	 *
	 * @return mixed
	 */
	public static function menu() {
		add_menu_page( 'TFV Nexus', 'TFV Nexus', 'manage_network_options', 'tfv-nexus', array( __CLASS__, 'render' ), 'dashicons-networking', 59 );
		add_submenu_page( 'tfv-nexus', 'AI Control Center', 'AI Control Center', 'manage_network_options', 'tfv-nexus', array( __CLASS__, 'render' ) );
	}

	/**
	 * Verify a real, signed-in Network Owner browser session.
	 *
	 * @return mixed
	 */
	public static function browser_owner() {
		return is_multisite() && is_super_admin( get_current_user_id() ) && current_user_can( 'manage_network_options' )
			&& (int) wp_validate_auth_cookie( '', 'logged_in' ) === get_current_user_id() && '' !== wp_get_session_token() && empty( $_SERVER['HTTP_AUTHORIZATION'] );
	}

	/**
	 * Apply a nonce-protected owner decision.
	 *
	 * @return mixed
	 */
	public static function save() {
		if ( ! self::browser_owner() ) {
			wp_die( 'A signed-in Network Owner browser session is required.', 403 );
		}
		check_admin_referer( 'tfv_native_control' );
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		if ( 'grant' === $operation ) {
			$actor = isset( $_POST['actor_id'] ) ? absint( $_POST['actor_id'] ) : get_current_user_id();
			if ( ! get_user_by( 'id', $actor ) ) {
				wp_die( 'Unknown user.', 400 ); }
			$grants           = get_site_option( Policy::OPTION, array() );
			$all              = isset( $_POST['sites'] ) && '*' === trim( sanitize_text_field( wp_unslash( $_POST['sites'] ) ) );
			$sites            = isset( $_POST['sites'] ) ? array_values( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['sites'] ) ) ) ) ) ) : array();
			$grants[ $actor ] = array(
				'enabled'           => ! empty( $_POST['enabled'] ),
				'mode'              => is_super_admin( $actor ) ? 'owner-autopilot' : 'delegated',
				'sites'             => $all && is_super_admin( $actor ) ? '*' : $sites,
				'denied_tools'      => self::names( 'denied_tools' ),
				'denied_categories' => self::names( 'denied_categories' ),
				'operations'        => ! empty( $_POST['writes'] ) ? array( 'read', 'write' ) : array( 'read' ),
				'site_rules'        => self::site_rules(),
				'authorised_by'     => get_current_user_id(),
				'updated_at'        => time(),
			);
			update_site_option( Policy::OPTION, $grants );
		} elseif ( 'engine' === $operation ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			if ( ! is_plugin_active_for_network( \TFV\Studio\Plugin::basename() ) ) {
				wp_die( 'Studio must be network active.', 409 ); }
			update_site_option( Engine::OPTION, ! empty( $_POST['enabled'] ) );
		} elseif ( 'import-legacy-off' === $operation ) {
			if ( ! Engine::enabled() ) {
				wp_die( 'Enable the native engine first.', 409 );
			}
			switch_to_blog( get_main_site_id() );
			try {
				$names   = self::legacy_disabled_tools();
				$choices = array();
				foreach ( $names as $name ) {
					if ( true !== \TFV_Native_MCP\Tools\Tool_State::override_of( $name ) ) {
						$choices[ $name ] = array( 'enabled' => false );
					}
				}
				\TFV_Native_MCP\Tools\Tool_Policy::synchronize( array() );
				$result = \TFV_Native_MCP\Tools\Tool_Policy::save( $choices );
				if ( is_wp_error( $result ) ) {
					wp_die( 'The legacy tool restrictions could not be saved.', 500 );
				}
				Policy::audit( get_main_site_id(), 'tfv_native_import_legacy_off', array( 'count' => count( $choices ) ), 'success' );
			} finally {
				restore_current_blog();
			}
		} elseif ( 'provider' === $operation ) {
			if ( ! Engine::enabled() ) {
				wp_die( 'Enable the native engine first.', 409 ); }
			$site_id  = isset( $_POST['provider_site'] ) ? absint( $_POST['provider_site'] ) : 0;
			$site     = get_site( $site_id );
			$provider = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '';
			$text     = isset( $_POST['provider_input'] ) ? sanitize_textarea_field( wp_unslash( $_POST['provider_input'] ) ) : '';
			$input    = json_decode( $text, true );
			if ( ! $site || get_current_network_id() !== (int) $site->network_id || ! is_array( $input ) || ! in_array( $provider, \TFV_Native_MCP\Admin\External_Data_Service::PROVIDERS, true ) ) {
				wp_die( 'Invalid provider, site or credential JSON.', 400 ); }
			switch_to_blog( $site_id );
			try {
				$result = ( new \TFV_Native_MCP\Admin\External_Data_Service() )->save( $provider, $input ); } finally {
				restore_current_blog(); }
				if ( is_wp_error( $result ) ) {
					wp_die( 'Provider validation failed. Existing credentials were retained; no secret value is displayed.', 400 ); }
				Policy::audit( $site_id, 'tfv_provider_credentials', array( 'provider' => $provider ), 'configured' );
		} elseif ( 'retire-legacy' === $operation ) {
			// Human cutover requires a fresh authenticated native probe recorded by
			// the owner, plus explicit acknowledgement. Never delete legacy records.
			$proof = get_site_option( 'tfv_nexus_native_validated' );
			if ( ! is_array( $proof ) || time() - 3600 > $proof['time'] || TFV_STUDIO_VERSION !== $proof['version'] || empty( $_POST['acknowledge'] ) ) {
				wp_die( 'Validate the native connection and tests before retiring the legacy plugin.', 409 );
			}
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			deactivate_plugins( 'easy-mcp-ai/easy-mcp-ai.php', false, true );
			update_site_option( 'tfv_nexus_native_migration', 'legacy-retired-data-retained' );
		} elseif ( 'mark-validated' === $operation ) {
			if ( ! Engine::enabled() || empty( $_POST['acknowledge'] ) ) {
				wp_die( 'Native validation acknowledgement required.', 409 ); }
			$probe = get_site_option( 'tfv_nexus_native_probe' );
			if ( ! is_array( $probe ) || time() - 600 > $probe['time'] || TFV_STUDIO_VERSION !== $probe['version'] || get_current_user_id() !== (int) $probe['actor'] ) {
				wp_die( 'First call tfv_network_status through the authenticated native connection, then record completed validation within 10 minutes.', 409 ); }
			// This is a human declaration, not a fabricated automatic test result.
			update_site_option(
				'tfv_nexus_native_validated',
				array(
					'time'     => time(),
					'version'  => TFV_STUDIO_VERSION,
					'actor'    => get_current_user_id(),
					'evidence' => 'owner-declared',
				)
			);
		}
		wp_safe_redirect( network_admin_url( 'admin.php?page=tfv-nexus' ) );
		exit;
	}

	/**
	 * Read and sanitise an owner-submitted list of identifiers.
	 *
	 * @param mixed $field Operation field.
	 * @return mixed
	 */
	private static function names( $field ) {
		check_admin_referer( 'tfv_native_control' );
		$text = isset( $_POST[ $field ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) : '';
		return array_values( array_filter( array_map( 'sanitize_key', preg_split( '/[\s,]+/', $text ) ) ) );
	}

	/**
	 * Read legacy explicit denials without copying credentials or grants.
	 *
	 * @return string[] Tool names.
	 */
	public static function legacy_disabled_tools() {
		$names = array();
		foreach ( array( 'tools', 'plugin_tools', 'gsc_tools', 'ga_tools', 'dfs_tools', 'semrush_tools', 'seranking_tools' ) as $suffix ) {
			foreach ( (array) get_blog_option( get_main_site_id(), 'easy_mcp_ai_disabled_' . $suffix, array() ) as $name ) {
				if ( is_string( $name ) && preg_match( '/^[a-zA-Z0-9_\-]+$/D', $name ) ) {
					$names[] = $name;
				}
			}
		}
		$policy = get_blog_option( get_main_site_id(), 'easy_mcp_ai_tool_policy', array() );
		foreach ( (array) ( $policy['choices'] ?? array() ) as $name => $choice ) {
			if ( is_string( $name ) && preg_match( '/^[a-zA-Z0-9_\-]+$/D', $name ) && isset( $choice['enabled'] ) && false === $choice['enabled'] ) {
				$names[] = $name;
			}
		}
		$names = array_values( array_unique( $names ) );
		sort( $names );
		return $names;
	}

	/**
	 * Validate optional narrowing policies keyed by site ID.
	 *
	 * @return array
	 */
	private static function site_rules() {
		check_admin_referer( 'tfv_native_control' );
		$text  = isset( $_POST['site_rules'] ) ? sanitize_textarea_field( wp_unslash( $_POST['site_rules'] ) ) : '{}';
		$rules = json_decode( $text, true );
		if ( ! is_array( $rules ) || count( $rules ) > 1000 ) {
			wp_die( 'Site policies must be a JSON object with at most 1000 site entries.', 400 ); }
		$out = array();
		foreach ( $rules as $id => $rule ) {
			$id = absint( $id );
			if ( ! $id || ! get_site( $id ) || ! is_array( $rule ) ) {
				wp_die( 'Invalid site policy.', 400 ); }
			$out[ $id ] = array( 'enabled' => ! isset( $rule['enabled'] ) || true === $rule['enabled'] );
			foreach ( array( 'denied_tools', 'denied_categories' ) as $key ) {
				$out[ $id ][ $key ] = array_values( array_filter( array_map( 'sanitize_key', isset( $rule[ $key ] ) ? (array) $rule[ $key ] : array() ) ) );
			}
			if ( isset( $rule['operations'] ) ) {
				$out[ $id ]['operations'] = array_values( array_intersect( array( 'read', 'write' ), (array) $rule['operations'] ) ); }
		}
		return $out;
	}

	/**
	 * Open a nonce-protected control form.
	 *
	 * @param mixed $operation Operation operation.
	 * @return mixed
	 */
	private static function start_form( $operation ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tfv_native_control' );
		echo '<input type="hidden" name="action" value="tfv_native_control"><input type="hidden" name="operation" value="' . esc_attr( $operation ) . '">';
	}

	/**
	 * Render the central network control screen.
	 *
	 * @return mixed
	 */
	public static function render() {
		if ( ! is_super_admin( get_current_user_id() ) || ! current_user_can( 'manage_network_options' ) ) {
			wp_die( 'Network Owner required.', 403 ); }
		echo '<style>.tfv-native-control table{table-layout:fixed}.tfv-native-control td,.tfv-native-control th,.tfv-native-control code,.tfv-native-control summary{overflow-wrap:anywhere}.tfv-native-control pre{white-space:pre-wrap;overflow-wrap:anywhere}.tfv-native-control input,.tfv-native-control select{max-width:100%;box-sizing:border-box}.tfv-native-audit-scroll{overflow-x:auto;max-width:100%}.tfv-native-control .tfv-native-audit{min-width:720px;table-layout:auto}</style>';
		echo '<div class="wrap tfv-native-control"><h1>TFV Nexus · AI Control Center</h1><p>One native server for this network. Authority is the intersection of OAuth scopes, current WordPress capabilities and the delegation below.</p>';
		echo '<p><strong>MCP endpoint:</strong> <code>' . esc_html( get_rest_url( get_main_site_id(), 'tfv-nexus-mcp/v1/mcp' ) ) . '</code></p>';
		echo '<p>Native: ' . ( Engine::enabled() ? 'enabled' : 'disabled' ) . ' · Legacy: ' . ( defined( 'EASY_MCP_AI_VERSION' ) ? esc_html( EASY_MCP_AI_VERSION ) : 'inactive' ) . ' · Studio: ' . esc_html( TFV_STUDIO_VERSION ) . '</p>';
		if ( Engine::enabled() ) {
			echo '<p><a class="button button-primary" href="' . esc_url( network_admin_url( 'admin.php?page=tfv-nexus-mcp-tools' ) ) . '">Manage network tools</a> Manage tool groups and individual tools for every existing and future site. Authorised Owner Autopilot calls do not require a separate MCP approval. Plugin availability and connection permissions still apply.</p>';
		}
		self::start_form( 'engine' );
		echo '<label><input type="checkbox" name="enabled" value="1" ' . checked( Engine::enabled(), true, false ) . '> Enable native engine on the main site</label> ';
		submit_button( 'Save engine state', 'secondary', 'submit', false );
		echo '</form>';
		echo '<h2>Owner & delegated access</h2><p>Owner Autopilot runs authorised native tool calls directly; delegated users and host-enforced approval policy retain their restrictions. WordPress capabilities, OAuth scopes, delegated site access and tool-specific safeguards still apply.</p>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only owner view; saving still requires the signed browser and nonce.
		$actor = isset( $_GET['actor'] ) ? absint( $_GET['actor'] ) : get_current_user_id();
		if ( ! get_user_by( 'id', $actor ) ) {
			$actor = get_current_user_id(); }
		echo '<form method="get"><input type="hidden" name="page" value="tfv-nexus"><label>Load delegation for user ID <input name="actor" type="number" min="1" value="' . esc_attr( $actor ) . '"></label> ';
		submit_button( 'Load user policy', 'secondary', 'submit', false );
		echo '</form>';
		$g = Policy::grant( $actor );
		self::start_form( 'grant' );
		echo '<p><label>User ID <input name="actor_id" type="number" min="1" readonly value="' . esc_attr( $actor ) . '"></label> <label><input type="checkbox" name="enabled" value="1" ' . checked( ! empty( $g['enabled'] ), true, false ) . '> Authorise AI</label> <label><input type="checkbox" name="writes" value="1" ' . checked( isset( $g['operations'] ) && in_array( 'write', $g['operations'], true ), true, false ) . '> Routine writes</label></p>';
		$sites = isset( $g['sites'] ) ? ( '*' === $g['sites'] ? '*' : implode( ',', $g['sites'] ) ) : '*';
		echo '<p><label>Site IDs (comma separated, * for Owner including future sites)<br><input class="regular-text" name="sites" value="' . esc_attr( $sites ) . '"></label></p>';
		foreach ( array(
			'denied_tools'      => 'Disabled tool names',
			'denied_categories' => 'Disabled modules / categories',
		) as $field => $label ) {
			echo '<p><label>' . esc_html( $label ) . '<br><textarea class="large-text" rows="2" name="' . esc_attr( $field ) . '">' . esc_textarea( isset( $g[ $field ] ) ? implode( ',', $g[ $field ] ) : '' ) . '</textarea></label></p>';
		}
		echo '<p><label>Optional policies per site (JSON, only narrows the grant above)<br><textarea class="large-text code" rows="4" name="site_rules">' . esc_textarea( wp_json_encode( isset( $g['site_rules'] ) ? $g['site_rules'] : new \stdClass(), JSON_PRETTY_PRINT ) ) . '</textarea></label><br>Example: {"2":{"operations":["read"],"denied_tools":["wp_list_users"]}}</p>';
		submit_button( 'Save delegation', 'primary', 'submit', false );
		echo '</form>';
		echo '<h2>Network sites</h2><table class="widefat striped"><thead><tr><th>Site</th><th>Title</th><th>Management</th></tr></thead><tbody>';
		foreach ( get_sites(
			array(
				'network_id' => get_current_network_id(),
				'number'     => 0,
			)
		) as $site ) {
			$id = (int) $site->blog_id;
			echo '<tr><td>' . esc_html( $id ) . '</td><td>' . esc_html( get_blog_option( $id, 'blogname' ) ) . '</td><td>';
			foreach ( array(
				'edit.php?post_type=page' => 'Pages & blocks',
				'upload.php'              => 'Media',
				'themes.php'              => 'Themes',
				'options-general.php'     => 'Settings',
			) as $path => $label ) {
				echo '<a href="' . esc_url( get_admin_url( $id, $path ) ) . '">' . esc_html( $label ) . '</a> &nbsp; ';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table><p><a class="button" href="' . esc_url( network_admin_url( 'site-new.php' ) ) . '">Create network site</a></p>';
		echo '<h2>External service connections</h2><p>Optional provider keys are stored encrypted on the selected site. Saved values are never displayed. Google: serviceAccountJson; DataForSEO: login and apiPassword; other providers: apiKey.</p>';
		self::start_form( 'provider' );
		echo '<p><label>Site <select name="provider_site">';
		foreach ( get_sites(
			array(
				'network_id' => get_current_network_id(),
				'number'     => 0,
			)
		) as $site ) {
			echo '<option value="' . esc_attr( $site->blog_id ) . '">' . esc_html( $site->blog_id . ' · ' . get_blog_option( $site->blog_id, 'blogname' ) ) . '</option>'; }
		echo '</select></label> <label>Provider <select name="provider">';
		foreach ( array( 'ga', 'gsc', 'dfs', 'semrush', 'seranking', 'ahrefs' ) as $provider ) {
			echo '<option>' . esc_html( $provider ) . '</option>'; }
		echo '</select></label></p><textarea class="large-text code" rows="4" autocomplete="off" name="provider_input" placeholder="Credential JSON for the selected provider"></textarea>';
		submit_button( 'Validate and save provider', 'secondary', 'submit', false );
		echo '</form>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only network-owner audit filter.
		$audit_site = isset( $_GET['audit_site'] ) ? absint( $_GET['audit_site'] ) : 0;
		$site       = $audit_site ? get_site( $audit_site ) : null;
		if ( $audit_site && ( ! $site || get_current_network_id() !== (int) $site->network_id ) ) {
			wp_die( 'Unknown network site.', 400 ); }
		echo '<h2>Central audit (latest 100)</h2><form method="get"><input type="hidden" name="page" value="tfv-nexus"><label>Filter audit by site <select name="audit_site"><option value="0">All network sites</option>';
		foreach ( get_sites(
			array(
				'network_id' => get_current_network_id(),
				'number'     => 0,
			)
		) as $audit_target ) {
			echo '<option value="' . esc_attr( $audit_target->blog_id ) . '" ' . selected( $audit_site, (int) $audit_target->blog_id, false ) . '>' . esc_html( $audit_target->blog_id . ' · ' . get_blog_option( $audit_target->blog_id, 'blogname' ) ) . '</option>'; }
		echo '</select></label> ';
		submit_button( 'Filter audit', 'secondary', 'submit', false );
		echo '</form><div class="tfv-native-audit-scroll" tabindex="0" role="region" aria-label="Central audit, scroll horizontally for all columns"><table class="widefat striped tfv-native-audit"><tr><th>UTC</th><th>Site</th><th>Actor</th><th>Tool</th><th>Status</th></tr>';
		if ( Engine::enabled() ) {
			foreach ( Policy::calls( $audit_site ) as $row ) {
				echo '<tr>';
				foreach ( array( 'created_at', 'site_id', 'actor_id', 'tool', 'status' ) as $key ) {
					echo '<td>' . esc_html( $row[ $key ] ) . '</td>';
				} echo '</tr>';
			}
		}
		echo '</table></div><h2>Safe migration</h2><p>Import explicit Easy MCP tool denials into the native registry. This only disables tools; it does not copy credentials, grant access, or change Easy MCP. Deployment overrides still take precedence.</p>';
		$legacy_off = self::legacy_disabled_tools();
		echo '<p>Legacy explicitly disabled tools (' . esc_html( count( $legacy_off ) ) . '): <code>' . esc_html( $legacy_off ? implode( ', ', $legacy_off ) : 'none found' ) . '</code></p>';
		if ( Engine::enabled() && $legacy_off ) {
			self::start_form( 'import-legacy-off' );
			submit_button( 'Import disabled tools', 'secondary', 'submit', false );
			echo '</form>';
		}
		echo '<p>Connect a second client to the native URL and call tfv_network_status. Test discovery, OAuth, writes, isolation and rollback first. Existing Easy MCP OAuth records remain intact. This checkbox is an owner declaration of completed validation.</p>';
		foreach ( array(
			'mark-validated' => 'Record completed native validation',
			'retire-legacy'  => 'Deactivate legacy Easy MCP (retain all records)',
		) as $op => $label ) {
			self::start_form( $op );
			echo '<p><label><input type="checkbox" name="acknowledge" value="1" required> I verified the native connection and required tests.</label> ';
			submit_button( $label, 'secondary', 'submit', false );
			echo '</p></form>';
		}
		echo '</div>';
	}
}
