<?php
/**
 * Integration test runner.
 *
 * Runs inside a real WordPress installation (no PHPUnit required):
 *
 *     WP_ROOT=/path/to/wordpress php tests/php/run.php
 *
 * The plugin must be active in that installation. Tests create and delete
 * their own content; use a disposable development site only.
 *
 * @package TFV\Studio
 */

// phpcs:disable -- test tooling, not shipped with the plugin.

$root = getenv( 'WP_ROOT' );
if ( ! $root || ! is_readable( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set WP_ROOT to a WordPress development installation.\n" );
	exit( 2 );
}
$_SERVER['HTTP_HOST']   = getenv( 'WP_HOST' ) ?: 'localhost:8881';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require $root . '/wp-load.php';

if ( ! class_exists( 'TFV\\Studio\\Plugin' ) ) {
	fwrite( STDERR, "TFV Dynamic Studio is not active in this installation.\n" );
	exit( 2 );
}

final class T {
	public static $pass = 0;
	public static $fail = array();
	public static $current = '';

	public static function ok( $condition, $message ) {
		if ( $condition ) {
			++self::$pass;
		} else {
			self::$fail[] = self::$current . ': ' . $message;
			echo "  ✗ $message\n";
		}
	}
	public static function same( $expected, $actual, $message ) {
		self::ok( $expected === $actual, $message . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' );
	}
	public static function contains( $needle, $haystack, $message ) {
		self::ok( false !== strpos( (string) $haystack, $needle ), $message . " (missing: $needle)" );
	}
	public static function lacks( $needle, $haystack, $message ) {
		self::ok( false === strpos( (string) $haystack, $needle ), $message . " (found: $needle)" );
	}
	public static function code( $code, $value, $message ) {
		self::ok( is_wp_error( $value ) && $code === $value->get_error_code(), $message . ' (got ' . ( is_wp_error( $value ) ? $value->get_error_code() : 'no error' ) . ')' );
	}
	public static function page( $content ) {
		return wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Platform test ' . wp_generate_password( 6, false ), 'post_content' => $content ) );
	}
	public static function error( $value, $message ) {
		self::ok( is_wp_error( $value ), $message );
	}
	public static function user( $role ) {
		$login = 'tfv_test_' . $role;
		$user  = get_user_by( 'login', $login );
		$id    = $user ? $user->ID : wp_insert_user( array( 'user_login' => $login, 'user_pass' => wp_generate_password(), 'role' => $role, 'user_email' => $login . '@example.com' ) );
		// On Multisite a user from an earlier run may exist network-wide without a role on this site.
		$object = get_userdata( $id );
		if ( ! in_array( $role, (array) $object->roles, true ) ) {
			if ( is_multisite() ) {
				add_user_to_blog( get_current_blog_id(), $id, $role );
			} else {
				$object->set_role( $role );
			}
		}
		wp_set_current_user( $id );
		return $id;
	}
	public static function admin() {
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		wp_set_current_user( (int) $admins[0] );
		return (int) $admins[0];
	}
}

$only  = isset( $argv[1] ) ? $argv[1] : '';
$files = glob( __DIR__ . '/test-*.php' );
sort( $files );
foreach ( $files as $file ) {
	if ( $only && false === strpos( $file, $only ) ) {
		continue;
	}
	T::$current = basename( $file, '.php' );
	echo T::$current . "\n";
	T::admin();
	require $file;
}

foreach ( get_users( array( 'search' => 'tfv_test_*', 'fields' => 'ID', 'blog_id' => 0 ) ) as $id ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	if ( is_multisite() ) {
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		wpmu_delete_user( $id );
	} else {
		wp_delete_user( $id );
	}
}

echo "\n" . T::$pass . ' assertions passed, ' . count( T::$fail ) . " failed\n";
foreach ( T::$fail as $failure ) {
	echo "  FAILED $failure\n";
}
exit( T::$fail ? 1 : 0 );
