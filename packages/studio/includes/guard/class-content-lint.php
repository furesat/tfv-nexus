<?php
/**
 * Fast check of block markup before it is written.
 *
 * The full audit of a saved page is TFV Dynamic Studio's `audit-editability`.
 * This lint looks at markup that is about to be written (a tool argument, a
 * dry run) and names what would keep the customer from editing it by hand.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Guard;

defined( 'ABSPATH' ) || exit;

/**
 * Markup lint.
 */
final class Content_Lint {

	/**
	 * Lint markup.
	 *
	 * @param string $content Post content or a fragment of it.
	 * @return array List of { code, severity (high|medium|low), message, fix }.
	 */
	public static function scan( $content ) {
		$content  = (string) $content;
		$findings = array();
		if ( '' === trim( $content ) ) {
			return $findings;
		}
		$add = static function ( $code, $severity, $message, $fix ) use ( &$findings ) {
			$findings[ $code ] = array(
				'code'     => $code,
				'severity' => $severity,
				'message'  => $message,
				'fix'      => $fix,
			);
		};

		if ( preg_match( '/<!--\s*wp:html[\s\/]/i', $content ) ) {
			$add( 'custom_html', 'high', 'Custom HTML block: the customer sees code, not an editable section.', 'Rebuild it from core or TFV blocks.' );
		}
		if ( preg_match( '/<style[\s>]/i', $content ) ) {
			$add( 'style_tag', 'high', '<style> in content overrides what the customer sets in the editor.', 'Use block settings, design tokens or a saved block style.' );
		}
		if ( preg_match( '/<script[\s>]/i', $content ) ) {
			$add( 'script_tag', 'high', '<script> in content cannot be edited or reviewed by the customer.', 'Use a block with built-in behaviour (TFV blocks, Interactivity API).' );
		}
		if ( false !== stripos( $content, '!important' ) ) {
			$add( 'important', 'high', '!important overrides the customer\'s own settings.', 'Remove it and set the value in the block or in Global Styles.' );
		}

		$has_blocks = false !== strpos( $content, '<!-- wp:' );
		if ( ! $has_blocks && preg_match( '/<[a-z][^>]*>/i', $content ) ) {
			$add( 'classic_content', 'high', 'HTML without block markup opens as one Classic block.', 'Send block markup (<!-- wp:… -->) or build with the block tools.' );
		} elseif ( $has_blocks && function_exists( 'parse_blocks' ) ) {
			self::walk( parse_blocks( $content ), $add );
		}
		return array_values( $findings );
	}

	/**
	 * True when a finding should stop an unattended write.
	 *
	 * @param array $findings Result of scan().
	 * @return bool
	 */
	public static function blocking( array $findings ) {
		foreach ( $findings as $finding ) {
			if ( 'low' !== $finding['severity'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Check parsed blocks.
	 *
	 * @param array    $blocks Parsed blocks.
	 * @param callable $add    Finding collector.
	 * @param bool     $top    Top level of the content.
	 */
	private static function walk( array $blocks, callable $add, $top = true ) {
		foreach ( $blocks as $block ) {
			$name  = isset( $block['blockName'] ) ? $block['blockName'] : null;
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			if ( null === $name ) {
				if ( $top && '' !== trim( wp_strip_all_tags( (string) $block['innerHTML'] ) ) ) {
					$add( 'classic_content', 'high', 'Text outside of blocks opens as a Classic block.', 'Wrap it in paragraph, heading or list blocks.' );
				}
				continue;
			}
			if ( 'core/freeform' === $name ) {
				$add( 'classic_content', 'high', 'Classic block: not editable as blocks.', 'Convert it to paragraph, heading, list and image blocks.' );
			}
			if ( isset( $attrs['style']['css'] ) && '' !== trim( (string) $attrs['style']['css'] ) ) {
				$add( 'block_custom_css', 'medium', 'Per-block custom CSS hides the look from the editor controls.', 'Use block supports (color, spacing, border, typography) or a saved block style.' );
			}
			if ( isset( $attrs['style'] ) && preg_match( '/#[0-9a-f]{3,8}\b/i', (string) wp_json_encode( $attrs['style'] ) ) ) {
				$add( 'hardcoded_color', 'low', 'Hard-coded color: it will not follow the palette when the customer changes the brand colors.', 'Use a palette color (backgroundColor/textColor slug or var:preset|color|…).' );
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				self::walk( $block['innerBlocks'], $add, false );
			}
		}
	}
}
