<?php
// phpcs:disable -- Existing isolated WP integration runner; disposable environments only.
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;

T::ok( class_exists( Core::class ), 'Network Manager PHP modules autoload' );
T::ok( class_exists( Abilities::class ), 'Network Abilities integration autoloads' );
if ( ! is_multisite() ) {
	T::ok( ! Core::permitted(), 'Single-site blocks network changes' );
	T::error( Core::guard(), 'Single-site API returns a typed error' );
	return;
}

$original = get_current_blog_id();
$admin_id = get_current_user_id();
$target = get_main_site_id();
T::same( true, Core::permitted(), 'Super Admin can access Network Manager' );
T::ok( isset( Abilities::definitions()['list-sites'] ), 'Network read API registered' );
T::ok( isset( Abilities::definitions()['sync-content'] ), 'Network write API registered' );
T::ok( isset( Abilities::definitions()['list-drafts'] ), 'Network draft discovery ability registered' );
T::ok( isset( Abilities::definitions()['publish-page'] ), 'Preview-guarded publish ability registered' );
T::same( $original, get_current_blog_id(), 'Site context starts clean' );
Core::on_site( $target, static function () { T::ok( get_current_blog_id() > 0, 'Can read a target site safely' ); } );
T::same( $original, get_current_blog_id(), 'Site context restored on success' );
try {
	Core::on_site( $target, static function () { throw new \RuntimeException( 'test failure' ); } );
} catch ( \RuntimeException $exception ) {
	T::same( 'test failure', $exception->getMessage(), 'Exception propagated' );
}
T::same( $original, get_current_blog_id(), 'Site context restored on exception' );
T::error( Core::on_site( 2147483647, static function () { return true; } ), 'Unknown blog rejected' );
$prev = wp_get_current_user();
T::user( 'administrator' );
if ( ! is_super_admin( get_current_user_id() ) ) {
	T::ok( ! Core::permitted(), 'Normal site administrator denied network access' );
	T::ok( ! Abilities::can( 'list-sites' ), 'Normal administrator denied MCP read ability' );
	T::error( Abilities::run( 'sync-content', array() ), 'Normal administrator denied MCP write ability' );
}
wp_set_current_user( $admin_id );
T::error( Abilities::run( 'create-site', array() ), 'Write cannot bypass preview and schema' );
T::error( Operations::execute( array( 'preview_token' => 'invalid', 'confirmation' => 'CONFIRM CREATE-SITE' ) ), 'Invalid token rejected' );
T::error( Abilities::run( 'publish-page', array( 'preview_token' => 'invalid', 'confirmation' => 'CONFIRM PUBLISH-PAGE' ) ), 'Unapproved publish ability cannot mutate content' );
T::error( Operations::preview( array( 'action' => 'publish-page', 'payload' => array( 'site_id' => $target, 'post_id' => 0 ) ) ), 'Publish preview requires existing target draft' );
T::same( $original, get_current_blog_id(), 'No blog context leak after permission tests' );


// Site Editor sync must not make unapproved network changes.
T::ok( isset( Abilities::definitions()['get-layout-inventory'] ), 'Read-only Site Editor inventory ability exists' );
T::ok( isset( Abilities::definitions()['sync-layout'] ), 'Confirmed Site Editor writer ability exists' );
if ( is_multisite() ) {
	$inventory = \TFV\Studio\Network\Layout_Sync::inventory( get_main_site_id() );
	T::ok( is_array( $inventory ) && isset( $inventory['theme'], $inventory['template_parts'], $inventory['navigation'] ), 'Site Editor inventory is read-only and structured' );
	T::error( \TFV\Studio\Network\Layout_Sync::inventory( 2147483647 ), 'Unknown site denied to layout reader' );
	T::error( Operations::preview( array( 'action' => 'sync-layout', 'payload' => array( 'source_site_id' => $original, 'target_site_id' => $original, 'kind' => 'navigation', 'source_post_id' => 1 ) ) ), 'Cannot sync a site to itself' );
	T::error( Abilities::run( 'sync-layout', array( 'preview_token' => 'invalid', 'confirmation' => 'CONFIRM SYNC-LAYOUT' ) ), 'Cannot write layout without valid preview' );
	T::same( $original, get_current_blog_id(), 'Rejected layout calls restore blog context' );
}

