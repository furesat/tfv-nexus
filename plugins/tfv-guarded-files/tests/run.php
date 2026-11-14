<?php
/**
 * Minimal isolated integration tests. No WordPress instance or network is needed.
 */
error_reporting( E_ALL );
$production_opt_in_test = isset( $argv ) && in_array( '--allow-production', $argv, true );
if ( $production_opt_in_test ) {
    define( 'TFV_GUARDED_FILES_ALLOW_PRODUCTION', true );
}

$root = sys_get_temp_dir() . '/tfv-guarded-tests-' . bin2hex( random_bytes( 6 ) );
$site = $root . '/website';
$content = $site . '/wp-content';
$plugin = $content . '/plugins/example-plugin';
$backup = $root . '/private-backups';
mkdir( $plugin, 0700, true );
mkdir( $backup, 0700, true );
file_put_contents( $plugin . '/style.css', "body { color: red; }\n" );
file_put_contents( $plugin . '/settings.json', "{\"enabled\":true}\n" );
file_put_contents( $plugin . '/main.php', "<?php echo 'original';\n" );
file_put_contents( $root . '/secret.css', "secret\n" );
symlink( $root . '/secret.css', $plugin . '/link.css' );

define( 'ABSPATH', $site . '/' );
define( 'WP_CONTENT_DIR', $content );
define( 'TFV_GUARDED_FILES_ALLOWED_ROOTS', array( 'plugins/example-plugin' ) );
define( 'TFV_GUARDED_FILES_BACKUP_DIR', $backup );
define( 'TFV_GUARDED_FILES_PHP_CLI', PHP_BINARY );
define( 'TFV_GUARDED_FILES_WRITE_ENABLED', true );

