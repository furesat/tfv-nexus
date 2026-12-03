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


/* ACHT Wilde Küche: native, editable split, typography, menu prices and caption. */
$acht_ir = array(
    'schema' => Design_Compiler::SCHEMA,
    'nodes'  => array(
        array(
            'type'       => 'tfv-block',
            'name'       => 'tfv/editorial-split',
            'attributes' => array( 'ratio' => '49-51', 'minHeight' => 780 ),
            'children'   => array(
                array( 'type' => 'group', 'children' => array(
                    array( 'type' => 'paragraph', 'text' => 'Photo licensed separately' ),
                ) ),
                array( 'type' => 'group', 'children' => array(
                    array( 'type' => 'heading', 'text' => 'Wald. Feuer. Teller.', 'source_style' => 'font-family:"Playfair Display",Georgia,serif;font-weight:400;letter-spacing:-0.08em' ),
                    array( 'type' => 'paragraph', 'text' => 'Wild aus verantwortungsvoller Herkunft.', 'source_style' => 'font-family:"DM Sans",Arial,sans-serif;font-size:18px;line-height:1.65' ),
                    array( 'type' => 'columns', 'children' => array(
                        array( 'type' => 'column', 'width' => '80%', 'children' => array(
                            array( 'type' => 'heading', 'level' => 3, 'text' => 'Hirschragout aus dem Kupfertopf', 'source_style' => 'font-family:"Playfair Display";font-size:17px' ),
                            array( 'type' => 'paragraph', 'text' => 'Preiselbeeren · Serviettenknödel' ),
                        ) ),
                        array( 'type' => 'column', 'width' => '20%', 'children' => array(
                            array( 'type' => 'paragraph', 'text' => '€ 29', 'source_style' => 'text-align:right;font-family:"Barlow Condensed";font-weight:700;font-size:19px' ),
                        ) ),
                    ) ),
                ) ),
            ),
        ),
    ),
);
$acht_preview = Design_Compiler::compile( $acht_ir );
T::ok( ! is_wp_error( $acht_preview ) && $acht_preview['ready_for_draft'], 'ACHT editorial menu compiles into native Gutenberg and Studio blocks' );
if ( is_array( $acht_preview ) ) {
    $acht_parsed = array_values( array_filter( parse_blocks( $acht_preview['markup'] ), static function ( $b ) { return ! empty( $b['blockName'] ); } ) );
    T::same( 'tfv/editorial-split', $acht_parsed[0]['blockName'], 'Actual TFV split is the top-level block' );
    T::same( '49-51', $acht_parsed[0]['attrs']['ratio'], 'Source 49/51 ratio survives as an editor control' );
    T::same( 2, count( $acht_parsed[0]['innerBlocks'] ), 'Both separate editorial regions remain editable groups' );
    T::contains( 'has-tfv-font-playfair-display-font-family', $acht_preview['markup'], 'Self-hosted Playfair font family maps to Gutenberg' );
    T::contains( 'has-tfv-font-dm-sans-font-family', $acht_preview['markup'], 'Self-hosted DM Sans font family maps to Gutenberg' );
    T::contains( 'has-tfv-font-barlow-condensed-font-family', $acht_preview['markup'], 'Licensed self-hosted Barlow maps to Gutenberg' );
    T::contains( 'has-text-align-right', $acht_preview['markup'], 'Source prices remain right-aligned in a native column' );
    T::same( 'unverified', $acht_preview['report']['visual_fidelity'], 'Structural acceptance does not claim visual parity' );
}
T::contains( 'is-style-tfv-overlay-caption', \TFV\Studio\Markup::image( 'https://example.com/dining.jpg', 'Cuisine', 17, 'is-style-tfv-overlay-caption', 'SYMBOLBILD · SAISONALE KÜCHE', 'overlay' ), 'Core image style allows a switchable overlay' );
T::contains( '<figcaption class="wp-element-caption">SYMBOLBILD', \TFV\Studio\Markup::image( 'https://example.com/dining.jpg', 'Cuisine', 17, 'is-style-tfv-overlay-caption', 'SYMBOLBILD · SAISONALE KÜCHE', 'overlay' ), 'Caption text stays in the editable image instead of becoming a paragraph below' );
$acht_bad_split = $acht_ir;
$acht_bad_split['nodes'][0]['children'][] = array( 'type' => 'group', 'children' => array() );
T::ok( ! Design_Compiler::compile( $acht_bad_split )['ready_for_draft'], 'Unverified three-panel split cannot silently compile' );
$acht_unmapped_font = $acht_ir;
$acht_unmapped_font['nodes'][0]['children'][1]['children'][0]['source_style'] = 'font-family:UnknownFace';
T::ok( ! Design_Compiler::compile( $acht_unmapped_font )['ready_for_draft'], 'Unknown font blocks rather than silently falling back' );
$acht_unmapped_css = $acht_ir;
$acht_unmapped_css['nodes'][0]['children'][1]['children'][0]['source_style'] = 'font-family:"Playfair Display";filter:blur(2px)';
T::ok( ! Design_Compiler::compile( $acht_unmapped_css )['ready_for_draft'], 'Unmapped design effect remains a visible fidelity blocker' );

$bad_mode = Studio::run( 'compile-design', array( 'document' => $source, 'mode' => 'publish' ) );
T::error( $bad_mode, 'Publish mode is forbidden' );
