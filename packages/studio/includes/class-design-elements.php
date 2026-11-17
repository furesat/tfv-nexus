<?php
/**
 * Source-grounded design element registry for AI and Gutenberg.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Canonical FuresArt source-selector to native Gutenberg capability registry.
 */
final class Design_Elements {
	/**
	 * Read the versioned source-to-native-block map, never source HTML/JS.
	 *
	 * @return array
	 */
	public static function catalog() {
		$file = TFV_STUDIO_DIR . 'design-elements/furesart-map.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin versioned metadata only.
		return is_array( $data ) && ! empty( $data['schema_version'] )
			? $data
			: array(
				'schema_version' => '1.0.0',
				'elements'       => array(),
				'sites'          => array(),
			);
	}

	/**
	 * MCP discovery: stable IDs, source selectors, JS behavior, Gutenberg target.
	 *
	 * @param array $input Optional {id, kind, source_site}.
	 * @return array|\WP_Error
	 */
	public static function discover( $input = array() ) {
		$data = self::catalog();
		$id   = isset( $input['id'] ) ? sanitize_text_field( $input['id'] ) : '';
		$kind = isset( $input['kind'] ) ? sanitize_key( $input['kind'] ) : '';
		$site = isset( $input['source_site'] ) ? sanitize_key( $input['source_site'] ) : '';
		if ( $id ) {
			foreach ( $data['elements'] as $element ) {
				if ( $element['id'] === $id ) {
					return array(
						'element'           => $element,
						'source_repository' => $data['source_repository'],
						'source_ref'        => isset( $element['source_ref'] ) ? $element['source_ref'] : $data['source_ref'],
					);
				}
			}
			return new \WP_Error( 'tfv_element_not_found', 'Unknown design element ID.', array( 'status' => 404 ) );
		}
		$list = array_values(
			array_filter(
				$data['elements'],
				static function ( $element ) use ( $kind, $site ) {
					return ( ! $kind || $element['type'] === $kind ) && ( ! $site || $element['source_site'] === $site );
				}
			)
		);
		return array(
			'schema_version'    => $data['schema_version'],
			'source_repository' => $data['source_repository'],
			'source_ref'        => $data['source_ref'],
			'sites'             => $data['sites'],
			'elements'          => $list,
			'next_step'         => 'First read docs/FURESART-WORKSHOP.md and honor its next exact action. Entries marked source-audited are mapping proposals, NOT installed blocks. Verify actual registered native blocks, editor save and visual fidelity; never inject source CSS/JS.',
		);
	}
}
