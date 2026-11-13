<?php
// phpcs:disable
use TFV\Studio\Design_System;
use TFV\Studio\Settings;

if ( ! is_multisite() ) {
	echo "  (skipped: not a Multisite installation – run against a Multisite dev site to execute)\n";
	return;
}

$main = get_current_blog_id();
$site = wpmu_create_blog( get_network()->domain, '/tfv-test-' . wp_rand( 1000, 9999 ) . '/', 'TFV Test Site', get_current_user_id() );
T::ok( is_int( $site ), 'second site created' );

Design_System::apply_preset( 'alpine-luxury' );
$main_settings                = Settings::all();
$main_settings['collections'] = array( 'tfv_tour' );
update_option( Settings::OPTION, $main_settings );
$tour = wp_insert_post( array( 'post_type' => 'tfv_tour', 'post_status' => 'publish', 'post_title' => 'Nur auf Seite 1' ) );

switch_to_blog( $site );
T::same( 'classic-heritage', Design_System::state()['preset'], 'a new site starts with the default preset, not the main site\'s' );
T::same( Settings::defaults()['collections'], Settings::all()['collections'], 'settings are per site' );
T::same( 0, count( get_posts( array( 'post_type' => 'tfv_tour', 'post_status' => 'any', 'fields' => 'ids' ) ) ), 'collection entries do not leak across sites' );
Design_System::apply_preset( 'modern-minimal' );
restore_current_blog();

T::same( 'alpine-luxury', Design_System::state()['preset'], 'changing one site\'s design leaves other sites untouched' );
T::same( $main, get_current_blog_id(), 'context is restored' );

wp_delete_post( $tour, true );
Design_System::rollback();
require_once ABSPATH . 'wp-admin/includes/ms.php';
wpmu_delete_blog( $site, true );
