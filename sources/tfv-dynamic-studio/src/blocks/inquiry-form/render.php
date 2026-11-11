<?php
/**
 * Inquiry Form – server render.
 *
 * @package TFV\Studio
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use TFV\Studio\Inquiry;
use TFV\Studio\Render;

defined( 'ABSPATH' ) || exit;

$tfv_a = wp_parse_args(
	$attributes,
	array(
		'formName'        => '',
		'showPhone'       => true,
		'showDates'       => true,
		'showGuests'      => true,
		'showInterest'    => false,
		'interestLabel'   => '',
		'interestOptions' => array(),
		'labels'          => array(),
		'consentText'     => '',
		'successMessage'  => '',
		'variant'         => 'plain',
	)
);

$tfv_labels = wp_parse_args(
	array_filter( is_array( $tfv_a['labels'] ) ? $tfv_a['labels'] : array(), 'is_string' ),
	Inquiry::default_labels()
);
$tfv_uid    = wp_unique_id( 'tfv-inquiry-' );
$tfv_ok     = '' !== trim( (string) $tfv_a['successMessage'] ) ? wp_strip_all_tags( $tfv_a['successMessage'] ) : __( 'Thank you! Your inquiry has been sent. We will get back to you shortly.', 'tfv-dynamic-studio' );
$tfv_error  = __( 'Your inquiry could not be sent. Please check your entries or contact us by e-mail.', 'tfv-dynamic-studio' );
$tfv_state  = isset( $_GET['tfv_inquiry'] ) ? sanitize_key( wp_unslash( $_GET['tfv_inquiry'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$tfv_msg    = 'sent' === $tfv_state ? $tfv_ok : ( 'error' === $tfv_state ? $tfv_error : '' );

wp_enqueue_script_module( '@tfv-studio/inquiry' );

$tfv_context = array(
	'endpoint'       => esc_url_raw( rest_url( 'tfv-studio/v1/inquiry' ) ),
	'sending'        => false,
	'status'         => 'sent' === $tfv_state ? 'success' : ( 'error' === $tfv_state ? 'error' : '' ),
	'message'        => $tfv_msg,
	'successMessage' => $tfv_ok,
	'errorMessage'   => $tfv_error,
);

$tfv_field = static function ( $name, $label, $type = 'text', $required = false, $extra = '' ) use ( $tfv_uid ) {
	$id = $tfv_uid . '-' . $name;
	return sprintf(
		'<div class="tfv-inquiry__field"><label for="%1$s">%2$s%3$s</label><input id="%1$s" name="tfv_%4$s" type="%5$s"%6$s%7$s></div>',
		esc_attr( $id ),
		esc_html( $label ),
		$required ? ' <span class="tfv-inquiry__required" aria-hidden="true">*</span>' : '',
		esc_attr( $name ),
		esc_attr( $type ),
		$required ? ' required' : '',
		$extra
	);
};

$tfv_consent = '' !== trim( wp_strip_all_tags( (string) $tfv_a['consentText'] ) )
	? Render::inline( $tfv_a['consentText'] )
	: esc_html__( 'I agree that my details are processed to answer my inquiry.', 'tfv-dynamic-studio' );

$tfv_wrapper = get_block_wrapper_attributes(
	array(
		'class'               => 'tfv-inquiry tfv-inquiry--' . Render::enum( $tfv_a['variant'], array( 'plain', 'card' ), 'plain' ),
		'data-wp-interactive' => 'tfv/inquiry',
		'data-wp-context'     => wp_json_encode( $tfv_context, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ),
	)
);
?>
<div <?php echo $tfv_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<form class="tfv-inquiry__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wp-on--submit="actions.submit">
		<input type="hidden" name="action" value="tfv_inquiry">
		<input type="hidden" name="tfv_form" value="<?php echo esc_attr( wp_strip_all_tags( (string) $tfv_a['formName'] ) ); ?>">
		<input type="hidden" name="tfv_page" value="<?php echo esc_attr( (string) get_queried_object_id() ); ?>">
		<div class="tfv-inquiry__hp" aria-hidden="true">
			<label for="<?php echo esc_attr( $tfv_uid ); ?>-website">Website</label>
			<input id="<?php echo esc_attr( $tfv_uid ); ?>-website" type="text" name="tfv_website" tabindex="-1" autocomplete="off">
		</div>
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
		echo $tfv_field( 'name', $tfv_labels['name'], 'text', true, ' autocomplete="name" maxlength="120"' );
		echo $tfv_field( 'email', $tfv_labels['email'], 'email', true, ' autocomplete="email" maxlength="190"' );
		if ( $tfv_a['showPhone'] ) {
			echo $tfv_field( 'phone', $tfv_labels['phone'], 'tel', false, ' autocomplete="tel" maxlength="40"' );
		}
		if ( $tfv_a['showGuests'] ) {
			echo $tfv_field( 'guests', $tfv_labels['guests'], 'number', false, ' min="1" max="99" inputmode="numeric"' );
		}
		if ( $tfv_a['showDates'] ) {
			echo $tfv_field( 'date_from', $tfv_labels['dateFrom'], 'date' );
			echo $tfv_field( 'date_to', $tfv_labels['dateTo'], 'date' );
		}
		// phpcs:enable
		$tfv_options = array_filter( array_map( 'wp_strip_all_tags', array_filter( is_array( $tfv_a['interestOptions'] ) ? $tfv_a['interestOptions'] : array(), 'is_string' ) ) );
		if ( $tfv_a['showInterest'] && $tfv_options ) :
			?>
			<div class="tfv-inquiry__field tfv-inquiry__field--wide">
				<label for="<?php echo esc_attr( $tfv_uid ); ?>-interest"><?php echo esc_html( '' !== trim( (string) $tfv_a['interestLabel'] ) ? wp_strip_all_tags( $tfv_a['interestLabel'] ) : __( 'I am interested in', 'tfv-dynamic-studio' ) ); ?></label>
				<select id="<?php echo esc_attr( $tfv_uid ); ?>-interest" name="tfv_interest">
					<option value=""><?php esc_html_e( 'Please choose', 'tfv-dynamic-studio' ); ?></option>
					<?php foreach ( array_slice( $tfv_options, 0, 30 ) as $tfv_option ) : ?>
						<option value="<?php echo esc_attr( $tfv_option ); ?>"><?php echo esc_html( $tfv_option ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endif; ?>
		<div class="tfv-inquiry__field tfv-inquiry__field--wide">
			<label for="<?php echo esc_attr( $tfv_uid ); ?>-message"><?php echo esc_html( $tfv_labels['message'] ); ?> <span class="tfv-inquiry__required" aria-hidden="true">*</span></label>
			<textarea id="<?php echo esc_attr( $tfv_uid ); ?>-message" name="tfv_message" required maxlength="5000" rows="5"></textarea>
		</div>
		<label class="tfv-inquiry__consent">
			<input type="checkbox" name="tfv_consent" value="1" required>
			<span><?php echo $tfv_consent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</label>
		<div class="tfv-inquiry__actions">
			<button type="submit" class="tfv-button tfv-button--primary" data-wp-bind--disabled="context.sending"><?php echo esc_html( $tfv_labels['submit'] ); ?></button>
			<p class="tfv-inquiry__status<?php echo $tfv_msg ? ' is-' . esc_attr( $tfv_context['status'] ) : ''; ?>" role="status" aria-live="polite" tabindex="-1" data-wp-text="context.message" data-wp-class--is-success="state.isSuccess" data-wp-class--is-error="state.isError"><?php echo esc_html( $tfv_msg ); ?></p>
		</div>
	</form>
</div>