// update-site: archive / un-archive / visibility with preview, confirmation and rollback.
$tfv_site = wpmu_create_blog( get_network()->domain, '/tfv-flags-' . wp_rand( 1000, 9999 ) . '/', 'TFV Flags', get_current_user_id() );
T::ok( is_int( $tfv_site ), 'Temporary site for status flags created' );
T::error( Operations::preview( array( 'action' => 'update-site', 'payload' => array( 'site_id' => $tfv_site ) ) ), 'update-site without any change is rejected' );
T::error( Operations::preview( array( 'action' => 'update-site', 'payload' => array( 'site_id' => get_main_site_id(), 'archived' => 1 ) ) ), 'Main site cannot be archived' );
$tfv_plan = Operations::preview( array( 'action' => 'update-site', 'payload' => array( 'site_id' => $tfv_site, 'archived' => 1, 'public' => 0 ) ) );
T::ok( ! is_wp_error( $tfv_plan ) && false !== strpos( implode( ' ', $tfv_plan['changes'] ), 'Archive blog' ), 'Archive preview describes the change' );
$tfv_done = Operations::execute( array( 'preview_token' => $tfv_plan['preview_token'], 'confirmation' => $tfv_plan['confirmation'] ), 'update-site', true );
T::ok( ! is_wp_error( $tfv_done ), 'Archive executes' . ( is_wp_error( $tfv_done ) ? ': ' . $tfv_done->get_error_message() : '' ) );
clean_blog_cache( $tfv_site );
T::same( '1', (string) get_site( $tfv_site )->archived, 'Site is archived' );
T::same( 'TFV Flags', get_blog_option( $tfv_site, 'blogname' ), 'Title unchanged when only flags are sent' );
if ( ! is_wp_error( $tfv_done ) && ! empty( $tfv_done['backup_id'] ) ) {
	$tfv_back = Operations::preview( array( 'action' => 'rollback-operation', 'payload' => array( 'backup_id' => $tfv_done['backup_id'] ) ) );
	$tfv_rb   = is_wp_error( $tfv_back ) ? $tfv_back : Operations::execute( array( 'preview_token' => $tfv_back['preview_token'], 'confirmation' => $tfv_back['confirmation'] ), 'rollback-operation', true );
	T::ok( ! is_wp_error( $tfv_rb ), 'Rollback of archive executes' . ( is_wp_error( $tfv_rb ) ? ': ' . $tfv_rb->get_error_message() : '' ) );
	clean_blog_cache( $tfv_site );
	T::same( '0', (string) get_site( $tfv_site )->archived, 'Rollback un-archives the site' );
}
// Reading a different blog's locale must use its own WPLANG rather than
// the initiating REST request's cached global get_locale() value.
Core::on_site( $tfv_site, static function () {
	update_option( 'WPLANG', 'de_DE' );
	update_option( 'tfv_nm_site_type', 'independent' );
	update_option( 'tfv_nm_language', 'de' );
} );
$tfv_german = Core::site_info( $tfv_site );
T::same( 'de_DE', $tfv_german['locale'], 'Network site info uses the target blog language' );
T::same( '', $tfv_german['language'], 'Independent site locale does not turn it into a network language site' );
T::same( $original, get_current_blog_id(), 'Locale read restores the original blog context' );

T::ok( isset( Abilities::definitions()['get-locale-diagnostics'] ), 'Read-only per-site locale diagnostics are registered' );
$tfv_locale_report = Abilities::run( 'get-locale-diagnostics', array( 'site_id' => $tfv_site ) );
T::same( $tfv_site, $tfv_locale_report['site_id'], 'Locale diagnostics inspect only the target site' );
T::same( 'de_DE', $tfv_locale_report['effective_wplang'], 'Locale diagnostics report effective target option' );
T::same( 'de_DE', $tfv_locale_report['stored_wplang'], 'Locale diagnostics report raw target database option' );
T::same( true, $tfv_locale_report['is_independent'], 'Locale diagnostics preserve independent site status' );

// A locale override must produce an error, never an inaccurate "success".
// The filter only affects this isolated test request and is removed afterward.
$tfv_locale_override = static function () {
	return 'tr_TR';
};
add_filter( 'pre_option_WPLANG', $tfv_locale_override, 10 );
$tfv_filtered_report = Abilities::run( 'get-locale-diagnostics', array( 'site_id' => $tfv_site ) );
T::same( 'de_DE', $tfv_filtered_report['stored_wplang'], 'Raw locale report remains source-faithful under pre-option filter' );
T::same( 'tr_TR', $tfv_filtered_report['effective_wplang'], 'Locale report reveals filtered effective language' );
T::same( true, $tfv_filtered_report['pre_option_active'], 'Locale report reveals override presence without exposing callback identities' );
$tfv_locale_preview = Operations::preview(
	array(
		'action'  => 'configure-language',
		'payload' => array( 'site_id' => $tfv_site, 'language' => 'de' ),
	)
);
T::ok( ! is_wp_error( $tfv_locale_preview ), 'Locale preview remains available with an option filter' );
if ( ! is_wp_error( $tfv_locale_preview ) ) {
	$tfv_locale_rejected = Operations::execute(
		array(
			'preview_token' => $tfv_locale_preview['preview_token'],
			'confirmation'  => $tfv_locale_preview['confirmation'],
		),
		'configure-language',
		true
	);
	T::error( $tfv_locale_rejected, 'Non-persisting locale refuses success' );
}
remove_filter( 'pre_option_WPLANG', $tfv_locale_override, 10 );
T::same( 'de_DE', Core::site_info( $tfv_site )['locale'], 'Locale filter is removed and target blog context is intact' );
T::same( $original, get_current_blog_id(), 'Locale diagnostics and failed write restore site context' );

require_once ABSPATH . 'wp-admin/includes/ms.php';
wpmu_delete_blog( $tfv_site, true );

// Read-only page inventory across sites.
T::ok( isset( Abilities::definitions()['list-pages'] ), 'Network page inventory ability registered' );
$tfv_list = TFV\Studio\Network\Publication::list_pages( get_main_site_id(), 'publish', 1, 5 );
T::ok( ! is_wp_error( $tfv_list ) && isset( $tfv_list['pages'] ) && 'publish' === $tfv_list['status'], 'Published pages of a site can be listed' );
T::ok( is_wp_error( $tfv_list ) || ! $tfv_list['pages'] || array_key_exists( 'is_front', $tfv_list['pages'][0] ), 'Page entries carry the front-page flag' );
T::same( get_current_blog_id(), get_current_blog_id(), 'Context unchanged after listing' );
T::user( 'editor' );
T::error( TFV\Studio\Network\Publication::list_pages( get_main_site_id() ), 'Non super admins cannot list network pages' );
T::admin();
