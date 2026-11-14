<?php
/**
 * TFV Guarded Files: scoped file updates with no shell access and explicit backup.
 *
 * Companion plugin. It never modifies Easy MCP AI's vendored code.
 * Security defaults: no allowed roots, no writes, no backup location.
 */

defined( 'ABSPATH' ) || exit;

final class TFV_Guarded_Files {
    const MAX_BYTES = 262144;
    const TTL = 600;
    const PREFIX = 'tfv_guarded_';
    const EDITABLE = array( 'php', 'css', 'js', 'json', 'html', 'htm' );

    public static function boot() {
        add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
        add_action( 'wp_abilities_api_init', array( __CLASS__, 'abilities' ) );
        TFV_Nexus_Approval::boot();
    }

    public static function category() {
        if ( function_exists( 'wp_register_ability_category' ) ) {
            wp_register_ability_category( 'tfv-guarded-files', array(
                'label' => 'TFV Nexus | Guarded Files',
                'description' => 'Preview, validate, apply and roll back tightly scoped code changes.',
            ) );
        }
    }

    public static function permission( $input = array() ) {
        if ( function_exists( 'is_multisite' ) && is_multisite() ) {
            return is_super_admin() && current_user_can( 'manage_network_plugins' );
        }
        return current_user_can( 'manage_options' ) && current_user_can( 'edit_plugins' );
    }

    private static function schema( array $properties, array $required ) {
        return array(
            'type' => 'object',
            'properties' => $properties ? $properties : new stdClass(),
            'required' => $required,
            'additionalProperties' => false,
        );
    }

