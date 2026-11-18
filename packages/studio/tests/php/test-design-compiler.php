<?php
/**
 * Design Compiler v1 integration: fail-closed, native block output and drafts.
 *
 * Run with WP_ROOT=/path/to/disposable/wp php tests/php/run.php design-compiler
 */

// phpcs:disable -- Integration assertions; executed in a disposable WordPress test instance.
use TFV\Studio\Abilities as Studio;
use TFV\Studio\Design_Compiler;

$source = array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes'  => array(
        array(
            'type'     => 'section',
            'children' => array(
                array( 'type' => 'heading', 'level' => 1, 'text' => 'Reisen mit Charakter' ),
                array( 'type' => 'paragraph', 'html' => 'Ein <strong>besonderes</strong> Erlebnis.' ),
                array( 'type' => 'buttons', 'items' => array( array( 'text' => 'Touren', 'url' => 'https://example.com/tours' ) ) ),
                array( 'type' => 'columns', 'children' => array(
                    array( 'type' => 'column', 'width' => '40%', 'children' => array( array( 'type' => 'paragraph', 'text' => 'Left column' ) ) ),
                    array( 'type' => 'column', 'width' => '60%', 'children' => array( array( 'type' => 'heading', 'text' => 'Right column' ) ) ),
                ) ),
                array( 'type' => 'list', 'items' => array( 'Istrien', '<em>Kvarner</em>' ) ),
            ),
        ),
    ),
);
$preview = Design_Compiler::compile( $source );
T::ok( ! is_wp_error( $preview ) && $preview['ready_for_draft'], 'Semantic design IR compiles without missing-feature blockers' );
T::same( 'unverified', $preview['report']['visual_fidelity'], 'Compiler does not pretend to have visually verified source parity' );
T::same( 0, count( $preview['report']['blockers'] ), 'No silent fidelity loss in the semantic fixture' );
$blocks = parse_blocks( $preview['markup'] );
T::same( 'core/group', $blocks[0]['blockName'], 'Section uses a native Gutenberg group' );
T::same( 'core/heading', $blocks[0]['innerBlocks'][0]['blockName'], 'Heading is directly editable' );
T::same( 'core/columns', $blocks[0]['innerBlocks'][3]['blockName'], 'Grid uses native Gutenberg columns' );
T::contains( '<strong>besonderes</strong>', $preview['markup'], 'Supported inline formatting survives conversion' );

$invalid = Design_Compiler::compile( array( 'schema' => 'nope', 'nodes' => array() ) );
T::error( $invalid, 'Unknown IR schema rejected' );
T::error( Design_Compiler::compile( array( 'schema' => Design_Compiler::SCHEMA, 'nodes' => 'bad' ) ), 'Invalid root nodes rejected' );

$script = $source;
$script['dependencies'] = array( 'javascript' => array( '/app.js' ), 'css' => array( '/style.css' ) );
$blocked = Design_Compiler::compile( $script );
T::ok( ! $blocked['ready_for_draft'] && 2 === count( $blocked['report']['blockers'] ), 'Unmapped JS/CSS block draft import' );

$class = $source;
$class['nodes'][0]['source_class'] = 'hero dramatic';
$blocked_class = Design_Compiler::compile( $class );
T::ok( ! $blocked_class['ready_for_draft'] && 'unmapped_css' === $blocked_class['report']['blockers'][0]['code'], 'Unmapped CSS class cannot silently degrade quality' );

$unknown = $source;
$unknown['nodes'][] = array( 'type' => 'canvas', 'behavior' => 'animation' );
$blocked_unknown = Design_Compiler::compile( $unknown );
T::ok( ! $blocked_unknown['ready_for_draft'] && count( $blocked_unknown['report']['blockers'] ) >= 2, 'Unknown interactive components remain blockers' );

$no_media = $source;
$no_media['nodes'][] = array( 'type' => 'image', 'url' => 'https://example.com/photo.jpg', 'alt' => 'Tour car' );
$blocked_image = Design_Compiler::compile( $no_media );
T::ok( ! $blocked_image['ready_for_draft'], 'Unlinked remote image cannot pass editable-image quality gate' );

$bad_width = $source;
$bad_width['nodes'][0]['children'][3]['children'][0]['width'] = 'calc(100% - 1px)';
$bad_width_result = Design_Compiler::compile( $bad_width );
T::ok( ! $bad_width_result['ready_for_draft'], 'Arbitrary column CSS is blocked rather than saved' );

