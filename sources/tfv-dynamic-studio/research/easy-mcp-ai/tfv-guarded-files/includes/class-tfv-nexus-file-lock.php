<?php
/**
 * Serialized, scoped file mutation lock.
 *
 * Protects concurrent TFV Nexus agent requests. Other deployments and SSH
 * writes do not observe this advisory lock; checksum rechecks are still needed.
 */

defined( 'ABSPATH' ) || exit;

final class TFV_Nexus_File_Lock {
    public static function acquire( $backup_directory, $target ) {
        $name = '.tfv-lock-' . hash( 'sha256', $target ) . '.lck';
        $file = $backup_directory . DIRECTORY_SEPARATOR . $name;
        if ( is_link( $file ) ) {
            return new WP_Error( 'tfv_nexus_lock', 'Refusing symlinked lock file.' );
        }
        // The private directory must be mode 0700. New files are created
        // under an appropriately restrictive temporary umask.
        $previous_umask = umask( 0077 );
        $handle = @fopen( $file, 'c+b' );
        umask( $previous_umask );
        if ( false === $handle ) {
            return new WP_Error( 'tfv_nexus_lock', 'Could not open private file lock.' );
        }
        if ( ! @flock( $handle, LOCK_EX | LOCK_NB ) ) {
            fclose( $handle );
            return new WP_Error( 'tfv_nexus_conflict', 'Another TFV Nexus operation is changing this file. Retry after it finishes.' );
        }
        // Never truncate while locking. LOCK_EX is held until release().
        return $handle;
    }

    public static function release( $handle ) {
        if ( is_resource( $handle ) ) {
            flock( $handle, LOCK_UN );
            fclose( $handle );
        }
    }
}