$GLOBALS['tfv_test_abilities'] = array();
$GLOBALS['tfv_test_transients'] = array();
$GLOBALS['tfv_test_multisite'] = false;
$GLOBALS['tfv_test_user'] = 42;
$GLOBALS['tfv_test_blog'] = 7;
$GLOBALS['tfv_test_environment'] = 'staging';
$GLOBALS['tfv_test_superadmin'] = true;
$GLOBALS['tfv_test_can_manage'] = true;
class WP_Error {
    public $code;
    public $message;
    public function __construct( $code, $message ) {
        $this->code = $code;
        $this->message = $message;
    }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( $name, $callback ) {}
function wp_register_ability_category( $name, $options ) {}
function wp_register_ability( $name, $options ) { $GLOBALS['tfv_test_abilities'][ $name ] = $options; }
function get_current_user_id() { return $GLOBALS['tfv_test_user']; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function wp_get_environment_type() { return $GLOBALS['tfv_test_environment']; }
function get_current_blog_id() { return $GLOBALS['tfv_test_blog']; }
function is_multisite() { return $GLOBALS['tfv_test_multisite']; }
function is_super_admin() { return $GLOBALS['tfv_test_superadmin']; }
function current_user_can( $cap ) { return $GLOBALS['tfv_test_can_manage']; }
function set_transient( $name, $value, $ttl ) { $GLOBALS['tfv_test_transients'][ $name ] = $value; return true; }
function get_transient( $name ) { return isset( $GLOBALS['tfv_test_transients'][ $name ] ) ? $GLOBALS['tfv_test_transients'][ $name ] : false; }
function delete_transient( $name ) { unset( $GLOBALS['tfv_test_transients'][ $name ] ); return true; }

require_once dirname( __DIR__ ) . '/includes/class-tfv-nexus-file-lock.php';
require_once dirname( __DIR__ ) . '/includes/class-tfv-nexus-approval.php';
require_once dirname( __DIR__ ) . '/includes/class-tfv-guarded-files.php';

$tests = 0;
function check( $predicate, $message ) {
    global $tests;
    ++$tests;
    if ( ! $predicate ) {
        throw new RuntimeException( 'FAIL: ' . $message );
    }
}
function error_code( $value, $code ) {
    return is_wp_error( $value ) && $value->code === 'tfv_guarded_' . $code;
}
function preview_change( $path, $before, $after ) {
    return TFV_Guarded_Files::preview( array(
        'path' => $path,
        'expected_sha256' => hash( 'sha256', $before ),
        'new_content' => $after,
    ) );
}
function approve_preview_as_human( $token ) {
    $key = TFV_Guarded_Files::PREFIX . $token;
    $record = $GLOBALS['tfv_test_transients'][ $key ];
    $record['approved_by'] = get_current_user_id();
    $record['approved_at'] = time();
    $GLOBALS['tfv_test_transients'][ $key ] = $record;
}

try {
    TFV_Guarded_Files::category();
    TFV_Guarded_Files::abilities();
    check( count( $GLOBALS['tfv_test_abilities'] ) === 7, 'seven abilities registered with bounded source read' );
    foreach ( $GLOBALS['tfv_test_abilities'] as $ability ) {
        check( isset( $ability['meta']['annotations']['readonly'], $ability['meta']['annotations']['destructive'] ), 'explicit safety annotations' );
        check( is_callable( $ability['permission_callback'] ), 'permission callback exists' );
    }

    $source_read = TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/example-plugin/style.css',
        'offset' => 0,
        'length' => 6,
    ) );
    check( is_array( $source_read ) && $source_read['content'] === 'body {', 'read-source returns exact bounded excerpt' );
    check( $source_read['has_more'] === true && $source_read['next_offset'] === 6, 'read-source paginates deterministically' );
    check( $source_read['sha256'] === hash( 'sha256', "body { color: red; }\n" ), 'read-source includes current checksum' );
    $source_end = TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/example-plugin/style.css', 'offset' => 6, 'length' => 100,
    ) );
    check( is_array( $source_end ) && $source_end['has_more'] === false, 'read-source ends exactly at file boundary' );
    check( error_code( TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/example-plugin/style.css', 'length' => 12001,
    ) ), 'range' ), 'read-source rejects oversized excerpts' );
    check( error_code( TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/example-plugin/style.css', 'offset' => 999,
    ) ), 'range' ), 'read-source rejects offsets beyond EOF' );
    check( error_code( TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/example-plugin/link.css',
    ) ), 'symlink' ), 'read-source rejects symlink targets' );
    check( error_code( TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/other-plugin/other.php',
    ) ), 'allowlist' ), 'read-source refuses non-allowlisted plugins' );
    check( error_code( TFV_Guarded_Files::read_source( array(
        'path' => 'plugins/example-plugin/.env',
    ) ), 'path' ), 'read-source refuses hidden files' );

    $before = "body { color: red; }\n";
    $after = "body { color: blue; }\n";
    $path = 'plugins/example-plugin/style.css';
    $inspection = TFV_Guarded_Files::inspect( array( 'path' => $path ) );
    check( is_array( $inspection ) && $inspection['sha256'] === hash( 'sha256', $before ), 'inspection returns exact checksum' );
    check( $inspection['content_exposed'] === false && $inspection['size_bytes'] === strlen( $before ), 'inspection exposes metadata, not source' );
    $literal = TFV_Guarded_Files::preview_replace( array(
        'path' => $path,
        'expected_sha256' => $inspection['sha256'],
        'find' => 'color: red',
        'replace' => 'color: blue',
    ) );
    check( is_array( $literal ) && $literal['new_sha256'] === hash( 'sha256', $after ), 'literal replacement previews same bytes' );
    check( file_get_contents( $plugin . '/style.css' ) === $before, 'literal replacement is preview only' );
    $ambiguous = TFV_Guarded_Files::preview_replace( array(
        'path' => $path,
        'expected_sha256' => $inspection['sha256'],
        'find' => 'o',
        'replace' => 'X',
    ) );
    check( error_code( $ambiguous, 'ambiguous' ), 'ambiguous search text is refused' );
    $wrong_sha = TFV_Guarded_Files::preview_replace( array(
        'path' => $path,
        'expected_sha256' => hash( 'sha256', 'wrong' ),
        'find' => 'color: red',
        'replace' => 'color: blue',
    ) );
    check( error_code( $wrong_sha, 'stale' ), 'literal edit requires fresh checksum' );

    $preview = preview_change( $path, $before, $after );
    check( is_array( $preview ) && strlen( $preview['preview_token'] ) === 64, 'preview produced one-time token' );
    check( file_get_contents( $plugin . '/style.css' ) === $before, 'preview does not write production' );
    check( $preview['summary']['removed_lines'] === 1, 'preview summarizes changed lines' );
    check( $preview['new_sha256'] === hash( 'sha256', $after ), 'preview SHA correct' );

    $unapproved = TFV_Guarded_Files::apply( array(
        'preview_token' => $preview['preview_token'],
        'confirmation' => $preview['confirmation'],
    ) );
    check( error_code( $unapproved, 'approval' ), 'agent cannot apply before browser approval' );
    check( file_get_contents( $plugin . '/style.css' ) === $before, 'unapproved preview never touches source' );
    approve_preview_as_human( $preview['preview_token'] );
    $wrong = TFV_Guarded_Files::apply( array(
        'preview_token' => $preview['preview_token'],
        'confirmation' => 'APPLY wrong',
    ) );
    check( error_code( $wrong, 'confirmation' ), 'wrong confirmation denied' );
    check( file_get_contents( $plugin . '/style.css' ) === $before, 'wrong confirmation no write' );

    $applied = TFV_Guarded_Files::apply( array(
        'preview_token' => $preview['preview_token'],
        'confirmation' => $preview['confirmation'],
    ) );
    check( isset( $applied['applied'] ) && $applied['applied'] === true, 'preview applied' );
    check( file_get_contents( $plugin . '/style.css' ) === $after, 'file changed once' );
    check( is_file( $backup . '/' . $applied['backup_id'] . '.bak' ), 'private backup exists' );
    $manifest_json = file_get_contents( $backup . '/' . $applied['backup_id'] . '.json' );
    $manifest = json_decode( $manifest_json, true );
    check( isset( $manifest['state'] ) && $manifest['state'] === 'applied', 'manifest was atomically finalized only after successful replacement' );
    check( isset( $manifest['applied_at'] ), 'completed manifest has application timestamp' );
    $history = TFV_Guarded_Files::list_changes();
    check( is_array( $history ) && count( $history['changes'] ) === 1, 'actor-scoped change manifest visible' );
    check( $history['changes'][0]['backup_id'] === $applied['backup_id'], 'history identifies exact backup' );
    check( ! isset( $history['changes'][0]['content'] ), 'change history never reveals source bytes' );

    $GLOBALS['tfv_test_user'] = 43;
    $other_user_history = TFV_Guarded_Files::list_changes();
    check( empty( $other_user_history['changes'] ), 'another administrator cannot list this actor history' );
    $GLOBALS['tfv_test_user'] = 42;
    $GLOBALS['tfv_test_blog'] = 8;
    $other_blog_history = TFV_Guarded_Files::list_changes();
    check( empty( $other_blog_history['changes'] ), 'another blog cannot list this blog history' );
    $GLOBALS['tfv_test_blog'] = 7;

    $replay = TFV_Guarded_Files::apply( array(
        'preview_token' => $preview['preview_token'],
        'confirmation' => $preview['confirmation'],
    ) );
    check( error_code( $replay, 'expired' ), 'one-time token cannot be replayed' );

    $rollback_bad = TFV_Guarded_Files::rollback( array(
        'backup_id' => $applied['backup_id'],
        'expected_sha256' => hash( 'sha256', 'wrong' ),
    ) );
    check( error_code( $rollback_bad, 'stale' ), 'rollback needs exact target checksum' );
    $rolled = TFV_Guarded_Files::rollback( array(
        'backup_id' => $applied['backup_id'],
        'expected_sha256' => hash( 'sha256', $after ),
    ) );
    check( isset( $rolled['rolled_back'] ) && $rolled['rolled_back'], 'rollback completed' );
    check( file_get_contents( $plugin . '/style.css' ) === $before, 'original content restored' );
    $history_after_rollback = TFV_Guarded_Files::list_changes();
    check( ! empty( $history_after_rollback['changes'][0]['rolled_back_at'] ), 'history records completed rollback' );
    check( error_code( TFV_Guarded_Files::rollback( array( 'backup_id' => $applied['backup_id'], 'expected_sha256' => hash( 'sha256', $after ) ) ), 'backup' ), 'rollback cannot be replayed' );

    $stale = preview_change( $path, $before, $after );
    approve_preview_as_human( $stale['preview_token'] );
    file_put_contents( $plugin . '/style.css', "body { color: green; }\n" );
    check( error_code( TFV_Guarded_Files::apply( array( 'preview_token' => $stale['preview_token'], 'confirmation' => $stale['confirmation'] ) ), 'stale' ), 'stale preview denied' );
    check( file_get_contents( $plugin . '/style.css' ) === "body { color: green; }\n", 'stale preview preserved other edit' );

    check( error_code( preview_change( '../wp-config.php', 'x', 'y' ), 'path' ), 'path traversal denied' );
    check( error_code( preview_change( 'plugins/example-plugin/link.css', 'secret', 'new' ), 'symlink' ), 'symlink denied' );
    check( error_code( preview_change( 'plugins/easy-mcp-ai/easy-mcp-ai.php', 'x', 'y' ), 'path' ) || error_code( preview_change( 'plugins/easy-mcp-ai/easy-mcp-ai.php', 'x', 'y' ), 'allowlist' ), 'MCP self edit denied' );
    check( error_code( preview_change( 'plugins/other-plugin/style.css', 'x', 'y' ), 'allowlist' ), 'unapproved plugin denied' );
    check( error_code( preview_change( 'plugins/example-plugin/.env', 'x', 'y' ), 'path' ), 'dotfile denied' );
    check( error_code( preview_change( 'plugins/example-plugin/settings.json', "{\"enabled\":true}\n", '{invalid json' ), 'json' ), 'invalid JSON denied' );
    check( error_code( preview_change( 'plugins/example-plugin/main.php', "<?php echo 'original';\n", "<?php function broken( {\n" ), 'lint' ), 'invalid PHP syntax denied' );
    check( is_array( preview_change( 'plugins/example-plugin/main.php', "<?php echo 'original';\n", "<?php echo 'valid';\n" ) ), 'valid PHP passed lint' );

    $GLOBALS['tfv_test_multisite'] = true;
    $GLOBALS['tfv_test_superadmin'] = false;
    check( error_code( preview_change( $path, "body { color: green; }\n", $before ), 'permission' ), 'non-superadmin denied in multisite' );
    $GLOBALS['tfv_test_superadmin'] = true;
    $GLOBALS['tfv_test_can_manage'] = false;
    check( error_code( preview_change( $path, "body { color: green; }\n", $before ), 'permission' ), 'missing capability denied' );
    $GLOBALS['tfv_test_multisite'] = false;
    $GLOBALS['tfv_test_can_manage'] = true;
    $GLOBALS['tfv_test_superadmin'] = true;
    $lock1 = TFV_Nexus_File_Lock::acquire( $backup, $plugin . '/style.css' );
    check( is_resource( $lock1 ), 'exclusive lock acquired' );
    $lock2 = TFV_Nexus_File_Lock::acquire( $backup, $plugin . '/style.css' );
    check( is_wp_error( $lock2 ) && $lock2->code === 'tfv_nexus_conflict', 'concurrent agent edit fails closed' );
    TFV_Nexus_File_Lock::release( $lock1 );

    $expired = preview_change( $path, "body { color: green; }\n", $before );
    $key = TFV_Guarded_Files::PREFIX . $expired['preview_token'];
    $GLOBALS['tfv_test_transients'][ $key ]['created_at'] = time() - TFV_Guarded_Files::TTL - 1;
    approve_preview_as_human( $expired['preview_token'] );
    check( error_code( TFV_Guarded_Files::apply( array(
        'preview_token' => $expired['preview_token'],
        'confirmation' => $expired['confirmation'],
    ) ), 'expired' ), 'expired previews cannot be artificially extended' );
    $GLOBALS['tfv_test_environment'] = 'production';
    $production_read = TFV_Guarded_Files::read_source( array( 'path' => $path, 'length' => 4 ) );
    check( is_array( $production_read ) && $production_read['content'] === 'body', 'bounded allowlisted source inspection remains available in production' );
    $prod_preview = preview_change( $path, "body { color: green; }\n", $before );
    check( is_array( $prod_preview ) && $prod_preview['write_enabled'] === $production_opt_in_test, 'production write requires separate explicit wp-config opt-in' );
    $prod_result = TFV_Guarded_Files::apply( array(
        'preview_token' => $expired['preview_token'],
        'confirmation' => $expired['confirmation'],
    ) );
    check( error_code( $prod_result, $production_opt_in_test ? 'expired' : 'disabled' ), 'production write gate follows explicit opt-in and still enforces preview expiry' );
    $GLOBALS['tfv_test_environment'] = 'staging';
    $permission_preview = preview_change( $path, "body { color: green; }\n", $before );
    approve_preview_as_human( $permission_preview['preview_token'] );
    chmod( $backup, 0755 );
    $insecure_backup = TFV_Guarded_Files::apply( array(
        'preview_token' => $permission_preview['preview_token'],
        'confirmation' => $permission_preview['confirmation'],
    ) );
    check( error_code( $insecure_backup, 'backup' ), 'private backup directory must have 0700 permissions' );
    chmod( $backup, 0700 );
    check( file_get_contents( $plugin . '/style.css' ) === "body { color: green; }\n", 'insecure backup setup did not change source' );

    echo 'PASS: ' . $tests . " security and lifecycle assertions\n";
} finally {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ( $it as $item ) {
        if ( $item->isDir() && ! $item->isLink() ) {
            rmdir( $item->getPathname() );
        } else {
            unlink( $item->getPathname() );
        }
    }
    rmdir( $root );
}
