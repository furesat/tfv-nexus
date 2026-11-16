<?php
// phpcs:disable -- Disposable WordPress integration regression fixtures.
use TFV\Studio\Template_Review;

$sample = array(
	array(
		'blockName'   => 'tfv/gallery',
		'attrs'       => array(
			'layout' => 'carousel',
			'images' => array(
				array(
					'id'      => 101,
					'alt'     => 'Adriatic travel photograph',
					'caption' => 'Travel by the sea',
				),
			),
		),
		'innerBlocks' => array(),
		'innerHTML'   => '',
	),
);
$edited = $sample;
$edited[0]['attrs']['images'][0]['id'] = 202;
$warnings = Template_Review::warnings( $sample, $edited );
$types    = wp_list_pluck( $warnings, 'type' );
$fields   = wp_list_pluck( $warnings, 'field' );
T::ok( in_array( 'images[0].alt', $fields, true ) && in_array( 'images[0].caption', $fields, true ), 'Gallery media replacement still flags inherited alt text and caption' );
T::ok( in_array( 'sample_text', $types, true ) && ! in_array( 'sample_media', $types, true ), 'Replaced gallery image ID is not falsely marked as unchanged media' );

$edited[0]['attrs']['images'][0]['alt']     = 'Porsche Macan on a road';
$edited[0]['attrs']['images'][0]['caption'] = 'Porsche Newsroom demo photograph';
T::same( array(), Template_Review::warnings( $sample, $edited ), 'Replacing all inherited media attributes clears the warnings' );

$hero = array(
	array(
		'blockName'   => 'tfv/hero',
		'attrs'       => array(
			'heading' => 'Travel around the Adriatic',
			'buttons' => array(
				array( 'text' => 'See offers', 'url' => '#angebote' ),
			),
		),
		'innerBlocks' => array(),
		'innerHTML'   => '',
	),
);
$hero_edit = $hero;
$hero_edit[0]['attrs']['heading']              = 'New model world';
$hero_edit[0]['attrs']['buttons'][0]['text']   = 'Configure';
$hero_edit[0]['attrs']['buttons'][0]['url']    = '/configurator/';
T::same( array(), Template_Review::warnings( $hero, $hero_edit ), 'Replaced hero copy and CTA do not trigger false reviews' );

$hero_edit[0]['attrs']['buttons'][0]['url'] = '#angebote';
$remaining = Template_Review::warnings( $hero, $hero_edit );
T::ok( in_array( 'buttons[0].url', wp_list_pluck( $remaining, 'field' ), true ), 'Placeholder link still flagged after the button text is replaced' );

$heading = array(
	array(
		'blockName'   => 'core/group',
		'attrs'       => array(),
		'innerBlocks' => array(
			array(
				'blockName'   => 'core/heading',
				'attrs'       => array(),
				'innerBlocks' => array(),
				'innerHTML'   => '<h2>A sample heading</h2>',
			),
		),
		'innerHTML'   => '',
	),
);
$head_warnings = Template_Review::warnings( $heading, $heading );
T::ok( 1 === count( $head_warnings ) && '0.0' === $head_warnings[0]['path'], 'Nested Gutenberg block warnings retain precise relative paths' );
