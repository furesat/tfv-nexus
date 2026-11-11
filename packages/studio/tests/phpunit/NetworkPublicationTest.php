<?php
/**
 * Confirmed Multisite page publishing regression tests.
 *
 * Run on a disposable WordPress Multisite test database.
 *
 * @group multisite
 *
 * @package TFV\Studio
 */

use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;
use TFV\Studio\Network\Publication;

/**
 * Publication tests do not modify or access live user sites.
 */
final class TFV_Network_Publication_Test extends WP_UnitTestCase {

	/**
	 * Prepare a dedicated site and publishing Super Admin for one test.
	 *
	 * @return array
	 */
	private function fixture() {
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $user );
		wp_set_current_user( $user );
		$site = self::factory()->blog->create();
		$page = Core::on_site(
			$site,
			static function () {
				return wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'draft',
						'post_title'   => 'Reviewed Italian road trip',
						'post_name'    => 'reviewed-road-trip',
						'post_content' => '<!-- wp:paragraph --><p>Reviewed translation</p><!-- /wp:paragraph -->',
					)
				);
			}
		);
		Operations::set_writes_enabled( true );
		return array( $user, $site, $page );
	}

	/**
	 * Prevent non-super-admins from both preview and write operations.
	 *
	 * @return void
	 */
	public function test_site_admin_cannot_publish() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );
		$this->assertFalse( Abilities::can( 'publish-page' ) );
		$this->assertWPError(
			Operations::preview(
				array(
					'action'  => 'publish-page',
					'payload' => array(
						'site_id' => get_main_site_id(),
						'post_id' => 54,
					),
				)
			)
		);
		$this->assertWPError( Abilities::run( 'publish-page', array() ) );
	}

	/**
	 * Publish one page, reject replays and restore draft via backup.
	 *
	 * @return void
	 */
	public function test_preview_confirmation_publication_and_rollback() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		$before = get_current_blog_id();
		list( $user, $site, $page ) = $this->fixture();
		$this->assertIsInt( $page );
		$this->assertTrue( is_super_admin( $user ) );
		$this->assertArrayHasKey( 'publish-page', Abilities::definitions() );
		$preview = Operations::preview(
			array(
				'action'  => 'publish-page',
				'payload' => array(
					'site_id' => $site,
					'post_id' => $page,
				),
			)
		);
		$this->assertIsArray( $preview );
		$this->assertSame( 'CONFIRM PUBLISH-PAGE', $preview['confirmation'] );
		$wrong = Operations::execute(
			array(
				'preview_token' => $preview['preview_token'],
				'confirmation'  => 'CONFIRM SYNC-CONTENT',
			),
			'publish-page'
		);
		$this->assertWPError( $wrong );
		$this->assertSame( 'draft', Core::on_site( $site, static function () use ( $page ) { return get_post_status( $page ); } ) );
		$done = Operations::execute(
			array(
				'preview_token' => $preview['preview_token'],
				'confirmation'  => $preview['confirmation'],
			),
			'publish-page'
		);
		$this->assertIsArray( $done );
		$this->assertSame( 'publish', $done['status'] );
		$this->assertNotEmpty( $done['backup_id'] );
		$this->assertSame( 'publish', Core::on_site( $site, static function () use ( $page ) { return get_post_status( $page ); } ) );
		$this->assertWPError(
			Operations::execute(
				array(
					'preview_token' => $preview['preview_token'],
					'confirmation'  => $preview['confirmation'],
				),
				'publish-page'
			)
		);
		$rollback = Operations::preview(
			array(
				'action'  => 'rollback-operation',
				'payload' => array( 'backup_id' => $done['backup_id'] ),
			)
		);
		$this->assertIsArray( $rollback );
		$restored = Operations::execute(
			array(
				'preview_token' => $rollback['preview_token'],
				'confirmation'  => $rollback['confirmation'],
			),
			'rollback-operation'
		);
		$this->assertIsArray( $restored );
		$this->assertSame( 'draft', Core::on_site( $site, static function () use ( $page ) { return get_post_status( $page ); } ) );
		$this->assertSame( $before, get_current_blog_id() );
		Operations::set_writes_enabled( false );
	}

	/**
	 * Deny publication if the draft was edited after preview.
	 *
	 * @return void
	 */
	public function test_stale_draft_preview_fails_closed() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		list( $user, $site, $page ) = $this->fixture();
		$preview = Operations::preview(
			array(
				'action'  => 'publish-page',
				'payload' => array(
					'site_id' => $site,
					'post_id' => $page,
				),
			)
		);
		Core::on_site(
			$site,
			static function () use ( $page ) {
				wp_update_post( array( 'ID' => $page, 'post_title' => 'Edited after approval' ) );
			}
		);
		$result = Operations::execute(
			array(
				'preview_token' => $preview['preview_token'],
				'confirmation'  => $preview['confirmation'],
			),
			'publish-page'
		);
		$this->assertWPError( $result );
		$this->assertSame( 'tfv_nm_stale_preview', $result->get_error_code() );
		$this->assertSame( 'draft', Core::on_site( $site, static function () use ( $page ) { return get_post_status( $page ); } ) );
		Operations::set_writes_enabled( false );
	}

	/**
	 * Never publish a page twice or allow an invalid target page.
	 *
	 * @return void
	 */
	public function test_published_page_and_missing_site_are_rejected() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		list( $user, $site, $page ) = $this->fixture();
		Core::on_site(
			$site,
			static function () use ( $page ) {
				wp_update_post( array( 'ID' => $page, 'post_status' => 'publish' ) );
			}
		);
		$this->assertWPError( Publication::inspect( $site, $page ) );
		$this->assertWPError( Publication::inspect( 2147483647, $page ) );
		Operations::set_writes_enabled( false );
	}
}
