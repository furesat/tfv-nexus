<?php

namespace TFV_Native_MCP\Admin\Rest;

use TFV_Native_MCP\Admin\Support_Text;
use TFV_Native_MCP\Diagnostics\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Admin_Routes {

    private $tool_registry;

    private $next_registry;

    private static $checks_registered = false;

    public function __construct( $tool_registry = null, ?callable $next_registry = null ) {
        $this->tool_registry = $tool_registry;
        $this->next_registry = $next_registry;
    }

    public function register() {
        $status = new Status_Controller(
            array( $this, 'diagnostics_results' ),
            array(
                'last_run'    => array( $this, 'diagnostics_last_run' ),
                'deep_run'    => array( $this, 'diagnostics_run_deep' ),
                'connection_due' => array( $this, 'diagnostics_connection_due' ),
                'system_info' => array( $this, 'system_info_text' ),
                'ai_prompt'   => array( $this, 'ai_prompt_text' ),
                'check_action'    => array( $this, 'diagnostics_check_action' ),
                'write_auth_rule' => array( $this, 'write_auth_rule' ),
                'write_plain_routes' => array( $this, 'write_plain_routes' ),
            )
        );
        $status->register_routes();

        global $wpdb;
        $dashboard = new Dashboard_Controller(
            $wpdb,
            new \TFV_Native_MCP\History\Change_Log_Repository(),
            new \TFV_Native_MCP\Auth\Token_Manager(),
            $this->tool_registry
        );
        $dashboard->register_routes();

        $catalogue = null;
        if ( $this->tool_registry ) {
            $catalogue = new \TFV_Native_MCP\Admin\Tool_Catalogue( $this->tool_registry, $this->next_registry );
        }
        $tools = new Tools_Controller( array( $this, 'tool_groups' ), $catalogue );
        $tools->register_routes();

        ( new Settings_Controller( $this->tool_registry ) )->register_routes();
        $tokens = new Tokens_Controller(
            new \TFV_Native_MCP\Auth\Token_Manager(),
            new \TFV_Native_MCP\Admin\Access_Presets( $this->tool_registry ),
            $this->tool_registry
        );
        $tokens->register_routes();
        $activity = new Activity_Controller(
            $wpdb,
            new \TFV_Native_MCP\History\Change_Log_Repository(),
            new \TFV_Native_MCP\Audit_Log_Repository(),
            array( \TFV_Native_MCP\Admin\Admin_Page::class, 'batched_cleanup' )
        );
        $activity->register_routes();
        $oauth = new OAuth_Controller( $wpdb, new \TFV_Native_MCP\Admin\Access_Presets( $this->tool_registry ) );
        $oauth->register_routes();

        ( new Setup_Controller() )->register_routes();

        ( new External_Data_Controller( new \TFV_Native_MCP\Admin\External_Data_Service() ) )->register_routes();

        ( new Feedback_Controller() )->register_routes();
        ( new Rest_Namespaces_Controller() )->register_routes();
    }

    public function tool_groups() {
        if ( ! $this->tool_registry ) {
            return array();
        }
        return ( new \TFV_Native_MCP\Admin\Tool_Groups( $this->tool_registry ) )->build();
    }

    public function diagnostics_results() {
        if ( ! Diagnostics::is_stale() ) {
            return \TFV_Native_MCP\Diagnostics\Diagnostics_Notices::with_live( Diagnostics::cached() );
        }
        $this->register_checks();
        return \TFV_Native_MCP\Diagnostics\Diagnostics_Notices::with_live( Diagnostics::run() );
    }

    public function diagnostics_run_deep( $scope = 'all' ) {
        $this->register_checks();
        return Diagnostics::run( true, 'connection' === $scope ? Diagnostics::CONNECTION_GROUPS : null );
    }

    public function diagnostics_connection_due() {
        return Diagnostics::connection_checks_due();
    }

    public function diagnostics_last_run() {
        return Diagnostics::last_run_at();
    }

    public function diagnostics_check_action( $result ) {
        if ( 'a1' === $result->id() ) {
            $offer = \TFV_Native_MCP\Diagnostics\Htaccess_Auth_Rule::offer_now( $result );
            if ( \TFV_Native_MCP\Diagnostics\Htaccess_Auth_Rule::OFFER_NONE === $offer['offer'] ) {
                return null;
            }
            return array(
                'kind'  => 'auth_rule',
                'offer' => $offer['offer'],
                'path'  => (string) $offer['path'],
                'block' => \TFV_Native_MCP\Diagnostics\Htaccess_Auth_Rule::block_text(),
            );
        }
        if ( 'a7' === $result->id() ) {
            $offer = \TFV_Native_MCP\Diagnostics\Htaccess_Plain_Routes::offer_now();
            if ( \TFV_Native_MCP\Diagnostics\Htaccess_Plain_Routes::OFFER_NONE === $offer['offer'] ) {
                return null;
            }
            return array(
                'kind'  => 'plain_routes',
                'offer' => $offer['offer'],
                'path'  => (string) $offer['path'],
                'block' => \TFV_Native_MCP\Diagnostics\Htaccess_Plain_Routes::block_text( \TFV_Native_MCP\Diagnostics\Htaccess_Plain_Routes::home_root() ),
            );
        }
        if ( 'a10' === $result->id() ) {
            $documents = array();
            foreach ( \TFV_Native_MCP\Diagnostics\Check_Discovery::mirror_urls() as $name => $url ) {
                $documents[] = array( 'name' => (string) $name, 'url' => (string) $url );
            }
            return array( 'kind' => 'well_known', 'documents' => $documents );
        }
        return null;
    }

    public function write_auth_rule() {
        $this->register_checks();
        return \TFV_Native_MCP\Admin\Admin_Page::write_auth_rule();
    }

    public function write_plain_routes(): string {
        $this->register_checks();
        return \TFV_Native_MCP\Admin\Admin_Page::write_plain_routes();
    }

    private function register_checks() {
        if ( ! self::$checks_registered ) {
            self::$checks_registered = true;
            Diagnostics::register_core_checks( $this->tool_registry );
        }
    }

    public function system_info_text() {
        global $wpdb;

        $tools = 0;
        if ( $this->tool_registry && method_exists( $this->tool_registry, 'get_tools_by_category' ) ) {
            $tools = Dashboard_Controller::count_active_tools(
                (array) $this->tool_registry->get_tools_by_category(),
                \TFV_Native_MCP\Tools\Tool_State::off_names( $this->tool_registry ),
                (array) \TFV_Native_MCP\Config::get( 'tfv_native_mcp_allowed_tool_patterns', array() )
            );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name, no user input
        $oauth_clients = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tfv_native_mcp_oauth_clients WHERE is_active = 1" );

        return Support_Text::system_info(
            array(
                'token_count'        => ( new \TFV_Native_MCP\Auth\Token_Manager() )->count_tokens(),
                'oauth_client_count' => $oauth_clients,
                'tool_count'         => $tools,
                'external'           => array(
                    'Google Search Console' => \TFV_Native_MCP\Provider_Credentials::is_configured( 'gsc' ),
                    'Google Analytics'      => \TFV_Native_MCP\Provider_Credentials::is_configured( 'ga' ),
                    'DataForSEO'            => \TFV_Native_MCP\Provider_Credentials::is_configured( 'dfs' ),
                    'SEMrush'               => \TFV_Native_MCP\Provider_Credentials::is_configured( 'semrush' ),
                    'Ahrefs (DR)'           => \TFV_Native_MCP\Provider_Credentials::is_configured( 'ahrefs' )
                        && (bool) \get_option( 'tfv_native_mcp_ahrefs_enabled', false ),
                ),
            ),
            array(
                'results'   => Diagnostics::cached(),
                'summary'   => Diagnostics::summary(),
                'last_run'  => Diagnostics::last_run_at(),
                'copy_safe' => array( '\TFV_Native_MCP\Diagnostics\Diagnostics_Site_Health', 'is_copy_safe' ),
            )
        );
    }

    public function ai_prompt_text() {
        return Support_Text::ai_prompt(
            \home_url(),
            \rest_url( 'tfv-nexus-mcp/v1/mcp' ),
            defined( 'TFV_NATIVE_MCP_VERSION' ) ? TFV_NATIVE_MCP_VERSION : ''
        );
    }
}
