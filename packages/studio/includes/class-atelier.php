<?php
/**
 * Advisory creative exploration and structural comparison. No rendering, writes or AI execution.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Advisory Atelier protocol. */
final class Atelier {

	const AXES = array( 'composition', 'reading_path', 'first_decision', 'proof', 'typography', 'imagery', 'interaction', 'rhythm' );

	/**
	 * Return the creative contract or compare explicitly supplied design fingerprints.
	 * Similarity is a prompt for review, never a proof of originality or a publishing veto.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	public static function run( $input ) {
		if ( ! Modules::active( 'atelier' ) ) {
			return new \WP_Error( 'tfv_atelier_disabled', 'Atelier is disabled on this site.', array( 'status' => 403 ) );
		}
		if ( 'compare' !== ( $input['action'] ?? 'protocol' ) ) {
			return array(
				'version'           => 'tfv.atelier.v1',
				'resources'         => 'OPTIONAL_DURING_EXPLORATION',
				'execution'         => 'CONNECTED_CLIENT_ONLY: use the connected client session and available MCP tools. No separate paid model API, key or autonomous provider calls.',
				'roles'             => array(
					'genesis'   => 'Explore freely; preserve the first intuition; no required palette, layout, source quota or style during exploration.',
					'mirror'    => 'Observe actual prototype without its intent where possible. Record visible problems and structural repetition; no invented visual evidence.',
					'director'  => 'Keep, refine or reimagine with a concrete reason. A strong first idea may survive. Stop on budget or lack of improvement.',
					'developer' => 'Translate selected vision into editable content and approved presentation. Report unsupported features rather than silently substitute.',
				),
				'project_choice'    => 'Preserve owner-selected priority, palette and direction gates. In explicitly selected design-first Atelier projects research is optional; declare intuition honestly. Strict mode remains sourced.',
				'axes'              => self::AXES,
				'limits'            => array( 'customer_content_editable', 'accessibility', 'functional_tasks', 'truth_and_rights', 'site_isolation', 'owner_approval', 'bounded_execution' ),
				'provenance'        => 'No model is executed by this tool. Use single-model-role-procedure unless separate client sessions actually ran; the plugin cannot start those sessions. Use atelier-status, atelier-transition and atelier-memory for the revisioned creative journal.',
				'visual_status'     => 'NOT_RUN',
				'creative_sandbox'  => array(
					'runner'      => 'scripts/atelier/sandbox.mjs in the Nexus repository',
					'status'      => 'EXTERNAL_OPERATOR_RUNTIME_REQUIRED',
					'usage'       => 'Explore standalone HTML/CSS/JS with embedded assets in an audited, isolated local container. Import actual visual evidence through authorized journal tools only. No fixed layouts or source quotas.',
					'limitations' => 'Requires a verified pinned renderer image and trusted Docker host. WordPress does not execute the experiment or manage containers. Never claim rendered evidence without a successful real run.',
				),
				'reflection'        => array(
					'planning'  => 'Use scripts/atelier/direct.mjs to inspect the brief, surface contrast, and actual responsive placements of creative layouts. Supply structure_sha256 from each result in the corresponding compare fingerprint. Owner selection still applies.',
					'preview'   => 'Use atelier-preview-creative for the selected document. Inspect real screenshots with the mirror and compare the build. In an isolated adapter, reflect can try a targeted wrap, then remeasure all three widths and discard regressions. Use the existing journal for review, repair-plan and feedback.',
					'authority' => 'Nothing is installed or published. A structural match or a pixel change alone cannot establish aesthetic quality.',
				),
				'implementation'    => 'Use existing capability discovery, preview-design and compile-design for supported native structures. For owner-selected design-first runs use atelier-preview-creative for original scoped layouts with native content. Discover reviewed interactive adapters with atelier-components. Other interactions require reviewed component code and staging tests. Record draft review, repair-plan, new capture and finish-review; never execute arbitrary code or publish from the journal.',
				'composition_qa'    => array(
					'status' => 'EXTERNAL_BROWSER_RUNTIME_REQUIRED',
					'tools'  => 'scripts/atelier/capture.mjs, worker.mjs, reflection.mjs and site-qa.mjs',
					'focus'  => 'Inspect lower-page samples, edge-aligned text and controls, CTA/footer joins, reading measure and cross-page alignment/rhythm. Treat signals as advisory; preserve intentional full-bleed and varied compositions. Record real evidence and retest after repairs.',
				),
				'publish_authority' => 'NOT_GRANTED',
			);
		}
		$candidate = self::fingerprint( $input['candidate'] ?? null );
		if ( is_wp_error( $candidate ) ) {
			return $candidate;
		}
		$references = $input['references'] ?? array();
		if ( ! is_array( $references ) || count( $references ) > 20 ) {
			return new \WP_Error( 'tfv_atelier_reference_limit', 'Provide at most 20 reference fingerprints.', array( 'status' => 400 ) );
		}
		$results = array();
		foreach ( $references as $reference ) {
			$other = self::fingerprint( $reference );
			if ( is_wp_error( $other ) ) {
				return $other;
			}
			$same      = array();
			$different = array();
			foreach ( self::AXES as $axis ) {
				if ( $candidate[ $axis ] === $other[ $axis ] ) {
					$same[] = $axis;
				} else {
					$different[] = $axis;
				}
			}
			$structure = array( 'composition', 'reading_path', 'first_decision', 'proof', 'interaction' );
			$geometry  = isset( $candidate['structure_sha256'], $other['structure_sha256'] ) ? $candidate['structure_sha256'] === $other['structure_sha256'] : null;
			$results[] = array(
				'geometry_match' => $geometry,
				'id'             => $other['id'],
				'matching_axes'  => $same,
				'different_axes' => $different,
				'review'         => $geometry || count( array_intersect( $structure, $same ) ) >= 4 ? 'REVIEW_STRUCTURAL_REPETITION' : 'MANUAL_REVIEW',
			);
		}
		return array(
			'candidate'         => $candidate['id'],
			'comparisons'       => $results,
			'status'            => empty( $results ) ? 'NO_REFERENCE_DATA' : 'ADVISORY_ONLY',
			'method'            => 'Normalized labels and optional client-reported responsive structure hashes. No server-side visual verification. Different wording may hide a clone. Verify real wireframes, interaction paths and screenshots independently.',
			'visual_status'     => 'NOT_RUN',
			'publish_authority' => 'NOT_GRANTED',
		);
	}

	/**
	 * Validate bounded, explicitly supplied labels.
	 *
	 * @param mixed $value Fingerprint.
	 * @return array|\WP_Error
	 */
	private static function fingerprint( $value ) {
		if ( ! is_array( $value ) ) {
			return new \WP_Error( 'tfv_atelier_fingerprint', 'Provide a complete fingerprint.', array( 'status' => 400 ) );
		}
		$out = array();
		foreach ( array_merge( array( 'id' ), self::AXES ) as $key ) {
			if ( ! isset( $value[ $key ] ) || ! is_string( $value[ $key ] ) || strlen( $value[ $key ] ) > 240 ) {
				return new \WP_Error( 'tfv_atelier_fingerprint', 'Missing or invalid fingerprint field: ' . $key, array( 'status' => 400 ) );
			}
			$normalized = strtolower( trim( preg_replace( '/\s+/', ' ', sanitize_text_field( $value[ $key ] ) ) ) );
			if ( '' === $normalized ) {
				return new \WP_Error( 'tfv_atelier_fingerprint', 'Empty fingerprint field: ' . $key, array( 'status' => 400 ) );
			}
			$out[ $key ] = $normalized;
		}
		if ( array_key_exists( 'structure_sha256', $value ) ) {
			if ( ! is_string( $value['structure_sha256'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $value['structure_sha256'] ) ) {
				return new \WP_Error( 'tfv_atelier_fingerprint', 'Expected a lowercase SHA-256 structure fingerprint.' );
			}
			$out['structure_sha256'] = $value['structure_sha256'];
		}
		return $out;
	}
}
