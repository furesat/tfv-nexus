<?php
/**
 * Inquiry form handling.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Receives inquiry form submissions and e-mails them to the site owner.
 *
 * Privacy by design: submissions are not stored in the database. Spam
 * protection uses a honeypot, a minimum fill time and a per-IP rate limit
 * (IP addresses are only kept as salted hashes in short-lived transients).
 * The recipient always comes from the site settings, never from the request.
 */
final class Inquiry {

	const RATE_LIMIT  = 5;
	const RATE_WINDOW = 600;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
		add_action( 'admin_post_nopriv_tfv_inquiry', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_post_tfv_inquiry', array( __CLASS__, 'handle_post' ) );
		add_action( 'init', array( __CLASS__, 'register_modules' ), 9 );
	}

	/**
	 * Registers the Interactivity API script modules used by blocks.
	 */
	public static function register_modules() {
		if ( ! function_exists( 'wp_register_script_module' ) ) {
			return;
		}
		foreach ( array( 'slider', 'gallery', 'inquiry' ) as $module ) {
			$asset_file = TFV_STUDIO_DIR . 'build/modules/' . $module . '.asset.php';
			if ( ! is_readable( $asset_file ) ) {
				continue;
			}
			$asset = require $asset_file;
			wp_register_script_module(
				'@tfv-studio/' . $module,
				TFV_STUDIO_URL . 'build/modules/' . $module . '.js',
				isset( $asset['dependencies'] ) ? $asset['dependencies'] : array( '@wordpress/interactivity' ),
				$asset['version']
			);
		}
	}

	/**
	 * Default field labels.
	 *
	 * @return array
	 */
	public static function default_labels() {
		return array(
			'name'     => __( 'Name', 'tfv-dynamic-studio' ),
			'email'    => __( 'E-mail', 'tfv-dynamic-studio' ),
			'phone'    => __( 'Phone', 'tfv-dynamic-studio' ),
			'guests'   => __( 'Number of guests', 'tfv-dynamic-studio' ),
			'dateFrom' => __( 'From', 'tfv-dynamic-studio' ),
			'dateTo'   => __( 'To', 'tfv-dynamic-studio' ),
			'message'  => __( 'Your message', 'tfv-dynamic-studio' ),
			'submit'   => __( 'Send inquiry', 'tfv-dynamic-studio' ),
		);
	}

