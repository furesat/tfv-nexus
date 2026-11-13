<?php
/**
 * Native, progressive-enhancement Network Admin screens and confirmed actions.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Admin operations for authorized network administrators.
 */
final class Admin {
	const SLUG = 'tfv-network-manager';

	/**
	 * Handle init for the network.
	 *
	 * @return mixed
	 */
	public static function init() {
		add_action( 'network_admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_tfv_nm_form', array( __CLASS__, 'submit' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Handle menu for the network.
	 *
	 * @return mixed
	 */
	public static function menu() {
		if ( ! Core::permitted( 'manage_network' ) ) {
			return; }
		add_menu_page( 'TFV Network Manager', 'TFV Network Manager', 'manage_network', self::SLUG, array( __CLASS__, 'page' ), 'dashicons-networking', 48 );
	}

	/**
	 * Handle assets for the network.
	 *
	 * @param mixed $hook Parameter for assets.
	 * @return mixed
	 */
	public static function assets( $hook ) {
		if ( false !== strpos( (string) $hook, self::SLUG ) ) {
			wp_enqueue_style( 'tfv-nm-admin', TFV_STUDIO_URL . 'assets/css/network-manager.css', array(), TFV_STUDIO_VERSION );
		}
	}

	/**
	 * Handle tabs for the network.
	 *
	 * @return mixed
	 */
	private static function tabs() {
		return array(
			'overview'     => 'Network Overview',
			'sites'        => 'Sites & Languages',
			'translations' => 'Translation Mapping',
			'design'       => 'Design Synchronization',
			'migration'    => 'Content Migration',
			'ai'           => 'AI & MCP Permissions',
			'audit'        => 'Audit Logs & Recovery',
		);
	}

	/**
	 * Handle url for the network.
	 *
	 * @param mixed $tab Parameter for url.
	 * @param mixed $extra Parameter for url.
	 * @return mixed
	 */
	private static function url( $tab = 'overview', $extra = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::SLUG,
					'tab'  => $tab,
				),
				$extra
			),
			network_admin_url( 'admin.php' )
		);
	}

