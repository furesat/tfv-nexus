<?php
// phpcs:disable -- Block styles: theme.json style variations per site, and converting CSS classes to them.
use TFV\Studio\Abilities as Studio;
use TFV\Studio\Block_Styles;
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;
use TFV\Studio\Network\Style_Migration;

$before = get_option( Block_Styles::OPTION, null );
$hist   = get_option( Block_Styles::HISTORY, null );

// Validation.
T::error( Block_Styles::validate( array( 'name' => 'X y', 'blocks' => array( 'core/group' ), 'style' => array( 'color' => array( 'text' => 'red' ) ) ) ), 'Bad name refused' );
T::error( Block_Styles::validate( array( 'name' => 'ok', 'blocks' => array( 'core/nope' ), 'style' => array( 'color' => array( 'text' => 'red' ) ) ) ), 'Unknown block refused' );
T::error( Block_Styles::validate( array( 'name' => 'ok', 'blocks' => array( 'core/group' ), 'style' => array( 'color' => array( 'text' => 'red;}body{display:none' ) ) ) ), 'CSS injection refused' );
T::error( Block_Styles::validate( array( 'name' => 'ok', 'blocks' => array( 'core/group' ), 'style' => array( 'css' => '.x{}' ) ) ), 'Raw css refused (styles must stay visual)' );

$section = array(
	'name'   => 'tfv-test-section',
	'label'  => 'Test section',
	'blocks' => array( 'core/group' ),
	'style'  => array(
		'color'    => array( 'background' => '#f7f4ed' ),
		'spacing'  => array( 'padding' => array( 'top' => '44px', 'bottom' => '44px' ) ),
		'elements' => array( 'link' => array( 'color' => array( 'text' => '#aa0000' ), ':hover' => array( 'color' => array( 'text' => '#00aa00' ) ) ) ),
		'blocks'   => array( 'core/heading' => array( 'typography' => array( 'fontWeight' => '850' ), 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '18px' ) ) ) ),
	),
);
$saved = Studio::run( 'save-block-style', $section );
T::ok( is_array( $saved ) && 'tfv-test-section' === $saved['saved']['name'], 'AI saves a block style' );
$list = Studio::run( 'list-block-styles', array() );
T::ok( in_array( 'is-style-tfv-test-section', wp_list_pluck( $list['styles'], 'class' ), true ), 'Style is listed with its class' );

// Registered with WordPress, and WordPress builds the CSS from it.
Block_Styles::register();
T::ok( WP_Block_Styles_Registry::get_instance()->is_registered( 'core/group', 'tfv-test-section' ), 'Style is registered for the editor' );
wp_clean_theme_json_cache();
$html = do_blocks( '<!-- wp:group {"className":"is-style-tfv-test-section"} --><div class="wp-block-group is-style-tfv-test-section"><!-- wp:heading --><h2 class="wp-block-heading">Hi</h2><!-- /wp:heading --></div><!-- /wp:group -->' );
T::ok( (bool) preg_match( '~is-style-tfv-test-section--\w+~', $html ), 'Rendered group gets the generated variation class' );
$css = implode( '', (array) wp_styles()->get_data( 'block-style-variation-styles', 'after' ) );
T::contains( 'font-weight: 850', $css, 'WordPress generates the nested heading style' );
T::contains( '#f7f4ed', $css, 'WordPress generates the section background' );

// Convert a CSS class to the style.
$markup = '<!-- wp:group {"className":"cct-x other"} --><div class="wp-block-group cct-x other"><!-- wp:heading --><h2 class="wp-block-heading">Hi</h2><!-- /wp:heading --></div><!-- /wp:group -->'
	. '<!-- wp:paragraph {"className":"cct-x"} --><p class="cct-x">Not a group</p><!-- /wp:paragraph -->';
$count = 0;
$wrong = array();
$out   = Style_Migration::convert( $markup, 'cct-x', 'tfv-test-section', array( 'core/group' ), '', false, true, $count, $wrong );
T::same( 1, $count, 'One group converted' );
T::contains( '"className":"cct-x other is-style-tfv-test-section"', $out, 'className attribute updated' );
T::contains( 'class="wp-block-group cct-x other is-style-tfv-test-section"', $out, 'Wrapper class updated' );
T::same( array( 'core/paragraph' ), array_values( array_unique( $wrong ) ), 'Blocks the style does not cover are reported, not changed' );
$count = 0;
$out2  = Style_Migration::convert( $out, 'cct-x', 'tfv-test-section', array( 'core/group' ), 'core/group', true, true, $count, $wrong );
T::lacks( 'cct-x other is-style', $out2, 'Old class removed on request' );
T::contains( 'class="wp-block-group other is-style-tfv-test-section"', $out2, 'Wrapper keeps other classes' );
file_put_contents( sys_get_temp_dir() . '/tfv-style-migration.html', $out2 );

