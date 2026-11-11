<?php
/**
 * Lightweight audit log for AI/ability-triggered changes.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Stores the last entries in a non-autoloaded per-site option. This is an
 * operational trail for site owners ("what did the assistant change?"), not
 * a tamper-proof security log.
 */
final class Audit_Log {

	const OPTION = 'tfv_studio_audit_log';
	const LIMIT  = 200;

	/**
	 * Adds an entry.
	 *
	 * @param string $action  Machine-readable action, e.g. ability name.
	 * @param string $summary Human-readable summary.
	 * @param array  $context Small scalar context (IDs, slugs).
	 */
	public static function add( $action, $summary, $context = array() ) {
		if ( ! Settings::get( 'audit_log' ) ) {
			return;
		}
		$log = get_option( self::OPTION, array() );
		$log = is_array( $log ) ? $log : array();

		$clean = array();
		foreach ( (array) $context as $key => $value ) {
			if ( is_scalar( $value ) ) {
				$clean[ sanitize_key( $key ) ] = is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, 200 ) : $value;
			}
		}
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'user'    => get_current_user_id(),
				'action'  => sanitize_text_field( $action ),
				'summary' => mb_substr( sanitize_text_field( $summary ), 0, 300 ),
				'context' => $clean,
			)
		);
		update_option( self::OPTION, array_slice( $log, 0, self::LIMIT ), false );
	}

	/**
	 * Returns the most recent entries.
	 *
	 * @param int $limit Max entries.
	 * @return array
	 */
	public static function recent( $limit = 50 ) {
		$log = get_option( self::OPTION, array() );
		return is_array( $log ) ? array_slice( $log, 0, max( 1, (int) $limit ) ) : array();
	}

	/**
	 * Deletes all entries.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}
}
