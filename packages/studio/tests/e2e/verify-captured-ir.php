<?php
/**
 * Test: browser DOM capture -> source IR -> actual WordPress compiler.
 * This runner is read-only; use a disposable WordPress installation.
 */
$_SERVER['HTTP_HOST'] = getenv( 'WP_HOST' ) ?: 'localhost:8080';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
$ir = json_decode( file_get_contents( $argv[2] ), true );
if ( ! is_array( $ir ) ) {
    fwrite( STDERR, "Capture did not produce valid JSON.\n" );
    exit( 1 );
}
$result = \TFV\Studio\Design_Compiler::compile( $ir );
if ( is_wp_error( $result ) ) {
    fwrite( STDERR, "Compiler error: " . $result->get_error_message() . "\n" );
    exit( 1 );
}
$expect_blocked = isset( $argv[3] ) && 'blocked' === $argv[3];
if ( $expect_blocked ) {
    if ( $result['ready_for_draft'] || empty( $result['report']['blockers'] ) ) {
        fwrite( STDERR, "Unsupported CSS was silently accepted.\n" );
        exit( 1 );
    }
    echo 'CSS fail-closed check passed: ' . count( $result['report']['blockers'] ) . " blockers.\n";
    exit( 0 );
}
$expect_responsive = isset( $argv[3] ) && 'responsive' === $argv[3];
if ( $expect_responsive ) {
    if ( ! $result['ready_for_draft'] ||
        false === strpos( $result['markup'], '"tfvResponsive":{"mobile":{"textAlign":"center"}}' ) ) {
        fwrite( STDERR, "Mobile 600px CSS did not compile into Studio responsive controls.\n" );
        exit( 1 );
    }
    echo "Exact mobile media query mapped to editable Studio responsive controls.\n";
    exit( 0 );
}
if ( ! $result['ready_for_draft'] ) {
    fwrite( STDERR, "Source fixture cannot compile: " . wp_json_encode( $result['report']['blockers'] ) . "\n" );
    exit( 1 );
}
$blocks = parse_blocks( $result['markup'] );
if ( 'core/group' !== $blocks[0]['blockName']
    || 'core/heading' !== $blocks[0]['innerBlocks'][0]['blockName']
    || 'core/paragraph' !== $blocks[0]['innerBlocks'][1]['blockName']
    || 5 !== count( $result['report']['native_style_mappings'] ) ) {
    fwrite( STDERR, "Source fixture did not produce the required native blocks and typography mappings.\n" );
    exit( 1 );
}
echo 'Source capture passed: ' . count( $result['report']['native_style_mappings'] ) . " native CSS mappings, 0 blockers.\n";
