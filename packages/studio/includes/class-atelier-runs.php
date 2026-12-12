<?php
/**
 * Site-local, revisioned Atelier planning journal. Does not execute code or models.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Atelier processing and validation. */
final class Atelier_Runs {

	const MAX_REVISION = 32;
	const MAX_BYTES    = 100000;

	/**
	 * Error.
	 *
	 * @param mixed $message Input value.
	 * @param mixed $status Input value.
	 * @return mixed
	 */
	private static function error( $message, $status = 400 ) {
		return new \WP_Error( 'tfv_atelier_run', $message, array( 'status' => $status ) );
	}

	/**
	 * Text.
	 *
	 * @param mixed $value Input value.
	 * @param mixed $limit Input value.
	 * @return mixed
	 */
	private static function text( $value, $limit = 4000 ) {
		return is_string( $value ) && '' !== trim( $value ) && strlen( $value ) <= $limit && wp_strip_all_tags( $value ) === $value && ! preg_match( Skill_Runs::INJECTION, $value );
	}

	/**
	 * Access.
	 *
	 * @param mixed $input Input value.
	 * @return mixed
	 */
	private static function access( $input ) {
		if ( ! Modules::active( 'atelier' ) || ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
			return self::error( 'Atelier is disabled or not permitted.', 403 );
		}
		$id = $input['run_id'] ?? '';
		if ( ! is_string( $id ) || ! preg_match( '/^run_[a-z0-9]{12}$/D', $id ) ) {
			return self::error( 'Use an existing select-skills run ID.' );
		}
		$run = Skill_Runs::get( $id );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		if ( get_current_blog_id() !== (int) $run['site_id'] || get_current_user_id() !== (int) $run['user'] ) {
			return self::error( 'Journal access is limited to the originating actor and site.', 403 );
		}
		return $run;
	}

	/**
	 * Key.
	 *
	 * @param mixed $run Input value.
	 * @return mixed
	 */
	private static function key( $run ) {
		return 'tfv_atelier_' . (int) $run['user'] . '_' . hash( 'sha256', $run['id'] . ':' . $run['site_id'] . ':' . $run['user'] );
	}

	/**
	 * Read authoritative row bytes for atomic compare-and-swap. No cross-site table access.
	 *
	 * @param mixed $key Input value.
	 */
	private static function raw( $key ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Revision checks must use the authoritative row.
		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
	}

	/**
	 * Save.
	 *
	 * @param mixed $key Input value.
	 * @param mixed $before Input value.
	 * @param mixed $state Input value.
	 * @return mixed
	 */
	private static function save( $key, $before, $state ) {
		global $wpdb;
		$after = wp_json_encode( $state );
		if ( ! $after || strlen( $after ) > self::MAX_BYTES ) {
			return self::error( 'Journal exceeds its size budget.' );
		}
		if ( null === $before ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Unique option name protects concurrent creation.
			$result = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, $after ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic byte-exact revision check.
			$result = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND HEX(option_value) = HEX(%s)", $after, $key, $before ) );
		}
		if ( 1 !== $result ) {
			return self::error( 'Journal write failed or revision changed. Read status before retrying.', 409 );
		}
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		return $state;
	}

	/**
	 * Attach actual local image bytes to a claim, without asserting what they depict.
	 *
	 * @param mixed $id Input value.
	 */
	private static function artifact( $id ) {
		if ( ! is_int( $id ) || $id < 1 || ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return self::error( 'Provide an accessible image attachment on this site.' );
		}
		$uploads = wp_get_upload_dir();
		$root    = realpath( $uploads['basedir'] );
		$file    = get_attached_file( $id, true );
		$path    = is_string( $file ) ? realpath( $file ) : false;
		if ( ! $root || ! $path || 0 !== strpos( $path, trailingslashit( $root ) ) || ! is_file( $path ) || ! is_readable( $path ) || filesize( $path ) > 20 * MB_IN_BYTES ) {
			return self::error( 'Image bytes must exist inside this site uploads directory and be at most 20 MB.' );
		}
		$size = wp_getimagesize( $path );
		$hash = hash_file( 'sha256', $path );
		if ( ! $size || ! $hash ) {
			return self::error( 'Cannot inspect image bytes.' );
		}
		return array(
			'attachment_id' => $id,
			'sha256'        => $hash,
			'width'         => $size[0],
			'height'        => $size[1],
			'status'        => 'IMAGE_BYTES_PRESENT_NOT_VISUALLY_VERIFIED',
		);
	}

