<?php
/** Atelier interactive adapters integration checks. Run in disposable WP only. */
// phpcs:disable -- test tooling.
use TFV\Studio\Atelier_Components;
use TFV\Studio\Creative_Compiler;
use TFV\Studio\Modules;

$old = get_option( Modules::OPTION, null );
$switches = Modules::switches();
$switches['atelier'] = true;
update_option( Modules::OPTION, $switches );
try {
	$catalog = Atelier_Components::discover();
	T::ok( is_array( $catalog ) && count( $catalog['components'] ) === 3, 'Reviewed catalogue is available' );
	T::same( 'NOT_GRANTED', $catalog['publish_authority'], 'Catalogue is read only' );
	foreach ( $catalog['components'] as $entry ) {
		T::same( 'NOT_RUN', $entry['editor_status'], 'Runtime registration never claims editor evidence' );
	}
	$form = array(
		'id' => 'inquiry.v1',
		'content' => array(
			'formName' => 'Museumsanfrage',
			'labels' => array( 'name' => 'Name', 'email' => 'E-Mail', 'message' => 'Nachricht', 'submit' => 'Senden' ),
			'consentText' => 'Ich habe die Datenschutzhinweise gelesen.',
			'successMessage' => 'Vielen Dank für Ihre Anfrage.',
			'showPhone' => false, 'showDates' => false, 'showGuests' => false, 'showInterest' => false,
		),
		'presentation' => array( 'variant' => 'plain' ),
	);
	$compiled = Atelier_Components::compile( $form );
	T::ok( is_array( $compiled ) && $compiled['ready_for_draft'], 'Registered inquiry compiles with customer data' );
	if ( is_array( $compiled ) && $compiled['ready_for_draft'] ) {
		$parsed = parse_blocks( $compiled['markup'] );
		T::same( 'tfv/inquiry-form', $parsed[0]['blockName'], 'Form remains a native block' );
		T::same( 'Nachricht', $parsed[0]['attrs']['labels']['message'], 'Label stays editable' );
		T::same( 'NOT_RUN', $compiled['functional_status'], 'Form delivery is not claimed' );
		$document = array(
			'schema' => Creative_Compiler::SCHEMA,
			'layout' => array( 'id' => 'scene', 'kind' => 'group', 'children' => array( array( 'id' => 'contact-slot', 'kind' => 'slot', 'content_id' => 'contact' ) ) ),
			'content' => array( array( 'id' => 'contact', 'component' => $form ) ),
			'unresolved_features' => array(),
		);
		$preview = Creative_Compiler::compile( $document );
		T::ok( is_array( $preview ) && $preview['ready_for_guarded_draft_preview'], 'Creative layout can use a reviewed interaction' );
		T::same( 'inquiry.v1', $preview['content_map'][0]['component'], 'Content map retains component identity' );
		T::ok( in_array( 'authorized_test_delivery', $preview['content_map'][0]['required_checks'], true ), 'Real delivery test remains required' );
	}
	$bad = $form;
	$bad['presentation']['successMessage'] = 'Hidden content';
	T::error( Atelier_Components::compile( $bad ), 'Presentation cannot replace customer content' );
	$bad = $form;
	$bad['content']['consentText'] = '<script>alert(1)</script>';
	T::error( Atelier_Components::compile( $bad ), 'Reject unsafe consent regardless of administrator' );
	$bad = $form;
	unset( $bad['content']['labels']['submit'] );
	T::error( Atelier_Components::compile( $bad ), 'No silently invented button label' );
	$bad = $form;
	$bad['content']['recipient'] = 'external@example.com';
	T::error( Atelier_Components::compile( $bad ), 'Cannot redirect form delivery' );
	$bad = $form;
	$bad['id'] = 'unregistered-custom-js';
	T::error( Atelier_Components::compile( $bad ), 'Unknown component rejected' );
	$bad = array( 'id' => 'gallery.v1', 'content' => array( 'images' => array( array( 'id' => 9999999, 'alt' => 'Image' ) ) ), 'presentation' => array() );
	T::error( Atelier_Components::compile( $bad ), 'Missing local image rejected' );
	$switches['atelier'] = false;
	update_option( Modules::OPTION, $switches );
	T::error( Atelier_Components::discover(), 'Module switch respected' );
} finally {
	if ( null === $old ) {
		delete_option( Modules::OPTION );
	} else {
		update_option( Modules::OPTION, $old );
	}
}
