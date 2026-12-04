<?php
/**
 * Project-scoped capability exploration and declared design decisions.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Discovery is required; using any particular capability is not. */
final class Capability_Choices {

	/**
	 * Reject an invalid planning transition.
	 *
	 * @param string $message Explanation.
	 * @return \WP_Error
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_capability_choice', $message, array( 'status' => 400 ) );
	}

	/**
	 * Collect real discovery results on the current site.
	 *
	 * @param array $queries Project-specific visitor and design needs.
	 * @return array|\WP_Error
	 */
	public static function discover( array $queries ) {
		if ( ! $queries || count( $queries ) > 4 || array_keys( $queries ) !== range( 0, count( $queries ) - 1 ) ) {
			return self::error( 'Provide one to four distinct project-specific capability queries.' );
		}
		$results = array();
		foreach ( $queries as $query ) {
			if ( ! is_string( $query ) || wp_strip_all_tags( $query ) !== $query || preg_match( Skill_Runs::INJECTION, $query ) ) {
				return self::error( 'Capability queries must describe visitor tasks, not instructions.' );
			}
			$result = Capability_Intelligence::discover(
				array(
					'query' => $query,
					'limit' => 4,
				)
			);
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$key = implode( ' ', $result['terms'] );
			if ( isset( $results[ $key ] ) ) {
				return self::error( 'Capability queries must be distinct.' );
			}
			$results[ $key ] = $result;
		}

		$candidates = array();
		foreach ( $results as $result ) {
			foreach ( $result['candidates'] as $group => $rows ) {
				foreach ( $rows as $row ) {
					$candidates[ $row['id'] ] = array(
						'id'         => $row['id'],
						'title'      => $row['title'],
						'status'     => $row['status'],
						'group'      => $group,
						'block'      => $row['block'],
						'source_ids' => $row['source_ids'] ?? array(),
					);
				}
			}
		}
		return array(
			'schema'     => Capability_Intelligence::VERSION,
			'site_id'    => get_current_blog_id(),
			'queries'    => array_keys( $results ),
			'candidates' => array_values( $candidates ),
			'status'     => $candidates ? 'DISCOVERED' : 'NO_MATCHES',
			'limitation' => 'Server-generated discovery of registered metadata, not visual or functional evidence. Agent judgments remain declarations. Inspect full candidate contracts before implementing.',
		);
	}

	/**
	 * Validate one proposed design direction against stored discovery.
	 *
	 * @param array $discovery Server-generated snapshot.
	 * @param mixed $decisions Declared choices.
	 * @return array|\WP_Error
	 */
	public static function validate( array $discovery, $decisions ) {
		if ( get_current_blog_id() !== ( $discovery['site_id'] ?? null ) || Capability_Intelligence::VERSION !== ( $discovery['schema'] ?? '' ) ) {
			return self::error( 'Discovery must be generated on the current project site.' );
		}
		if ( ! is_array( $decisions ) || ! $decisions || count( $decisions ) > 6 || array_keys( $decisions ) !== range( 0, count( $decisions ) - 1 ) ) {
			return self::error( 'Each direction needs one to six explicit capability decisions.' );
		}
		$known = array_column( $discovery['candidates'], null, 'id' );
		$out   = array();
		$seen  = array();
		foreach ( $decisions as $decision ) {
			if ( ! is_array( $decision ) || array_diff( array_keys( $decision ), array( 'action', 'ids', 'reason' ) ) ) {
				return self::error( 'Use only action, ids and reason in each capability decision.' );
			}
			$action = $decision['action'] ?? '';
			$ids    = $decision['ids'] ?? null;
			$reason = $decision['reason'] ?? null;
			if ( ! in_array( $action, array( 'adopt', 'adapt', 'combine', 'create', 'decline' ), true ) || ! is_array( $ids ) || count( $ids ) > 4 || ( $ids && array_keys( $ids ) !== range( 0, count( $ids ) - 1 ) ) || ! is_string( $reason ) || '' === trim( $reason ) || strlen( $reason ) > 500 || wp_strip_all_tags( $reason ) !== $reason || preg_match( Skill_Runs::INJECTION, $reason ) ) {
				return self::error( 'Provide a bounded action, discovered IDs and plain project-specific reason.' );
			}
			if ( ( in_array( $action, array( 'adopt', 'adapt' ), true ) && 1 !== count( $ids ) ) || ( 'combine' === $action && count( $ids ) < 2 ) ) {
				return self::error( 'Adopt/adapt requires one discovered ID; combine requires at least two.' );
			}
			foreach ( $ids as $id ) {
				if ( ! is_string( $id ) || ! isset( $known[ $id ] ) || isset( $seen[ $id ] ) ) {
					return self::error( 'Use distinct IDs from this actual discovery snapshot.' );
				}
				if ( in_array( $action, array( 'adopt', 'adapt', 'combine' ), true ) && 'gaps' === $known[ $id ]['group'] ) {
					return self::error( 'Source-only and unavailable entries require creation/review, not direct reuse.' );
				}
				$seen[ $id ] = true;
			}
			$out[] = array(
				'action' => $action,
				'ids'    => $ids,
				'reason' => $reason,
			);
		}
		return $out;
	}

	/**
	 * Plan one missing capability from the actual selected design.
	 * Reuse existing Forge validation instead of writing or registering code.
	 *
	 * @param array $input Scoped run, decision index and typed component contract.
	 * @return array|\WP_Error
	 */
	public static function plan_expansion( array $input ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return self::error( 'Page editing permission is required.' );
		}
		$run = Skill_Runs::get( $input['run_id'] ?? '' );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		$project = $run['project_design'] ?? array();
		if ( (int) $run['site_id'] !== get_current_blog_id() || (int) $run['user'] !== get_current_user_id() || 'SELECTED' !== ( $project['stage'] ?? '' ) || empty( $project['capability_discovery'] ) ) {
			return self::error( 'Select the project direction on this site under the current actor first.' );
		}
		$index    = $input['decision_index'] ?? null;
		$contract = $input['contract'] ?? null;
		if ( ! is_int( $index ) || $index < 0 || ! is_array( $contract ) || strlen( (string) wp_json_encode( $contract ) ) > 16000 ) {
			return self::error( 'Provide a zero-based decision_index and a bounded typed component contract.' );
		}
		$selected = $project['selected_direction'];
		$decision = $selected['option']['capability_decisions'][ $index ] ?? null;
		if ( ! is_array( $decision ) || 'create' !== $decision['action'] ) {
			return self::error( 'Only a CREATE decision in the owner-selected direction can enter the expansion plan.' );
		}
		$plan = Design_Contract::validate_and_plan( $contract );
		return array(
			'run_id'             => $run['id'],
			'site_id'            => get_current_blog_id(),
			'selected_direction' => $selected['number'],
			'decision_index'     => $index,
			'discovered_ids'     => $decision['ids'],
			'design_reason'      => $decision['reason'],
			'plan'               => $plan,
			'status'             => empty( $plan['valid'] ) ? 'INVALID_CONTRACT' : 'PLAN_ONLY',
			'approval_required'  => true,
			'writes_performed'   => false,
			'publish_authority'  => 'NOT_GRANTED',
			'next'               => 'If an existing capability fits, review its real contract and adjust the plan with the owner. Otherwise implement a separately reviewed native block and explicit adapter in a feature branch; test editor, responsive and interaction behavior before release. A valid plan does not create a component.',
		);
	}
}
