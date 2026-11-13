<?php
// phpcs:disable -- Real WordPress integration coverage for independent sites and central policy.
use TFV\Studio\Network\Operations;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Site_Creation;
use TFV\Studio\MCP\Bridge;
use TFV\Studio\Modules;

( static function () {
	if ( ! is_multisite() ) {
		T::error( Bridge::save_network_settings( 'full', array(), true ), 'Single site cannot save a network policy' );
		return;
	}
	$actor = T::admin();
	if ( ! is_super_admin() ) {
		echo "  (Super Admin required: network tests skipped)\n";
		return;
	}
	$original = get_current_blog_id();
	$network_before = get_site_option( Bridge::NETWORK_OPTION, null );
	$writes_before = Operations::writes_enabled();
	delete_site_option( Bridge::NETWORK_OPTION );
	$local_before = array( get_option( Bridge::PROFILE_OPTION ), get_option( Bridge::ENABLED_OPTION ), get_option( Modules::OPTION ) );
	$main_content = get_option( 'blogname' );
	$site = 0;
	$user = wp_insert_user( array( 'user_login' => 'tfv_independent_' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password(), 'user_email' => 'independent-' . time() . '@example.test' ) );
	$membership_before = is_user_member_of_blog( $user, $original );
	$roles_before = get_userdata( $user )->roles;
	$slug = 'lab-' . strtolower( wp_generate_password( 8, false ) );
	$input = array( 'slug' => $slug, 'title' => 'Innovation Lab Test', 'language' => 'en', 'admin_user_id' => (int) $user );
	try {
		T::ok( ! is_wp_error( $user ), 'Existing user fixture created' );
		$plan = Site_Creation::plan( $input );
		T::ok( ! is_wp_error( $plan ), 'Independent site plan accepted' );
		T::same( $plan, Site_Creation::plan( $plan ), 'Plan survives execute-time normalization' );
		foreach ( array( 'en', 'wp-admin', '../unsafe', 'nested/path', 'UPPER', 'encoded%2fpath' ) as $bad ) {
			T::error( Site_Creation::plan( array_merge( $input, array( 'slug' => $bad ) ) ), 'Unsafe or language path rejected: ' . $bad );
		}
		$collision = wp_insert_post( array( 'post_title' => 'Existing content', 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish' ) );
		T::error( Site_Creation::plan( $input ), 'Existing main-site page is protected' );
		wp_delete_post( $collision, true );
		$count = get_sites( array( 'count' => true ) );
		$preview = Operations::preview( array( 'action' => 'create-site', 'payload' => $input ) );
		T::same( $count, get_sites( array( 'count' => true ) ), 'Preview does not create a site' );
		$args = array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] );
		Operations::set_writes_enabled( false );
		T::error( Operations::execute( $args, 'create-site' ), 'Network write permission is enforced' );
		Operations::set_writes_enabled( true );
		T::error( Operations::execute( array_merge( $args, array( 'confirmation' => 'WRONG' ) ), 'create-site' ), 'Exact confirmation required' );
		$was_installing = wp_installing();
		$result = Operations::execute( $args, 'create-site' );
		T::same( $was_installing, wp_installing(), 'Core installation mode is restored before notices and backups' );
		T::ok( ! is_wp_error( $result ), 'Confirmed creation succeeds: ' . ( is_wp_error( $result ) ? $result->get_error_message() : '' ) );
		if ( is_wp_error( $result ) ) {
			return;
		}
		$site = $result['site_id'];
		T::same( (int) $user, $result['admin_user_id'], 'Receipt identifies selected administrator' );
		T::same( 'administrator', Core::on_site( $site, static function () use ( $user ) { return get_userdata( $user )->roles[0]; } ), 'Selected user is administrator on new site' );
		T::same( $membership_before, is_user_member_of_blog( $user, $original ), 'Original site membership unchanged' );
		T::same( $roles_before, get_userdata( $user )->roles, 'Original site roles unchanged' );
		T::ok( ! is_super_admin( $user ), 'No Super Admin grant' );
		T::same( '', Core::language( $site ), 'Independent site stays outside language map' );
		T::same( 0, (int) get_site( $site )->public, 'Network visibility defaults to zero' );
		T::same( 0, (int) get_blog_option( $site, 'blog_public' ), 'Site visibility agrees with network status' );
		T::same( $main_content, get_option( 'blogname' ), 'Main-site content unchanged' );
		T::same( $original, get_current_blog_id(), 'Blog context restored' );
		T::error( Operations::execute( $args, 'create-site' ), 'Used token rejected' );
		T::error( Site_Creation::plan( $input ), 'Duplicate address rejected' );
		$modules = array_keys( Modules::NEEDS );
		T::ok( ! is_wp_error( Bridge::save_network_settings( 'full', $modules, true ) ), 'Central policy saved' );
		T::same( 'full', Bridge::profile(), 'Main site inherits full profile' );
		T::same( 'network', Bridge::status()['profile_source'], 'Status identifies network ownership' );
		T::same( 'full', Core::on_site( $site, static function () { return Bridge::profile(); } ), 'New site inherits central profile' );
		T::ok( Core::on_site( $site, static function () { return in_array( 'tfv-network/create-site', Bridge::enabled(), true ); } ), 'New site exposes selected TFV tools through Easy MCP' );
		T::error( Bridge::apply_profile( 'off' ), 'Local profile cannot override network policy' );
		Bridge::save_network_settings( 'read', $modules, false );
		T::ok( ! in_array( 'tfv-network/create-site', Bridge::enabled(), true ), 'Read profile closes creation tool exposure' );
		T::ok( ! Operations::writes_enabled(), 'Central form controls network write switch' );
		Bridge::save_network_settings( 'full', array( 'block-tree' ), false );
		T::ok( ! in_array( 'tfv-studio/get-status', Bridge::enabled(), true ), 'Disabled MCP bridge exposes no TFV tools even with full profile' );
		Bridge::save_network_settings( 'off', array(), false );
		T::ok( ! Modules::active( 'block-tree' ), 'Central module switches apply' );
		wp_set_current_user( $user );
		T::error( Bridge::save_network_settings( 'full', $modules, true ), 'Ordinary site administrator cannot change network policy' );
		T::error( Site_Creation::plan( $input ), 'Ordinary site administrator cannot create network sites' );
		wp_set_current_user( $actor );
		Bridge::save_network_settings( 'local', $modules, $writes_before );
		T::same( $local_before, array( get_option( Bridge::PROFILE_OPTION ), get_option( Bridge::ENABLED_OPTION ), get_option( Modules::OPTION ) ), 'Releasing central policy restores original local settings exactly' );
	} finally {
		wp_set_current_user( $actor );
		if ( null === $network_before ) {
			delete_site_option( Bridge::NETWORK_OPTION );
		} else {
			update_site_option( Bridge::NETWORK_OPTION, $network_before );
		}
		Operations::set_writes_enabled( $writes_before );
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		if ( $site ) {
			wpmu_delete_blog( $site, true );
		}
		if ( ! is_wp_error( $user ) ) {
			wpmu_delete_user( $user );
		}
	}
} )();