$malicious = array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes'  => array( array( 'type' => 'paragraph', 'html' => '<strong>Safe</strong><script>alert(1)</script><a href="javascript:alert(1)">click</a>' ) ),
);
$safe = Design_Compiler::compile( $malicious );
T::lacks( '<script', $safe['markup'], 'Script element is stripped from inline text' );
T::lacks( 'javascript:', $safe['markup'], 'Javascript URL is stripped from inline text' );

$native_preview = Studio::run( 'preview-design', array( 'document' => $source ) );
T::ok( is_array( $native_preview ) && $native_preview['ready_for_draft'] && ! isset( $native_preview['post_id'] ), 'Nexus read-only preview-design returns native blocks without writing' );
if ( function_exists( 'wp_get_ability' ) ) {
    T::ok( (bool) wp_get_ability( 'tfv-studio/preview-design' ), 'Read-only preview-design is in native WordPress Abilities registry' );
    T::ok( (bool) wp_get_ability( 'tfv-studio/compile-design' ), 'Draft-only compile-design is in native WordPress Abilities registry' );
}
if ( function_exists( 'wp_get_abilities' ) && did_action( 'init' ) ) {
    $nexus_tools = \TFV\Studio\Native\Engine::abilities( array() );
    T::ok( in_array( 'tfv-studio/preview-design', $nexus_tools, true ) && in_array( 'tfv-studio/compile-design', $nexus_tools, true ), 'Nexus native MCP auto-discovers both registered compiler abilities' );
}

$ability = Studio::run( 'compile-design', array( 'document' => $source ) );
T::ok( is_array( $ability ) && $ability['ready_for_draft'] && ! isset( $ability['post_id'] ), 'Ability dry-run does not write anything' );

$draft = Studio::run( 'compile-design', array( 'document' => $source, 'mode' => 'draft', 'title' => 'TFV Compiler Test Draft' ) );
T::ok( is_array( $draft ) && ! empty( $draft['post_id'] ), 'Ability creates a draft when document is structurally convertible' );
if ( is_array( $draft ) && ! empty( $draft['post_id'] ) ) {
    $post = get_post( $draft['post_id'] );
    T::same( 'draft', $post->post_status, 'Import is never published' );
    T::same( 'core/group', parse_blocks( $post->post_content )[0]['blockName'], 'Saved draft contains Gutenberg blocks' );
    wp_delete_post( $draft['post_id'], true );
}
$denied = Studio::run( 'compile-design', array( 'document' => $class, 'mode' => 'draft', 'title' => 'Not created' ) );
T::error( $denied, 'Blocked design cannot be imported' );
$mapped = Design_Compiler::compile( array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes' => array( array(
        'type' => 'design-element',
        'id' => 'tfv.kinetic-marquee.v1',
        'attributes' => array( 'text' => 'Edit me' ),
    ) ),
) );
T::ok( is_array( $mapped ) && $mapped['ready_for_draft'] && count( $mapped['report']['source_mappings'] ) === 1, 'Versioned FuresArt design element maps to a registered editable TFV component' );

