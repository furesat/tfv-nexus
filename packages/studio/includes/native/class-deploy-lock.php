<?php
/**
 * Atomic network deployment lock; stale locks require owner review.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** Deploy Lock module. */
final class Deploy_Lock {
	/**
	 * Module state.
	 *
	 * @var mixed
	 */
	private static $owner;
	/**
	 * Acquire an atomic network deployment lock without stale takeover.
	 *
	 * @return mixed
	 */
	public static function acquire() {
		global $wpdb;
		$table = $wpdb->get_blog_prefix( get_main_site_id() ) . 'options';
		$key   = 'tfv_native_deploy_lock_' . get_current_network_id();
		$value = wp_json_encode(
			array(
				'owner' => bin2hex( random_bytes( 24 ) ),
				'actor' => get_current_user_id(),
				'at'    => time(),
			)
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Owner-scoped plugin tables; prepared values; fresh reads/CAS required for isolation.
		$ok = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (option_name, option_value, autoload) VALUES (%s,%s,'no')", $key, $value ) );
		if ( 1 !== $ok ) {
			return false; }
		self::$owner = array( $table, $key, $value );
		return true;
	}
	/**
	 * Release only the deployment lock owned by this process.
	 *
	 * @return mixed
	 */
	public static function release() {
		if ( ! self::$owner ) {
			return; }
		global $wpdb;
		list( $table, $key, $value ) = self::$owner;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Owner-scoped plugin tables; prepared values; fresh reads/CAS required for isolation.
		$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE option_name=%s AND option_value=%s", $key, $value ) );
		self::$owner = null;
	}
}
