<?php
/**
 * Detect unchanged demo content before a pattern-built page is published.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Compare the selected template with the page after user overrides.
 * No URL fetch, database write or external classifier is involved.
 */
final class Template_Review {
	/**
	 * Report inherited examples that an owner should replace or verify.
	 *
	 * @param array $template_blocks Parsed original template.
	 * @param array $page_blocks     Parsed blocks after overrides.
	 * @return array List of path, field, type and source value.
	 */
	public static function warnings( $template_blocks, $page_blocks ) {
		$warnings = array();
		self::walk( $template_blocks, $page_blocks, '', $warnings );
		return array_slice( $warnings, 0, 60 );
	}

	/**
	 * Compare two corresponding block trees, stopping at 60 findings.
	 *
	 * @param array  $template Template subtree.
	 * @param array  $page     Page subtree.
	 * @param string $prefix   Block path.
	 * @param array  $warnings Findings, by reference.
	 */
	private static function walk( $template, $page, $prefix, &$warnings ) {
		foreach ( $template as $index => $original ) {
			if ( count( $warnings ) >= 60 ) {
				return;
			}
			if ( ! isset( $page[ $index ] ) || ! is_array( $original ) || ! is_array( $page[ $index ] ) ) {
				continue;
			}
			$current = $page[ $index ];
			if ( ! isset( $original['blockName'], $current['blockName'] ) || $original['blockName'] !== $current['blockName'] ) {
				continue;
			}
			$path   = '' === $prefix ? (string) $index : $prefix . '.' . $index;
			$old    = isset( $original['attrs'] ) && is_array( $original['attrs'] ) ? $original['attrs'] : array();
			$new    = isset( $current['attrs'] ) && is_array( $current['attrs'] ) ? $current['attrs'] : array();
			$fields = array( 'heading', 'eyebrow', 'title', 'text', 'subtitle', 'description', 'label', 'caption', 'imageId', 'imageUrl', 'imageAlt', 'buttonText', 'buttonUrl', 'url' );
			foreach ( $fields as $field ) {
				if ( ! empty( $old[ $field ] ) && isset( $new[ $field ] ) && $old[ $field ] === $new[ $field ] ) {
					$type = in_array( $field, array( 'imageId', 'imageUrl' ), true ) ? 'sample_media' : ( false !== stripos( $field, 'url' ) ? 'sample_link' : 'sample_text' );
					self::add( $warnings, $path, $field, $type, $old[ $field ] );
				}
			}
			foreach ( array( 'images', 'buttons' ) as $field ) {
				if ( empty( $old[ $field ] ) || ! is_array( $old[ $field ] ) || empty( $new[ $field ] ) || ! is_array( $new[ $field ] ) ) {
					continue;
				}
				foreach ( $old[ $field ] as $slot => $value ) {
					if ( ! isset( $new[ $field ][ $slot ] ) || ! is_array( $value ) || ! is_array( $new[ $field ][ $slot ] ) ) {
						continue;
					}
					$values = $new[ $field ][ $slot ];
					$keys   = 'images' === $field ? array( 'id', 'url', 'alt', 'caption' ) : array( 'url', 'text' );
					foreach ( $keys as $key ) {
						if ( ! empty( $value[ $key ] ) && isset( $values[ $key ] ) && $value[ $key ] === $values[ $key ] ) {
							$type = 'images' === $field ? ( in_array( $key, array( 'id', 'url' ), true ) ? 'sample_media' : 'sample_text' ) : ( 'url' === $key ? 'sample_link' : 'sample_text' );
							self::add( $warnings, $path, $field . '[' . $slot . '].' . $key, $type, $value[ $key ] );
						}
					}
				}
			}
			if ( in_array( $original['blockName'], array( 'core/paragraph', 'core/heading', 'core/button', 'core/list-item' ), true )
				&& ! empty( $original['innerHTML'] )
				&& isset( $current['innerHTML'] )
				&& $original['innerHTML'] === $current['innerHTML'] ) {
				$text = trim( wp_strip_all_tags( $original['innerHTML'] ) );
				if ( $text ) {
					self::add( $warnings, $path, 'innerHTML', 'sample_text', $text );
				}
			}
			if ( ! empty( $original['innerBlocks'] ) && ! empty( $current['innerBlocks'] ) ) {
				self::walk( $original['innerBlocks'], $current['innerBlocks'], $path, $warnings );
			}
		}
	}

	/**
	 * Append a compact, user-readable warning with its exact block path.
	 *
	 * @param array      $warnings Finding list.
	 * @param string     $path     Gutenberg path.
	 * @param string     $field    Attribute or markup field.
	 * @param string     $type     Media, link or text.
	 * @param string|int $value    Default value.
	 */
	private static function add( &$warnings, $path, $field, $type, $value ) {
		if ( count( $warnings ) >= 60 ) {
			return;
		}
		$warnings[] = array(
			'path'  => $path,
			'field' => $field,
			'type'  => $type,
			'value' => substr( (string) $value, 0, 160 ),
		);
	}
}