    public static function abilities() {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            return;
        }
        $str = array( 'type' => 'string' );
        $definitions = array(
            'list-file-changes' => array(
                'description' => 'List the current user and site recent change manifests from private backups, without returning source contents.',
                'properties' => array(),
                'required' => array(),
                'callback' => 'list_changes',
                'readonly' => true,
                'destructive' => false,
            ),
            'inspect-file' => array(
                'description' => 'Inspect a single allowlisted theme/plugin file; returns SHA-256, size and extension without exposing its contents.',
                'properties' => array( 'path' => $str ),
                'required' => array( 'path' ),
                'callback' => 'inspect',
                'readonly' => true,
                'destructive' => false,
            ),
            'read-source' => array(
                'description' => 'Read a bounded UTF-8 excerpt of an existing explicitly allowlisted source file. Only network super admins may call it; file modifications remain separately gated.',
                'properties' => array(
                    'path' => $str,
                    'offset' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => self::MAX_BYTES ),
                    'length' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 12000 ),
                ),
                'required' => array( 'path' ),
                'callback' => 'read_source',
                'readonly' => true,
                'destructive' => false,
            ),
            'preview-text-replace' => array(
                'description' => 'Safely prepare one literal, unique search/replace inside an existing allowlisted source file using its exact SHA-256 from inspect-file. Returns the same preview token as preview-file-change.',
                'properties' => array( 'path' => $str, 'expected_sha256' => $str, 'find' => $str, 'replace' => $str ),
                'required' => array( 'path', 'expected_sha256', 'find', 'replace' ),
                'callback' => 'preview_replace',
                'readonly' => false,
                'destructive' => false,
            ),
            'preview-file-change' => array(
                'description' => 'Preview one existing allowed theme/plugin file change. Returns a 10-minute actor-bound preview token and exact confirmation phrase; no live file is changed. PHP and JSON are validated before preview.',
                'properties' => array( 'path' => $str, 'expected_sha256' => $str, 'new_content' => $str ),
                'required' => array( 'path', 'expected_sha256', 'new_content' ),
                'callback' => 'preview',
                'readonly' => false, // Writes only an expiring preview transient.
                'destructive' => false,
            ),
            'apply-file-change' => array(
                'description' => 'Apply a previously previewed change after the same user explicitly approves it in the WordPress TFV Nexus admin screen. Requires write opt-in, path-specific lock and checksum recheck. Returns backup ID.',
                'properties' => array( 'preview_token' => $str, 'confirmation' => $str ),
                'required' => array( 'preview_token', 'confirmation' ),
                'callback' => 'apply',
                'readonly' => false,
                'destructive' => true,
            ),
            'rollback-file-change' => array(
                'description' => 'Restore an applied change from its private backup, only if the live file still has the applied SHA-256. Requires the backup ID and applied checksum.',
                'properties' => array( 'backup_id' => $str, 'expected_sha256' => $str ),
                'required' => array( 'backup_id', 'expected_sha256' ),
                'callback' => 'rollback',
                'readonly' => false,
                'destructive' => true,
            ),
        );
        foreach ( $definitions as $name => $entry ) {
            wp_register_ability( 'tfv-guarded-files/' . $name, array(
                'label' => ucwords( str_replace( '-', ' ', $name ) ),
                'description' => $entry['description'],
                'category' => 'tfv-guarded-files',
                'input_schema' => self::schema( $entry['properties'], $entry['required'] ),
                'execute_callback' => array( __CLASS__, $entry['callback'] ),
                'permission_callback' => array( __CLASS__, 'permission' ),
                'meta' => array(
                    'show_in_rest' => false,
                    'mcp' => array( 'public' => true, 'type' => 'tool' ),
                    'annotations' => array(
                        'readonly' => $entry['readonly'],
                        'destructive' => $entry['destructive'],
                        'idempotent' => false,
                    ),
                ),
            ) );
        }
    }

    private static function error( $code, $message ) {
        return new WP_Error( 'tfv_guarded_' . $code, $message );
    }

    private static function write_enabled() {
        // Production is denied by default, even on a lab site. The operator may
        // explicitly opt in through wp-config.php; every write still needs the
        // strict per-plugin allowlist, browser approval, private backup and SHA.
        $environment = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
        $development = in_array( $environment, array( 'local', 'development', 'staging' ), true );
        $production_opt_in = 'production' === $environment
            && defined( 'TFV_GUARDED_FILES_ALLOW_PRODUCTION' )
            && true === TFV_GUARDED_FILES_ALLOW_PRODUCTION;
        if ( ! $development && ! $production_opt_in ) {
            return false;
        }
        return defined( 'TFV_GUARDED_FILES_WRITE_ENABLED' ) && true === TFV_GUARDED_FILES_WRITE_ENABLED
            && ! ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS )
            && ! ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT );
    }

    private static function allowed_roots() {
        return defined( 'TFV_GUARDED_FILES_ALLOWED_ROOTS' ) && is_array( TFV_GUARDED_FILES_ALLOWED_ROOTS )
            ? TFV_GUARDED_FILES_ALLOWED_ROOTS : array();
    }

    private static function clean_path( $relative ) {
        if ( ! is_string( $relative ) || strlen( $relative ) > 512 || ! preg_match( '#^(themes|plugins)/[A-Za-z0-9_-]+(?:/[A-Za-z0-9_.-]+)+$#D', $relative ) ) {
            return self::error( 'path', 'Expected a path inside an explicitly allowed theme/plugin folder.' );
        }
        $segments = explode( '/', $relative );
        foreach ( $segments as $segment ) {
            if ( '.' === $segment || '..' === $segment || '.' === substr( $segment, 0, 1 ) ) {
                return self::error( 'path', 'Hidden files, dot segments and traversal are refused.' );
            }
        }
        if ( in_array( 'vendor', $segments, true ) || in_array( 'node_modules', $segments, true ) ) {
            return self::error( 'path', 'Dependency trees must be updated through GitHub, not file patching.' );
        }
        if ( in_array( $segments[1], array( 'easy-mcp-ai', 'tfv-guarded-files', 'tfv-nexus' ), true ) ) {
            return self::error( 'path', 'The MCP security plugins cannot edit themselves.' );
        }
        $ext = strtolower( pathinfo( $relative, PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, self::EDITABLE, true ) ) {
            return self::error( 'type', 'Only PHP, CSS, JS, JSON and HTML files are editable.' );
        }
        $granted = false;
        foreach ( self::allowed_roots() as $root ) {
            if ( ! is_string( $root ) || ! preg_match( '#^(themes|plugins)/[A-Za-z0-9_-]+$#D', $root ) ) {
                continue;
            }
            if ( 0 === strpos( $relative, $root . '/' ) ) {
                $granted = true;
                break;
            }
        }
        if ( ! $granted ) {
            return self::error( 'allowlist', 'This folder is not in TFV_GUARDED_FILES_ALLOWED_ROOTS.' );
        }
        $content = realpath( WP_CONTENT_DIR );
        if ( false === $content ) {
            return self::error( 'root', 'Cannot resolve wp-content.' );
        }
        $abs = $content;
        foreach ( $segments as $segment ) {
            $abs .= DIRECTORY_SEPARATOR . $segment;
            if ( is_link( $abs ) ) {
                return self::error( 'symlink', 'Symlink paths cannot be modified.' );
            }
        }
        $real = realpath( $abs );
        if ( false === $real || 0 !== strpos( $real, $content . DIRECTORY_SEPARATOR ) || ! is_file( $real ) || ! is_readable( $real ) ) {
            return self::error( 'target', 'Target must be an existing regular readable source file.' );
        }
        if ( filesize( $real ) > self::MAX_BYTES ) {
            return self::error( 'size', 'File exceeds the 256 KiB limit.' );
        }
        return $real;
    }

    private static function private_backup_dir() {
        if ( ! defined( 'TFV_GUARDED_FILES_BACKUP_DIR' ) || ! is_string( TFV_GUARDED_FILES_BACKUP_DIR ) ) {
            return self::error( 'backup', 'An absolute private backup directory must be configured.' );
        }
        $dir = realpath( TFV_GUARDED_FILES_BACKUP_DIR );
        $wp = realpath( ABSPATH );
        $content = realpath( WP_CONTENT_DIR );
        $document = isset( $_SERVER['DOCUMENT_ROOT'] ) ? realpath( $_SERVER['DOCUMENT_ROOT'] ) : false;
        if ( false === $dir || ! is_dir( $dir ) || ! is_writable( $dir ) || 0 !== strpos( $dir, DIRECTORY_SEPARATOR ) ) {
            return self::error( 'backup', 'Configured private backup directory must already exist and be writable.' );
        }
        foreach ( array( $wp, $content, $document ) as $forbidden ) {
            if ( false !== $forbidden && ( $dir === $forbidden || 0 === strpos( $dir, $forbidden . DIRECTORY_SEPARATOR ) ) ) {
                return self::error( 'backup', 'Backup directory must be outside WordPress and the document root.' );
            }
        }
        // Prevent source-code backups from being readable by other host users.
        if ( ( (int) fileperms( $dir ) & 0077 ) !== 0 ) {
            return self::error( 'backup', 'The private backup directory must have 0700 permissions.' );
        }
        return $dir;
    }

    private static function checked_content( $content, $path ) {
        if ( ! is_string( $content ) || strlen( $content ) > self::MAX_BYTES || false !== strpos( $content, "\0" ) ) {
            return self::error( 'content', 'Content is not text or exceeds 256 KiB.' );
        }
        if ( 'json' === strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
            json_decode( $content );
            if ( JSON_ERROR_NONE !== json_last_error() ) {
                return self::error( 'json', 'The new JSON is invalid.' );
            }
        }
        if ( 'php' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
            return true;
        }
        $dir = self::private_backup_dir();
        if ( is_wp_error( $dir ) ) {
            return $dir;
        }
        $cli = defined( 'TFV_GUARDED_FILES_PHP_CLI' ) ? TFV_GUARDED_FILES_PHP_CLI : PHP_BINARY;
        if ( ! is_string( $cli ) || ! is_file( $cli ) || ! is_executable( $cli ) || 0 !== strpos( $cli, '/' ) || ! function_exists( 'proc_open' ) ) {
            return self::error( 'lint', 'An executable absolute PHP CLI path and proc_open are required for PHP edits.' );
        }
        $temp = tempnam( $dir, 'tfv-lint-' );
        if ( false === $temp ) {
            return self::error( 'lint', 'Cannot create a private PHP lint file.' );
        }
        chmod( $temp, 0600 );
        try {
            if ( strlen( $content ) !== file_put_contents( $temp, $content, LOCK_EX ) ) {
                return self::error( 'lint', 'Cannot stage file for PHP lint.' );
            }
            $pipes = array();
            $process = proc_open( array( $cli, '-n', '-l', $temp ), array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
            if ( ! is_resource( $process ) ) {
                return self::error( 'lint', 'PHP CLI could not start.' );
            }
            fclose( $pipes[0] );
            $stdout = stream_get_contents( $pipes[1], 8192 );
            $stderr = stream_get_contents( $pipes[2], 8192 );
            fclose( $pipes[1] );
            fclose( $pipes[2] );
            if ( 0 !== proc_close( $process ) ) {
                return self::error( 'lint', 'PHP syntax validation failed: ' . substr( trim( $stderr . "\n" . $stdout ), 0, 500 ) );
            }
            return true;
        } finally {
            @unlink( $temp );
        }
    }

    private static function summary( $before, $after ) {
        $old = explode( "\n", $before );
        $new = explode( "\n", $after );
        $prefix = 0;
        while ( $prefix < count( $old ) && $prefix < count( $new ) && $old[ $prefix ] === $new[ $prefix ] ) {
            ++$prefix;
        }
        $suffix = 0;
        while ( $suffix < count( $old ) - $prefix && $suffix < count( $new ) - $prefix && $old[ count( $old ) - 1 - $suffix ] === $new[ count( $new ) - 1 - $suffix ] ) {
            ++$suffix;
        }
        return array(
            'first_changed_line' => $prefix + 1,
            'removed_lines' => count( $old ) - $prefix - $suffix,
            'added_lines' => count( $new ) - $prefix - $suffix,
            'old_excerpt' => substr( implode( "\n", array_slice( $old, $prefix, min( 20, count( $old ) - $prefix - $suffix ) ) ), 0, 2500 ),
            'new_excerpt' => substr( implode( "\n", array_slice( $new, $prefix, min( 20, count( $new ) - $prefix - $suffix ) ) ), 0, 2500 ),
        );
    }


    /**
     * Read recent manifests only; this is not a live filesystem health check.
     * Access limited to the user and blog that performed each change.
     */
    public static function list_changes( $args = array() ) {
        if ( ! self::permission() ) {
            return self::error( 'permission', 'Only an administrator can read file change history.' );
        }
        $dir = self::private_backup_dir();
        if ( is_wp_error( $dir ) ) {
            return $dir;
        }
        $results = array();
        $examined = 0;
        $limit = 1000;
        foreach ( new DirectoryIterator( $dir ) as $item ) {
            if ( $item->isDot() || $item->isLink() || ! $item->isFile() ) {
                continue;
            }
            $name = $item->getFilename();
            if ( ! preg_match( '/^([a-f0-9]{32})[.]json$/D', $name, $matches ) ) {
                continue;
            }
            ++$examined;
            if ( $examined > $limit ) {
                break;
            }
            if ( $item->getSize() > 8192 ) {
                continue;
            }
            $json = @file_get_contents( $item->getPathname() );
            $manifest = is_string( $json ) ? json_decode( $json, true ) : null;
            if ( ! is_array( $manifest ) || ! isset( $manifest['user'], $manifest['site'], $manifest['path'], $manifest['before'], $manifest['after'], $manifest['applied_at'] ) ) {
                continue;
            }
            if ( (int) $manifest['user'] !== (int) get_current_user_id() || (int) $manifest['site'] !== (int) get_current_blog_id() ) {
                continue;
            }
            $results[] = array(
                'backup_id' => $matches[1],
                'path' => (string) $manifest['path'],
                'original_sha256' => (string) $manifest['before'],
                'applied_sha256' => (string) $manifest['after'],
                'applied_at' => (string) $manifest['applied_at'],
                'rolled_back_at' => isset( $manifest['rolled_back_at'] ) ? (string) $manifest['rolled_back_at'] : null,
            );
        }
        usort( $results, static function ( $a, $b ) {
            return strcmp( $b['applied_at'], $a['applied_at'] );
        } );
        return array(
            'changes' => array_slice( $results, 0, 25 ),
            'manifest_files_scanned' => min( $examined, $limit ),
            'truncated' => $examined > $limit || count( $results ) > 25,
            'note' => 'Manifests record operations; they do not prove that the current file still has the applied checksum.',
        );
    }

    public static function inspect( $args ) {
        if ( ! self::permission() ) {
            return self::error( 'permission', 'Only an administrator can inspect code files.' );
        }
        $path = isset( $args['path'] ) ? $args['path'] : null;
        $abs = self::clean_path( $path );
        if ( is_wp_error( $abs ) ) {
            return $abs;
        }
        return array(
            'path' => $path,
            'sha256' => hash_file( 'sha256', $abs ),
            'size_bytes' => filesize( $abs ),
            'extension' => strtolower( pathinfo( $abs, PATHINFO_EXTENSION ) ),
            'content_exposed' => false,
        );
    }

    /**
     * Read only approved source paths in bounded pieces, including on a
     * production-labelled lab. This never grants file write access.
     */
    public static function read_source( $args ) {
        if ( ! self::permission() ) {
            return self::error( 'permission', 'Only an administrator can read source files.' );
        }
        $path = isset( $args['path'] ) ? $args['path'] : null;
        $abs = self::clean_path( $path );
        if ( is_wp_error( $abs ) ) {
            return $abs;
        }
        $offset = isset( $args['offset'] ) ? $args['offset'] : 0;
        $length = isset( $args['length'] ) ? $args['length'] : 8000;
        if ( ! is_int( $offset ) || ! is_int( $length ) || $offset < 0 || $length < 1 || $length > 12000 ) {
            return self::error( 'range', 'Read requires a nonnegative byte offset and a length of 1-12000 bytes.' );
        }
        $size = filesize( $abs );
        if ( false === $size || $offset > $size ) {
            return self::error( 'range', 'Read offset is beyond the end of the source file.' );
        }
        $sha = hash_file( 'sha256', $abs );
        $handle = @fopen( $abs, 'rb' );
        if ( false === $handle ) {
            return self::error( 'read', 'Cannot open the requested source file.' );
        }
        try {
            if ( 0 !== fseek( $handle, $offset, SEEK_SET ) ) {
                return self::error( 'read', 'Cannot seek in the requested source file.' );
            }
            $content = $offset === $size ? '' : fread( $handle, min( $length, $size - $offset ) );
        } finally {
            fclose( $handle );
        }
        if ( false === $content || ! preg_match( '//u', $content ) ) {
            return self::error( 'encoding', 'Source slice must contain valid UTF-8; adjust byte boundaries.' );
        }
        if ( ! hash_equals( $sha, (string) hash_file( 'sha256', $abs ) ) ) {
            return self::error( 'stale', 'Source changed while it was being read.' );
        }
        $next = $offset + strlen( $content );
        return array(
            'path' => $path,
            'sha256' => $sha,
            'size_bytes' => $size,
            'offset' => $offset,
            'next_offset' => $next,
            'has_more' => $next < $size,
            'content' => $content,
        );
    }

    public static function preview_replace( $args ) {
        if ( ! self::permission() ) {
            return self::error( 'permission', 'Only an administrator can preview file changes.' );
        }
        $path = isset( $args['path'] ) ? $args['path'] : null;
        $abs = self::clean_path( $path );
        if ( is_wp_error( $abs ) ) {
            return $abs;
        }
        $expected = isset( $args['expected_sha256'] ) ? $args['expected_sha256'] : '';
        $original = file_get_contents( $abs );
        if ( false === $original || ! is_string( $expected ) || ! preg_match( '/^[a-f0-9]{64}$/D', $expected ) || ! hash_equals( $expected, hash( 'sha256', $original ) ) ) {
            return self::error( 'stale', 'File SHA-256 has changed; inspect it again.' );
        }
        $find = isset( $args['find'] ) ? $args['find'] : null;
        $replace = isset( $args['replace'] ) ? $args['replace'] : null;
        if ( ! is_string( $find ) || '' === $find || strlen( $find ) > 8192 || ! is_string( $replace ) || strlen( $replace ) > 8192 ) {
            return self::error( 'replace', 'Find and replace must be text, and each must be at most 8 KiB; find cannot be empty.' );
        }
        if ( 1 !== substr_count( $original, $find ) ) {
            return self::error( 'ambiguous', 'The exact search text must match exactly once.' );
        }
        $next = str_replace( $find, $replace, $original );
        return self::preview( array( 'path' => $path, 'expected_sha256' => $expected, 'new_content' => $next ) );
    }

    public static function preview( $args ) {
        if ( ! self::permission() ) {
            return self::error( 'permission', 'Only a WordPress administrator may preview code changes.' );
        }
        $path = isset( $args['path'] ) ? $args['path'] : null;
        $abs = self::clean_path( $path );
        if ( is_wp_error( $abs ) ) {
            return $abs;
        }
        $sha = isset( $args['expected_sha256'] ) ? $args['expected_sha256'] : '';
        $before = file_get_contents( $abs );
        if ( false === $before || ! is_string( $sha ) || ! preg_match( '/^[a-f0-9]{64}$/D', $sha ) || ! hash_equals( hash( 'sha256', $before ), $sha ) ) {
            return self::error( 'stale', 'Current file does not match the provided SHA-256.' );
        }
        $after = isset( $args['new_content'] ) ? $args['new_content'] : null;
        $valid = self::checked_content( $after, $abs );
        if ( is_wp_error( $valid ) ) {
            return $valid;
        }
        if ( $before === $after ) {
            return self::error( 'nochange', 'File content is unchanged.' );
        }
        $token = bin2hex( random_bytes( 32 ) );
        $new_sha = hash( 'sha256', $after );
        $record = array(
            'path' => $path,
            'before' => $sha,
            'after' => $new_sha,
            'content' => $after,
            'user' => get_current_user_id(),
            'site' => get_current_blog_id(),
            'created_at' => time(),
            'summary' => self::summary( $before, $after ),
        );
        if ( ! set_transient( self::PREFIX . $token, $record, self::TTL ) ) {
            return self::error( 'preview', 'Could not persist temporary preview.' );
        }
        return array(
            'path' => $path,
            'old_sha256' => $sha,
            'new_sha256' => $new_sha,
            'preview_token' => $token,
            'confirmation' => 'APPLY ' . substr( $new_sha, 0, 12 ),
            'expires_in_seconds' => self::TTL,
            'network_wide_effect' => function_exists( 'is_multisite' ) && is_multisite(),
            'write_enabled' => self::write_enabled(),
            'human_approval_required' => true,
            'approval_url' => admin_url( 'tools.php?page=tfv-nexus' ),
            'summary' => $record['summary'],
        );
    }


    /**
     * Serialize all TFV Nexus mutations on the same path across PHP workers.
     * File locks are advisory. An external SSH deployment must be coordinated.
     */
    private static function with_lock( $path, $callback ) {
        $directory = self::private_backup_dir();
        if ( is_wp_error( $directory ) ) {
            return $directory;
        }
        $handle = TFV_Nexus_File_Lock::acquire( $directory, $path );
        if ( is_wp_error( $handle ) ) {
            return $handle;
        }
        try {
            return call_user_func( $callback );
        } finally {
            TFV_Nexus_File_Lock::release( $handle );
        }
    }

    /**
     * Create a private file exclusively with 0600 permissions from the start.
     * No overwriting an existing backup or manifest.
     */
    private static function save_private( $path, $content ) {
        $umask = umask( 0077 );
        $handle = @fopen( $path, 'xb' );
        umask( $umask );
        if ( false === $handle ) {
            return false;
        }
        $ok = @chmod( $path, 0600 );
        if ( $ok ) {
            $length = strlen( $content );
            $offset = 0;
            while ( $offset < $length ) {
                $written = @fwrite( $handle, substr( $content, $offset ) );
                if ( false === $written || 0 === $written ) {
                    $ok = false;
                    break;
                }
                $offset += $written;
            }
            if ( ! @fflush( $handle ) ) {
                $ok = false;
            }
        }
        fclose( $handle );
        if ( ! $ok ) {
            @unlink( $path );
        }
        return $ok;
    }


    /**
     * Atomically update an already existing private manifest without exposing
     * half-written JSON to concurrent workers.
     */
    private static function update_private_manifest( $path, $contents ) {
        $temporary = dirname( $path ) . DIRECTORY_SEPARATOR . '.tfv-manifest-' . bin2hex( random_bytes( 12 ) );
        if ( ! self::save_private( $temporary, $contents ) ) {
            return false;
        }
        if ( ! @rename( $temporary, $path ) ) {
            @unlink( $temporary );
            return false;
        }
        return true;
    }

    /** Recheck after slow PHP lint and backup I/O, just before replacement. */
    private static function unchanged_target( $relative, $path, $expected_sha256 ) {
        clearstatcache( true );
        $current = self::clean_path( $relative );
        if ( is_wp_error( $current ) ) {
            return $current;
        }
        if ( $current !== $path || ! is_writable( $current )
            || ! hash_equals( $expected_sha256, (string) hash_file( 'sha256', $current ) ) ) {
            return self::error( 'stale', 'File changed during validation; no write performed.' );
        }
        return true;
    }

    private static function atomic_replace( $path, $content ) {
        $temp = tempnam( dirname( $path ), '.tfv-write-' );
        if ( false === $temp ) {
            return self::error( 'atomic', 'Unable to create temporary file alongside target.' );
        }
        if ( realpath( dirname( $temp ) ) !== realpath( dirname( $path ) ) ) {
            @unlink( $temp );
            return self::error( 'atomic', 'Refusing temporary file outside the target directory.' );
        }
        try {
            if ( strlen( $content ) !== file_put_contents( $temp, $content, LOCK_EX ) ) {
                return self::error( 'atomic', 'Incomplete staged write.' );
            }
            if ( ! chmod( $temp, fileperms( $path ) & 0777 ) || ! rename( $temp, $path ) ) {
                return self::error( 'atomic', 'Atomic replacement failed.' );
            }
            if ( function_exists( 'opcache_invalidate' ) ) {
                @opcache_invalidate( $path, true );
            }
            return true;
        } finally {
            if ( is_file( $temp ) ) {
                @unlink( $temp );
            }
        }
    }

    public static function apply( $args ) {
        if ( ! self::permission() || ! self::write_enabled() ) {
            return self::error( 'disabled', 'File writes are disabled or this user lacks administration rights.' );
        }
        $token = isset( $args['preview_token'] ) ? $args['preview_token'] : '';
        if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{64}$/D', $token ) ) {
            return self::error( 'token', 'Invalid preview token.' );
        }
        $record = TFV_Nexus_Approval::record( $token );
        if ( false === $record ) {
            return self::error( 'expired', 'Preview expired or belongs to a different user/site.' );
        }
        if ( empty( $record['approved_by'] ) || (int) $record['approved_by'] !== (int) get_current_user_id()
            || ! isset( $record['approved_at'] )
            || (int) $record['approved_at'] < (int) $record['created_at'] ) {
            return self::error( 'approval', 'A human administrator must approve this exact preview in Tools > TFV Nexus.' );
        }
        $confirm = 'APPLY ' . substr( $record['after'], 0, 12 );
        if ( ! isset( $args['confirmation'] ) || ! is_string( $args['confirmation'] ) || ! hash_equals( $confirm, $args['confirmation'] ) ) {
            return self::error( 'confirmation', 'Confirmation does not match the exact preview.' );
        }
        $path = self::clean_path( $record['path'] );
        if ( is_wp_error( $path ) ) {
            return $path;
        }
        return self::with_lock( $path, function () use ( $path, $record, $token ) {
        $old = file_get_contents( $path );
        if ( false === $old || ! hash_equals( $record['before'], hash( 'sha256', $old ) ) || ! is_writable( $path ) ) {
            return self::error( 'stale', 'File has changed or cannot be written since preview; no write performed.' );
        }
        $validated = self::checked_content( $record['content'], $path );
        if ( is_wp_error( $validated ) ) {
            return $validated;
        }
        $dir = self::private_backup_dir();
        if ( is_wp_error( $dir ) ) {
            return $dir;
        }
        $id = bin2hex( random_bytes( 16 ) );
        $backup = $dir . DIRECTORY_SEPARATOR . $id . '.bak';
        $meta = $dir . DIRECTORY_SEPARATOR . $id . '.json';
        if ( file_exists( $backup ) || file_exists( $meta ) ) {
            return self::error( 'backup', 'Backup identifier collision.' );
        }
        $manifest = array(
            'path' => $record['path'],
            'before' => $record['before'],
            'after' => $record['after'],
            'user' => get_current_user_id(),
            'site' => get_current_blog_id(),
            'approved_by' => (int) $record['approved_by'],
            'approved_at' => gmdate( 'c', (int) $record['approved_at'] ),
            'state' => 'prepared',
            'created_at' => gmdate( 'c' ),
        );
        $json = json_encode( $manifest );
        if ( false === $json || ! self::save_private( $backup, $old ) ) {
            return self::error( 'backup', 'Unable to store original file; live file unchanged.' );
        }
        if ( ! self::save_private( $meta, $json ) ) {
            @unlink( $backup );
            return self::error( 'backup', 'Unable to store manifest; live file unchanged.' );
        }
        $fresh = self::unchanged_target( $record['path'], $path, $record['before'] );
        if ( is_wp_error( $fresh ) ) {
            return $fresh;
        }
        $outcome = self::atomic_replace( $path, $record['content'] );
        if ( is_wp_error( $outcome ) ) {
            return $outcome;
        }
        if ( ! hash_equals( $record['after'], (string) hash_file( 'sha256', $path ) ) ) {
            self::atomic_replace( $path, $old );
            return self::error( 'verify', 'Post-write checksum failed; restoration attempted.' );
        }
        $manifest['state'] = 'applied';
        $manifest['applied_at'] = gmdate( 'c' );
        $complete = json_encode( $manifest );
        if ( false === $complete || ! self::update_private_manifest( $meta, $complete ) ) {
            delete_transient( self::PREFIX . $token );
            return self::error( 'journal', 'The file was changed, but its audit manifest could not be finalized. The private backup still exists. Use server-level recovery before making another change.' );
        }
        delete_transient( self::PREFIX . $token );
        return array( 'applied' => true, 'path' => $record['path'], 'sha256' => $record['after'], 'backup_id' => $id );
        } );
    }

    public static function rollback( $args ) {
        if ( ! self::permission() || ! self::write_enabled() ) {
            return self::error( 'disabled', 'File rollback is disabled or this user lacks rights.' );
        }
        $id = isset( $args['backup_id'] ) ? $args['backup_id'] : '';
        if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $id ) ) {
            return self::error( 'backup', 'Invalid backup identifier.' );
        }
        $dir = self::private_backup_dir();
        if ( is_wp_error( $dir ) ) {
            return $dir;
        }
        $backup = $dir . DIRECTORY_SEPARATOR . $id . '.bak';
        $meta = $dir . DIRECTORY_SEPARATOR . $id . '.json';
        if ( is_link( $backup ) || is_link( $meta ) || ! is_file( $backup ) || ! is_file( $meta ) ) {
            return self::error( 'backup', 'Private backup not found.' );
        }
        $record = json_decode( file_get_contents( $meta ), true );
        if ( ! is_array( $record ) || isset( $record['rolled_back_at'] ) || get_current_user_id() !== $record['user'] || get_current_blog_id() !== $record['site'] ) {
            return self::error( 'backup', 'Backup is unavailable to this actor or already restored.' );
        }
        $sha = isset( $args['expected_sha256'] ) ? $args['expected_sha256'] : '';
        if ( ! is_string( $sha ) || ! hash_equals( $record['after'], $sha ) ) {
            return self::error( 'stale', 'Expected checksum does not match the applied change.' );
        }
        $path = self::clean_path( $record['path'] );
        if ( is_wp_error( $path ) ) {
            return $path;
        }
        return self::with_lock( $path, function () use ( $path, $backup, $record, $meta ) {
        $current = file_get_contents( $path );
        $old = file_get_contents( $backup );
        if ( false === $current || false === $old || ! hash_equals( $record['after'], hash( 'sha256', $current ) ) || ! hash_equals( $record['before'], hash( 'sha256', $old ) ) ) {
            return self::error( 'stale', 'Rollback rejected because files no longer match the recorded checksums.' );
        }
        $valid = self::checked_content( $old, $path );
        if ( is_wp_error( $valid ) ) {
            return $valid;
        }
        $fresh = self::unchanged_target( $record['path'], $path, $record['after'] );
        if ( is_wp_error( $fresh ) ) {
            return $fresh;
        }
        $result = self::atomic_replace( $path, $old );
        if ( is_wp_error( $result ) || ! hash_equals( $record['before'], (string) hash_file( 'sha256', $path ) ) ) {
            return self::error( 'rollback', 'Restoration failed; operator must restore from private backup.' );
        }
        $record['state'] = 'rolled_back';
        $record['rolled_back_at'] = gmdate( 'c' );
        $complete = json_encode( $record );
        if ( false === $complete || ! self::update_private_manifest( $meta, $complete ) ) {
            return self::error( 'journal', 'File bytes were restored, but the private operation manifest was not updated. Manual verification is required.' );
        }
        return array( 'rolled_back' => true, 'path' => $record['path'], 'sha256' => $record['before'] );
        } );
    }
}