// The merged FuresArt catalogue now contains independently editable registered Studio blocks.
// Referencing a registered TFV block with valid native editor attributes is structurally supported.
$native_workshop = Design_Compiler::compile( array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes' => array(
        array( 'type' => 'tfv-block', 'name' => 'tfv/editorial-poster-stage', 'attributes' => array(
            'lineOne' => 'Weniger', 'lineTwo' => 'Welt.', 'accentLine' => 'Mehr Berg.', 'ratio' => '47-53',
        ) ),
        array( 'type' => 'tfv-block', 'name' => 'tfv/seasonal-explorer', 'attributes' => array(
            'heading' => 'Ein Berg. Viele Wege.', 'defaultSeason' => 'winter',
        ) ),
        array( 'type' => 'tfv-block', 'name' => 'tfv/room-story', 'attributes' => array(
            'name' => 'Lärchenkammer', 'priceValue' => '€189',
        ) ),
    ),
) );
T::ok( is_array( $native_workshop ) && $native_workshop['ready_for_draft'], 'Nexus Design Compiler can use actual registered FuresArt native Gutenberg elements' );
if ( is_array( $native_workshop ) ) {
    T::same( 'unverified', $native_workshop['report']['visual_fidelity'], 'Native component conversion still requires real source-to-editor visual QA' );
    // WordPress parse_blocks() may preserve inter-block whitespace as a NULL-name freeform node.
    $workshop_blocks = array_values( array_filter(
        parse_blocks( $native_workshop['markup'] ),
        static function ( $candidate ) {
            return ! empty( $candidate['blockName'] );
        }
    ) );
    T::same( 'tfv/editorial-poster-stage', $workshop_blocks[0]['blockName'], 'ACHT typographic poster is a serialized native block' );
    T::same( 'tfv/seasonal-explorer', $workshop_blocks[1]['blockName'], 'ACHT seasons are preserved as independent native block' );
    T::same( 'tfv/room-story', $workshop_blocks[2]['blockName'], 'GÖLGE room story is an individually editable native block' );
    T::same( '47-53', $workshop_blocks[0]['attrs']['ratio'], 'Poster ratio survives the compiler as an editor attribute' );
}
// Catalogue candidates with source-implemented but not verified status cannot bypass source-ID fidelity gate.
$unverified_acht_id = Design_Compiler::compile( array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes' => array( array( 'type' => 'design-element', 'id' => 'tfv.acht2800.alpine-altitude-stage.v1' ) ),
) );
T::ok( is_array( $unverified_acht_id ) && ! $unverified_acht_id['ready_for_draft'], 'Source-only ACHT design ID stays blocked until implementation QA status is promoted' );

$unknown_id = Design_Compiler::compile( array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes' => array( array( 'type' => 'design-element', 'id' => 'tfv.nonexistent.v1' ) ),
) );
T::ok( ! $unknown_id['ready_for_draft'], 'Unknown design element ID cannot be silently imported' );
$empty = Design_Compiler::compile( array( 'schema' => Design_Compiler::SCHEMA, 'nodes' => array() ) );
T::ok( ! $empty['ready_for_draft'], 'Empty design is never importable' );

$unexpected = $source;
$unexpected['nodes'][0]['children'][0]['shadowCss'] = 'glow';
T::error( Design_Compiler::compile( $unexpected ), 'Unknown node style fields are rejected instead of silently dropped' );
$unsupported_dependency = $source;
$unsupported_dependency['dependencies'] = array( 'unknown_script_host' => array( 'https://example.com/runtime.js' ) );
T::error( Design_Compiler::compile( $unsupported_dependency ), 'Unknown source dependency types are rejected' );
$unknown_root = $source;
$unknown_root['undeclared_stylesheet'] = 'styles.css';
T::error( Design_Compiler::compile( $unknown_root ), 'Unknown document-level stylesheets cannot be silently ignored' );


$aligned = $source;
$aligned['nodes'][0]['children'][0]['source_style'] = 'text-align: center;';
$aligned['nodes'][0]['children'][1]['source_style'] = 'text-align:right';
$aligned_result = Design_Compiler::compile( $aligned );
T::ok( $aligned_result['ready_for_draft'], 'Pure text alignment CSS compiles to native Gutenberg settings' );
T::same( 2, count( $aligned_result['report']['native_style_mappings'] ), 'Two CSS properties mapped into editable block controls' );
T::contains( '"textAlign":"center"', $aligned_result['markup'], 'Heading alignment appears in serialized WordPress attributes' );
T::contains( 'wp-block-heading has-text-align-center', $aligned_result['markup'], 'Heading aligned class matches the WordPress save format' );
T::contains( '"textAlign":"right"', $aligned_result['markup'], 'Paragraph alignment appears in serialized WordPress attributes' );
T::contains( '<p class="has-text-align-right">', $aligned_result['markup'], 'Paragraph aligned class matches the WordPress save format' );


$typography = $source;
$typography['nodes'][0]['children'][0]['source_style'] = 'font-size:48px;line-height:1.15;text-align:center;';
$typography['nodes'][0]['children'][1]['source_style'] = 'font-size:1.125rem';
$typography_result = Design_Compiler::compile( $typography );
T::ok( $typography_result['ready_for_draft'], 'Supported CSS maps to editable native typography' );
T::same( 4, count( $typography_result['report']['native_style_mappings'] ), 'Typography and alignment mappings recorded with source path' );
T::contains( '"fontSize":"48px"', $typography_result['markup'], 'Heading has editable font size' );
T::contains( '"lineHeight":"1.15"', $typography_result['markup'], 'Heading has editable line height' );
T::contains( 'style="font-size:48px;line-height:1.15"', $typography_result['markup'], 'Heading serialized CSS matches WordPress style engine' );
T::contains( 'style="font-size:1.125rem"', $typography_result['markup'], 'Paragraph font size is editor-controlled' );
$overlarge_font = $typography;
$overlarge_font['nodes'][0]['children'][0]['source_style'] = 'font-size:9999px';
T::ok( ! Design_Compiler::compile( $overlarge_font )['ready_for_draft'], 'Unsafe huge font size blocked' );