	/**
	 * Handle field for the network.
	 *
	 * @param mixed $name Parameter for field.
	 * @param mixed $label Parameter for field.
	 * @param mixed $type Parameter for field.
	 * @param mixed $value Parameter for field.
	 * @param mixed $extra Parameter for field.
	 * @return mixed
	 */
	private static function field( $name, $label, $type = 'text', $value = '', $extra = '' ) {
		printf( '<label class="tfv-nm-field"><span>%s</span><input type="%s" name="%s" value="%s" %s></label>', esc_html( $label ), esc_attr( $type ), esc_attr( $name ), esc_attr( $value ), $extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed local attributes only.
	}

	/**
	 * Handle select site for the network.
	 *
	 * @param mixed $name Parameter for select_site.
	 * @param mixed $label Parameter for select_site.
	 * @return mixed
	 */
	private static function select_site( $name, $label ) {
		$sites = Core::list_sites( 1, 100 );
		echo '<label class="tfv-nm-field"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '">';
		foreach ( $sites['sites'] as $site ) {
			printf( '<option value="%d">#%d · %s (%s)</option>', absint( $site['id'] ), absint( $site['id'] ), esc_html( $site['title'] ), esc_html( $site['path'] ) );
		}
		echo '</select></label>';
	}

	/**
	 * Handle select language for the network.
	 *
	 * @param mixed $name Parameter for select_language.
	 * @param mixed $label Parameter for select_language.
	 * @return mixed
	 */
	private static function select_language( $name, $label ) {
		echo '<label class="tfv-nm-field"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '">';
		foreach ( Core::LOCALES as $code => $locale ) {
			printf( '<option value="%s">%s · %s</option>', esc_attr( $code ), esc_html( strtoupper( $code ) ), esc_html( $locale ) );
		}
		echo '</select></label>';
	}

	/**
	 * Handle form open for the network.
	 *
	 * @param mixed $action Parameter for form_open.
	 * @param mixed $tab Parameter for form_open.
	 * @return mixed
	 */
	private static function form_open( $action, $tab ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tfv-nm-form">';
		wp_nonce_field( 'tfv_nm_form' );
		echo '<input type="hidden" name="action" value="tfv_nm_form"><input type="hidden" name="step" value="preview">';
		printf( '<input type="hidden" name="operation" value="%s"><input type="hidden" name="tab" value="%s">', esc_attr( $action ), esc_attr( $tab ) );
	}

	/**
	 * Handle form close for the network.
	 *
	 * @param mixed $label Parameter for form_close.
	 * @return mixed
	 */
	private static function form_close( $label = 'Preview changes' ) {
		submit_button( $label, 'primary', 'submit', false );
		echo '</form>';
	}

	/**
	 * Handle error notice for the network.
	 *
	 * @param mixed $code Parameter for error_notice.
	 * @return mixed
	 */
	private static function error_notice( $code ) {
		if ( ! $code ) {
			return; }
		$body = get_site_transient( 'tfv_nm_notice_' . sanitize_key( $code ) );
		if ( is_array( $body ) ) {
			printf( '<div class="notice notice-%s"><p>%s</p></div>', ! empty( $body['success'] ) ? 'success' : 'error', esc_html( $body['text'] ) );
			delete_site_transient( 'tfv_nm_notice_' . sanitize_key( $code ) );
		}
	}

	/**
	 * Handle preview box for the network.
	 *
	 * @param mixed $token Parameter for preview_box.
	 * @return mixed
	 */
	private static function preview_box( $token ) {
		$preview = get_site_transient( 'tfv_nm_prev_' . sanitize_text_field( $token ) );
		if ( ! is_array( $preview ) || get_current_user_id() !== (int) $preview['user'] ) {
			echo '<div class="notice notice-warning"><p>Preview expired. Start again.</p></div>';
			return;
		}
		$plan = $preview['plan'];
		echo '<section class="tfv-nm-card tfv-nm-preview"><h2>Confirm preview</h2><p>' . esc_html( $plan['summary'] ) . '</p>';
		foreach ( $plan['warnings'] as $warning ) {
			echo '<p class="description">' . esc_html( $warning ) . '</p>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tfv_nm_form' );
		printf( '<input type="hidden" name="action" value="tfv_nm_form"><input type="hidden" name="step" value="apply"><input type="hidden" name="preview_token" value="%s"><input type="hidden" name="operation" value="%s">', esc_attr( $token ), esc_attr( $preview['action'] ) );
		echo '<p>Type <code>' . esc_html( 'CONFIRM ' . strtoupper( $preview['action'] ) ) . '</code> to apply. This token expires in 10 minutes.</p>';
		self::field( 'confirmation', 'Exact confirmation text', 'text', '', 'required autocomplete="off"' );
		submit_button( 'Apply confirmed operation', 'primary' );
		echo '</form></section>';
	}

	/**
	 * Handle page for the network.
	 *
	 * @return mixed
	 */
	public static function page() {
		if ( ! Core::permitted( 'manage_network' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'tfv-dynamic-studio' ) ); }
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$tab = isset( $_GET['tab'] ) && isset( $tabs[ sanitize_key( wp_unslash( $_GET['tab'] ) ) ] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		echo '<div class="wrap tfv-nm-admin"><h1>TFV Network Manager</h1><p>Network-wide control, scoped to Super Admin. Nothing is changed without a preview and confirmation.</p><nav class="nav-tab-wrapper" aria-label="Network Manager sections">';
		foreach ( $tabs as $key => $title ) {
			printf( '<a class="nav-tab%s" href="%s">%s</a>', $key === $tab ? ' nav-tab-active' : '', esc_url( self::url( $key ) ), esc_html( $title ) ); }
		echo '</nav>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- notification only.
		self::error_notice( isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '' );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only preview uses an actor-bound transient.
		if ( ! empty( $_GET['preview'] ) ) {
			self::preview_box( sanitize_text_field( wp_unslash( $_GET['preview'] ) ) ); }
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		switch ( $tab ) {
			case 'sites':
				self::sites();
				break;
			case 'translations':
				self::translations();
				break;
			case 'design':
				self::design();
				break;
			case 'migration':
				self::migration();
				break;
			case 'ai':
				self::ai();
				break;
			case 'audit':
				self::audit();
				break;
			default:
				self::overview();
				break;
		}
		echo '</div>';
	}

	/**
	 * Handle overview for the network.
	 *
	 * @return mixed
	 */
	private static function overview() {
		$health = Core::health();
		echo '<section class="tfv-nm-card"><h2>Network health</h2><p>Sites: ' . absint( $health['site_count'] ) . ' · WordPress ' . esc_html( $health['wp_version'] ) . ' · PHP ' . esc_html( $health['php_version'] ) . ' · Abilities API: ' . ( $health['abilities'] ? 'Available' : 'Unavailable' ) . '</p></section>';
		echo '<section class="tfv-nm-card"><h2>Live URL collision inventory</h2><table class="widefat striped"><thead><tr><th>Language path</th><th>Existing page</th><th>Multisite site IDs</th><th>Migration risk</th></tr></thead><tbody>';
		foreach ( $health['collisions'] as $code => $row ) {
			printf( '<tr><td>/%s/</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $code ), $row['page_id'] ? '#' . absint( $row['page_id'] ) : 'None', esc_html( implode( ', ', $row['site_ids'] ) ), $row['page_id'] ? 'Do not create a new site on this URL until manual migration.' : 'No main-site page found.' );
		}
		echo '</tbody></table><p class="description">Collision discovery is read-only. Main page ID 54 and existing tours, prices, media and bookings remain untouched.</p></section>';
	}

	/**
	 * Handle sites for the network.
	 *
	 * @return mixed
	 */
	private static function sites() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- paging only.
		$page   = max( 1, isset( $_GET['site_page'] ) ? absint( $_GET['site_page'] ) : 1 );
		$result = Core::list_sites( $page, 25 );
		echo '<section class="tfv-nm-card"><h2>Network sites</h2><table class="widefat striped"><thead><tr><th>ID</th><th>Site</th><th>Domain / path</th><th>Locale</th><th>Theme</th><th>Status</th></tr></thead><tbody>';
		foreach ( $result['sites'] as $site ) {
			printf( '<tr><td>%d</td><td><a href="%s">%s</a></td><td>%s%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', absint( $site['id'] ), esc_url( $site['url'] ), esc_html( $site['title'] ), esc_html( $site['domain'] ), esc_html( $site['path'] ), esc_html( $site['locale'] ), esc_html( $site['theme'] ), $site['deleted'] || $site['archived'] || $site['spam'] ? 'Disabled' : 'Active' );
		}
		echo '</tbody></table><p>';
		if ( $page > 1 ) {
			echo '<a href="' . esc_url( self::url( 'sites', array( 'site_page' => $page - 1 ) ) ) . '">Previous</a> '; }
		if ( $page * 25 < $result['total'] ) {
			echo '<a href="' . esc_url( self::url( 'sites', array( 'site_page' => $page + 1 ) ) ) . '">Next</a>'; }
		echo '</p></section><div class="tfv-nm-grid"><section class="tfv-nm-card"><h2>Set language</h2>';
		self::form_open( 'configure-language', 'sites' );
		self::select_site( 'payload[site_id]', 'Site' );
		self::select_language( 'payload[language]', 'Locale' );
		self::form_close();
		echo '</section><section class="tfv-nm-card"><h2>Update site title</h2>';
		self::form_open( 'update-site', 'sites' );
		self::select_site( 'payload[site_id]', 'Site' );
		self::field( 'payload[title]', 'New title', 'text', '', 'required' );
		self::form_close();
		echo '</section><section class="tfv-nm-card"><h2>Create a site</h2><p class="description">Only a missing language path without an existing page can be created. This will not migrate content.</p>';
		self::form_open( 'create-site', 'sites' );
		self::select_language( 'payload[language]', 'Language path' );
		self::field( 'payload[title]', 'Site title', 'text', 'New TFV site', 'required' );
		self::form_close();
		echo '</section><section class="tfv-nm-card"><h2>Create an independent site</h2><p>Separate from language sites. No content is copied. Search engines are discouraged by default; the URL remains accessible.</p>';
		self::form_open( 'create-site', 'sites' );
		self::field( 'payload[slug]', 'Site address', 'text', 'innovation-lab', 'required pattern="[a-z][a-z0-9-]*"' );
		self::field( 'payload[title]', 'Site title', 'text', 'TFV Innovation Lab', 'required' );
		self::select_language( 'payload[language]', 'Site locale' );
		self::field( 'payload[admin_user_id]', 'Existing administrator user ID', 'number', get_current_user_id(), 'required min="1"' );
		self::form_close();
		echo '</section></div><p>Secure user management uses WordPress core: <a href="' . esc_url( network_admin_url( 'users.php' ) ) . '">Network Users</a>. Super Admin assignments and user deletions are deliberately not exposed to AI.</p>';
	}

	/**
	 * Handle translations for the network.
	 *
	 * @return mixed
	 */
	private static function translations() {
		$groups = Links::groups();
		echo '<section class="tfv-nm-card"><h2>Translation groups</h2>';
		if ( ! $groups ) {
			echo '<p>No confirmed translation groups yet. Existing /en/, /fr/ and /hr/ pages are not network subsites.</p>'; }
		foreach ( $groups as $name => $entries ) {
			echo '<p><strong>' . esc_html( $name ) . '</strong>: ';
			foreach ( $entries as $language => $entry ) {
				echo esc_html( strtoupper( $language ) . ' #' . $entry['site_id'] . '/page ' . $entry['post_id'] ) . ' · ';
			} echo '</p>'; }
		echo '</section><section class="tfv-nm-card"><h2>Link two translated pages</h2><p>Only existing pages on matching-language network sites are accepted. Existing group mappings can be extended through the MCP API.</p>';
		self::form_open( 'link-translations', 'translations' );
		self::field( 'payload[group]', 'Translation group key', 'text', 'home', 'required' );
		foreach ( array( 0, 1 ) as $index ) {
			echo '<div class="tfv-nm-grid">';
			self::select_language( 'payload[entries][' . $index . '][language]', 'Language' );
			self::select_site( 'payload[entries][' . $index . '][site_id]', 'Network site' );
			self::field( 'payload[entries][' . $index . '][post_id]', 'Page ID', 'number', '', 'min="1" required' );
			echo '</div>';
		}
		self::form_close();
		echo '</section>';
	}

	/**
	 * Handle design for the network.
	 *
	 * @return mixed
	 */
	private static function design() {
		echo '<section class="tfv-nm-card"><h2>Design Synchronization</h2><p>One-way TFV preset and token sync. It keeps target customizations by default and requires an explicit overwrite choice. Template parts, menus and Global Styles are not silently changed.</p>';
		self::form_open( 'sync-design', 'design' );
		self::select_site( 'payload[source_site_id]', 'Source' );
		self::select_site( 'payload[target_site_id]', 'Target' );
		echo '<label><input type="checkbox" name="payload[overwrite]" value="1"> Explicitly overwrite target TFV design settings</label><p>';
		self::form_close();
		echo '</section>';

		echo '<section class="tfv-nm-card"><h2>WordPress Site Editor synchronization</h2>';
		echo '<p>Copy a saved navigation menu, a header/footer template part, or Global Styles, one resource at a time. A preview, exact confirmation and backup are mandatory. Match the active block theme on both sites.</p>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only selection for read-only inventory.
		$inventory_site = isset( $_GET['inventory_site_id'] ) ? absint( $_GET['inventory_site_id'] ) : get_main_site_id();
		echo '<form method="get" action="' . esc_url( network_admin_url( 'admin.php' ) ) . '">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="design">';
		echo '<label for="tfv-nm-source-inventory">Inspect existing site ID: </label><input id="tfv-nm-source-inventory" name="inventory_site_id" type="number" min="1" value="' . absint( $inventory_site ) . '">';
		submit_button( 'Discover resources', 'secondary', 'submit', false );
		echo '</form>';
		$inventory = Layout_Sync::inventory( $inventory_site );
		if ( is_wp_error( $inventory ) ) {
			echo '<p class="notice notice-warning">' . esc_html( $inventory->get_error_message() ) . '</p>';
		} else {
			echo '<p><strong>Active theme:</strong> ' . esc_html( $inventory['theme'] ) . '</p>';
			echo '<h3>Header and footer template parts</h3><ul>';
			foreach ( $inventory['template_parts'] as $part ) {
				echo '<li><code>' . esc_html( $part['slug'] ) . '</code> (' . esc_html( $part['area'] ) . ') ' . esc_html( $part['title'] ) . '</li>';
			}
			echo '</ul><h3>Navigation menus</h3><ul>';
			foreach ( $inventory['navigation'] as $menu ) {
				echo '<li>#' . absint( $menu['id'] ) . ': ' . esc_html( $menu['title'] ) . '</li>';
			}
			echo '</ul><p>Global Styles override: ' . ( $inventory['global_styles_id'] ? '#' . absint( $inventory['global_styles_id'] ) : 'No user override saved' ) . '</p>';
		}
		self::form_open( 'sync-layout', 'design' );
		self::field( 'payload[source_site_id]', 'Source site ID', 'number', $inventory_site, 'min="1" required' );
		self::field( 'payload[target_site_id]', 'Target site ID', 'number', '', 'min="1" required' );
		echo '<label class="tfv-nm-field"><span>Resource type</span><select name="payload[kind]">';
		echo '<option value="navigation">Navigation menu</option><option value="template-part">Header / footer template part</option><option value="global-styles">Global Styles</option></select></label>';
		self::field( 'payload[source_post_id]', 'Navigation menu post ID (for navigation only)', 'number', '', 'min="0"' );
		self::field( 'payload[slug]', 'Template part slug (for header/footer only)', 'text', '', 'autocomplete="off"' );
		echo '<label><input type="checkbox" name="payload[overwrite]" value="1"> Explicitly allow replacing an existing target Site Editor override</label><p>';
		self::form_close( 'Preview Site Editor synchronization' );
		echo '<p class="description">Sync linked pages first, navigation second, then header/footer. Target media IDs are never inferred from source IDs. Theme files and existing site URLs are never changed.</p></section>';
	}

	/**
	 * Handle migration for the network.
	 *
	 * @return mixed
	 */
	private static function migration() {
		echo '<section class="tfv-nm-card"><h2>Content Migration</h2><p>Copies one Gutenberg page and local images into a draft on another site, with new attachment IDs. No live redirects or URLs are changed.</p>';
		self::form_open( 'migrate-content', 'migration' );
		self::select_site( 'payload[source_site_id]', 'Source' );
		self::select_site( 'payload[target_site_id]', 'Target' );
		self::field( 'payload[post_id]', 'Source page ID', 'number', '', 'min="1" required' );
		self::form_close( 'Preview draft migration' );
		echo '</section><section class="tfv-nm-card"><h2>Content Synchronization</h2><p>Repeatable page-to-draft copying. Existing translated or customized target pages are protected.</p>';
		self::form_open( 'sync-content', 'migration' );
		self::select_site( 'payload[source_site_id]', 'Source' );
		self::select_site( 'payload[target_site_id]', 'Target' );
		self::field( 'payload[post_id]', 'Source page ID', 'number', '', 'min="1" required' );
		echo '<label><input type="checkbox" name="payload[overwrite]" value="1"> Explicitly overwrite an existing synced page (remains draft)</label><p>';
		self::form_close();
		echo '</section><section class="tfv-nm-card"><h2>Publish reviewed draft</h2>';
		echo '<p>Make one existing draft page public on its target site. Verify its language, translation, images, navigation and SEO first. This operation creates a rollback snapshot but does not update the homepage or menus.</p>';
		self::form_open( 'publish-page', 'migration' );
		self::select_site( 'payload[site_id]', 'Target site' );
		self::field( 'payload[post_id]', 'Existing draft page ID on target site', 'number', '', 'min="1" required' );
		self::form_close( 'Preview LIVE publication' );
		echo '</section><section class="tfv-nm-card"><h2>Find draft page IDs</h2>';
		echo '<form method="get" action="' . esc_url( network_admin_url( 'admin.php' ) ) . '">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="migration">';
		self::select_site( 'draft_site_id', 'Browse site drafts' );
		submit_button( 'List draft pages', 'secondary' );
		echo '</form>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only draft list.
		$draft_site_id = isset( $_GET['draft_site_id'] ) ? absint( $_GET['draft_site_id'] ) : 0;
		if ( $draft_site_id ) {
			$drafts = Publication::list_drafts( $draft_site_id, 1, 50 );
			if ( is_wp_error( $drafts ) ) {
				echo '<p class="notice notice-error">' . esc_html( $drafts->get_error_message() ) . '</p>';
			} else {
				echo '<p>' . esc_html( $drafts['total'] ) . ' draft pages on site #' . absint( $draft_site_id ) . ' (first 50 shown).</p>';
				echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Title</th><th>Slug</th><th>Review</th></tr></thead><tbody>';
				foreach ( $drafts['pages'] as $page ) {
					printf(
						'<tr><td>%d</td><td>%s</td><td><code>%s</code></td><td><a href="%s">Edit draft</a></td></tr>',
						absint( $page['id'] ),
						esc_html( $page['title'] ),
						esc_html( $page['slug'] ),
						esc_url( $page['edit_url'] )
					);
				}
				echo '</tbody></table>';
			}
		}
		echo '</section>';
	}

	/**
	 * Handle ai for the network.
	 *
	 * @return mixed
	 */
	private static function ai() {

		$settings = \TFV\Studio\MCP\Bridge::network_settings();
		$profile  = $settings ? $settings['profile'] : 'local';
		$modules  = $settings && isset( $settings['modules'] ) ? $settings['modules'] : array_fill_keys( array_keys( \TFV\Studio\Modules::NEEDS ), true );
		echo '<section class="tfv-nm-card"><h2>Network-wide TFV permissions</h2><p>Choose once for all existing and future sites. Local settings are preserved and return when you select per-site settings. WordPress roles, connection scopes, confirmations and editability checks still apply. Other plugins and general Easy MCP tools are not changed.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tfv_nm_form' );
		echo '<input type="hidden" name="action" value="tfv_nm_form"><input type="hidden" name="step" value="network-permissions"><input type="hidden" name="tab" value="ai">';
		echo '<label>TFV profile <select name="profile">';
		foreach ( array(
			'local' => 'Per-site settings (no network override)',
			'off'   => 'Off',
			'read'  => 'Read only',
			'build' => 'Build',
			'full'  => 'Full — all TFV abilities',
		) as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $profile, $key, false ), esc_html( $label ) );
		}
		echo '</select></label><h3>Platform modules on all sites</h3>';
		foreach ( \TFV\Studio\Modules::all() as $id => $module ) {
			printf( '<p><label><input type="checkbox" name="modules[]" value="%s" %s> %s</label></p>', esc_attr( $id ), checked( ! empty( $modules[ $id ] ), true, false ), esc_html( $module['label'] ) );
		}
		printf( '<p><label><input type="checkbox" name="network_writes" value="1" %s> Allow confirmed network AI writes</label></p>', checked( Operations::writes_enabled(), true, false ) );
		self::field( 'confirmation', 'Type SAVE NETWORK PERMISSIONS', 'text', '', 'required autocomplete="off"' );
		submit_button( 'Save permissions for the whole network' );
		echo '</form></section>';
		$enabled = Operations::writes_enabled();
		echo '<section class="tfv-nm-card"><h2>AI & MCP Permissions</h2><p>WordPress Abilities API integration through Easy MCP AI 2.4.0. Read-only tools work for authorized Super Admins. Mutations require the separate toggle below, a preview token and exact confirmation.</p><p><strong>AI write status: ' . ( $enabled ? 'Enabled' : 'Disabled' ) . '</strong></p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'tfv_nm_form' );
		echo '<input type="hidden" name="action" value="tfv_nm_form"><input type="hidden" name="step" value="toggle-ai"><input type="hidden" name="tab" value="ai">';
		if ( $enabled ) {
			echo '<input type="hidden" name="enabled" value="0">';
		} else {
			echo '<input type="hidden" name="enabled" value="1">'; }
		self::field( 'confirmation', 'Type ' . ( $enabled ? 'DISABLE AI WRITES' : 'ENABLE AI WRITES' ), 'text', '', 'required' );
		submit_button( $enabled ? 'Disable AI writes' : 'Enable AI writes', $enabled ? 'secondary' : 'primary' );
		echo '</form>';
		echo '<p>No AI tool can delete a site or user, grant Super Admin, or bulk-update plugins.</p></section>';
	}

	/**
	 * Handle audit for the network.
	 *
	 * @return mixed
	 */
	private static function audit() {
		echo '<section class="tfv-nm-card"><h2>Network audit log</h2><table class="widefat striped"><thead><tr><th>UTC time</th><th>User</th><th>Action</th><th>Result</th></tr></thead><tbody>';
		foreach ( Core::logs( 100 ) as $entry ) {
			printf( '<tr><td>%s</td><td>%d</td><td>%s</td><td>%s</td></tr>', esc_html( gmdate( 'Y-m-d H:i', $entry['timestamp'] ) ), absint( $entry['user_id'] ), esc_html( $entry['action'] ), esc_html( $entry['result'] ) );
		}
		echo '</tbody></table></section><section class="tfv-nm-card"><h2>Recovery points</h2><table class="widefat striped"><thead><tr><th>Backup ID</th><th>Action</th><th>Target</th><th>Reversible</th></tr></thead><tbody>';
		foreach ( array_reverse( Operations::backups(), true ) as $key => $entry ) {
			printf( '<tr><td><code>%s</code></td><td>%s</td><td>#%d</td><td>%s</td></tr>', esc_html( $key ), esc_html( $entry['action'] ), absint( $entry['site_id'] ), $entry['reversible'] ? 'Yes' : 'Manual recovery required' );
		}
		echo '</tbody></table></section><section class="tfv-nm-card"><h2>Rollback an operation</h2>';
		self::form_open( 'rollback-operation', 'audit' );
		self::field( 'payload[backup_id]', 'Backup ID', 'text', '', 'required' );
		self::form_close( 'Preview rollback' );
		echo '</section>';
	}

	/**
	 * Handle submit for the network.
	 *
	 * @return mixed
	 */
	public static function submit() {
		if ( ! Core::permitted( 'manage_network_options' ) ) {
			wp_die( 'Super Admin network permission required.', 403 ); }
		check_admin_referer( 'tfv_nm_form' );
		$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		$tabs = self::tabs();
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'overview';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'overview'; }
		if ( 'network-permissions' === $step ) {
			$confirmation = isset( $_POST['confirmation'] ) ? sanitize_text_field( wp_unslash( $_POST['confirmation'] ) ) : '';
			$profile      = isset( $_POST['profile'] ) ? sanitize_key( wp_unslash( $_POST['profile'] ) ) : '';
			$modules      = isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['modules'] ) ) : array();
			$result       = 'SAVE NETWORK PERMISSIONS' === $confirmation ? \TFV\Studio\MCP\Bridge::save_network_settings( $profile, $modules, ! empty( $_POST['network_writes'] ) ) : new \WP_Error( 'tfv_nm_confirm_ai', 'Type SAVE NETWORK PERMISSIONS.' );
		} elseif ( 'toggle-ai' === $step ) {
			$enabled      = ! empty( $_POST['enabled'] );
			$confirmation = isset( $_POST['confirmation'] ) ? sanitize_text_field( wp_unslash( $_POST['confirmation'] ) ) : '';
			$expected     = $enabled ? 'ENABLE AI WRITES' : 'DISABLE AI WRITES';
			$result       = $confirmation === $expected ? Operations::set_writes_enabled( $enabled ) : new \WP_Error( 'tfv_nm_confirm_ai', 'Type the exact AI write authorization phrase.' );
		} elseif ( 'preview' === $step ) {
			$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Ops::plan validates every field against a strict action-specific allowlist.
			$payload = isset( $_POST['payload'] ) && is_array( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : array();
			$result  = Operations::preview(
				array(
					'action'  => $operation,
					'payload' => $payload,
				)
			);
			if ( ! is_wp_error( $result ) ) {
				wp_safe_redirect( self::url( $tab, array( 'preview' => $result['preview_token'] ) ) );
				exit;
			}
		} elseif ( 'apply' === $step ) {
			$token        = isset( $_POST['preview_token'] ) ? sanitize_text_field( wp_unslash( $_POST['preview_token'] ) ) : '';
			$confirmation = isset( $_POST['confirmation'] ) ? sanitize_text_field( wp_unslash( $_POST['confirmation'] ) ) : '';
			$result       = Operations::execute(
				array(
					'preview_token' => $token,
					'confirmation'  => $confirmation,
				),
				'',
				true
			);
		} else {
			$result = new \WP_Error( 'tfv_nm_bad_request', 'Unknown action.' );
		}
		$notice = 'n' . strtolower( wp_generate_password( 16, false, false ) );
		set_site_transient(
			'tfv_nm_notice_' . $notice,
			array(
				'success' => ! is_wp_error( $result ),
				'text'    => is_wp_error( $result ) ? $result->get_error_message() : wp_json_encode( $result ),
			),
			90
		);
		wp_safe_redirect( self::url( $tab, array( 'notice' => $notice ) ) );
		exit;
	}
}
