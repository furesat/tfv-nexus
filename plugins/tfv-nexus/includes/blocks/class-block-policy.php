<?php
/**
 * Which blocks an agent may build with, judged by customer editability.
 *
 * Takes the place of Block MCP's Preferences class (namespace tier scores set
 * in an admin screen); here the tiers follow the TFV quality bar.
 *
 * @package TFV\Nexus
 */

namespace TFV\Nexus\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Block tiers: preferred, neutral, avoid (warning) and legacy (refused).
 */
final class Block_Policy {

	/**
	 * Tier and reason for a block.
	 *
	 * @param string $block_name Block name.
	 * @return array { tier: string, reason: string }
	 */
	public function get_block_score( $block_name ) {
		$block_name = (string) $block_name;
		$legacy     = array(
			'core/html'     => __( 'Custom HTML cannot be edited visually by the customer. Build the section from native blocks.', 'tfv-nexus' ),
			'core/freeform' => __( 'Classic content cannot be edited as blocks. Use paragraph, heading, list and image blocks.', 'tfv-nexus' ),
		);
		$avoid      = array(
			'core/shortcode'     => __( 'A shortcode shows the customer a code, not the result. Prefer a block that does the same.', 'tfv-nexus' ),
			'core/legacy-widget' => __( 'Legacy widgets are edited outside the block sidebar. Prefer a block.', 'tfv-nexus' ),
		);
		if ( isset( $legacy[ $block_name ] ) ) {
			$score = array(
				'tier'   => 'legacy',
				'reason' => $legacy[ $block_name ],
			);
		} elseif ( isset( $avoid[ $block_name ] ) ) {
			$score = array(
				'tier'   => 'avoid',
				'reason' => $avoid[ $block_name ],
			);
		} else {
			$score = array(
				'tier'   => in_array( $this->extract_namespace( $block_name ), array( 'core', 'tfv' ), true ) ? 'preferred' : 'neutral',
				'reason' => '',
			);
		}
		/**
		 * Filters the tier of a block for agent edits.
		 *
		 * @param array  $score      { tier, reason }.
		 * @param string $block_name Block name.
		 */
		$filtered = apply_filters( 'tfv_nexus_block_score', $score, $block_name );
		return is_array( $filtered ) && isset( $filtered['tier'], $filtered['reason'] ) ? $filtered : $score;
	}

	/**
	 * Namespace of a block name ("core" for "core/group").
	 *
	 * @param string $block_name Block name.
	 * @return string
	 */
	public function extract_namespace( $block_name ) {
		$slash = strpos( (string) $block_name, '/' );
		return false === $slash ? 'core' : substr( (string) $block_name, 0, $slash );
	}

	/**
	 * What to build with instead.
	 *
	 * @param string $block_name Block name.
	 * @return string
	 */
	public function get_replacement( $block_name ) {
		$map = array(
			'core/html'          => 'core/group with core/heading, core/paragraph, core/image, core/buttons, or a TFV block (tfv-studio/list-blocks)',
			'core/freeform'      => 'core/paragraph, core/heading, core/list, core/image',
			'core/shortcode'     => 'the block of the plugin that provides the shortcode',
			'core/legacy-widget' => 'the matching core block',
		);
		return isset( $map[ $block_name ] ) ? $map[ $block_name ] : 'core/group';
	}
}
