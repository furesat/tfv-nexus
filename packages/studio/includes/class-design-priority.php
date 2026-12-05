<?php
/**
 * Site-scoped design priority, independent of content editing permissions.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * An explicit project choice; never grants a capability or bypasses approvals.
 */
final class Design_Priority {
	const OPTION = 'tfv_studio_design_priority';
	const MODES  = array( 'editability-first', 'design-first' );

	/**
	 * Read the saved choice on this site; unconfigured sites remain strict.
	 *
	 * @return string
	 */
	public static function current() {
		$mode = get_option( self::OPTION, '' );
		return in_array( $mode, self::MODES, true ) ? $mode : '';
	}

	/**
	 * Describe the project policy for an agent.
	 *
	 * @param string $mode Optional run-scoped choice.
	 * @return array
	 */
	public static function policy( $mode = '' ) {
		$saved = self::current();
		$mode  = in_array( $mode, self::MODES, true ) ? $mode : ( $saved ? $saved : 'editability-first' );
		return array(
			'mode'                  => $mode,
			'saved_choice'          => $saved ? $saved : null,
			'content_editability'   => 'Required in BOTH modes: all customer-owned copy, media, links, navigation, contact details, forms and structured business data must remain editable by the actual customer in normal WordPress UI without code.',
			'design_editability'    => 'design-first' === $mode ? 'Optional for presentation only: customer need not edit layout, visual styling or decorative motion. Use original composition, scoped CSS via existing guarded style tools, and reviewed custom components when native capabilities are insufficient.' : 'Required: customer-editable presentation controls and native audit-editability target 100.',
			'knowledge'             => 'Use the full Nexus design knowledge, typography, palette, composition, imagery and audience resources in either mode, selecting relevant material without generic template dependence.',
			'priority_rule'         => 'The explicit project priority determines the scope of design editability requirements in skill guidance. It never waives content editing, accessibility, truthful content, working links/forms, security, site isolation or evidence. Owner Autopilot may save validated Additional CSS directly in an explicitly saved design-first project; independent guarded-file and deployment safeguards remain.',
			'full_audit_100_needed' => 'editability-first' === $mode,
			'content_scope'         => 'design-first' === $mode ? 'content' : 'full',
			'write_permissions'     => 'Unchanged. Custom CSS through the validated site-scoped tool, with revisions; direct Owner Autopilot use requires saved design-first priority. New executable code, plugin/theme files, and publication require separate authorized paths. Do not put customer content in raw HTML, CSS pseudo-elements or scripts.',
		);
	}

	/**
	 * Ask once before initial design or a newly commissioned full redesign.
	 *
	 * @return array
	 */
	public static function question() {
		return array(
			'status'       => 'OWNER_CHOICE_REQUIRED',
			'question'     => 'Choose 1 = full design editability, 2 = maximum design freedom, or 0 = automatic (agent recommends and explains a mode for the project). In both modes all content is editable. Ask in the owner’s language and wait for an explicit choice.',
			'choices'      => array(
				'1' => 'editability-first',
				'2' => 'design-first',
				'0' => 'auto',
			),
			'next'         => 'Call select-skills again with the same task, project_phase and explicit design_priority (auto only if the owner chose 0; include recommended_priority and priority_reason). Save the choice on the actual target site with set-design-priority only when authorized. Do not start design or creation before the answer.',
			'site_id'      => get_current_blog_id(),
			'design_ready' => false,
		);
	}

	/**
	 * Record an explicit owner decision on the authorized site only.
	 *
	 * @param array $input Mode and exact confirmation.
	 * @return array|\WP_Error
	 */
	public static function save( array $input ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'tfv_priority_forbidden', 'Site administrator permission is required.', array( 'status' => 403 ) );
		}
		$mode = $input['design_priority'] ?? '';
		if ( ! in_array( $mode, self::MODES, true ) || ( 'SET DESIGN PRIORITY ' . $mode ) !== ( $input['confirmation'] ?? '' ) ) {
			return new \WP_Error( 'tfv_priority_confirmation', 'Use the explicit owner choice and exact SET DESIGN PRIORITY confirmation.', array( 'status' => 400 ) );
		}
		$before = self::current();
		update_option( self::OPTION, $mode, false );
		return array(
			'summary'  => 'Saved design priority on this site. No page, content or permission was changed.',
			'previous' => $before ? $before : null,
			'policy'   => self::policy(),
		);
	}
}
