<?php
/** Source-free Atelier selection regression tests. @package TFV\Studio */
// phpcs:disable -- test tooling.
use TFV\Studio\Modules;
use TFV\Studio\Project_Design;
$old = get_option( Modules::OPTION, null );
$switches = Modules::switches();
$switches['atelier'] = true;
$switches['design-knowledge'] = false;
update_option( Modules::OPTION, $switches );
try {
	$options = array();
	$surfaces = array( '#FFFFFF', '#F8F1E5', '#EAF3FF', '#EEF8EE' );
	$primaries = array( '#122232', '#563410', '#153A60', '#16452B' );
	foreach ( $surfaces as $i => $surface ) {
		$options[] = array( 'number' => $i + 1, 'name' => 'Candidate ' . ( $i + 1 ), 'rationale' => 'Creative intuition based on the subject.', 'creative_basis' => 'intuition', 'colors' => array( 'surface' => $surface, 'surface_alt' => '#FFFFFF', 'ink' => '#111111', 'primary' => $primaries[$i], 'on_primary' => '#FFFFFF', 'accent' => '#A35C20' ) );
	}
	$proposal = array( 'action' => 'propose-palettes', 'revision' => 0, 'recommended' => 1, 'recommendation_reason' => 'Readability and subject identity.', 'options' => $options );
	$strict = Project_Design::initial( 'manual', 'editability-first' );
	T::error( Project_Design::advance( $strict, $proposal ), 'Strict mode still requires research' );
	$free = Project_Design::initial( 'manual', 'design-first' );
	T::same( true, $free['creative_freedom'], 'Owner-selected design-first permits Atelier intuition' );
	$out = Project_Design::advance( $free, $proposal );
	T::ok( is_array( $out ) && 'PALETTE_CHOICE_REQUIRED' === $out['stage'], 'Four source-free palettes accepted without knowledge library' );
	$bad = $proposal;
	$bad['options'][0]['colors']['ink'] = '#FFFFFF';
	T::error( Project_Design::advance( $free, $bad ), 'Contrast remains mandatory' );
	$bad = $proposal;
	$bad['options'][0]['source_path'] = 'fake.md';
	T::error( Project_Design::advance( $free, $bad ), 'Intuition cannot disguise invented sourcing' );
	$switches['atelier'] = false;
	update_option( Modules::OPTION, $switches );
	T::error( Project_Design::advance( $free, $proposal ), 'Disabling Atelier restores source requirements even on saved runs' );
} finally {
	if ( null === $old ) {
		delete_option( Modules::OPTION );
	} else {
		update_option( Modules::OPTION, $old );
	}
}
