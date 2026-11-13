<?php
/**
 * Per-site settings.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * All settings live in regular (per-site) options, so every site in a
 * Multisite network has its own configuration and nothing leaks across sites.
 */
final class Settings {

	const OPTION = 'tfv_studio_settings';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'collections'        => array( 'tfv_room', 'tfv_offer', 'tfv_experience', 'tfv_tour', 'tfv_destination', 'tfv_vehicle' ),
			'currency_symbol'    => '€',
			'currency_position'  => 'after',
			'price_decimals'     => 0,
			'inquiry_recipient'  => '',
			'append_details'     => true,
			'animations_enabled' => true,
			'audit_log'          => true,
			'lock_patterns'      => false,
			'page_transition'    => '',
			'page_transition_ms' => 350,
			'cursor'             => '',
		);
	}

	/**
	 * Registers the option so it is validated wherever it is saved.
	 */
	public static function register() {
		register_setting(
			'tfv_studio',
			self::OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Returns all settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), $stored );
	}

	/**
	 * Returns one setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Sanitizes the settings array.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$out      = array();

		$known              = array_keys( Collections::definitions() );
		$requested          = isset( $input['collections'] ) && is_array( $input['collections'] ) ? $input['collections'] : array();
		$out['collections'] = array_values( array_intersect( $known, array_map( 'sanitize_key', $requested ) ) );

		$symbol                   = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : $defaults['currency_symbol'];
		$out['currency_symbol']   = '' === $symbol ? $defaults['currency_symbol'] : mb_substr( $symbol, 0, 8 );
		$out['currency_position'] = isset( $input['currency_position'] ) && 'before' === $input['currency_position'] ? 'before' : 'after';
		$out['price_decimals']    = isset( $input['price_decimals'] ) ? min( 2, max( 0, (int) $input['price_decimals'] ) ) : 0;

		$recipient                = isset( $input['inquiry_recipient'] ) ? sanitize_email( $input['inquiry_recipient'] ) : '';
		$out['inquiry_recipient'] = is_email( $recipient ) ? $recipient : '';

		foreach ( array( 'append_details', 'animations_enabled', 'audit_log', 'lock_patterns' ) as $flag ) {
			$out[ $flag ] = ! empty( $input[ $flag ] );
		}

		$out['page_transition']    = isset( $input['page_transition'] ) && in_array( $input['page_transition'], array( 'fade', 'slide', 'zoom' ), true ) ? $input['page_transition'] : '';
		$out['page_transition_ms'] = isset( $input['page_transition_ms'] ) ? min( 1000, max( 150, (int) $input['page_transition_ms'] ) ) : 350;

		$out['cursor'] = isset( $input['cursor'] ) && in_array( $input['cursor'], array( 'dot', 'ring' ), true ) ? $input['cursor'] : '';

		return $out;
	}
}
