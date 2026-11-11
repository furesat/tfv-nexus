<?php
// phpcs:disable -- Integration test: Theme Builder, site kits, AI Designer, Responsive Studio tool, fluid design scale.
use TFV\Studio\Abilities as Studio;
use TFV\Studio\Theme_Builder;
use TFV\Studio\Site_Kits;
use TFV\Studio\Ai_Designer;

// Design system scale in theme.json.
$sizes   = wp_list_pluck( (array) wp_get_global_settings( array( 'typography', 'fontSizes', 'theme' ) ), 'slug' );
$spacing = wp_list_pluck( (array) wp_get_global_settings( array( 'spacing', 'spacingSizes', 'theme' ) ), 'slug' );
T::ok( in_array( 'tfv-display', $sizes, true ) && in_array( 'tfv-md', $sizes, true ), 'Fluid TFV font sizes in the editor typography panel' );
T::ok( in_array( 'tfv-l', $spacing, true ), 'TFV spacing scale in the editor spacing controls' );

// Theme Builder patterns and templates.
$registry = WP_Block_Patterns_Registry::get_instance();
foreach ( array_merge( array_keys( Theme_Builder::headers() ), array_keys( Theme_Builder::footers() ) ) as $slug ) {
	$pattern = $registry->get_registered( 'tfv/' . $slug );
	T::ok( $pattern && ! empty( $pattern['blockTypes'] ) && 0 === strpos( $pattern['blockTypes'][0], 'core/template-part/' ), "$slug offered in the Site Editor replace panel" );
	$blocks = parse_blocks( $pattern ? $pattern['content'] : '' );
	T::ok( ! empty( $blocks[0]['blockName'] ), "$slug parses into blocks" );
}
if ( ! wp_is_block_theme() ) {
	echo "  (block theme part skipped)\n";
	return;
}
$templates = wp_get_theme()->get_page_templates( null, 'page' );
foreach ( array( 'tfv-landing', 'tfv-page', 'tfv-detail', 'tfv-canvas' ) as $slug ) {
	T::ok( isset( $templates[ $slug ] ), "Page template $slug selectable for pages" );
}
$inv = Studio::run( 'list-theme-parts', array() );
$header_slugs = is_array( $inv ) ? wp_list_pluck( $inv['headers'], 'design' ) : array();
$footer_slugs = is_array( $inv ) ? wp_list_pluck( $inv['footers'], 'design' ) : array();
T::ok( ! array_diff( array( 'header-classic', 'header-sticky-dark', 'header-centered', 'header-topbar', 'header-minimal' ), $header_slugs ) && ! array_diff( array( 'footer-columns-dark', 'footer-cta', 'footer-centered', 'footer-minimal' ), $footer_slugs ) && 4 === count( $inv['templates'] ), 'list-theme-parts lists the built-in designs (plus kit designs) and templates' );

$before = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
$before_content = $before ? $before->content : '';
$applied = Studio::run( 'apply-theme-part', array( 'area' => 'header', 'design' => 'header-sticky-dark' ) );
T::ok( is_array( $applied ) && $applied['post_id'] > 0, 'Header design applied' . ( is_wp_error( $applied ) ? ': ' . $applied->get_error_message() : '' ) );
$now = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
T::ok( $now && false !== strpos( $now->content, '"position":{"type":"sticky"' ) && ! empty( $now->wp_id ), 'Site header now uses the design (editable in the Site Editor)' );
$restored = Studio::run( 'restore-theme-part', array( 'area' => 'header' ) );
$after    = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
T::ok( is_array( $restored ) && $after && $after->content === $before_content, 'Header restored to the previous version' );
T::error( Studio::run( 'apply-theme-part', array( 'area' => 'header', 'design' => 'nope' ) ), 'Unknown design refused' );