$responsive_ir = $source;
$responsive_ir['nodes'][0]['children'][0]['responsive'] = array( 'mobile' => array( 'textAlign' => 'center' ) );
$responsive_result = Design_Compiler::compile( $responsive_ir );
T::ok( $responsive_result['ready_for_draft'], 'Exact 600px mobile alignment maps to the existing Studio responsive controls' );
T::contains( '"tfvResponsive":{"mobile":{"textAlign":"center"}}', $responsive_result['markup'], 'Native responsive controls are serialized in the block attributes' );
$parsed_responsive = parse_blocks( $responsive_result['markup'] );
T::same( 'center', \TFV\Studio\Responsive::normalize( $parsed_responsive[0]['innerBlocks'][0]['attrs']['tfvResponsive'] )['mobile']['textAlign'], 'Responsive settings survive Gutenberg serialization' );
$bad_responsive = $responsive_ir;
$bad_responsive['nodes'][0]['children'][0]['responsive']['mobile']['fontSize'] = '999px';
T::error( Design_Compiler::compile( $bad_responsive ), 'Unsupported mobile CSS mapping fails schema validation' );

$unknown_css = $aligned;
$unknown_css['nodes'][0]['children'][0]['source_style'] = 'text-align:center; font-weight:900;';
$unknown_css_result = Design_Compiler::compile( $unknown_css );
T::ok( ! $unknown_css_result['ready_for_draft'], 'Mixed supported and unsupported CSS remains blocked' );
T::same( 'unmapped_css_declaration', $unknown_css_result['report']['blockers'][0]['code'], 'Unsupported CSS returns an explainable blocker' );
$injection_css = $aligned;
$injection_css['nodes'][0]['children'][0]['source_style'] = 'text-align:center!important; background-image:url(javascript:alert(1))';
$injection_css_result = Design_Compiler::compile( $injection_css );
T::ok( ! $injection_css_result['ready_for_draft'], 'Arbitrary CSS injection is refused' );
T::lacks( 'javascript:alert(1)', $injection_css_result['markup'], 'Source CSS is never copied into compiled block markup' );
$duplicate_css = $aligned;
$duplicate_css['nodes'][0]['children'][0]['source_style'] = 'text-align:left;text-align:center;';
T::ok( ! Design_Compiler::compile( $duplicate_css )['ready_for_draft'], 'Ambiguous duplicate declarations cannot be imported' );

/*
 * Merge integration: ACHT room categories can be compiled from real native
 * Studio parent/child editor block contracts, never copied as raw source HTML.
 */
