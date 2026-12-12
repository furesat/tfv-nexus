<?php
/** Atelier journal integration tests; image fixtures are not visual QA. @package TFV\Studio */
// phpcs:disable -- test tooling.
use TFV\Studio\Atelier_Runs;
use TFV\Studio\Modules;
use TFV\Studio\Skill_Runs;

$old = get_option( Modules::OPTION, null );
$switches = Modules::switches();
$switches['atelier'] = true;
update_option( Modules::OPTION, $switches );
$run = Skill_Runs::start( 'Atelier test', array(), 'design-first' );
$id = $run['id'];
$actor = get_current_user_id();
$key = 'tfv_atelier_' . $actor . '_' . hash( 'sha256', $id . ':' . get_current_blog_id() . ':' . $actor );
$attachment = 0;
$review_attachments = array();
$page = 0;
$call = static function ( $action, $revision, $data = array() ) use ( $id ) {
	return Atelier_Runs::transition( array( 'run_id' => $id, 'action' => $action, 'revision' => $revision, 'confirmation' => 'ATELIER ' . strtoupper( $action ) . ' ' . $revision, 'data' => $data ) );
};
try {
	T::same( 'NOT_STARTED', Atelier_Runs::status( array( 'run_id' => $id ) )['stage'], 'New journal starts empty' );
	T::error( $call( 'intuition', 0 ), 'Cannot skip start' );
	T::same( 'EXPLORING', $call( 'start', 0 )['stage'], 'Start creative exploration' );
	T::error( $call( 'start', 0 ), 'Duplicate start rejected' );
	T::error( $call( 'prototype', 1 ), 'Cannot skip first vision' );
	T::same( 'VISION', $call( 'intuition', 1, array( 'vision' => 'A museum expressed through time and shadow.' ) )['stage'], 'Source-free intuition is accepted' );
	T::error( $call( 'intuition', 1, array( 'vision' => 'Stale overwrite.' ) ), 'Stale write rejected' );
	T::error( $call( 'prototype', 2, array( 'attachment_id' => 9999999 ) ), 'Reject absent image bytes' );
	$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0ioAAAAASUVORK5CYII=' );
	$upload = wp_upload_bits( 'atelier-fixture-' . wp_generate_password( 6, false ) . '.png', null, $png );
	if ( ! empty( $upload['error'] ) ) {
		T::ok( false, 'Fixture upload: ' . $upload['error'] );
	} else {
		$attachment = wp_insert_attachment( array( 'post_title' => 'Atelier test fixture', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $upload['file'], 0, true );
		T::ok( is_int( $attachment ), 'Fixture attachment created' );
		if ( is_int( $attachment ) ) {
			$prototype = $call( 'prototype', 2, array( 'attachment_id' => $attachment ) );
			T::ok( ! is_wp_error( $prototype ), 'Prototype image bytes recorded' );
			if ( ! is_wp_error( $prototype ) ) {
				$mirror = Atelier_Runs::status( array( 'run_id' => $id, 'view' => 'mirror' ) );
				T::ok( ! isset( $mirror['vision'] ) && ! isset( $mirror['history'] ), 'Reviewer packet excludes design intent' );
				T::same( 'IMAGE_BYTES_PRESENT_NOT_VISUALLY_VERIFIED', $mirror['prototype']['status'], 'Actual bytes are not proof of visual quality' );
				T::error( $call( 'handoff', 3 ), 'Cannot bypass critique and decision' );
				T::same( 'CRITIQUED', $call( 'critique', 3, array( 'observation' => 'Test observation, not a real visual assessment.' ) )['stage'], 'Critique recorded' );
				T::same( 'DIRECTED', $call( 'decide', 4, array( 'decision' => 'KEEP', 'reason' => 'The test covers the keep path.' ) )['stage'], 'First idea may survive' );
				$handoff = $call( 'handoff', 5, array( 'implementation' => 'Use approved native content and presentation.', 'content_map' => 'Editable page titles and media.', 'capability_gaps' => 'No executable component is supplied.' ) );
				T::same( 'HANDED_OFF', $handoff['stage'], 'Implementation contract recorded' );
				$page = T::page( '<!-- wp:paragraph --><p>Fixture</p><!-- /wp:paragraph -->' );
				T::error( $call( 'build-review', 6, array( 'page_id' => $page, 'attachment_id' => $attachment, 'observation' => 'Reused prototype.' ) ), 'Reject prototype reused as screenshot evidence' );
				T::same( 'ACTOR_REPORTED_FEEDBACK', $call( 'feedback', 6, array( 'lesson' => 'Preserve the visual thesis, not the exact style.' ) )['history'][5]['provenance'], 'Feedback stored with honest attribution' );
				// Byte-distinct image fixtures only; no actual visual quality claim.
				foreach ( array( 'first', 'second', 'third' ) as $label ) {
					$fixture = wp_upload_bits( 'atelier-review-' . $label . '-' . wp_generate_password( 6, false ) . '.png', null, $png . $label );
					if ( empty( $fixture['error'] ) ) {
						$review_attachments[] = wp_insert_attachment( array( 'post_title' => 'Review fixture', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $fixture['file'], 0, true );
					}
				}
				T::same( 3, count( $review_attachments ), 'Distinct review fixtures uploaded' );
				if ( 3 === count( $review_attachments ) && is_int( $review_attachments[0] ) && is_int( $review_attachments[1] ) ) {
					$first_review = array( 'page_id' => $page, 'attachment_id' => $review_attachments[0], 'observation' => 'Fixture observation.' );
					T::same( 'BUILD_REVIEWED', $call( 'build-review', 7, $first_review )['stage'], 'Initial build review recorded' );
					$token_filter = static function () {
						return array( 'overrides' => array( 'color' => '#345678' ) );
					};
					add_filter( 'pre_option_tfv_studio_design', $token_filter );
					try {
						T::error( $call( 'finish-review', 8, array( 'reason' => 'Stale tokens.' ) ), 'Design tokens invalidate a review' );
					} finally {
						remove_filter( 'pre_option_tfv_studio_design', $token_filter );
					}
					$marker = wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Atelier shared fixture' ) );
					try {
						T::error( $call( 'repair-plan', 8, array( 'reason' => 'Stale shell.', 'fixes' => array( 'Change menu.' ) ) ), 'Shared navigation invalidates a repair plan' );
						T::error( $call( 'finish-review', 8, array( 'reason' => 'Stale shell.' ) ), 'Shared navigation invalidates finish' );
					} finally {
						wp_delete_post( $marker, true );
					}
					T::same( 'REPAIR_REQUIRED', $call( 'repair-plan', 8, array( 'reason' => 'Improve hierarchy.', 'fixes' => array( 'Increase spacing.' ) ) )['stage'], 'Specific correction plan recorded' );
					T::error( $call( 'build-review', 9, $first_review ), 'Repair cannot reuse previous capture' );
					T::error( $call( 'finish-review', 9, array( 'reason' => 'Premature finish.' ) ), 'Cannot close while repair pending' );
					$second_review = $first_review;
					$second_review['attachment_id'] = $review_attachments[1];
					T::same( 'BUILD_REVIEWED', $call( 'build-review', 9, $second_review )['stage'], 'New capture permits another review' );
					wp_update_post( array( 'ID' => $page, 'post_content' => '<!-- wp:paragraph --><p>Changed fixture</p><!-- /wp:paragraph -->' ) );
					T::error( $call( 'finish-review', 10, array( 'reason' => 'Stale review.' ) ), 'Changed draft invalidates conclusion' );
					T::error( $call( 'build-review', 10, $second_review ), 'Reject a capture replay across draft revisions' );
					$second_review['attachment_id'] = $review_attachments[2];
					T::same( 'BUILD_REVIEWED', $call( 'build-review', 10, $second_review )['stage'], 'Review new draft revision' );
					$finished = $call( 'finish-review', 11, array( 'reason' => 'Test conclusion only.' ) );
					T::same( 'REVIEW_COMPLETE', $finished['stage'], 'Director conclusion recorded' );
					T::same( 'NOT_GRANTED', $finished['publish_authority'], 'Review is never permission to publish' );
				}

			}
		}
	}
	$memory = Atelier_Runs::memory();
	T::ok( is_array( $memory ) && isset( $memory['lessons'] ), 'Actor-local memory is readable' );
	T::user( 'editor' );
	$memory = Atelier_Runs::memory();
	T::ok( is_array( $memory ) && ! in_array( $id, array_column( $memory['lessons'], 'run_id' ), true ), 'Other actors cannot retrieve this journal feedback' );
	T::error( Atelier_Runs::status( array( 'run_id' => $id ) ), 'Another actor cannot read journal' );
	wp_set_current_user( $actor );
	$switches['atelier'] = false;
	update_option( Modules::OPTION, $switches );
	T::error( Atelier_Runs::status( array( 'run_id' => $id ) ), 'Module switch blocks journal access' );
} finally {
	wp_set_current_user( $actor );
	if ( is_int( $attachment ) && $attachment > 0 ) {
		wp_delete_attachment( $attachment, true );
	}
	foreach ( $review_attachments as $review_id ) {
		if ( is_int( $review_id ) && $review_id > 0 ) {
			wp_delete_attachment( $review_id, true );
		}
	}
	if ( $page ) {
		wp_delete_post( $page, true );
	}
	delete_option( $key );
	if ( null === $old ) {
		delete_option( Modules::OPTION );
	} else {
		update_option( Modules::OPTION, $old );
	}
}
