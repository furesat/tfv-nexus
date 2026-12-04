<?php
/** Native fusion regression in disposable WordPress only. */
// phpcs:disable -- Test tooling.
use TFV\Studio\Atelier_Components;
use TFV\Studio\Creative_Compiler;
use TFV\Studio\Modules;

$old = get_option( Modules::OPTION, null );
$switches = Modules::switches();
$switches['atelier'] = true;
update_option( Modules::OPTION, $switches );
$attachment = 0;
try {
	$catalog = array_column( Atelier_Components::discover()['components'], null, 'id' );
	T::same( 'RUNTIME_REGISTERED_UNVERIFIED', $catalog['feeling-explorer.v1']['status'], 'Feeling Explorer and child schema registered' );
	T::same( 'RUNTIME_REGISTERED_UNVERIFIED', $catalog['cinema-scene.v1']['status'], 'Cinema Scene schema registered' );
	T::same( array( 'tfv.feeling-explorer.v1' ), $catalog['feeling-explorer.v1']['source_ids'], 'Source mapping retained' );
	$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0ioAAAAASUVORK5CYII=' );
	$upload = wp_upload_bits( 'fusion-fixture-' . wp_generate_password( 6, false ) . '.png', null, $png );
	if ( ! empty( $upload['error'] ) ) {
		T::ok( false, 'Fixture upload: ' . $upload['error'] );
	} else {
		$attachment = wp_insert_attachment( array( 'post_title' => 'Fusion fixture', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $upload['file'], 0, true );
		T::ok( is_int( $attachment ), 'Fixture media exists' );
		if ( is_int( $attachment ) ) {
			$feeling = array(
				'id' => 'feeling-explorer.v1',
				'content' => array(
					'navLabel' => 'Erlebnisse entdecken',
					'items' => array(
						array( 'label' => 'Klang', 'eyebrow' => '01', 'title' => 'Analoger Klang', 'text' => 'Die Geschichte einer Schallplatte.', 'imageId' => $attachment, 'imageAlt' => 'Testbild Klang' ),
						array( 'label' => 'Stille', 'eyebrow' => '02', 'title' => 'Zwischen den Tönen', 'text' => 'Zeit für die Musik.', 'imageId' => $attachment, 'imageAlt' => 'Testbild Stille' ),
					),
				),
				'presentation' => array( 'photoRatio' => 'wide', 'minHeight' => 560 ),
			);
			$cinema = array(
				'id' => 'cinema-scene.v1',
				'content' => array( 'eyebrow' => 'DREHWERK', 'heading' => 'Musik bleibt', 'highlight' => 'in Erinnerung.', 'body' => 'Eine neue Geschichte für ein anderes Publikum.', 'watermark' => 'VINYL', 'buttonText' => '', 'buttonUrl' => '', 'imageId' => $attachment, 'imageAlt' => 'Testbild Schallplatte' ),
				'presentation' => array( 'overlayColor' => '#162030', 'overlayOpacity' => 85, 'contentPosition' => 'right', 'imageDrift' => false ),
			);
			$document = array(
				'schema' => Creative_Compiler::SCHEMA,
				'layout' => array(
					'id' => 'record-store', 'kind' => 'group',
					'styles' => array( 'base' => array( 'display' => 'grid', 'grid-template-columns' => '1fr', 'gap' => '32px' ) ),
					'children' => array(
						array( 'id' => 'cinema-slot', 'kind' => 'slot', 'content_id' => 'story' ),
						array( 'id' => 'feeling-slot', 'kind' => 'slot', 'content_id' => 'experiences' ),
					),
				),
				'content' => array(
					array( 'id' => 'story', 'component' => $cinema ),
					array( 'id' => 'experiences', 'component' => $feeling ),
				),
				'unresolved_features' => array(),
			);
			$result = Creative_Compiler::compile( $document );
			T::ok( is_array( $result ) && $result['ready_for_guarded_draft_preview'], 'Two CCT capabilities combine in an original native layout' );
			if ( is_array( $result ) && $result['ready_for_guarded_draft_preview'] ) {
				$ids = array_column( $result['content_map'], 'component' );
				T::same( array( 'cinema-scene.v1', 'feeling-explorer.v1' ), $ids, 'Fusion preserves both native component identities' );
				$tree = parse_blocks( $result['markup'] );
				$scene = $tree[0]['innerBlocks'][0]['innerBlocks'][0];
				$explorer = $tree[0]['innerBlocks'][1]['innerBlocks'][0];
				T::same( 'tfv/cinema-scene', $scene['blockName'], 'Cinema scene remains native' );
				T::same( 'Musik bleibt', $scene['attrs']['heading'], 'Customer headline remains editable' );
				T::same( 'tfv/feeling-explorer', $explorer['blockName'], 'Feeling Explorer remains native' );
				T::same( 2, count( $explorer['innerBlocks'] ), 'Each choice has a separate editable child' );
				T::same( 'tfv/feeling-item', $explorer['innerBlocks'][0]['blockName'], 'Child native type retained' );
				T::same( 'Klang', $explorer['innerBlocks'][0]['attrs']['label'], 'Custom choice data retained' );
				$html = do_blocks( $result['markup'] );
				T::contains( 'Analoger Klang', $html, 'First native story renders' );
				T::contains( 'Zwischen den Tönen', $html, 'Second native story renders without JS' );
				T::contains( 'Musik bleibt', $html, 'Native scene renders' );
				T::same( 'NOT_RUN', $result['editor_status'], 'No claim of browser editability' );
				T::same( 'NOT_GRANTED', $result['publish_authority'], 'Fusion is preview-only' );
			}
			$bad = $feeling;
			$bad['content']['items'][1]['label'] = 'Klang';
			T::error( Atelier_Components::compile( $bad ), 'Duplicate choice labels rejected' );
			$bad = $feeling;
			$bad['content']['items'][0]['imageId'] = 999999999;
			T::error( Atelier_Components::compile( $bad ), 'Unknown image rejected' );
			$bad = $cinema;
			$bad['presentation']['heading'] = 'Hidden content';
			T::error( Atelier_Components::compile( $bad ), 'Presentation cannot replace editable headline' );
			$bad = $cinema;
			$bad['content']['body'] = '<script>alert(1)</script>';
			T::error( Atelier_Components::compile( $bad ), 'Unsafe source rejected' );
			$bad = $cinema;
			$bad['content']['buttonText'] = 'Open';
			$bad['content']['buttonUrl'] = 'javascript:alert(1)';
			T::error( Atelier_Components::compile( $bad ), 'Unsafe link rejected' );
		}
	}
} finally {
	if ( is_int( $attachment ) && $attachment > 0 ) {
		wp_delete_attachment( $attachment, true );
	}
	if ( null === $old ) {
		delete_option( Modules::OPTION );
	} else {
		update_option( Modules::OPTION, $old );
	}
}
