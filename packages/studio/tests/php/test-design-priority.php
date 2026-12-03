<?php
/** Design priority choice, explicit site settings and unchanged permissions. */
use TFV\Studio\Abilities;
use TFV\Studio\Design_Priority;
use TFV\Studio\Skill_Runs;

$previous = get_option( Design_Priority::OPTION, null );
$admin = T::admin();
try {
	delete_option( Design_Priority::OPTION );
	T::same( 'editability-first', Design_Priority::policy()['mode'], 'unconfigured existing site remains strict' );
	$ask = Abilities::run( 'select-skills', array( 'task' => 'Build a site', 'project_phase' => 'initial-design' ) );
	T::same( 'OWNER_CHOICE_REQUIRED', $ask['status'], 'ask first before initial design' );
	T::ok( ! isset( $ask['run_id'] ), 'no design run before explicit choice' );
	$ask = Abilities::run( 'select-skills', array( 'task' => 'Build a new website for a hotel' ) );
	T::same( 'OWNER_CHOICE_REQUIRED', $ask['status'], 'older agent gets choice for obvious new-site request' );
	$run = Abilities::run( 'select-skills', array( 'task' => 'Build a site', 'project_phase' => 'initial-design', 'design_priority' => 'design-first' ) );
	T::same( 'design-first', $run['design_priority']['mode'], 'explicit choice is passed to the run' );
	T::same( '', Design_Priority::current(), 'selection alone does not change site policy' );
	T::same( 'design-first', Skill_Runs::get( $run['run_id'] )['priority'], 'run keeps priority snapshot' );
	T::error( Design_Priority::save( array( 'design_priority' => 'design-first', 'confirmation' => 'wrong' ) ), 'invalid confirmation refused' );
	T::user( 'editor' );
	T::error( Design_Priority::save( array( 'design_priority' => 'design-first', 'confirmation' => 'SET DESIGN PRIORITY design-first' ) ), 'editor cannot change site priority' );
	wp_set_current_user( $admin );
	$saved = Abilities::run( 'set-design-priority', array( 'design_priority' => 'design-first', 'confirmation' => 'SET DESIGN PRIORITY design-first' ) );
	T::ok( ! is_wp_error( $saved ), 'owner choice saved' );
	T::same( 'design-first', Design_Priority::current(), 'saved mode persists' );
	$routine = Abilities::run( 'select-skills', array( 'task' => 'Change the footer phone number', 'project_phase' => 'routine' ) );
	T::same( 'design-first', $routine['design_priority']['mode'], 'routine follows site policy without reasking' );
	T::same( 'content', $routine['design_priority']['content_scope'], 'content editing still required' );
	T::same( false, Skill_Runs::status( $routine['run_id'] )['ready'], 'no evidence is not ready' );
	T::ok( \TFV\Studio\Guard\Editability_Guard::flagged( 'wp_update_custom_css', array() ), 'approval still applies to generic CSS writes' );
	if ( is_multisite() ) {
		$other = wpmu_create_blog( 'localhost', '/priority-' . wp_generate_password( 8, false ), 'Priority isolation', $admin );
		if ( ! is_wp_error( $other ) ) {
			switch_to_blog( $other );
			T::same( '', Design_Priority::current(), 'other site does not inherit the choice' );
			restore_current_blog();
			wpmu_delete_blog( $other, true );
		}
	}
} finally {
	wp_set_current_user( $admin );
	if ( null === $previous ) {
		delete_option( Design_Priority::OPTION );
	} else {
		update_option( Design_Priority::OPTION, $previous, false );
	}
}
