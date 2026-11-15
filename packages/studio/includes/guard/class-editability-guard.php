<?php
/**
 * Editability guard: ties every MCP tool call to the main rule of the platform,
 * "the customer can change everything in the editor".
 *
 * Easy MCP AI ships more than 200 general tools (posts, blocks, templates,
 * custom CSS …) that know nothing about that rule. The guard uses two public
 * Easy MCP AI hooks and changes nothing in its code:
 *
 * - `easy_mcp_ai_requires_approval`: a call that would write markup the
 *   customer cannot edit (Custom HTML, <style>, !important, classic content)
 *   or hand-written site CSS is paused for a person to approve.
 * - `easy_mcp_ai_before_tool_call`: when approvals are switched off in Easy MCP
 *   AI, or the call reaches execution without a person's approval, such a call
 *   is refused with a message that tells the agent what to do instead.
 * - `easy_mcp_ai_after_tool_call`: after a successful write to a page, post,
 *   template or template part, TFV Dynamic Studio's audit runs on it and the
 *   score is recorded for `tfv-studio/get-guard-report`.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Guard;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into Easy MCP AI tool calls.
 */
final class Editability_Guard {

	const LOG_OPTION = 'tfv_studio_guard_log';
	const LOG_LIMIT  = 50;

	/**
	 * Tools that always need a person: hand-written CSS is the main reason a
	 * customer can no longer change a design in the editor.
	 */
	const ALWAYS_REVIEW = array( 'wp_update_custom_css' );

