<?php
/**
 * WordPress PHPUnit Multisite integration tests.
 * Run with the WordPress test suite configured and WP_MULTISITE=1.
 *
 * @group multisite
 */
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;

final class TFV_Network_Manager_Test extends WP_UnitTestCase {
	public function test_unauthorized_user_cannot_call_network_abilities() {
		if ( ! is_multisite() ) {
			$this->assertFalse( Core::permitted() );
			return;
		}
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );
		$this->assertFalse( Abilities::can( 'list-sites' ) );
		$this->assertWPError( Abilities::run( 'create-site', array() ) );
	}

	public function test_context_restores_after_exception() {
		if ( ! is_multisite() ) { $this->markTestSkipped( 'Multisite only' ); }
		$old = get_current_blog_id();
		try {
			Core::on_site( get_main_site_id(), static function () { throw new RuntimeException( 'test-only' ); } );
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'test-only', $exception->getMessage() );
		}
		$this->assertSame( $old, get_current_blog_id() );
	}

	public function test_ability_schemas_include_confirmed_write_and_preview() {
		$definitions = Abilities::definitions();
		$this->assertArrayHasKey( 'get-sync-preview', $definitions );
		foreach ( array( 'create-site','update-site','configure-language','link-translations','sync-design','sync-content','migrate-content','sync-layout','publish-page','rollback-operation' ) as $name ) {
			$this->assertContains( 'preview_token', $definitions[ $name ]['schema']['required'] );
			$this->assertContains( 'confirmation', $definitions[ $name ]['schema']['required'] );
		}
	}

	public function test_layout_inventory_and_write_guard() {
		$definitions = Abilities::definitions();
		$this->assertArrayHasKey( 'get-layout-inventory', $definitions );
		$this->assertArrayHasKey( 'list-drafts', $definitions );
		$this->assertTrue( $definitions['list-drafts']['readonly'] );
		$this->assertTrue( $definitions['get-layout-inventory']['readonly'] );
		$this->assertArrayHasKey( 'sync-layout', $definitions );
		$this->assertContains( 'preview_token', $definitions['sync-layout']['schema']['required'] );
		if ( ! is_multisite() ) {
			$this->assertFalse( Core::permitted() );
			return;
		}
		$before = get_current_blog_id();
		$this->assertWPError( \TFV\Studio\Network\Layout_Sync::inventory( 2147483647 ) );
		$this->assertWPError( Operations::preview( array(
			'action' => 'sync-layout',
			'payload' => array(
				'source_site_id' => $before,
				'target_site_id' => $before,
				'kind' => 'template-part',
				'slug' => 'header',
			),
		) ) );
		$this->assertSame( $before, get_current_blog_id() );
	}

	public function test_site_editor_saved_anchors_are_rewritten_without_touching_other_links() {
		if ( ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			$this->markTestSkipped( 'WordPress HTML Tag Processor unavailable.' );
		}
		$old   = 'https://source.example/en/about/';
		$new   = 'https://target.example/fr/about/';
		$other = 'https://example.org/keep/';
		$markup = '<nav><a href="' . $old . '">About</a><a href="' . $other . '">Other</a></nav>';
		$block = array(
			'innerHTML'    => $markup,
			'innerContent' => array( $markup ),
		);
		$method = new ReflectionMethod( 'TFV\\Studio\\Network\\Layout_Sync', 'rewrite_href' );
		$arguments = array( &$block, $old, $new );
		$method->invokeArgs( null, $arguments );
		$this->assertStringContainsString( $new, $block['innerHTML'] );
		$this->assertStringNotContainsString( $old, $block['innerHTML'] );
		$this->assertStringContainsString( $new, $block['innerContent'][0] );
		$this->assertStringContainsString( $other, $block['innerContent'][0] );
	}

	public function test_invalid_site_is_never_switched() {
		if ( ! is_multisite() ) { $this->markTestSkipped( 'Multisite only' ); }
		$before = get_current_blog_id();
		$this->assertWPError( Core::on_site( 2147483647, static function () { return false; } ) );
		$this->assertSame( $before, get_current_blog_id() );
	}
	/**
	 * A content sync must not unpublish an existing translated page.
	 *
	 * @return void
	 */
	public function test_sync_preserves_published_target() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
		$source_site = get_main_site_id();
		$target_site = self::factory()->blog->create();
		$source_id   = Core::on_site(
			$source_site,
			static function () {
				return wp_insert_post( array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Source translation',
					'post_content' => 'Source content.',
				) );
			}
		);
		$target_id = Core::on_site(
			$target_site,
			static function () {
				return wp_insert_post( array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Published target',
					'post_content' => 'Keep published content.',
				) );
			}
		);
		$this->assertIsInt( $source_id );
		$this->assertIsInt( $target_id );
		$key = $source_site . ':' . $source_id . ':' . $target_site;
		$map = (array) get_site_option( \TFV\Studio\Network\Sync::PAGE_MAP, array() );
		$map[ $key ] = array( 'target_id' => $target_id, 'hash' => 'old-hash' );
		update_site_option( \TFV\Studio\Network\Sync::PAGE_MAP, $map );
		$source = Core::on_site( $source_site, static function () use ( $source_id ) {
			return get_post( $source_id );
		} );
		$result = \TFV\Studio\Network\Sync::page( array(
			'source_site_id' => $source_site,
			'target_site_id' => $target_site,
			'post_id'        => $source_id,
			'fingerprint'    => hash( 'sha256', $source->post_content . $source->post_title ),
			'overwrite'      => true,
		) );
		$this->assertWPError( $result );
		$this->assertSame( 'tfv_nm_published_preserved', $result->get_error_code() );
		$target = Core::on_site( $target_site, static function () use ( $target_id ) {
			return get_post( $target_id );
		} );
		$this->assertSame( 'publish', $target->post_status );
		$this->assertSame( 'Keep published content.', $target->post_content );
	}

}