	/**
	 * Registers the public REST route.
	 */
	public static function register_route() {
		register_rest_route(
			'tfv-studio/v1',
			'/inquiry',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_rest' ),
				// Public by design (contact form). Abuse is limited in process().
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * REST handler.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function handle_rest( $request ) {
		$result = self::process( $request->get_body_params(), true );
		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $result->get_error_message(),
				),
				$status
			);
		}
		return new \WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * No-JavaScript fallback handler (admin-post.php).
	 */
	public static function handle_post() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- public contact form; nonces break on cached pages. Protected by honeypot + rate limit.
		$result   = self::process( wp_unslash( $_POST ), false );
		$referer  = wp_get_referer();
		$redirect = add_query_arg( 'tfv_inquiry', is_wp_error( $result ) ? 'error' : 'sent', $referer ? $referer : home_url( '/' ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Hash identifying the client for rate limiting (no raw IP is stored).
	 *
	 * @return string
	 */
	private static function client_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'tfv_inq_' . substr( wp_hash( $ip . '|' . gmdate( 'Y-m-d' ) ), 0, 20 );
	}

	/**
	 * Validates and sends a submission.
	 *
	 * @param array $data    Raw (unslashed) form data.
	 * @param bool  $from_js Whether the request came from the script (carries timing).
	 * @return true|\WP_Error
	 */
	public static function process( $data, $from_js ) {
		$data = is_array( $data ) ? $data : array();
		$text = static function ( $key, $max = 200 ) use ( $data ) {
			return isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? mb_substr( sanitize_text_field( (string) $data[ $key ] ), 0, $max ) : '';
		};

		// Honeypot: pretend success so bots learn nothing.
		if ( '' !== $text( 'tfv_website' ) ) {
			return true;
		}
		// Humans need more than two seconds to fill the form.
		if ( $from_js && ( ! isset( $data['tfv_elapsed'] ) || (int) $data['tfv_elapsed'] < 2000 ) ) {
			return new \WP_Error( 'tfv_too_fast', __( 'Please take a moment to complete the form and try again.', 'tfv-dynamic-studio' ), array( 'status' => 429 ) );
		}

		$key   = self::client_key();
		$count = (int) get_transient( $key );
		if ( $count >= self::RATE_LIMIT ) {
			return new \WP_Error( 'tfv_rate_limited', __( 'Too many inquiries in a short time. Please try again later.', 'tfv-dynamic-studio' ), array( 'status' => 429 ) );
		}

		$name    = $text( 'tfv_name', 120 );
		$email   = isset( $data['tfv_email'] ) && is_scalar( $data['tfv_email'] ) ? sanitize_email( (string) $data['tfv_email'] ) : '';
		$message = isset( $data['tfv_message'] ) && is_scalar( $data['tfv_message'] ) ? mb_substr( sanitize_textarea_field( (string) $data['tfv_message'] ), 0, 5000 ) : '';

		if ( '' === $name || ! is_email( $email ) || '' === trim( $message ) ) {
			return new \WP_Error( 'tfv_invalid', __( 'Please fill in your name, a valid e-mail address and a message.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		if ( empty( $data['tfv_consent'] ) ) {
			return new \WP_Error( 'tfv_consent', __( 'Please confirm the privacy notice.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}

		$date = static function ( $key ) use ( $text ) {
			$value = $text( $key, 10 );
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
		};

		$fields = array(
			__( 'Name', 'tfv-dynamic-studio' )             => $name,
			__( 'E-mail', 'tfv-dynamic-studio' )           => $email,
			__( 'Phone', 'tfv-dynamic-studio' )            => $text( 'tfv_phone', 40 ),
			__( 'Number of guests', 'tfv-dynamic-studio' ) => isset( $data['tfv_guests'] ) && is_numeric( $data['tfv_guests'] ) ? (string) min( 99, max( 1, (int) $data['tfv_guests'] ) ) : '',
			__( 'From', 'tfv-dynamic-studio' )             => $date( 'tfv_date_from' ),
			__( 'To', 'tfv-dynamic-studio' )               => $date( 'tfv_date_to' ),
			__( 'Interest', 'tfv-dynamic-studio' )         => $text( 'tfv_interest', 200 ),
		);

		$form_name = $text( 'tfv_form', 80 );
		$page_id   = isset( $data['tfv_page'] ) ? absint( $data['tfv_page'] ) : 0;
		$body      = '';
		foreach ( $fields as $label => $value ) {
			if ( '' !== $value ) {
				$body .= $label . ': ' . $value . "\n";
			}
		}
		$body .= "\n" . __( 'Message', 'tfv-dynamic-studio' ) . ":\n" . $message . "\n";
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			$body .= "\n" . __( 'Sent from', 'tfv-dynamic-studio' ) . ': ' . get_permalink( $page_id ) . "\n";
		}

		$recipient = (string) Settings::get( 'inquiry_recipient' );
		if ( ! is_email( $recipient ) ) {
			$recipient = (string) get_option( 'admin_email' );
		}
		$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$subject = sprintf( '[%1$s] %2$s – %3$s', $site, '' !== $form_name ? $form_name : __( 'Inquiry', 'tfv-dynamic-studio' ), $name );
		// Strip line breaks from anything that ends up in a mail header.
		$subject = preg_replace( '/[\r\n]+/', ' ', $subject );
		$reply   = preg_replace( '/[\r\n<>]+/', '', $name ) . ' <' . $email . '>';

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		/**
		 * Filters the inquiry e-mail before it is sent. Return false to cancel
		 * sending (e.g. to hand the data to a CRM instead).
		 *
		 * @param array $mail { to, subject, body, headers }.
		 * @param array $fields Sanitized field values keyed by label.
		 */
		$mail = apply_filters(
			'tfv_studio_inquiry_mail',
			array(
				'to'      => $recipient,
				'subject' => $subject,
				'body'    => $body,
				'headers' => array( 'Reply-To: ' . $reply ),
			),
			$fields
		);
		if ( false === $mail ) {
			return true;
		}

		$sent = wp_mail( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'] );
		if ( ! $sent ) {
			return new \WP_Error( 'tfv_mail_failed', __( 'Your inquiry could not be sent. Please contact us by e-mail or phone.', 'tfv-dynamic-studio' ), array( 'status' => 500 ) );
		}
		return true;
	}
}