	const AUDITED_TYPES = array( 'page', 'post', 'wp_template', 'wp_template_part', 'wp_block' );

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'tfv_native_mcp_requires_approval', array( __CLASS__, 'requires_approval' ), 20, 3 );
		add_action( 'tfv_native_mcp_before_tool_call', array( __CLASS__, 'before_tool_call' ), 20, 3 );
		add_action( 'tfv_native_mcp_after_tool_call', array( __CLASS__, 'after_tool_call' ), 20, 3 );
		add_filter( 'easy_mcp_ai_requires_approval', array( __CLASS__, 'requires_approval' ), 20, 3 );
		add_action( 'easy_mcp_ai_before_tool_call', array( __CLASS__, 'before_tool_call' ), 20, 3 );
		add_action( 'easy_mcp_ai_after_tool_call', array( __CLASS__, 'after_tool_call' ), 20, 3 );
	}

	/**
	 * Only ever raises the approval requirement, never lowers it.
	 *
	 * @param bool   $required  Current decision.
	 * @param string $tool_name MCP tool name.
	 * @param array  $arguments Tool arguments.
	 * @return bool
	 */
	public static function requires_approval( $required, $tool_name = '', $arguments = array() ) {
		if ( $required ) {
			return $required;
		}
		return self::flagged( (string) $tool_name, $arguments ) ? true : $required;
	}

	/**
	 * Would this call write something the customer cannot edit by hand?
	 *
	 * TFV abilities are left out: they validate their own input and never
	 * write such markup.
	 *
	 * @param string $tool_name MCP tool name.
	 * @param mixed  $arguments Tool arguments.
	 * @return bool
	 */
	public static function flagged( $tool_name, $arguments ) {
		if ( 0 === strpos( $tool_name, 'wp_ability_tfv_' ) ) {
			return false;
		}
		if ( in_array( $tool_name, self::ALWAYS_REVIEW, true ) ) {
			return true;
		}
		return self::arguments_break_editability( $arguments );
	}

	/**
	 * Does any string argument carry markup the customer could not edit?
	 *
	 * Only `content` / `post_content` hold a whole document, so only there is
	 * HTML without block markup a finding; other strings are fragments of one
	 * block (innerHTML, a caption, an excerpt).
	 *
	 * @param mixed  $arguments Tool arguments.
	 * @param string $key       Argument name of this value.
	 * @param int    $depth     Recursion depth.
	 * @return bool
	 */
	public static function arguments_break_editability( $arguments, $key = '', $depth = 0 ) {
		if ( is_string( $arguments ) ) {
			// Short values (titles, slugs, IDs) cannot hold a layout.
			if ( strlen( $arguments ) <= 30 || false === strpos( $arguments, '<' ) ) {
				return false;
			}
			$findings = Content_Lint::scan( $arguments );
			if ( ! in_array( $key, array( 'content', 'post_content' ), true ) ) {
				$findings = array_filter(
					$findings,
					static function ( $finding ) {
						return 'classic_content' !== $finding['code'];
					}
				);
			}
			return Content_Lint::blocking( $findings );
		}
		if ( is_array( $arguments ) && $depth < 6 ) {
			foreach ( $arguments as $name => $value ) {
				if ( self::arguments_break_editability( $value, is_string( $name ) ? $name : $key, $depth + 1 ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Last line of defence: a flagged call that no person approved does not run.
	 * Easy MCP AI turns the exception into a tool error for the agent.
	 *
	 * @param string $tool_name MCP tool name.
	 * @param array  $arguments Tool arguments.
	 * @param array  $context   Call context from Easy MCP AI.
	 * @throws \RuntimeException When the call is refused.
	 */
	public static function before_tool_call( $tool_name, $arguments = array(), $context = array() ) {
		if ( ! empty( $context['read_only'] ) || ! empty( $context['approval_id'] ) ) {
			return;
		}
		if ( ! self::flagged( (string) $tool_name, $arguments ) ) {
			return;
		}
		throw new \RuntimeException(
			'Nothing was changed. This call would write content the customer cannot edit in the WordPress editor (Custom HTML, classic content, <style>/<script>, !important, per-block CSS or hand-written site CSS). '
			. 'Build the same result with core or TFV blocks, design tokens, palette colors or a saved block style; check markup with wp_ability_tfv_studio_lint_content first. '
			. 'If the owner really wants this exact change, they can switch on approvals in Easy MCP AI and approve the call.'
		);
	}

	/**
	 * Audit the changed post after a successful write.
	 *
	 * @param string $tool_name MCP tool name.
	 * @param array  $arguments Tool arguments.
	 * @param array  $context   Call context from Easy MCP AI.
	 */
	public static function after_tool_call( $tool_name, $arguments = array(), $context = array() ) {
		if ( ! is_array( $context ) || empty( $context['status'] ) || 'success' !== $context['status'] || ! empty( $context['read_only'] ) ) {
			return;
		}
		if ( ! class_exists( '\\TFV\\Studio\\Editability' ) ) {
			return;
		}
		$post_id = self::post_id_from( is_array( $arguments ) ? $arguments : array(), isset( $context['result'] ) ? $context['result'] : null );
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || ! in_array( $post->post_type, self::AUDITED_TYPES, true ) ) {
			return;
		}
		$audit = \TFV\Studio\Editability::audit( array( 'post_id' => $post_id ) );
		if ( is_wp_error( $audit ) || ! is_array( $audit ) ) {
			return;
		}
		$top = array();
		foreach ( array_slice( isset( $audit['findings'] ) ? (array) $audit['findings'] : array(), 0, 3 ) as $finding ) {
			$top[] = array(
				'severity' => isset( $finding['severity'] ) ? (string) $finding['severity'] : '',
				'issue'    => isset( $finding['issue'] ) ? wp_strip_all_tags( (string) $finding['issue'] ) : '',
			);
		}
		self::record(
			array(
				'time'    => gmdate( 'c' ),
				'tool'    => (string) $tool_name,
				'post_id' => (int) $post_id,
				'type'    => $post->post_type,
				'user_id' => isset( $context['user_id'] ) ? (int) $context['user_id'] : get_current_user_id(),
				'score'   => isset( $audit['score'] ) ? (int) $audit['score'] : null,
				'counts'  => isset( $audit['counts'] ) ? $audit['counts'] : array(),
				'top'     => $top,
			)
		);
	}

	/**
	 * Find the post a call wrote to.
	 *
	 * @param array $arguments Tool arguments.
	 * @param mixed $result    Tool result.
	 * @return int
	 */
	private static function post_id_from( array $arguments, $result ) {
		foreach ( array( 'post_id', 'page_id', 'id' ) as $key ) {
			if ( isset( $arguments[ $key ] ) && is_numeric( $arguments[ $key ] ) && (int) $arguments[ $key ] > 0 ) {
				return (int) $arguments[ $key ];
			}
		}
		if ( is_array( $result ) ) {
			foreach ( array( 'post_id', 'page_id', 'id' ) as $key ) {
				if ( isset( $result[ $key ] ) && is_numeric( $result[ $key ] ) && (int) $result[ $key ] > 0 ) {
					return (int) $result[ $key ];
				}
			}
		}
		return 0;
	}

	/**
	 * Append to the report (newest first, bounded).
	 *
	 * @param array $entry Entry.
	 */
	public static function record( array $entry ) {
		$log = get_option( self::LOG_OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift( $log, $entry );
		update_option( self::LOG_OPTION, array_slice( $log, 0, self::LOG_LIMIT ), false );
	}

	/**
	 * Report for agents and the admin screen.
	 *
	 * @param int $limit Number of entries.
	 * @return array
	 */
	public static function report( $limit = 20 ) {
		$log    = get_option( self::LOG_OPTION, array() );
		$log    = is_array( $log ) ? array_slice( $log, 0, max( 1, min( self::LOG_LIMIT, (int) $limit ) ) ) : array();
		$latest = array();
		$below  = array();
		foreach ( $log as $entry ) {
			if ( isset( $entry['post_id'] ) && ! isset( $latest[ $entry['post_id'] ] ) ) {
				$latest[ $entry['post_id'] ] = $entry;
				if ( isset( $entry['score'] ) && $entry['score'] < 100 ) {
					$below[] = (int) $entry['post_id'];
				}
			}
		}
		return array(
			'entries'         => $log,
			'posts_below_100' => $below,
			'next_step'       => $below
				? 'Run tfv-studio/audit-editability on the listed posts, fix the findings and repeat until the score is 100.'
				: 'No audited write left a page below 100.',
		);
	}
}
