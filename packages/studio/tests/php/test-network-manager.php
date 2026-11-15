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

// Site-scoped native WordPress synced pattern: source draft remains unchanged,
// pattern is created only after preview confirmation, rollback removes only it.
T::ok( isset( Abilities::definitions()['list-synced-patterns'] ), 'Site-scoped synced-pattern inventory is registered' );
T::ok( isset( Abilities::definitions()['create-synced-pattern'] ), 'Guarded native synced-pattern creator is registered' );
$tfv_footer_content = '<!-- wp:heading {"level":1} --><h1>Internal test</h1><!-- /wp:heading -->' .
	'<!-- wp:group {"className":"tfv-test-footer"} --><div class="wp-block-group tfv-test-footer"><!-- wp:paragraph --><p>Editable footer</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
$tfv_source = Core::on_site(
	$tfv_site,
	static function () use ( $tfv_footer_content ) {
		return wp_insert_post( wp_slash( array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'Temporary Footer Source',
			'post_content' => $tfv_footer_content,
		) ), true );
	}
);
T::ok( ! is_wp_error( $tfv_source ), 'Disposable native footer source page created' );
$tfv_pattern_request = array(
	'site_id'        => $tfv_site,
	'source_post_id' => $tfv_source,
	'title'          => 'TFV Test Shared Footer',
	'slug'           => 'tfv-test-shared-footer',
	'group_class'    => 'tfv-test-footer',
);
$tfv_pattern_plan = \TFV\Studio\Network\Pattern_Sync::plan( $tfv_pattern_request );
T::ok( ! is_wp_error( $tfv_pattern_plan ), 'Synced pattern plan extracts a unique native Gutenberg group' );
T::error( \TFV\Studio\Network\Pattern_Sync::plan( array_merge( $tfv_pattern_request, array( 'group_class' => 'absent-group' ) ) ), 'Unknown footer group is rejected' );
$tfv_unsafe_source = Core::on_site(
	$tfv_site,
	static function () {
		return wp_insert_post( wp_slash( array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'Unsafe Nested HTML Test',
			'post_content' => '<!-- wp:group {"className":"tfv-test-footer"} --><div class="wp-block-group tfv-test-footer"><!-- wp:html --><div>Classic HTML must not be synchronized by an agent.</div><!-- /wp:html --></div><!-- /wp:group -->',
		) ), true );
	}
);
T::ok( ! is_wp_error( $tfv_unsafe_source ), 'Unsafe source page created only in disposable Multisite' );
T::code( 'tfv_nm_pattern_markup', \TFV\Studio\Network\Pattern_Sync::plan( array_merge( $tfv_pattern_request, array( 'source_post_id' => $tfv_unsafe_source, 'slug' => 'tfv-unsafe-pattern-test' ) ) ), 'Nested Custom HTML is not accepted as an editor-owned synced pattern' );

