<?php
/**
 * Check of block markup before it is written.
 *
 * The rules are those of the editability audit (Editability::content_findings());
 * this class only applies them to markup that is not saved yet (a tool argument,
 * the result of a block tree operation) and says which findings stop a write.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Guard;

use TFV\Studio\Editability;

defined( 'ABSPATH' ) || exit;

/**
 * Markup lint on top of the audit rules.
 */
final class Content_Lint {

	/**
	 * Findings that stop an unattended write: content the customer could not
	 * edit at all. The rest of the audit (alt text, images by URL, shortcodes,
	 * hard-coded colors) is reported after the write and does not block it.
	 */
	const BLOCKING = array( 'custom_html', 'classic_content', 'style_tag', 'script_tag', 'important', 'block_custom_css' );

	/**
	 * Lint markup.
	 *
	 * @param string $content Post content or a fragment of it.
	 * @return array List of { code, severity (high|medium|low), message, fix }.
	 */
	public static function scan( $content ) {
		$content = (string) $content;
		if ( '' === trim( $content ) ) {
			return array();
		}
		$out = array();
		foreach ( Editability::content_findings( $content ) as $finding ) {
			// Plain text without any markup is a value (a title, a caption), not classic content.
			if ( 'classic_content' === $finding['code'] && ! preg_match( '/<[a-z!][^>]*>/i', $content ) ) {
				continue;
			}
			$out[] = array(
				'code'     => $finding['code'],
				'severity' => $finding['severity'],
				'message'  => $finding['issue'],
				'fix'      => $finding['fix'],
			);
		}
		return $out;
	}

	/**
	 * True when a finding should stop an unattended write.
	 *
	 * @param array $findings Result of scan().
	 * @return bool
	 */
	public static function blocking( array $findings ) {
		foreach ( $findings as $finding ) {
			if ( in_array( $finding['code'], self::BLOCKING, true ) ) {
				return true;
			}
		}
		return false;
	}
}
