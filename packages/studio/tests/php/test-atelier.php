<?php
/** Atelier advisory tests. @package TFV\Studio */
// phpcs:disable -- test tooling.
use TFV\Studio\Atelier;
use TFV\Studio\Modules;

$old = get_option( Modules::OPTION, null );
try {
	$switches = Modules::switches();
	$switches['atelier'] = true;
	update_option( Modules::OPTION, $switches );
	$protocol = Atelier::run( array() );
	T::same( 'NOT_RUN', $protocol['visual_status'], 'Protocol cannot claim visual evidence' );
	T::same( 'NOT_GRANTED', $protocol['publish_authority'], 'Protocol grants no authority' );
	$a = array( 'id' => 'a' );
	foreach ( Atelier::AXES as $axis ) {
		$a[$axis] = 'shared ' . $axis;
	}
	$b = $a;
	$b['id'] = 'b';
	$b['typography'] = 'different font';
	$b['imagery'] = 'different image';
	$out = Atelier::run( array( 'action' => 'compare', 'candidate' => $a, 'references' => array( $b ) ) );
	T::same( 'REVIEW_STRUCTURAL_REPETITION', $out['comparisons'][0]['review'], 'Cosmetic change does not hide repeated structural labels' );
	T::same( 'ADVISORY_ONLY', $out['status'], 'Comparison cannot certify originality' );
	foreach ( Atelier::AXES as $axis ) {
		$b[$axis] = 'other ' . $axis;
	}
	$out = Atelier::run( array( 'action' => 'compare', 'candidate' => $a, 'references' => array( $b ) ) );
	T::same( 'MANUAL_REVIEW', $out['comparisons'][0]['review'], 'Different labels still require review' );
	$out = Atelier::run( array( 'action' => 'compare', 'candidate' => $a ) );
	T::same( 'NO_REFERENCE_DATA', $out['status'], 'No reference data cannot be a pass' );
	T::code( 'tfv_atelier_fingerprint', Atelier::run( array( 'action' => 'compare', 'candidate' => array() ) ), 'Reject missing fingerprint' );
	T::code( 'tfv_atelier_reference_limit', Atelier::run( array( 'action' => 'compare', 'candidate' => $a, 'references' => array_fill( 0, 21, $a ) ) ), 'Bound reference count' );
	$a['structure_sha256'] = hash( 'sha256', 'fixture' );
	$b['structure_sha256'] = $a['structure_sha256'];
	$out = Atelier::run( array( 'action' => 'compare', 'candidate' => $a, 'references' => array( $b ) ) );
	T::same( true, $out['comparisons'][0]['geometry_match'], 'Reported responsive placement match survives relabeling' );
	T::same( 'REVIEW_STRUCTURAL_REPETITION', $out['comparisons'][0]['review'], 'Repeated placement merits review' );
	$a['structure_sha256'] = 'malformed';
	T::code( 'tfv_atelier_fingerprint', Atelier::run( array( 'action' => 'compare', 'candidate' => $a ) ), 'Invalid structure rejected' );
	$switches['atelier'] = false;
	update_option( Modules::OPTION, $switches );
	T::code( 'tfv_atelier_disabled', Atelier::run( array() ), 'Owner switch disables module' );
} finally {
	if ( null === $old ) {
		delete_option( Modules::OPTION );
	} else {
		update_option( Modules::OPTION, $old );
	}
}