// Site kit install and removal.
$front_before = get_option( 'page_on_front' );
$show_before  = get_option( 'show_on_front' );
$design_before = get_option( \TFV\Studio\Design_System::OPTION, null );
$kits = Studio::run( 'list-site-kits', array() );
T::ok( is_array( $kits ) && count( $kits['kits'] ) >= 6, 'Six or more site kits listed' );
foreach ( array( 'startseite', 'leistungen', 'referenzen', 'kontakt', 'impressum', 'datenschutz' ) as $slug ) {
	$old = get_page_by_path( $slug );
	if ( $old ) {
		echo "  (note: page $slug already exists and will be kept)\n";
	}
}
$install = Studio::run( 'install-site-kit', array( 'kit' => 'agency' ) );
T::ok( is_array( $install ) && count( $install['pages'] ) >= 4 && $install['menu_id'] > 0, 'Agency kit installed with pages and menu' . ( is_wp_error( $install ) ? ': ' . $install->get_error_message() : '' ) );
if ( is_array( $install ) ) {
	$home = get_post( (int) get_option( 'page_on_front' ) );
	T::ok( $home && 'Startseite' === $home->post_title && 'tfv-landing' === get_post_meta( $home->ID, '_wp_page_template', true ), 'Front page set and uses the landing template' );
	T::ok( 'draft' === $install['pages'][0]['status'], 'Kit pages are drafts by default' );
	$header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::ok( $header && false !== strpos( $header->content, '"ref":' . $install['menu_id'] ), 'Header navigation uses the kit menu' );
	T::same( 'modern-minimal', \TFV\Studio\Design_System::state()['preset'], 'Kit design preset applied' );
	$menu = get_post( $install['menu_id'] );
	T::ok( $menu && false !== strpos( $menu->post_content, 'Leistungen' ) && false === strpos( $menu->post_content, 'Impressum' ), 'Main menu lists the main pages, not legal pages' );
	$hero = parse_blocks( get_post( $install['pages'][1]['post_id'] )->post_content );
	T::same( 'Leistungen', isset( $hero[0]['attrs']['heading'] ) ? $hero[0]['attrs']['heading'] : '', 'Sub page hero carries the page title' );
	$removed = Studio::run( 'remove-site-kit', array( 'install_id' => $install['install_id'] ) );
	T::ok( is_array( $removed ) && 'trash' === get_post_status( $install['pages'][0]['post_id'] ) && ! get_post( $install['menu_id'] ), 'Kit removal trashes pages and deletes the menu' );
	T::same( (string) $front_before, (string) get_option( 'page_on_front' ), 'Front page restored' );
	T::same( $design_before, get_option( \TFV\Studio\Design_System::OPTION, null ), 'Design restored' );
	$header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::same( $before_content, $header ? $header->content : '', 'Header restored after kit removal' );
	foreach ( $install['pages'] as $page ) {
		wp_delete_post( $page['post_id'], true );
	}
}
update_option( 'show_on_front', $show_before );

// AI Designer.
$plan = Ai_Designer::plan( array( 'brief' => 'Boutique Hotel an der Adria-Küste mit Zimmern, Galerie, Preisen und Anfrageformular' ) );
T::same( 'boutique-hotel', $plan['industry'], 'Brief recognised as hotel' );
T::same( 'mediterranean-travel', $plan['preset'], 'Coastal tone picks the Mediterranean design' );
T::ok( 0 === strpos( $plan['sections'][0], 'hero-' ) && 'contact-inquiry' === end( $plan['sections'] ), 'Hero first, contact last' );
T::ok( in_array( 'gallery-masonry', $plan['sections'], true ) && in_array( 'pricing-three', $plan['sections'], true ), 'Requested gallery and prices added' );
$tr = Ai_Designer::plan( array( 'brief' => 'Klasik araba turları, gün gün program ve sık sorulan sorular' ) );
T::ok( 'classic-car-tours' === $tr['industry'] && in_array( 'itinerary-timeline', $tr['sections'], true ) && in_array( 'faq-accordion', $tr['sections'], true ), 'Turkish brief understood' );
$dry = Studio::run( 'design-page', array( 'brief' => 'Yoga studio', 'dry_run' => true ) );
T::ok( is_array( $dry ) && isset( $dry['plan'] ) && ! isset( $dry['post_id'] ), 'dry_run returns only the plan' );
$page = Studio::run( 'design-page', array( 'brief' => 'Wellness spa with massages and prices', 'title' => 'Spa', 'headline' => 'Zeit für dich' ) );
T::ok( is_array( $page ) && $page['post_id'] > 0 && 'draft' === $page['status'], 'Page built from the brief' . ( is_wp_error( $page ) ? ': ' . $page->get_error_message() : '' ) );
if ( is_array( $page ) ) {
	$blocks = parse_blocks( get_post( $page['post_id'] )->post_content );
	T::same( 'Zeit für dich', isset( $blocks[0]['attrs']['heading'] ) ? $blocks[0]['attrs']['heading'] : '', 'Headline written into the hero' );
	T::same( 'tfv-landing', get_post_meta( $page['post_id'], '_wp_page_template', true ), 'Landing template set' );
	T::ok( ! empty( $page['outline'] ), 'Outline returned as text slots' );

	// Responsive Studio on a core block.
	$para = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'R', 'post_content' => '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->' ) ) );
	$set  = Studio::run( 'set-responsive', array( 'post_id' => $para, 'block' => '0', 'device' => 'mobile', 'settings' => array( 'hide' => true, 'textAlign' => 'center', 'paddingTop' => '12px' ) ) );
	$b    = parse_blocks( get_post( $para )->post_content );
	T::ok( is_array( $set ) && ! empty( $b[0]['attrs']['tfvResponsive']['hide']['mobile'] ) && 'center' === $b[0]['attrs']['tfvResponsive']['mobile']['textAlign'], 'Mobile settings stored on a core block' . ( is_wp_error( $set ) ? ': ' . $set->get_error_message() : '' ) );
	T::ok( false !== strpos( get_post( $para )->post_content, '<p>Hi</p>' ), 'Block HTML untouched' );
	T::error( Studio::run( 'set-responsive', array( 'post_id' => $para, 'block' => '0', 'device' => 'watch', 'settings' => array() ) ), 'Unknown device refused' );
	$tpl = Studio::run( 'set-page-template', array( 'post_id' => $para, 'template' => 'tfv-canvas' ) );
	T::same( 'tfv-canvas', get_post_meta( $para, '_wp_page_template', true ), 'Page template set by tool' );
	T::error( Studio::run( 'set-page-template', array( 'post_id' => $para, 'template' => 'missing-one' ) ), 'Unknown page template refused' );
	wp_delete_post( $para, true );
	wp_delete_post( $page['post_id'], true );
}


