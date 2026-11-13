<?php
// phpcs:disable -- Runs inside the existing disposable WordPress integration harness.
use TFV\Studio\Abilities;
use TFV\Studio\Design_Contract;
use TFV\Studio\Json_Schema;

( static function () {
	T::admin();

	$contract = Design_Contract::example();
	$schema = Design_Contract::schema();
	T::same( array(), Json_Schema::validate( $contract, $schema ), 'example matches editable component JSON schema' );
	T::same( array(), array_intersect( array( 'code', 'html', 'css', 'php', 'javascript' ), array_keys( $schema['properties'] ) ), 'executable payloads are absent from schema' );

	$plan = Design_Contract::validate_and_plan( $contract );
	T::same( true, $plan['valid'], 'editable contract is valid' );
	T::same( '1.0.0', $plan['schema_version'], 'contract schema version is explicit' );
	T::same( 'reviewed_custom_block', $plan['plan_type'], 'unavailable 3D runtime demands reviewed custom block' );
	T::same( 'tfv/scene-3d', $plan['suggested_block_name'], 'new component name is only a proposal' );
	T::same( false, \WP_Block_Type_Registry::get_instance()->is_registered( $plan['suggested_block_name'] ), 'the proposed name is not taken by a registered block' );
	T::same( 'not_implemented', $plan['implementation_status'], 'no runtime is incorrectly claimed' );
	T::same( false, $plan['editability_verified'], 'editable controls do not prove real Gutenberg editability' );
	T::same( false, $plan['visual_fidelity_verified'], 'no pixel fidelity is claimed' );
	T::same( true, $plan['approval_required'], 'component needs review before implementation' );
	T::same( false, $plan['writes_performed'], 'planning never writes to the site' );
	T::same( 'inspector', $plan['editor_contract']['fields'][1]['editor_control'], 'image uses a proposed editor control' );
	T::ok( in_array( 'customer_role_edit', $plan['verification_gates'], true ), 'component plan includes customer editor validation gate' );
	T::ok( in_array( 'audit_editability_100', $plan['verification_gates'], true ), 'component plan includes editability audit gate' );

	$core = $contract;
	$core['id'] = 'columns-mosaic';
	$core['feature'] = 'layout.grid';
	$core['scope'] = 'core';
	$core_plan = Design_Contract::validate_and_plan( $core );
	T::same( true, $core_plan['valid'], 'composition candidate passes schema' );
	T::same( 'compose_or_configure', $core_plan['plan_type'], 'existing core columns are a composition candidate' );
	T::same( 'adaptive_candidate', $core_plan['gap_status'], 'composition does not falsely report native grid' );

	$bad = $contract;
	$bad['javascript'] = 'alert(1)';
	$r = Design_Contract::validate_and_plan( $bad );
	T::same( false, $r['valid'], 'unknown executable code field rejected' );
	T::ok( ! empty( $r['errors'] ), 'invalid contract gives actionable errors' );
	T::same( false, $r['writes_performed'], 'invalid contract never writes to site' );

	$bad = $contract;
	$bad['fields'][0]['type'] = 'code';
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'arbitrary executable field type rejected' );

	$bad = $contract;
	$bad['fields'][1]['key'] = 'headline';
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'duplicate field keys rejected' );

	$bad = $contract;
	unset( $bad['fields'][2] );
	$bad['fields'] = array_values( $bad['fields'] );
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'image without editable alt text rejected' );

	$bad = $contract;
	$bad['title'] = '<script>danger</script>';
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'raw HTML in control title rejected' );

	$bad = $contract;
	$bad['fields'][3]['default'] = 200;
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'out of range default rejected' );

	$bad = $contract;
	$bad['fields'][3]['min'] = 100;
	$bad['fields'][3]['max'] = 10;
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'inverted range rejected' );

	$bad = $contract;
	$bad['fields'][] = array( 'key' => 'target', 'label' => 'CTA', 'type' => 'link', 'default' => 'javascript:alert(1)' );
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'unsafe link default rejected' );

	$good = $contract;
	$good['fields'][] = array( 'key' => 'target', 'label' => 'CTA', 'type' => 'link', 'default' => '/tours/' );
	$good['fields'][] = array( 'key' => 'brand', 'label' => 'Brand color', 'type' => 'token_color', 'default' => 'primary' );
	$good['fields'][] = array( 'key' => 'variant', 'label' => 'Visual variant', 'type' => 'select', 'options' => array(
		array( 'value' => 'light', 'label' => 'Light' ),
		array( 'value' => 'dark', 'label' => 'Dark' ),
	), 'default' => 'light' );
	T::same( true, Design_Contract::validate_and_plan( $good )['valid'], 'safe link, token color and select controls are accepted' );

	$bad = $contract;
	$bad['fields'][] = array( 'key' => 'script', 'label' => 'Source code', 'type' => 'text' );
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'reserved executable field names rejected' );

	$bad = $contract;
	$bad['fields'][] = array( 'key' => 'surface', 'label' => 'Brand color', 'type' => 'token_color', 'default' => '#ff0000' );
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'hardcoded color is rejected in favor of design token' );

	$bad = $contract;
	$bad['fields'][] = array( 'key' => 'variant', 'label' => 'Visual variant', 'type' => 'select', 'options' => array(
		array( 'value' => 'a', 'label' => 'A' ),
		array( 'value' => 'a', 'label' => 'B' ),
	) );
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'duplicate select values rejected' );

	$bad = $contract;
	$bad['feature'] = 'not-supported';
	T::same( false, Design_Contract::validate_and_plan( $bad )['valid'], 'unrecognized feature rejected by catalog schema' );

	T::ok( isset( Abilities::definitions()['get-component-contract-schema'] ), 'contract schema discoverable as an ability' );
	T::ok( isset( Abilities::definitions()['plan-adaptive-component'] ), 'component planner discoverable as an ability' );
	T::same( true, Abilities::definitions()['plan-adaptive-component']['readonly'], 'planner is read-only' );
	$via_ability = Abilities::run( 'plan-adaptive-component', array( 'contract' => $contract ) );
	T::same( true, $via_ability['valid'], 'WordPress Abilities path validates contract' );
	$schema_via_ability = Abilities::run( 'get-component-contract-schema', array() );
	T::same( Design_Contract::VERSION, $schema_via_ability['schema_version'], 'WordPress Abilities returns versioned format' );

	T::user( 'subscriber' );
	T::same( false, Abilities::can( 'plan-adaptive-component' ), 'subscriber cannot call read-only component planner' );
	T::admin();
} )();
