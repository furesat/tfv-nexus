<?php
/**
 * Thin Studio-side MCP alias for the separate TFV Nexus Deployer.
 *
 * The updater must remain installed as an independent plugin so replacing
 * tfv-dynamic-studio cannot remove the code performing the replacement.
 *
 * @package TFV\Studio
 */
namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

final class Installer_Bridge {
    public static function init() {
        add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
    }

    public static function permitted() {
        return class_exists( '\\TFV_Nexus_Deployer' )
            && \TFV_Nexus_Deployer::permitted()
            && Core::permitted( 'manage_network_plugins' );
    }

    public static function register() {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            return;
        }
        foreach ( array(
            'preview-plugin-install' => array(
                'description' => 'Validate a SHA-256 pinned Studio ZIP and create a 10-minute Super Admin bound preview. Requires the independent TFV Nexus Deployer plugin.',
                'properties' => array(
                    'url' => array( 'type' => 'string' ),
                    'sha256' => array( 'type' => 'string' ),
                    'expected_version' => array( 'type' => 'string' ),
                ),
                'required' => array( 'url', 'sha256', 'expected_version' ),
                'readonly' => false,
            ),
            'install-plugin' => array(
                'description' => 'Install exactly the previewed tfv-dynamic-studio ZIP, using force:true, with backup, SHA-256, version and network activation checks. Never installs arbitrary plugins. Requires independent TFV Nexus Deployer.',
                'properties' => array(
                    'preview_token' => array( 'type' => 'string' ),
                    'confirmation' => array( 'type' => 'string' ),
                    'force' => array( 'type' => 'boolean' ),
                ),
                'required' => array( 'preview_token', 'confirmation', 'force' ),
                'readonly' => false,
            ),
        ) as $name => $definition ) {
            wp_register_ability(
                'tfv-network/' . $name,
                array(
                    'label' => 'TFV ' . ucwords( str_replace( '-', ' ', $name ) ),
                    'description' => $definition['description'],
                    'category' => Abilities::CATEGORY,
                    'input_schema' => array(
                        'type' => 'object',
                        'properties' => $definition['properties'],
                        'required' => $definition['required'],
                        'additionalProperties' => false,
                    ),
                    'output_schema' => array( 'type' => 'object', 'additionalProperties' => true ),
                    'permission_callback' => array( __CLASS__, 'permitted' ),
                    'execute_callback' => static function ( $input = array() ) use ( $name ) {
                        if ( ! Installer_Bridge::permitted() ) {
                            return new \WP_Error( 'tfv_deploy_forbidden', 'TFV Nexus Deployer and Super Admin plugin privileges required.', array( 'status' => 403 ) );
                        }
                        return 'install-plugin' === $name
                            ? \TFV_Nexus_Deployer::install( $input )
                            : \TFV_Nexus_Deployer::preview( $input );
                    },
                    'meta' => array(
                        'show_in_rest' => true,
                        'annotations' => array(
                            'readonly' => false,
                            'destructive' => 'install-plugin' === $name,
                            'idempotent' => false,
                        ),
                        'mcp' => array( 'public' => true, 'type' => 'tool' ),
                    ),
                )
            );
        }
    }
}