// Alpine Atelier: standalone premium site kit, safe to preview on an existing live site.
$atelier_presets = \TFV\Studio\Design_System::presets();
$atelier_kits    = Site_Kits::kits();
$atelier_library = \TFV\Studio\Patterns::library();
T::ok( isset( $atelier_presets['alpine-atelier'] ), 'Alpine Atelier design preset is registered' );
T::ok( isset( $atelier_kits['alpine-atelier'] ), 'Alpine Atelier site kit is registered' );
T::ok( 'alpine-atelier' === $atelier_kits['alpine-atelier']['preset'], 'Alpine kit uses its own mineral palette' );
T::ok( ! empty( $atelier_kits['alpine-atelier']['safe_draft'] ), 'Alpine kit explicitly declares non-destructive draft preview' );
T::ok( isset( Theme_Builder::headers()['header-atelier'] ) && isset( Theme_Builder::footers()['footer-atelier'] ), 'Alpine header and footer are selectable and editable' );
$atelier_names = array( 'atelier-hero', 'atelier-identity', 'atelier-rooms', 'atelier-experiences', 'atelier-manifesto', 'atelier-contact' );
foreach ( $atelier_names as $atelier_name ) {
	T::ok( isset( $atelier_library[ $atelier_name ] ), "$atelier_name exists in the design library" );
	$atelier_blocks = parse_blocks( $atelier_library[ $atelier_name ]['content'] );
	T::ok( ! empty( $atelier_blocks[0]['blockName'] ), "$atelier_name parses into WordPress blocks" );
}
$atelier_before_front = get_option( 'page_on_front' );
$atelier_before_show  = get_option( 'show_on_front' );
$atelier_before_design = get_option( \TFV\Studio\Design_System::OPTION, null );
$atelier_before_header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
$atelier_before_header_content = $atelier_before_header ? $atelier_before_header->content : '';
$atelier_installed = Site_Kits::install( 'alpine-atelier', array( 'status' => 'draft' ) );
T::ok( is_array( $atelier_installed ) && count( $atelier_installed['pages'] ) >= 5, 'Alpine preview creates five editable draft pages' );
if ( is_array( $atelier_installed ) ) {
	T::same( (string) $atelier_before_front, (string) get_option( 'page_on_front' ), 'Alpine preview keeps the public homepage' );
	T::same( (string) $atelier_before_show, (string) get_option( 'show_on_front' ), 'Alpine preview keeps homepage mode' );
	T::same( $atelier_before_design, get_option( \TFV\Studio\Design_System::OPTION, null ), 'Alpine preview keeps current design preset' );
	T::same( array(), $atelier_installed['parts'], 'Alpine draft preview does not replace live header or footer' );
	$atelier_after_header = get_block_template( get_stylesheet() . '//header', 'wp_template_part' );
	T::same( $atelier_before_header_content, $atelier_after_header ? $atelier_after_header->content : '', 'Alpine preview preserves active header content' );
	foreach ( $atelier_installed['pages'] as $atelier_page ) {
		T::same( 'draft', $atelier_page['status'], 'Alpine new page is draft' );
	}
	$atelier_removed = Site_Kits::remove( $atelier_installed['install_id'] );
	T::ok( is_array( $atelier_removed ), 'Alpine draft kit can be removed safely' );
	foreach ( $atelier_installed['pages'] as $atelier_page ) {
		wp_delete_post( $atelier_page['post_id'], true );
	}
}
