<?php
/**
 * Animation Studio 2.0 integration and sanitization checks.
 *
 * @package TFV\Studio
 */

// phpcs:disable -- This file is exercised by the disposable WP integration runner.

use TFV\Studio\Animations;

T::same( 14, count( Animations::ENTRANCES ), '14 entrance choices are registered' );
T::same( 10, count( Animations::HOVERS ), '10 hover choices are registered' );

foreach ( Animations::ENTRANCES as $effect ) {
	$anim = Animations::normalize( array( 'entrance' => $effect ) );
	T::same( $effect, $anim['entrance'], 'entrance ' . $effect . ' is accepted' );
}
foreach ( Animations::HOVERS as $effect ) {
	$anim = Animations::normalize( array( 'hover' => $effect ) );
	T::same( $effect, $anim['hover'], 'hover ' . $effect . ' is accepted' );
}

T::same( null, Animations::normalize( array( 'entrance' => 'evil' ) ), 'unknown animations are rejected' );
T::same( null, Animations::normalize( array( 'hover' => 'evil' ) ), 'unknown hover values are rejected' );

$norm = Animations::normalize(
	array(
		'entrance'      => 'blur-in',
		'hover'         => 'tilt',
		'distance'      => 999,
		'blur'          => 999,
		'hoverDuration' => 50000,
		'hoverStrength' => -10,
	)
);
T::same( 120, $norm['distance'], 'entrance distance is clamped' );
T::same( 24, $norm['blur'], 'blur is clamped' );
T::same( 1500, $norm['hoverDuration'], 'hover duration is clamped' );
T::same( 0, $norm['hoverStrength'], 'hover strength is clamped' );

$markup = do_blocks(
	'<!-- wp:paragraph ' . wp_json_encode(
		array(
			'tfvAnimation' => array(
				'entrance'      => 'blur-in',
				'hover'         => 'tilt',
				'distance'      => 80,
				'blur'          => 18,
				'hoverDuration' => 800,
				'hoverStrength' => 75,
				'trigger'       => 'scroll',
				'mobile'        => false,
			),
		)
	) . ' --><p>Animated</p><!-- /wp:paragraph -->'
);
T::contains( 'data-tfv-anim="blur-in"', $markup, 'entry animation renders on a core paragraph' );
T::contains( 'tfv-hover-tilt', $markup, 'hover animation renders on a core paragraph' );
T::contains( '--tfv-anim-distance:80px', $markup, 'distance is included in output' );
T::contains( '--tfv-anim-blur:18px', $markup, 'blur is included in output' );
T::contains( '--tfv-hover-duration:800ms', $markup, 'hover duration is included in output' );
T::contains( '--tfv-hover-tilt:', $markup, 'hover tilt variable is included in output' );
T::contains( 'tfv-anim-no-mobile', $markup, 'mobile opt-out is preserved' );
T::ok( wp_script_is( 'tfv-studio-animations', 'enqueued' ), 'scroll runtime is enqueued' );

$invalid = do_blocks(
	'<!-- wp:paragraph ' . wp_json_encode(
		array(
			'tfvAnimation' => array(
				'entrance' => 'blur-in;transform:scale(100)',
				'hover'    => 'tilt;color:red',
			),
		)
	) . ' --><p>Safe</p><!-- /wp:paragraph -->'
);
T::lacks( 'transform:scale(100)', $invalid, 'malformed entrance cannot inject style' );
T::lacks( 'color:red', $invalid, 'malformed hover cannot inject style' );

/* Scroll-driven effects inspired by Framer, with bounded metadata. */
T::same( 6, count( Animations::SCROLL_EFFECTS ), 'five scroll transform presets and custom values are available' );
foreach ( Animations::SCROLL_EFFECTS as $effect ) {
	$anim = Animations::normalize( array( 'scrollEffect' => $effect ) );
	T::same( $effect, $anim['scrollEffect'], 'scroll preset ' . $effect . ' is accepted' );
}
T::same( null, Animations::normalize( array( 'scrollEffect' => 'unsafe' ) ), 'invalid scroll effect is rejected' );
$scroll = Animations::normalize(
	array(
		'scrollEffect'    => 'cinematic',
		'scrollIntensity' => 999,
		'scrollStart'     => 95,
		'scrollEnd'       => -3,
	)
);
T::same( 100, $scroll['scrollIntensity'], 'scroll intensity is clamped' );
T::same( 90, $scroll['scrollStart'], 'scroll start is clamped' );
T::same( 100, $scroll['scrollEnd'], 'scroll end follows start by at least 10%' );

$scroll_html = do_blocks(
	'<!-- wp:paragraph ' . wp_json_encode(
		array(
			'tfvAnimation' => array(
				'scrollEffect'    => 'zoom',
				'scrollIntensity' => 75,
				'scrollStart'     => 20,
				'scrollEnd'       => 90,
			),
		)
	) . ' --><p>Scroll</p><!-- /wp:paragraph -->'
);
T::contains( 'data-tfv-scroll-effect="zoom"', $scroll_html, 'scroll preset is rendered on a core block' );
T::contains( 'data-tfv-scroll-intensity="75"', $scroll_html, 'scroll intensity is editable' );
T::contains( 'data-tfv-scroll-start="20"', $scroll_html, 'scroll start is editable' );
T::contains( 'data-tfv-scroll-end="90"', $scroll_html, 'scroll end is editable' );
T::ok( wp_script_is( 'tfv-studio-animations', 'enqueued' ), 'scroll transforms enqueue the runtime' );

$reveal = Animations::normalize( array( 'footerReveal' => true ) );
T::ok( is_array( $reveal ) && true === $reveal['footerReveal'], 'footer reveal alone is a valid animation' );
$reveal_html = do_blocks( '<!-- wp:group {"tfvAnimation":{"footerReveal":true}} --><div class="wp-block-group"><p>Footer</p></div><!-- /wp:group -->' );
T::contains( 'data-tfv-footer-reveal="1"', $reveal_html, 'footer reveal is rendered on a group' );
T::contains( 'tfv-footer-reveal', $reveal_html, 'footer reveal adds its class' );
T::ok( wp_script_is( 'tfv-studio-animations', 'enqueued' ), 'footer reveal enqueues the runtime' );

T::same( 'closed', Animations::normalize( array( 'collapse' => 'closed' ) )['collapse'], 'collapse can start closed' );
T::same( null, Animations::normalize( array( 'collapse' => 'sideways' ) ), 'invalid collapse value is rejected' );
$collapse_html = do_blocks( '<!-- wp:group {"tfvAnimation":{"collapse":"open"}} --><div class="wp-block-group"><h2>Title</h2><p>Body</p></div><!-- /wp:group -->' );
T::contains( 'data-tfv-collapse="open"', $collapse_html, 'collapse is rendered on a group' );

T::same( null, Animations::normalize( array( 'countdown' => 'tomorrow' ) ), 'invalid countdown date is rejected' );
$countdown_html = do_blocks( '<!-- wp:group {"tfvAnimation":{"countdown":"2030-01-01T00:00"}} --><div class="wp-block-group"><h3>12</h3><p>Tage</p></div><!-- /wp:group -->' );
T::contains( 'data-tfv-countdown="', $countdown_html, 'countdown target is rendered' );
T::contains( 'tfv-countdown', $countdown_html, 'countdown adds its class' );
