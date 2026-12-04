<?php
/** Creative compiler integration tests. Run only on a disposable WordPress site. */
// phpcs:disable -- test tooling.
use TFV\Studio\Creative_Compiler;
use TFV\Studio\Design_Compiler;
use TFV\Studio\Skill_Runs;
use TFV\Studio\Modules;

$document = array(
	'schema' => Creative_Compiler::SCHEMA,
	'layout' => array(
		'id' => 'scene',
		'kind' => 'group',
		'styles' => array(
			'base' => array( 'display' => 'grid', 'grid-template-columns' => 'minmax(0, 2fr) minmax(0, 1fr)', 'gap' => 'clamp(16px, 4vw, 72px)', 'background' => 'linear-gradient(120deg, #f8f2e7, #ffffff)' ),
			'mobile' => array( 'grid-template-columns' => '1fr' ),
		),
		'children' => array(
			array( 'id' => 'opening', 'kind' => 'slot', 'content_id' => 'headline', 'styles' => array( 'base' => array( 'grid-column' => '1 / 2', 'font-size' => 'clamp(24px, 5vw, 72px)' ) ) ),
			array( 'id' => 'details', 'kind' => 'slot', 'content_id' => 'body', 'styles' => array( 'base' => array( 'align-self' => 'end' ) ) ),
		),
	),
	'content' => array(
		array( 'id' => 'headline', 'document' => array( 'schema' => Design_Compiler::SCHEMA, 'nodes' => array( array( 'type' => 'heading', 'level' => 1, 'text' => 'Zeit und Erinnerung' ) ) ) ),
		array( 'id' => 'body', 'document' => array( 'schema' => Design_Compiler::SCHEMA, 'nodes' => array( array( 'type' => 'paragraph', 'text' => 'Ein neuer Blick.' ) ) ) ),
	),
	'unresolved_features' => array(),
);
$result = Creative_Compiler::compile( $document );
T::ok( is_array( $result ) && $result['ready_for_guarded_draft_preview'], 'Custom grid with native regions compiles' );
if ( is_array( $result ) ) {
	T::contains( 'grid-template-columns:minmax(0, 2fr) minmax(0, 1fr)', $result['scoped_css'], 'Independent custom grid CSS retained' );
	T::contains( '@media (max-width:600px)', $result['scoped_css'], 'Responsive presentation is generated' );
	T::contains( '.' . $result['scope_class'] . ' .', $result['scoped_css'], 'Descendant rules are scoped to the generated layout' );
	T::lacks( '<style', $result['markup'], 'Presentation is not embedded into customer content' );
	T::lacks( 'Zeit und Erinnerung', $result['scoped_css'], 'Customer content is not stored in CSS' );
	$blocks = parse_blocks( $result['markup'] );
	T::same( 'core/group', $blocks[0]['blockName'], 'Presentation wrapper is native' );
	T::same( 'core/heading', $blocks[0]['innerBlocks'][0]['innerBlocks'][0]['blockName'], 'Headline remains native editable content' );
	T::same( 'core/paragraph', $blocks[0]['innerBlocks'][1]['innerBlocks'][0]['blockName'], 'Body remains native editable content' );
	T::same( 'NOT_RUN', $result['editor_status'], 'No claim of editor round trip' );
	T::same( 'NOT_GRANTED', $result['publish_authority'], 'Read-only preview grants no publication' );
	T::same( $result['document_sha256'], Creative_Compiler::compile( $document )['document_sha256'], 'Stable document fingerprint' );
}
foreach ( array( 'url(https://evil.test)', 'red;position:fixed', 'red!important', 'red}body{color:red', 'u\72l(test)', 'red/*test*/', 'expression(alert(1))' ) as $bad_value ) {
	$bad = $document;
	$bad['layout']['styles']['base']['background'] = $bad_value;
	T::error( Creative_Compiler::compile( $bad ), 'Reject unsafe CSS token: ' . $bad_value );
}
$bad = $document;
$bad['layout']['styles']['base']['position'] = 'fixed';
T::error( Creative_Compiler::compile( $bad ), 'Reject fixed viewport overlays in this route' );
$bad = $document;
$bad['layout']['styles']['base']['content'] = 'Hidden copy';
T::error( Creative_Compiler::compile( $bad ), 'No customer content in generated CSS' );
$bad = $document;
$bad['layout']['children'][1]['content_id'] = 'headline';
T::error( Creative_Compiler::compile( $bad ), 'Reject duplicate content placement' );
$bad = $document;
array_pop( $bad['layout']['children'] );
T::error( Creative_Compiler::compile( $bad ), 'Reject unplaced customer content' );
$bad = $document;
$bad['content'][0]['document']['nodes'][0]['children'] = array( array( 'type' => 'paragraph', 'text' => 'Would be lost' ) );
T::error( Creative_Compiler::compile( $bad ), 'Reject ignored content fields' );
$bad = $document;
$bad['content'][0]['document']['nodes'][0]['text'] = '<script>alert(1)</script>';
T::error( Creative_Compiler::compile( $bad ), 'Reject unsafe inline content rather than silent stripping' );
$blocked = $document;
$blocked['unresolved_features'] = array( 'Interactive WebGL orbit' );
$report = Creative_Compiler::compile( $blocked );
T::same( 'BLOCKED', $report['status'], 'Unmapped custom interaction remains blocked' );
$strict = Skill_Runs::start( 'Strict compiler test', array(), 'editability-first' );
T::error( Creative_Compiler::preview( array( 'run_id' => $strict['id'], 'document' => $document ) ), 'Strict mode cannot use design-first preview' );
