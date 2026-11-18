<?php
/**
 * Read-only Design Compiler fixtures for real Gutenberg editor validation.
 * Runs only in a disposable WordPress CI installation.
 */
$_SERVER['HTTP_HOST'] = getenv( 'WP_HOST' ) ?: 'localhost:8080';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
wp_set_current_user( 1 );
$documents = array(
    'native headings and paragraphs' => array(
        'schema' => \TFV\Studio\Design_Compiler::SCHEMA,
        'nodes' => array(
            array( 'type' => 'heading', 'level' => 1, 'text' => 'Gutenberg Design Compiler', 'source_style' => 'font-size:48px;line-height:1.15;text-align: center;', 'responsive' => array( 'mobile' => array( 'textAlign' => 'center' ) ) ),
            array( 'type' => 'paragraph', 'text' => 'Einfach änderbar.', 'source_style' => 'font-size:1.125rem;text-align: right;' ),
            array( 'type' => 'heading', 'level' => 3, 'text' => 'Herzlich willkommen', 'source_style' => 'text-align: left' ),
        ),
    ),
    'nested native layout' => array(
        'schema' => \TFV\Studio\Design_Compiler::SCHEMA,
        'nodes' => array(
            array(
                'type' => 'section',
                'children' => array(
                    array( 'type' => 'heading', 'level' => 2, 'text' => 'Adria Erleben' ),
                    array( 'type' => 'paragraph', 'html' => 'Entdecke <strong>Kroatien</strong>.' ),
                    array( 'type' => 'columns', 'children' => array(
                        array( 'type' => 'column', 'width' => '40%', 'children' => array( array( 'type' => 'paragraph', 'text' => 'Welt' ) ) ),
                        array( 'type' => 'column', 'width' => '60%', 'children' => array( array( 'type' => 'heading', 'level' => 3, 'text' => 'Reisen' ) ) ),
                    ) ),
                    array( 'type' => 'buttons', 'items' => array( array( 'text' => 'Mehr erfahren', 'url' => 'https://example.org/reisen/' ) ) ),
                    array( 'type' => 'list', 'items' => array( 'Istrien', 'Kvarner' ) ),
                ),
            ),
        ),
    ),
);
$output = array();
foreach ( $documents as $name => $document ) {
    $result = \TFV\Studio\Design_Compiler::compile( $document );
    if ( is_wp_error( $result ) || ! $result['ready_for_draft'] ) {
        fwrite( STDERR, 'Could not compile ' . $name . PHP_EOL );
        exit( 1 );
    }
    $output[ $name ] = $result['markup'];
}
echo wp_json_encode( $output );