$native_room_tree = array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes'  => array(
        array(
            'type'       => 'tfv-block',
            'name'       => 'tfv/cards',
            'attributes' => array( 'source' => 'manual', 'layout' => 'grid', 'columns' => 3, 'columnsTablet' => 2, 'columnsMobile' => 1 ),
            'children'   => array(
                array( 'type' => 'tfv-block', 'name' => 'tfv/card', 'attributes' => array( 'title' => 'Lärchenkammer', 'badge' => '3 ZIMMER', 'price' => '189 €', 'buttonText' => 'Preisbeispiel', 'buttonUrl' => '#acht-stay-preview' ) ),
                array( 'type' => 'tfv-block', 'name' => 'tfv/card', 'attributes' => array( 'title' => 'Schneefenster', 'badge' => '3 ZIMMER', 'price' => '249 €' ) ),
                array( 'type' => 'tfv-block', 'name' => 'tfv/card', 'attributes' => array( 'title' => 'Gipfelstube', 'badge' => '2 SUITEN', 'price' => '329 €' ) ),
            ),
        ),
    ),
);
$native_room_result = Design_Compiler::compile( $native_room_tree );
T::ok( is_array( $native_room_result ) && $native_room_result['ready_for_draft'], 'Compiler creates native nested ACHT room cards without dropping native layout settings' );
if ( is_array( $native_room_result ) ) {
    $room_blocks = parse_blocks( $native_room_result['markup'] );
    T::same( 'tfv/cards', $room_blocks[0]['blockName'], 'Parent card grid is registered native TFV block' );
    T::same( 3, count( $room_blocks[0]['innerBlocks'] ), 'All three independently editable room cards survive nested serialization' );
    T::same( 'tfv/card', $room_blocks[0]['innerBlocks'][1]['blockName'], 'Each child is a real editor card, not static HTML' );
    T::same( 2, $room_blocks[0]['attrs']['columnsTablet'], 'Tablet layout remains editable' );
    T::same( 1, $room_blocks[0]['attrs']['columnsMobile'], 'Mobile layout remains editable' );
    T::same( '249 €', $room_blocks[0]['innerBlocks'][1]['attrs']['price'], 'Native room prices survive Gutenberg parsing' );
    T::same( 'unverified', $native_room_result['report']['visual_fidelity'], 'A correct block tree is not proof of original-vs-Studio visual parity' );
    $room_blocks[0]['innerBlocks'][0]['attrs']['title'] = 'Kundenseitig geändert';
    $saved_room_post = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Compiler Room Tree Test', 'post_content' => serialize_blocks( $room_blocks ) ) ), true );
    T::ok( ! is_wp_error( $saved_room_post ) && $saved_room_post > 0, 'Customer-edited card tree can be saved in an isolated WordPress draft' );
    if ( ! is_wp_error( $saved_room_post ) ) {
        $saved_room_tree = parse_blocks( get_post( $saved_room_post )->post_content );
        T::same( 'Kundenseitig geändert', $saved_room_tree[0]['innerBlocks'][0]['attrs']['title'], 'Edited card title survives save and reopen' );
        wp_delete_post( $saved_room_post, true );
    }
}
$orphan_room = $native_room_tree;
$orphan_room['nodes'] = $orphan_room['nodes'][0]['children'];
T::ok( ! Design_Compiler::compile( $orphan_room )['ready_for_draft'], 'Orphan tfv/card cannot appear outside its native parent' );
$wrong_room_child = $native_room_tree;
$wrong_room_child['nodes'][0]['children'][1]['name'] = 'tfv/hero';
T::ok( ! Design_Compiler::compile( $wrong_room_child )['ready_for_draft'], 'Unsupported TFV child block is rejected' );
$styled_room_child = $native_room_tree;
$styled_room_child['nodes'][0]['children'][0]['source_style'] = 'transform:rotate(3deg)';
T::ok( ! Design_Compiler::compile( $styled_room_child )['ready_for_draft'], 'Unmapped CSS on a nested card blocks unsafe import' );
$foreign_room_image = $native_room_tree;
$foreign_room_image['nodes'][0]['children'][0]['attributes']['imageUrl'] = 'https://example.org/unlicensed.jpg';
T::ok( ! Design_Compiler::compile( $foreign_room_image )['ready_for_draft'], 'Remote image cannot be silently rendered without a local image Media ID' );
$too_many_room_cards = $native_room_tree;
$too_many_room_cards['nodes'][0]['children'] = array_fill( 0, 13, $native_room_tree['nodes'][0]['children'][0] );
T::ok( ! Design_Compiler::compile( $too_many_room_cards )['ready_for_draft'], 'Unbounded child card trees are rejected' );
$collection_cards = $native_room_tree;
$collection_cards['nodes'][0]['attributes']['source'] = 'collection';
T::ok( ! Design_Compiler::compile( $collection_cards )['ready_for_draft'], 'Dynamic collection cards cannot silently accept manual source children' );
$empty_room_cards = $native_room_tree;
$empty_room_cards['nodes'][0]['children'] = array();
T::ok( ! Design_Compiler::compile( $empty_room_cards )['ready_for_draft'], 'Missing native inner cards are rejected' );
$untitled_room_cards = $native_room_tree;
unset( $untitled_room_cards['nodes'][0]['children'][0]['attributes']['title'] );
T::ok( ! Design_Compiler::compile( $untitled_room_cards )['ready_for_draft'], 'Native card requires visible, editable title' );

$bad_mode = Studio::run( 'compile-design', array( 'document' => $source, 'mode' => 'publish' ) );
T::error( $bad_mode, 'Publish mode is forbidden' );
