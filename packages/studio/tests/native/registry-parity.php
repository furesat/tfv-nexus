<?php
/**
 * Check that the pinned legacy tool implementation files remain bundled.
 * This is a source inventory check, not an execution or permissions test.
 */
$root = dirname( __DIR__, 4 );
$legacy = $root . '/sources/tfv-dynamic-studio/research/easy-mcp-ai/upstream/includes/tools';
$native = dirname( __DIR__, 2 ) . '/includes/native/vendor/includes/tools';
if ( ! is_dir( $legacy ) || ! is_dir( $native ) ) {
    fwrite( STDERR, "The pinned legacy and native source trees are required.\n" );
    exit( 2 );
}
$missing = array();
$compared = 0;
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $legacy, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
    if ( ! $file->isFile() || 'php' !== strtolower( $file->getExtension() ) ) {
        continue;
    }
    $relative = substr( $file->getPathname(), strlen( $legacy ) + 1 );
    ++$compared;
    if ( ! is_file( $native . '/' . $relative ) ) {
        $missing[] = $relative;
    }
}
if ( ! $compared || $missing ) {
    fwrite( STDERR, 'Legacy tool files missing from native bundle: ' . implode( ', ', $missing ) . "\n" );
    exit( 1 );
}
echo "Native bundle contains all {$compared} pinned legacy tool PHP files.\n";
