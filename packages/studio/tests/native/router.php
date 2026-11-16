<?php
// Disposable PHP development server routing. Never ship in the runtime ZIP.
$root = getenv( 'WP_ROOT' );
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( '/native-oauth-callback' === $path ) {
    header( 'Content-Type: text/plain' );
    echo 'Disposable OAuth callback received.';
    return true;
}
if ( is_file( $root . $path ) ) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