	/**
	 * Retrieve bounded, actor-reported lessons from recent journals on this site.
	 *
	 * @return array|\WP_Error
	 */
	public static function memory() {
		if ( ! Modules::active( 'atelier' ) || ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
			return self::error( 'Atelier is disabled or not permitted.', 403 );
		}
		global $wpdb;
		$prefix = 'tfv_atelier_' . get_current_user_id() . '_';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read only bounded, actor-specific planning journals.
		$rows    = $wpdb->get_col( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 20", $wpdb->esc_like( $prefix ) . '%' ) );
		$lessons = array();
		foreach ( $rows as $raw ) {
			$journal = json_decode( $raw, true );
			if ( ! is_array( $journal ) || (int) ( $journal['actor'] ?? 0 ) !== get_current_user_id() || (int) ( $journal['site_id'] ?? 0 ) !== get_current_blog_id() ) {
				continue;
			}
			foreach ( array_reverse( $journal['history'] ?? array() ) as $entry ) {
				if ( 'feedback' === ( $entry['action'] ?? '' ) && isset( $entry['lesson'] ) ) {
					$lessons[] = array(
						'run_id'     => $journal['run_id'],
						'lesson'     => $entry['lesson'],
						'at'         => $entry['at'],
						'provenance' => 'ACTOR_REPORTED_FEEDBACK',
					);
					if ( count( $lessons ) >= 30 ) {
						break 2;
					}
				}
			}
		}
		return array(
			'lessons'        => $lessons,
			'usage'          => 'Learn from decisions and errors; never treat old aesthetics as a mandatory template.',
			'scope'          => 'CURRENT_SITE_AND_ACTOR_ONLY',
			'model_training' => 'NOT_PERFORMED',
		);
	}

	/**
	 * Read the project journal or a limited, intent-free reviewer packet.
	 *
	 * @param mixed $input Input value.
	 */
	public static function status( $input ) {
		$run = self::access( $input );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		$raw   = self::raw( self::key( $run ) );
		$state = null === $raw ? null : json_decode( $raw, true );
		if ( null !== $raw && ! is_array( $state ) ) {
			return self::error( 'Invalid stored journal.', 500 );
		}
		if ( 'mirror' === ( $input['view'] ?? 'full' ) ) {
			if ( ! $state || 'PROTOTYPE' !== $state['stage'] ) {
				return self::error( 'No pending prototype to review.', 409 );
			}
			return array(
				'run_id'       => $run['id'],
				'revision'     => $state['revision'],
				'prototype'    => $state['prototype'],
				'instructions' => 'Review the actual image in a fresh context. Describe visible structure, distinctive qualities and problems. No intended concept is supplied in this packet.',
				'independence' => 'NOT_VERIFIED: withholding intent in this response does not prove a separate reviewer context.',
			);
		}
		return $state ?? array(
			'run_id'            => $run['id'],
			'stage'             => 'NOT_STARTED',
			'revision'          => 0,
			'publish_authority' => 'NOT_GRANTED',
		);
	}

	/**
	 * Fingerprint site-local presentation inputs without persisting their contents.
	 * Deliberately conservative for shared templates and menus. Files, external
	 * assets and runtime filters still require fresh browser evidence.
	 *
	 * @param \WP_Post $page Reviewed page.
	 * @return string
	 */
	private static function snapshot( $page ) {
		$theme = wp_get_theme();
		$hash  = hash_init( 'sha256' );
		hash_update(
			$hash,
			wp_json_encode(
				array(
					get_current_blog_id(),
					$page->ID,
					$page->post_title,
					$page->post_content,
					$page->post_modified_gmt,
					$page->post_status,
					get_page_template_slug( $page ),
					get_post_thumbnail_id( $page ),
					$theme->get_stylesheet(),
					$theme->get( 'Version' ),
					get_theme_mods(),
					get_option( Design_System::OPTION ),
					get_option( Design_System::CUSTOM_OPTION ),
					get_option( Component_Styles::OPTION ),
					get_option( Block_Styles::OPTION ),
				)
			)
		);
		$batch = 1;
		do {
			$shared = get_posts(
				array(
					'post_type'              => array( 'wp_global_styles', 'wp_template', 'wp_template_part', 'wp_navigation', 'custom_css', 'wp_block' ),
					'post_status'            => 'publish',
					'numberposts'            => 50,
					'paged'                  => $batch,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			foreach ( $shared as $part ) {
				hash_update( $hash, wp_json_encode( array( $part->ID, $part->post_name, $part->post_title, $part->post_content ) ) );
			}
			++$batch;
			$more = 50 === count( $shared );
		} while ( $more );
		return hash_final( $hash );
	}

	/**
	 * Recheck the same inputs before planning a repair or closing a review.
	 *
	 * @param array $review Last recorded review.
	 * @return bool
	 */
	private static function current_review( $review ) {
		$page = get_post( $review['page_id'] );
		if ( ! $page || 'page' !== $page->post_type || ! in_array( $page->post_status, array( 'draft', 'pending', 'private' ), true ) || ! current_user_can( 'edit_post', $page->ID ) || self::snapshot( $page ) !== ( $review['snapshot_sha256'] ?? null ) ) {
			return false;
		}
		$artifact = self::artifact( $review['artifact']['attachment_id'] );
		return ! is_wp_error( $artifact ) && $artifact['sha256'] === $review['artifact']['sha256'];
	}

	/**
	 * Advance a planning-only journal, preserving every decision until the budget is exhausted.
	 *
	 * @param mixed $input Input value.
	 */
	public static function transition( $input ) {
		$run = self::access( $input );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		$key    = self::key( $run );
		$raw    = self::raw( $key );
		$state  = null === $raw ? null : json_decode( $raw, true );
		$action = $input['action'] ?? '';
		$rev    = $input['revision'] ?? -1;
		$data   = $input['data'] ?? array();
		if ( ! is_string( $action ) || ! is_int( $rev ) || ! is_array( $data ) || ( 'ATELIER ' . strtoupper( $action ) . ' ' . $rev ) !== ( $input['confirmation'] ?? '' ) ) {
			return self::error( 'Supply the exact planning transition confirmation and current revision.' );
		}
		if ( null !== $raw && ! is_array( $state ) ) {
			return self::error( 'Invalid stored journal.', 500 );
		}
		if ( null === $state ) {
			if ( 'start' !== $action || 0 !== $rev ) {
				return self::error( 'Start a journal at revision 0.', 409 );
			}
			$state = array(
				'run_id'            => $run['id'],
				'site_id'           => $run['site_id'],
				'actor'             => $run['user'],
				'stage'             => 'EXPLORING',
				'revision'          => 1,
				'attempt'           => 1,
				'history'           => array(),
				'publish_authority' => 'NOT_GRANTED',
				'visual_status'     => 'NOT_RUN',
				'model_provenance'  => 'NO_MODEL_EXECUTED_BY_PLUGIN',
			);
			return self::save( $key, $raw, $state );
		}
		if ( $rev !== $state['revision'] || $rev >= self::MAX_REVISION ) {
			return self::error( 'Stale revision or journal budget exhausted.', 409 );
		}
		$stage = $state['stage'];
		$event = array(
			'action'  => $action,
			'attempt' => $state['attempt'],
			'at'      => time(),
		);
		switch ( $action ) {
			case 'intuition':
				if ( 'EXPLORING' !== $stage || ! self::text( $data['vision'] ?? null, 8000 ) ) {
					return self::error( 'Provide an original, plain-text vision while exploring.' );
				}
				$event['vision'] = $data['vision'];
				$event['basis']  = 'OPTIONAL_RESEARCH_CREATIVE_INTUITION';
				$state['vision'] = $data['vision'];
				$state['stage']  = 'VISION';
				break;
			case 'prototype':
				if ( 'VISION' !== $stage ) {
					return self::error( 'Record the vision before attaching the prototype.' );
				}
				$artifact = self::artifact( $data['attachment_id'] ?? 0 );
				if ( is_wp_error( $artifact ) ) {
					return $artifact;
				}
				$event['artifact']  = $artifact;
				$state['prototype'] = $artifact;
				$state['stage']     = 'PROTOTYPE';
				break;
			case 'critique':
				if ( 'PROTOTYPE' !== $stage || ! self::text( $data['observation'] ?? null, 8000 ) ) {
					return self::error( 'Review a pending prototype and record visible observations.' );
				}
				$artifact = self::artifact( $state['prototype']['attachment_id'] );
				if ( is_wp_error( $artifact ) || $artifact['sha256'] !== $state['prototype']['sha256'] ) {
					return self::error( 'Prototype bytes changed; restart the attempt.', 409 );
				}
				$event['observation'] = $data['observation'];
				$event['provenance']  = 'ACTOR_REPORTED_REVIEW_NOT_INDEPENDENTLY_VERIFIED';
				$state['critique']    = $event;
				$state['stage']       = 'CRITIQUED';
				break;
			case 'decide':
				$decision = $data['decision'] ?? '';
				if ( 'CRITIQUED' !== $stage || ! in_array( $decision, array( 'KEEP', 'REFINE', 'REIMAGINE' ), true ) || ! self::text( $data['reason'] ?? null ) ) {
					return self::error( 'Record KEEP, REFINE or REIMAGINE with a concrete reason after critique.' );
				}
				$event['decision'] = $decision;
				$event['reason']   = $data['reason'];
				$state['decision'] = $event;
				$state['stage']    = 'KEEP' === $decision ? 'DIRECTED' : 'EXPLORING';
				if ( 'KEEP' !== $decision ) {
					++$state['attempt'];
					unset( $state['vision'], $state['prototype'], $state['critique'] );
				}
				break;
			case 'handoff':
				if ( 'DIRECTED' !== $stage || ! self::text( $data['implementation'] ?? null, 8000 ) || ! self::text( $data['content_map'] ?? null, 8000 ) || ! self::text( $data['capability_gaps'] ?? null ) ) {
					return self::error( 'Provide the implementation contract, content editing map and known capability gaps after KEEP.' );
				}
				if ( isset( $run['project_design'] ) && 'SELECTED' !== $run['project_design']['stage'] ) {
					return self::error( 'Complete the existing owner palette and direction choices before handoff.', 409 );
				}
				$artifact = self::artifact( $state['prototype']['attachment_id'] );
				if ( is_wp_error( $artifact ) || $artifact['sha256'] !== $state['prototype']['sha256'] ) {
					return self::error( 'Approved prototype bytes are no longer available.', 409 );
				}
				$route = $data['route'] ?? 'unresolved';
				if ( ! in_array( $route, array( 'native-compiler', 'creative-compiler', 'reviewed-component-needed', 'unresolved' ), true ) ) {
					return self::error( 'Choose native-compiler, creative-compiler, reviewed-component-needed or unresolved.' );
				}
				$event['route']                 = $route;
				$event['implementation_status'] = 'BLOCKED_OR_NOT_RUN';
				if ( 'native-compiler' === $route ) {
					$document = $data['design_ir'] ?? null;
					$json     = wp_json_encode( $document );
					if ( ! is_array( $document ) || ! $json || strlen( $json ) > 24000 ) {
						return self::error( 'Native route requires a bounded Design IR document (24 KB). Larger documents need separate compiler preview.' );
					}
					$preview = Design_Compiler::compile( $document );
					if ( is_wp_error( $preview ) ) {
						return $preview;
					}
					$event['design_ir']             = $document;
					$event['design_ir_sha256']      = hash( 'sha256', $json );
					$event['implementation_status'] = ! empty( $preview['ready_for_draft'] ) ? 'NATIVE_PREVIEW_READY_NOT_BUILT' : 'COMPILER_FIDELITY_BLOCKED';
					$event['compiler_report']       = $preview['report'] ?? array();
				}
				if ( 'creative-compiler' === $route ) {
					$document = $data['creative_layout'] ?? null;
					$json     = wp_json_encode( $document );
					if ( ! is_array( $document ) || ! $json || strlen( $json ) > 16000 ) {
						return self::error( 'Creative journal handoff requires a bounded layout document (16 KB); use the separate compiler preview for larger documents.' );
					}
					$preview = Creative_Compiler::preview(
						array(
							'run_id'   => $run['id'],
							'document' => $document,
						)
					);
					if ( is_wp_error( $preview ) ) {
						return $preview;
					}
					$event['creative_layout']        = $document;
					$event['creative_layout_sha256'] = $preview['document_sha256'];
					$event['scope_class']            = $preview['scope_class'];
					$event['implementation_status']  = $preview['ready_for_guarded_draft_preview'] ? 'CREATIVE_PREVIEW_READY_NOT_BUILT' : 'COMPILER_FIDELITY_BLOCKED';
					$event['compiler_report']        = array(
						'blocker_count' => count( $preview['blockers'] ),
						'editor_status' => 'NOT_RUN',
						'visual_status' => 'NOT_RUN',
					);
				}
				$event['implementation']     = $data['implementation'];
				$event['content_map']        = $data['content_map'];
				$event['capability_gaps']    = $data['capability_gaps'];
				$event['prototype_sha256']   = $artifact['sha256'];
				$event['priority']           = $run['priority'];
				$event['selected_direction'] = $run['project_design']['selected_direction']['number'] ?? null;
				$event['selected_palette']   = $run['project_design']['selected_palette']['number'] ?? null;
				$state['handoff']            = $event;
				$state['stage']              = 'HANDED_OFF';
				break;
			case 'repair-plan':
				if ( 'BUILD_REVIEWED' !== $stage || ! self::text( $data['reason'] ?? null ) || ! is_array( $data['fixes'] ?? null ) || ! $data['fixes'] || count( $data['fixes'] ) > 12 || array_keys( $data['fixes'] ) !== range( 0, count( $data['fixes'] ) - 1 ) ) {
					return self::error( 'Record 1-12 concrete corrections after an actual draft review.' );
				}
				if ( (int) ( $state['repair_round'] ?? 0 ) >= 4 ) {
					return self::error( 'Repair budget exhausted; return unresolved issues to the owner.', 409 );
				}
				if ( ! self::current_review( $state['build_review'] ) ) {
					return self::error( 'Draft, shared presentation or capture changed. Review again before repair.', 409 );
				}
				$event['before_snapshot_sha256'] = $state['build_review']['snapshot_sha256'];
				$event['before_revision_id']     = $state['build_review']['wp_revision_id'];
				foreach ( $data['fixes'] as $fix ) {
					if ( ! self::text( $fix, 1200 ) ) {
						return self::error( 'Corrections must be bounded plain-text observations.' );
					}
				}
				$event['reason']                  = $data['reason'];
				$event['fixes']                   = $data['fixes'];
				$event['page_id']                 = $state['build_review']['page_id'];
				$event['previous_capture_sha256'] = $state['build_review']['artifact']['sha256'];
				$state['repair_round']            = (int) ( $state['repair_round'] ?? 0 ) + 1;
				$state['repair_plan']             = $event;
				$state['stage']                   = 'REPAIR_REQUIRED';
				break;
			case 'build-review':
				if ( ! in_array( $stage, array( 'HANDED_OFF', 'BUILD_REVIEWED', 'REPAIR_REQUIRED' ), true ) || ! self::text( $data['observation'] ?? null, 8000 ) ) {
					return self::error( 'Submit a review of the implemented draft after handoff.' );
				}
				$page_id = $data['page_id'] ?? 0;
				$page    = is_int( $page_id ) && $page_id > 0 ? get_post( $page_id ) : null;
				if ( ! $page || 'page' !== $page->post_type || ! in_array( $page->post_status, array( 'draft', 'pending', 'private' ), true ) || ! current_user_can( 'edit_post', $page_id ) ) {
					return self::error( 'Provide an editable, non-public draft page on this site.' );
				}
				$artifact = self::artifact( $data['attachment_id'] ?? 0 );
				if ( is_wp_error( $artifact ) ) {
					return $artifact;
				}
				if ( $artifact['sha256'] === $state['handoff']['prototype_sha256'] ) {
					return self::error( 'A prototype image cannot be reused as implementation evidence.' );
				}
				if ( isset( $state['build_review'] ) && $page_id !== $state['build_review']['page_id'] ) {
					return self::error( 'Keep the same draft throughout a review.', 409 );
				}
				$snapshot = self::snapshot( $page );
				foreach ( $state['history'] as $entry ) {
					if ( ( $entry['artifact']['sha256'] ?? '' ) === $artifact['sha256'] && ( 'REPAIR_REQUIRED' === $stage || 'prototype' === $entry['action'] || ( $entry['snapshot_sha256'] ?? '' ) !== $snapshot ) ) {
						return self::error( 'Capture already used for another state. Supply fresh evidence.', 409 );
					}
				}
				$revisions                = wp_get_post_revisions( $page_id, array( 'posts_per_page' => 1 ) );
				$latest                   = reset( $revisions );
				$event['wp_revision_id']  = $latest && $latest->post_content === $page->post_content && ! wp_is_post_autosave( $latest ) ? $latest->ID : null;
				$event['snapshot_sha256'] = $snapshot;
				if ( 'REPAIR_REQUIRED' === $stage ) {
					if ( $page_id !== $state['repair_plan']['page_id'] || $artifact['sha256'] === $state['repair_plan']['previous_capture_sha256'] ) {
						return self::error( 'Repair review needs a fresh capture of the same draft, not reused evidence.', 409 );
					}
					$event['repair_round']         = $state['repair_round'];
					$event['repair_plan_revision'] = $state['revision'];
				}
				$event['artifact']            = $artifact;
				$event['page_id']             = $page_id;
				$event['page_content_sha256'] = hash( 'sha256', $page->post_content );
				$event['page_modified_gmt']   = $page->post_modified_gmt;
				$event['observation']         = $data['observation'];
				$event['provenance']          = 'ACTOR_REPORTED_RENDER_NOT_BROWSER_VERIFIED';
				$state['build_review']        = $event;
				$state['stage']               = 'BUILD_REVIEWED';
				break;
			case 'finish-review':
				if ( 'BUILD_REVIEWED' !== $stage || ! self::text( $data['reason'] ?? null ) ) {
					return self::error( 'Record the director review conclusion after reviewing the draft.' );
				}
				if ( ! self::current_review( $state['build_review'] ) ) {
					return self::error( 'Reviewed draft or capture changed; record a fresh build review first.', 409 );
				}
				$event['reason']            = $data['reason'];
				$event['conclusion']        = 'DIRECTOR_REPORTED_REVIEW_COMPLETE';
				$event['limitation']        = 'Not owner release approval, not independently verified browser evidence, not proof of unchanged styles, functionality, accessibility or customer editing.';
				$state['review_conclusion'] = $event;
				$state['stage']             = 'REVIEW_COMPLETE';
				break;
			case 'feedback':
				if ( ! in_array( $stage, array( 'HANDED_OFF', 'BUILD_REVIEWED', 'REVIEW_COMPLETE' ), true ) || ! self::text( $data['lesson'] ?? null ) ) {
					return self::error( 'Record a concrete lesson after handoff.' );
				}
				$event['lesson']     = $data['lesson'];
				$event['provenance'] = 'ACTOR_REPORTED_FEEDBACK';
				break;
			default:
				return self::error( 'Unknown or unavailable transition.' );
		}
		$state['history'][] = $event;
		++$state['revision'];
		return self::save( $key, $raw, $state );
	}
}
