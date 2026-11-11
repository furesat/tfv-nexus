<?php
/**
 * Plugin bootstrap.
 *
 * @package TFV\Nexus
 */

namespace TFV\Nexus;

use TFV\Nexus\Guard\Editability_Guard;
use TFV\Nexus\MCP\Bridge;
use TFV\Nexus\MCP\Skills_Bridge;

defined( 'ABSPATH' ) || exit;

/**
 * Boots the modules.
 */
final class Plugin {

	/**
	 * Boot on plugins_loaded, after Easy MCP AI and TFV Dynamic Studio.
	 */
	public static function boot() {
		Abilities::init();
		if ( Modules::active( 'skills-bridge' ) ) {
			Skills_Bridge::init();
		}
		if ( Modules::active( 'editability-guard' ) ) {
			Editability_Guard::init();
		}
		if ( is_admin() ) {
			Admin\Admin::init();
		}
	}

	/**
	 * Platform status for agents and the admin screen.
	 *
	 * @return array
	 */
	public static function status() {
		$modules = array();
		foreach ( Modules::all() as $id => $module ) {
			$missing        = Modules::missing( $id );
			$switches       = Modules::switches();
			$modules[ $id ] = array(
				'active'  => Modules::active( $id ),
				'enabled' => ! empty( $switches[ $id ] ),
				'missing' => $missing,
			);
		}
		$status  = array(
			'nexus'         => TFV_NEXUS_VERSION,
			'wordpress'     => get_bloginfo( 'version' ),
			'multisite'     => is_multisite(),
			'site_id'       => get_current_blog_id(),
			'studio'        => defined( 'TFV_STUDIO_VERSION' ) ? TFV_STUDIO_VERSION : null,
			'studio_source' => Studio_Module::source(),
			'modules'       => $modules,
			'mcp'           => Bridge::status(),
			'skills'        => Modules::active( 'skills-bridge' ) ? Skills_Bridge::names() : array(),
			'rules'         => array(
				'Start every design or site task with tfv-studio/select-skills and follow the skills it returns.',
				'Build with core and TFV blocks, design tokens and the palette. No Custom HTML, no classic content, no !important, no hand-written CSS.',
				'Before you report a task as done: tfv-studio/audit-editability must be 100 on every changed page, and check the page on desktop and mobile.',
			),
		);
		$bundled = Studio_Module::bundled_version();
		if ( 'standalone' === $status['studio_source'] && $bundled && version_compare( $bundled, (string) $status['studio'], '>' ) ) {
			$status['warnings'][] = 'The separate TFV Dynamic Studio plugin (' . $status['studio'] . ') is older than the copy inside TFV Nexus (' . $bundled . '). Deactivate the separate plugin to use the bundled one; content and settings stay.';
		}
		if ( ! $status['studio'] ) {
			$status['warnings'][] = 'TFV Dynamic Studio is not active: design tools, skills and the editability audit are missing.';
		}
		if ( ! $status['mcp']['easy_mcp_ai'] ) {
			$status['warnings'][] = 'Easy MCP AI is not active: there is no MCP connection on this site.';
		}
		return $status;
	}
}