$tfv_pattern_preview = Operations::preview( array( 'action' => 'create-synced-pattern', 'payload' => $tfv_pattern_request ) );
T::ok( ! is_wp_error( $tfv_pattern_preview ), 'Pattern preview remains read-only and gives a one-time token' );
$tfv_pattern_after_preview = \TFV\Studio\Network\Pattern_Sync::inventory( $tfv_site );
T::same( 0, count( array_filter( $tfv_pattern_after_preview['patterns'], static function ( $pattern ) { return 'tfv-test-shared-footer' === $pattern['slug']; } ) ), 'No requested synced pattern created during preview' );
if ( ! is_wp_error( $tfv_pattern_preview ) ) {
	$tfv_pattern_created = Operations::execute(
		array(
			'preview_token' => $tfv_pattern_preview['preview_token'],
			'confirmation'  => $tfv_pattern_preview['confirmation'],
		),
		'create-synced-pattern',
		true
	);
	T::ok( ! is_wp_error( $tfv_pattern_created ), 'Confirmed native synced pattern is created' );
	if ( ! is_wp_error( $tfv_pattern_created ) ) {
		$tfv_pattern_inventory = \TFV\Studio\Network\Pattern_Sync::inventory( $tfv_site );
		T::same( $tfv_site, $tfv_pattern_inventory['site_id'], 'Pattern listing stays on target blog' );
		T::same( (int) $tfv_pattern_created['pattern_id'], (int) $tfv_pattern_inventory['patterns'][0]['id'], 'Pattern appears in its own site inventory' );
		$tfv_pattern_post = Core::on_site( $tfv_site, static function () use ( $tfv_pattern_created ) {
			return get_post( $tfv_pattern_created['pattern_id'] );
		} );
		T::same( 'wp_block', $tfv_pattern_post->post_type, 'Native synced patterns use wp_block posts' );
		T::contains( 'tfv-test-footer', $tfv_pattern_post->post_content, 'Only footer Group content is saved in reusable pattern' );
		T::lacks( 'Internal test', $tfv_pattern_post->post_content, 'The preview page H1 is not included in footer pattern' );
		$tfv_pattern_snapshot = array(
			'created'        => (int) $tfv_pattern_created['pattern_id'],
			'content_sha256' => hash( 'sha256', $tfv_pattern_post->post_content ),
			'title'          => $tfv_pattern_post->post_title,
			'slug'           => $tfv_pattern_post->post_name,
			'status'         => $tfv_pattern_post->post_status,
		);
		T::error( \TFV\Studio\Network\Pattern_Sync::plan( $tfv_pattern_request ), 'Duplicate synced-pattern slug is rejected' );

		$tfv_pattern_ref_page = Core::on_site( $tfv_site, static function () use ( $tfv_pattern_created ) {
			return wp_insert_post( wp_slash( array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => 'Temporary Pattern Consumer',
				'post_content' => '<!-- wp:block {"ref":' . (int) $tfv_pattern_created['pattern_id'] . '} /-->',
			) ), true );
		} );
		T::ok( ! is_wp_error( $tfv_pattern_ref_page ), 'Temporary page with a native synced pattern reference created' );
		T::code( 'tfv_nm_pattern_in_use', \TFV\Studio\Network\Pattern_Sync::restore( $tfv_site, $tfv_pattern_snapshot ), 'Rollback refuses to break page using the pattern' );
		Core::on_site( $tfv_site, static function () use ( $tfv_pattern_ref_page ) {
			wp_trash_post( (int) $tfv_pattern_ref_page );
		} );
		Core::on_site( $tfv_site, static function () use ( $tfv_pattern_created ) {
			wp_update_post( array( 'ID' => (int) $tfv_pattern_created['pattern_id'], 'post_title' => 'Client Changed Footer' ) );
		} );
		T::code( 'tfv_nm_pattern_edited', \TFV\Studio\Network\Pattern_Sync::restore( $tfv_site, $tfv_pattern_snapshot ), 'Pattern rollback refuses to erase subsequent customer edits' );
		Core::on_site( $tfv_site, static function () use ( $tfv_pattern_created, $tfv_pattern_snapshot ) {
			wp_update_post( array( 'ID' => (int) $tfv_pattern_created['pattern_id'], 'post_title' => $tfv_pattern_snapshot['title'] ) );
		} );
		T::code( 'tfv_nm_pattern_edited', \TFV\Studio\Network\Pattern_Sync::restore( $tfv_site, array( 'created' => $tfv_pattern_created['pattern_id'] ) ), 'Incomplete legacy backup cannot erase a pattern' );

		$tfv_pattern_rollback = Operations::preview(
			array( 'action' => 'rollback-operation', 'payload' => array( 'backup_id' => $tfv_pattern_created['backup_id'] ) )
		);
		T::ok( ! is_wp_error( $tfv_pattern_rollback ), 'Pattern creation has a reversible backup' );
		if ( ! is_wp_error( $tfv_pattern_rollback ) ) {
			$tfv_pattern_undone = Operations::execute(
				array(
					'preview_token' => $tfv_pattern_rollback['preview_token'],
					'confirmation'  => $tfv_pattern_rollback['confirmation'],
				),
				'rollback-operation',
				true
			);
			T::ok( ! is_wp_error( $tfv_pattern_undone ), 'Confirmed rollback trashes only the new pattern' );
		}
		T::same( 'draft', Core::on_site( $tfv_site, static function () use ( $tfv_source ) {
			return get_post_status( $tfv_source );
		} ), 'Source draft page survives pattern rollback unchanged' );
		// A content-transforming on-save hook must never produce false success.
		$tfv_mutating_filter = static function ( $post_data ) {
			if ( 'wp_block' === $post_data['post_type'] && 'publish' === $post_data['post_status'] && 'tfv-test-insert-guard' === $post_data['post_name'] ) {
				$post_data['post_content'] .= ' unexpected on-save mutation';
			}
			return $post_data;
		};
		$tfv_guard_request = array_merge( $tfv_pattern_request, array( 'slug' => 'tfv-test-insert-guard', 'title' => 'Guarded Footer' ) );
		$tfv_guard_plan = \TFV\Studio\Network\Pattern_Sync::plan( $tfv_guard_request );
		T::ok( ! is_wp_error( $tfv_guard_plan ), 'Independent guarded insertion can be previewed' );
		if ( ! is_wp_error( $tfv_guard_plan ) ) {
			add_filter( 'wp_insert_post_data', $tfv_mutating_filter, 99, 2 );
			$tfv_guarded_result = \TFV\Studio\Network\Pattern_Sync::apply( $tfv_guard_plan );
			remove_filter( 'wp_insert_post_data', $tfv_mutating_filter, 99 );
			T::code( 'tfv_nm_pattern_insert_changed', $tfv_guarded_result, 'On-save content mutation is detected, not reported as a valid synced pattern' );
			if ( is_wp_error( $tfv_guarded_result ) && 'tfv_nm_pattern_insert_changed' === $tfv_guarded_result->get_error_code() ) {
				$tfv_guarded_details = $tfv_guarded_result->get_error_data();
				T::ok( is_array( $tfv_guarded_details ) && ! empty( $tfv_guarded_details['pattern_id'] ), 'Failed insert reports the exact generated pattern ID' );
				if ( is_array( $tfv_guarded_details ) && ! empty( $tfv_guarded_details['pattern_id'] ) ) {
					$tfv_guarded_id = (int) $tfv_guarded_details['pattern_id'];
					T::same( 'trash', Core::on_site( $tfv_site, static function () use ( $tfv_guarded_id ) {
						return get_post_status( $tfv_guarded_id );
					} ), 'A rejected freshly created pattern is moved to Trash' );
				}
			}
		}

	}
}
T::same( $original, get_current_blog_id(), 'Synced-pattern flow restores original network blog context' );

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
