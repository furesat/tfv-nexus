<?php
// phpcs:disable -- Integration test: read and update Global Styles of any network site.
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;

$defs = Abilities::definitions();
T::ok( ! empty( $defs['get-global-styles']['readonly'] ) && isset( $defs['update-global-styles'] ), 'Global Styles tools registered' );
if ( ! is_multisite() ) {
	echo "  (multisite part skipped)\n";
	return;
}
$ai = static function ( $action, $payload ) {
	$preview = Abilities::run( 'get-sync-preview', array( 'action' => $action, 'payload' => $payload ) );
	return is_wp_error( $preview ) ? $preview : Abilities::run( $action, array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
};
$writes_before = get_site_option( Operations::WRITE_OPTION, false );
update_site_option( Operations::WRITE_OPTION, true );
$blog = wpmu_create_blog( get_network()->domain, '/tfv-gs-' . wp_rand( 1000, 9999 ) . '/', 'GS', get_current_user_id() );
register_shutdown_function( static function () use ( $blog, $writes_before ) {
	update_site_option( Operations::WRITE_OPTION, $writes_before );
	require_once ABSPATH . 'wp-admin/includes/ms.php';
	if ( get_site( $blog ) ) {
		wpmu_delete_blog( $blog, true );
	}
} );
$is_block = Core::on_site( $blog, static function () { return wp_is_block_theme(); } );
if ( ! $is_block ) {
	echo "  (skipped: new sites do not use a block theme here)\n";
	return;
}
// Seed the site's CSS like a hand-built site.
$seed = Core::on_site( $blog, static function () {
	$data = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );
	wp_update_post( wp_slash( array( 'ID' => $data['ID'], 'post_content' => wp_json_encode( array( 'version' => 3, 'isGlobalStylesUserThemeJSON' => true, 'settings' => array( 'color' => array( 'palette' => array( 'custom' => array( array( 'slug' => 'keep', 'name' => 'Keep', 'color' => '#111111' ) ) ) ) ), 'styles' => array( 'css' => '.x{color:#061e31!important}' ) ) ) ) ) );
	wp_clean_theme_json_cache();
	return $data['ID'];
} );
$read = Abilities::run( 'get-global-styles', array( 'site_id' => $blog ) );
T::ok( is_array( $read ) && '.x{color:#061e31!important}' === $read['css'] && 1 === $read['css_important'], 'Reads the CSS of another site' );
$new = '.x{color:var(--wp--preset--color--brand)}';
$done = $ai( 'update-global-styles', array( 'site_id' => $blog, 'css' => $new, 'expected_css_hash' => $read['css_hash'], 'palette_add' => array( array( 'slug' => 'brand', 'name' => 'Brand', 'color' => '#061e31' ) ) ) );
T::ok( is_array( $done ) && 0 === $done['css_important'] && $done['backup_id'], 'CSS and palette updated' . ( is_wp_error( $done ) ? ': ' . $done->get_error_message() : '' ) );
$after = Core::on_site( $blog, static function () {
	$palette = wp_get_global_settings( array( 'color', 'palette', 'custom' ) );
	return array(
		'css'     => wp_get_global_styles_custom_css(),
		'slugs'   => wp_list_pluck( (array) $palette, 'slug' ),
		'sheet'   => wp_get_global_stylesheet( array( 'variables' ) ),
	);
} );
T::ok( false !== strpos( $after['css'], 'var(--wp--preset--color--brand)' ), 'Site renders the new CSS' );
T::ok( in_array( 'brand', $after['slugs'], true ) && in_array( 'keep', $after['slugs'], true ), 'Palette color added, existing ones kept' );
T::ok( false !== strpos( $after['sheet'], '--wp--preset--color--brand: #061e31' ), 'Palette variable available to the CSS' );
T::error( $ai( 'update-global-styles', array( 'site_id' => $blog, 'css' => '.y{}', 'expected_css_hash' => $read['css_hash'] ) ), 'Stale hash refused' );
T::error( $ai( 'update-global-styles', array( 'site_id' => $blog, 'css' => '</style><script>x</script>' ) ), 'Closing style tag refused' );
$undo = $ai( 'rollback-operation', array( 'backup_id' => $done['backup_id'] ) );
$back = Abilities::run( 'get-global-styles', array( 'site_id' => $blog ) );
T::ok( is_array( $undo ) && '.x{color:#061e31!important}' === $back['css'], 'Rollback restores the previous CSS' );
T::same( get_main_site_id(), get_current_blog_id(), 'Site context restored' );

// Palettes stored as a plain list (how sites copied by the network store them).
Core::on_site( $blog, static function () {
	$data = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );
	wp_update_post( wp_slash( array( 'ID' => $data['ID'], 'post_content' => wp_json_encode( array( 'version' => 3, 'isGlobalStylesUserThemeJSON' => true, 'settings' => array( 'color' => array( 'palette' => array( array( 'slug' => 'keep', 'name' => 'Keep', 'color' => '#111111' ) ) ) ) ) ) ) ) );
	wp_clean_theme_json_cache();
} );
$flat = $ai( 'update-global-styles', array( 'site_id' => $blog, 'palette_add' => array( array( 'slug' => 'brand', 'name' => 'Brand', 'color' => '#061e31' ), array( 'slug' => 'keep', 'name' => 'Keep', 'color' => '#222222' ) ) ) );
$after = Core::on_site( $blog, static function () {
	$post = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme() );
	$json = json_decode( get_post( $post['ID'] )->post_content, true );
	return array( 'raw' => $json['settings']['color']['palette'], 'slugs' => wp_list_pluck( (array) wp_get_global_settings( array( 'color', 'palette', 'custom' ) ), 'color', 'slug' ) );
} );
T::ok( is_array( $flat ) && isset( $after['raw'][0] ) && 2 === count( $after['raw'] ), 'Flat palette list stays a flat list' );
T::same( array( 'keep' => '#222222', 'brand' => '#061e31' ), $after['slugs'], 'Flat palette: existing color updated, new color added, both active' );
