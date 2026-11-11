<?php
/**
 * WordPress browser approval, separate from MCP tool authorization.
 *
 * AI agents cannot invoke admin_post actions through WordPress Abilities API.
 * This approval is tied to the WordPress user and site that prepared a preview.
 */

defined( 'ABSPATH' ) || exit;

final class TFV_Nexus_Approval {
    public static function boot() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_post_tfv_nexus_approve', array( __CLASS__, 'approve' ) );
        add_action( 'admin_post_tfv_nexus_reject', array( __CLASS__, 'reject' ) );
    }

    public static function menu() {
        if ( TFV_Guarded_Files::permission() ) {
            add_management_page(
                'TFV Nexus - File Approval',
                'TFV Nexus',
                'manage_options',
                'tfv-nexus',
                array( __CLASS__, 'render' )
            );
        }
    }

    private static function token( $candidate ) {
        return is_string( $candidate ) && preg_match( '/^[a-f0-9]{64}$/D', $candidate ) ? $candidate : '';
    }

    public static function record( $token ) {
        $token = self::token( $token );
        if ( '' === $token ) {
            return false;
        }
        $record = get_transient( TFV_Guarded_Files::PREFIX . $token );
        if ( ! is_array( $record )
            || ! isset( $record['user'], $record['site'], $record['created_at'] )
            || (int) $record['user'] !== (int) get_current_user_id()
            || (int) $record['site'] !== (int) get_current_blog_id()
            || time() - (int) $record['created_at'] > TFV_Guarded_Files::TTL
            || (int) $record['created_at'] > time() + 60
        ) {
            return false;
        }
        return $record;
    }

    public static function render() {
        if ( ! TFV_Guarded_Files::permission() ) {
            wp_die( esc_html__( 'Access denied.', 'tfv-guarded-files' ), '', array( 'response' => 403 ) );
        }
        $token = isset( $_POST['tfv_nexus_token'] ) ? self::token( sanitize_text_field( wp_unslash( $_POST['tfv_nexus_token'] ) ) ) : '';
        $record = '' !== $token ? self::record( $token ) : false;

        echo '<div class="wrap"><h1>TFV Nexus: human approval</h1>';
        echo '<p>Paste the 64-character token returned by the preview MCP tool. This page never accepts source code or credentials.</p>';
        echo '<form method="post" action="">';
        echo '<label for="tfv_nexus_token">Preview token</label> ';
        echo '<input id="tfv_nexus_token" name="tfv_nexus_token" type="password" autocomplete="off" size="72" maxlength="64" required /> ';
        submit_button( 'Review preview', 'secondary', 'submit', false );
        echo '</form>';

        if ( '' !== $token && false === $record ) {
            echo '<p><strong>Token not found, expired, or belongs to a different user/site.</strong></p>';
        }
        if ( false !== $record ) {
            $summary = isset( $record['summary'] ) && is_array( $record['summary'] ) ? $record['summary'] : array();
            echo '<h2>Review the proposed file change</h2>';
            echo '<table class="widefat striped"><tbody>';
            foreach ( array(
                'Target file' => $record['path'],
                'Original SHA-256' => $record['before'],
                'Proposed SHA-256' => $record['after'],
                'First changed line' => isset( $summary['first_changed_line'] ) ? $summary['first_changed_line'] : 'Unknown',
                'Removed lines' => isset( $summary['removed_lines'] ) ? $summary['removed_lines'] : 'Unknown',
                'Added lines' => isset( $summary['added_lines'] ) ? $summary['added_lines'] : 'Unknown',
            ) as $label => $value ) {
                echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><code>' . esc_html( (string) $value ) . '</code></td></tr>';
            }
            echo '</tbody></table>';
            echo '<h3>Original excerpt</h3><pre style="white-space:pre-wrap;max-height:250px;overflow:auto">' . esc_html( isset( $summary['old_excerpt'] ) ? (string) $summary['old_excerpt'] : '' ) . '</pre>';
            echo '<h3>Proposed excerpt</h3><pre style="white-space:pre-wrap;max-height:250px;overflow:auto">' . esc_html( isset( $summary['new_excerpt'] ) ? (string) $summary['new_excerpt'] : '' ) . '</pre>';
            echo '<p><strong>Review the complete diff in GitHub before approving. This preview excerpt is not a complete patch.</strong></p>';
            if ( ! empty( $record['approved_by'] ) ) {
                echo '<p>Already approved by an administrator. The preview remains valid until its original expiration.</p>';
            } else {
                foreach ( array( 'tfv_nexus_approve' => 'Approve this preview', 'tfv_nexus_reject' => 'Reject and expire preview' ) as $action => $label ) {
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:12px">';
                    echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
                    echo '<input type="hidden" name="tfv_nexus_token" value="' . esc_attr( $token ) . '" />';
                    wp_nonce_field( $action . '_' . $token );
                    submit_button( $label, 'secondary', 'submit', false );
                    echo '</form>';
                }
            }
        }
        echo '</div>';
    }

    private static function verify_post( $action ) {
        if ( ! TFV_Guarded_Files::permission() ) {
            wp_die( 'Not authorized.', '', array( 'response' => 403 ) );
        }
        $token = isset( $_POST['tfv_nexus_token'] ) ? self::token( sanitize_text_field( wp_unslash( $_POST['tfv_nexus_token'] ) ) ) : '';
        if ( '' === $token ) {
            wp_die( 'Missing preview token.', '', array( 'response' => 400 ) );
        }
        check_admin_referer( $action . '_' . $token );
        $record = self::record( $token );
        if ( false === $record ) {
            wp_die( 'Preview no longer available.', '', array( 'response' => 410 ) );
        }
        return array( $token, $record );
    }

    public static function approve() {
        list( $token, $record ) = self::verify_post( 'tfv_nexus_approve' );
        $record['approved_by'] = get_current_user_id();
        $record['approved_at'] = time();
        $remaining = TFV_Guarded_Files::TTL - ( time() - (int) $record['created_at'] );
        if ( $remaining < 1 || ! set_transient( TFV_Guarded_Files::PREFIX . $token, $record, $remaining ) ) {
            wp_die( 'Approval could not be saved.', '', array( 'response' => 500 ) );
        }
        wp_safe_redirect( add_query_arg( array( 'page' => 'tfv-nexus', 'tfv_nexus_status' => 'approved' ), admin_url( 'tools.php' ) ) );
        exit;
    }

    public static function reject() {
        list( $token, $record ) = self::verify_post( 'tfv_nexus_reject' );
        delete_transient( TFV_Guarded_Files::PREFIX . $token );
        wp_safe_redirect( add_query_arg( array( 'page' => 'tfv-nexus', 'tfv_nexus_status' => 'rejected' ), admin_url( 'tools.php' ) ) );
        exit;
    }
}