// Network run with preview and rollback (multisite).
if ( is_multisite() ) {
	$writes = get_site_option( Operations::WRITE_OPTION, false );
	update_site_option( Operations::WRITE_OPTION, true );
	$site = get_current_blog_id();
	$page = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'style test', 'post_content' => $markup ) ) );
	$preview = Abilities::run( 'get-sync-preview', array( 'action' => 'apply-block-style', 'payload' => array( 'site_id' => $site, 'class' => 'cct-x', 'style' => 'tfv-test-section', 'post_ids' => array( $page ) ) ) );
	T::ok( is_array( $preview ) && false !== strpos( implode( ' ', $preview['changes'] ), '1 block(s)' ), 'Preview counts the blocks' );
	$run = Abilities::run( 'apply-block-style', array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
	T::ok( is_array( $run ) && 1 === $run['blocks_changed'], 'apply-block-style converts on the site' );
	T::contains( 'is-style-tfv-test-section', get_post_field( 'post_content', $page ), 'Saved content has the style' );
	$undo = Abilities::run( 'get-sync-preview', array( 'action' => 'rollback-operation', 'payload' => array( 'backup_id' => $run['backup_id'] ) ) );
	Abilities::run( 'rollback-operation', array( 'preview_token' => $undo['preview_token'], 'confirmation' => $undo['confirmation'] ) );
	T::lacks( 'is-style-tfv-test-section', get_post_field( 'post_content', $page ), 'Rollback restores the content' );
	T::error( Abilities::run( 'get-sync-preview', array( 'action' => 'apply-block-style', 'payload' => array( 'site_id' => $site, 'class' => 'cct-x', 'style' => 'missing-style' ) ) ), 'Unknown style refused' );
	// Several conversions in one run (map).
	Studio::run( 'save-block-style', array( 'styles' => array( array( 'name' => 'tfv-test-text', 'blocks' => array( 'core/paragraph' ), 'style' => array( 'typography' => array( 'fontSize' => '13px' ) ) ) ) ) );
	$preview = Abilities::run( 'get-sync-preview', array( 'action' => 'apply-block-style', 'payload' => array( 'site_id' => $site, 'post_ids' => array( $page ), 'map' => array( array( 'class' => 'cct-x', 'style' => 'tfv-test-section', 'block' => 'core/group' ), array( 'class' => 'cct-x', 'style' => 'tfv-test-text', 'block' => 'core/paragraph', 'remove_class' => true ) ) ) ) );
	$run     = Abilities::run( 'apply-block-style', array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
	T::ok( is_array( $run ) && 2 === $run['blocks_changed'], 'map converts several classes in one run' );
	T::contains( '<p class="is-style-tfv-test-text">', get_post_field( 'post_content', $page ), 'Paragraph got its style and lost the class' );

	// Copy block styles to another site.
	$other = wpmu_create_blog( get_network()->domain, '/tfv-style-copy/', 'Style copy', get_current_user_id() );
	$prev  = Abilities::run( 'get-sync-preview', array( 'action' => 'sync-block-styles', 'payload' => array( 'source_site_id' => $site, 'target_site_id' => $other ) ) );
	$copy  = Abilities::run( 'sync-block-styles', array( 'preview_token' => $prev['preview_token'], 'confirmation' => $prev['confirmation'] ) );
	T::ok( is_array( $copy ) && in_array( 'tfv-test-section', $copy['copied'], true ), 'sync-block-styles copies styles' );
	T::ok( isset( Core::on_site( $other, static function () { return get_option( Block_Styles::OPTION, array() ); } )['tfv-test-text'] ), 'Target site has the styles' );
	$undo = Abilities::run( 'get-sync-preview', array( 'action' => 'rollback-operation', 'payload' => array( 'backup_id' => $copy['backup_id'] ) ) );
	Abilities::run( 'rollback-operation', array( 'preview_token' => $undo['preview_token'], 'confirmation' => $undo['confirmation'] ) );
	T::same( array(), (array) Core::on_site( $other, static function () { return get_option( Block_Styles::OPTION, array() ); } ), 'Copy rolls back' );
	require_once ABSPATH . 'wp-admin/includes/ms.php';
	wpmu_delete_blog( $other, true );

	wp_delete_post( $page, true );
	update_site_option( Operations::WRITE_OPTION, $writes );
}

// Delete and rollback.
Studio::run( 'delete-block-style', array( 'name' => 'tfv-test-section' ) );
T::ok( ! isset( Block_Styles::all()['tfv-test-section'] ), 'AI deletes a block style' );
Studio::run( 'rollback-block-styles', array() );
T::ok( isset( Block_Styles::all()['tfv-test-section'] ), 'Rollback brings it back' );

null === $before ? delete_option( Block_Styles::OPTION ) : update_option( Block_Styles::OPTION, $before );
null === $hist ? delete_option( Block_Styles::HISTORY ) : update_option( Block_Styles::HISTORY, $hist );

// Blueprints carry block styles to other projects.
$bp = array( 'version' => 1, 'name' => 'Styles BP', 'pages' => array( array( 'title' => 'Home', 'slug' => 'home', 'sections' => array( array( 'blocks' => '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->' ) ) ) ), 'block_styles' => array( array( 'name' => 'tfv-bp-card', 'label' => 'Card', 'blocks' => array( 'core/group' ), 'style' => array( 'border' => array( 'radius' => '12px' ) ) ) ) );
$checked = TFV\Studio\Blueprint::validate( $bp );
T::same( array(), $checked['errors'], 'Blueprint with block_styles validates' );
$bad = TFV\Studio\Blueprint::validate( array( 'version' => 1, 'name' => 'x', 'block_styles' => array( array( 'name' => 'Bad Name', 'blocks' => array( 'core/group' ), 'style' => array() ) ) ) );
T::ok( ! empty( $bad['errors'] ), 'Invalid block style in a blueprint is reported' );
Block_Styles::save( $bp['block_styles'][0] );
$export = TFV\Studio\Blueprint::export( array( 'limit' => 1 ) );
T::ok( in_array( 'tfv-bp-card', wp_list_pluck( isset( $export['block_styles'] ) ? $export['block_styles'] : array(), 'name' ), true ), 'export-blueprint includes block styles' );
null === $before ? delete_option( Block_Styles::OPTION ) : update_option( Block_Styles::OPTION, $before );
null === $hist ? delete_option( Block_Styles::HISTORY ) : update_option( Block_Styles::HISTORY, $hist );

// Rules can also add plain classes, merge settings of server-rendered blocks and remove leftover blocks.
$nav   = '<!-- wp:navigation {"className":"cct-nav"} --><!-- wp:navigation-link {"label":"Tours","url":"/t/","kind":"custom"} /-->' . "\n" . '<!-- wp:navigation-link {"label":"Ask","url":"/k/","kind":"custom","className":"cct-cta"} /-->' . "\n" . '<!-- wp:navigation-link {"label":"DE","url":"/de/","kind":"custom","className":"cct-lang"} /-->' . "\n" . '<!-- wp:navigation-link {"label":"EN","url":"/en/","kind":"custom","className":"cct-lang"} /--><!-- /wp:navigation -->';
$count = 0;
$wrong = array();
$nav   = Style_Migration::transform( $nav, array( 'class' => 'cct-lang', 'remove_block' => true ), array(), true, $count, $wrong );
$nav   = Style_Migration::transform( $nav, array( 'class' => 'cct-cta', 'add_class' => 'is-style-tfv-mobile-button', 'remove_class' => true ), array(), true, $count, $wrong );
$nav   = Style_Migration::transform( $nav, array( 'class' => 'cct-nav', 'block' => 'core/navigation', 'attributes' => array( 'overlayBackgroundColor' => 'contrast', 'style' => array( 'typography' => array( 'fontSize' => '13px' ) ) ) ), array(), true, $count, $wrong );
T::same( 4, $count, 'Remove, add class and set attributes count every changed block' );
$parsed = parse_blocks( $nav );
T::same( 2, count( $parsed[0]['innerBlocks'] ), 'Leftover links removed' );
T::same( 'is-style-tfv-mobile-button', $parsed[0]['innerBlocks'][1]['attrs']['className'], 'Plain class added, old class removed' );
T::same( 'contrast', $parsed[0]['attrs']['overlayBackgroundColor'], 'Navigation setting merged' );
T::same( 'cct-nav', $parsed[0]['attrs']['className'], 'Other attributes kept' );
T::same( $nav, serialize_blocks( parse_blocks( $nav ) ), 'Result serializes cleanly' );
$bad = Abilities::run( 'get-sync-preview', array( 'action' => 'apply-block-style', 'payload' => array( 'site_id' => get_current_blog_id(), 'class' => 'x', 'block' => 'core/group', 'attributes' => array( 'tagName' => 'section' ) ) ) );
T::error( $bad, 'Attributes of blocks with saved markup are refused' );
