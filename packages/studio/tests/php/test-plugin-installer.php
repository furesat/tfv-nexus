<?php
/**
 * Non-destructive security regression tests for the bundled Studio updater.
 * A disposable Multisite performs the full deploy integration test separately.
 * @package TFV\Studio
 */
// phpcs:disable -- Test runner uses no PHPUnit and runs only on disposable WP.
use TFV\Studio\Network\Plugin_Installer;

T::ok( class_exists( Plugin_Installer::class ), 'Bundled Studio installer autoloads' );
T::same(
	is_multisite() && is_super_admin() && current_user_can( 'manage_network_plugins' ) && current_user_can( 'install_plugins' ) && current_user_can( 'update_plugins' )
		&& ( ! \TFV\Studio\Native\Engine::enabled() || \TFV\Studio\Native\Policy::site_allowed( get_main_site_id() ) ),
	(bool) Plugin_Installer::permitted(),
	'Only network superadmins with installer capabilities may deploy'
);
$valid = array(
	'url' => 'https://tfvtech.art/wp-content/uploads/tfv-dynamic-studio.zip',
	'sha256' => str_repeat( 'a', 64 ),
	'expected_version' => '9.99.99',
);
T::error( Plugin_Installer::validate_input( array_merge( $valid, array( 'url' => 'http://tfvtech.art/wp-content/uploads/studio.zip' ) ) ), 'Updater rejects non-HTTPS packages' );
T::error( Plugin_Installer::validate_input( array_merge( $valid, array( 'url' => 'https://localhost/internal.zip' ) ) ), 'Updater denies private host / SSRF entry point' );
T::error( Plugin_Installer::validate_input( array_merge( $valid, array( 'url' => 'https://tfvtech.art:8443/wp-content/uploads/studio.zip' ) ) ), 'Updater denies custom ports' );
T::error( Plugin_Installer::validate_input( array_merge( $valid, array( 'sha256' => 'not-a-digest' ) ) ), 'Updater requires an exact SHA-256 digest' );
T::error( Plugin_Installer::validate_input( array_merge( $valid, array( 'expected_version' => '../../etc/passwd' ) ) ), 'Updater rejects unsafe versions' );
T::error( Plugin_Installer::install( array( 'force' => false ) ), 'Updater cannot install without a preview token and confirmation' );
if ( function_exists( 'wp_get_ability' ) ) {
	T::ok( null !== wp_get_ability( 'tfv-nexus-deploy/preview' ), 'Bundled MCP preview ability is registered' );
	T::ok( null !== wp_get_ability( 'tfv-nexus-deploy/install-plugin' ), 'Bundled MCP installation ability is registered' );
}
