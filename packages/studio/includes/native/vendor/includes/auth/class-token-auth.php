<?php
namespace TFV_Native_MCP\Auth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Token_Auth {
    private $token_manager;

    public function __construct( Token_Manager $token_manager ) {
        $this->token_manager = $token_manager;
    }

    public function authenticate( \WP_REST_Request $request ) {
        $auth_header = $request->get_header( 'authorization' );
        if ( empty( $auth_header ) ) {
            return new \WP_Error( 'no_auth', __( 'Missing Authorization header.', 'tfv-nexus-mcp' ) );
        }
        if ( 0 !== stripos( $auth_header, 'Bearer ' ) ) {
            return new \WP_Error( 'invalid_auth', __( 'Authorization header must use Bearer scheme.', 'tfv-nexus-mcp' ) );
        }
        $raw_token = substr( $auth_header, 7 );
        if ( empty( $raw_token ) ) {
            return new \WP_Error( 'empty_token', __( 'Bearer token is empty.', 'tfv-nexus-mcp' ) );
        }
        $token = $this->token_manager->validate_token( $raw_token );
        if ( false === $token ) {
            $reason = $this->token_manager->get_last_validation_error();
            if ( \is_wp_error( $reason ) && Token_Manager::ERROR_SITE_MISMATCH === $reason->get_error_code() ) {
                return $reason;
            }
            return new \WP_Error( 'invalid_token', __( 'Invalid or expired token.', 'tfv-nexus-mcp' ) );
        }
        return array( 'token_id' => (int) $token['id'], 'wp_user_id' => (int) $token['wp_user_id'] );
    }

    public function check_ip_allowed( $ip = null ) {
        return $this->is_ip_allowed( $ip );
    }

    private function is_ip_allowed( $ip = null ) {
        $whitelist_raw = \TFV_Native_MCP\Config::get( 'tfv_native_mcp_ip_whitelist', '' );
        if ( empty( trim( $whitelist_raw ) ) ) {
            return true;
        }
        $cache_key = 'ip_wl_' . substr( md5( $whitelist_raw ), 0, 12 );
        $entries   = \wp_cache_get( $cache_key, 'tfv_native_mcp' );
        if ( false === $entries ) {
            $entries = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $whitelist_raw ) ) );
            \wp_cache_set( $cache_key, $entries, 'tfv_native_mcp', 300 );
        }
        if ( null === $ip ) {
            $ip = (string) \TFV_Native_MCP\Client_IP::get();
        }
        return \TFV_Native_MCP\Client_IP::matches_any( (string) $ip, $entries );
    }
}
