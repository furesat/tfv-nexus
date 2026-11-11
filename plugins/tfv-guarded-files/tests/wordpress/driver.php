<?php
/** CLI-only driver for an explicitly marked, disposable WordPress installation. */
if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
if ( ! defined( 'ABSPATH' ) ) {
    $root = getenv( 'TFV_TEST_WP_ROOT' );
    if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 1 ); }
    $_SERVER['DOCUMENT_ROOT'] = $root;
    $_SERVER['HTTP_HOST'] = 'localhost:18974';
    $_SERVER['REQUEST_URI'] = '/';
    require $root . '/wp-load.php';
}
if ( ! defined( 'TFV_NEXUS_ISOLATED_TESTS' ) || true !== TFV_NEXUS_ISOLATED_TESTS || 'staging' !== wp_get_environment_type() ) {
    exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$args = json_decode( getenv( 'TFV_TEST_ARGS' ) ?: '{}', true );
$action = getenv( 'TFV_TEST_ACTION' );
wp_set_current_user( isset( $args['user'] ) ? (int) $args['user'] : 1 );
if ( isset( $args['site'] ) ) {
    switch_to_blog( (int) $args['site'] );
}
$result = null;
switch ( $action ) {
    case 'info':
        $result = array( 'php' => PHP_VERSION, 'home' => home_url(), 'private' => TFV_GUARDED_FILES_BACKUP_DIR, 'wordpress' => get_bloginfo( 'version' ), 'multisite' => is_multisite(), 'site' => get_current_blog_id(), 'permission' => TFV_Guarded_Files::permission(), 'abilities' => array_keys( wp_get_abilities() ), 'active' => is_plugin_active_for_network( 'tfv-guarded-files/tfv-guarded-files.php' ) );
        break;
    case 'users':
        $result = array();
        foreach ( array( 'site-admin' => 'administrator', 'editor' => 'editor', 'other-owner' => 'administrator' ) as $login => $role ) {
            $id = username_exists( $login );
            if ( ! $id ) {
                $id = wp_create_user( $login, wp_generate_password( 32 ), $login . '@example.test' );
                $user = new WP_User( $id );
                $user->set_role( $role );
            }
            if ( 'other-owner' === $login ) {
                grant_super_admin( $id );
            }
            $result[ $login ] = $id;
        }
        break;
    case 'expire':
        $key = TFV_Guarded_Files::PREFIX . $args['token'];
        $record = get_transient( $key );
        $record['created_at'] = time() - TFV_Guarded_Files::TTL - 1;
        set_transient( $key, $record, 60 );
        $result = true;
        break;
    case 'record':
        $record = TFV_Nexus_Approval::record( $args['token'] );
        $result = $record ? array( 'approved' => ! empty( $record['approved_by'] ), 'site' => $record['site'], 'user' => $record['user'] ) : false;
        break;
    case 'hold-lock':
        $lock = TFV_Nexus_File_Lock::acquire( TFV_GUARDED_FILES_BACKUP_DIR, realpath( WP_CONTENT_DIR . '/' . $args['path'] ) );
        if ( is_wp_error( $lock ) ) { $result = $lock; break; }
        file_put_contents( $args['ready'], 'ready' );
        $deadline = microtime( true ) + 15;
        while ( ! file_exists( $args['release'] ) && microtime( true ) < $deadline ) { usleep( 10000 ); }
        TFV_Nexus_File_Lock::release( $lock );
        $result = true;
        break;
    case 'ability':
        $ability = wp_get_ability( 'tfv-guarded-files/' . $args['name'] );
        $result = $ability->execute( isset( $args['input'] ) ? $args['input'] : array() );
        break;
    default:
        $methods = array( 'inspect', 'preview', 'preview_replace', 'apply', 'rollback', 'list_changes' );
        if ( ! in_array( $action, $methods, true ) ) { throw new RuntimeException( 'Unknown test action' ); }
        $result = call_user_func( array( 'TFV_Guarded_Files', $action ), isset( $args['input'] ) ? $args['input'] : array() );
}
if ( is_wp_error( $result ) ) {
    $result = array( 'error' => $result->get_error_code(), 'message' => $result->get_error_message() );
}
echo "\nTFV_RESULT=" . wp_json_encode( $result ) . "\n";
