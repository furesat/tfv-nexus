<?php
/** Regression tests for numbered, owner-guided design choices. */
use TFV\Studio\Abilities;
use TFV\Studio\Project_Design;
use TFV\Studio\Skill_Runs;

$task = 'New design project for a heritage hotel';
$input = array( 'task' => $task, 'project_phase' => 'initial-design' );
$ask = Abilities::run( 'select-skills', $input );
T::same( 'OWNER_CHOICE_REQUIRED', $ask['status'], 'owner chooses priority first' );
T::same( 'auto', $ask['choices'][0], 'zero delegates the mode choice' );
T::error( Abilities::run( 'select-skills', $input + array( 'design_priority' => 'auto' ) ), 'automatic requires a recommendation and reason' );
$run = Abilities::run( 'select-skills', $input + array( 'design_priority' => 'auto', 'recommended_priority' => 'design-first', 'priority_reason' => 'Custom visual storytelling with editable hotel content.' ) );
T::same( 'design-first', $run['design_priority']['mode'], 'delegated priority resolves to actual mode' );
T::same( 'automatic', $run['project_design']['priority_method'], 'delegation recorded' );
$id = $run['run_id'];
$call = static function ( $action, $args = array() ) use ( $id ) {
	return Abilities::run( 'project-design-choice', array( 'run_id' => $id, 'action' => $action ) + $args );
};
T::same( 'PALETTES_REQUIRED', $call( 'status' )['project_design']['stage'], 'palette research comes first' );
T::error( $call( 'propose-directions', array( 'revision' => 0 ) ), 'directions cannot precede palette selection' );
T::error( Skill_Runs::submit( $id, 'design-architecture-director', array() ), 'architecture cannot be submitted before selection' );
if ( \TFV\Studio\Modules::active( 'design-knowledge' ) ) {
	$options = array();
	$surfaces = array( '#FFFFFF', '#F8F1E5', '#EAF3FF', '#EEF8EE' );
	$primaries = array( '#122232', '#563410', '#153A60', '#16452B' );
	foreach ( $surfaces as $i => $surface ) {
		$options[] = array( 'number' => $i + 1, 'name' => 'Candidate ' . ( $i + 1 ), 'rationale' => 'Distinct subject and brand-based palette.', 'source_path' => 'references/TYPOGRAPHY_COLOR.md', 'source_application' => 'Use readable ink on surface.', 'colors' => array( 'surface' => $surface, 'surface_alt' => '#FFFFFF', 'ink' => '#111111', 'primary' => $primaries[$i], 'on_primary' => '#FFFFFF', 'accent' => '#A35C20' ) );
	}
	$proposal = array( 'revision' => 0, 'recommended' => 2, 'recommendation_reason' => 'Warm paper fits the heritage story.', 'options' => $options );
	$bad = $proposal;
	$bad['options'][0]['source_path'] = '../not-a-source.md';
	T::error( $call( 'propose-palettes', $bad ), 'invented source rejected' );
	$bad = $proposal;
	$bad['options'][0]['colors']['ink'] = '#FFFFFF';
	T::error( $call( 'propose-palettes', $bad ), 'illegible palette rejected' );
	$bad = $proposal;
	array_pop( $bad['options'] );
	$bad['recommended'] = 4;
	T::error( $call( 'propose-palettes', $bad ), 'cannot recommend an absent fourth palette' );
	$offered = $call( 'propose-palettes', $proposal );
	T::same( 'PALETTE_CHOICE_REQUIRED', $offered['project_design']['stage'], 'pause for owner palette choice' );
	T::error( $call( 'choose-palette', array( 'revision' => 0, 'choice' => 0, 'confirmation' => 'CHOOSE PALETTE 0' ) ), 'stale revision refused' );
	T::error( $call( 'choose-palette', array( 'revision' => 1, 'choice' => 0 ) ), 'explicit confirmation required' );
	$chosen = $call( 'choose-palette', array( 'revision' => 1, 'choice' => 0, 'confirmation' => 'CHOOSE PALETTE 0' ) );
	T::same( 2, $chosen['project_design']['selected_palette']['number'], 'automatic selects recommendation' );
	T::same( 'DIRECTIONS_REQUIRED', $chosen['project_design']['stage'], 'now research directions' );
	$schema = \TFV\Studio\Skills::schema( 'design-architecture-director' )['else']['properties']['directions']['items']['properties'];
	$dirs = array();
	$refs = array( 'references/ARCHITECTURE_LAB.md', 'references/TYPOGRAPHY_IS_COMPOSITION.md', 'references/SCENE_ARCHITECTURE.md', 'references/DESIGNERS_EYE.md' );
	for ( $i = 0; $i < 4; ++$i ) {
		$signature = array();
		foreach ( $schema['signature']['properties'] as $key => $field ) {
			$signature[$key] = isset( $field['enum'] ) ? $field['enum'][$i] : 'Typeface ' . ( $i + 1 );
		}
		$dna = array();
		foreach ( $schema['visual_dna']['properties'] as $key => $field ) {
			$dna[$key] = $field['enum'][$i];
		}
		$dirs[] = array( 'number' => $i + 1, 'name' => 'Direction ' . ( $i + 1 ), 'rationale' => 'A distinct route for the same audience.', 'source_path' => $refs[$i], 'source_application' => 'Apply the source to the composition.', 'palette_number' => 2, 'palette_application' => 'Use the selected palette as the foundation.', 'composition' => 'Distinct composition.', 'typography' => 'Distinct type voice.', 'imagery' => 'Distinct visual narrative.', 'interaction' => 'Distinct interaction.', 'tradeoff' => 'Explain design tradeoffs.', 'wireframe' => 'Conceptual layout zones.', 'signature' => $signature, 'visual_dna' => $dna );
	}
	$proposal = array( 'revision' => 2, 'recommended' => 1, 'recommendation_reason' => 'Strong information hierarchy.', 'options' => $dirs );
	$bad = $proposal;
	$bad['options'][0]['palette_number'] = 1;
	T::error( $call( 'propose-directions', $bad ), 'chosen palette cannot be replaced' );
	$bad = $proposal;
	$bad['options'][1]['signature'] = $bad['options'][0]['signature'];
	$bad['options'][1]['visual_dna'] = $bad['options'][0]['visual_dna'];
	T::error( $call( 'propose-directions', $bad ), 'reskinned clone rejected' );
	$bad = $proposal;
	$bad['options'][1]['source_path'] = $bad['options'][0]['source_path'];
	T::error( $call( 'propose-directions', $bad ), 'duplicate primary source rejected' );
	$state = $chosen['project_design'];
	foreach ( array( 1, 2, 5 ) as $size ) {
		$trial = $proposal;
		$trial['options'] = array_slice( $dirs, 0, $size );
		if ( 5 === $size ) {
			$extra = $dirs[0];
			$extra['number'] = 5;
			$extra['name'] = 'Fifth route';
			$extra['source_path'] = 'references/TYPOGRAPHY_COLOR.md';
			foreach ( array( 'signature', 'visual_dna' ) as $field ) {
				$k = 0;
				foreach ( $extra[$field] as $axis => $value ) {
					$extra[$field][$axis] = $dirs[ $k++ % 4 ][$field][$axis];
				}
			}
			$trial['options'][] = $extra;
		}
		$trial['recommended'] = $size;
		$off = Project_Design::advance( $state, array( 'action' => 'propose-directions' ) + $trial );
		T::ok( is_array( $off ), 'Supports a batch of ' . $size . ' actual directions' );
		if ( is_array( $off ) ) {
			$select = array( 'action' => 'choose-direction', 'revision' => 3, 'choice' => 0, 'confirmation' => 'CHOOSE DIRECTION 0' );
			T::same( $size, Project_Design::advance( $off, $select )['selected_direction']['number'], 'Delegation resolves to the actual recommendation' );
			$select['choice'] = $size + 1;
			$select['confirmation'] = 'CHOOSE DIRECTION ' . $select['choice'];
			T::error( Project_Design::advance( $off, $select ), 'Reject a choice outside the offered set' );
		}
	}
	$offered = $call( 'propose-directions', $proposal );
	T::same( 'DIRECTION_CHOICE_REQUIRED', $offered['project_design']['stage'], 'pause for numbered direction' );
	$chosen = $call( 'choose-direction', array( 'revision' => 3, 'choice' => 4, 'confirmation' => 'CHOOSE DIRECTION 4' ) );
	T::same( 4, $chosen['project_design']['selected_direction']['number'], 'owner choice beats agent recommendation' );
	T::same( true, $chosen['design_ready'], 'planning choices complete' );
	T::same( false, Skill_Runs::status( $id )['ready'], 'planning complete is not a verified site' );
	T::error( $call( 'choose-direction', array( 'revision' => 4, 'choice' => 1, 'confirmation' => 'CHOOSE DIRECTION 1' ) ), 'selected direction cannot be silently replaced' );
}
$routine = Abilities::run( 'select-skills', array( 'task' => 'Update contact phone', 'project_phase' => 'routine' ) );
T::same( null, $routine['project_design'], 'routine content changes need no new design selection' );
