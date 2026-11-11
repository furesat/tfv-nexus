<?php
// phpcs:disable -- Component styles: site-wide settings for the parts of TFV blocks and the navigation.
use TFV\Studio\Abilities as Studio;
use TFV\Studio\Blueprint;
use TFV\Studio\Component_Styles;

$before = get_option( Component_Styles::OPTION, null );
$hist   = get_option( Component_Styles::HISTORY, null );
delete_option( Component_Styles::OPTION );
delete_option( Component_Styles::HISTORY );

// Every setting is read by a plugin stylesheet or a generated rule, so no setting is a dead field.
$sheets = '';
foreach ( array( 'build/blocks/cards/style-index.css', 'build/blocks/timeline/style-index.css', 'build/blocks/hero/style-index.css', 'assets/css/library.css', 'assets/css/network-manager.css' ) as $file ) {
	$sheets .= (string) @file_get_contents( TFV_STUDIO_DIR . $file );
}
$sheets .= Component_Styles::static_css() . implode( ' ', Component_Styles::conditional_vars() );
$dead    = array();
foreach ( Component_Styles::COMPONENTS as $name => $component ) {
	foreach ( $component['props'] as $prop => $type ) {
		if ( ! is_array( $type ) && false === strpos( $sheets, Component_Styles::var_name( $name, $prop ) ) ) {
			$dead[] = $name . '.' . $prop;
		}
	}
}
T::same( array(), $dead, 'Every component setting is used by a stylesheet' );

// No settings: nothing changes for existing sites.
T::same( '', Component_Styles::css(), 'No settings, no generated CSS' );

// Validation.
T::error( Component_Styles::validate( array( 'components' => array( 'nope' => array( 'radius' => '1px' ) ) ) ), 'Unknown component refused' );
T::error( Component_Styles::validate( array( 'components' => array( 'card' => array( 'nope' => '1px' ) ) ) ), 'Unknown setting refused' );
T::error( Component_Styles::validate( array( 'components' => array( 'card' => array( 'radius' => '1px;}body{display:none' ) ) ) ), 'CSS injection refused' );
T::error( Component_Styles::validate( array( 'components' => array( 'card' => array( 'background' => 'url(javascript:alert(1))' ) ) ) ), 'url() refused' );
T::error( Component_Styles::validate( array( 'components' => array( 'card' => array( 'radius' => '4px !important' ) ) ) ), '!important refused' );
T::error( Component_Styles::validate( array( 'components' => array( 'language' => array( 'desktopPlacement' => 'sideways' ) ) ) ), 'Unknown choice refused' );
T::error( Component_Styles::validate( array( 'components' => array( 'language' => array( 'mobile' => array( 'desktopPlacement' => 'row' ) ) ) ) ), 'Choices cannot differ per device' );
T::error( Component_Styles::validate( array( 'breakpoints' => array( 'mobile' => 10 ) ) ), 'Bad breakpoint refused' );

// Save through the ability, with device values and palette shorthands.
$saved = Studio::run(
	'save-component-styles',
	array(
		'components'  => array(
			'card'      => array(
				'radius'         => '11px',
				'linkBackground' => 'palette:accent',
				'titleFont'      => 'font:heading',
				'mobile'         => array( 'padding' => '8px 5px' ),
			),
			'accordion' => array( 'tablet' => array( 'titleLineHeight' => '1.35' ) ),
			'tabs'      => array( 'listWrap' => 'scroll' ),
			'language'  => array( 'activeBackground' => '#123456', 'desktopPlacement' => 'row', 'mobilePlacement' => 'bottom' ),
		),
		'breakpoints' => array( 'mobile' => 780 ),
	)
);
T::ok( is_array( $saved ) && isset( $saved['summary'] ), 'AI saves component styles' );
$css = Component_Styles::css();
T::contains( ':root{--tfv-card-radius:11px;--tfv-card-link-background:var(--wp--preset--color--accent);--tfv-card-title-font:var(--wp--preset--font-family--heading);', $css, 'Settings become custom properties, palette and font shorthands resolved' );
T::contains( '@media (max-width:780px){:root{--tfv-card-padding:8px 5px;}}', $css, 'Mobile values use the mobile breakpoint' );
T::contains( '@media (max-width:1024px){:root .tfv-accordion__title{line-height:var(--tfv-accordion-title-line-height)}}', $css, 'A rule for a tablet-only setting exists only on tablet' );
T::contains( '.tfv-tabs__list{flex-wrap:nowrap', $css, 'Scrolling tab list rule added for the choice' );
T::contains( '@media (min-width:1025px){.wp-block-navigation__responsive-container:not(.is-menu-open)', $css, 'Language switcher row only above the tablet width' );
T::contains( 'margin-top:auto', $css, 'Language switcher at the bottom of the mobile menu' );
T::lacks( 'tfv-nav-overlay-link-size', $css, 'Unused navigation rules are not added' );

// Merge, remove, rollback.
Component_Styles::save( array( 'card' => array( 'radius' => null, 'titleSize' => '19px' ) ) );
$data = Component_Styles::get();
T::ok( ! isset( $data['components']['card']['radius'] ) && '19px' === $data['components']['card']['titleSize'] && '8px 5px' === $data['components']['card']['mobile']['padding'], 'Save merges, null removes one setting' );
Studio::run( 'rollback-component-styles', array() );
$data = Component_Styles::get();
T::same( '11px', $data['components']['card']['radius'], 'Rollback restores the previous settings' );
$list = Studio::run( 'list-component-styles', array() );
T::same( '--tfv-card-title-line-height', $list['schema']['card']['props']['titleLineHeight']['var'], 'Schema lists the CSS variable of each setting' );

// The page prints it on the front end.
Component_Styles::enqueue();
T::contains( '--tfv-card-radius:11px', implode( '', (array) wp_styles()->get_data( Component_Styles::HANDLE, 'after' ) ), 'Generated CSS is enqueued' );

// Blueprint: validated, exported.
$check = Blueprint::validate( array( 'version' => 1, 'name' => 'Test', 'component_styles' => array( 'card' => array( 'radius' => '1px;}' ) ) ) );
T::ok( ! $check['valid'], 'Blueprint with an unsafe component value is invalid' );
$export = Blueprint::export();
T::same( '11px', $export['blueprint']['component_styles']['components']['card']['radius'] ?? ( $export['component_styles']['components']['card']['radius'] ?? '' ), 'Blueprint export includes component styles' );

// Restore.
null === $before ? delete_option( Component_Styles::OPTION ) : update_option( Component_Styles::OPTION, $before, false );
null === $hist ? delete_option( Component_Styles::HISTORY ) : update_option( Component_Styles::HISTORY, $hist, false );
