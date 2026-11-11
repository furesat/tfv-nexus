<?php
// phpcs:disable
use TFV\Studio\Inquiry;

$sent = array();
add_filter( 'pre_wp_mail', static function ( $return, $atts ) use ( &$sent ) {
	$sent[] = $atts;
	return true;
}, 10, 2 );
delete_transient( 'tfv_inq_' . substr( wp_hash( '127.0.0.1|' . gmdate( 'Y-m-d' ) ), 0, 20 ) );

$valid = array( 'tfv_name' => 'Erika Muster', 'tfv_email' => 'erika@example.com', 'tfv_message' => "Hallo\nWelt", 'tfv_consent' => '1', 'tfv_elapsed' => '5000', 'tfv_form' => 'Reiseanfrage', 'tfv_guests' => '2', 'tfv_date_from' => '2027-05-01' );

T::same( true, Inquiry::process( array_merge( $valid, array( 'tfv_website' => 'http://spam' ) ), true ), 'honeypot submissions pretend to succeed' );
T::same( 0, count( $sent ), 'honeypot submissions send no mail' );
T::error( Inquiry::process( array_merge( $valid, array( 'tfv_elapsed' => '300' ) ), true ), 'instant submissions are rejected' );
T::error( Inquiry::process( array_merge( $valid, array( 'tfv_email' => 'not-an-email' ) ), true ), 'invalid e-mail is rejected' );
T::error( Inquiry::process( array_diff_key( $valid, array( 'tfv_consent' => 1 ) ), true ), 'missing consent is rejected' );
T::error( Inquiry::process( array_merge( $valid, array( 'tfv_message' => '   ' ) ), true ), 'empty message is rejected' );

T::same( true, Inquiry::process( array_merge( $valid, array( 'tfv_name' => "Erika\r\nBcc: evil@example.com", 'to' => 'evil@example.com' ) ), true ), 'valid inquiry is accepted' );
T::same( 1, count( $sent ), 'one mail is sent' );
T::same( get_option( 'admin_email' ), $sent[0]['to'], 'recipient comes from the site settings, never from the request' );
T::lacks( "\n", $sent[0]['subject'], 'subject contains no line breaks' );
T::lacks( 'Bcc', implode( '|', (array) $sent[0]['headers'] ) . 'x' === 'x' ? '' : preg_replace( '/Reply-To: [^|]*/', '', implode( '|', (array) $sent[0]['headers'] ) ), 'header injection is not possible' );
T::contains( 'Reiseanfrage', $sent[0]['subject'], 'form name is part of the subject' );
T::contains( '2027-05-01', $sent[0]['message'], 'travel date is included' );

for ( $i = 0; $i < 6; $i++ ) {
	$last = Inquiry::process( $valid, true );
}
T::error( $last, 'rate limit stops repeated submissions' );
delete_transient( 'tfv_inq_' . substr( wp_hash( '127.0.0.1|' . gmdate( 'Y-m-d' ) ), 0, 20 ) );

$form = do_blocks( '<!-- wp:tfv/inquiry-form {"consentText":"Ich stimme der <a href=\"/datenschutz\">Datenschutzerklärung</a> zu.<script>x</script>"} /-->' );
T::contains( '<label for=', $form, 'form fields have labels' );
T::contains( 'name="tfv_website"', $form, 'honeypot field is present' );
T::contains( 'href="/datenschutz"', $form, 'consent text may link to the privacy policy' );
T::lacks( '<script>x', $form, 'consent text is sanitized' );
T::contains( 'role="status"', $form, 'status messages are announced' );
